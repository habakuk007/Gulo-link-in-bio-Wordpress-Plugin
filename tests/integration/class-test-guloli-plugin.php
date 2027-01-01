<?php
/**
 * Integration tests — requires a real WordPress environment.
 *
 * Run via CI (bin/install-wp-tests.sh) or locally with wp-env + Docker.
 *
 * @package GuloLinkInBio
 */

/**
 * Test_GULOLI_Plugin_Integration class
 */
final class Test_GULOLI_Plugin_Integration extends WP_UnitTestCase {

	/**
	 * Logs in a user holding the plugin capabilities of the given role.
	 *
	 * @param string $role administrator (content + design) or editor (content only).
	 */
	private function act_as( string $role ): void {
		$user = self::factory()->user->create_and_get( array( 'role' => $role ) );
		$user->add_cap( GULOLI_Settings::CAP_CONTENT );
		if ( 'administrator' === $role ) {
			$user->add_cap( GULOLI_Settings::CAP_DESIGN );
		}
		wp_set_current_user( $user->ID );
	}

	/**
	 * An editor save leaves admin-only keys as stored, even for a forged POST.
	 */
	public function test_editor_cannot_change_admin_only_settings(): void {
		update_option(
			GULOLI_Settings::OPTION_SETTINGS,
			array(
				'page_id'     => 5,
				'seo_noindex' => true,
				'imprint_url' => 'https://example.com/imprint',
			)
		);
		$this->act_as( 'editor' );

		$result = GULOLI_Settings::sanitize_settings(
			array(
				'page_id'      => '99',
				'seo_noindex'  => '',
				'imprint_url'  => 'https://evil.example/',
				'profile_name' => 'Editor name',
			)
		);

		$this->assertSame( 5, $result['page_id'] );
		$this->assertTrue( $result['seo_noindex'] );
		$this->assertSame( 'https://example.com/imprint', $result['imprint_url'] );
		$this->assertSame( 'Editor name', $result['profile_name'] );
	}

	/**
	 * Activation grants the design capability to administrators only.
	 */
	public function test_activation_grants_design_capability_to_administrators_only(): void {
		GULOLI_Plugin::activate();

		$this->assertTrue( get_role( 'administrator' )->has_cap( 'guloli_manage_design' ) );
		$this->assertFalse( get_role( 'editor' )->has_cap( 'guloli_manage_design' ) );
		$this->assertTrue( get_role( 'editor' )->has_cap( 'guloli_manage_settings' ) );
	}

	/**
	 * Tests that GULOLI_Settings class is loaded.
	 */
	public function test_guloli_settings_class_is_loaded(): void {
		$this->assertTrue( class_exists( 'GULOLI_Settings' ) );
	}

	/**
	 * Tests that GULOLI_Plugin class is loaded.
	 */
	public function test_guloli_plugin_class_is_loaded(): void {
		$this->assertTrue( class_exists( 'GULOLI_Plugin' ) );
	}

	/**
	 * Tests that get_defaults returns the expected structure.
	 */
	public function test_get_defaults_returns_expected_structure(): void {
		$defaults = GULOLI_Settings::get_defaults();

		$this->assertIsArray( $defaults );
		$this->assertSame( 0, $defaults['page_id'] );
		$this->assertFalse( $defaults['seo_noindex'] );
		$this->assertSame( 'gradient', $defaults['background_type'] );
		$this->assertSame( 'filled', $defaults['button_style'] );
		$this->assertSame( 'person', $defaults['profile_type'] );
		$this->assertTrue( $defaults['links_open_new_tab'] );
	}

	/**
	 * Tests sanitize_settings with real WP functions.
	 */
	public function test_sanitize_settings_with_real_wp_functions(): void {
		$this->act_as( 'administrator' );
		$input = array(
			'page_id'         => '10',
			'profile_name'    => '<b>Test Name</b>',
			'seo_noindex'     => '1',
			'button_bg_color' => '#ff0000',
		);

		$result = GULOLI_Settings::sanitize_settings( $input );

		$this->assertSame( 10, $result['page_id'] );
		$this->assertSame( 'Test Name', $result['profile_name'] );
		$this->assertTrue( $result['seo_noindex'] );
		$this->assertSame( '#ff0000', $result['button_bg_color'] );
		$this->assertFalse( $result['links_open_new_tab'] );
		$this->assertArrayNotHasKey( 'profile_type', $result );

		$result = GULOLI_Settings::sanitize_settings(
			array(
				'profile_type'       => 'Organization',
				'links_open_new_tab' => '1',
			)
		);
		$this->assertSame( 'organization', $result['profile_type'] );
		$this->assertTrue( $result['links_open_new_tab'] );
		$this->assertArrayNotHasKey( 'profile_type', GULOLI_Settings::sanitize_settings( array( 'profile_type' => 'company' ) ) );
	}

	/**
	 * Tests that sanitize_settings rejects an invalid hex color.
	 */
	public function test_sanitize_settings_rejects_invalid_hex_color(): void {
		$this->act_as( 'administrator' );
		$result = GULOLI_Settings::sanitize_settings( array( 'button_bg_color' => 'not-a-color' ) );

		$this->assertArrayNotHasKey( 'button_bg_color', $result );
	}

	/**
	 * Tests that seo_noindex is false when absent from input.
	 */
	public function test_sanitize_settings_seo_noindex_false_when_absent(): void {
		$this->act_as( 'administrator' );
		$result = GULOLI_Settings::sanitize_settings( array( 'profile_name' => 'Test' ) );

		$this->assertFalse( $result['seo_noindex'] );
	}

	/**
	 * Tests sanitize_links with real WP functions.
	 */
	public function test_sanitize_links_with_real_wp_functions(): void {
		$input = wp_json_encode(
			array(
				array(
					'title'  => 'GitHub',
					'url'    => 'https://github.com',
					'active' => true,
				),
				array(
					'title'  => '',
					'url'    => '',
					'active' => false,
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
	 * Tests that sanitize_links returns an empty array for invalid JSON.
	 */
	public function test_sanitize_links_returns_empty_for_invalid_json(): void {
		$result  = GULOLI_Settings::sanitize_links( 'not-valid-json' );
		$decoded = json_decode( $result, true );

		$this->assertSame( array(), $decoded );
	}

	/**
	 * Tests that the capability options.php checks when saving the settings is the plugin
	 * capability, held by Editors but not by Authors, Contributors or Subscribers
	 * (options.php defaults to manage_options).
	 */
	public function test_editor_may_save_settings_but_lower_roles_may_not(): void {
		new GULOLI_Admin();

		$editor_role = get_role( 'editor' );
		$editor_role->add_cap( 'guloli_manage_settings' );

		try {
			$capability = apply_filters( 'option_page_capability_' . GULOLI_Admin::SETTINGS_GROUP, 'manage_options' );

			$this->assertSame( 'guloli_manage_settings', $capability );
			$this->assertTrue( user_can( self::factory()->user->create( array( 'role' => 'editor' ) ), $capability ) );

			foreach ( array( 'author', 'contributor', 'subscriber' ) as $role_name ) {
				$this->assertFalse( user_can( self::factory()->user->create( array( 'role' => $role_name ) ), $capability ), $role_name );
			}
		} finally {
			$editor_role->remove_cap( 'guloli_manage_settings' );
		}
	}

	/**
	 * Prints wp_head() on the link-in-bio page with the real escaping functions.
	 *
	 * @param array<string, string> $settings Settings overrides.
	 * @return string wp_head() output.
	 */
	private function get_head_output( array $settings ): string {
		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);

		update_option(
			GULOLI_Settings::OPTION_SETTINGS,
			array_merge( GULOLI_Settings::get_defaults(), array( 'page_id' => $page_id ), $settings )
		);

		$this->go_to( get_permalink( $page_id ) );

		ob_start();
		do_action( 'wp_head' );
		return (string) ob_get_clean();
	}

	/**
	 * Tests the social meta tags in wp_head with the real esc_url() / esc_attr().
	 */
	public function test_social_meta_tags_are_printed_and_escaped(): void {
		$head = $this->get_head_output(
			array(
				'profile_name'  => 'Jane "Doe" <b>',
				'profile_bio'   => 'Designer & maker',
				'profile_image' => 'https://example.com/jane.jpg?a=1&b=2',
			)
		);

		$this->assertStringContainsString( '<meta property="og:title" content="Jane &quot;Doe&quot; &lt;b&gt;">', $head );
		$this->assertStringContainsString( '<meta property="og:description" content="Designer &amp; maker">', $head );
		$this->assertStringContainsString( '<meta property="og:image" content="https://example.com/jane.jpg?a=1&#038;b=2">', $head );
		$this->assertStringContainsString( 'property="og:url"', $head );
		$this->assertStringContainsString( '<meta name="twitter:card" content="summary">', $head );
	}

	/**
	 * Tests that an unsafe image URL produces no image tag.
	 */
	public function test_social_meta_tags_skip_unsafe_image_url(): void {
		$head = $this->get_head_output(
			array(
				'profile_name'  => 'Jane',
				'profile_image' => 'javascript:alert(1)',
			)
		);

		// The raw option is written directly here (bypassing save-time sanitizing); the meta tags must still drop it.
		$this->assertStringNotContainsString( 'content="javascript:', $head );
		$this->assertStringNotContainsString( 'og:image', $head );
		$this->assertStringNotContainsString( 'twitter:image', $head );
	}

	/**
	 * Tests og:image:alt from a real Media Library attachment.
	 */
	public function test_social_meta_tags_include_image_alt_from_attachment(): void {
		$attachment_id = self::factory()->attachment->create(
			array(
				'post_mime_type' => 'image/jpeg',
				'file'           => 'jane.jpg',
			)
		);
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', 'Portrait of Jane' );

		$head = $this->get_head_output(
			array(
				'profile_name'  => 'Jane',
				'profile_image' => (string) wp_get_attachment_url( $attachment_id ),
			)
		);

		$this->assertStringContainsString( '<meta property="og:image:alt" content="Portrait of Jane">', $head );
		$this->assertStringContainsString( '<meta name="twitter:image:alt" content="Portrait of Jane">', $head );
	}

	/**
	 * Tests that the filter can switch the social tags off in the real wp_head.
	 */
	public function test_seo_plugin_filter_suppresses_social_tags(): void {
		add_filter(
			'guloli_social_meta_seo_plugin',
			static function () {
				return 'other';
			}
		);

		$head = $this->get_head_output( array( 'profile_name' => 'Jane' ) );

		$this->assertStringNotContainsString( 'og:title', $head );
		$this->assertStringNotContainsString( 'twitter:card', $head );
	}

	/**
	 * Tests that robots, description and JSON-LD are printed without an SEO plugin.
	 */
	public function test_robots_description_and_json_ld_printed_without_seo_plugin(): void {
		$head = $this->get_head_output(
			array(
				'profile_name' => 'Jane',
				'profile_bio'  => 'Designer',
				'seo_noindex'  => true,
			)
		);

		$this->assertStringContainsString( '<meta name="robots" content="noindex,follow">', $head );
		$this->assertStringContainsString( '<meta name="description" content="Designer">', $head );
		$this->assertStringContainsString( 'application/ld+json', $head );
	}

	/**
	 * Tests the Person JSON-LD (default) with sameAs and og:type profile.
	 */
	public function test_person_json_ld_has_same_as_and_og_type_profile(): void {
		$head = $this->get_head_output(
			array(
				'profile_name'   => 'Jane',
				'social_enabled' => true,
				'social_links'   => array(
					array(
						'platform' => 'github',
						'url'      => 'https://github.com/jane',
						'enabled'  => true,
					),
				),
			)
		);

		$this->assertStringContainsString( '"@type":"Person"', $head );
		$this->assertStringContainsString( '"sameAs":["https:\/\/github.com\/jane"]', $head );
		$this->assertStringContainsString( '<meta property="og:type" content="profile">', $head );
	}

	/**
	 * Tests the Organization JSON-LD with logo and sameAs, and og:type website.
	 */
	public function test_organization_json_ld_and_og_type_website(): void {
		$head = $this->get_head_output(
			array(
				'profile_type'   => 'organization',
				'profile_name'   => 'Community',
				'profile_bio'    => 'Our church',
				'profile_image'  => 'https://example.com/logo.png',
				'social_enabled' => true,
				'social_links'   => array(
					array(
						'platform' => 'mastodon',
						'url'      => 'https://mastodon.social/@community',
						'enabled'  => true,
					),
				),
			)
		);

		$this->assertStringContainsString( '"@type":"Organization"', $head );
		$this->assertStringContainsString( '"logo":"https:\/\/example.com\/logo.png"', $head );
		$this->assertStringContainsString( '"sameAs":["https:\/\/mastodon.social\/@community"]', $head );
		$this->assertStringNotContainsString( '"@type":"Person"', $head );
		$this->assertStringContainsString( '<meta property="og:type" content="website">', $head );
	}

	/**
	 * Tests that robots, description and JSON-LD are skipped when another SEO plugin is active.
	 */
	public function test_robots_description_and_json_ld_skipped_for_other_seo_plugin(): void {
		add_filter(
			'guloli_social_meta_seo_plugin',
			static function () {
				return 'other';
			}
		);

		$head = $this->get_head_output(
			array(
				'profile_name' => 'Jane',
				'profile_bio'  => 'Designer',
				'seo_noindex'  => true,
			)
		);

		$this->assertStringNotContainsString( 'name="robots"', $head );
		$this->assertStringNotContainsString( 'name="description"', $head );
		$this->assertStringNotContainsString( 'application/ld+json', $head );
	}

	/**
	 * Tests that with Yoast only JSON-LD is printed: robots, description and the
	 * social tags reach Yoast through its filters instead (no duplicates).
	 */
	public function test_yoast_keeps_json_ld_without_own_robots_or_description(): void {
		add_filter(
			'guloli_social_meta_seo_plugin',
			static function () {
				return 'yoast';
			}
		);

		$head = $this->get_head_output(
			array(
				'profile_name' => 'Jane',
				'profile_bio'  => 'Designer',
				'seo_noindex'  => true,
			)
		);

		$this->assertStringNotContainsString( 'name="robots"', $head );
		$this->assertStringNotContainsString( 'name="description"', $head );
		$this->assertStringNotContainsString( 'og:description', $head );
		$this->assertStringContainsString( 'application/ld+json', $head );
	}

	/**
	 * Tests that the core block-theme viewport tag is unhooked on the lib page only.
	 */
	public function test_block_template_viewport_tag_removed_on_lib_page(): void {
		$lib_page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);
		update_option( GULOLI_Settings::OPTION_SETTINGS, array_merge( GULOLI_Settings::get_defaults(), array( 'page_id' => $lib_page ) ) );

		// Fails if core renames the function, so the unhook would silently miss.
		$this->assertTrue( function_exists( '_block_template_viewport_meta_tag' ) );

		$this->go_to( get_permalink( $lib_page ) );
		add_action( 'wp_head', '_block_template_viewport_meta_tag', 0 );
		apply_filters( 'template_include', 'theme-template.php' );

		$this->assertFalse( has_action( 'wp_head', '_block_template_viewport_meta_tag' ) );
	}

	/**
	 * Tests that Jetpack's Open Graph output is disabled on the lib page only.
	 */
	public function test_jetpack_open_graph_disabled_on_lib_page_only(): void {
		$lib_page   = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);
		$other_page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);
		update_option( GULOLI_Settings::OPTION_SETTINGS, array_merge( GULOLI_Settings::get_defaults(), array( 'page_id' => $lib_page ) ) );

		$this->go_to( get_permalink( $lib_page ) );
		$this->assertFalse( apply_filters( 'jetpack_enable_open_graph', true ) );

		$this->go_to( get_permalink( $other_page ) );
		$this->assertTrue( apply_filters( 'jetpack_enable_open_graph', true ) );
	}

	/**
	 * Tests that the settings page prints the core "Settings saved" notice, filed under "general".
	 */
	public function test_settings_page_prints_general_notices(): void {
		require_once ABSPATH . 'wp-admin/includes/template.php';
		$this->act_as( 'administrator' );
		add_settings_error( 'general', 'settings_updated', 'Saved marker.', 'success' );

		ob_start();
		( new GULOLI_Admin() )->render_page();

		$this->assertStringContainsString( 'Saved marker.', (string) ob_get_clean() );
	}

	/**
	 * A language pack wins over the bundled file, which fills in the strings the pack lacks.
	 *
	 * The pack translates "Links" differently from the bundled German file and has no other string.
	 */
	public function test_language_pack_wins_and_bundled_file_fills_the_gaps(): void {
		$pack = WP_LANG_DIR . '/plugins/gulo-link-in-bio-de_DE.mo';
		$this->assertFileDoesNotExist( $pack );
		wp_mkdir_p( dirname( $pack ) );

		$mo = new MO();
		$mo->set_header( 'Content-Type', 'text/plain; charset=UTF-8' );
		$mo->add_entry(
			array(
				'singular'     => 'Links',
				'translations' => array( 'Links from the pack' ),
			)
		);
		$this->assertTrue( $mo->export_to_file( $pack ) );

		try {
			$this->assertTrue( switch_to_locale( 'de_DE' ) );
			$from_pack    = __( 'Links', 'gulo-link-in-bio' );
			$from_bundled = __( 'Save Settings', 'gulo-link-in-bio' );
			restore_previous_locale();
			$restored = __( 'Save Settings', 'gulo-link-in-bio' );
		} finally {
			wp_delete_file( $pack );
			unload_textdomain( 'gulo-link-in-bio' );
		}

		$this->assertSame( 'Links from the pack', $from_pack );
		$this->assertSame( 'Einstellungen speichern', $from_bundled );
		$this->assertSame( 'Save Settings', $restored );
	}
}
