<?php
/**
 * Settings helper — reads, sanitizes, and provides defaults.
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GULOLI_Settings
 *
 * Static helper for reading/sanitizing plugin options.
 * No instances needed — all methods are static.
 */
class GULOLI_Settings {

	/** WordPress option key for general settings. */
	const OPTION_SETTINGS = 'guloli_settings';

	/** WordPress option key for the links JSON array. */
	const OPTION_LINKS = 'guloli_links';

	/** Capability that lets a user edit the content: profile text/image, links, social links. */
	public const CAP_CONTENT = 'guloli_manage_settings';

	/** Capability that lets a user edit design and technical options (administrators only). */
	public const CAP_DESIGN = 'guloli_manage_design';

	/**
	 * Setting keys that need only CAP_CONTENT. Every other key is design or technical
	 * and needs CAP_DESIGN.
	 */
	public const CONTENT_KEYS = array(
		'profile_name',
		'profile_bio',
		'profile_image',
		'profile_image_link',
		'profile_image_link_url',
		'social_enabled',
		'social_links',
		'blog_enabled',
		'blog_count',
		'blog_section_label',
	);

	/** Item type: a regular link button (default when `type` is absent). */
	public const TYPE_LINK = 'link';

	/** Item type: a sub-heading that structures the links (title and optional description, no URL). */
	public const TYPE_HEADING = 'heading';

	/** Allowed values of the `heading_description_align` setting; the first is the default. */
	public const DESCRIPTION_ALIGNMENTS = array( 'center', 'left' );

	/** Profile type: a single person (schema.org Person, og:type profile). Default. */
	public const PROFILE_PERSON = 'person';

	/** Profile type: a club, church, company, band etc. (schema.org Organization, og:type website). */
	public const PROFILE_ORGANIZATION = 'organization';

	/** Allowed values of the `profile_type` setting. */
	public const PROFILE_TYPES = array( self::PROFILE_PERSON, self::PROFILE_ORGANIZATION );

	/** Logo link: the profile image is not a link. Default. */
	public const IMAGE_LINK_NONE = 'none';

	/** Logo link: the profile image links to the site's homepage. */
	public const IMAGE_LINK_HOME = 'home';

	/** Logo link: the profile image links to `profile_image_link_url`. */
	public const IMAGE_LINK_CUSTOM = 'custom';

	/** Allowed values of the `profile_image_link` setting. */
	public const IMAGE_LINKS = array( self::IMAGE_LINK_NONE, self::IMAGE_LINK_HOME, self::IMAGE_LINK_CUSTOM );

	/**
	 * Returns default settings values.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(
			'page_id'                   => 0,
			'profile_type'              => self::PROFILE_PERSON,
			'profile_name'              => get_bloginfo( 'name' ),
			'profile_bio'               => get_bloginfo( 'description' ),
			'profile_image'             => '',
			'profile_image_link'        => self::IMAGE_LINK_NONE,
			'profile_image_link_url'    => '',
			'background_type'           => 'gradient',
			'background_image'          => 0,
			'background_color'          => '#1a1a2e',
			'gradient_start'            => '#1a1a2e',
			'gradient_end'              => '#16213e',
			'button_style'              => 'filled',
			'links_open_new_tab'        => true,
			'heading_description_align' => 'center',
			'button_bg_color'           => '#ffffff',
			'button_text_color'         => '#1a1a1a',
			'profile_text_color'        => '#ffffff',
			'seo_noindex'               => false,
			'clean_mode'                => false,
			'imprint_url'               => '',
			'privacy_url'               => '',
			'social_enabled'            => false,
			'social_position'           => 'below-profile',
			'social_icon_size'          => 'md',
			'social_icon_style'         => 'mono',
			'social_icon_color'         => '#ffffff',
			'social_open_new_tab'       => true,
			'social_links'              => array(),
			'blog_enabled'              => false,
			'blog_count'                => 5,
			'blog_section_label'        => '',
			'blog_open_in_new_tab'      => false,
		);
	}

	/**
	 * Retrieves a single setting or all settings, merged with defaults.
	 *
	 * @param string $key      Option key. Empty string returns all settings.
	 * @param mixed  $fallback Fallback if key not found.
	 * @return mixed
	 */
	public static function get( string $key = '', $fallback = null ) {
		$saved    = get_option( self::OPTION_SETTINGS, array() );
		$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), self::get_defaults() );

		if ( '' === $key ) {
			return $settings;
		}

		return isset( $settings[ $key ] ) ? $settings[ $key ] : $fallback;
	}

	/**
	 * Retrieves the list items (links and headings).
	 *
	 * Items saved before sub-headings existed have no `type` key; they are
	 * returned as regular links.
	 *
	 * @return array<int, array{type: string, title: string, url: string, active: bool, description?: string}>
	 */
	public static function get_links(): array {
		$json  = get_option( self::OPTION_LINKS, '[]' );
		$links = json_decode( is_string( $json ) ? $json : '[]', true );
		if ( ! is_array( $links ) ) {
			return array();
		}

		$items = array();
		foreach ( $links as $link ) {
			if ( ! is_array( $link ) ) {
				continue;
			}
			$link['type'] = self::normalize_type( $link['type'] ?? null );
			$items[]      = $link;
		}
		return $items;
	}

	/**
	 * Returns the items to display on the frontend.
	 *
	 * Drops inactive items, and drops headings that have no visible link below
	 * them (before the next titled heading or the end of the list). A heading
	 * row without a title only adds its description to the current section; above
	 * the first titled heading it introduces the whole list.
	 *
	 * @param array<int, array<string, mixed>> $items Items from get_links().
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_visible_items( array $items ): array {
		$visible = array();
		$pending = array();
		$intro   = array();
		$titled  = false;

		foreach ( $items as $item ) {
			if ( empty( $item['active'] ) ) {
				continue;
			}
			if ( self::TYPE_HEADING === self::normalize_type( $item['type'] ?? null ) ) {
				if ( '' !== (string) ( $item['title'] ?? '' ) ) {
					// Rows above the first titled heading belong to the list, not to a section.
					$intro   = $titled ? $intro : $pending;
					$titled  = true;
					$pending = array();
				}
				$pending[] = $item;
				continue;
			}
			$visible   = array_merge( $visible, $intro, $pending );
			$intro     = array();
			$pending   = array();
			$visible[] = $item;
		}

		return $visible;
	}

	/**
	 * Returns where the profile image links to, and the accessible name of that link.
	 *
	 * The image alt text may be empty (decorative), so the link carries its own name.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array{url: string, label: string}|null Null when the image is not a link.
	 */
	public static function get_profile_image_link( array $settings ): ?array {
		$choice = $settings['profile_image_link'] ?? self::IMAGE_LINK_NONE;

		if ( self::IMAGE_LINK_HOME === $choice ) {
			return array(
				'url'   => home_url( '/' ),
				'label' => __( 'Homepage', 'gulo-link-in-bio' ),
			);
		}

		$url = (string) ( $settings['profile_image_link_url'] ?? '' );
		if ( self::IMAGE_LINK_CUSTOM !== $choice || '' === $url ) {
			return null;
		}

		$name = (string) ( $settings['profile_name'] ?? '' );

		return array(
			'url'   => $url,
			'label' => '' === $name
				? __( 'Go to website', 'gulo-link-in-bio' )
				/* translators: %s: profile name */
				: sprintf( __( 'Go to %s', 'gulo-link-in-bio' ), $name ),
		);
	}

	/**
	 * Maps a raw `type` value to a known item type; anything else is a link.
	 *
	 * @param mixed $type Raw type value.
	 * @return string
	 */
	private static function normalize_type( $type ): string {
		return self::TYPE_HEADING === $type ? self::TYPE_HEADING : self::TYPE_LINK;
	}

	/**
	 * Sanitize callback for the settings option.
	 *
	 * This is the trust boundary of the capability split. Users with only
	 * guloli_manage_settings (Editors) start from the stored value and replace the
	 * content keys; every design and technical key is kept as stored, whatever the
	 * request contains. Users with guloli_manage_design (Administrators) also save
	 * the design and technical keys.
	 *
	 * @param array<string, mixed> $input Raw input from the form.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $input ): array {
		if ( ! is_array( $input ) ) {
			return self::get_defaults();
		}

		$content = self::sanitize_content_fields( $input );

		if ( current_user_can( self::CAP_DESIGN ) ) {
			return array_merge( $content, self::sanitize_design_fields( $input ) );
		}

		$stored = get_option( self::OPTION_SETTINGS, array() );
		$stored = is_array( $stored ) ? $stored : array();

		// Stored values win for every non-content key; only content keys are replaced.
		return array_merge( $stored, $content );
	}

	/**
	 * Sanitizes the content keys (CONTENT_KEYS): profile text and image, social links, blog section.
	 *
	 * @param array<string, mixed> $input Raw input from the form.
	 * @return array<string, mixed>
	 */
	private static function sanitize_content_fields( array $input ): array {
		$output = array();

		// Checkbox — absent when unchecked, so default is false.
		$output['social_enabled'] = ! empty( $input['social_enabled'] );

		if ( isset( $input['social_links'] ) ) {
			$output['social_links'] = GULOLI_Social::sanitize_links( $input['social_links'] );
		}

		// Blog section content: the toggle (absent when unchecked), how many posts, the heading.
		$output['blog_enabled'] = ! empty( $input['blog_enabled'] );

		if ( isset( $input['blog_count'] ) && is_scalar( $input['blog_count'] ) ) {
			$output['blog_count'] = GULOLI_Blog::clamp_count( $input['blog_count'] );
		}

		if ( isset( $input['blog_section_label'] ) && is_string( $input['blog_section_label'] ) ) {
			$output['blog_section_label'] = sanitize_text_field( $input['blog_section_label'] );
		}

		$text_fields = array( 'profile_name', 'profile_bio' );
		foreach ( $text_fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$output[ $field ] = sanitize_text_field( $input[ $field ] );
			}
		}

		if ( isset( $input['profile_image'] ) ) {
			$output['profile_image'] = esc_url_raw( trim( $input['profile_image'] ) );
		}

		if ( isset( $input['profile_image_link_url'] ) && is_string( $input['profile_image_link_url'] ) ) {
			$output['profile_image_link_url'] = esc_url_raw( trim( $input['profile_image_link_url'] ), array( 'http', 'https' ) );
		}

		// Allow-list; "custom" without a usable URL means no link, and the user is told.
		if ( isset( $input['profile_image_link'] ) ) {
			$choice = $input['profile_image_link'];
			if ( self::IMAGE_LINK_CUSTOM === $choice && empty( $output['profile_image_link_url'] ) ) {
				// Not available outside wp-admin (WP-CLI, cron).
				if ( function_exists( 'add_settings_error' ) ) {
					add_settings_error(
						self::OPTION_SETTINGS,
						'guloli_profile_image_link_url',
						__( 'The logo link was not saved. Enter a web address that starts with http:// or https://. "No link" is selected for now.', 'gulo-link-in-bio' ),
						'warning'
					);
				}
				$choice = self::IMAGE_LINK_NONE;
			}
			$output['profile_image_link'] = in_array( $choice, self::IMAGE_LINKS, true ) ? $choice : self::IMAGE_LINK_NONE;
		}

		return $output;
	}

	/**
	 * Sanitizes the design and technical keys (everything except CONTENT_KEYS).
	 *
	 * Only called for users with CAP_DESIGN.
	 *
	 * @param array<string, mixed> $input Raw input from the form.
	 * @return array<string, mixed>
	 */
	private static function sanitize_design_fields( array $input ): array {
		$output = array();

		if ( isset( $input['page_id'] ) ) {
			$output['page_id'] = absint( $input['page_id'] );
		}

		// Checkboxes — absent when unchecked, so default is false.
		$output['seo_noindex']          = ! empty( $input['seo_noindex'] );
		$output['clean_mode']           = ! empty( $input['clean_mode'] );
		$output['links_open_new_tab']   = ! empty( $input['links_open_new_tab'] );
		$output['social_open_new_tab']  = ! empty( $input['social_open_new_tab'] );
		$output['blog_open_in_new_tab'] = ! empty( $input['blog_open_in_new_tab'] );

		$social_enums = array(
			'social_position'   => GULOLI_Social::POSITIONS,
			'social_icon_size'  => GULOLI_Social::SIZES,
			'social_icon_style' => GULOLI_Social::STYLES,
		);
		foreach ( $social_enums as $field => $allowed ) {
			if ( isset( $input[ $field ] ) && is_string( $input[ $field ] ) ) {
				$val = sanitize_key( $input[ $field ] );
				if ( in_array( $val, $allowed, true ) ) {
					$output[ $field ] = $val;
				}
			}
		}

		if ( isset( $input['social_icon_color'] ) && is_string( $input['social_icon_color'] ) ) {
			$sanitized = sanitize_hex_color( $input['social_icon_color'] );
			if ( $sanitized ) {
				$output['social_icon_color'] = $sanitized;
			}
		}

		// Enum fields — strict allowlist validation.
		if ( isset( $input['background_type'] ) ) {
			$val = sanitize_key( $input['background_type'] );
			if ( in_array( $val, array( 'gradient', 'solid', 'image' ), true ) ) {
				$output['background_type'] = $val;
			}
		}

		// Background image: a Media Library attachment ID. Anything that is not an
		// existing image attachment is stored as 0 (no image).
		if ( isset( $input['background_image'] ) && is_scalar( $input['background_image'] ) ) {
			$image_id                   = absint( $input['background_image'] );
			$output['background_image'] = ( $image_id > 0 && wp_attachment_is_image( $image_id ) ) ? $image_id : 0;
		}

		// Profile type — allowlist. An invalid value is dropped, not replaced:
		// get() merges the defaults on read, so the default (person) applies.
		if ( isset( $input['profile_type'] ) && is_string( $input['profile_type'] ) ) {
			$val = sanitize_key( $input['profile_type'] );
			if ( in_array( $val, self::PROFILE_TYPES, true ) ) {
				$output['profile_type'] = $val;
			}
		}

		if ( isset( $input['heading_description_align'] ) && is_string( $input['heading_description_align'] ) ) {
			$val = sanitize_key( $input['heading_description_align'] );
			if ( in_array( $val, self::DESCRIPTION_ALIGNMENTS, true ) ) {
				$output['heading_description_align'] = $val;
			}
		}

		if ( isset( $input['button_style'] ) ) {
			$val = sanitize_key( $input['button_style'] );
			if ( in_array( $val, array( 'filled', 'glass' ), true ) ) {
				$output['button_style'] = $val;
			}
		}

		$url_fields = array( 'imprint_url', 'privacy_url' );
		foreach ( $url_fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$output[ $field ] = esc_url_raw( trim( $input[ $field ] ) );
			}
		}

		$color_fields = array(
			'background_color',
			'gradient_start',
			'gradient_end',
			'button_bg_color',
			'button_text_color',
			'profile_text_color',
		);
		foreach ( $color_fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$sanitized = sanitize_hex_color( $input[ $field ] );
				if ( $sanitized ) {
					$output[ $field ] = $sanitized;
				}
			}
		}

		return $output;
	}

	/**
	 * Sanitize callback for the links JSON option.
	 *
	 * @param string $input Raw JSON string from the form.
	 * @return string Sanitized JSON string.
	 */
	public static function sanitize_links( $input ): string {
		if ( ! is_string( $input ) ) {
			return wp_json_encode( array() );
		}
		$links = json_decode( $input, true );

		if ( ! is_array( $links ) ) {
			return wp_json_encode( array() );
		}

		$sanitized = array();
		foreach ( $links as $link ) {
			if ( ! is_array( $link ) ) {
				continue;
			}

			$type  = self::normalize_type( $link['type'] ?? null );
			$title = sanitize_text_field( $link['title'] ?? '' );

			// Headings carry a title and an optional description, no URL. A row with neither is dropped.
			if ( self::TYPE_HEADING === $type ) {
				$description = sanitize_text_field( $link['description'] ?? '' );
				if ( '' !== $title || '' !== $description ) {
					$heading = array(
						'type'   => self::TYPE_HEADING,
						'title'  => $title,
						'url'    => '',
						'active' => (bool) ( $link['active'] ?? true ),
					);
					if ( '' !== $description ) {
						$heading['description'] = $description;
					}
					$sanitized[] = $heading;
				}
				continue;
			}

			$url = esc_url_raw( $link['url'] ?? '' );

			// Skip empty links.
			if ( '' === $title && '' === $url ) {
				continue;
			}

			$sanitized[] = array(
				'type'   => self::TYPE_LINK,
				'title'  => $title,
				'url'    => $url,
				'active' => (bool) ( $link['active'] ?? true ),
			);
		}

		return wp_json_encode( $sanitized );
	}
}
