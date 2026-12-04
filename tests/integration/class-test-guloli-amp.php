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
		$guloli_settings = wp_parse_args(
			array(
				'profile_image' => 'https://example.com/avatar.jpg',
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
	}

	/**
	 * An AMP request gets <amp-img layout="fixed"> without loading/decoding.
	 */
	public function test_profile_image_is_amp_img_on_amp_request(): void {
		self::$guloli_amp_request = true;

		$html = $this->render();

		$this->assertStringContainsString( '<amp-img', $html );
		$this->assertStringContainsString( 'layout="fixed"', $html );
		$this->assertStringContainsString( 'alt="Profile photo of Jane Doe"', $html );
		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringNotContainsString( 'loading=', $html );
		$this->assertStringNotContainsString( 'decoding=', $html );
	}
}
