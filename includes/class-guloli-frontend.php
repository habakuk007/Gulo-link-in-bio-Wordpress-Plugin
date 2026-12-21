<?php
/**
 * Frontend — page template serving, asset enqueueing, and SEO meta output.
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

/**
 * GULOLI_Frontend class
 *
 * Serves the Gulo Link-in-Bio full-page template for whichever WordPress Page
 * the admin has designated in Settings → Gulo Link-in-Bio, loads frontend
 * assets, and injects SEO / Open Graph meta tags via wp_head.
 */
class GULOLI_Frontend {

	/** Minimum text contrast (WCAG AA, normal text) the background overlay aims for. */
	private const TARGET_CONTRAST = 4.5;

	/** Lowest and highest overlay opacity used on a background image. */
	private const OVERLAY_MIN = 0.4;
	private const OVERLAY_MAX = 0.85;

	/** Viewport width (px) from which the larger image size is used. */
	private const WIDE_BREAKPOINT = 1025;
	/**
	 * Whether the profile image was handed to Yoast SEO as the og:image of the lib page.
	 *
	 * @var bool
	 */
	private $yoast_uses_profile_image = false;

	/** Constructor — registers hooks. */
	public function __construct() {
		add_filter( 'template_include', array( $this, 'load_template' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );

		// Clean mode: run after everything else had its chance to enqueue.
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_clean_assets' ), PHP_INT_MAX );
		add_action( 'wp_print_styles', array( $this, 'maybe_clean_assets' ), PHP_INT_MAX );
		add_action( 'wp_print_scripts', array( $this, 'maybe_clean_assets' ), PHP_INT_MAX );
		add_action( 'wp_print_footer_scripts', array( $this, 'maybe_clean_assets' ), 0 );
		add_action( 'wp_head', array( $this, 'output_seo_meta' ), 5 );
		add_action( 'wp_footer', array( $this, 'output_social_sprite' ) );
		add_filter( 'document_title_parts', array( $this, 'filter_document_title' ) );

		// Jetpack / Jetpack Social print their own og:* and twitter:* tags (page title,
		// excerpt, featured image) on every singular page. Switch that off on the lib page.
		add_filter( 'jetpack_enable_open_graph', array( $this, 'filter_jetpack_open_graph' ) );

		// Admin bar shortcut to settings — shown to admins and editors on the lib page.
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_node' ), 100 );

		// Yoast SEO — feed the profile values into its output on the lib page
		// instead of emitting duplicate tags. Values the user set for the page
		// in Yoast win. Each callback is a no-op when not on the lib page.
		if ( defined( 'WPSEO_VERSION' ) ) {
			add_filter( 'wpseo_title', array( $this, 'filter_yoast_title' ) );
			add_filter( 'wpseo_opengraph_type', array( $this, 'filter_yoast_og_type' ) );
			add_filter( 'wpseo_opengraph_title', array( $this, 'filter_yoast_og_title' ) );
			add_filter( 'wpseo_robots', array( $this, 'filter_yoast_robots' ) );
			add_filter( 'wpseo_metadesc', array( $this, 'filter_yoast_description' ) );
			add_filter( 'wpseo_opengraph_desc', array( $this, 'filter_yoast_og_description' ) );
			add_filter( 'wpseo_enhanced_slack_data', array( $this, 'filter_yoast_enhanced_data' ) );
			add_filter( 'wpseo_breadcrumb_links', array( $this, 'filter_yoast_breadcrumb_links' ) );
			add_filter( 'wpseo_add_opengraph_additional_images', array( $this, 'filter_yoast_og_images' ) );
			add_filter( 'wpseo_twitter_card_type', array( $this, 'filter_yoast_twitter_card_type' ), 10, 2 );
		}
	}

	/**
	 * Serves the plugin template file when the designated page is viewed.
	 *
	 * With a block theme, core's locate_block_template() has already hooked
	 * _block_template_viewport_meta_tag() into wp_head; our template prints its
	 * own viewport tag, so the core one is removed to avoid a duplicate.
	 *
	 * @param string $template Resolved template path.
	 * @return string
	 */
	public function load_template( string $template ): string {
		if ( $this->is_lib_page() ) {
			remove_action( 'wp_head', '_block_template_viewport_meta_tag', 0 );
			return GULOLI_PLUGIN_DIR . 'templates/page-simple-bio-links.php';
		}
		return $template;
	}

	/**
	 * Registers and enqueues frontend assets (stylesheet + inline CSS custom
	 * properties) only on the designated Gulo Link-in-Bio page.
	 *
	 * @return void
	 */
	public function maybe_enqueue_assets(): void {
		if ( ! $this->is_lib_page() ) {
			return;
		}

		wp_enqueue_style(
			'guloli-frontend',
			GULOLI_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			GULOLI_VERSION
		);

		$settings = GULOLI_Settings::get();

		wp_add_inline_style(
			'guloli-frontend',
			wp_strip_all_tags(
				$this->build_custom_css( $settings )
				. GULOLI_Social::build_css( $settings, GULOLI_Social::get_visible_links( $settings ) )
			)
		);
	}

	/**
	 * Clean mode: removes every other style and script from the queue on the lib page.
	 *
	 * Runs late on wp_enqueue_scripts, wp_print_styles, wp_print_scripts and
	 * wp_print_footer_scripts so that assets enqueued after the first pass are
	 * caught as well. Does nothing unless the "clean_mode" setting is on and the
	 * designated page is viewed.
	 *
	 * @return void
	 */
	public function maybe_clean_assets(): void {
		if ( ! $this->is_lib_page() || empty( GULOLI_Settings::get( 'clean_mode' ) ) ) {
			return;
		}

		$keep = self::get_kept_handles();

		foreach ( array( wp_styles(), wp_scripts() ) as $assets ) {
			foreach ( self::get_handles_to_remove( (array) $assets->queue, $keep ) as $handle ) {
				$assets->dequeue( $handle );
			}
		}
	}

	/**
	 * Returns the handles clean mode keeps: this plugin's own, the admin bar's and the filtered additions.
	 *
	 * @return string[]
	 */
	public static function get_kept_handles(): array {
		$keep = array(
			'guloli-frontend',
			'admin-bar',
			'hoverintent-js',
			'dashicons',
		);

		/**
		 * Filters the style and script handles that stay loaded in clean mode.
		 *
		 * Handles starting with "guloli-" are always kept. Add the handles of an
		 * analytics or consent script that has to run on the link-in-bio page.
		 * Dependencies of a kept handle (for example jQuery) still load, because
		 * clean mode only dequeues handles and does not touch the dependency lists.
		 *
		 * @param string[] $keep Handles to keep.
		 */
		$filtered = apply_filters( 'guloli_clean_mode_keep_handles', $keep );

		return is_array( $filtered ) ? array_values( array_filter( $filtered, 'is_string' ) ) : $keep;
	}

	/**
	 * Picks the queued handles clean mode removes.
	 *
	 * @param array<int|string, mixed> $queue Queued handles of a WP_Dependencies instance.
	 * @param string[]                 $keep  Handles to keep.
	 * @return string[]
	 */
	public static function get_handles_to_remove( array $queue, array $keep ): array {
		$remove = array();
		foreach ( $queue as $handle ) {
			if ( ! is_string( $handle ) || 0 === strpos( $handle, 'guloli-' ) || in_array( $handle, $keep, true ) ) {
				continue;
			}
			$remove[] = $handle;
		}
		return $remove;
	}

	/**
	 * Prints the inline SVG sprite for the social icons in the footer.
	 *
	 * Only icons of enabled platforms are included; nothing is loaded from an
	 * external host. The markup is assembled from escaped path data.
	 *
	 * @return void
	 */
	public function output_social_sprite(): void {
		if ( ! $this->is_lib_page() ) {
			return;
		}

		$sprite = GULOLI_Social::build_sprite( GULOLI_Social::get_visible_links( GULOLI_Settings::get() ) );
		if ( '' !== $sprite ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by GULOLI_Social::build_sprite() from escaped path data.
			echo $sprite;
		}
	}

	/**
	 * Outputs SEO and Open Graph meta tags in wp_head, only on the Gulo Link-in-Bio page.
	 *
	 * When Yoast SEO is active it emits the description, canonical and all
	 * Open Graph and Twitter tags; the profile values reach it through the
	 * wpseo_* filters above (description and image only as a fallback). We add
	 * only what Yoast omits: og:image:alt when its og:image is the profile image,
	 * and the JSON-LD Person or Organization schema. With other SEO plugins (Rank Math, AIOSEO,
	 * SEOPress, TSF) no social tags, robots, description or JSON-LD are added.
	 *
	 * @return void
	 */
	public function output_seo_meta(): void {
		if ( ! $this->is_lib_page() ) {
			return;
		}

		$s        = GULOLI_Settings::get();
		$page_url = get_permalink( (int) $s['page_id'] );
		$seo      = GULOLI_Social_Meta::detect_seo_plugin();

		// Robots (noindex) and description. Yoast handles robots via filter_yoast_robots();
		// other SEO plugins print their own robots and description.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in GULOLI_Social_Meta::render_basic_meta().
		echo GULOLI_Social_Meta::render_basic_meta( $s, $seo );

		// Open Graph + Twitter Card tags. Yoast and other SEO plugins print them
		// themselves; the builder returns only what is still missing. With Yoast
		// the alt text is only wanted when its og:image is the profile image.
		$wants_alt = GULOLI_Social_Meta::SEO_NONE === $seo
			|| ( GULOLI_Social_Meta::SEO_YOAST === $seo && $this->yoast_uses_profile_image );
		$image_alt = $wants_alt && ! empty( $s['profile_image'] )
			? GULOLI_Social_Meta::get_image_alt( (string) $s['profile_image'] )
			: '';
		$tags      = GULOLI_Social_Meta::build_tags( $s, $page_url ? $page_url : '', $seo, $image_alt );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in GULOLI_Social_Meta::render().
		echo GULOLI_Social_Meta::render( $tags );

		// canonical — only when no SEO plugin manages it.
		if ( GULOLI_Social_Meta::SEO_NONE === $seo && $page_url ) {
			echo '<link rel="canonical" href="' . esc_url( $page_url ) . '">' . "\n";
		}

		// JSON-LD Person / Organization schema — skipped when another SEO plugin manages the schema.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped/encoded in GULOLI_Social_Meta::render_json_ld().
		echo GULOLI_Social_Meta::render_json_ld( $s, $page_url ? $page_url : '', $seo );
	}

	/**
	 * Disables Jetpack's (and Jetpack Social's) Open Graph output on the lib page.
	 *
	 * Both would print duplicate, conflicting tags describing the WordPress page
	 * instead of the profile; Jetpack Social does not skip for Yoast SEO.
	 *
	 * @param bool|mixed $enabled Whether Jetpack should print its Open Graph tags (third-party filter value).
	 * @return bool
	 */
	public function filter_jetpack_open_graph( $enabled ): bool {
		return $this->is_lib_page() ? false : (bool) $enabled;
	}

	/**
	 * Overrides the Yoast SEO <title> with the profile name on the lib page.
	 *
	 * An SEO title set for the page in Yoast wins. The site name is not
	 * appended when it equals the profile name.
	 *
	 * @param string $title Yoast-formatted title string.
	 * @return string
	 */
	public function filter_yoast_title( string $title ): string {
		if ( ! $this->is_lib_page() || $this->has_yoast_meta( '_yoast_wpseo_title' ) ) {
			return $title;
		}

		$name = trim( (string) GULOLI_Settings::get( 'profile_name' ) );

		if ( '' === $name ) {
			return $title;
		}

		$site = trim( (string) get_bloginfo( 'name' ) );

		return '' === $site || self::is_same_name( $name, $site ) ? $name : $name . ' - ' . $site;
	}

	/**
	 * Overrides Yoast's og:type on the lib page: "profile" for a person,
	 * "website" for an organization.
	 *
	 * @param string $type Open Graph type value.
	 * @return string
	 */
	public function filter_yoast_og_type( string $type ): string {
		return $this->is_lib_page() ? GULOLI_Social_Meta::og_type( GULOLI_Settings::get() ) : $type;
	}

	/**
	 * Overrides Yoast's og:title with the profile name on the lib page,
	 * unless a social title is set for the page in Yoast.
	 *
	 * @param string $title Open Graph title value.
	 * @return string
	 */
	public function filter_yoast_og_title( string $title ): string {
		if ( ! $this->is_lib_page() || $this->has_yoast_meta( '_yoast_wpseo_opengraph-title' ) ) {
			return $title;
		}

		$name = trim( (string) GULOLI_Settings::get( 'profile_name' ) );

		return '' !== $name ? $name : $title;
	}

	/**
	 * Uses the profile bio as Yoast's meta description on the lib page, unless
	 * a meta description is set for the page in Yoast.
	 *
	 * The incoming value is not a reliable sign of a user-set description:
	 * Yoast may fill it from a title/description template.
	 *
	 * @param string|mixed $description Yoast's description (third-party filter value).
	 * @return string|mixed
	 */
	public function filter_yoast_description( $description ) {
		if ( ! $this->is_lib_page() || $this->has_yoast_meta( '_yoast_wpseo_metadesc' ) ) {
			return $description;
		}

		return $this->bio_or( $description );
	}

	/**
	 * Uses the profile bio as Yoast's og:description on the lib page, unless a
	 * social description or a meta description is set for the page in Yoast.
	 *
	 * Yoast fills og:description from the page content when nothing is set, so
	 * the incoming value is never empty and cannot tell the two cases apart.
	 * Without this the page placeholder text would be shared as the description.
	 *
	 * @param string|mixed $description Yoast's Open Graph description (third-party filter value).
	 * @return string|mixed
	 */
	public function filter_yoast_og_description( $description ) {
		if ( ! $this->is_lib_page()
			|| $this->has_yoast_meta( '_yoast_wpseo_opengraph-description' )
			|| $this->has_yoast_meta( '_yoast_wpseo_metadesc' ) ) {
			return $description;
		}

		return $this->bio_or( $description );
	}

	/**
	 * Removes Yoast's "Written by" / "Est. reading time" labels (Slack and
	 * Twitter/X data) on the lib page; they do not describe a link page.
	 *
	 * @param array|mixed $data Label => value pairs (third-party filter value).
	 * @return array|mixed
	 */
	public function filter_yoast_enhanced_data( $data ) {
		return $this->is_lib_page() ? array() : $data;
	}

	/**
	 * Names the last Yoast breadcrumb (the lib page itself, also used in the
	 * BreadcrumbList schema) after the profile instead of the page title.
	 *
	 * @param array|mixed $crumbs Yoast breadcrumbs (third-party filter value).
	 * @return array|mixed
	 */
	public function filter_yoast_breadcrumb_links( $crumbs ) {
		if ( ! $this->is_lib_page() || ! is_array( $crumbs ) || array() === $crumbs ) {
			return $crumbs;
		}

		$name = trim( (string) GULOLI_Settings::get( 'profile_name' ) );
		$last = array_key_last( $crumbs );
		if ( '' !== $name && is_array( $crumbs[ $last ] ) ) {
			$crumbs[ $last ]['text'] = $name;
		}

		return $crumbs;
	}

	/**
	 * Returns the trimmed profile bio, or the given value when the bio is empty.
	 *
	 * @param mixed $fallback Value to keep without a bio.
	 * @return string|mixed
	 */
	private function bio_or( $fallback ) {
		$bio = trim( (string) GULOLI_Settings::get( 'profile_bio' ) );

		return '' !== $bio ? $bio : $fallback;
	}

	/**
	 * Adds the profile image as Yoast's og:image on the lib page when Yoast
	 * found no image for the page (no social image, featured image or content image).
	 *
	 * Hooked to wpseo_add_opengraph_additional_images, which runs after Yoast
	 * collected the page's own images and before its site-wide default image.
	 *
	 * @param object|mixed $image_container Yoast\WP\SEO\Values\Open_Graph\Images instance.
	 * @return object|mixed
	 */
	public function filter_yoast_og_images( $image_container ) {
		if ( ! $this->is_lib_page()
			|| ! is_object( $image_container )
			|| ! method_exists( $image_container, 'has_images' )
			|| ! method_exists( $image_container, 'add_image_by_url' ) ) {
			return $image_container;
		}

		$this->yoast_uses_profile_image = false;
		if ( $image_container->has_images() ) {
			return $image_container;
		}

		$url = GULOLI_Social_Meta::profile_image_url( GULOLI_Settings::get() );
		if ( '' !== $url ) {
			$image_container->add_image_by_url( $url );
			$this->yoast_uses_profile_image = true;
		}

		return $image_container;
	}

	/**
	 * Switches Yoast's Twitter card to "summary" on the lib page when the
	 * shared image is the square profile image (the large card would crop it).
	 *
	 * Yoast's presentation builds its Open Graph images lazily on first read of
	 * the open_graph_images property and keeps the result. Reading it here makes
	 * Yoast run filter_yoast_og_images() now, so the result does not depend on
	 * the order of Yoast's presenters.
	 *
	 * @param string|mixed $type         Twitter card type (third-party filter value).
	 * @param object|null  $presentation Yoast indexable presentation.
	 * @return string|mixed
	 */
	public function filter_yoast_twitter_card_type( $type, $presentation = null ) {
		if ( ! $this->is_lib_page() ) {
			return $type;
		}

		// Force Yoast to collect its images first (see the method description).
		if ( is_object( $presentation ) && isset( $presentation->open_graph_images ) ) {
			try {
				$presentation->open_graph_images;
			} catch ( Throwable $e ) {
				return $type;
			}
		}

		return $this->yoast_uses_profile_image ? 'summary' : $type;
	}

	/**
	 * Enforces noindex on the lib page when the admin has opted in via settings.
	 *
	 * @param string $robots Yoast robots directive string (e.g. "index, follow, …").
	 * @return string
	 */
	public function filter_yoast_robots( string $robots ): string {
		if ( ! $this->is_lib_page() || empty( GULOLI_Settings::get( 'seo_noindex' ) ) ) {
			return $robots;
		}

		// Replace "index" with "noindex" only when not already noindex.
		if ( false === strpos( $robots, 'noindex' ) ) {
			$robots = str_replace( 'index', 'noindex', $robots );
		}

		return $robots;
	}

	/**
	 * Sets the browser <title> to the profile name on the Gulo Link-in-Bio page.
	 *
	 * The site name is dropped when it equals the profile name.
	 *
	 * @param array<string, string> $parts Title parts.
	 * @return array<string, string>
	 */
	public function filter_document_title( array $parts ): array {
		if ( ! $this->is_lib_page() ) {
			return $parts;
		}

		$name = trim( (string) GULOLI_Settings::get( 'profile_name' ) );
		if ( '' !== $name ) {
			$parts['title'] = $name;

			if ( isset( $parts['site'] ) && self::is_same_name( $name, (string) $parts['site'] ) ) {
				unset( $parts['site'] );
			}
		}

		return $parts;
	}

	/**
	 * Adds an "Edit Gulo Link-in-Bio" shortcut to the WordPress admin bar.
	 *
	 * Only shown when viewing the Gulo Link-in-Bio page and the current user has the
	 * guloli_manage_settings capability (administrators and editors).
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @return void
	 */
	public function add_admin_bar_node( WP_Admin_Bar $wp_admin_bar ): void {
		if ( ! $this->is_lib_page() || ! current_user_can( 'guloli_manage_settings' ) ) {
			return;
		}

		$wp_admin_bar->add_node(
			array(
				'id'    => 'lib-settings',
				'title' => __( 'Edit Gulo Link-in-Bio', 'gulo-link-in-bio' ),
				'href'  => admin_url( 'admin.php?page=gulo-link-in-bio' ),
			)
		);
	}

	/**
	 * Checks whether the current request is for the designated Gulo Link-in-Bio page.
	 *
	 * @return bool
	 */
	private function is_lib_page(): bool {
		$page_id = (int) GULOLI_Settings::get( 'page_id' );
		return $page_id > 0 && is_page( $page_id );
	}

	/**
	 * Checks whether the lib page has a non-empty Yoast SEO post meta value.
	 *
	 * @param string $key Yoast post meta key, e.g. _yoast_wpseo_title.
	 * @return bool
	 */
	private function has_yoast_meta( string $key ): bool {
		return '' !== trim( (string) get_post_meta( (int) GULOLI_Settings::get( 'page_id' ), $key, true ) );
	}

	/**
	 * Compares two names case-insensitively, ignoring surrounding whitespace.
	 *
	 * @param string $a First name.
	 * @param string $b Second name.
	 * @return bool
	 */
	private static function is_same_name( string $a, string $b ): bool {
		$a = trim( wp_specialchars_decode( $a, ENT_QUOTES ) );
		$b = trim( wp_specialchars_decode( $b, ENT_QUOTES ) );

		if ( function_exists( 'mb_strtolower' ) ) {
			return mb_strtolower( $a, 'UTF-8' ) === mb_strtolower( $b, 'UTF-8' );
		}

		return 0 === strcasecmp( $a, $b );
	}

	/**
	 * Returns a CSS-safe URL of the background image attachment in the given size, or '' when it is missing.
	 *
	 * @param int    $attachment_id Attachment ID from the settings.
	 * @param string $size          Registered image size name.
	 * @return string
	 */
	private function background_image_url( int $attachment_id, string $size ): string {
		if ( $attachment_id <= 0 ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $attachment_id, $size );
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}
		// esc_url_raw(), not esc_url(): the value is CSS, so "&" must stay "&" (esc_url makes it "&#038;").
		// The URL ends up inside url("..."): drop quotes, backslashes and whitespace.
		return str_replace( array( '"', "'", '\\', ' ', "\r", "\n" ), '', esc_url_raw( $url ) );
	}

	/**
	 * WCAG relative luminance (0 to 1) of a #rgb / #rrggbb colour, or null when it is not a valid hex colour.
	 *
	 * @param string $hex Hex colour.
	 * @return float|null
	 */
	private static function relative_luminance( string $hex ): ?float {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return null;
		}
		$channels = array();
		foreach ( array( 0, 2, 4 ) as $pos ) {
			$c          = hexdec( substr( $hex, $pos, 2 ) ) / 255;
			$channels[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}

	/**
	 * WCAG contrast ratio between two relative luminances.
	 *
	 * @param float $a First luminance.
	 * @param float $b Second luminance.
	 * @return float
	 */
	private static function contrast_ratio( float $a, float $b ): float {
		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}

	/**
	 * Contrast of text over the worst-case photo under a black or white overlay.
	 *
	 * A photo is unknown, so assume the worst: pure white under a black overlay (the
	 * overlay darkens it least) and pure black under a white overlay. The overlay is
	 * composited in sRGB space, like the browser does.
	 *
	 * @param float $text_lum Relative luminance of the text colour.
	 * @param bool  $dark     True for a black overlay, false for a white one.
	 * @param float $alpha    Overlay opacity.
	 * @return float
	 */
	private static function worst_case_contrast( float $text_lum, bool $dark, float $alpha ): float {
		$v = $dark ? ( 1 - $alpha ) : $alpha;
		$c = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		return self::contrast_ratio( $text_lum, $c );
	}

	/**
	 * Chooses the background-image overlay for a text colour.
	 *
	 * Picks the overlay side (black or white) that can reach the better contrast, then the
	 * lowest opacity (OVERLAY_MIN to OVERLAY_MAX) that gives WCAG AA (4.5:1) for the text on
	 * the worst-case photo. `reliable` is false when no overlay reaches 4.5:1, which happens
	 * for mid-tone text colours; the opacity is then the maximum.
	 *
	 * @param string $text_color Profile text colour (hex).
	 * @return array{dark: bool, alpha: float, contrast: float, reliable: bool}
	 */
	public static function overlay_for( string $text_color ): array {
		$lum = self::relative_luminance( $text_color );
		if ( null === $lum ) {
			$lum = 1.0; // Invalid value: treat like the default white text.
		}

		$dark = self::worst_case_contrast( $lum, true, self::OVERLAY_MAX ) >= self::worst_case_contrast( $lum, false, self::OVERLAY_MAX );

		$alpha    = self::OVERLAY_MAX;
		$contrast = self::worst_case_contrast( $lum, $dark, $alpha );
		$last     = (int) round( self::OVERLAY_MAX * 100 );
		for ( $step = (int) round( self::OVERLAY_MIN * 100 ); $step <= $last; $step++ ) {
			$candidate = self::worst_case_contrast( $lum, $dark, $step / 100 );
			if ( $candidate >= self::TARGET_CONTRAST ) {
				$alpha    = $step / 100;
				$contrast = $candidate;
				break;
			}
		}

		return array(
			'dark'     => $dark,
			'alpha'    => $alpha,
			'contrast' => $contrast,
			'reliable' => $contrast >= self::TARGET_CONTRAST,
		);
	}

	/**
	 * Builds the CSS background value for an image with the readability overlay.
	 *
	 * @param string $url     CSS-safe image URL.
	 * @param string $overlay CSS colour of the overlay.
	 * @param string $color   Fallback colour shown while the image loads.
	 * @return string
	 */
	private static function image_background( string $url, string $overlay, string $color ): string {
		return sprintf(
			'linear-gradient(%1$s,%1$s),url("%2$s") center / cover no-repeat %3$s',
			$overlay,
			$url,
			$color
		);
	}

	/**
	 * Generates inline CSS custom properties from saved settings.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string CSS rule block (no surrounding tags).
	 */
	private function build_custom_css( array $settings ): string {
		$wide_bg   = '';
		$image_url = '';
		if ( 'image' === $settings['background_type'] ) {
			/**
			 * Filters the image size used for the background image.
			 *
			 * @param string $size Registered size name. Default 'large' (base) and 'full' (wide screens).
			 * @param string $tier 'base' for viewports below 1025 px, 'wide' from 1025 px.
			 */
			$image_url = $this->background_image_url( (int) $settings['background_image'], (string) apply_filters( 'guloli_background_image_size', 'large', 'base' ) );
			$wide_url  = '' !== $image_url ? $this->background_image_url( (int) $settings['background_image'], (string) apply_filters( 'guloli_background_image_size', 'full', 'wide' ) ) : '';
		}

		if ( '' !== $image_url ) {
			// Overlay side and opacity follow the text colour so text keeps AA contrast on any photo.
			$o       = self::overlay_for( (string) $settings['profile_text_color'] );
			$overlay = sprintf( 'rgb(%1$s %1$s %1$s / %2$s)', $o['dark'] ? '0' : '255', number_format( $o['alpha'], 2, '.', '' ) );
			$color   = esc_attr( $settings['background_color'] );
			$bg      = self::image_background( $image_url, $overlay, $color );
			if ( '' !== $wide_url && $wide_url !== $image_url ) {
				$wide_bg = sprintf(
					'@media (min-width:%dpx){.lib-container{--lib-bg:%s;}}',
					self::WIDE_BREAKPOINT,
					self::image_background( $wide_url, $overlay, $color )
				);
			}
		} elseif ( 'gradient' === $settings['background_type'] ) {
			$bg = sprintf(
				'linear-gradient(160deg, %s 0%%, %s 100%%)',
				esc_attr( $settings['gradient_start'] ),
				esc_attr( $settings['gradient_end'] )
			);
		} else {
			// Solid colour; also the fallback when the chosen image no longer exists.
			$bg = esc_attr( $settings['background_color'] );
		}

		return sprintf(
			'.lib-container{--lib-bg:%s;--lib-btn-bg:%s;--lib-btn-color:%s;--lib-text-color:%s;}%s',
			$bg,
			esc_attr( $settings['button_bg_color'] ),
			esc_attr( $settings['button_text_color'] ),
			esc_attr( $settings['profile_text_color'] ),
			$wide_bg
		);
	}
}
