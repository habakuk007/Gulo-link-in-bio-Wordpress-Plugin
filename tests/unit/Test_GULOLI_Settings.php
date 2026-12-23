<?php
/**
 * Unit tests for GULOLI_Settings.
 *
 * WordPress functions are stubbed with Brain\Monkey — no WP environment needed.
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * Test_GULOLI_Settings_Unit class
 */
final class Test_GULOLI_Settings extends TestCase {

	/**
	 * Whether the simulated user holds guloli_manage_design (administrator).
	 *
	 * @var bool
	 */
	private bool $can_design = true;

	/**
	 * Sets up Brain\Monkey before each test.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'current_user_can' )->alias(
			function ( $cap ) {
				return GULOLI_Settings::CAP_DESIGN === $cap ? $this->can_design : true;
			}
		);
	}

	/**
	 * Tears down Brain\Monkey after each test.
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	// ── Helpers ───────────────────────────────────────────────────────────

	/**
	 * Registers Brain\Monkey aliases that mimic real WP sanitisation functions.
	 */
	private function stub_sanitizers(): void {
		Functions\when( 'absint' )->alias(
			function ( $val ) {
				return abs( (int) $val );
			}
		);
		Functions\when( 'sanitize_text_field' )->alias(
			function ( $val ) {
				return trim( wp_strip_all_tags( (string) $val ) );
			}
		);
		Functions\when( 'sanitize_hex_color' )->alias(
			function ( $color ) {
				return preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color ) ? $color : null;
			}
		);
		Functions\when( 'esc_url_raw' )->alias(
			function ( $url ) {
				$url      = trim( (string) $url );
				$filtered = filter_var( $url, FILTER_SANITIZE_URL );
				return false !== $filtered ? $filtered : '';
			}
		);
		Functions\when( 'wp_strip_all_tags' )->alias( 'strip_tags' );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
	}

	// ── get_defaults ──────────────────────────────────────────────────────

	/**
	 * Tests that get_defaults returns all expected keys.
	 */
	public function test_get_defaults_contains_all_expected_keys(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '' );

		$defaults = GULOLI_Settings::get_defaults();
		$expected = array(
			'page_id',
			'profile_name',
			'profile_bio',
			'profile_image',
			'background_type',
			'background_image',
			'background_color',
			'gradient_start',
			'gradient_end',
			'button_style',
			'button_bg_color',
			'button_text_color',
			'profile_text_color',
			'seo_noindex',
			'clean_mode',
			'imprint_url',
			'privacy_url',
			'profile_type',
			'links_open_new_tab',
		);

		foreach ( $expected as $key ) {
			$this->assertArrayHasKey( $key, $defaults, "Missing key: {$key}" );
		}
	}

	/**
	 * Tests that seo_noindex defaults to false.
	 */
	public function test_get_defaults_seo_noindex_is_false(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '' );

		$this->assertFalse( GULOLI_Settings::get_defaults()['seo_noindex'] );
	}

	/**
	 * Tests that clean_mode defaults to false.
	 */
	public function test_get_defaults_clean_mode_is_false(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '' );

		$this->assertFalse( GULOLI_Settings::get_defaults()['clean_mode'] );
	}

	/**
	 * Tests that clean_mode is true for a checked checkbox and false when absent or empty.
	 */
	public function test_sanitize_settings_clean_mode(): void {
		$this->assertTrue( GULOLI_Settings::sanitize_settings( array( 'clean_mode' => '1' ) )['clean_mode'] );
		$this->assertFalse( GULOLI_Settings::sanitize_settings( array() )['clean_mode'] );
		$this->assertFalse( GULOLI_Settings::sanitize_settings( array( 'clean_mode' => '' ) )['clean_mode'] );
	}

	/**
	 * Tests that page_id defaults to zero.
	 */
	public function test_get_defaults_page_id_is_zero(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '' );

		$this->assertSame( 0, GULOLI_Settings::get_defaults()['page_id'] );
	}

	/**
	 * Tests that get_defaults uses get_bloginfo for profile name and bio.
	 */
	public function test_get_defaults_uses_bloginfo_for_name_and_bio(): void {
		Functions\expect( 'get_bloginfo' )
			->twice()
			->andReturnValues( array( 'My Site', 'Just another site' ) );

		$defaults = GULOLI_Settings::get_defaults();

		$this->assertSame( 'My Site', $defaults['profile_name'] );
		$this->assertSame( 'Just another site', $defaults['profile_bio'] );
	}

	// ── sanitize_settings — general ───────────────────────────────────────
	/**
	 * Tests that sanitize_settings returns defaults for non-array input.
	 */ public function test_sanitize_settings_returns_defaults_for_non_array(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '' );

		$result = GULOLI_Settings::sanitize_settings( 'not-an-array' );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'page_id', $result );
}

	/**
	 * Tests that sanitize_settings returns defaults for null input.
	 */
public function test_sanitize_settings_returns_defaults_for_null(): void {
	Functions\when( 'get_bloginfo' )->justReturn( '' );

	$result = GULOLI_Settings::sanitize_settings( null );

	$this->assertIsArray( $result );
}

	// ── sanitize_settings — page_id ───────────────────────────────────────
	/**
	 * Tests that page_id string is cast to int.
	 */ public function test_sanitize_settings_page_id_string_cast_to_int(): void {
		$this->stub_sanitizers();

		$result = GULOLI_Settings::sanitize_settings( array( 'page_id' => '42' ) );

		$this->assertSame( 42, $result['page_id'] );
}

	/**
	 * Tests that a negative page_id becomes positive.
	 */
public function test_sanitize_settings_page_id_negative_becomes_positive(): void {
	$this->stub_sanitizers();

	$result = GULOLI_Settings::sanitize_settings( array( 'page_id' => '-7' ) );

	$this->assertSame( 7, $result['page_id'] );
}

	/**
	 * Tests that letters are stripped from an alphanumeric page_id.
	 */
public function test_sanitize_settings_page_id_alphanumeric_strips_letters(): void {
	$this->stub_sanitizers();

	$result = GULOLI_Settings::sanitize_settings( array( 'page_id' => '10abc' ) );

	$this->assertSame( 10, $result['page_id'] );
}

	// ── sanitize_settings — seo_noindex ──────────────────────────────────
	/**
	 * Tests that seo_noindex is true when value is 1.
	 */ public function test_sanitize_settings_seo_noindex_true_when_value_is_1(): void {
		$result = GULOLI_Settings::sanitize_settings( array( 'seo_noindex' => '1' ) );

		$this->assertTrue( $result['seo_noindex'] );
}

	/**
	 * Tests that seo_noindex is false when absent.
	 */
public function test_sanitize_settings_seo_noindex_false_when_absent(): void {
	$result = GULOLI_Settings::sanitize_settings( array() );

	$this->assertFalse( $result['seo_noindex'] );
}

	/**
	 * Tests that seo_noindex is false when given an empty string.
	 */
public function test_sanitize_settings_seo_noindex_false_when_empty_string(): void {
	$result = GULOLI_Settings::sanitize_settings( array( 'seo_noindex' => '' ) );

	$this->assertFalse( $result['seo_noindex'] );
}

	// ── sanitize_settings — text fields ──────────────────────────────────
	/**
	 * Tests that HTML is stripped from profile_name.
	 */ public function test_sanitize_settings_strips_html_from_profile_name(): void {
		$this->stub_sanitizers();

		$result = GULOLI_Settings::sanitize_settings( array( 'profile_name' => '<b>Stefan</b>' ) );

		$this->assertSame( 'Stefan', $result['profile_name'] );
}

	/**
	 * Tests that a script tag is stripped from profile_bio.
	 */
public function test_sanitize_settings_strips_script_tag_from_bio(): void {
	$this->stub_sanitizers();

	$result = GULOLI_Settings::sanitize_settings( array( 'profile_bio' => '<script>alert(1)</script>Bio' ) );

	$this->assertSame( 'alert(1)Bio', $result['profile_bio'] );
}

	/**
	 * Tests that whitespace is trimmed from text fields.
	 */
public function test_sanitize_settings_trims_whitespace_from_text_fields(): void {
	$this->stub_sanitizers();

	$result = GULOLI_Settings::sanitize_settings( array( 'profile_name' => '  Stefan  ' ) );

	$this->assertSame( 'Stefan', $result['profile_name'] );
}

	// ── sanitize_settings — color fields ─────────────────────────────────
	/**
	 * Tests that a valid six-digit hex color is accepted.
	 */ public function test_sanitize_settings_accepts_valid_six_digit_hex(): void {
		$this->stub_sanitizers();

		$result = GULOLI_Settings::sanitize_settings( array( 'button_bg_color' => '#1a2b3c' ) );

		$this->assertSame( '#1a2b3c', $result['button_bg_color'] );
}

	/**
	 * Tests that a valid three-digit hex color is accepted.
	 */
public function test_sanitize_settings_accepts_valid_three_digit_hex(): void {
	$this->stub_sanitizers();

	$result = GULOLI_Settings::sanitize_settings( array( 'gradient_start' => '#fff' ) );

	$this->assertSame( '#fff', $result['gradient_start'] );
}

	/**
	 * Tests that an invalid color string is rejected.
	 */
public function test_sanitize_settings_rejects_invalid_color_string(): void {
	$this->stub_sanitizers();

	$result = GULOLI_Settings::sanitize_settings( array( 'button_bg_color' => 'red' ) );

	$this->assertArrayNotHasKey( 'button_bg_color', $result );
}

	/**
	 * Tests that a hex color without a hash prefix is rejected.
	 */
public function test_sanitize_settings_rejects_color_without_hash(): void {
	$this->stub_sanitizers();

	$result = GULOLI_Settings::sanitize_settings( array( 'button_bg_color' => 'ffffff' ) );

	$this->assertArrayNotHasKey( 'button_bg_color', $result );
}

	// ── sanitize_settings — URL fields ───────────────────────────────────
	/**
	 * Tests that a valid profile image URL is accepted.
	 */ public function test_sanitize_settings_accepts_valid_profile_image_url(): void {
		$this->stub_sanitizers();

		$result = GULOLI_Settings::sanitize_settings( array( 'profile_image' => 'https://example.com/avatar.jpg' ) );

		$this->assertSame( 'https://example.com/avatar.jpg', $result['profile_image'] );
}

	/**
	 * Tests that whitespace is trimmed from URL fields.
	 */
public function test_sanitize_settings_trims_whitespace_from_url(): void {
	$this->stub_sanitizers();

	$result = GULOLI_Settings::sanitize_settings( array( 'imprint_url' => '  https://example.com/imprint  ' ) );

	$this->assertSame( 'https://example.com/imprint', $result['imprint_url'] );
}

	/**
	 * Tests that a valid privacy URL is accepted.
	 */
public function test_sanitize_settings_accepts_valid_privacy_url(): void {
	$this->stub_sanitizers();

	$result = GULOLI_Settings::sanitize_settings( array( 'privacy_url' => 'https://example.com/privacy' ) );

	$this->assertSame( 'https://example.com/privacy', $result['privacy_url'] );
}

	// ── sanitize_links ────────────────────────────────────────────────────
	/**
	 * Tests that sanitize_links returns empty JSON for invalid JSON input.
	 */ public function test_sanitize_links_returns_empty_json_for_invalid_json(): void {
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );

		$result = GULOLI_Settings::sanitize_links( 'not-valid-json' );

		$this->assertSame( '[]', $result );
}

	/**
	 * Tests that sanitize_links returns empty JSON for null input.
	 */
public function test_sanitize_links_returns_empty_json_for_null(): void {
	Functions\when( 'wp_json_encode' )->alias( 'json_encode' );

	$result = GULOLI_Settings::sanitize_links( null );

	$this->assertSame( '[]', $result );
}

	/**
	 * Tests that an entry with empty title and URL is skipped.
	 */
public function test_sanitize_links_skips_entry_with_empty_title_and_url(): void {
	$this->stub_sanitizers();

	$input  = wp_json_encode(
		array(
			array(
				'title'  => '',
				'url'    => '',
				'active' => true,
			),
		)
	);
	$result = GULOLI_Settings::sanitize_links( $input );

	$this->assertSame( '[]', $result );
}

	/**
	 * Tests that non-array entries are skipped.
	 */
public function test_sanitize_links_skips_non_array_entries(): void {
	$this->stub_sanitizers();

	$input   = wp_json_encode(
		array(
			'not-an-array',
			array(
				'title' => 'GitHub',
				'url'   => 'https://github.com',
			),
		)
	);
	$result  = GULOLI_Settings::sanitize_links( $input );
	$decoded = json_decode( $result, true );

	$this->assertCount( 1, $decoded );
}

	/**
	 * Tests that a valid link is preserved after sanitization.
	 */
public function test_sanitize_links_preserves_valid_link(): void {
	$this->stub_sanitizers();

	$input   = wp_json_encode(
		array(
			array(
				'title'  => 'GitHub',
				'url'    => 'https://github.com',
				'active' => true,
			),
		)
	);
	$result  = GULOLI_Settings::sanitize_links( $input );
	$decoded = json_decode( $result, true );

	$this->assertCount( 1, $decoded );
	$this->assertSame( 'GitHub', $decoded[0]['title'] );
	$this->assertSame( 'https://github.com', $decoded[0]['url'] );
	$this->assertTrue( $decoded[0]['active'] );
}

	/**
	 * Tests that active defaults to true when absent.
	 */
public function test_sanitize_links_active_defaults_to_true_when_absent(): void {
	$this->stub_sanitizers();

	$input   = wp_json_encode(
		array(
			array(
				'title' => 'Link',
				'url'   => 'https://example.com',
			),
		)
	);
	$result  = GULOLI_Settings::sanitize_links( $input );
	$decoded = json_decode( $result, true );

	$this->assertTrue( $decoded[0]['active'] );
}

	/**
	 * Tests that active false is preserved.
	 */
public function test_sanitize_links_preserves_active_false(): void {
	$this->stub_sanitizers();

	$input   = wp_json_encode(
		array(
			array(
				'title'  => 'Link',
				'url'    => 'https://example.com',
				'active' => false,
			),
		)
	);
	$result  = GULOLI_Settings::sanitize_links( $input );
	$decoded = json_decode( $result, true );

	$this->assertFalse( $decoded[0]['active'] );
}

	/**
	 * Tests that HTML is stripped from link titles.
	 */
public function test_sanitize_links_strips_html_from_title(): void {
	$this->stub_sanitizers();

	$input   = wp_json_encode(
		array(
			array(
				'title'  => '<b>GitHub</b>',
				'url'    => 'https://github.com',
				'active' => true,
			),
		)
	);
	$result  = GULOLI_Settings::sanitize_links( $input );
	$decoded = json_decode( $result, true );

	$this->assertSame( 'GitHub', $decoded[0]['title'] );
}

	/**
	 * Tests that multiple valid links are preserved.
	 */
public function test_sanitize_links_preserves_multiple_valid_links(): void {
	$this->stub_sanitizers();

	$input = wp_json_encode(
		array(
			array(
				'title'  => 'GitHub',
				'url'    => 'https://github.com',
				'active' => true,
			),
			array(
				'title'  => 'LinkedIn',
				'url'    => 'https://linkedin.com',
				'active' => false,
			),
		)
	);

	$result  = GULOLI_Settings::sanitize_links( $input );
	$decoded = json_decode( $result, true );

	$this->assertCount( 2, $decoded );
	$this->assertSame( 'GitHub', $decoded[0]['title'] );
	$this->assertSame( 'LinkedIn', $decoded[1]['title'] );
	$this->assertFalse( $decoded[1]['active'] );
}

	/**
	 * Tests that an entry with a title but no URL is kept.
	 */
public function test_sanitize_links_entry_with_title_only_is_kept(): void {
	$this->stub_sanitizers();

	$input   = wp_json_encode(
		array(
			array(
				'title' => 'Label only',
				'url'   => '',
			),
		)
	);
	$result  = GULOLI_Settings::sanitize_links( $input );
	$decoded = json_decode( $result, true );

	$this->assertCount( 1, $decoded );
}

	// ── Sub-headings (type: heading) ──────────────────────────────────────

	/**
	 * Tests that a heading is kept with an empty URL even if one is submitted.
	 */
public function test_sanitize_links_keeps_heading_without_url(): void {
	$this->stub_sanitizers();

	$input   = wp_json_encode(
		array(
			array(
				'type'  => 'heading',
				'title' => '<b>Social</b>',
				'url'   => 'https://example.com',
			),
		)
	);
	$decoded = json_decode( GULOLI_Settings::sanitize_links( $input ), true );

	$this->assertCount( 1, $decoded );
	$this->assertSame( 'heading', $decoded[0]['type'] );
	$this->assertSame( 'Social', $decoded[0]['title'] );
	$this->assertSame( '', $decoded[0]['url'] );
	$this->assertTrue( $decoded[0]['active'] );
}

	/**
	 * Tests that a heading without a title is dropped.
	 */
public function test_sanitize_links_drops_heading_without_title(): void {
	$this->stub_sanitizers();

	$input = wp_json_encode(
		array(
			array(
				'type'  => 'heading',
				'title' => '  ',
			),
		)
	);

	$this->assertSame( '[]', GULOLI_Settings::sanitize_links( $input ) );
}

	/**
	 * Tests that entries without a type are saved as links (backwards compatible).
	 */
public function test_sanitize_links_defaults_missing_type_to_link(): void {
	$this->stub_sanitizers();

	$input   = wp_json_encode(
		array(
			array(
				'title' => 'GitHub',
				'url'   => 'https://github.com',
			),
		)
	);
	$decoded = json_decode( GULOLI_Settings::sanitize_links( $input ), true );

	$this->assertSame( 'link', $decoded[0]['type'] );
	$this->assertSame( 'https://github.com', $decoded[0]['url'] );
}

	/**
	 * Tests that an unknown type falls back to link and keeps its URL.
	 */
public function test_sanitize_links_unknown_type_is_a_link(): void {
	$this->stub_sanitizers();

	$input   = wp_json_encode(
		array(
			array(
				'type'  => 'banner',
				'title' => 'Site',
				'url'   => 'https://example.com',
			),
		)
	);
	$decoded = json_decode( GULOLI_Settings::sanitize_links( $input ), true );

	$this->assertSame( 'link', $decoded[0]['type'] );
	$this->assertSame( 'https://example.com', $decoded[0]['url'] );
}

	/**
	 * Tests that a link with an invalid URL but a title is not dropped.
	 */
public function test_sanitize_links_keeps_link_with_invalid_url(): void {
	$this->stub_sanitizers();
	Functions\when( 'esc_url_raw' )->justReturn( '' );

	$input   = wp_json_encode(
		array(
			array(
				'type'  => 'link',
				'title' => 'Broken',
				'url'   => 'javascript:alert(1)',
			),
		)
	);
	$decoded = json_decode( GULOLI_Settings::sanitize_links( $input ), true );

	$this->assertCount( 1, $decoded );
	$this->assertSame( '', $decoded[0]['url'] );
}

	/**
	 * Tests that get_links() treats stored items without type as links.
	 */
public function test_get_links_defaults_missing_type_to_link(): void {
	Functions\when( 'get_option' )->justReturn(
		'[{"title":"Old","url":"https://old.example","active":true},{"type":"heading","title":"H","url":"","active":true}]'
	);

	$links = GULOLI_Settings::get_links();

	$this->assertSame( 'link', $links[0]['type'] );
	$this->assertSame( 'heading', $links[1]['type'] );
}

	/**
	 * Tests that get_visible_items() drops inactive items and orphaned headings.
	 */
public function test_get_visible_items_drops_inactive_and_orphan_headings(): void {
	$items = array(
		array(
			'type'   => 'heading',
			'title'  => 'Empty section',
			'active' => true,
		),
		array(
			'type'   => 'heading',
			'title'  => 'Social',
			'active' => true,
		),
		array(
			'title'  => 'A',
			'url'    => 'https://a.example',
			'active' => true,
		),
		array(
			'title'  => 'Hidden',
			'url'    => 'https://h.example',
			'active' => false,
		),
		array(
			'type'   => 'heading',
			'title'  => 'Only hidden below',
			'active' => true,
		),
		array(
			'type'   => 'link',
			'title'  => 'B',
			'url'    => 'https://b.example',
			'active' => false,
		),
		array(
			'type'   => 'heading',
			'title'  => 'Inactive heading',
			'active' => false,
		),
	);

	$visible = GULOLI_Settings::get_visible_items( $items );

	$this->assertSame( array( 'Social', 'A' ), array_column( $visible, 'title' ) );
}

	// ── profile_type / links_open_new_tab (#98, #99) ─────────────────────

	/**
	 * Stubs sanitize_key() like WordPress (lowercase, a-z0-9_- only).
	 */
private function stub_sanitize_key(): void {
	Functions\when( 'sanitize_key' )->alias(
		static function ( $key ) {
			return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
		}
	);
}

	/**
	 * New settings default to the previous behaviour: person, links in a new tab.
	 */
public function test_get_defaults_profile_type_person_and_links_new_tab(): void {
	Functions\when( 'get_bloginfo' )->justReturn( '' );

	$defaults = GULOLI_Settings::get_defaults();

	$this->assertSame( 'person', $defaults['profile_type'] );
	$this->assertTrue( $defaults['links_open_new_tab'] );
}

	/**
	 * Allowed profile types are kept (case-normalized by sanitize_key()).
	 */
public function test_sanitize_settings_accepts_valid_profile_type(): void {
	$this->stub_sanitizers();
	$this->stub_sanitize_key();

	$this->assertSame( 'organization', GULOLI_Settings::sanitize_settings( array( 'profile_type' => 'organization' ) )['profile_type'] );
	$this->assertSame( 'person', GULOLI_Settings::sanitize_settings( array( 'profile_type' => 'Person' ) )['profile_type'] );
}

	/**
	 * Unknown or non-string profile types are dropped, so the default (person) applies.
	 */
public function test_sanitize_settings_rejects_invalid_profile_type(): void {
	$this->stub_sanitizers();
	$this->stub_sanitize_key();

	foreach ( array( 'company', '<script>', '', array( 'organization' ) ) as $value ) {
		$this->assertArrayNotHasKey( 'profile_type', GULOLI_Settings::sanitize_settings( array( 'profile_type' => $value ) ) );
	}
}

	/**
	 * The new-tab checkbox is true when checked and false when absent or empty.
	 */
public function test_sanitize_settings_links_open_new_tab_checkbox(): void {
	$this->stub_sanitizers();

	$this->assertTrue( GULOLI_Settings::sanitize_settings( array( 'links_open_new_tab' => '1' ) )['links_open_new_tab'] );
	$this->assertFalse( GULOLI_Settings::sanitize_settings( array() )['links_open_new_tab'] );
	$this->assertFalse( GULOLI_Settings::sanitize_settings( array( 'links_open_new_tab' => '' ) )['links_open_new_tab'] );
}

	// ── Capability split (#109) ──────────────────────────────────────────

	/**
	 * Stored settings with non-default values in every admin-only key.
	 *
	 * @return array<string, mixed>
	 */
private function stored_admin_settings(): array {
	return array(
		'page_id'             => 42,
		'profile_type'        => 'organization',
		'profile_name'        => 'Old name',
		'profile_bio'         => 'Old bio',
		'profile_image'       => 'https://example.com/old.jpg',
		'background_type'     => 'solid',
		'background_image'    => 7,
		'background_color'    => '#111111',
		'gradient_start'      => '#222222',
		'gradient_end'        => '#333333',
		'button_style'        => 'glass',
		'links_open_new_tab'  => true,
		'button_bg_color'     => '#444444',
		'button_text_color'   => '#555555',
		'profile_text_color'  => '#666666',
		'seo_noindex'         => true,
		'imprint_url'         => 'https://example.com/imprint',
		'privacy_url'         => 'https://example.com/privacy',
		'social_enabled'      => true,
		'social_position'     => 'below-links',
		'social_icon_size'    => 'lg',
		'social_icon_style'   => 'custom',
		'social_icon_color'   => '#777777',
		'social_open_new_tab' => true,
		'social_links'        => array(),
	);
}

	/**
	 * A forged POST with every admin-only key, plus new content values.
	 *
	 * @return array<string, mixed>
	 */
private function forged_input(): array {
	return array(
		'page_id'             => '99',
		'profile_type'        => 'person',
		'profile_name'        => 'New name',
		'profile_bio'         => 'New bio',
		'profile_image'       => 'https://example.com/new.jpg',
		'background_type'     => 'gradient',
		'background_image'    => '99',
		'background_color'    => '#aaaaaa',
		'gradient_start'      => '#bbbbbb',
		'gradient_end'        => '#cccccc',
		'button_style'        => 'filled',
		'links_open_new_tab'  => '',
		'button_bg_color'     => '#dddddd',
		'button_text_color'   => '#eeeeee',
		'profile_text_color'  => '#ffffff',
		'seo_noindex'         => '',
		'imprint_url'         => 'https://evil.example/',
		'privacy_url'         => 'https://evil.example/',
		'social_position'     => 'below-profile',
		'social_icon_size'    => 'sm',
		'social_icon_style'   => 'mono',
		'social_icon_color'   => '#000000',
		'social_open_new_tab' => '',
	);
}

	/**
	 * Editors save content keys, but a forged POST cannot change any admin-only key,
	 * including checkboxes that are absent from the request.
	 */
public function test_editor_save_keeps_every_admin_only_key_as_stored(): void {
	$this->stub_sanitizers();
	$this->stub_sanitize_key();
	$this->can_design = false;
	$stored           = $this->stored_admin_settings();
	Functions\when( 'get_option' )->justReturn( $stored );

	$out = GULOLI_Settings::sanitize_settings( $this->forged_input() );

	foreach ( $stored as $key => $value ) {
		if ( in_array( $key, GULOLI_Settings::CONTENT_KEYS, true ) ) {
			continue;
		}
		$this->assertSame( $value, $out[ $key ], "Admin-only key changed by an editor: {$key}" );
	}
	$this->assertSame( 'New name', $out['profile_name'] );
	$this->assertSame( 'New bio', $out['profile_bio'] );
	$this->assertSame( 'https://example.com/new.jpg', $out['profile_image'] );
}

	/**
	 * An editor request without any checkbox keys leaves the stored checkboxes alone.
	 */
public function test_editor_save_without_checkbox_keys_keeps_stored_checkboxes(): void {
	$this->stub_sanitizers();
	$this->can_design = false;
	Functions\when( 'get_option' )->justReturn( $this->stored_admin_settings() );

	$out = GULOLI_Settings::sanitize_settings( array( 'profile_name' => 'Name' ) );

	$this->assertTrue( $out['seo_noindex'] );
	$this->assertTrue( $out['links_open_new_tab'] );
	$this->assertTrue( $out['social_open_new_tab'] );
}

	/**
	 * The editor-owned social_enabled checkbox follows the request (unchecked = not posted).
	 */
public function test_editor_save_updates_social_enabled_checkbox(): void {
	$this->stub_sanitizers();
	$this->can_design = false;
	Functions\when( 'get_option' )->justReturn( $this->stored_admin_settings() );

	$this->assertFalse( GULOLI_Settings::sanitize_settings( array() )['social_enabled'] );
	$this->assertTrue( GULOLI_Settings::sanitize_settings( array( 'social_enabled' => '1' ) )['social_enabled'] );
}

	/**
	 * Editors still sanitize their content fields.
	 */
public function test_editor_save_sanitizes_content_fields(): void {
	$this->stub_sanitizers();
	$this->can_design = false;
	Functions\when( 'get_option' )->justReturn( array() );

	$out = GULOLI_Settings::sanitize_settings( array( 'profile_name' => '<b>Bold</b>' ) );

	$this->assertSame( 'Bold', $out['profile_name'] );
}

	/**
	 * Without a stored value an editor save writes no admin-only keys at all (defaults apply on read).
	 */
public function test_editor_save_with_empty_store_writes_no_admin_keys(): void {
	$this->stub_sanitizers();
	$this->can_design = false;
	Functions\when( 'get_option' )->justReturn( false );

	$out = GULOLI_Settings::sanitize_settings( $this->forged_input() );

	foreach ( array( 'page_id', 'seo_noindex', 'imprint_url', 'background_color', 'links_open_new_tab', 'profile_type' ) as $key ) {
		$this->assertArrayNotHasKey( $key, $out, $key );
	}
}

	/**
	 * Administrators keep today's behavior: every key is saved from the request.
	 */
public function test_administrator_save_applies_all_keys(): void {
	$this->stub_sanitizers();
	$this->stub_sanitize_key();
	$this->can_design = true;
	Functions\when( 'wp_attachment_is_image' )->justReturn( true );
	Functions\expect( 'get_option' )->never();

	$out = GULOLI_Settings::sanitize_settings( $this->forged_input() );

	$this->assertSame( 99, $out['page_id'] );
	$this->assertSame( 99, $out['background_image'] );
	$this->assertSame( 'person', $out['profile_type'] );
	$this->assertSame( '#aaaaaa', $out['background_color'] );
	$this->assertSame( 'https://evil.example/', $out['imprint_url'] );
	$this->assertFalse( $out['seo_noindex'] );
	$this->assertFalse( $out['links_open_new_tab'] );
	$this->assertSame( 'New name', $out['profile_name'] );
}

	/**
	 * Every content key is a known setting, and the capability slugs are unchanged.
	 */
public function test_content_keys_are_a_subset_of_the_defaults(): void {
	Functions\when( 'get_bloginfo' )->justReturn( '' );

	foreach ( GULOLI_Settings::CONTENT_KEYS as $key ) {
		$this->assertArrayHasKey( $key, GULOLI_Settings::get_defaults(), $key );
	}
	$this->assertSame( 'guloli_manage_design', GULOLI_Settings::CAP_DESIGN );
	$this->assertSame( 'guloli_manage_settings', GULOLI_Settings::CAP_CONTENT );
}

	// ── Blog section ──────────────────────────────────────────────────────

	/**
	 * Defaults: off, five posts, empty heading (the template shows a translated "Blog"), same tab.
	 */
public function test_blog_defaults(): void {
	Functions\when( 'get_bloginfo' )->justReturn( '' );
	$d = GULOLI_Settings::get_defaults();

	$this->assertFalse( $d['blog_enabled'] );
	$this->assertSame( 5, $d['blog_count'] );
	$this->assertSame( '', $d['blog_section_label'] );
	$this->assertFalse( $d['blog_open_in_new_tab'] );
}

	/**
	 * The blog count is clamped to 1–20, junk becomes the minimum.
	 */
public function test_blog_count_is_clamped(): void {
	$this->stub_sanitizers();
	$this->assertSame( 1, GULOLI_Settings::sanitize_settings( array( 'blog_count' => '0' ) )['blog_count'] );
	$this->assertSame( 1, GULOLI_Settings::sanitize_settings( array( 'blog_count' => '-4' ) )['blog_count'] );
	$this->assertSame( 20, GULOLI_Settings::sanitize_settings( array( 'blog_count' => '99' ) )['blog_count'] );
	$this->assertSame( 7, GULOLI_Settings::sanitize_settings( array( 'blog_count' => '7' ) )['blog_count'] );
	$this->assertSame( 1, GULOLI_Settings::sanitize_settings( array( 'blog_count' => 'abc' ) )['blog_count'] );
	$this->assertArrayNotHasKey( 'blog_count', GULOLI_Settings::sanitize_settings( array( 'blog_count' => array( 5 ) ) ) );
}

	/**
	 * The blog toggle and new-tab checkbox are false when absent; the label is stripped of markup.
	 */
public function test_blog_checkboxes_and_label_are_sanitized(): void {
	$this->stub_sanitizers();

	$out = GULOLI_Settings::sanitize_settings( array() );
	$this->assertFalse( $out['blog_enabled'] );
	$this->assertFalse( $out['blog_open_in_new_tab'] );

	$out = GULOLI_Settings::sanitize_settings(
		array(
			'blog_enabled'         => '1',
			'blog_open_in_new_tab' => '1',
			'blog_section_label'   => '<b>News</b>',
		)
	);
	$this->assertTrue( $out['blog_enabled'] );
	$this->assertTrue( $out['blog_open_in_new_tab'] );
	$this->assertSame( 'News', $out['blog_section_label'] );
}

	/**
	 * Editors manage which posts show (toggle, count, heading) but cannot change the new-tab option.
	 */
public function test_editor_saves_blog_content_keys_but_not_new_tab(): void {
	$this->stub_sanitizers();
	$this->can_design = false;
	Functions\when( 'get_option' )->justReturn( array( 'blog_open_in_new_tab' => true ) );

	$out = GULOLI_Settings::sanitize_settings(
		array(
			'blog_enabled'         => '1',
			'blog_count'           => '8',
			'blog_section_label'   => 'News',
			'blog_open_in_new_tab' => '',
		)
	);

	$this->assertTrue( $out['blog_enabled'] );
	$this->assertSame( 8, $out['blog_count'] );
	$this->assertSame( 'News', $out['blog_section_label'] );
	$this->assertTrue( $out['blog_open_in_new_tab'] );
}

	/**
	 * The blog classification: three content keys, the new-tab option is design.
	 */
public function test_blog_key_classification(): void {
	$this->assertContains( 'blog_enabled', GULOLI_Settings::CONTENT_KEYS );
	$this->assertContains( 'blog_count', GULOLI_Settings::CONTENT_KEYS );
	$this->assertContains( 'blog_section_label', GULOLI_Settings::CONTENT_KEYS );
	$this->assertNotContains( 'blog_open_in_new_tab', GULOLI_Settings::CONTENT_KEYS );
}

	/**
	 * The background image is a design key; the default is no image.
	 */
public function test_background_image_is_a_design_key_with_default_zero(): void {
	Functions\when( 'get_bloginfo' )->justReturn( '' );
	$this->assertNotContains( 'background_image', GULOLI_Settings::CONTENT_KEYS );
	$this->assertSame( 0, GULOLI_Settings::get_defaults()['background_image'] );
}

	/**
	 * An administrator can choose the image type and an existing image attachment.
	 */
public function test_admin_saves_image_background_and_attachment_id(): void {
	$this->stub_sanitizers();
	$this->stub_sanitize_key();
	Functions\when( 'wp_attachment_is_image' )->justReturn( true );

	$out = GULOLI_Settings::sanitize_settings(
		array(
			'background_type'  => 'image',
			'background_image' => '12',
		)
	);

	$this->assertSame( 'image', $out['background_type'] );
	$this->assertSame( 12, $out['background_image'] );
}

	/**
	 * An ID that is not an image attachment, or a non-numeric value, is stored as 0.
	 */
public function test_admin_background_image_must_be_an_image_attachment(): void {
	$this->stub_sanitizers();
	$this->stub_sanitize_key();
	Functions\when( 'wp_attachment_is_image' )->justReturn( false );

	$this->assertSame( 0, GULOLI_Settings::sanitize_settings( array( 'background_image' => '12' ) )['background_image'] );
	$this->assertSame( 0, GULOLI_Settings::sanitize_settings( array( 'background_image' => 'abc' ) )['background_image'] );
	$this->assertArrayNotHasKey( 'background_image', GULOLI_Settings::sanitize_settings( array( 'background_image' => array( 1 ) ) ) );
}

	/**
	 * An unknown background type is still dropped.
	 */
public function test_unknown_background_type_is_dropped(): void {
	$this->stub_sanitizers();
	$this->stub_sanitize_key();

	$this->assertArrayNotHasKey( 'background_type', GULOLI_Settings::sanitize_settings( array( 'background_type' => 'video' ) ) );
}

	/**
	 * An editor cannot change the background image or type, even with a forged POST.
	 */
public function test_editor_cannot_change_background_image(): void {
	$this->stub_sanitizers();
	$this->stub_sanitize_key();
	$this->can_design = false;
	Functions\when( 'get_option' )->justReturn(
		array(
			'background_type'  => 'image',
			'background_image' => 7,
		)
	);

	$out = GULOLI_Settings::sanitize_settings(
		array(
			'background_type'  => 'solid',
			'background_image' => '99',
			'profile_name'     => 'X',
		)
	);

	$this->assertSame( 'image', $out['background_type'] );
	$this->assertSame( 7, $out['background_image'] );
}

	// ── Logo link ─────────────────────────────────────────────────────────

	/**
	 * Existing sites keep the unlinked image: the default is "none" with no URL.
	 */
public function test_image_link_defaults_to_none(): void {
	Functions\when( 'get_bloginfo' )->justReturn( '' );

	$defaults = GULOLI_Settings::get_defaults();

	$this->assertSame( 'none', $defaults['profile_image_link'] );
	$this->assertSame( '', $defaults['profile_image_link_url'] );
}

	/**
	 * Each allowed choice is kept; anything else becomes "none".
	 */
public function test_image_link_choice_is_allow_listed(): void {
	$this->stub_sanitizers();

	foreach ( array( 'none', 'home', 'custom' ) as $choice ) {
		$out = GULOLI_Settings::sanitize_settings(
			array(
				'profile_image_link'     => $choice,
				'profile_image_link_url' => 'https://example.com/',
			)
		);
		$this->assertSame( $choice, $out['profile_image_link'] );
	}
	foreach ( array( 'evil', 'HOME', array( 'home' ) ) as $choice ) {
		$out = GULOLI_Settings::sanitize_settings( array( 'profile_image_link' => $choice ) );
		$this->assertSame( 'none', $out['profile_image_link'] );
	}
}

	/**
	 * The URL is limited to http and https; a rejected or empty custom URL falls back to "none".
	 */
public function test_image_link_invalid_or_empty_custom_url_falls_back_to_none(): void {
	$this->stub_sanitizers();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'add_settings_error' )->justReturn( null );
	Functions\when( 'esc_url_raw' )->alias(
		static function ( $url, $protocols = null ) {
			$scheme = (string) parse_url( $url, PHP_URL_SCHEME ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- No WordPress in unit tests.
			return '' === $scheme || null === $protocols || in_array( $scheme, $protocols, true ) ? $url : '';
		}
	);

	foreach ( array( '', '   ', 'javascript:alert(1)', 'ftp://example.com/', array( 'x' ) ) as $url ) {
		$out = GULOLI_Settings::sanitize_settings(
			array(
				'profile_image_link'     => 'custom',
				'profile_image_link_url' => $url,
			)
		);
		$this->assertSame( 'none', $out['profile_image_link'] );
	}
}

	/**
	 * A custom link without a usable URL raises a settings notice; valid choices do not.
	 */
public function test_image_link_rejected_custom_url_shows_a_notice(): void {
	$this->stub_sanitizers();
	Functions\when( '__' )->returnArg( 1 );
	Functions\expect( 'add_settings_error' )
		->once()
		->with( 'guloli_settings', 'guloli_profile_image_link_url', Mockery::type( 'string' ), 'warning' );

	GULOLI_Settings::sanitize_settings( array( 'profile_image_link' => 'custom' ) );
	GULOLI_Settings::sanitize_settings( array( 'profile_image_link' => 'none' ) );
	GULOLI_Settings::sanitize_settings( array( 'profile_image_link' => 'evil' ) );
	$out = GULOLI_Settings::sanitize_settings(
		array(
			'profile_image_link'     => 'custom',
			'profile_image_link_url' => 'https://example.com/',
		)
	);

	$this->assertSame( 'custom', $out['profile_image_link'] );
}

	/**
	 * Both keys are content settings: Editors and Administrators save them.
	 */
public function test_image_link_is_saved_for_editors_and_administrators(): void {
	$this->stub_sanitizers();
	Functions\when( 'get_option' )->justReturn( $this->stored_admin_settings() );
	$input = array(
		'profile_image_link'     => 'custom',
		'profile_image_link_url' => ' https://example.com/start ',
	);

	foreach ( array( false, true ) as $can_design ) {
		$this->can_design = $can_design;
		$out              = GULOLI_Settings::sanitize_settings( $input );
		$this->assertSame( 'custom', $out['profile_image_link'] );
		$this->assertSame( 'https://example.com/start', $out['profile_image_link_url'] );
	}
}

	/**
	 * The link target and its accessible name per choice.
	 */
public function test_get_profile_image_link(): void {
	Functions\when( 'home_url' )->justReturn( 'https://example.com/' );
	Functions\when( '__' )->returnArg( 1 );

	$this->assertNull( GULOLI_Settings::get_profile_image_link( array() ) );
	$this->assertNull( GULOLI_Settings::get_profile_image_link( array( 'profile_image_link' => 'custom' ) ) );
	$this->assertSame(
		array(
			'url'   => 'https://example.com/',
			'label' => 'Homepage',
		),
		GULOLI_Settings::get_profile_image_link( array( 'profile_image_link' => 'home' ) )
	);

	$custom = array(
		'profile_image_link'     => 'custom',
		'profile_image_link_url' => 'https://example.org/',
		'profile_name'           => 'Alex',
	);
	$this->assertSame( 'Go to Alex', GULOLI_Settings::get_profile_image_link( $custom )['label'] );
	$this->assertSame( 'https://example.org/', GULOLI_Settings::get_profile_image_link( $custom )['url'] );

	$custom['profile_name'] = '';
	$this->assertSame( 'Go to website', GULOLI_Settings::get_profile_image_link( $custom )['label'] );
}

	// ── Heading descriptions ──────────────────────────────────────────────

	/**
	 * A heading keeps its description; an untitled row is kept only with one.
	 */
public function test_sanitize_links_keeps_heading_description(): void {
	Functions\when( 'sanitize_text_field' )->alias( static fn( $value ) => trim( preg_replace( '/\s+/', ' ', preg_replace( '/<[^>]*>/', '', (string) $value ) ) ) );
	Functions\when( 'wp_json_encode' )->alias( 'json_encode' );

	$decoded = json_decode(
		GULOLI_Settings::sanitize_links(
			json_encode( // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
				array(
					array(
						'type'        => 'heading',
						'title'       => 'A',
						'description' => "One\n<b>two</b>",
					),
					array(
						'type'        => 'heading',
						'title'       => '',
						'description' => 'Only text',
					),
					array(
						'type'        => 'heading',
						'title'       => '',
						'description' => '  ',
					),
				)
			)
		),
		true
	);

	$this->assertCount( 2, $decoded );
	$this->assertSame( 'One two', $decoded[0]['description'] );
	$this->assertSame( '', $decoded[1]['title'] );
	$this->assertSame( 'Only text', $decoded[1]['description'] );
}

	/**
	 * Untitled rows belong to the current section; a section without a visible link shows nothing.
	 */
public function test_get_visible_items_keeps_untitled_rows_with_their_section(): void {
	$heading  = static function ( string $title, string $description, bool $active = true ): array {
		return array(
			'type'        => 'heading',
			'title'       => $title,
			'description' => $description,
			'active'      => $active,
		);
	};
		$link = array(
			'type'   => 'link',
			'title'  => 'L',
			'active' => true,
		);

		$items = array(
			$heading( 'A', 'intro' ),
			$heading( '', 'more' ),
			$link,
			$heading( '', 'between' ),
			$heading( '', 'hidden', false ),
			$link,
			$heading( '', 'trailing of section' ),
			$heading( 'Empty', 'no link' ),
			$heading( '', 'no link either' ),
		);

		$visible = GULOLI_Settings::get_visible_items( $items );

		$this->assertSame( array( $items[0], $items[1], $link, $items[3], $link ), $visible );

		// Text above the first titled heading introduces the list; it still needs a visible link.
		$items = array( $heading( '', 'top' ), $heading( 'A', '' ), $heading( 'B', '' ), $link );
		$this->assertSame( array( $items[0], $items[2], $link ), GULOLI_Settings::get_visible_items( $items ) );
		$this->assertSame( array(), GULOLI_Settings::get_visible_items( array( $items[0], $items[1] ) ) );
}

	/**
	 * The alignment is a design key with a strict allow-list.
	 */
public function test_heading_description_align_is_a_design_key(): void {
	$this->assertNotContains( 'heading_description_align', GULOLI_Settings::CONTENT_KEYS );
	$this->assertSame( array( 'center', 'left' ), GULOLI_Settings::DESCRIPTION_ALIGNMENTS );

	$this->stub_sanitizers();
	Functions\when( 'sanitize_key' )->returnArg();
	Functions\when( 'get_option' )->justReturn( array( 'heading_description_align' => 'center' ) );
	$save = static fn( string $value ) => GULOLI_Settings::sanitize_settings( array( 'heading_description_align' => $value ) );

	$this->can_design = true;
	$this->assertSame( 'left', $save( 'left' )['heading_description_align'] );
	$this->assertNotSame( 'right', $save( 'right' )['heading_description_align'] ?? null );

	$this->can_design = false;
	$this->assertSame( 'center', $save( 'left' )['heading_description_align'] );
}
}
