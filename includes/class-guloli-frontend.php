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

	/** Constructor — registers hooks. */
	public function __construct() {
		add_filter( 'template_include', array( $this, 'load_template' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
		add_action( 'wp_head', array( $this, 'output_seo_meta' ), 5 );
		add_action( 'wp_footer', array( $this, 'output_social_sprite' ) );
		add_filter( 'document_title_parts', array( $this, 'filter_document_title' ) );

		// Jetpack / Jetpack Social print their own og:* and twitter:* tags (page title,
		// excerpt, featured image) on every singular page. Switch that off on the lib page.
		add_filter( 'jetpack_enable_open_graph', array( $this, 'filter_jetpack_open_graph' ) );

		// Admin bar shortcut to settings — shown to admins and editors on the lib page.
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_node' ), 100 );

		// Yoast SEO — override its output on the lib page instead of emitting
		// duplicate tags. Hooks are registered unconditionally; each callback
		// is a no-op when not on the lib page.
		if ( defined( 'WPSEO_VERSION' ) ) {
			add_filter( 'wpseo_title', array( $this, 'filter_yoast_title' ) );
			add_filter( 'wpseo_opengraph_type', array( $this, 'filter_yoast_og_type' ) );
			add_filter( 'wpseo_opengraph_title', array( $this, 'filter_yoast_og_title' ) );
			add_filter( 'wpseo_robots', array( $this, 'filter_yoast_robots' ) );
		}
	}

	/**
	 * Serves the plugin template file when the designated page is viewed.
	 *
	 * @param string $template Resolved template path.
	 * @return string
	 */
	public function load_template( string $template ): string {
		if ( $this->is_lib_page() ) {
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
	 * When Yoast SEO is active it already emits canonical, og:type, og:title,
	 * og:url, and Twitter card tags (all corrected via the wpseo_* filters above).
	 * We skip those to avoid duplicate tags and only add what Yoast omits:
	 * og:description, og:image (+ og:image:alt), and the JSON-LD Person schema. With other SEO
	 * plugins (Rank Math, AIOSEO, SEOPress, TSF) no social tags are added.
	 *
	 * @return void
	 */
	public function output_seo_meta(): void {
		if ( ! $this->is_lib_page() ) {
			return;
		}

		$s            = GULOLI_Settings::get();
		$page_url     = get_permalink( (int) $s['page_id'] );
		$seo          = GULOLI_Social_Meta::detect_seo_plugin();
		$yoast_active = GULOLI_Social_Meta::SEO_YOAST === $seo;

		// Robots — noindex when opted in. Yoast handles this via filter_yoast_robots()
		// when active, so only emit the tag when Yoast is absent.
		if ( ! $yoast_active && ! empty( $s['seo_noindex'] ) ) {
			echo '<meta name="robots" content="noindex,follow">' . "\n";
		}

		// Description — Yoast only outputs this when a per-post Yoast meta desc is
		// saved, which won't be set for the lib page. Safe to always emit.
		if ( ! empty( $s['profile_bio'] ) ) {
			echo '<meta name="description" content="' . esc_attr( $s['profile_bio'] ) . '">' . "\n";
		}

		// Open Graph + Twitter Card tags. Yoast prints og:type/title/url and the
		// Twitter tags itself (corrected via the filters above); other SEO plugins
		// print everything. The builder returns only what is still missing.
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in GULOLI_Social_Meta::render().
		$image_alt = GULOLI_Social_Meta::SEO_OTHER !== $seo && ! empty( $s['profile_image'] )
			? GULOLI_Social_Meta::get_image_alt( (string) $s['profile_image'] )
			: '';
		echo GULOLI_Social_Meta::render(
			GULOLI_Social_Meta::build_tags( $s, $page_url ? $page_url : '', $seo, $image_alt )
		);
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

		// canonical — only when no SEO plugin manages it.
		if ( GULOLI_Social_Meta::SEO_NONE === $seo && $page_url ) {
			echo '<link rel="canonical" href="' . esc_url( $page_url ) . '">' . "\n";
		}

		// JSON-LD — Schema.org Person. Yoast's own schema does not include a
		// Person type with profile image, so always emit this block.
		$ld = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Person',
		);

		if ( ! empty( $s['profile_name'] ) ) {
			$ld['name'] = $s['profile_name'];
		}

		if ( ! empty( $s['profile_image'] ) ) {
			$ld['image'] = $s['profile_image'];
		}

		if ( $page_url ) {
			$ld['url'] = $page_url;
		}

		if ( ! empty( $s['profile_bio'] ) ) {
			$ld['description'] = $s['profile_bio'];
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $ld ) . '</script>' . "\n";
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
	 * @param string $title Yoast-formatted title string.
	 * @return string
	 */
	public function filter_yoast_title( string $title ): string {
		if ( ! $this->is_lib_page() ) {
			return $title;
		}

		$name = GULOLI_Settings::get( 'profile_name' );

		if ( ! $name ) {
			return $title;
		}

		return $name . ' - ' . get_bloginfo( 'name' );
	}

	/**
	 * Overrides Yoast's og:type to "profile" on the lib page.
	 *
	 * @param string $type Open Graph type value.
	 * @return string
	 */
	public function filter_yoast_og_type( string $type ): string {
		return $this->is_lib_page() ? 'profile' : $type;
	}

	/**
	 * Overrides Yoast's og:title with the profile name on the lib page.
	 *
	 * @param string $title Open Graph title value.
	 * @return string
	 */
	public function filter_yoast_og_title( string $title ): string {
		if ( ! $this->is_lib_page() ) {
			return $title;
		}

		$name = GULOLI_Settings::get( 'profile_name' );

		return $name ? $name : $title;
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
	 * @param array<string, string> $parts Title parts.
	 * @return array<string, string>
	 */
	public function filter_document_title( array $parts ): array {
		if ( ! $this->is_lib_page() ) {
			return $parts;
		}

		$name = GULOLI_Settings::get( 'profile_name' );
		if ( $name ) {
			$parts['title'] = $name;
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
	 * Generates inline CSS custom properties from saved settings.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string CSS rule block (no surrounding tags).
	 */
	private function build_custom_css( array $settings ): string {
		if ( 'gradient' === $settings['background_type'] ) {
			$bg = sprintf(
				'linear-gradient(160deg, %s 0%%, %s 100%%)',
				esc_attr( $settings['gradient_start'] ),
				esc_attr( $settings['gradient_end'] )
			);
		} else {
			$bg = esc_attr( $settings['background_color'] );
		}

		return sprintf(
			'.lib-container{--lib-bg:%s;--lib-btn-bg:%s;--lib-btn-color:%s;--lib-text-color:%s;}',
			$bg,
			esc_attr( $settings['button_bg_color'] ),
			esc_attr( $settings['button_text_color'] ),
			esc_attr( $settings['profile_text_color'] )
		);
	}
}
