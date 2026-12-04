<?php
/**
 * Unit tests for the profile image block in templates/display.php.
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * Test_GULOLI_Display class
 */
final class Test_GULOLI_Display extends TestCase {

	/**
	 * Sets up Brain\Monkey and stubs the WP functions used by the partial.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\stubs(
			array(
				'esc_html'     => null,
				'esc_attr'     => null,
				'esc_url'      => null,
				'__'           => null,
				'esc_html__'   => null,
				'esc_attr__'   => null,
				'esc_html_e'   => null,
				'esc_attr_e'   => null,
				'home_url'     => '/',
				'get_bloginfo' => 'Site',
			)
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
	 * Renders the partial with a profile image and returns the HTML.
	 *
	 * @return string
	 */
	private function render(): string {
		$guloli_settings = array(
			'profile_image' => 'https://example.com/a.jpg',
			'profile_name'  => 'Jane <Doe>',
			'profile_bio'   => '',
			'button_style'  => 'solid',
		);
		$guloli_links    = array();

		ob_start();
		require dirname( __DIR__, 2 ) . '/templates/display.php';
		return (string) ob_get_clean();
	}

	/**
	 * Without an AMP plugin the standard <img> is used.
	 */
	public function test_renders_img_when_amp_is_not_available(): void {
		$html = $this->render();

		$this->assertStringContainsString( '<img', $html );
		$this->assertStringContainsString( 'loading="eager"', $html );
		$this->assertStringNotContainsString( '<amp-img', $html );
		$this->assertStringContainsString( 'alt="Profile photo of Jane <Doe>"', $html );
	}

	/**
	 * On an AMP request (amp_is_request()) <amp-img layout="fixed"> is used.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_renders_amp_img_on_amp_request(): void {
		Functions\when( 'amp_is_request' )->justReturn( true );

		$html = $this->render();

		$this->assertStringContainsString( '<amp-img', $html );
		$this->assertStringContainsString( 'layout="fixed"', $html );
		$this->assertStringContainsString( 'alt="Profile photo of Jane <Doe>"', $html );
		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringNotContainsString( 'loading=', $html );
		$this->assertStringNotContainsString( 'decoding=', $html );
	}

	/**
	 * Keeps the standard <img> when amp_is_request() returns false.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_renders_img_when_amp_is_request_false(): void {
		Functions\when( 'amp_is_request' )->justReturn( false );

		$html = $this->render();

		$this->assertStringContainsString( '<img', $html );
		$this->assertStringNotContainsString( '<amp-img', $html );
	}

	/**
	 * Honours the legacy is_amp_endpoint() helper as a fallback.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_falls_back_to_is_amp_endpoint(): void {
		Functions\when( 'is_amp_endpoint' )->justReturn( true );

		$this->assertStringContainsString( '<amp-img', $this->render() );
	}
}
