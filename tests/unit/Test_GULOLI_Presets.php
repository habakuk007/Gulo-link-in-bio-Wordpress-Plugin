<?php
/**
 * Unit tests for the style presets.
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use PHPUnit\Framework\TestCase;

/**
 * Test_GULOLI_Presets class
 */
final class Test_GULOLI_Presets extends TestCase {

	/** WCAG AA contrast for normal text. */
	private const MIN_CONTRAST = 4.5;

	/** Share of the button color the glass button mixes into the page (hover state, the strongest). */
	private const GLASS_TINT = 0.28;

	/**
	 * Sets up Brain\Monkey.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Monkey\Functions\stubTranslationFunctions();
	}

	/**
	 * Tears down Brain\Monkey.
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Splits a #rrggbb color into 0-255 channels.
	 *
	 * @param string $hex Color.
	 * @return float[]
	 */
	private function rgb( string $hex ): array {
		return array(
			(float) hexdec( substr( $hex, 1, 2 ) ),
			(float) hexdec( substr( $hex, 3, 2 ) ),
			(float) hexdec( substr( $hex, 5, 2 ) ),
		);
	}

	/**
	 * WCAG relative luminance of a channel triple.
	 *
	 * @param float[] $rgb Channels 0-255.
	 * @return float
	 */
	private function luminance( array $rgb ): float {
		$c = array();
		foreach ( $rgb as $v ) {
			$v   = $v / 255;
			$c[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	}

	/**
	 * WCAG contrast ratio of two channel triples.
	 *
	 * @param float[] $a First color.
	 * @param float[] $b Second color.
	 * @return float
	 */
	private function contrast( array $a, array $b ): float {
		$la = $this->luminance( $a );
		$lb = $this->luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Mixes the tint over the base color (what the glass button does over the page).
	 *
	 * @param float[] $base Page color.
	 * @param float[] $tint Button color.
	 * @param float   $alpha Tint share.
	 * @return float[]
	 */
	private function mix( array $base, array $tint, float $alpha ): array {
		return array(
			$base[0] * ( 1 - $alpha ) + $tint[0] * $alpha,
			$base[1] * ( 1 - $alpha ) + $tint[1] * $alpha,
			$base[2] * ( 1 - $alpha ) + $tint[2] * $alpha,
		);
	}

	/**
	 * Data provider: every preset id.
	 *
	 * @return array<string, array{0: string}>
	 */
	public function preset_ids(): array {
		$out = array();
		foreach ( array_keys( GULOLI_Presets::PRESETS ) as $id ) {
			$out[ $id ] = array( $id );
		}
		return $out;
	}

	/**
	 * Three to five presets are shipped.
	 */
	public function test_there_are_three_to_five_presets(): void {
		$this->assertGreaterThanOrEqual( 3, count( GULOLI_Presets::PRESETS ) );
		$this->assertLessThanOrEqual( 5, count( GULOLI_Presets::PRESETS ) );
	}

	/**
	 * Presets only carry existing design settings: never content keys, never the image or the page.
	 *
	 * @dataProvider preset_ids
	 * @param string $id Preset id.
	 */
	public function test_presets_only_set_known_design_keys( string $id ): void {
		$expected = array(
			'background_type',
			'gradient_start',
			'gradient_end',
			'background_color',
			'profile_text_color',
			'button_style',
			'button_bg_color',
			'button_text_color',
		);
		$keys     = array_keys( GULOLI_Presets::PRESETS[ $id ] );

		sort( $expected );
		sort( $keys );
		$this->assertSame( $expected, $keys );
		$this->assertSame( array(), array_intersect( $keys, GULOLI_Settings::CONTENT_KEYS ) );
	}

	/**
	 * Every value is something the sanitizers accept: hex colors and allowed enums.
	 *
	 * @dataProvider preset_ids
	 * @param string $id Preset id.
	 */
	public function test_preset_values_are_valid( string $id ): void {
		$values = GULOLI_Presets::PRESETS[ $id ];

		foreach ( array( 'gradient_start', 'gradient_end', 'background_color', 'profile_text_color', 'button_bg_color', 'button_text_color' ) as $key ) {
			$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $values[ $key ], $key );
		}
		$this->assertContains( $values['background_type'], array( 'gradient', 'solid' ), 'Presets never select the image background.' );
		$this->assertContains( $values['button_style'], array( 'filled', 'glass' ) );
	}

	/**
	 * The profile text reaches AA contrast on every background color the preset shows.
	 *
	 * @dataProvider preset_ids
	 * @param string $id Preset id.
	 */
	public function test_profile_text_meets_aa_on_the_background( string $id ): void {
		$v    = GULOLI_Presets::PRESETS[ $id ];
		$text = $this->rgb( $v['profile_text_color'] );
		$bgs  = 'gradient' === $v['background_type']
			? array( $v['gradient_start'], $v['gradient_end'] )
			: array( $v['background_color'] );

		foreach ( $bgs as $bg ) {
			$this->assertGreaterThanOrEqual( self::MIN_CONTRAST, $this->contrast( $text, $this->rgb( $bg ) ), "$id: text on $bg" );
		}
	}

	/**
	 * Filled buttons: button text on button background. Glass buttons: the profile text on the tinted page.
	 *
	 * @dataProvider preset_ids
	 * @param string $id Preset id.
	 */
	public function test_button_text_meets_aa( string $id ): void {
		$v = GULOLI_Presets::PRESETS[ $id ];

		if ( 'glass' !== $v['button_style'] ) {
			$this->assertGreaterThanOrEqual(
				self::MIN_CONTRAST,
				$this->contrast( $this->rgb( $v['button_text_color'] ), $this->rgb( $v['button_bg_color'] ) ),
				"$id: button text on button background"
			);
			return;
		}

		$bgs = 'gradient' === $v['background_type']
			? array( $v['gradient_start'], $v['gradient_end'] )
			: array( $v['background_color'] );
		foreach ( $bgs as $bg ) {
			$glass = $this->mix( $this->rgb( $bg ), $this->rgb( $v['button_bg_color'] ), self::GLASS_TINT );
			$this->assertGreaterThanOrEqual(
				self::MIN_CONTRAST,
				$this->contrast( $this->rgb( $v['profile_text_color'] ), $glass ),
				"$id: text on glass button over $bg"
			);
		}
	}

	/**
	 * The solid-color fallback stays readable too, in case the user switches the background type afterwards.
	 *
	 * @dataProvider preset_ids
	 * @param string $id Preset id.
	 */
	public function test_inactive_background_colors_stay_readable( string $id ): void {
		$v    = GULOLI_Presets::PRESETS[ $id ];
		$text = $this->rgb( $v['profile_text_color'] );

		foreach ( array( 'gradient_start', 'gradient_end', 'background_color' ) as $key ) {
			$this->assertGreaterThanOrEqual( self::MIN_CONTRAST, $this->contrast( $text, $this->rgb( $v[ $key ] ) ), "$id: $key" );
		}
	}

	/**
	 * The picker data has a label and the values for every preset.
	 */
	public function test_get_all_returns_label_and_values_for_every_preset(): void {
		$all = GULOLI_Presets::get_all();

		$this->assertSame( array_keys( GULOLI_Presets::PRESETS ), array_keys( $all ) );
		foreach ( $all as $id => $preset ) {
			$this->assertNotSame( '', $preset['label'] );
			$this->assertSame( GULOLI_Presets::PRESETS[ $id ], $preset['values'] );
		}
	}
}
