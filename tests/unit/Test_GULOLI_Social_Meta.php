<?php
/**
 * Unit tests for GULOLI_Social_Meta.
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * Test_GULOLI_Social_Meta class
 */
final class Test_GULOLI_Social_Meta extends TestCase {

	/**
	 * Sets up Brain\Monkey with simple escaping stubs.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'esc_attr' )->alias(
			static function ( $value ) {
				return htmlspecialchars( (string) $value, ENT_QUOTES );
			}
		);
		Functions\when( 'esc_url' )->alias(
			static function ( $value ) {
				return preg_match( '#^https?://#', (string) $value ) ? htmlspecialchars( (string) $value, ENT_QUOTES ) : '';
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
	 * Returns full settings.
	 *
	 * @return array<string, string>
	 */
	private function settings(): array {
		return array(
			'profile_name'  => 'Jane Doe',
			'profile_bio'   => 'Designer & maker',
			'profile_image' => 'https://example.com/jane.jpg',
		);
	}

	/**
	 * Maps tags to key => value.
	 *
	 * @param array $tags Tags.
	 * @return array<string, string>
	 */
	private function keys( array $tags ): array {
		return array_column( $tags, 'value', 'key' );
	}

	/**
	 * All required tags are built without an SEO plugin.
	 */
	public function test_builds_all_tags(): void {
		$map = $this->keys( GULOLI_Social_Meta::build_tags( $this->settings(), 'https://example.com/links/' ) );

		$this->assertSame( 'Jane Doe', $map['og:title'] );
		$this->assertSame( 'Designer & maker', $map['og:description'] );
		$this->assertSame( 'https://example.com/jane.jpg', $map['og:image'] );
		$this->assertSame( 'https://example.com/links/', $map['og:url'] );
		$this->assertSame( 'summary', $map['twitter:card'] );
		$this->assertSame( 'profile', $map['og:type'] );
	}

	/**
	 * Without an image the card falls back to "summary" and no image tag is built.
	 */
	public function test_no_image_uses_summary_card(): void {
		$s                  = $this->settings();
		$s['profile_image'] = '';
		$map                = $this->keys( GULOLI_Social_Meta::build_tags( $s, 'https://example.com/' ) );

		$this->assertSame( 'summary', $map['twitter:card'] );
		$this->assertArrayNotHasKey( 'og:image', $map );
		$this->assertArrayNotHasKey( 'twitter:image', $map );
	}

	/**
	 * Entirely empty data outputs nothing at all.
	 */
	public function test_all_empty_outputs_nothing(): void {
		$map = $this->keys(
			GULOLI_Social_Meta::build_tags(
				array(
					'profile_name'  => '  ',
					'profile_bio'   => '',
					'profile_image' => '',
				),
				''
			)
		);

		$this->assertSame( array(), $map );
	}

	/**
	 * Single empty fields omit only their own tags.
	 */
	public function test_partial_empty_values_are_omitted(): void {
		$s                  = $this->settings();
		$s['profile_bio']   = '';
		$s['profile_image'] = '';
		$map                = $this->keys( GULOLI_Social_Meta::build_tags( $s, 'https://example.com/' ) );

		$this->assertArrayNotHasKey( 'og:description', $map );
		$this->assertArrayNotHasKey( 'og:image', $map );
		$this->assertArrayHasKey( 'og:title', $map );
	}

	/**
	 * The square profile image never gets the large Twitter card.
	 */
	public function test_profile_image_uses_summary_card(): void {
		$map = $this->keys( GULOLI_Social_Meta::build_tags( $this->settings(), 'https://example.com/', GULOLI_Social_Meta::SEO_NONE, 'Alt' ) );

		$this->assertSame( 'summary', $map['twitter:card'] );
		$this->assertSame( 'https://example.com/jane.jpg', $map['twitter:image'] );
	}

	/**
	 * Yoast prints every tag itself (profile values come through its filters): nothing without alt text.
	 */
	public function test_yoast_adds_no_tags_without_alt(): void {
		$this->assertSame( array(), GULOLI_Social_Meta::build_tags( $this->settings(), 'https://example.com/', GULOLI_Social_Meta::SEO_YOAST ) );
	}

	/**
	 * Other SEO plugins: no tags at all.
	 */
	public function test_other_seo_plugin_outputs_nothing(): void {
		$this->assertSame( array(), GULOLI_Social_Meta::build_tags( $this->settings(), 'https://example.com/', GULOLI_Social_Meta::SEO_OTHER ) );
	}

	/**
	 * Values are escaped when rendered.
	 */
	public function test_render_escapes_values(): void {
		$s                 = $this->settings();
		$s['profile_name'] = '"><script>alert(1)</script>';
		$html              = GULOLI_Social_Meta::render( GULOLI_Social_Meta::build_tags( $s, 'https://example.com/' ) );

		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringContainsString( '&lt;script&gt;', $html );
		$this->assertStringContainsString( '<meta property="og:image" content="https://example.com/jane.jpg">', $html );
	}

	/**
	 * URLs that esc_url rejects produce no tag.
	 */
	public function test_render_skips_invalid_urls(): void {
		$s                  = $this->settings();
		$s['profile_image'] = 'javascript:alert(1)';
		$html               = GULOLI_Social_Meta::render( GULOLI_Social_Meta::build_tags( $s, 'https://example.com/' ) );

		$this->assertStringNotContainsString( 'javascript:', $html );
		$this->assertStringNotContainsString( 'og:image', $html );
	}

	/**
	 * Rendering nothing returns an empty string.
	 */
	public function test_render_empty(): void {
		$this->assertSame( '', GULOLI_Social_Meta::render( array() ) );
	}

	/**
	 * The filter can override the detected SEO plugin.
	 */
	public function test_detect_seo_plugin_filter_overrides_result(): void {
		Filters\expectApplied( 'guloli_social_meta_seo_plugin' )->once()->andReturn( GULOLI_Social_Meta::SEO_OTHER );

		$this->assertSame( GULOLI_Social_Meta::SEO_OTHER, GULOLI_Social_Meta::detect_seo_plugin() );
	}

	/**
	 * Invalid filter values fall back to the detected value.
	 */
	public function test_detect_seo_plugin_ignores_invalid_filter_value(): void {
		Filters\expectApplied( 'guloli_social_meta_seo_plugin' )->once()->andReturn( 'bogus' );

		$this->assertSame( GULOLI_Social_Meta::SEO_NONE, GULOLI_Social_Meta::detect_seo_plugin() );
	}

	/**
	 * Alt text adds og:image:alt and twitter:image:alt next to the image.
	 */
	public function test_image_alt_tags(): void {
		$map = $this->keys( GULOLI_Social_Meta::build_tags( $this->settings(), 'https://example.com/', GULOLI_Social_Meta::SEO_NONE, 'Portrait of Jane' ) );

		$this->assertSame( 'Portrait of Jane', $map['og:image:alt'] );
		$this->assertSame( 'Portrait of Jane', $map['twitter:image:alt'] );
	}

	/**
	 * No alt text or no image: no alt tags.
	 */
	public function test_no_alt_tags_without_alt_or_image(): void {
		$map = $this->keys( GULOLI_Social_Meta::build_tags( $this->settings(), 'https://example.com/' ) );
		$this->assertArrayNotHasKey( 'og:image:alt', $map );

		$s                  = $this->settings();
		$s['profile_image'] = '';
		$map                = $this->keys( GULOLI_Social_Meta::build_tags( $s, 'https://example.com/', GULOLI_Social_Meta::SEO_NONE, 'Orphan alt' ) );
		$this->assertArrayNotHasKey( 'og:image:alt', $map );
	}

	/**
	 * With Yoast only og:image:alt is added (Yoast has no alt tag), and only with an image.
	 */
	public function test_yoast_adds_og_image_alt_only(): void {
		$map = $this->keys( GULOLI_Social_Meta::build_tags( $this->settings(), 'https://example.com/', GULOLI_Social_Meta::SEO_YOAST, 'Alt' ) );
		$this->assertSame( array( 'og:image:alt' => 'Alt' ), $map );

		$s                  = $this->settings();
		$s['profile_image'] = '';
		$this->assertSame( array(), GULOLI_Social_Meta::build_tags( $s, 'https://example.com/', GULOLI_Social_Meta::SEO_YOAST, 'Alt' ) );
	}

	/**
	 * The profile image URL helper returns an absolute URL or ''.
	 */
	public function test_profile_image_url(): void {
		$this->assertSame( 'https://example.com/jane.jpg', GULOLI_Social_Meta::profile_image_url( $this->settings() ) );
		$this->assertSame( '', GULOLI_Social_Meta::profile_image_url( array() ) );
		$this->assertSame( '', GULOLI_Social_Meta::profile_image_url( array( 'profile_image' => 'javascript:alert(1)' ) ) );
	}

	/**
	 * Relative image URLs are made absolute or dropped.
	 */
	public function test_image_url_is_made_absolute(): void {
		Functions\when( 'home_url' )->justReturn( 'https://example.com:8080/blog' );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );

		// Root-relative: host (and port) of the site, not the /blog subdirectory.
		$this->assertSame( 'https://example.com:8080/wp-content/a.jpg', GULOLI_Social_Meta::absolute_url( '/wp-content/a.jpg' ) );
		$this->assertSame( 'https://cdn.example.com/a.jpg', GULOLI_Social_Meta::absolute_url( '//cdn.example.com/a.jpg' ) );
		$this->assertSame( 'http://example.com/a.jpg', GULOLI_Social_Meta::absolute_url( 'http://example.com/a.jpg' ) );
		$this->assertSame( '', GULOLI_Social_Meta::absolute_url( 'a.jpg' ) );

		$s                  = $this->settings();
		$s['profile_image'] = '/wp-content/a.jpg';
		$map                = $this->keys( GULOLI_Social_Meta::build_tags( $s, 'https://example.com/' ) );
		$this->assertSame( 'https://example.com:8080/wp-content/a.jpg', $map['og:image'] );

		$s['profile_image'] = 'a.jpg';
		$map                = $this->keys( GULOLI_Social_Meta::build_tags( $s, 'https://example.com/' ) );
		$this->assertArrayNotHasKey( 'og:image', $map );
	}

	/**
	 * The alt lookup reads the Media Library attachment meta.
	 */
	public function test_get_image_alt_reads_attachment_meta(): void {
		Functions\when( 'home_url' )->justReturn( 'https://example.com' );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'attachment_url_to_postid' )->justReturn( 7 );
		Functions\when( 'get_post_meta' )->justReturn( 'Portrait' );
		$this->assertSame( 'Portrait', GULOLI_Social_Meta::get_image_alt( 'https://example.com/a.jpg' ) );

		Functions\when( 'attachment_url_to_postid' )->justReturn( 0 );
		$this->assertSame( '', GULOLI_Social_Meta::get_image_alt( 'https://example.com/a.jpg' ) );
		$this->assertSame( '', GULOLI_Social_Meta::get_image_alt( '' ) );
	}

	/**
	 * Tests robots and description without an SEO plugin.
	 */
	public function test_basic_meta_without_seo_plugin(): void {
		$html = GULOLI_Social_Meta::render_basic_meta( $this->settings() + array( 'seo_noindex' => true ), GULOLI_Social_Meta::SEO_NONE );

		$this->assertStringContainsString( '<meta name="robots" content="noindex,follow">', $html );
		$this->assertStringContainsString( '<meta name="description" content="Designer &amp; maker">', $html );
	}

	/**
	 * Tests that with Yoast neither robots nor description is printed (both go through its filters).
	 */
	public function test_basic_meta_skipped_for_yoast(): void {
		$this->assertSame( '', GULOLI_Social_Meta::render_basic_meta( $this->settings() + array( 'seo_noindex' => true ), GULOLI_Social_Meta::SEO_YOAST ) );
	}

	/**
	 * Tests that another SEO plugin gets neither robots nor description.
	 */
	public function test_basic_meta_skipped_for_other_seo_plugin(): void {
		$this->assertSame( '', GULOLI_Social_Meta::render_basic_meta( $this->settings() + array( 'seo_noindex' => true ), GULOLI_Social_Meta::SEO_OTHER ) );
	}

	/**
	 * Tests that no robots tag is printed without the noindex opt-in, and no empty description.
	 */
	public function test_basic_meta_without_noindex_or_bio(): void {
		$this->assertSame( '', GULOLI_Social_Meta::render_basic_meta( array( 'profile_name' => 'Jane' ) ) );
	}

	/**
	 * Tests the JSON-LD block, including the absolute image URL.
	 */
	public function test_json_ld_uses_absolute_image_url(): void {
		Functions\when( 'home_url' )->justReturn( 'https://example.com' );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );

		$settings                  = $this->settings();
		$settings['profile_image'] = '/wp-content/uploads/jane.jpg';
		$html                      = GULOLI_Social_Meta::render_json_ld( $settings, 'https://example.com/bio/', GULOLI_Social_Meta::SEO_YOAST );

		$this->assertStringStartsWith( '<script type="application/ld+json">', $html );
		$this->assertStringContainsString( '"image":"https:\/\/example.com\/wp-content\/uploads\/jane.jpg"', $html );
		$this->assertStringContainsString( '"name":"Jane Doe"', $html );
		$this->assertStringContainsString( '"url":"https:\/\/example.com\/bio\/"', $html );
	}

	/**
	 * Tests that an unusable image URL is left out of the JSON-LD.
	 */
	public function test_json_ld_drops_unsafe_image(): void {
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );

		$settings                  = $this->settings();
		$settings['profile_image'] = 'javascript:alert(1)';

		$this->assertStringNotContainsString( '"image"', GULOLI_Social_Meta::render_json_ld( $settings, '' ) );
	}

	/**
	 * Tests that another SEO plugin gets no JSON-LD.
	 */
	public function test_json_ld_skipped_for_other_seo_plugin(): void {
		$this->assertSame( '', GULOLI_Social_Meta::render_json_ld( $this->settings(), 'https://example.com/bio/', GULOLI_Social_Meta::SEO_OTHER ) );
	}
}
