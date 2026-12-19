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

	/**
	 * Stubs the escaping and translation functions the link markup uses.
	 */
	private function stub_output_functions(): void {
		Monkey\Functions\stubEscapeFunctions();
		Monkey\Functions\stubTranslationFunctions();
	}

	/**
	 * Captures the output of render_view_page_link().
	 *
	 * @param int $page_id Saved page ID.
	 * @return string Printed HTML.
	 */
	private function render_link( int $page_id ): string {
		$admin = new GULOLI_Admin();
		ob_start();
		$admin->render_view_page_link( $page_id );
		return (string) ob_get_clean();
	}

	/**
	 * A published page yields its permalink.
	 */
	public function test_view_page_url_is_the_permalink_of_a_published_page(): void {
		Monkey\Functions\expect( 'get_post_status' )->once()->with( 42 )->andReturn( 'publish' );
		Monkey\Functions\expect( 'get_permalink' )->once()->with( 42 )->andReturn( 'https://example.com/links/' );

		$this->assertSame( 'https://example.com/links/', GULOLI_Admin::get_view_page_url( 42 ) );
	}

	/**
	 * No page selected yields no URL and never asks for a permalink.
	 */
	public function test_view_page_url_is_empty_without_a_page(): void {
		Monkey\Functions\expect( 'get_post_status' )->never();
		Monkey\Functions\expect( 'get_permalink' )->never();

		$this->assertSame( '', GULOLI_Admin::get_view_page_url( 0 ) );
	}

	/**
	 * Unpublished or missing pages yield no URL.
	 *
	 * @dataProvider unpublished_status_provider
	 *
	 * @param string|false $status Post status returned by get_post_status().
	 */
	public function test_view_page_url_is_empty_for_unpublished_pages( $status ): void {
		Monkey\Functions\expect( 'get_post_status' )->once()->with( 7 )->andReturn( $status );
		Monkey\Functions\expect( 'get_permalink' )->never();

		$this->assertSame( '', GULOLI_Admin::get_view_page_url( 7 ) );
	}

	/**
	 * Post statuses that must not produce a link.
	 *
	 * @return array<string, array{0: string|false}>
	 */
	public function unpublished_status_provider(): array {
		return array(
			'draft'   => array( 'draft' ),
			'private' => array( 'private' ),
			'trash'   => array( 'trash' ),
			'missing' => array( false ),
		);
	}

	/**
	 * A failed permalink lookup yields no URL.
	 */
	public function test_view_page_url_is_empty_when_permalink_fails(): void {
		Monkey\Functions\when( 'get_post_status' )->justReturn( 'publish' );
		Monkey\Functions\when( 'get_permalink' )->justReturn( false );

		$this->assertSame( '', GULOLI_Admin::get_view_page_url( 42 ) );
	}

	/**
	 * The link opens the page in a new tab and announces it to screen readers.
	 */
	public function test_render_prints_new_tab_link_for_a_published_page(): void {
		$this->stub_output_functions();
		Monkey\Functions\when( 'get_post_status' )->justReturn( 'publish' );
		Monkey\Functions\when( 'get_permalink' )->justReturn( 'https://example.com/links/' );

		$html = $this->render_link( 42 );

		$this->assertStringContainsString( 'href="https://example.com/links/"', $html );
		$this->assertStringContainsString( 'target="_blank"', $html );
		$this->assertStringContainsString( 'rel="noopener"', $html );
		$this->assertStringContainsString( 'aria-label="View page (opens in new tab)"', $html );
		$this->assertStringContainsString( '>View page<', $html );
		$this->assertStringNotContainsString( 'lib-view-page-hint', $html );
	}

	/**
	 * Without a selected page a hint is shown instead of a link.
	 */
	public function test_render_prints_select_hint_without_a_page(): void {
		$this->stub_output_functions();

		$html = $this->render_link( 0 );

		$this->assertStringNotContainsString( '<a ', $html );
		$this->assertStringContainsString( 'lib-view-page-hint', $html );
		$this->assertStringContainsString( 'Select a page above and save the settings to view it.', $html );
	}

	/**
	 * With an unpublished page a publish hint is shown instead of a link.
	 */
	public function test_render_prints_publish_hint_for_an_unpublished_page(): void {
		$this->stub_output_functions();
		Monkey\Functions\when( 'get_post_status' )->justReturn( 'draft' );

		$html = $this->render_link( 7 );

		$this->assertStringNotContainsString( '<a ', $html );
		$this->assertStringContainsString( 'Publish the selected page to view it.', $html );
	}

	/**
	 * A trashed or deleted page asks for another page instead of publishing.
	 *
	 * @dataProvider gone_status_provider
	 *
	 * @param string|false $status Post status returned by get_post_status().
	 */
	public function test_render_prints_gone_hint_for_a_trashed_or_deleted_page( $status ): void {
		$this->stub_output_functions();
		Monkey\Functions\when( 'get_post_status' )->justReturn( $status );

		$html = $this->render_link( 7 );

		$this->assertStringNotContainsString( '<a ', $html );
		$this->assertStringContainsString( 'The selected page no longer exists.', $html );
		$this->assertStringNotContainsString( 'Publish the selected page', $html );
	}

	/**
	 * Post statuses of a page that can no longer be published.
	 *
	 * @return array<string, array{0: string|false}>
	 */
	public function gone_status_provider(): array {
		return array(
			'trash'   => array( 'trash' ),
			'missing' => array( false ),
		);
	}

	/**
	 * Locale to documentation URL mapping, English as fallback.
	 *
	 * @dataProvider docs_url_provider
	 *
	 * @param string $locale   WordPress locale.
	 * @param string $expected Expected language folder.
	 */
	public function test_get_docs_url_maps_locale_to_language( string $locale, string $expected ): void {
		$this->assertSame(
			'https://habakuk007.github.io/Gulo-link-in-bio-Wordpress-Plugin/user/' . $expected . '/',
			GULOLI_Admin::get_docs_url( $locale )
		);
	}

	/**
	 * Locales and the expected guide language.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function docs_url_provider(): array {
		return array(
			'german'        => array( 'de_DE', 'de' ),
			'german formal' => array( 'de_DE_formal', 'de' ),
			'swiss german'  => array( 'de_CH', 'de' ),
			'french'        => array( 'fr_FR', 'fr' ),
			'spanish'       => array( 'es_MX', 'es' ),
			'ukrainian'     => array( 'uk', 'uk' ),
			'english'       => array( 'en_US', 'en' ),
			'other'         => array( 'ja', 'en' ),
			'empty'         => array( '', 'en' ),
		);
	}
}
