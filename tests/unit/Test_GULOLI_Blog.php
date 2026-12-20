<?php
/**
 * Unit tests for GULOLI_Blog (count clamping, cache behaviour, hooks).
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * Test_GULOLI_Blog class
 */
final class Test_GULOLI_Blog extends TestCase {

	/**
	 * Sets up Brain\Monkey.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		// An earlier test may have defined Polylang's function globally; report no language either way.
		if ( function_exists( 'pll_current_language' ) ) {
			Functions\when( 'pll_current_language' )->justReturn( '' );
		}
	}

	/**
	 * Tears down Brain\Monkey.
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * The count is clamped to 1–20.
	 */
	public function test_clamp_count(): void {
		$this->assertSame( 1, GULOLI_Blog::clamp_count( 0 ) );
		$this->assertSame( 1, GULOLI_Blog::clamp_count( -3 ) );
		$this->assertSame( 20, GULOLI_Blog::clamp_count( 500 ) );
		$this->assertSame( 12, GULOLI_Blog::clamp_count( '12' ) );
	}

	/**
	 * A cache hit is sliced to the requested count and runs no query.
	 */
	public function test_get_posts_uses_cache_and_slices(): void {
		$cached = array();
		for ( $i = 1; $i <= 10; $i++ ) {
			$cached[] = array(
				'title' => "Post {$i}",
				'url'   => "https://example.com/{$i}/",
			);
		}
		Functions\when( 'get_option' )->justReturn( 0 );
		Functions\when( 'determine_locale' )->justReturn( 'en_US' );
		Functions\when( 'sanitize_key' )->returnArg();
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\expect( 'get_transient' )->once()->with( GULOLI_Blog::cache_key() )->andReturn( $cached );
		Functions\expect( 'set_transient' )->never();

		$posts = GULOLI_Blog::get_posts( 3 );

		$this->assertCount( 3, $posts );
		$this->assertSame( 'Post 1', $posts[0]['title'] );
	}

	/**
	 * Flushing bumps the version option (no autoload), which invalidates every locale at once.
	 */
	public function test_flush_cache_bumps_version(): void {
		Functions\when( 'get_option' )->justReturn( 4 );
		Functions\expect( 'update_option' )->once()->with( 'guloli_blog_cache_version', 5, false );
		Functions\expect( 'delete_transient' )->never();

		GULOLI_Blog::flush_cache();
		$this->addToAssertionCount( 1 ); // The Brain\Monkey expectations above are verified on tearDown.
	}

	/**
	 * The cache key differs per locale and language and changes with the version.
	 */
	public function test_cache_key_varies_by_locale_language_and_version(): void {
		$locale  = 'en_US';
		$version = 0;
		Functions\when( 'determine_locale' )->alias(
			static function () use ( &$locale ) {
				return $locale;
			}
		);
		Functions\when( 'get_option' )->alias(
			static function () use ( &$version ) {
				return $version;
			}
		);

		$en      = GULOLI_Blog::cache_key();
		$locale  = 'de_DE';
		$de      = GULOLI_Blog::cache_key();
		$de_l    = GULOLI_Blog::cache_key( 'de' );
		$version = 1;
		$de_v    = GULOLI_Blog::cache_key();

		$this->assertCount( 4, array_unique( array( $en, $de, $de_l, $de_v ) ) );
		$this->assertStringStartsWith( 'guloli_blog_posts_', $en );
		$this->assertLessThan( 172, strlen( $en ) );
	}

	/**
	 * Without a multilingual plugin the language is empty; WPML's filter is honoured.
	 *
	 * Runs in its own process: Brain\Monkey defines pll_current_language() globally as soon as
	 * any test stubs it, and the Polylang branch would then win over the WPML one.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_current_language_falls_back_and_reads_wpml(): void {
		Functions\when( 'sanitize_key' )->alias(
			static function ( $value ) {
				return strtolower( preg_replace( '/[^a-z0-9_\\-]/i', '', (string) $value ) );
			}
		);
		Functions\when( 'apply_filters' )->returnArg( 2 );
		$this->assertSame( '', GULOLI_Blog::current_language() );

		Functions\when( 'apply_filters' )->justReturn( 'FR' );
		$this->assertSame( 'fr', GULOLI_Blog::current_language() );

		Functions\when( 'apply_filters' )->justReturn( null );
		$this->assertSame( '', GULOLI_Blog::current_language() );
	}

	/**
	 * Polylang's slug (a string by default) is used and sanitized.
	 */
	public function test_current_language_reads_polylang(): void {
		Functions\when( 'pll_current_language' )->justReturn( 'de' );
		Functions\when( 'sanitize_key' )->returnArg();

		$this->assertSame( 'de', GULOLI_Blog::current_language() );
	}

	/**
	 * The key is deterministic for identical inputs.
	 */
	public function test_cache_key_is_stable_for_same_inputs(): void {
		Functions\when( 'determine_locale' )->justReturn( 'en_US' );
		Functions\when( 'get_option' )->justReturn( 2 );

		$this->assertSame( GULOLI_Blog::cache_key( 'en' ), GULOLI_Blog::cache_key( 'en' ) );
	}

	/**
	 * A regular post flushes the cache; pages, revisions and autosaves do not.
	 */
	public function test_maybe_flush_cache_only_for_regular_posts(): void {
		Functions\when( 'get_post_type' )->alias(
			static function ( $id ) {
				return 2 === $id ? 'page' : 'post';
			}
		);
		Functions\when( 'wp_is_post_revision' )->alias(
			static function ( $id ) {
				return 3 === $id;
			}
		);
		Functions\when( 'wp_is_post_autosave' )->alias(
			static function ( $id ) {
				return 4 === $id;
			}
		);
		Functions\when( 'get_option' )->justReturn( 0 );
		Functions\expect( 'update_option' )->once()->with( 'guloli_blog_cache_version', 1, false );

		GULOLI_Blog::maybe_flush_cache( 1 );
		GULOLI_Blog::maybe_flush_cache( 2 );
		GULOLI_Blog::maybe_flush_cache( 3 );
		GULOLI_Blog::maybe_flush_cache( 4 );
		$this->addToAssertionCount( 1 ); // The update_option expectation is verified on tearDown.
	}

	/**
	 * The cache is dropped on save, delete, trash and untrash.
	 */
	public function test_register_hooks_flush_on_post_changes(): void {
		GULOLI_Blog::register();

		foreach ( array( 'save_post', 'delete_post', 'trashed_post', 'untrashed_post' ) as $hook ) {
			$this->assertNotFalse( has_action( $hook, array( 'GULOLI_Blog', 'maybe_flush_cache' ) ), $hook );
		}
	}
}
