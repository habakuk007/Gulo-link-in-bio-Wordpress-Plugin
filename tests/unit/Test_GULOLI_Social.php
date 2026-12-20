<?php
/**
 * Unit tests for GULOLI_Social and the social keys of GULOLI_Settings.
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * Test_GULOLI_Social class
 */
final class Test_GULOLI_Social extends TestCase {

	/**
	 * Sets up Brain\Monkey and WordPress function stubs.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		Functions\when( '__' )->returnArg( 1 );
		Functions\when( 'apply_filters' )->alias(
			function ( $hook, $value ) {
				return $value;
			}
		);
		Functions\when( 'sanitize_key' )->alias(
			function ( $key ) {
				return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
			}
		);
		Functions\when( 'esc_attr' )->returnArg( 1 );
		Functions\when( 'sanitize_text_field' )->returnArg( 1 );
		Functions\when( 'sanitize_hex_color' )->alias(
			function ( $color ) {
				return preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color ) ? $color : null;
			}
		);
		Functions\when( 'esc_url_raw' )->alias(
			function ( $url, $protocols = null ) {
				$url = trim( (string) $url );
				if ( '' === $url ) {
					return '';
				}
				$protocols = $protocols ?? array( 'http', 'https' );
				$scheme    = strtolower( (string) strstr( $url, ':', true ) );
				return in_array( $scheme, $protocols, true ) ? $url : '';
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
	 * The catalogue covers all groups and at least 50 platforms.
	 */
	public function test_catalogue_is_broad_and_includes_fediverse(): void {
		$platforms = GULOLI_Social::get_platforms();

		$this->assertGreaterThanOrEqual( 50, count( $platforms ) );
		foreach ( array( 'mastodon', 'pixelfed', 'peertube', 'lemmy', 'bluesky', 'github', 'email', 'rss', 'website' ) as $id ) {
			$this->assertArrayHasKey( $id, $platforms );
		}
	}

	/**
	 * Every catalogue entry has a bundled icon file and a valid brand colour.
	 */
	public function test_every_platform_has_icon_file_and_color(): void {
		foreach ( GULOLI_Social::get_platforms() as $id => $platform ) {
			$this->assertFileExists( dirname( __DIR__, 2 ) . '/assets/images/si/' . $platform['icon'] . '.svg', $id );
			$this->assertMatchesRegularExpression( '/^[0-9a-f]{6}$/', $platform['color'], $id );
			$this->assertArrayHasKey( $platform['group'], GULOLI_Social::get_groups(), $id );
		}
	}

	/**
	 * The filter can add platforms; invalid entries are dropped.
	 */
	public function test_filter_extends_and_normalizes_catalogue(): void {
		Functions\when( 'apply_filters' )->alias(
			function ( $hook, $value ) {
				$value['custom'] = array(
					'name'  => 'Custom',
					'group' => 'nonexistent',
				);
				$value['Bad ID'] = array( 'name' => 'Bad' );
				$value['noname'] = array( 'group' => 'video' );
				return $value;
			}
		);

		$platforms = GULOLI_Social::get_platforms();

		$this->assertArrayHasKey( 'custom', $platforms );
		$this->assertSame( 'other', $platforms['custom']['group'] );
		$this->assertSame( 'custom', $platforms['custom']['icon'] );
		$this->assertArrayNotHasKey( 'Bad ID', $platforms );
		$this->assertArrayNotHasKey( 'noname', $platforms );
	}

	/**
	 * Unknown platform IDs are rejected (allowlist).
	 */
	public function test_sanitize_links_enforces_platform_allowlist(): void {
		$result = GULOLI_Social::sanitize_links(
			array(
				array(
					'platform' => 'mastodon',
					'url'      => 'https://mastodon.social/@alice',
				),
				array(
					'platform' => 'evilnet',
					'url'      => 'https://evil.example',
				),
				array(
					'platform' => array( 'twitter' ),
					'url'      => 'https://example.com',
				),
			)
		);

		$this->assertCount( 1, $result );
		$this->assertSame( 'mastodon', $result[0]['platform'] );
	}

	/**
	 * Entries without a URL, with a dangerous scheme, or duplicated are dropped; order is kept.
	 */
	public function test_sanitize_links_drops_empty_unsafe_and_duplicate_entries(): void {
		$result = GULOLI_Social::sanitize_links(
			wp_json_encode_stub(
				array(
					array(
						'platform' => 'github',
						'url'      => 'https://github.com/alice',
						'enabled'  => false,
					),
					array(
						'platform' => 'twitter',
						'url'      => '',
					),
					array(
						'platform' => 'reddit',
						'url'      => 'javascript:alert(1)',
					),
					array(
						'platform' => 'github',
						'url'      => 'https://github.com/other',
					),
					'not-an-array',
					array(
						'platform' => 'instagram',
						'url'      => 'https://instagram.com/alice',
					),
				)
			)
		);

		$this->assertSame( array( 'github', 'instagram' ), array_column( $result, 'platform' ) );
		$this->assertFalse( $result[0]['enabled'] );
		$this->assertTrue( $result[1]['enabled'] );
	}

	/**
	 * Invalid JSON or non-array input yields an empty list.
	 */
	public function test_sanitize_links_handles_garbage_input(): void {
		$this->assertSame( array(), GULOLI_Social::sanitize_links( '{broken' ) );
		$this->assertSame( array(), GULOLI_Social::sanitize_links( 42 ) );
		$this->assertSame( array(), GULOLI_Social::sanitize_links( null ) );
	}

	/**
	 * A bare e-mail address becomes a mailto: link; web platforms reject mailto.
	 */
	public function test_email_gets_mailto_and_web_platforms_reject_it(): void {
		$result = GULOLI_Social::sanitize_links(
			array(
				array(
					'platform' => 'email',
					'url'      => 'alice@example.com',
				),
				array(
					'platform' => 'website',
					'url'      => 'mailto:alice@example.com',
				),
			)
		);

		$this->assertCount( 1, $result );
		$this->assertSame( 'mailto:alice@example.com', $result[0]['url'] );
	}

	/**
	 * Settings sanitizer: new keys are validated against their allowlists.
	 */
	public function test_settings_sanitize_validates_social_keys(): void {
		Functions\when( 'absint' )->alias( 'abs' );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );

		$out = GULOLI_Settings::sanitize_settings(
			array(
				'social_enabled'    => '1',
				'social_position'   => 'below-links',
				'social_icon_size'  => 'huge',
				'social_icon_style' => 'brand',
				'social_icon_color' => 'not-a-color',
				'social_links'      => array(
					array(
						'platform' => 'mastodon',
						'url'      => 'https://mastodon.social/@a',
					),
				),
			)
		);

		$this->assertTrue( $out['social_enabled'] );
		$this->assertFalse( $out['social_open_new_tab'] );
		$this->assertSame( 'below-links', $out['social_position'] );
		$this->assertArrayNotHasKey( 'social_icon_size', $out );
		$this->assertSame( 'brand', $out['social_icon_style'] );
		$this->assertArrayNotHasKey( 'social_icon_color', $out );
		$this->assertCount( 1, $out['social_links'] );
	}

	/**
	 * Nothing is visible when the row is disabled; disabled/unknown entries are skipped.
	 */
	public function test_get_visible_links(): void {
		$links = array(
			array(
				'platform' => 'github',
				'url'      => 'https://github.com/a',
				'enabled'  => true,
			),
			array(
				'platform' => 'twitter',
				'url'      => 'https://x.com/a',
				'enabled'  => false,
			),
			array(
				'platform' => 'gone',
				'url'      => 'https://example.com',
				'enabled'  => true,
			),
		);

		$this->assertSame(
			array(),
			GULOLI_Social::get_visible_links(
				array(
					'social_enabled' => false,
					'social_links'   => $links,
				)
			)
		);

		$visible = GULOLI_Social::get_visible_links(
			array(
				'social_enabled' => true,
				'social_links'   => $links,
			)
		);
		$this->assertCount( 1, $visible );
		$this->assertSame( 'GitHub', $visible[0]['name'] );
		$this->assertTrue( $visible[0]['rel_me'] );
	}

	/**
	 * The rel_me flag is false only for chats, group invites, e-mail and feeds; it defaults to true.
	 */
	public function test_rel_me_flag(): void {
		$platforms = GULOLI_Social::get_platforms();
		$no_rel_me = array_keys( array_filter( $platforms, static fn( $p ) => ! $p['rel_me'] ) );
		sort( $no_rel_me );

		$this->assertSame( array( 'discord', 'email', 'rss', 'signal', 'slack', 'telegram', 'whatsapp' ), $no_rel_me );
		$this->assertTrue( $platforms['mastodon']['rel_me'] );
		$this->assertTrue( $platforms['website']['rel_me'] );
		$this->assertTrue( $platforms['matrix']['rel_me'] );
	}

	/**
	 * Platforms added through the filter default to rel_me true and may turn it off.
	 */
	public function test_filtered_platform_rel_me(): void {
		Functions\when( 'apply_filters' )->alias(
			static function ( $hook, $value ) {
				if ( 'guloli_social_platforms' === $hook ) {
					$value['myforum'] = array( 'name' => 'My forum' );
					$value['mychat']  = array(
						'name'   => 'My chat',
						'rel_me' => false,
					);
				}
				return $value;
			}
		);

		$platforms = GULOLI_Social::get_platforms();
		$this->assertTrue( $platforms['myforum']['rel_me'] );
		$this->assertFalse( $platforms['mychat']['rel_me'] );
	}

	/**
	 * Generic platform names are translated on each call (current locale);
	 * brand names are not passed through __().
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_generic_platform_names_are_translated_at_runtime(): void {
		$prefix = 'DE:';
		Functions\when( '__' )->alias(
			static function ( $text, $domain = 'default' ) use ( &$prefix ) {
				return 'gulo-link-in-bio' === $domain ? $prefix . $text : $text;
			}
		);

		$platforms = GULOLI_Social::get_platforms();
		$this->assertSame( 'DE:Website', $platforms['website']['name'] );
		$this->assertSame( 'DE:RSS / Atom feed', $platforms['rss']['name'] );
		$this->assertSame( 'DE:E-mail', $platforms['email']['name'] );
		$this->assertSame( 'Instagram', $platforms['instagram']['name'] );
		$this->assertSame( 'Mastodon', $platforms['mastodon']['name'] );

		// A later call (e.g. after switch_to_locale()) is not served from a stale cache.
		$prefix = 'FR:';
		$this->assertSame( 'FR:Website', GULOLI_Social::get_platforms()['website']['name'] );
	}

	/**
	 * The sprite only contains the requested icons and no scripts or external references.
	 */
	public function test_build_sprite_contains_only_used_icons(): void {
		$sprite = GULOLI_Social::build_sprite( array( array( 'platform' => 'github' ), array( 'platform' => 'rss' ) ) );

		$this->assertStringContainsString( '<symbol id="si-github"', $sprite );
		$this->assertStringContainsString( '<symbol id="si-rss"', $sprite );
		$this->assertStringNotContainsString( 'si-mastodon', $sprite );
		$this->assertStringNotContainsString( 'http://', str_replace( 'http://www.w3.org/2000/svg', '', $sprite ) );
		$this->assertStringContainsString( 'viewBox="0 0 24 24"', $sprite );

		$funk = GULOLI_Social::build_sprite( array( array( 'platform' => 'funkwhale' ) ) );
		$this->assertStringContainsString( '<symbol id="si-funkwhale" viewBox="0 0 224 202">', $funk );

		$this->assertSame( '', GULOLI_Social::build_sprite( array() ) );
	}

	/**
	 * Brand CSS uses validated hex colours; custom colour is only emitted for the custom style.
	 */
	public function test_build_css_modes(): void {
		$links = array(
			array(
				'platform' => 'github',
				'color'    => '181717',
			),
		);

		$brand = GULOLI_Social::build_css( array( 'social_icon_style' => 'brand' ), $links );
		$this->assertStringContainsString( '.lib-social-link--github{--lib-social-brand:#181717;--lib-social-chip:#ffffff;}', $brand );

		$yellow = GULOLI_Social::build_css(
			array( 'social_icon_style' => 'brand' ),
			array(
				array(
					'platform' => 'snapchat',
					'color'    => 'fffc00',
				),
			)
		);
		$this->assertStringContainsString( '--lib-social-chip:#1a1a1a;', $yellow );

		$custom = GULOLI_Social::build_css(
			array(
				'social_icon_style' => 'custom',
				'social_icon_color' => '#ff0000',
			),
			$links
		);
		$this->assertSame( '.lib-social{--lib-social-color:#ff0000;}', $custom );

		$this->assertSame( '', GULOLI_Social::build_css( array( 'social_icon_style' => 'mono' ), $links ) );
		$this->assertSame( '', GULOLI_Social::build_css( array( 'social_icon_style' => 'brand' ), array() ) );
	}
}

/**
 * Encodes test input as the JSON string the admin form submits.
 *
 * @param array $data Data.
 * @return string
 */
function wp_json_encode_stub( array $data ): string { // phpcs:ignore
	return json_encode( $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
}
