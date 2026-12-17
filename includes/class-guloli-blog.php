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
 * link-in-bio page. The result is cached for five minutes; the cache is
 * dropped whenever a post is saved, trashed or deleted.
 */
class GULOLI_Blog {

	/** Transient that holds the cached posts. */
	const TRANSIENT = 'guloli_blog_posts';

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
		$cached = get_transient( self::TRANSIENT );

		if ( ! is_array( $cached ) ) {
			$cached = self::query_posts();
			set_transient( self::TRANSIENT, $cached, self::CACHE_TTL );
		}

		return array_slice( $cached, 0, $count );
	}

	/**
	 * Drops the cached posts unconditionally.
	 *
	 * @return void
	 */
	public static function flush_cache(): void {
		delete_transient( self::TRANSIENT );
	}

	/**
	 * Queries the newest published posts.
	 *
	 * @return array<int, array{title: string, url: string}>
	 */
	private static function query_posts(): array {
		$query = new WP_Query(
			array(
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
			)
		);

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
