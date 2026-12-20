<?php
/**
 * Unit tests for GULOLI_SEO_Compat.
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * Test_GULOLI_SEO_Compat class
 *
 * Every test runs in its own process: the helper defines RANK_MATH_VERSION, a constant that
 * cannot be undefined and would make SEO-plugin detection in other test files see Rank Math.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class Test_GULOLI_SEO_Compat extends TestCase {

	/**
	 * Sets up Brain\Monkey with escaping stubs.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'wp_parse_args' )->alias(
			static function ( $args, $defaults = array() ) {
				return array_merge( $defaults, $args );
			}
		);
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
	 * Profile values as built from settings.
	 *
	 * @param array<string, mixed> $override Overrides.
	 * @return array<string, mixed>
	 */
	private function values( array $override = array() ): array {
		return array_merge(
			array(
				'name'    => 'Jane Doe',
				'bio'     => 'Designer & maker',
				'image'   => 'https://example.com/jane.jpg',
				'type'    => 'profile',
				'noindex' => false,
			),
			$override
		);
	}

	/**
	 * Puts the callbacks into "lib page, Rank Math active" state.
	 *
	 * @param array<string, mixed> $settings Settings overrides.
	 */
	private function on_lib_page( array $settings = array() ): GULOLI_SEO_Compat {
		Functions\when( 'add_filter' )->justReturn( true );
		Functions\when( 'apply_filters' )->alias(
			static function ( $tag, $value ) {
				return $value;
			}
		);
		Functions\when( 'is_page' )->justReturn( true );
		Functions\when( 'get_bloginfo' )->justReturn( 'My Site' );
		Functions\when( 'get_option' )->justReturn(
			array_merge(
				array(
					'page_id'       => 7,
					'profile_name'  => 'Jane Doe',
					'profile_bio'   => 'Designer & maker',
					'profile_image' => 'https://example.com/jane.jpg',
				),
				$settings
			)
		);

		if ( ! defined( 'RANK_MATH_VERSION' ) ) {
			define( 'RANK_MATH_VERSION', '1' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Simulates the SEO plugin.
		}

		return new GULOLI_SEO_Compat();
	}

	/**
	 * The title is the profile name, plus the site name when different.
	 */
	public function test_build_title(): void {
		$this->assertSame( 'Jane Doe - My Site', GULOLI_SEO_Compat::build_title( ' Jane Doe ', 'My Site' ) );
		$this->assertSame( 'Jane Doe', GULOLI_SEO_Compat::build_title( 'Jane Doe', 'jane doe' ) );
		$this->assertSame( 'Jane Doe', GULOLI_SEO_Compat::build_title( 'Jane Doe', '' ) );
		$this->assertSame( '', GULOLI_SEO_Compat::build_title( '', 'My Site' ) );
	}

	/**
	 * Profile values follow the settings, with the og type by profile type.
	 */
	public function test_profile_values(): void {
		Functions\when( 'home_url' )->justReturn( 'https://example.com' );

		$v = GULOLI_SEO_Compat::profile_values(
			array(
				'profile_name'  => ' Acme ',
				'profile_type'  => 'organization',
				'profile_image' => '/logo.png',
				'seo_noindex'   => '1',
			)
		);

		$this->assertSame( 'Acme', $v['name'] );
		$this->assertSame( 'website', $v['type'] );
		$this->assertSame( 'https://example.com/logo.png', $v['image'] );
		$this->assertSame( '', $v['bio'] );
		$this->assertTrue( $v['noindex'] );
	}

	/**
	 * AIOSEO Open Graph map gets the profile values; stale image size keys go.
	 */
	public function test_build_aioseo_tags_og(): void {
		$tags = GULOLI_SEO_Compat::build_aioseo_tags(
			array(
				'og:title'            => 'Page',
				'og:type'             => 'article',
				'og:image'            => 'https://example.com/page.jpg',
				'og:image:secure_url' => 'https://example.com/page.jpg',
				'og:image:width'      => 1200,
				'og:image:height'     => 630,
				'og:site_name'        => 'My Site',
			),
			$this->values(),
			true
		);

		$this->assertSame( 'Jane Doe', $tags['og:title'] );
		$this->assertSame( 'Designer & maker', $tags['og:description'] );
		$this->assertSame( 'profile', $tags['og:type'] );
		$this->assertSame( 'https://example.com/jane.jpg', $tags['og:image'] );
		$this->assertSame( 'My Site', $tags['og:site_name'] );
		$this->assertArrayNotHasKey( 'og:image:width', $tags );
		$this->assertArrayNotHasKey( 'og:image:height', $tags );
		$this->assertArrayNotHasKey( 'og:image:secure_url', $tags );
	}

	/**
	 * AIOSEO Twitter map: summary card and profile values; empty values keep the plugin's.
	 */
	public function test_build_aioseo_tags_twitter(): void {
		$tags = GULOLI_SEO_Compat::build_aioseo_tags(
			array(
				'twitter:card'  => 'summary_large_image',
				'twitter:title' => 'Page',
			),
			$this->values(
				array(
					'bio'   => '',
					'image' => '',
				)
			),
			false
		);

		$this->assertSame( 'summary', $tags['twitter:card'] );
		$this->assertSame( 'Jane Doe', $tags['twitter:title'] );
		$this->assertArrayNotHasKey( 'twitter:description', $tags );
		$this->assertArrayNotHasKey( 'twitter:image', $tags );
	}

	/**
	 * TSF render data: matching tags are rewritten, old image entries dropped, a missing image added.
	 */
	public function test_build_tsf_render_data(): void {
		$data = GULOLI_SEO_Compat::build_tsf_render_data(
			array(
				'og:type'        => array(
					'attributes' => array(
						'property' => 'og:type',
						'content'  => 'article',
					),
				),
				'og:title'       => array(
					'attributes' => array(
						'property' => 'og:title',
						'content'  => 'Page',
					),
				),
				'og:image:0'     => array(
					'attributes' => array(
						'property' => 'og:image',
						'content'  => 'https://example.com/p.jpg',
					),
				),
				'og:image:width' => array(
					'attributes' => array(
						'property' => 'og:image:width',
						'content'  => '1200',
					),
				),
				'twitter:card'   => array(
					'attributes' => array(
						'name'    => 'twitter:card',
						'content' => 'summary_large_image',
					),
				),
				'canonical'      => array(
					'attributes' => array(
						'rel'  => 'canonical',
						'href' => 'https://example.com/',
					),
					'tag'        => 'link',
				),
			),
			$this->values()
		);

		$this->assertSame( 'profile', $data['og:type']['attributes']['content'] );
		$this->assertSame( 'Jane Doe', $data['og:title']['attributes']['content'] );
		$this->assertSame( 'https://example.com/jane.jpg', $data['og:image:0']['attributes']['content'] );
		$this->assertArrayNotHasKey( 'og:image:width', $data );
		$this->assertSame( 'summary', $data['twitter:card']['attributes']['content'] );
		$this->assertArrayHasKey( 'canonical', $data );
		$this->assertSame( 'https://example.com/jane.jpg', $data['guloli-twitter:image']['attributes']['content'] );
		$this->assertArrayNotHasKey( 'guloli-og:image', $data );
	}

	/**
	 * SEOPress tags are escaped and empty values yield nothing.
	 */
	public function test_meta_tag(): void {
		$this->assertSame(
			'<meta property="og:title" content="A &amp; &quot;B&quot;">',
			GULOLI_SEO_Compat::meta_tag( 'property', 'og:title', 'A & "B"' )
		);
		$this->assertSame( '', GULOLI_SEO_Compat::meta_tag( 'name', 'twitter:image', 'javascript:x', true ) );
	}

	/**
	 * Plain-value callbacks use the profile on the lib page.
	 */
	public function test_callbacks_on_lib_page(): void {
		$c = $this->on_lib_page();

		$this->assertSame( 'Jane Doe - My Site', $c->filter_title( 'Page title' ) );
		$this->assertSame( 'Jane Doe', $c->filter_title_text( 'Page title' ) );
		$this->assertSame( 'Designer & maker', $c->filter_description( 'Excerpt' ) );
		$this->assertSame( 'profile', $c->filter_og_type( 'article' ) );
		$this->assertSame( 'https://example.com/jane.jpg', $c->filter_image( 'https://example.com/featured.jpg' ) );
		$this->assertSame( 'summary', $c->filter_twitter_card( 'summary_large_image' ) );
		$this->assertStringContainsString( 'content="Jane Doe"', $c->filter_seopress_og_title( '<meta property="og:title" content="Page">' ) );
		$this->assertStringContainsString( 'twitter:image', $c->filter_seopress_twitter_thumb( '<meta name="twitter:image" content="x">' ) );
	}

	/**
	 * Empty profile values leave the SEO plugin's values alone.
	 */
	public function test_callbacks_keep_values_when_profile_empty(): void {
		$c = $this->on_lib_page(
			array(
				'profile_name'  => '',
				'profile_bio'   => '',
				'profile_image' => '',
			)
		);

		$this->assertSame( 'Page title', $c->filter_title( 'Page title' ) );
		$this->assertSame( 'Excerpt', $c->filter_description( 'Excerpt' ) );
		$this->assertSame( 'https://example.com/featured.jpg', $c->filter_image( 'https://example.com/featured.jpg' ) );
		$this->assertSame( 'summary_large_image', $c->filter_twitter_card( 'summary_large_image' ) );
		$this->assertSame( '<meta property="og:title" content="Page">', $c->filter_seopress_og_title( '<meta property="og:title" content="Page">' ) );
	}

	/**
	 * Robots: noindex only when the setting is on.
	 */
	public function test_robots(): void {
		$c = $this->on_lib_page( array( 'seo_noindex' => 1 ) );

		$this->assertSame(
			'noindex',
			$c->filter_rank_math_robots(
				array(
					'index'  => 'index',
					'follow' => 'follow',
				)
			)['index']
		);
		$this->assertSame(
			array(
				'follow'  => 'follow',
				'noindex' => 'noindex',
			),
			$c->filter_aioseo_robots(
				array(
					'index'  => 'index',
					'follow' => 'follow',
				)
			)
		);
		$this->assertSame( 'noindex', $c->filter_tsf_robots( array( 'noindex' => '' ) )['noindex'] );
		$this->assertSame( '<meta name="robots" content="noindex, follow">', $c->filter_seopress_robots( '<meta name="robots" content="index">' ) );

		$off = $this->on_lib_page( array( 'seo_noindex' => 0 ) );
		$this->assertSame( array( 'index' => 'index' ), $off->filter_rank_math_robots( array( 'index' => 'index' ) ) );
	}

	/**
	 * Off the lib page nothing changes.
	 */
	public function test_noop_off_lib_page(): void {
		$c = $this->on_lib_page();
		Functions\when( 'is_page' )->justReturn( false );

		$this->assertSame( 'Page title', $c->filter_title( 'Page title' ) );
		$this->assertSame( 'article', $c->filter_og_type( 'article' ) );
		$this->assertSame( array( 'og:title' => 'Page' ), $c->filter_aioseo_facebook_tags( array( 'og:title' => 'Page' ) ) );
	}

	/**
	 * The opt-out filter (no "other" SEO plugin) switches the feeding off.
	 */
	public function test_opt_out(): void {
		$c = $this->on_lib_page();
		Functions\when( 'apply_filters' )->justReturn( '' );

		$this->assertSame( 'Page title', $c->filter_title( 'Page title' ) );
	}
}
