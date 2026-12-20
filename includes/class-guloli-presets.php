<?php
/**
 * Style presets — ready-made combinations of the existing design settings.
 *
 * A preset only fills form fields in the admin; it is not stored and adds no
 * data model. Saving goes through the normal sanitizers in GULOLI_Settings.
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GULOLI_Presets
 */
class GULOLI_Presets {

	/**
	 * Design values per preset.
	 *
	 * Every preset sets the same keys, all of them existing design settings. Presets
	 * use a gradient or solid background (never an image); both color pairs are set so
	 * that switching the background type afterwards still looks coherent. The chosen
	 * Media Library image (background_image) is never touched. Every text/background
	 * pair meets WCAG AA (4.5:1); the unit tests enforce this.
	 */
	public const PRESETS = array(
		'dark'     => array(
			'background_type'    => 'gradient',
			'gradient_start'     => '#1a1a2e',
			'gradient_end'       => '#16213e',
			'background_color'   => '#1a1a2e',
			'profile_text_color' => '#ffffff',
			'button_style'       => 'filled',
			'button_bg_color'    => '#ffffff',
			'button_text_color'  => '#1a1a1a',
		),
		'light'    => array(
			'background_type'    => 'solid',
			'gradient_start'     => '#f5f5f7',
			'gradient_end'       => '#e4e7ec',
			'background_color'   => '#f5f5f7',
			'profile_text_color' => '#1a1a1a',
			'button_style'       => 'filled',
			'button_bg_color'    => '#1a1a1a',
			'button_text_color'  => '#ffffff',
		),
		'minimal'  => array(
			'background_type'    => 'solid',
			'gradient_start'     => '#ffffff',
			'gradient_end'       => '#ffffff',
			'background_color'   => '#ffffff',
			'profile_text_color' => '#111111',
			'button_style'       => 'filled',
			'button_bg_color'    => '#ececec',
			'button_text_color'  => '#111111',
		),
		'colorful' => array(
			'background_type'    => 'gradient',
			'gradient_start'     => '#6a1b9a',
			'gradient_end'       => '#c2185b',
			'background_color'   => '#6a1b9a',
			'profile_text_color' => '#ffffff',
			'button_style'       => 'filled',
			'button_bg_color'    => '#ffffff',
			'button_text_color'  => '#4a148c',
		),
		'glass'    => array(
			'background_type'    => 'gradient',
			'gradient_start'     => '#0b1a24',
			'gradient_end'       => '#1d3a4d',
			'background_color'   => '#0b1a24',
			'profile_text_color' => '#ffffff',
			'button_style'       => 'glass',
			'button_bg_color'    => '#ffffff',
			'button_text_color'  => '#0b1a24',
		),
	);

	/**
	 * Returns the translated preset names, keyed like PRESETS.
	 *
	 * @return array<string, string>
	 */
	public static function get_labels(): array {
		return array(
			'dark'     => __( 'Dark', 'gulo-link-in-bio' ),
			'light'    => __( 'Light', 'gulo-link-in-bio' ),
			'minimal'  => __( 'Minimal', 'gulo-link-in-bio' ),
			'colorful' => __( 'Colorful', 'gulo-link-in-bio' ),
			'glass'    => __( 'Glass', 'gulo-link-in-bio' ),
		);
	}

	/**
	 * Returns the presets with name and values, for the picker and the admin script.
	 *
	 * @return array<string, array{label: string, values: array<string, string>}>
	 */
	public static function get_all(): array {
		$out = array();
		foreach ( self::get_labels() as $id => $label ) {
			$out[ $id ] = array(
				'label'  => $label,
				'values' => self::PRESETS[ $id ],
			);
		}
		return $out;
	}
}
