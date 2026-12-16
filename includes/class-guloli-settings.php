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

	/** Item type: a regular link button (default when `type` is absent). */
	public const TYPE_LINK = 'link';

	/** Item type: a sub-heading that structures the links (title only, no URL). */
	public const TYPE_HEADING = 'heading';

	/** Profile type: a single person (schema.org Person, og:type profile). Default. */
	public const PROFILE_PERSON = 'person';

	/** Profile type: a club, church, company, band etc. (schema.org Organization, og:type website). */
	public const PROFILE_ORGANIZATION = 'organization';

	/** Allowed values of the `profile_type` setting. */
	public const PROFILE_TYPES = array( self::PROFILE_PERSON, self::PROFILE_ORGANIZATION );

	/**
	 * Returns default settings values.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(
			'page_id'             => 0,
			'profile_type'        => self::PROFILE_PERSON,
			'profile_name'        => get_bloginfo( 'name' ),
			'profile_bio'         => get_bloginfo( 'description' ),
			'profile_image'       => '',
			'background_type'     => 'gradient',
			'background_color'    => '#1a1a2e',
			'gradient_start'      => '#1a1a2e',
			'gradient_end'        => '#16213e',
			'button_style'        => 'filled',
			'links_open_new_tab'  => true,
			'button_bg_color'     => '#ffffff',
			'button_text_color'   => '#1a1a1a',
			'profile_text_color'  => '#ffffff',
			'seo_noindex'         => false,
			'clean_mode'          => false,
			'imprint_url'         => '',
			'privacy_url'         => '',
			'social_enabled'      => false,
			'social_position'     => 'below-profile',
			'social_icon_size'    => 'md',
			'social_icon_style'   => 'mono',
			'social_icon_color'   => '#ffffff',
			'social_open_new_tab' => true,
			'social_links'        => array(),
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
	 * @return array<int, array{type: string, title: string, url: string, active: bool}>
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
	 * them (before the next heading or the end of the list).
	 *
	 * @param array<int, array<string, mixed>> $items Items from get_links().
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_visible_items( array $items ): array {
		$visible = array();
		$pending = null;

		foreach ( $items as $item ) {
			if ( empty( $item['active'] ) ) {
				continue;
			}
			if ( self::TYPE_HEADING === self::normalize_type( $item['type'] ?? null ) ) {
				$pending = $item;
				continue;
			}
			if ( null !== $pending ) {
				$visible[] = $pending;
				$pending   = null;
			}
			$visible[] = $item;
		}

		return $visible;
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
	 * @param array<string, mixed> $input Raw input from the form.
	 * @return array<string, string>
	 */
	public static function sanitize_settings( $input ): array {
		if ( ! is_array( $input ) ) {
			return self::get_defaults();
		}

		$output = array();

		if ( isset( $input['page_id'] ) ) {
			$output['page_id'] = absint( $input['page_id'] );
		}

		// Checkbox — absent when unchecked, so default is false.
		$output['seo_noindex'] = ! empty( $input['seo_noindex'] );

		// Clean mode — checkbox is absent when unchecked, so default is false.
		$output['clean_mode'] = ! empty( $input['clean_mode'] );

		// Link buttons — checkbox is absent when unchecked.
		$output['links_open_new_tab'] = ! empty( $input['links_open_new_tab'] );

		// Social links — checkboxes are absent when unchecked.
		$output['social_enabled']      = ! empty( $input['social_enabled'] );
		$output['social_open_new_tab'] = ! empty( $input['social_open_new_tab'] );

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

		if ( isset( $input['social_links'] ) ) {
			$output['social_links'] = GULOLI_Social::sanitize_links( $input['social_links'] );
		}

		$text_fields = array( 'profile_name', 'profile_bio' );
		foreach ( $text_fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$output[ $field ] = sanitize_text_field( $input[ $field ] );
			}
		}

		// Enum fields — strict allowlist validation.
		if ( isset( $input['background_type'] ) ) {
			$val = sanitize_key( $input['background_type'] );
			if ( in_array( $val, array( 'gradient', 'solid' ), true ) ) {
				$output['background_type'] = $val;
			}
		}

		// Profile type — allowlist. An invalid value is dropped, not replaced:
		// get() merges the defaults on read, so the default (person) applies.
		if ( isset( $input['profile_type'] ) && is_string( $input['profile_type'] ) ) {
			$val = sanitize_key( $input['profile_type'] );
			if ( in_array( $val, self::PROFILE_TYPES, true ) ) {
				$output['profile_type'] = $val;
			}
		}

		if ( isset( $input['button_style'] ) ) {
			$val = sanitize_key( $input['button_style'] );
			if ( in_array( $val, array( 'filled', 'glass' ), true ) ) {
				$output['button_style'] = $val;
			}
		}

		if ( isset( $input['profile_image'] ) ) {
			$output['profile_image'] = esc_url_raw( trim( $input['profile_image'] ) );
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

			// Headings carry a title only: no URL, and an untitled heading is dropped.
			if ( self::TYPE_HEADING === $type ) {
				if ( '' !== $title ) {
					$sanitized[] = array(
						'type'   => self::TYPE_HEADING,
						'title'  => $title,
						'url'    => '',
						'active' => (bool) ( $link['active'] ?? true ),
					);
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
