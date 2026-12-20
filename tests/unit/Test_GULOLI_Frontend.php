<?php
/**
 * Unit tests for GULOLI_Frontend: template loading, title and SEO plugin filters.
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/class-guloli-settings.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-guloli-frontend.php';

/**
 * Test_GULOLI_Frontend class
 */
final class Test_GULOLI_Frontend extends TestCase {

	/**
	 * Sets up Brain\Monkey.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\stubs(
			array(
				'get_bloginfo' => '',
				'__'           => null,
			)
		);
		Functions\when( 'wp_parse_args' )->alias(
			static function ( $args, $defaults ) {
				return array_merge( $defaults, $args );
			}
		);
		Functions\when( 'wp_specialchars_decode' )->alias(
			static function ( $text ) {
				return htmlspecialchars_decode( (string) $text, ENT_QUOTES );
			}
		);
		Functions\when( 'get_post_meta' )->justReturn( '' );
		if ( ! defined( 'GULOLI_PLUGIN_DIR' ) ) {
			define( 'GULOLI_PLUGIN_DIR', '/plugin/' );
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
	 * Stubs the saved page ID and the current page check.
	 *
	 * @param int   $page_id  Designated page ID.
	 * @param bool  $is_page  Whether is_page() matches.
	 * @param array $settings Further saved settings.
	 */
	private function stub_page( int $page_id, bool $is_page, array $settings = array() ): void {
		Functions\when( 'get_option' )->justReturn( array( 'page_id' => $page_id ) + $settings );
		Functions\when( 'is_page' )->justReturn( $is_page );
	}

	/**
	 * Returns a fake Yoast Open Graph image container.
	 *
	 * @param bool $has_images Whether Yoast already found an image.
	 * @return object
	 */
	private function image_container( bool $has_images ) {
		return new class( $has_images ) {
			/**
			 * Added URLs.
			 *
			 * @var string[]
			 */
			public $added = array();

			/**
			 * Whether images exist.
			 *
			 * @var bool
			 */
			private $has;

			/**
			 * Constructor.
			 *
			 * @param bool $has Whether images exist.
			 */
			public function __construct( bool $has ) {
				$this->has = $has;
			}

			/**
			 * Whether images exist.
			 *
			 * @return bool
			 */
			public function has_images() {
				return $this->has || array() !== $this->added;
			}

			/**
			 * Adds an image.
			 *
			 * @param string $url Image URL.
			 */
			public function add_image_by_url( $url ) {
				$this->added[] = $url;
			}
		};
	}

	/**
	 * The core block-theme viewport tag is removed when our template is served.
	 */
	public function test_load_template_removes_block_viewport_tag(): void {
		$this->stub_page( 7, true );
		Actions\expectRemoved( 'wp_head' )->once()->with( '_block_template_viewport_meta_tag', 0 );

		$this->assertSame( '/plugin/templates/page-simple-bio-links.php', ( new GULOLI_Frontend() )->load_template( 'theme.php' ) );
	}

	/**
	 * Other pages keep their template and the core viewport tag.
	 */
	public function test_load_template_untouched_elsewhere(): void {
		$this->stub_page( 7, false );
		Actions\expectRemoved( 'wp_head' )->never();

		$this->assertSame( 'theme.php', ( new GULOLI_Frontend() )->load_template( 'theme.php' ) );
	}

	/**
	 * The document title drops the site name when it equals the profile name.
	 */
	public function test_document_title_without_duplicate_site_name(): void {
		$this->stub_page( 7, true, array( 'profile_name' => 'Lichtzeit' ) );
		$frontend = new GULOLI_Frontend();

		$this->assertSame(
			array( 'title' => 'Lichtzeit' ),
			$frontend->filter_document_title(
				array(
					'title' => 'Links',
					'site'  => ' lichtzeit ',
				)
			)
		);
		$this->assertSame(
			array(
				'title' => 'Lichtzeit',
				'site'  => 'Example Blog',
			),
			$frontend->filter_document_title(
				array(
					'title' => 'Links',
					'site'  => 'Example Blog',
				)
			)
		);
	}

	/**
	 * The Yoast title appends the site name only when it differs from the profile name.
	 */
	public function test_yoast_title_without_duplicate_site_name(): void {
		$this->stub_page( 7, true, array( 'profile_name' => 'Lichtzeit' ) );

		Functions\when( 'get_bloginfo' )->justReturn( 'LICHTZEIT' );
		$this->assertSame( 'Lichtzeit', ( new GULOLI_Frontend() )->filter_yoast_title( 'Links - Lichtzeit' ) );

		Functions\when( 'get_bloginfo' )->justReturn( 'Example Blog' );
		$this->assertSame( 'Lichtzeit - Example Blog', ( new GULOLI_Frontend() )->filter_yoast_title( 'Links - Example Blog' ) );
	}

	/**
	 * A custom Yoast SEO title on the page wins.
	 */
	public function test_yoast_custom_title_wins(): void {
		$this->stub_page( 7, true, array( 'profile_name' => 'Lichtzeit' ) );
		Functions\when( 'get_bloginfo' )->justReturn( 'Example Blog' );
		Functions\when( 'get_post_meta' )->alias(
			static function ( $id, $key ) {
				return 7 === $id && '_yoast_wpseo_title' === $key ? 'My custom title' : '';
			}
		);

		$frontend = new GULOLI_Frontend();
		$this->assertSame( 'My custom title', $frontend->filter_yoast_title( 'My custom title' ) );
		$this->assertSame( 'Lichtzeit', $frontend->filter_yoast_og_title( 'Links' ) );
	}

	/**
	 * Stubs Yoast post meta of the lib page (ID 7).
	 *
	 * @param array<string, string> $meta Meta key => value.
	 */
	private function stub_yoast_meta( array $meta ): void {
		Functions\when( 'get_post_meta' )->alias(
			static function ( $id, $key ) use ( $meta ) {
				return 7 === $id && isset( $meta[ $key ] ) ? $meta[ $key ] : '';
			}
		);
	}

	/**
	 * The bio replaces Yoast's generated descriptions, also non-empty ones
	 * (Yoast fills og:description from the page content).
	 */
	public function test_yoast_description_uses_bio_over_generated_text(): void {
		$this->stub_page( 7, true, array( 'profile_bio' => 'Light and time' ) );
		$frontend = new GULOLI_Frontend();

		$this->assertSame( 'Light and time', $frontend->filter_yoast_description( '' ) );
		$this->assertSame( 'Light and time', $frontend->filter_yoast_description( 'Page excerpt' ) );
		$this->assertSame( 'Light and time', $frontend->filter_yoast_og_description( 'This is a placeholder' ) );

		$this->stub_page( 7, true, array( 'profile_bio' => '  ' ) );
		$this->assertSame( 'Page excerpt', $frontend->filter_yoast_og_description( 'Page excerpt' ) );

		$this->stub_page( 7, false, array( 'profile_bio' => 'Light and time' ) );
		$this->assertSame( 'Other page', $frontend->filter_yoast_description( 'Other page' ) );
		$this->assertSame( 'Other page', $frontend->filter_yoast_og_description( 'Other page' ) );
	}

	/**
	 * Descriptions set for the page in Yoast win.
	 */
	public function test_yoast_description_set_in_yoast_wins(): void {
		$this->stub_page( 7, true, array( 'profile_bio' => 'Light and time' ) );
		$frontend = new GULOLI_Frontend();

		$this->stub_yoast_meta( array( '_yoast_wpseo_metadesc' => 'Meta in Yoast' ) );
		$this->assertSame( 'Meta in Yoast', $frontend->filter_yoast_description( 'Meta in Yoast' ) );
		// Yoast's og:description falls back to the meta description.
		$this->assertSame( 'Meta in Yoast', $frontend->filter_yoast_og_description( 'Meta in Yoast' ) );

		$this->stub_yoast_meta( array( '_yoast_wpseo_opengraph-description' => 'Social in Yoast' ) );
		$this->assertSame( 'Social in Yoast', $frontend->filter_yoast_og_description( 'Social in Yoast' ) );
		$this->assertSame( 'Light and time', $frontend->filter_yoast_description( 'Page excerpt' ) );
	}

	/**
	 * Reading-time labels are dropped and the last breadcrumb carries the profile name, on the lib page only.
	 */
	public function test_yoast_enhanced_data_and_breadcrumb(): void {
		$crumbs = array(
			array(
				'url'  => 'https://example.com',
				'text' => 'Home',
			),
			array(
				'url'  => 'https://example.com/hi/',
				'text' => 'Link-in-Bio Page',
				'id'   => 7,
			),
		);
		$data   = array( 'Est. reading time' => '1 minute' );

		$this->stub_page( 7, true, array( 'profile_name' => 'Lichtzeit' ) );
		$frontend = new GULOLI_Frontend();
		$this->assertSame( array(), $frontend->filter_yoast_enhanced_data( $data ) );
		$out = $frontend->filter_yoast_breadcrumb_links( $crumbs );
		$this->assertSame( 'Home', $out[0]['text'] );
		$this->assertSame( 'Lichtzeit', $out[1]['text'] );
		$this->assertSame( 7, $out[1]['id'] );
		$this->assertSame( array(), $frontend->filter_yoast_breadcrumb_links( array() ) );

		$this->stub_page( 7, false, array( 'profile_name' => 'Lichtzeit' ) );
		$this->assertSame( $data, $frontend->filter_yoast_enhanced_data( $data ) );
		$this->assertSame( $crumbs, $frontend->filter_yoast_breadcrumb_links( $crumbs ) );
	}

	/**
	 * The profile image is only added when Yoast has no image, and then gets the summary card.
	 */
	public function test_yoast_profile_image_is_fallback_and_uses_summary_card(): void {
		$this->stub_page( 7, true, array( 'profile_image' => 'https://example.com/me.jpg' ) );
		$frontend = new GULOLI_Frontend();

		$own = $this->image_container( true );
		$frontend->filter_yoast_og_images( $own );
		$this->assertSame( array(), $own->added );
		$this->assertSame( 'summary_large_image', $frontend->filter_yoast_twitter_card_type( 'summary_large_image' ) );

		$empty = $this->image_container( false );
		$this->assertSame( $empty, $frontend->filter_yoast_og_images( $empty ) );
		$this->assertSame( array( 'https://example.com/me.jpg' ), $empty->added );
		$this->assertSame( 'summary', $frontend->filter_yoast_twitter_card_type( 'summary_large_image' ) );
	}

	/**
	 * The card filter makes Yoast collect its images first, so the result does not depend on presenter order.
	 */
	public function test_yoast_card_type_triggers_image_collection(): void {
		$this->stub_page( 7, true, array( 'profile_image' => 'https://example.com/me.jpg' ) );
		$frontend     = new GULOLI_Frontend();
		$container    = $this->image_container( false );
		$presentation = new class( $frontend, $container ) {
			/**
			 * Frontend under test.
			 *
			 * @var GULOLI_Frontend
			 */
			private $frontend;

			/**
			 * Fake image container.
			 *
			 * @var object
			 */
			private $container;

			/**
			 * Constructor.
			 *
			 * @param GULOLI_Frontend $frontend  Frontend under test.
			 * @param object          $container Fake image container.
			 */
			public function __construct( GULOLI_Frontend $frontend, $container ) {
				$this->frontend  = $frontend;
				$this->container = $container;
			}

			/**
			 * Like Yoast: the property exists through a generator.
			 *
			 * @param string $name Property name.
			 * @return bool
			 */
			public function __isset( $name ) {
				return 'open_graph_images' === $name;
			}

			/**
			 * Like Yoast: generating the images runs the additional-images filter.
			 *
			 * @param string $name Property name.
			 * @return array
			 */
			public function __get( $name ) {
				$this->frontend->filter_yoast_og_images( $this->container );
				return array();
			}
		};

		$this->assertSame( 'summary', $frontend->filter_yoast_twitter_card_type( 'summary_large_image', $presentation ) );
	}

	/**
	 * A presentation that throws keeps Yoast's card type.
	 */
	public function test_yoast_card_type_survives_throwing_presentation(): void {
		$this->stub_page( 7, true, array( 'profile_image' => 'https://example.com/me.jpg' ) );
		$presentation = new class() {
			/**
			 * Property exists.
			 *
			 * @param string $name Property name.
			 * @return bool
			 */
			public function __isset( $name ) {
				return true;
			}

			/**
			 * Throws an Error, not an Exception.
			 *
			 * @param string $name Property name.
			 * @throws Error Always.
			 */
			public function __get( $name ) {
				throw new Error( 'broken' );
			}
		};

		$this->assertSame( 'summary_large_image', ( new GULOLI_Frontend() )->filter_yoast_twitter_card_type( 'summary_large_image', $presentation ) );
	}

	/**
	 * Without a profile image Yoast's images and card stay untouched.
	 */
	public function test_yoast_without_profile_image(): void {
		$this->stub_page( 7, true );
		$frontend = new GULOLI_Frontend();

		$empty = $this->image_container( false );
		$frontend->filter_yoast_og_images( $empty );
		$this->assertSame( array(), $empty->added );
		$this->assertSame( 'summary_large_image', $frontend->filter_yoast_twitter_card_type( 'summary_large_image' ) );
	}

	/**
	 * Yoast's og:type is "profile" for a person and "website" for an organization on the lib page only.
	 */
	public function test_yoast_og_type_follows_profile_type(): void {
		$this->stub_page( 7, true );
		$this->assertSame( 'profile', ( new GULOLI_Frontend() )->filter_yoast_og_type( 'article' ) );

		$this->stub_page( 7, true, array( 'profile_type' => 'organization' ) );
		$this->assertSame( 'website', ( new GULOLI_Frontend() )->filter_yoast_og_type( 'article' ) );

		$this->stub_page( 7, false, array( 'profile_type' => 'organization' ) );
		$this->assertSame( 'article', ( new GULOLI_Frontend() )->filter_yoast_og_type( 'article' ) );
	}

	/**
	 * Yoast filters are no-ops on other pages.
	 */
	public function test_yoast_filters_untouched_elsewhere(): void {
		$this->stub_page( 7, false, array( 'profile_image' => 'https://example.com/me.jpg' ) );
		$frontend = new GULOLI_Frontend();

		$empty = $this->image_container( false );
		$frontend->filter_yoast_og_images( $empty );
		$this->assertSame( array(), $empty->added );
		$this->assertSame( 'summary_large_image', $frontend->filter_yoast_twitter_card_type( 'summary_large_image' ) );
		$this->assertSame( 'Yoast', $frontend->filter_yoast_title( 'Yoast' ) );
	}

	/**
	 * Jetpack Open Graph output is switched off on the link-in-bio page.
	 */
	public function test_jetpack_open_graph_disabled_on_lib_page(): void {
		$this->stub_page( 7, true );

		$this->assertFalse( ( new GULOLI_Frontend() )->filter_jetpack_open_graph( true ) );
	}

	/**
	 * Other pages keep Jetpack's value untouched.
	 */
	public function test_jetpack_open_graph_untouched_elsewhere(): void {
		$this->stub_page( 7, false );

		$frontend = new GULOLI_Frontend();
		$this->assertTrue( $frontend->filter_jetpack_open_graph( true ) );
		$this->assertFalse( $frontend->filter_jetpack_open_graph( false ) );
	}

	/**
	 * Without a designated page nothing is touched.
	 */
	public function test_jetpack_open_graph_untouched_without_page(): void {
		$this->stub_page( 0, true );

		$this->assertTrue( ( new GULOLI_Frontend() )->filter_jetpack_open_graph( true ) );
	}

	/**
	 * Returns a fake WP_Dependencies that records dequeued handles.
	 *
	 * @param string[] $queue Queued handles.
	 * @return object
	 */
	private function make_assets( array $queue ) {
		return new class( $queue ) {
			/**
			 * Queue.
			 *
			 * @var string[]
			 */
			public $queue;

			/**
			 * Dequeued handles.
			 *
			 * @var string[]
			 */
			public $dequeued = array();

			/**
			 * Constructor.
			 *
			 * @param string[] $queue Queue.
			 */
			public function __construct( array $queue ) {
				$this->queue = $queue;
			}

			/**
			 * Records a dequeue.
			 *
			 * @param string $handle Handle.
			 */
			public function dequeue( $handle ) {
				$this->dequeued[] = $handle;
			}
		};
	}

	/**
	 * Tests that clean mode removes foreign handles and keeps own, allowlisted and non-string ones.
	 */
	public function test_get_handles_to_remove_keeps_own_and_allowlisted(): void {
		$queue = array( 'theme-style', 'guloli-frontend', 'guloli-extra', 'admin-bar', 'yoast-css', 42 );

		$this->assertSame(
			array( 'theme-style', 'yoast-css' ),
			GULOLI_Frontend::get_handles_to_remove( $queue, array( 'admin-bar' ) )
		);
	}

	/**
	 * Tests that the keep list is filterable and falls back on an invalid filter result.
	 */
	public function test_get_kept_handles_is_filterable(): void {
		Functions\when( 'apply_filters' )->alias(
			static function ( $tag, $value ) {
				return array_merge( $value, array( 'analytics', 7 ) );
			}
		);
		$kept = GULOLI_Frontend::get_kept_handles();
		$this->assertContains( 'guloli-frontend', $kept );
		$this->assertContains( 'analytics', $kept );
		$this->assertNotContains( 7, $kept );

		Functions\when( 'apply_filters' )->justReturn( 'nope' );
		$this->assertContains( 'admin-bar', GULOLI_Frontend::get_kept_handles() );
	}

	/**
	 * Tests that clean mode does nothing when the setting is off, even on the lib page.
	 */
	public function test_maybe_clean_assets_noop_when_setting_off(): void {
		$this->stub_page( 5, true, array( 'clean_mode' => false ) );
		Functions\expect( 'wp_styles' )->never();
		Functions\expect( 'wp_scripts' )->never();

		( new GULOLI_Frontend() )->maybe_clean_assets();
		$this->addToAssertionCount( 1 );
	}

	/**
	 * Tests that clean mode does nothing on other pages.
	 */
	public function test_maybe_clean_assets_noop_on_other_pages(): void {
		$this->stub_page( 5, false, array( 'clean_mode' => true ) );
		Functions\expect( 'wp_styles' )->never();

		( new GULOLI_Frontend() )->maybe_clean_assets();
		$this->addToAssertionCount( 1 );
	}

	/**
	 * Tests that clean mode dequeues foreign styles and scripts on the lib page.
	 */
	public function test_maybe_clean_assets_dequeues_foreign_handles(): void {
		$this->stub_page( 5, true, array( 'clean_mode' => true ) );
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$styles  = $this->make_assets( array( 'guloli-frontend', 'theme', 'admin-bar' ) );
		$scripts = $this->make_assets( array( 'jquery', 'admin-bar' ) );
		Functions\when( 'wp_styles' )->justReturn( $styles );
		Functions\when( 'wp_scripts' )->justReturn( $scripts );

		( new GULOLI_Frontend() )->maybe_clean_assets();

		$this->assertSame( array( 'theme' ), $styles->dequeued );
		$this->assertSame( array( 'jquery' ), $scripts->dequeued );
	}

	/**
	 * Builds the custom CSS through the private method.
	 *
	 * @param array<string, mixed> $settings Settings overrides.
	 * @return string
	 */
	private function custom_css( array $settings ): string {
		Functions\when( 'esc_attr' )->returnArg();
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'apply_filters' )->returnArg( 2 );
		$method = new ReflectionMethod( GULOLI_Frontend::class, 'build_custom_css' );
		$method->setAccessible( true );
		return $method->invoke( new GULOLI_Frontend(), $settings + GULOLI_Settings::get_defaults() );
	}

	/**
	 * Existing gradient settings produce the same CSS as before.
	 */
	public function test_custom_css_gradient_unchanged(): void {
		$css = $this->custom_css(
			array(
				'gradient_start' => '#111111',
				'gradient_end'   => '#222222',
			)
		);
		$this->assertStringContainsString( '--lib-bg:linear-gradient(160deg, #111111 0%, #222222 100%);', $css );
	}

	/**
	 * An image background gets a dark overlay for light text.
	 */
	public function test_custom_css_image_dark_overlay_for_light_text(): void {
		Functions\when( 'wp_get_attachment_image_url' )->justReturn( 'https://example.com/a.jpg' );
		$css = $this->custom_css(
			array(
				'background_type'    => 'image',
				'background_image'   => 5,
				'profile_text_color' => '#ffffff',
			)
		);
		$this->assertStringContainsString( 'linear-gradient(rgb(0 0 0 / 0.54),rgb(0 0 0 / 0.54)),url("https://example.com/a.jpg") center / cover no-repeat', $css );
	}

	/**
	 * Dark text gets a light overlay.
	 */
	public function test_custom_css_image_light_overlay_for_dark_text(): void {
		Functions\when( 'wp_get_attachment_image_url' )->justReturn( 'https://example.com/a.jpg' );
		$css = $this->custom_css(
			array(
				'background_type'    => 'image',
				'background_image'   => 5,
				'profile_text_color' => '#111',
			)
		);
		$this->assertStringContainsString( 'rgb(255 255 255 / 0.4', $css );
	}

	/**
	 * A missing attachment falls back to the solid background colour.
	 */
	public function test_custom_css_image_falls_back_to_color(): void {
		Functions\when( 'wp_get_attachment_image_url' )->justReturn( false );
		$css = $this->custom_css(
			array(
				'background_type'  => 'image',
				'background_image' => 5,
				'background_color' => '#abcdef',
			)
		);
		$this->assertStringContainsString( '--lib-bg:#abcdef;', $css );
		$this->assertStringNotContainsString( 'url(', $css );
	}

	/**
	 * An ampersand in the URL stays a plain ampersand (no HTML entity in CSS).
	 */
	public function test_custom_css_image_url_keeps_ampersand(): void {
		Functions\when( 'wp_get_attachment_image_url' )->justReturn( 'https://cdn.example.com/a.jpg?w=1&h=2' );
		$css = $this->custom_css(
			array(
				'background_type'  => 'image',
				'background_image' => 5,
			)
		);
		$this->assertStringContainsString( 'a.jpg?w=1&h=2', $css );
		$this->assertStringNotContainsString( '&amp;', $css );
	}

	/**
	 * Quotes and backslashes cannot break out of the url() value.
	 */
	public function test_custom_css_image_url_is_neutralised(): void {
		Functions\when( 'wp_get_attachment_image_url' )->justReturn( 'https://example.com/a"); } body{x:y}\\.jpg' );
		$css = $this->custom_css(
			array(
				'background_type'  => 'image',
				'background_image' => 5,
			)
		);
		$this->assertStringNotContainsString( '"); }', $css );
		$this->assertStringNotContainsString( '\\', $css );
	}

	/**
	 * Small screens get the large size, wide screens the full size.
	 */
	public function test_custom_css_image_uses_two_sizes(): void {
		Functions\when( 'wp_get_attachment_image_url' )->alias(
			static function ( $id, $size ) {
				return 'https://example.com/' . $size . '.jpg';
			}
		);
		$css = $this->custom_css(
			array(
				'background_type'  => 'image',
				'background_image' => 5,
			)
		);
		$this->assertStringContainsString( 'url("https://example.com/large.jpg")', $css );
		$this->assertStringContainsString( '@media (min-width:1025px){.lib-container{--lib-bg:linear-gradient(', $css );
		$this->assertStringContainsString( 'url("https://example.com/full.jpg")', $css );
	}

	/**
	 * When both sizes resolve to the same file, no media query is emitted.
	 */
	public function test_custom_css_image_same_url_has_no_media_query(): void {
		Functions\when( 'wp_get_attachment_image_url' )->justReturn( 'https://example.com/a.jpg' );
		$css = $this->custom_css(
			array(
				'background_type'  => 'image',
				'background_image' => 5,
			)
		);
		$this->assertStringNotContainsString( '@media', $css );
	}

	/**
	 * Computes the WCAG contrast between a text colour and a background, both as hex.
	 *
	 * @param string $fg Foreground hex.
	 * @param string $bg Background hex.
	 * @return float
	 */
	private function wcag( string $fg, string $bg ): float {
		$lum = static function ( string $hex ): float {
			$hex = ltrim( $hex, '#' );
			$out = 0.0;
			foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
				$c    = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
				$out += $w * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
			}
			return $out;
		};
		$a   = $lum( $fg );
		$b   = $lum( $bg );
		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}

	/**
	 * For every text colour the overlay reports as reliable, the real contrast on the
	 * worst-case photo (white under a black overlay, black under a white one) is at least 4.5:1.
	 */
	public function test_overlay_reaches_aa_on_worst_case_photo(): void {
		$colors = array( '#ffffff', '#f0f0f0', '#dddddd', '#cccccc', '#bbbbbb', '#000000', '#111111', '#222222', '#333333', '#444444', '#ffe066', '#1a1a2e' );
		foreach ( $colors as $color ) {
			$o = GULOLI_Frontend::overlay_for( $color );
			$this->assertTrue( $o['reliable'], $color );
			$v  = (int) round( ( $o['dark'] ? ( 1 - $o['alpha'] ) : $o['alpha'] ) * 255 );
			$bg = sprintf( '#%02x%02x%02x', $v, $v, $v );
			// Rounding the grey to 8 bit can cost a hair of contrast; allow 0.05.
			$this->assertGreaterThanOrEqual( 4.45, $this->wcag( $color, $bg ), $color );
		}
	}

	/**
	 * Mid-tone text colours cannot be made readable on every photo: flagged unreliable.
	 */
	public function test_overlay_flags_mid_tone_text_as_unreliable(): void {
		$this->assertFalse( GULOLI_Frontend::overlay_for( '#808080' )['reliable'] );
		$this->assertFalse( GULOLI_Frontend::overlay_for( '#777777' )['reliable'] );
	}

	/**
	 * Light text gets a dark overlay, dark text a light one; opacity stays within bounds.
	 */
	public function test_overlay_side_and_bounds(): void {
		$light = GULOLI_Frontend::overlay_for( '#ffffff' );
		$dark  = GULOLI_Frontend::overlay_for( '#000000' );
		$this->assertTrue( $light['dark'] );
		$this->assertFalse( $dark['dark'] );
		foreach ( array( $light, $dark ) as $o ) {
			$this->assertGreaterThanOrEqual( 0.4, $o['alpha'] );
			$this->assertLessThanOrEqual( 0.85, $o['alpha'] );
		}
	}

	/**
	 * An invalid colour is treated like the default white text.
	 */
	public function test_overlay_invalid_color_defaults_to_light_text(): void {
		$this->assertTrue( GULOLI_Frontend::overlay_for( 'nonsense' )['dark'] );
	}
}
