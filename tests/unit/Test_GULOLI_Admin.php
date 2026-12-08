<?php
/**
 * Unit tests for the capability used to save the settings in GULOLI_Admin.
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/class-guloli-settings.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-guloli-admin.php';

/**
 * Test_GULOLI_Admin class
 */
final class Test_GULOLI_Admin extends TestCase {

	/**
	 * Sets up Brain\Monkey.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		if ( ! defined( 'GULOLI_PLUGIN_BASENAME' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Same constant as in the plugin.
			define( 'GULOLI_PLUGIN_BASENAME', 'gulo-link-in-bio/gulo-link-in-bio.php' );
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
	 * The save capability filter for the settings group is registered.
	 */
	public function test_constructor_registers_the_save_capability_filter(): void {
		$admin = new GULOLI_Admin();

		$this->assertNotFalse(
			has_filter( 'option_page_capability_' . GULOLI_Admin::SETTINGS_GROUP, array( $admin, 'settings_capability' ) )
		);
	}

	/**
	 * Saving requires the plugin capability, never manage_options.
	 */
	public function test_settings_capability_is_the_plugin_capability(): void {
		$admin = new GULOLI_Admin();

		$this->assertSame( 'guloli_manage_settings', $admin->settings_capability() );
	}
}
