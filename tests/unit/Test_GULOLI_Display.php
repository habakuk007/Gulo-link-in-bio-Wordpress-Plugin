<?php
/**
 * Unit tests for templates/display.php (profile image, landmarks) and
 * templates/social-links.php (rel attributes).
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
		// Another test may have defined Polylang's function globally; report no language either way.
		if ( function_exists( 'pll_current_language' ) ) {
			Functions\when( 'pll_current_language' )->justReturn( '' );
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
	 * Stubs the Media Library lookup for the profile image.
	 *
	 * @param int    $id  Attachment ID (0 = image is not in the Media Library).
	 * @param string $alt Attachment alt text.
	 */
	private function stub_media( int $id, string $alt ): void {
		Functions\when( 'attachment_url_to_postid' )->justReturn( $id );
		Functions\when( 'get_post_meta' )->justReturn( $alt );
	}

	/**
	 * Stubs wp_get_attachment_image() with the markup WordPress would build.
	 *
	 * @param string $html Markup to return ('' = not an image attachment).
	 */
	private function stub_attachment_image( string $html ): void {
		Functions\when( 'wp_get_attachment_image' )->justReturn( $html );
	}

	/**
	 * Renders the partial with a profile image and returns the HTML.
	 *
	 * @param array<int, array<string, mixed>> $guloli_links Link items.
	 * @param array<string, mixed>             $extra        Further settings.
	 * @return string
	 */
	private function render( array $guloli_links = array(), array $extra = array() ): string {
		$guloli_settings = $extra + array(
			'profile_image' => 'https://example.com/a.jpg',
			'profile_name'  => 'Jane <Doe>',
			'profile_bio'   => '',
			'button_style'  => 'solid',
		);

		ob_start();
		require dirname( __DIR__, 2 ) . '/templates/display.php';
		return (string) ob_get_clean();
	}

	/**
	 * A Media Library image is rendered by wp_get_attachment_image() at ~192 px,
	 * eager and with high fetch priority.
	 */
	public function test_renders_attachment_image_when_amp_is_not_available(): void {
		$this->stub_media( 42, 'Jane Doe portrait' );
		Functions\expect( 'wp_get_attachment_image' )
			->once()
			->with(
				42,
				array( 192, 192 ),
				false,
				Mockery::on(
					static function ( $attr ) {
						return is_array( $attr )
							&& 'eager' === $attr['loading']
							&& 'high' === $attr['fetchpriority']
							&& false !== strpos( $attr['sizes'], '96px' );
					}
				)
			)
			->andReturn( '<img src="https://example.com/a-300x300.jpg" srcset="https://example.com/a-150x150.jpg 150w" alt="Jane Doe portrait" />' );

		$html = $this->render();

		$this->assertStringContainsString( 'a-300x300.jpg', $html );
		$this->assertStringContainsString( 'srcset=', $html );
		$this->assertStringNotContainsString( 'src="https://example.com/a.jpg"', $html );
		$this->assertStringNotContainsString( '<amp-img', $html );
	}

	/**
	 * An attachment that is not an image (empty markup) falls back to the plain <img>.
	 */
	public function test_falls_back_to_img_when_attachment_markup_is_empty(): void {
		$this->stub_media( 42, 'Jane Doe portrait' );
		$this->stub_attachment_image( '' );
		$html = $this->render();

		$this->assertStringContainsString( 'src="https://example.com/a.jpg"', $html );
		$this->assertStringContainsString( 'alt="Jane Doe portrait"', $html );
	}

	/**
	 * On an AMP request (amp_is_request()) <amp-img layout="fixed"> is used.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_renders_amp_img_on_amp_request(): void {
		Functions\when( 'amp_is_request' )->justReturn( true );
		Functions\expect( 'wp_get_attachment_image' )->never();

		$this->stub_media( 42, 'Jane Doe portrait' );
		$html = $this->render();

		$this->assertStringContainsString( '<amp-img', $html );
		$this->assertStringContainsString( 'layout="fixed"', $html );
		$this->assertStringContainsString( 'alt="Jane Doe portrait"', $html );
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

		$this->stub_media( 42, 'Jane Doe portrait' );
		$this->stub_attachment_image( '<img src="https://example.com/a-300x300.jpg" alt="" />' );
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

		$this->stub_media( 42, 'Jane Doe portrait' );
		$this->assertStringContainsString( '<amp-img', $this->render() );
	}

	/**
	 * An image outside the Media Library has no alt text, so the alt is empty.
	 */
	public function test_alt_is_empty_without_attachment(): void {
		$this->stub_media( 0, '' );
		Functions\expect( 'wp_get_attachment_image' )->never();

		$html = $this->render();
		$this->assertStringContainsString( 'alt=""', $html );
		$this->assertStringContainsString( 'src="https://example.com/a.jpg"', $html );
		$this->assertStringContainsString( 'fetchpriority="high"', $html );
		$this->assertStringContainsString( 'loading="eager"', $html );
	}

	/**
	 * Profile and links sit in one <main>; the skip link comes before it and the
	 * footer after it.
	 */
	public function test_main_landmark_wraps_content_but_not_footer(): void {
		$this->stub_media( 0, '' );
		$html = $this->render(
			array(
				array(
					'type'   => 'link',
					'title'  => 'Shop',
					'url'    => 'https://example.com/shop',
					'active' => true,
				),
			)
		);

		$this->assertSame( 1, substr_count( $html, '<main' ) );
		$skip    = strpos( $html, 'class="lib-skip-link"' );
		$main    = strpos( $html, '<main' );
		$profile = strpos( $html, 'class="lib-profile"' );
		$nav     = strpos( $html, 'id="lib-links"' );
		$end     = strpos( $html, '</main>' );
		$footer  = strpos( $html, '<footer' );

		$this->assertNotFalse( $skip );
		$this->assertNotFalse( $nav );
		$this->assertLessThan( $main, $skip );
		$this->assertLessThan( $profile, $main );
		$this->assertLessThan( $end, $nav );
		$this->assertLessThan( $footer, $end );
		$this->assertStringContainsString( 'href="#lib-links"', $html );
	}

	/**
	 * Renders the partial with one link button.
	 *
	 * @param array<string, mixed> $extra Further settings.
	 * @return string
	 */
	private function render_link( array $extra = array() ): string {
		$this->stub_media( 0, '' );
		return $this->render(
			array(
				array(
					'type'   => 'link',
					'title'  => 'Shop',
					'url'    => 'https://example.com/shop',
					'active' => true,
				),
			),
			$extra
		);
	}

	/**
	 * Link buttons open in a new tab by default (setting missing or on) and say so.
	 */
	public function test_link_button_opens_in_new_tab_by_default(): void {
		foreach ( array( array(), array( 'links_open_new_tab' => true ) ) as $extra ) {
			$html = $this->render_link( $extra );

			$this->assertStringContainsString( 'target="_blank"', $html );
			$this->assertStringContainsString( 'rel="noopener noreferrer"', $html );
			$this->assertStringContainsString( 'aria-label="Shop (opens in new tab)"', $html );
		}
	}

	/**
	 * With the setting off, link buttons have no target and no new-tab aria-label.
	 */
	public function test_link_button_in_same_tab_when_setting_is_off(): void {
		$html = $this->render_link( array( 'links_open_new_tab' => false ) );

		$this->assertStringContainsString( 'href="https://example.com/shop"', $html );
		$this->assertStringNotContainsString( 'target=', $html );
		$this->assertStringNotContainsString( 'opens in new tab', $html );
		$this->assertStringNotContainsString( 'aria-label="Shop', $html );
		$this->assertStringContainsString( '<span class="lib-link-title">Shop</span>', $html );
	}

	/**
	 * Renders templates/social-links.php with one Mastodon link.
	 *
	 * @param bool                 $new_tab Value of the social_open_new_tab setting.
	 * @param array<string, mixed> $link    Overrides for the link entry.
	 * @return string
	 */
	private function render_social( bool $new_tab, array $link = array() ): string {
		$guloli_settings     = array(
			'social_icon_size'    => 'md',
			'social_icon_style'   => 'brand',
			'social_open_new_tab' => $new_tab,
		);
		$guloli_social_links = array(
			array(
				'platform' => 'mastodon',
				'url'      => 'https://mastodon.social/@jane',
				'name'     => 'Mastodon',
				'color'    => '6364ff',
			),
		);
		$guloli_social_links = array( array_merge( $guloli_social_links[0], $link ) );

		ob_start();
		require dirname( __DIR__, 2 ) . '/templates/social-links.php';
		return (string) ob_get_clean();
	}

	/**
	 * Social links keep rel="me" (fediverse verification) in the same tab.
	 */
	public function test_social_link_has_rel_me_in_same_tab(): void {
		$html = $this->render_social( false );

		$this->assertStringContainsString( 'rel="me noopener"', $html );
		$this->assertStringNotContainsString( 'target="_blank"', $html );
	}

	/**
	 * Social links keep rel="me" when they open in a new tab.
	 */
	public function test_social_link_has_rel_me_in_new_tab(): void {
		$html = $this->render_social( true );

		$this->assertStringContainsString( 'target="_blank"', $html );
		$this->assertStringContainsString( 'rel="me noopener noreferrer"', $html );
	}

	/**
	 * Platforms that are not profiles (rel_me false: chats, e-mail, feeds) get no rel="me".
	 */
	public function test_social_link_without_rel_me(): void {
		$link = array(
			'platform' => 'signal',
			'url'      => 'https://signal.group/#abc',
			'name'     => 'Signal',
			'rel_me'   => false,
		);

		$this->assertStringContainsString( 'rel="noopener"', $this->render_social( false, $link ) );
		$html = $this->render_social( true, $link );
		$this->assertStringContainsString( 'rel="noopener noreferrer"', $html );
		$this->assertStringNotContainsString( 'rel="me', $html );

		$this->assertStringContainsString( 'rel="me noopener"', $this->render_social( false, array( 'rel_me' => true ) ) );
	}

	/**
	 * With the blog section off, no blog markup and no query.
	 */
	public function test_blog_section_hidden_when_disabled(): void {
		Functions\expect( 'get_transient' )->never();
		$html = $this->render( array(), array( 'profile_image' => '' ) );

		$this->assertStringNotContainsString( 'lib-blog', $html );
	}

	/**
	 * Enabled: heading, labelled nav and the same link button class; new-tab label only when set.
	 */
	public function test_blog_section_renders_posts(): void {
		Functions\when( 'get_option' )->justReturn( 0 );
		Functions\when( 'determine_locale' )->justReturn( 'en_US' );
		Functions\when( 'sanitize_key' )->returnArg();
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'get_transient' )->justReturn(
			array(
				array(
					'title' => 'First <post>',
					'url'   => 'https://example.com/first/',
				),
				array(
					'title' => 'Second',
					'url'   => 'https://example.com/second/',
				),
			)
		);
		$html = $this->render(
			array(),
			array(
				'profile_image'      => '',
				'blog_enabled'       => true,
				'blog_count'         => 1,
				'blog_section_label' => 'News',
			)
		);

		$this->assertStringContainsString( 'class="lib-blog"', $html );
		$this->assertStringContainsString( '>News</h2>', $html );
		$this->assertStringContainsString( 'class="lib-link-btn"', $html );
		$this->assertStringContainsString( 'https://example.com/first/', $html );
		$this->assertStringNotContainsString( 'https://example.com/second/', $html );
		$this->assertStringNotContainsString( 'target="_blank"', $html );
	}

	/**
	 * New-tab option adds target, rel and the "(opens in new tab)" label.
	 */
	public function test_blog_section_new_tab(): void {
		Functions\when( 'get_option' )->justReturn( 0 );
		Functions\when( 'determine_locale' )->justReturn( 'en_US' );
		Functions\when( 'sanitize_key' )->returnArg();
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'get_transient' )->justReturn(
			array(
				array(
					'title' => 'First',
					'url'   => 'https://example.com/first/',
				),
			)
		);
		$html = $this->render(
			array(),
			array(
				'profile_image'        => '',
				'blog_enabled'         => true,
				'blog_open_in_new_tab' => true,
			)
		);

		$this->assertStringContainsString( 'target="_blank"', $html );
		$this->assertStringContainsString( 'aria-label="First (opens in new tab)"', $html );
		$this->assertStringContainsString( '>Blog</h2>', $html );
	}
}
