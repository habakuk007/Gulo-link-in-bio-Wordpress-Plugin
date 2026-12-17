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
		Functions\expect( 'get_transient' )->once()->with( 'guloli_blog_posts' )->andReturn( $cached );
		Functions\expect( 'set_transient' )->never();

		$posts = GULOLI_Blog::get_posts( 3 );

		$this->assertCount( 3, $posts );
		$this->assertSame( 'Post 1', $posts[0]['title'] );
	}

	/**
	 * Flushing deletes the transient.
	 */
	public function test_flush_cache_deletes_transient(): void {
		Functions\expect( 'delete_transient' )->once()->with( 'guloli_blog_posts' );

		GULOLI_Blog::flush_cache();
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
		Functions\expect( 'delete_transient' )->once()->with( 'guloli_blog_posts' );

		GULOLI_Blog::maybe_flush_cache( 1 );
		GULOLI_Blog::maybe_flush_cache( 2 );
		GULOLI_Blog::maybe_flush_cache( 3 );
		GULOLI_Blog::maybe_flush_cache( 4 );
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
