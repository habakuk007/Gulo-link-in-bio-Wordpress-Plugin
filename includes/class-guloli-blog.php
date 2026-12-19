<?php
/**
 * Blog section — the latest posts, cached in a transient.
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GULOLI_Blog
 *
 * Fetches the newest published posts for the optional Blog section of the
 * link-in-bio page. The result is cached for five minutes per language; the
 * cache is dropped for all languages whenever a post is saved, trashed or
 * deleted.
 */
class GULOLI_Blog {

	/** Prefix of the transients that hold the cached posts (one per locale and language). */
	const TRANSIENT_PREFIX = 'guloli_blog_posts';

	/** Option that holds the cache version; bumping it invalidates every cached list at once. */
	const VERSION_OPTION = 'guloli_blog_cache_version';

	/** Cache lifetime in seconds. */
	const CACHE_TTL = 300;

	/** Smallest number of posts that can be shown. */
	const MIN_COUNT = 1;

	/** Largest number of posts that can be shown (also the size of the cached list). */
	const MAX_COUNT = 20;

	/** Registers the hooks that drop the cache when posts change. */
	public static function register(): void {
		add_action( 'save_post', array( __CLASS__, 'maybe_flush_cache' ) );
		add_action( 'delete_post', array( __CLASS__, 'maybe_flush_cache' ) );
		add_action( 'trashed_post', array( __CLASS__, 'maybe_flush_cache' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'maybe_flush_cache' ) );
	}

	/**
	 * Drops the cache when a regular post changes (not pages, revisions or autosaves).
	 *
	 * @param int $post_id Post ID passed by the post hooks.
	 * @return void
	 */
	public static function maybe_flush_cache( $post_id ): void {
		$post_id = (int) $post_id;

		if ( 'post' !== get_post_type( $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		self::flush_cache();
	}

	/**
	 * Clamps a raw count to the allowed range.
	 *
	 * @param mixed $count Raw value.
	 * @return int
	 */
	public static function clamp_count( $count ): int {
		return max( self::MIN_COUNT, min( self::MAX_COUNT, (int) $count ) );
	}

	/**
	 * Returns the newest published posts, newest first.
	 *
	 * Always caches the MAX_COUNT newest posts and slices the list, so one
	 * transient serves every configured count.
	 *
	 * @param int $count Number of posts (clamped to 1–20).
	 * @return array<int, array{title: string, url: string}>
	 */
	public static function get_posts( int $count ): array {
		$count  = self::clamp_count( $count );
		$lang   = self::current_language();
		$key    = self::cache_key( $lang );
		$cached = get_transient( $key );

		if ( ! is_array( $cached ) ) {
			$cached = self::query_posts( $lang );
			set_transient( $key, $cached, self::CACHE_TTL );
		}

		return array_slice( $cached, 0, $count );
	}

	/**
	 * Drops the cached posts of every locale and language.
	 *
	 * Bumps the cache version instead of deleting single transients: the
	 * version is part of each key, so all entries become unreachable at once
	 * and expire on their own after CACHE_TTL.
	 *
	 * @return void
	 */
	public static function flush_cache(): void {
		update_option( self::VERSION_OPTION, self::cache_version() + 1, false );
	}

	/**
	 * Returns the current cache version.
	 *
	 * The option is deliberately not autoloaded: it is only read on pages that show the blog section.
	 *
	 * @internal Public so tests can reach it; not a supported API.
	 *
	 * @return int
	 */
	public static function cache_version(): int {
		return max( 0, (int) get_option( self::VERSION_OPTION, 0 ) );
	}

	/**
	 * Returns the language code of the active multilingual plugin, if any.
	 *
	 * Reads Polylang (`pll_current_language()`) and WPML (`wpml_current_language`
	 * filter); both are optional and nothing is required. TranslatePress and
	 * plain locale switching are covered by the locale in the cache key.
	 *
	 * @return string Language code, or an empty string when no plugin reports one.
	 */
	public static function current_language(): string {
		$lang = '';

		if ( function_exists( 'pll_current_language' ) ) {
			$lang = pll_current_language();
		} else {
			// WPML (and compatible plugins) answer this filter; without one the default stays.
			$lang = apply_filters( 'wpml_current_language', '' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML filter.
		}

		return is_string( $lang ) ? sanitize_key( $lang ) : '';
	}

	/**
	 * Builds the transient name for the current locale, language and cache version.
	 *
	 * @internal Public so tests can reach it; not a supported API.
	 *
	 * @param string $lang Language code from current_language().
	 * @return string Transient name (prefix plus a hash, well below the 172 character limit).
	 */
	public static function cache_key( string $lang = '' ): string {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();

		return self::TRANSIENT_PREFIX . '_' . md5( $locale . '|' . $lang . '|' . self::cache_version() );
	}

	/**
	 * Queries the newest published posts.
	 *
	 * @param string $lang Language code to query (only Polylang needs it passed; WPML filters on its own).
	 * @return array<int, array{title: string, url: string}>
	 */
	private static function query_posts( string $lang = '' ): array {
		$args = array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => self::MAX_COUNT,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'has_password'           => false,
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		if ( '' !== $lang && function_exists( 'pll_current_language' ) ) {
			$args['lang'] = $lang;
		}

		$query = new WP_Query( $args );

		$posts = array();
		foreach ( $query->posts as $post ) {
			$title = trim( wp_strip_all_tags( get_the_title( $post ) ) );
			$url   = get_permalink( $post );
			if ( '' === $title || ! is_string( $url ) || '' === $url ) {
				continue;
			}
			$posts[] = array(
				'title' => $title,
				'url'   => $url,
			);
		}

		return $posts;
	}
}
