<?php
/**
 * Open Graph and Twitter Card tag builder.
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

/**
 * GULOLI_Social_Meta class
 *
 * Builds and renders the Open Graph / Twitter Card tags for the link-in-bio
 * page. Pure functions of the settings, so they are unit-testable without a
 * WordPress environment. The caller decides when to print (template page only).
 */
class GULOLI_Social_Meta {

	/** No SEO plugin that emits social tags is active. */
	const SEO_NONE = '';

	/** Yoast SEO is active; it prints the tags and gets the profile values through its filters. */
	const SEO_YOAST = 'yoast';

	/** Another SEO plugin is active; it emits its own tags and we add none. */
	const SEO_OTHER = 'other';

	/**
	 * Detects which SEO plugin, if any, is already emitting social tags.
	 *
	 * The result can be overridden with the `guloli_social_meta_seo_plugin`
	 * filter (e.g. for Slim SEO or SmartCrawl); invalid values are ignored.
	 *
	 * @return string One of the SEO_* constants.
	 */
	public static function detect_seo_plugin(): string {
		$detected = self::SEO_NONE;

		if ( defined( 'WPSEO_VERSION' ) ) {
			$detected = self::SEO_YOAST;
		} else {
			foreach ( array( 'RANK_MATH_VERSION', 'AIOSEO_VERSION', 'SEOPRESS_VERSION', 'THE_SEO_FRAMEWORK_VERSION' ) as $constant ) {
				if ( defined( $constant ) ) {
					$detected = self::SEO_OTHER;
					break;
				}
			}
		}

		/**
		 * Filters the detected SEO plugin for social meta tags.
		 *
		 * @param string $detected One of '' (none), 'yoast' or 'other'.
		 */
		$filtered = apply_filters( 'guloli_social_meta_seo_plugin', $detected );

		return in_array( $filtered, array( self::SEO_NONE, self::SEO_YOAST, self::SEO_OTHER ), true ) ? $filtered : $detected;
	}

	/**
	 * Builds the list of tags to print. Empty values yield no tag.
	 *
	 * With Yoast only og:image:alt is returned, and only when an alt text is
	 * given: Yoast prints every other tag (the profile values reach it through
	 * its filters, see GULOLI_Frontend) but has no og:image:alt. The caller
	 * passes the alt text only when Yoast's og:image is the profile image.
	 * With any other SEO plugin nothing is returned.
	 *
	 * @param array<string, mixed> $settings  Plugin settings.
	 * @param string               $page_url  Permalink of the link-in-bio page ('' if unknown).
	 * @param string               $seo       SEO plugin in use (SEO_* constant).
	 * @param string               $image_alt Alt text of the profile image ('' if none).
	 * @return array<int, array{attr: string, key: string, value: string, is_url: bool}>
	 */
	public static function build_tags( array $settings, string $page_url, string $seo = self::SEO_NONE, string $image_alt = '' ): array {
		if ( self::SEO_OTHER === $seo ) {
			return array();
		}

		$name  = isset( $settings['profile_name'] ) ? trim( (string) $settings['profile_name'] ) : '';
		$bio   = isset( $settings['profile_bio'] ) ? trim( (string) $settings['profile_bio'] ) : '';
		$image = self::profile_image_url( $settings );
		$alt   = '' !== $image ? trim( $image_alt ) : '';

		if ( self::SEO_YOAST === $seo ) {
			return '' !== $alt ? array( self::tag( 'property', 'og:image:alt', $alt ) ) : array();
		}

		// Nothing to preview: constant-only tags (og:type, twitter:card) are useless.
		if ( '' === $name && '' === $bio && '' === $image ) {
			return array();
		}

		$tags = array(
			self::tag( 'property', 'og:type', self::og_type( $settings ) ),
			self::tag( 'property', 'og:title', $name ),
			self::tag( 'property', 'og:url', $page_url, true ),
			self::tag( 'property', 'og:description', $bio ),
			self::tag( 'property', 'og:image', $image, true ),
			self::tag( 'property', 'og:image:alt', $alt ),
			// The only image is the square profile image: the large card would crop it.
			self::tag( 'name', 'twitter:card', 'summary' ),
			self::tag( 'name', 'twitter:title', $name ),
			self::tag( 'name', 'twitter:description', $bio ),
			self::tag( 'name', 'twitter:image', $image, true ),
			self::tag( 'name', 'twitter:image:alt', $alt ),
		);

		return array_values(
			array_filter(
				$tags,
				static function ( array $tag ): bool {
					return '' !== $tag['value'];
				}
			)
		);
	}

	/**
	 * Renders the robots and description meta tags.
	 *
	 * Printed only when no SEO plugin is active. Yoast prints its own
	 * description (the profile bio reaches it through the wpseo_metadesc filter
	 * as a fallback) and gets the noindex through its robots filter; other SEO
	 * plugins emit both themselves.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $seo      SEO plugin in use (SEO_* constant).
	 * @return string
	 */
	public static function render_basic_meta( array $settings, string $seo = self::SEO_NONE ): string {
		if ( self::SEO_NONE !== $seo ) {
			return '';
		}

		$html = '';

		if ( ! empty( $settings['seo_noindex'] ) ) {
			$html .= '<meta name="robots" content="noindex,follow">' . "\n";
		}

		if ( ! empty( $settings['profile_bio'] ) ) {
			$html .= '<meta name="description" content="' . esc_attr( (string) $settings['profile_bio'] ) . '">' . "\n";
		}

		return $html;
	}

	/**
	 * Returns the profile type: GULOLI_Settings::PROFILE_PERSON (default) or PROFILE_ORGANIZATION.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	public static function profile_type( array $settings ): string {
		return isset( $settings['profile_type'] ) && GULOLI_Settings::PROFILE_ORGANIZATION === $settings['profile_type']
			? GULOLI_Settings::PROFILE_ORGANIZATION
			: GULOLI_Settings::PROFILE_PERSON;
	}

	/**
	 * Returns the Open Graph type for the profile type.
	 *
	 * "profile" describes a person; an organization page is a "website".
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	public static function og_type( array $settings ): string {
		return GULOLI_Settings::PROFILE_ORGANIZATION === self::profile_type( $settings ) ? 'website' : 'profile';
	}

	/**
	 * Returns the http(s) URLs of the visible social links, for schema.org sameAs.
	 *
	 * Email and other non-web links are not profiles of the entity and are left
	 * out, as are platforms without rel_me (chats, group invites, feeds).
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array<int, string>
	 */
	public static function same_as( array $settings ): array {
		$urls = array();

		foreach ( GULOLI_Social::get_visible_links( $settings ) as $link ) {
			if ( isset( $link['rel_me'] ) && ! $link['rel_me'] ) {
				continue;
			}
			$url = trim( (string) $link['url'] );
			if ( preg_match( '#^https?://#i', $url ) && ! in_array( $url, $urls, true ) ) {
				$urls[] = $url;
			}
		}

		return $urls;
	}

	/**
	 * Renders the Schema.org JSON-LD block: Person or Organization.
	 *
	 * Person carries the profile image as `image`, Organization as `logo`.
	 * Both list the visible social links as `sameAs`. Skipped when another
	 * SEO plugin (not Yoast) is active, as it emits its own schema graph.
	 * The image is made absolute like the og:image.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $page_url Permalink of the link-in-bio page ('' if unknown).
	 * @param string               $seo      SEO plugin in use (SEO_* constant).
	 * @return string
	 */
	public static function render_json_ld( array $settings, string $page_url, string $seo = self::SEO_NONE ): string {
		if ( self::SEO_OTHER === $seo ) {
			return '';
		}

		$is_org = GULOLI_Settings::PROFILE_ORGANIZATION === self::profile_type( $settings );

		$ld = array(
			'@context' => 'https://schema.org',
			'@type'    => $is_org ? 'Organization' : 'Person',
		);

		if ( ! empty( $settings['profile_name'] ) ) {
			$ld['name'] = $settings['profile_name'];
		}

		$image = self::profile_image_url( $settings );
		if ( '' !== $image ) {
			$ld[ $is_org ? 'logo' : 'image' ] = $image;
		}

		if ( '' !== $page_url ) {
			$ld['url'] = $page_url;
		}

		if ( ! empty( $settings['profile_bio'] ) ) {
			$ld['description'] = $settings['profile_bio'];
		}

		$same_as = self::same_as( $settings );
		if ( ! empty( $same_as ) ) {
			$ld['sameAs'] = $same_as;
		}

		return '<script type="application/ld+json">' . wp_json_encode( $ld ) . '</script>' . "\n";
	}

	/**
	 * Returns the absolute URL of the profile image ('' if none or unusable).
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	public static function profile_image_url( array $settings ): string {
		return isset( $settings['profile_image'] ) ? self::absolute_url( trim( (string) $settings['profile_image'] ) ) : '';
	}

	/**
	 * Returns the Media Library alt text for an image URL ('' if none or not in the library).
	 *
	 * Resolves relative URLs first, as attachment_url_to_postid() needs a full URL.
	 *
	 * @param string $url Image URL.
	 * @return string
	 */
	public static function get_image_alt( string $url ): string {
		$url = self::absolute_url( trim( $url ) );

		if ( '' === $url ) {
			return '';
		}

		$id = attachment_url_to_postid( $url );

		return $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '';
	}

	/**
	 * Makes an image URL absolute (crawlers need absolute URLs).
	 *
	 * Protocol-relative and root-relative URLs are resolved against the scheme,
	 * host and port of the site (a root-relative URL is relative to the host,
	 * not to a WordPress subdirectory install); anything else without a scheme
	 * is dropped. The stored value comes from the Media Library and is normally
	 * absolute already.
	 *
	 * @param string $url Image URL.
	 * @return string Absolute URL or ''.
	 */
	public static function absolute_url( string $url ): string {
		$is_relative = 0 === strpos( $url, '/' );

		if ( $is_relative ) {
			$home   = (array) wp_parse_url( home_url() );
			$scheme = isset( $home['scheme'] ) ? $home['scheme'] : 'https';

			if ( 0 === strpos( $url, '//' ) ) {
				return $scheme . ':' . $url;
			}

			if ( empty( $home['host'] ) ) {
				return '';
			}

			return $scheme . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $url;
		}

		return preg_match( '#^https?://#i', $url ) ? $url : '';
	}

	/**
	 * Renders tags as escaped <meta> elements, one per line.
	 *
	 * @param array<int, array{attr: string, key: string, value: string, is_url: bool}> $tags Tags from build_tags().
	 * @return string
	 */
	public static function render( array $tags ): string {
		$html = '';

		foreach ( $tags as $tag ) {
			$value = $tag['is_url'] ? esc_url( $tag['value'] ) : esc_attr( $tag['value'] );
			if ( '' === $value ) {
				continue;
			}
			$html .= '<meta ' . esc_attr( $tag['attr'] ) . '="' . esc_attr( $tag['key'] ) . '" content="' . $value . '">' . "\n";
		}

		return $html;
	}

	/**
	 * Creates a tag descriptor.
	 *
	 * @param string $attr   Attribute name: 'property' or 'name'.
	 * @param string $key    Tag key, e.g. og:title.
	 * @param string $value  Raw value.
	 * @param bool   $is_url Whether the value is a URL (escaped with esc_url).
	 * @return array{attr: string, key: string, value: string, is_url: bool}
	 */
	private static function tag( string $attr, string $key, string $value, bool $is_url = false ): array {
		return array(
			'attr'   => $attr,
			'key'    => $key,
			'value'  => $value,
			'is_url' => $is_url,
		);
	}
}
