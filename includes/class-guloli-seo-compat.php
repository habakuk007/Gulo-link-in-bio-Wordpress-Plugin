<?php
/**
 * Feeds the profile values into Rank Math, All in One SEO, SEOPress and The SEO Framework.
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

/**
 * GULOLI_SEO_Compat class
 *
 * On the link-in-bio page these SEO plugins print the title, description and
 * social tags of the WordPress page (page title, excerpt, featured image). The
 * callbacks here replace them with the profile values through each plugin's own
 * filters, so every tag appears once and describes the profile. Yoast SEO is
 * handled in GULOLI_Frontend.
 *
 * Every callback is a no-op outside the link-in-bio page, and when the
 * `guloli_social_meta_seo_plugin` filter says the detected plugin is not one of
 * these (opt-out). The profile values always win over the page's own values.
 * The value builders are static and WordPress-free, so they are unit-testable.
 */
class GULOLI_SEO_Compat {

	/** Constructor: registers the hooks. Adding a filter for an inactive plugin is harmless. */
	public function __construct() {
		// Rank Math.
		add_filter( 'rank_math/frontend/title', array( $this, 'filter_title' ) );
		add_filter( 'rank_math/frontend/description', array( $this, 'filter_description' ) );
		add_filter( 'rank_math/frontend/robots', array( $this, 'filter_rank_math_robots' ) );
		add_filter( 'rank_math/opengraph/facebook/og_title', array( $this, 'filter_title_text' ) );
		add_filter( 'rank_math/opengraph/twitter/twitter_title', array( $this, 'filter_title_text' ) );
		add_filter( 'rank_math/opengraph/facebook/og_description', array( $this, 'filter_description' ) );
		add_filter( 'rank_math/opengraph/twitter/twitter_description', array( $this, 'filter_description' ) );
		add_filter( 'rank_math/opengraph/type', array( $this, 'filter_og_type' ) );
		add_filter( 'rank_math/opengraph/facebook/og_type', array( $this, 'filter_og_type' ) );
		add_filter( 'rank_math/opengraph/facebook/image', array( $this, 'filter_image' ) );
		add_filter( 'rank_math/opengraph/twitter/image', array( $this, 'filter_image' ) );
		add_filter( 'rank_math/opengraph/twitter/card_type', array( $this, 'filter_twitter_card' ) );

		// All in One SEO.
		add_filter( 'aioseo_title', array( $this, 'filter_title' ) );
		add_filter( 'aioseo_description', array( $this, 'filter_description' ) );
		add_filter( 'aioseo_robots_meta', array( $this, 'filter_aioseo_robots' ) );
		add_filter( 'aioseo_facebook_tags', array( $this, 'filter_aioseo_facebook_tags' ) );
		add_filter( 'aioseo_twitter_tags', array( $this, 'filter_aioseo_twitter_tags' ) );

		// SEOPress. Its social filters receive the whole <meta> tag, not the value.
		add_filter( 'seopress_titles_title', array( $this, 'filter_title' ) );
		add_filter( 'seopress_titles_desc', array( $this, 'filter_description' ) );
		add_filter( 'seopress_titles_robots', array( $this, 'filter_seopress_robots' ) );
		add_filter( 'seopress_social_og_title', array( $this, 'filter_seopress_og_title' ) );
		add_filter( 'seopress_social_og_desc', array( $this, 'filter_seopress_og_desc' ) );
		add_filter( 'seopress_social_og_type', array( $this, 'filter_seopress_og_type' ) );
		add_filter( 'seopress_social_og_thumb', array( $this, 'filter_seopress_og_thumb' ) );
		add_filter( 'seopress_social_twitter_card_summary', array( $this, 'filter_seopress_twitter_card' ) );
		add_filter( 'seopress_social_twitter_card_title', array( $this, 'filter_seopress_twitter_title' ) );
		add_filter( 'seopress_social_twitter_card_desc', array( $this, 'filter_seopress_twitter_desc' ) );
		add_filter( 'seopress_social_twitter_card_thumb', array( $this, 'filter_seopress_twitter_thumb' ) );

		// The SEO Framework (5.x). Custom values set for the page in TSF still win
		// for the title and description: these filters run on the generated values.
		add_filter( 'the_seo_framework_title_from_generation', array( $this, 'filter_tsf_title' ) );
		add_filter( 'the_seo_framework_generated_description', array( $this, 'filter_description' ) );
		add_filter( 'the_seo_framework_robots_meta_array', array( $this, 'filter_tsf_robots' ) );
		add_filter( 'the_seo_framework_meta_render_data', array( $this, 'filter_tsf_render_data' ) );
	}

	// Pure builders (no WordPress needed).

	/**
	 * Returns the SEO title: profile name, plus " - " and the site name unless equal.
	 *
	 * @param string $name Profile name.
	 * @param string $site Site name ('' to omit).
	 * @return string '' when there is no profile name.
	 */
	public static function build_title( string $name, string $site = '' ): string {
		$name = trim( $name );
		$site = trim( $site );

		if ( '' === $name ) {
			return '';
		}

		if ( '' === $site || 0 === strcasecmp( $name, $site ) ) {
			return $name;
		}

		return $name . ' - ' . $site;
	}

	/**
	 * Returns the profile values used for the filters: name, bio, image (absolute), og type.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array{name: string, bio: string, image: string, type: string, noindex: bool}
	 */
	public static function profile_values( array $settings ): array {
		return array(
			'name'    => isset( $settings['profile_name'] ) ? trim( (string) $settings['profile_name'] ) : '',
			'bio'     => isset( $settings['profile_bio'] ) ? trim( (string) $settings['profile_bio'] ) : '',
			'image'   => GULOLI_Social_Meta::profile_image_url( $settings ),
			'type'    => GULOLI_Social_Meta::og_type( $settings ),
			'noindex' => ! empty( $settings['seo_noindex'] ),
		);
	}

	/**
	 * Applies the profile values to a tag map of All in One SEO (og:* or twitter:*).
	 *
	 * Empty profile values leave the SEO plugin's value alone. A replaced image
	 * drops the keys that describe the old one (size, secure URL).
	 *
	 * @param array<string, mixed>                                                         $tags   Tags keyed by property.
	 * @param array{name: string, bio: string, image: string, type: string, noindex: bool} $values Profile values.
	 * @param bool                                                                         $is_og  True for Open Graph, false for Twitter.
	 * @return array<string, mixed>
	 */
	public static function build_aioseo_tags( array $tags, array $values, bool $is_og ): array {
		$p = $is_og ? 'og:' : 'twitter:';

		if ( '' !== $values['name'] ) {
			$tags[ $p . 'title' ] = $values['name'];
		}
		if ( '' !== $values['bio'] ) {
			$tags[ $p . 'description' ] = $values['bio'];
		}
		if ( $is_og ) {
			$tags['og:type'] = $values['type'];
		} else {
			// The square profile image would be cropped by the large card.
			$tags['twitter:card'] = 'summary';
		}
		if ( '' !== $values['image'] ) {
			$tags[ $p . 'image' ] = $values['image'];
			if ( $is_og ) {
				unset( $tags['og:image:secure_url'], $tags['og:image:width'], $tags['og:image:height'] );
			}
		}

		return $tags;
	}

	/**
	 * Applies the profile values to the render data of The SEO Framework.
	 *
	 * Each entry is `array( 'attributes' => array( 'property'|'name' => ..., 'content' => ... ) )`.
	 * Matching entries get the profile value as content; a missing image tag is
	 * appended, and the og:image:* entries of the old image are dropped.
	 *
	 * @param array<int|string, mixed>                                                     $data   Render data.
	 * @param array{name: string, bio: string, image: string, type: string, noindex: bool} $values Profile values.
	 * @return array<int|string, mixed>
	 */
	public static function build_tsf_render_data( array $data, array $values ): array {
		$map = array(
			'og:type'             => $values['type'],
			'og:title'            => $values['name'],
			'og:description'      => $values['bio'],
			'og:image'            => $values['image'],
			'twitter:card'        => 'summary',
			'twitter:title'       => $values['name'],
			'twitter:description' => $values['bio'],
			'twitter:image'       => $values['image'],
		);
		$map = array_filter(
			$map,
			static function ( string $value ): bool {
				return '' !== $value;
			}
		);

		$seen = array();

		foreach ( $data as $id => $entry ) {
			if ( ! is_array( $entry ) || empty( $entry['attributes'] ) || ! is_array( $entry['attributes'] ) ) {
				continue;
			}

			$attrs = $entry['attributes'];
			$key   = isset( $attrs['property'] ) ? (string) $attrs['property'] : ( isset( $attrs['name'] ) ? (string) $attrs['name'] : '' );

			if ( isset( $map[ $key ] ) ) {
				$data[ $id ]['attributes']['content'] = $map[ $key ];
				$seen[ $key ]                         = true;
			} elseif ( '' !== $values['image'] && 0 === strpos( $key, 'og:image:' ) ) {
				// Width, height and alt of the page's image do not describe the profile image.
				unset( $data[ $id ] );
			} elseif ( '' !== $values['image'] && 0 === strpos( $key, 'twitter:image:' ) ) {
				unset( $data[ $id ] );
			}
		}

		foreach ( array(
			'og:image'      => 'property',
			'twitter:image' => 'name',
		) as $key => $attr ) {
			if ( isset( $map[ $key ] ) && empty( $seen[ $key ] ) ) {
				$data[ 'guloli-' . $key ] = array(
					'attributes' => array(
						$attr     => $key,
						'content' => $map[ $key ],
					),
				);
			}
		}

		return $data;
	}

	/**
	 * Builds one escaped <meta> tag (SEOPress filters take the whole tag).
	 *
	 * @param string $attr   'property' or 'name'.
	 * @param string $key    Tag key.
	 * @param string $value  Raw value.
	 * @param bool   $is_url Whether the value is a URL.
	 * @return string '' when the value is empty.
	 */
	public static function meta_tag( string $attr, string $key, string $value, bool $is_url = false ): string {
		$escaped = $is_url ? esc_url( $value ) : esc_attr( $value );

		return '' === $escaped ? '' : '<meta ' . esc_attr( $attr ) . '="' . esc_attr( $key ) . '" content="' . $escaped . '">';
	}

	// Plain-value filter callbacks (Rank Math, AIOSEO, SEOPress, TSF).

	/**
	 * Replaces an SEO title with the profile name (and the site name).
	 *
	 * @param mixed $title SEO title (third-party filter value).
	 * @return mixed
	 */
	public function filter_title( $title ) {
		$v = $this->values();
		if ( null === $v ) {
			return $title;
		}

		$built = self::build_title( $v['name'], (string) get_bloginfo( 'name' ) );

		return '' !== $built ? $built : $title;
	}

	/**
	 * Replaces a social title with the bare profile name.
	 *
	 * @param mixed $title Social title (third-party filter value).
	 * @return mixed
	 */
	public function filter_title_text( $title ) {
		$v = $this->values();

		return null !== $v && '' !== $v['name'] ? $v['name'] : $title;
	}

	/**
	 * Replaces a description with the profile bio.
	 *
	 * @param mixed $description Description (third-party filter value).
	 * @return mixed
	 */
	public function filter_description( $description ) {
		$v = $this->values();

		return null !== $v && '' !== $v['bio'] ? $v['bio'] : $description;
	}

	/**
	 * Replaces og:type: "profile" for a person, "website" for an organization.
	 *
	 * @param mixed $type Open Graph type (third-party filter value).
	 * @return mixed
	 */
	public function filter_og_type( $type ) {
		$v = $this->values();

		return null !== $v ? $v['type'] : $type;
	}

	/**
	 * Replaces a social image URL with the profile image.
	 *
	 * @param mixed $url Image URL (third-party filter value).
	 * @return mixed
	 */
	public function filter_image( $url ) {
		$v = $this->values();

		return null !== $v && '' !== $v['image'] ? $v['image'] : $url;
	}

	/**
	 * Uses the small "summary" Twitter card: the profile image is square.
	 *
	 * @param mixed $type Card type (third-party filter value).
	 * @return mixed
	 */
	public function filter_twitter_card( $type ) {
		$v = $this->values();

		return null !== $v && '' !== $v['image'] ? 'summary' : $type;
	}

	// Rank Math, AIOSEO, TSF robots.

	/**
	 * Rank Math: sets "noindex" in the robots directives when the setting is on.
	 *
	 * @param mixed $robots Directives, e.g. array( 'index' => 'index', 'follow' => 'follow' ).
	 * @return mixed
	 */
	public function filter_rank_math_robots( $robots ) {
		$v = $this->values();
		if ( null === $v || ! $v['noindex'] || ! is_array( $robots ) ) {
			return $robots;
		}

		$robots['index'] = 'noindex';

		return $robots;
	}

	/**
	 * AIOSEO: sets "noindex" in the robots attributes when the setting is on.
	 *
	 * @param mixed $attributes Robots attributes keyed by name.
	 * @return mixed
	 */
	public function filter_aioseo_robots( $attributes ) {
		$v = $this->values();
		if ( null === $v || ! $v['noindex'] || ! is_array( $attributes ) ) {
			return $attributes;
		}

		unset( $attributes['index'] );
		$attributes['noindex'] = 'noindex';

		return $attributes;
	}

	/**
	 * The SEO Framework: sets noindex in the robots array when the setting is on.
	 *
	 * @param mixed $meta Robots array (keys noindex, nofollow, ...).
	 * @return mixed
	 */
	public function filter_tsf_robots( $meta ) {
		$v = $this->values();
		if ( null === $v || ! $v['noindex'] || ! is_array( $meta ) ) {
			return $meta;
		}

		$meta['noindex'] = 'noindex';

		return $meta;
	}

	// AIOSEO and TSF structured filters.

	/**
	 * AIOSEO: profile values in the Open Graph tag map.
	 *
	 * @param mixed $tags Tags keyed by property.
	 * @return mixed
	 */
	public function filter_aioseo_facebook_tags( $tags ) {
		$v = $this->values();

		return null !== $v && is_array( $tags ) ? self::build_aioseo_tags( $tags, $v, true ) : $tags;
	}

	/**
	 * AIOSEO: profile values in the Twitter tag map.
	 *
	 * @param mixed $tags Tags keyed by property.
	 * @return mixed
	 */
	public function filter_aioseo_twitter_tags( $tags ) {
		$v = $this->values();

		return null !== $v && is_array( $tags ) ? self::build_aioseo_tags( $tags, $v, false ) : $tags;
	}

	/**
	 * The SEO Framework: profile name as generated title (a title set for the page wins).
	 *
	 * @param mixed $title Generated title.
	 * @return mixed
	 */
	public function filter_tsf_title( $title ) {
		return $this->filter_title_text( $title );
	}

	/**
	 * The SEO Framework: profile values in the social tags' render data.
	 *
	 * @param mixed $data Render data.
	 * @return mixed
	 */
	public function filter_tsf_render_data( $data ) {
		$v = $this->values();

		return null !== $v && is_array( $data ) ? self::build_tsf_render_data( $data, $v ) : $data;
	}

	// SEOPress: whole-tag filters.

	/**
	 * SEOPress: robots tag with noindex when the setting is on.
	 *
	 * @param mixed $tag Whole <meta name="robots"> tag.
	 * @return mixed
	 */
	public function filter_seopress_robots( $tag ) {
		$v = $this->values();

		return null !== $v && $v['noindex'] ? '<meta name="robots" content="noindex, follow">' : $tag;
	}

	/**
	 * SEOPress: og:title tag.
	 *
	 * @param mixed $tag Whole tag.
	 * @return mixed
	 */
	public function filter_seopress_og_title( $tag ) {
		return $this->seopress_tag( $tag, 'property', 'og:title', 'name' );
	}

	/**
	 * SEOPress: og:description tag.
	 *
	 * @param mixed $tag Whole tag.
	 * @return mixed
	 */
	public function filter_seopress_og_desc( $tag ) {
		return $this->seopress_tag( $tag, 'property', 'og:description', 'bio' );
	}

	/**
	 * SEOPress: og:type tag.
	 *
	 * @param mixed $tag Whole tag.
	 * @return mixed
	 */
	public function filter_seopress_og_type( $tag ) {
		return $this->seopress_tag( $tag, 'property', 'og:type', 'type' );
	}

	/**
	 * SEOPress: og:image tag (replaces the whole thumbnail block, including its size tags).
	 *
	 * @param mixed $tag Whole tag(s).
	 * @return mixed
	 */
	public function filter_seopress_og_thumb( $tag ) {
		return $this->seopress_tag( $tag, 'property', 'og:image', 'image', true );
	}

	/**
	 * SEOPress: twitter:card tag.
	 *
	 * @param mixed $tag Whole tag.
	 * @return mixed
	 */
	public function filter_seopress_twitter_card( $tag ) {
		$v = $this->values();

		return null !== $v && '' !== $v['image'] ? self::meta_tag( 'name', 'twitter:card', 'summary' ) : $tag;
	}

	/**
	 * SEOPress: twitter:title tag.
	 *
	 * @param mixed $tag Whole tag.
	 * @return mixed
	 */
	public function filter_seopress_twitter_title( $tag ) {
		return $this->seopress_tag( $tag, 'name', 'twitter:title', 'name' );
	}

	/**
	 * SEOPress: twitter:description tag.
	 *
	 * @param mixed $tag Whole tag.
	 * @return mixed
	 */
	public function filter_seopress_twitter_desc( $tag ) {
		return $this->seopress_tag( $tag, 'name', 'twitter:description', 'bio' );
	}

	/**
	 * SEOPress: twitter:image tag.
	 *
	 * @param mixed $tag Whole tag.
	 * @return mixed
	 */
	public function filter_seopress_twitter_thumb( $tag ) {
		return $this->seopress_tag( $tag, 'name', 'twitter:image', 'image', true );
	}

	/**
	 * Builds a replacement tag for a SEOPress filter, or returns the original.
	 *
	 * @param mixed  $tag    Original tag (third-party filter value).
	 * @param string $attr   'property' or 'name'.
	 * @param string $key    Tag key.
	 * @param string $field  Profile value to use: name, bio, type or image.
	 * @param bool   $is_url Whether the value is a URL.
	 * @return mixed
	 */
	private function seopress_tag( $tag, string $attr, string $key, string $field, bool $is_url = false ) {
		$v = $this->values();
		if ( null === $v || '' === $v[ $field ] ) {
			return $tag;
		}

		return self::meta_tag( $attr, $key, (string) $v[ $field ], $is_url );
	}

	// Context.

	/**
	 * Returns the profile values on the lib page when a supported SEO plugin is in use, else null.
	 *
	 * @return array{name: string, bio: string, image: string, type: string, noindex: bool}|null
	 */
	private function values(): ?array {
		if ( GULOLI_Social_Meta::SEO_OTHER !== GULOLI_Social_Meta::detect_seo_plugin() ) {
			return null;
		}

		$page_id = (int) GULOLI_Settings::get( 'page_id' );
		if ( $page_id <= 0 || ! is_page( $page_id ) ) {
			return null;
		}

		return self::profile_values( GULOLI_Settings::get() );
	}
}
