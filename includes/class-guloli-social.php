<?php
/**
 * Social links helper — platform catalogue, sanitizing, and SVG sprite.
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GULOLI_Social
 *
 * Static helper for the social icon row. The platform catalogue lives in
 * includes/social-platforms.php and can be extended with the
 * `guloli_social_platforms` filter. Icons are bundled Simple Icons files in
 * assets/images/si/; no icon is ever loaded from an external host.
 */
class GULOLI_Social {

	/** Allowed values for the position setting. */
	public const POSITIONS = array( 'below-profile', 'below-links' );

	/** Allowed values for the icon size setting. */
	public const SIZES = array( 'sm', 'md', 'lg' );

	/** Allowed values for the icon color mode setting. */
	public const STYLES = array( 'mono', 'brand', 'custom' );

	/** Upper bound for stored entries, so a crafted request cannot bloat the option. */
	public const MAX_LINKS = 100;

	/**
	 * Returns the platform groups as key => label, in display order.
	 *
	 * @return array<string, string>
	 */
	public static function get_groups(): array {
		return array(
			'mainstream' => __( 'Mainstream social', 'gulo-link-in-bio' ),
			'video'      => __( 'Video & streaming', 'gulo-link-in-bio' ),
			'fediverse'  => __( 'Fediverse', 'gulo-link-in-bio' ),
			'messaging'  => __( 'Messaging & community', 'gulo-link-in-bio' ),
			'creator'    => __( 'Creator & monetization', 'gulo-link-in-bio' ),
			'developer'  => __( 'Developer', 'gulo-link-in-bio' ),
			'music'      => __( 'Music, podcast & audio', 'gulo-link-in-bio' ),
			'writing'    => __( 'Writing & newsletters', 'gulo-link-in-bio' ),
			'visual'     => __( 'Visual & portfolio', 'gulo-link-in-bio' ),
			'shopping'   => __( 'Shopping', 'gulo-link-in-bio' ),
			'universal'  => __( 'Universal', 'gulo-link-in-bio' ),
			'other'      => __( 'Other', 'gulo-link-in-bio' ),
		);
	}

	/**
	 * Returns the platform catalogue, passed through the `guloli_social_platforms` filter.
	 *
	 * Entries added by the filter are normalized; invalid ones are dropped.
	 * The generic platform names are translated with __() on each call, so do
	 * not call this before `init` (WordPress 6.7+ warns about translations
	 * loaded too early).
	 *
	 * @return array<string, array{name: string, group: string, color: string, icon: string, protocols: string[], placeholder: string, icon_file: string, rel_me: bool}>
	 */
	public static function get_platforms(): array {
		// Loaded on every call (not cached) so the generic names in the file are
		// translated with __() in the locale active now, not the one of the first call.
		$loaded   = require dirname( __DIR__ ) . '/includes/social-platforms.php';
		$defaults = is_array( $loaded ) ? $loaded : array();

		$platforms = apply_filters( 'guloli_social_platforms', $defaults );
		if ( ! is_array( $platforms ) ) {
			$platforms = $defaults;
		}

		$groups     = self::get_groups();
		$normalized = array();
		foreach ( $platforms as $id => $platform ) {
			if ( ! is_string( $id ) || ! preg_match( '/^[a-z0-9_-]+$/', $id ) || ! is_array( $platform ) || empty( $platform['name'] ) || ! is_string( $platform['name'] ) ) {
				continue;
			}

			$group     = isset( $platform['group'] ) && is_string( $platform['group'] ) && isset( $groups[ $platform['group'] ] ) ? $platform['group'] : 'other';
			$color     = isset( $platform['color'] ) && is_string( $platform['color'] ) ? ltrim( $platform['color'], '#' ) : '';
			$icon      = isset( $platform['icon'] ) && is_string( $platform['icon'] ) && preg_match( '/^[a-z0-9_-]+$/', $platform['icon'] ) ? $platform['icon'] : $id;
			$protocols = array( 'http', 'https' );
			if ( isset( $platform['protocols'] ) && is_array( $platform['protocols'] ) ) {
				$protocols = array_values( array_diff( array_filter( $platform['protocols'], 'is_string' ), array( 'javascript', 'data', 'vbscript' ) ) );
			}

			$normalized[ $id ] = array(
				'name'        => $platform['name'],
				'group'       => $group,
				'color'       => preg_match( '/^[0-9a-fA-F]{6}$/', $color ) ? strtolower( $color ) : '6b7280',
				'icon'        => $icon,
				'protocols'   => $protocols ? $protocols : array( 'http', 'https' ),
				'placeholder' => isset( $platform['placeholder'] ) && is_string( $platform['placeholder'] ) ? $platform['placeholder'] : 'https://',
				'icon_file'   => isset( $platform['icon_file'] ) && is_string( $platform['icon_file'] ) ? $platform['icon_file'] : '',
				'rel_me'      => isset( $platform['rel_me'] ) ? (bool) $platform['rel_me'] : true,
			);
		}

		return $normalized;
	}

	/**
	 * Sanitizes a platform URL.
	 *
	 * Only the schemes the platform allows are accepted (http/https, or mailto
	 * for e-mail). A bare address for a mailto platform gets the scheme added.
	 *
	 * @param string               $url      Raw URL.
	 * @param array<string, mixed> $platform Normalized platform entry.
	 * @return string Sanitized URL, or an empty string when invalid.
	 */
	public static function sanitize_url( $url, array $platform ): string {
		if ( ! is_string( $url ) ) {
			return '';
		}

		$url       = trim( $url );
		$protocols = $platform['protocols'] ?? array( 'http', 'https' );

		if ( '' !== $url && in_array( 'mailto', $protocols, true ) && false !== strpos( $url, '@' ) && 0 !== stripos( $url, 'mailto:' ) ) {
			$url = 'mailto:' . $url;
		}

		return esc_url_raw( $url, $protocols );
	}

	/**
	 * Sanitizes the stored social links.
	 *
	 * Accepts a JSON string (admin form) or an array. Entries with an unknown
	 * platform ID or an empty/invalid URL are dropped, as are duplicates of a
	 * platform already listed. Order is preserved.
	 *
	 * @param mixed $input Raw input.
	 * @return array<int, array{platform: string, url: string, enabled: bool}>
	 */
	public static function sanitize_links( $input ): array {
		if ( is_string( $input ) ) {
			$input = json_decode( $input, true );
		}
		if ( ! is_array( $input ) ) {
			return array();
		}

		$platforms = self::get_platforms();
		$clean     = array();
		$seen      = array();

		foreach ( $input as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['platform'] ) || ! is_string( $entry['platform'] ) ) {
				continue;
			}

			$id = sanitize_key( $entry['platform'] );
			if ( ! isset( $platforms[ $id ] ) || isset( $seen[ $id ] ) ) {
				continue;
			}

			$url = self::sanitize_url( $entry['url'] ?? '', $platforms[ $id ] );
			if ( '' === $url ) {
				continue;
			}

			$seen[ $id ] = true;
			$clean[]     = array(
				'platform' => $id,
				'url'      => $url,
				'enabled'  => (bool) ( $entry['enabled'] ?? true ),
			);

			if ( count( $clean ) >= self::MAX_LINKS ) {
				break;
			}
		}

		return $clean;
	}

	/**
	 * Returns the links to show on the frontend, each with its platform data.
	 *
	 * Empty when the social row is disabled. Disabled entries and entries whose
	 * platform no longer exists (e.g. removed from the filter) are skipped.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array<int, array{platform: string, url: string, name: string, color: string, rel_me: bool}>
	 */
	public static function get_visible_links( array $settings ): array {
		if ( empty( $settings['social_enabled'] ) || empty( $settings['social_links'] ) || ! is_array( $settings['social_links'] ) ) {
			return array();
		}

		$platforms = self::get_platforms();
		$visible   = array();

		foreach ( $settings['social_links'] as $entry ) {
			if ( ! is_array( $entry ) || empty( $entry['enabled'] ) || empty( $entry['url'] ) || empty( $entry['platform'] ) ) {
				continue;
			}
			$id = (string) $entry['platform'];
			if ( ! isset( $platforms[ $id ] ) ) {
				continue;
			}

			$visible[] = array(
				'platform' => $id,
				'url'      => (string) $entry['url'],
				'name'     => $platforms[ $id ]['name'],
				'color'    => $platforms[ $id ]['color'],
				'rel_me'   => $platforms[ $id ]['rel_me'],
			);
		}

		return $visible;
	}

	/**
	 * Builds the inline SVG sprite for the given links.
	 *
	 * Only the shapes of icons in use are included. Icon files are read from
	 * disk and reduced to their <path> data, which is re-emitted escaped, so
	 * nothing from a file is printed verbatim.
	 *
	 * @param array<int, array{platform: string}> $links Visible links from get_visible_links().
	 * @return string SVG markup, or an empty string when there is nothing to draw.
	 */
	public static function build_sprite( array $links ): string {
		$platforms = self::get_platforms();
		$symbols   = '';
		$done      = array();

		foreach ( $links as $link ) {
			$id = $link['platform'];
			if ( isset( $done[ $id ] ) || ! isset( $platforms[ $id ] ) ) {
				continue;
			}
			$done[ $id ] = true;

			list( $view_box, $paths ) = self::read_icon_paths( $platforms[ $id ] );
			if ( '' === $paths ) {
				continue;
			}

			$symbols .= '<symbol id="' . esc_attr( 'si-' . $id ) . '" viewBox="' . esc_attr( $view_box ) . '">' . $paths . '</symbol>';
		}

		if ( '' === $symbols ) {
			return '';
		}

		return '<svg class="lib-social-sprite" xmlns="http://www.w3.org/2000/svg" width="0" height="0" aria-hidden="true" focusable="false">' . $symbols . '</svg>';
	}

	/**
	 * Reads an icon file and returns its path elements as escaped markup.
	 *
	 * @param array<string, mixed> $platform Normalized platform entry.
	 * @return array{0: string, 1: string} viewBox and path markup; the markup is empty when the file is unusable.
	 */
	private static function read_icon_paths( array $platform ): array {
		$file = '' !== $platform['icon_file'] ? $platform['icon_file'] : dirname( __DIR__ ) . '/assets/images/si/' . $platform['icon'] . '.svg';

		if ( '.svg' !== substr( $file, -4 ) || ! is_readable( $file ) ) {
			return array( '', '' );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled file, not a remote URL.
		$svg = file_get_contents( $file );
		if ( ! is_string( $svg ) || ! preg_match_all( '/<path\b([^>]*)>/i', $svg, $matches ) ) {
			return array( '', '' );
		}

		// Only a plain four-number viewBox is accepted; anything else falls back to 24x24.
		$view_box = '0 0 24 24';
		if ( preg_match( '/<svg\b[^>]*\sviewBox="(-?[0-9.]+(?: -?[0-9.]+){3})"/i', $svg, $vb ) ) {
			$view_box = $vb[1];
		}

		$out = '';
		foreach ( $matches[1] as $attributes ) {
			if ( ! preg_match( '/\sd="([^"]+)"/', ' ' . $attributes, $d ) ) {
				continue;
			}
			$evenodd = false !== stripos( $attributes, 'fill-rule="evenodd"' ) ? ' fill-rule="evenodd"' : '';
			$out    .= '<path' . $evenodd . ' d="' . esc_attr( $d[1] ) . '"/>';
		}

		return array( $view_box, $out );
	}

	/**
	 * Builds CSS for the social row, appended to the frontend inline style.
	 *
	 * Brand colors are applied per platform via class rules; a custom color
	 * is exposed as a custom property. Values are validated hex strings.
	 *
	 * @param array<string, mixed>                               $settings Plugin settings.
	 * @param array<int, array{platform: string, color: string}> $links    Visible links.
	 * @return string CSS rules (no surrounding tags), or an empty string.
	 */
	public static function build_css( array $settings, array $links ): string {
		if ( empty( $links ) ) {
			return '';
		}

		$css = '';

		if ( 'custom' === ( $settings['social_icon_style'] ?? '' ) && ! empty( $settings['social_icon_color'] ) ) {
			$color = sanitize_hex_color( $settings['social_icon_color'] );
			if ( $color ) {
				$css .= '.lib-social{--lib-social-color:' . $color . ';}';
			}
		}

		if ( 'brand' === ( $settings['social_icon_style'] ?? '' ) ) {
			$done = array();
			foreach ( $links as $link ) {
				if ( isset( $done[ $link['platform'] ] ) || ! preg_match( '/^[0-9a-f]{6}$/', $link['color'] ) ) {
					continue;
				}
				$done[ $link['platform'] ] = true;
				$css                      .= '.lib-social-link--' . $link['platform'] . '{--lib-social-brand:#' . $link['color'] . ';--lib-social-chip:' . self::chip_color( $link['color'] ) . ';}';
			}
		}

		return $css;
	}

	/**
	 * Picks the chip background for a brand-coloured icon.
	 *
	 * White unless the brand color has less than 3:1 contrast against it
	 * (WCAG 1.4.11, e.g. yellow); then a dark chip when that contrasts better.
	 *
	 * @param string $hex Six-digit hex color without the hash.
	 * @return string Hex color with hash.
	 */
	private static function chip_color( string $hex ): string {
		$channels = array_map(
			static function ( $part ) {
				$value = hexdec( $part ) / 255;
				return $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
			},
			str_split( $hex, 2 )
		);
		$lum      = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

		$vs_white = 1.05 / ( $lum + 0.05 );
		$vs_dark  = ( $lum + 0.05 ) / ( 0.0103 + 0.05 );

		return ( $vs_white >= 3 || $vs_white >= $vs_dark ) ? '#ffffff' : '#1a1a1a';
	}
}
