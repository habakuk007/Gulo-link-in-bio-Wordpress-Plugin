<?php
/**
 * Unit tests for GULOLI_Plugin (upgrade repair, user-cap cleanup, deactivation).
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * Test_GULOLI_Plugin class
 */
final class Test_GULOLI_Plugin extends TestCase {

	/**
	 * Sets up Brain\Monkey and resets the stubs.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		WP_User::$calls         = array();
		WP_User::$roles_by_id   = array();
		WP_User_Query::$results = array();
		WP_User_Query::$queries = array();

		global $wpdb;
		$wpdb = new class() {
			/**
			 * Table prefix of the current blog.
			 *
			 * @return string
			 */
			public function get_blog_prefix() {
				return 'wp_';
			}
		};
	}

	/**
	 * Tears down Brain\Monkey.
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Builds the plugin without running the constructor hooks.
	 *
	 * @return GULOLI_Plugin
	 */
	private function plugin(): GULOLI_Plugin {
		return ( new ReflectionClass( GULOLI_Plugin::class ) )->newInstanceWithoutConstructor();
	}

	/**
	 * Stubs init()'s collaborators that are irrelevant here.
	 */
	private function stub_boot(): void {
		Functions\when( 'is_admin' )->justReturn( false );
		Functions\when( 'wp_get_current_user' )->alias(
			static function () {
				return new WP_User( 7 );
			}
		);
		if ( ! class_exists( 'GULOLI_Frontend' ) ) {
			eval( 'class GULOLI_Frontend {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test stub.
		}
	}

	/**
	 * Missing role cap: the current user's caps are rebuilt in memory, add_cap is never called.
	 */
	public function test_init_repair_refreshes_in_memory_without_add_cap(): void {
		$role = new WP_Role();
		Functions\when( 'get_role' )->justReturn( $role );
		Functions\when( 'get_option' )->justReturn( '1' ); // Cleanup flag already set.
		$this->stub_boot();
		$this->stubClasses();

		$this->plugin()->init();

		$this->assertTrue( $role->has_cap( 'guloli_manage_settings' ) );
		$this->assertTrue( $role->has_cap( 'guloli_manage_design' ) );
		$this->assertContains( 'get_role_caps:7', WP_User::$calls );
		foreach ( WP_User::$calls as $call ) {
			$this->assertStringStartsNotWith( 'add_cap', $call );
		}
	}

	/**
	 * Caps present on the role: no repair, no refresh.
	 */
	public function test_init_without_missing_cap_does_not_touch_the_user(): void {
		$role = new WP_Role();
		$role->add_cap( 'guloli_manage_settings' );
		$role->add_cap( 'guloli_manage_design' );
		Functions\when( 'get_role' )->justReturn( $role );
		Functions\when( 'get_option' )->justReturn( '1' );
		$this->stub_boot();
		$this->stubClasses();

		$this->plugin()->init();

		$this->assertSame( array(), WP_User::$calls );
	}

	/**
	 * The one-time cleanup runs when the flag is unset and stores the flag.
	 */
	public function test_init_runs_cleanup_once_and_sets_flag(): void {
		$role = new WP_Role();
		$role->add_cap( 'guloli_manage_settings' );
		$role->add_cap( 'guloli_manage_design' );
		Functions\when( 'get_role' )->justReturn( $role );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\expect( 'update_option' )->once()->with( GULOLI_Plugin::OPTION_USER_CAPS_CLEANED, '1' );
		$this->stub_boot();
		$this->stubClasses();

		$this->plugin()->init();

		$this->assertCount( 2, WP_User_Query::$queries );
	}

	/**
	 * Cleanup: design cap goes from everyone; settings cap only from admins and editors.
	 */
	public function test_cleanup_policy(): void {
		WP_User::$roles_by_id                             = array(
			1 => array( 'administrator' ),
			2 => array( 'editor' ),
			3 => array( 'subscriber' ),
		);
		WP_User_Query::$results['guloli_manage_design']   = array( 1, 2, 3 );
		WP_User_Query::$results['guloli_manage_settings'] = array( 1, 2, 3 );

		GULOLI_Plugin::cleanup_leaked_user_caps();

		$this->assertSame(
			array(
				'remove_cap:1:guloli_manage_design',
				'remove_cap:2:guloli_manage_design',
				'remove_cap:3:guloli_manage_design',
				'remove_cap:1:guloli_manage_settings',
				'remove_cap:2:guloli_manage_settings',
			),
			WP_User::$calls
		);
		$this->assertSame( 'wp_capabilities', WP_User_Query::$queries[0]['meta_key'] );
	}

	/**
	 * Deactivate: roles and every user holding a cap directly are cleaned.
	 */
	public function test_deactivate_removes_caps_from_roles_and_all_users(): void {
		$admin  = new WP_Role();
		$editor = new WP_Role();
		$admin->add_cap( 'guloli_manage_settings' );
		$admin->add_cap( 'guloli_manage_design' );
		$editor->add_cap( 'guloli_manage_settings' );
		Functions\when( 'get_role' )->alias(
			static function ( $name ) use ( $admin, $editor ) {
				return 'administrator' === $name ? $admin : $editor;
			}
		);
		WP_User::$roles_by_id                             = array( 3 => array( 'subscriber' ) );
		WP_User_Query::$results['guloli_manage_settings'] = array( 3 );

		GULOLI_Plugin::deactivate();

		$this->assertFalse( $admin->has_cap( 'guloli_manage_design' ) );
		$this->assertFalse( $editor->has_cap( 'guloli_manage_settings' ) );
		$this->assertSame( array( 'remove_cap:3:guloli_manage_settings' ), WP_User::$calls );
	}

	/**
	 * Defines empty stand-ins for the classes init() instantiates.
	 */
	private function stubClasses(): void {
		foreach ( array( 'GULOLI_Admin' ) as $name ) {
			if ( ! class_exists( $name ) ) {
				eval( "class {$name} {}" ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test stub.
			}
		}
		Functions\when( 'add_action' )->justReturn( true );
	}
}
