<?php
/**
 * Integration test — profile image markup on AMP and non-AMP requests.
 *
 * Renders templates/display.php with real WordPress escaping functions.
 *
 * @package GuloLinkInBio
 */

/**
 * Test_GULOLI_AMP_Integration class
 */
final class Test_GULOLI_AMP_Integration extends WP_UnitTestCase {

	/**
	 * Whether the stubbed amp_is_request() reports an AMP request.
	 *
	 * @var bool
	 */
	public static $guloli_amp_request = false;

	/**
	 * Resets the AMP flag before each test.
	 */
	public function set_up(): void {
		parent::set_up();
		require_once dirname( __DIR__ ) . '/helpers/amp-functions.php';
		self::$guloli_amp_request = false;
	}

	/**
	 * Renders the display partial with a profile image.
	 *
	 * @return string
	 */
	private function render(): string {
		$attachment_id = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', 'Jane Doe portrait' );

		$guloli_settings = wp_parse_args(
			array(
				'profile_image' => wp_get_attachment_url( $attachment_id ),
				'profile_name'  => 'Jane Doe',
			),
			GULOLI_Settings::get_defaults()
		);
		$guloli_links    = array();

		ob_start();
		require dirname( __DIR__, 2 ) . '/templates/display.php';
		return (string) ob_get_clean();
	}

	/**
	 * A normal request gets the standard <img>.
	 */
	public function test_profile_image_is_img_on_normal_request(): void {
		$html = $this->render();

		$this->assertStringContainsString( '<img', $html );
		$this->assertStringContainsString( 'loading="eager"', $html );
		$this->assertStringNotContainsString( '<amp-img', $html );
		$this->assertStringContainsString( 'fetchpriority="high"', $html );
		$this->assertStringContainsString( 'srcset=', $html );
		$this->assertStringContainsString( 'alt="Jane Doe portrait"', $html );
		$this->assertStringContainsString( '<main class="lib-main">', $html );
	}

	/**
	 * An AMP request gets <amp-img layout="fixed"> without loading/decoding.
	 */
	public function test_profile_image_is_amp_img_on_amp_request(): void {
		self::$guloli_amp_request = true;

		$html = $this->render();

		$this->assertStringContainsString( '<amp-img', $html );
		$this->assertStringContainsString( 'layout="fixed"', $html );
		$this->assertStringContainsString( 'alt="Jane Doe portrait"', $html );
		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringNotContainsString( 'loading=', $html );
		$this->assertStringNotContainsString( 'decoding=', $html );
	}
}
