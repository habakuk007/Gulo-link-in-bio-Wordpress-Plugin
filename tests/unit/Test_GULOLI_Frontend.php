<?php
/**
 * Unit tests for GULOLI_Frontend::filter_jetpack_open_graph().
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/class-guloli-settings.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-guloli-frontend.php';

/**
 * Test_GULOLI_Frontend class
 */
final class Test_GULOLI_Frontend extends TestCase {

	/**
	 * Sets up Brain\Monkey.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\stubs(
			array(
				'get_bloginfo' => '',
				'__'           => null,
			)
		);
		Functions\when( 'wp_parse_args' )->alias(
			static function ( $args, $defaults ) {
				return array_merge( $defaults, $args );
			}
		);
	}

	/**
	 * Tears down Brain\Monkey.
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Stubs the saved page ID and the current page check.
	 *
	 * @param int  $page_id Designated page ID.
	 * @param bool $is_page Whether is_page() matches.
	 */
	private function stub_page( int $page_id, bool $is_page ): void {
		Functions\when( 'get_option' )->justReturn( array( 'page_id' => $page_id ) );
		Functions\when( 'is_page' )->justReturn( $is_page );
	}

	/**
	 * Jetpack Open Graph output is switched off on the link-in-bio page.
	 */
	public function test_jetpack_open_graph_disabled_on_lib_page(): void {
		$this->stub_page( 7, true );

		$this->assertFalse( ( new GULOLI_Frontend() )->filter_jetpack_open_graph( true ) );
	}

	/**
	 * Other pages keep Jetpack's value untouched.
	 */
	public function test_jetpack_open_graph_untouched_elsewhere(): void {
		$this->stub_page( 7, false );

		$frontend = new GULOLI_Frontend();
		$this->assertTrue( $frontend->filter_jetpack_open_graph( true ) );
		$this->assertFalse( $frontend->filter_jetpack_open_graph( false ) );
	}

	/**
	 * Without a designated page nothing is touched.
	 */
	public function test_jetpack_open_graph_untouched_without_page(): void {
		$this->stub_page( 0, true );

		$this->assertTrue( ( new GULOLI_Frontend() )->filter_jetpack_open_graph( true ) );
	}
}
