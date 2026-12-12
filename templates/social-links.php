<?php
/**
 * Social icon row partial.
 *
 * Included from templates/display.php, which sets:
 *   $guloli_settings      array  Plugin settings.
 *   $guloli_social_links  array  Visible social links [{platform, url, name, color}].
 *
 * The icons reference the inline sprite printed in wp_footer (#si-<platform>).
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

$guloli_new_tab = ! empty( $guloli_settings['social_open_new_tab'] );
?>
<section
	class="lib-social lib-social-<?php echo esc_attr( $guloli_settings['social_icon_size'] ); ?> lib-social-<?php echo esc_attr( $guloli_settings['social_icon_style'] ); ?>"
	aria-label="<?php esc_attr_e( 'Social media profiles', 'gulo-link-in-bio' ); ?>"
>
	<ul class="lib-social-list" role="list">
		<?php foreach ( $guloli_social_links as $guloli_social ) : ?>
			<li class="lib-social-item">
				<a
					class="lib-social-link lib-social-link--<?php echo esc_attr( $guloli_social['platform'] ); ?>"
					href="<?php echo esc_url( $guloli_social['url'], array( 'http', 'https', 'mailto' ) ); ?>"
					<?php if ( $guloli_new_tab ) : ?>
						target="_blank"
						rel="noopener noreferrer"
					<?php else : ?>
						rel="me noopener"
					<?php endif; ?>
					aria-label="
					<?php
					if ( $guloli_new_tab ) {
						printf(
							/* translators: %s: social network name */
							esc_attr__( '%s (opens in new tab)', 'gulo-link-in-bio' ),
							esc_attr( $guloli_social['name'] )
						);
					} else {
						echo esc_attr( $guloli_social['name'] );
					}
					?>
					"
				>
					<svg class="lib-social-icon-svg" aria-hidden="true" focusable="false">
						<use href="#si-<?php echo esc_attr( $guloli_social['platform'] ); ?>"></use>
					</svg>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
