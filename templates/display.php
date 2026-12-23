<?php
/**
 * Frontend display partial — profile, links, and footer.
 *
 * Included from templates/page-simple-bio-links.php, which sets:
 *   $guloli_settings   array   Plugin settings (profile, colors, etc.)
 *   $guloli_links      array   All link items [{type, title, url, active}] (type: link|heading; headings may have a description)
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

// Active items only; headings without a visible link below them are dropped.
$guloli_items        = GULOLI_Settings::get_visible_items( $guloli_links );
$guloli_active_links = array_filter( $guloli_items, static fn( array $guloli_link ) => GULOLI_Settings::TYPE_HEADING !== ( $guloli_link['type'] ?? '' ) );

// Social icon row: empty when disabled or no platform is filled in.
$guloli_social_links    = GULOLI_Social::get_visible_links( $guloli_settings );
$guloli_social_position = 'below-links' === ( $guloli_settings['social_position'] ?? '' ) ? 'below-links' : 'below-profile';

// Link buttons open in a new tab unless the setting is switched off (default on).
$guloli_links_new_tab = (bool) ( $guloli_settings['links_open_new_tab'] ?? true );

// Blog section: the newest posts, only when enabled; nothing is rendered when there are none.
$guloli_blog_posts = ! empty( $guloli_settings['blog_enabled'] )
	? GULOLI_Blog::get_posts( (int) ( $guloli_settings['blog_count'] ?? 5 ) )
	: array();
$guloli_blog_label = trim( (string) ( $guloli_settings['blog_section_label'] ?? '' ) );
if ( '' === $guloli_blog_label ) {
	$guloli_blog_label = __( 'Blog', 'gulo-link-in-bio' );
}
$guloli_blog_new_tab = ! empty( $guloli_settings['blog_open_in_new_tab'] );

// CSS class added to container when glass button style is selected.
$guloli_container_class = 'glass' === $guloli_settings['button_style'] ? ' lib-btn-glass' : '';
if ( 'left' === ( $guloli_settings['heading_description_align'] ?? '' ) ) {
	$guloli_container_class .= ' lib-desc-left';
}
?>
<div class="lib-container<?php echo esc_attr( $guloli_container_class ); ?>">

	<!-- Skip navigation for keyboard and assistive-technology users -->
	<?php if ( ! empty( $guloli_active_links ) ) : ?>
		<a class="lib-skip-link" href="#lib-links">
			<?php esc_html_e( 'Skip to links', 'gulo-link-in-bio' ); ?>
		</a>
	<?php endif; ?>

	<?php // Main landmark: profile, social row and links (inner markup not re-indented); the footer stays outside. ?>
	<main class="lib-main">

	<!-- ── Profile ────────────────────────────────────────────── -->
	<section class="lib-profile" aria-label="<?php esc_attr_e( 'Profile', 'gulo-link-in-bio' ); ?>">

		<?php if ( ! empty( $guloli_settings['profile_image'] ) ) : ?>
			<?php
			// Alt text comes from the Media Library attachment; empty (decorative) when none is set.
			$guloli_avatar_id  = attachment_url_to_postid( $guloli_settings['profile_image'] );
			$guloli_avatar_alt = $guloli_avatar_id ? (string) get_post_meta( $guloli_avatar_id, '_wp_attachment_image_alt', true ) : '';

			// AMP rejects <img> (and loading/decoding); use <amp-img> when an AMP plugin serves this request.
			$guloli_is_amp = function_exists( 'amp_is_request' )
				? amp_is_request()
				: ( function_exists( 'is_amp_endpoint' ) && is_amp_endpoint() );

			/*
			 * Media Library image: let WordPress pick a ~192 px size (2x of the 96 px
			 * slot) with srcset/sizes and the attachment alt. Empty for external URLs
			 * or non-image attachments, which keep the plain <img> below.
			 */
			$guloli_avatar_html = '';
			if ( ! $guloli_is_amp && $guloli_avatar_id ) {
				$guloli_avatar_html = wp_get_attachment_image(
					$guloli_avatar_id,
					array( 192, 192 ),
					false,
					array(
						'sizes'         => '(min-width: 640px) 120px, 96px',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'decoding'      => 'async',
					)
				);
			}

			// Optional logo link; always the same tab, independent of links_open_new_tab.
			$guloli_avatar_link = GULOLI_Settings::get_profile_image_link( $guloli_settings );
			?>
			<div class="lib-avatar">
				<?php if ( $guloli_avatar_link ) : ?>
					<a
						href="<?php echo esc_url( $guloli_avatar_link['url'] ); ?>"
						class="lib-avatar-link"
						aria-label="<?php echo esc_attr( $guloli_avatar_link['label'] ); ?>"
					>
				<?php endif; ?>
				<?php if ( $guloli_is_amp ) : ?>
					<amp-img
						src="<?php echo esc_url( $guloli_settings['profile_image'] ); ?>"
						alt="<?php echo esc_attr( $guloli_avatar_alt ); ?>"
						width="96"
						height="96"
						layout="fixed"
						object-fit="cover"
					></amp-img>
				<?php elseif ( $guloli_avatar_html ) : ?>
					<?php echo $guloli_avatar_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup built and escaped by wp_get_attachment_image(). ?>
				<?php else : ?>
					<img
						src="<?php echo esc_url( $guloli_settings['profile_image'] ); ?>"
						alt="<?php echo esc_attr( $guloli_avatar_alt ); ?>"
						width="96"
						height="96"
						loading="eager"
						decoding="async"
						fetchpriority="high"
					/>
				<?php endif; ?>
				<?php if ( $guloli_avatar_link ) : ?>
					</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $guloli_settings['profile_name'] ) ) : ?>
			<h1 class="lib-name">
				<?php echo esc_html( $guloli_settings['profile_name'] ); ?>
			</h1>
		<?php endif; ?>

		<?php if ( ! empty( $guloli_settings['profile_bio'] ) ) : ?>
			<p class="lib-bio">
				<?php echo esc_html( $guloli_settings['profile_bio'] ); ?>
			</p>
		<?php endif; ?>

	</section>

	<?php if ( ! empty( $guloli_social_links ) && 'below-profile' === $guloli_social_position ) : ?>
		<?php require __DIR__ . '/social-links.php'; ?>
	<?php endif; ?>

	<!-- ── Links ──────────────────────────────────────────────── -->
	<?php if ( ! empty( $guloli_active_links ) ) : ?>
		<nav
			class="lib-links"
			id="lib-links"
			aria-label="<?php esc_attr_e( 'Profile links', 'gulo-link-in-bio' ); ?>"
			tabindex="-1"
		>
			<ul class="lib-links-list" role="list">
				<?php
				$guloli_index = 0;
				foreach ( $guloli_items as $guloli_link ) :
					if ( GULOLI_Settings::TYPE_HEADING === ( $guloli_link['type'] ?? '' ) ) :
						$guloli_heading     = (string) ( $guloli_link['title'] ?? '' );
						$guloli_description = (string) ( $guloli_link['description'] ?? '' );
						?>
						<li
							class="lib-heading-item<?php echo '' === $guloli_heading ? ' lib-heading-item-text' : ''; ?>"
							role="listitem"
							style="--lib-item-index:<?php echo esc_attr( (string) $guloli_index ); ?>"
						>
							<?php if ( '' !== $guloli_heading ) : ?>
							<h2 class="lib-heading"><?php echo esc_html( $guloli_heading ); ?></h2>
							<?php endif; ?>
							<?php if ( '' !== $guloli_description ) : ?>
							<p class="lib-heading-description"><?php echo esc_html( $guloli_description ); ?></p>
							<?php endif; ?>
						</li>
						<?php
						++$guloli_index;
						continue;
					endif;
					?>
					<li
						class="lib-link-item"
						role="listitem"
						style="--lib-item-index:<?php echo esc_attr( (string) $guloli_index ); ?>"
					>
						<a
							href="<?php echo esc_url( $guloli_link['url'] ); ?>"
							class="lib-link-btn"
							<?php if ( $guloli_links_new_tab ) : ?>
							target="_blank"
							rel="noopener noreferrer"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %s: link title */ __( '%s (opens in new tab)', 'gulo-link-in-bio' ), $guloli_link['title'] ) ); ?>"
							<?php endif; ?>
						>
							<span class="lib-link-title"><?php echo esc_html( $guloli_link['title'] ); ?></span>
							<span class="lib-link-arrow" aria-hidden="true">
								<svg
									xmlns="http://www.w3.org/2000/svg"
									viewBox="0 0 24 24"
									fill="none"
									stroke="currentColor"
									stroke-width="2"
									stroke-linecap="round"
									stroke-linejoin="round"
									width="14"
									height="14"
									focusable="false"
								>
									<path d="M7 17L17 7M17 7H7M17 7v10"/>
								</svg>
							</span>
						</a>
					</li>
					<?php
					++$guloli_index;
				endforeach;
				?>
			</ul>
		</nav>
	<?php endif; ?>

	<!-- ── Blog ───────────────────────────────────────────────── -->
	<?php if ( ! empty( $guloli_blog_posts ) ) : ?>
		<section class="lib-blog" aria-labelledby="lib-blog-heading">
			<h2 class="lib-blog-heading" id="lib-blog-heading"><?php echo esc_html( $guloli_blog_label ); ?></h2>
			<nav aria-label="<?php esc_attr_e( 'Blog posts', 'gulo-link-in-bio' ); ?>">
				<ul class="lib-links-list" role="list">
					<?php foreach ( $guloli_blog_posts as $guloli_blog_index => $guloli_blog_post ) : ?>
						<li
							class="lib-link-item"
							role="listitem"
							style="--lib-item-index:<?php echo esc_attr( (string) ( count( $guloli_items ) + $guloli_blog_index ) ); ?>"
						>
							<a
								href="<?php echo esc_url( $guloli_blog_post['url'] ); ?>"
								class="lib-link-btn"
								<?php if ( $guloli_blog_new_tab ) : ?>
								target="_blank"
								rel="noopener noreferrer"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: blog post title */ __( '%s (opens in new tab)', 'gulo-link-in-bio' ), $guloli_blog_post['title'] ) ); ?>"
								<?php endif; ?>
							>
								<span class="lib-link-title"><?php echo esc_html( $guloli_blog_post['title'] ); ?></span>
								<span class="lib-link-arrow" aria-hidden="true">
									<svg
										xmlns="http://www.w3.org/2000/svg"
										viewBox="0 0 24 24"
										fill="none"
										stroke="currentColor"
										stroke-width="2"
										stroke-linecap="round"
										stroke-linejoin="round"
										width="14"
										height="14"
										focusable="false"
									>
										<path d="M7 17L17 7M17 7H7M17 7v10"/>
									</svg>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $guloli_social_links ) && 'below-links' === $guloli_social_position ) : ?>
		<?php require __DIR__ . '/social-links.php'; ?>
	<?php endif; ?>

	</main>

	<!-- ── Footer ─────────────────────────────────────────────── -->
	<footer class="lib-footer">

		<?php if ( ! empty( $guloli_settings['imprint_url'] ) || ! empty( $guloli_settings['privacy_url'] ) ) : ?>
			<p class="lib-footer-text lib-footer-legal">
				<?php if ( ! empty( $guloli_settings['imprint_url'] ) ) : ?>
					<a
						href="<?php echo esc_url( $guloli_settings['imprint_url'] ); ?>"
						class="lib-footer-link"
					><?php esc_html_e( 'Imprint', 'gulo-link-in-bio' ); ?></a>
				<?php endif; ?>
				<?php if ( ! empty( $guloli_settings['imprint_url'] ) && ! empty( $guloli_settings['privacy_url'] ) ) : ?>
					<span aria-hidden="true"> · </span>
				<?php endif; ?>
				<?php if ( ! empty( $guloli_settings['privacy_url'] ) ) : ?>
					<a
						href="<?php echo esc_url( $guloli_settings['privacy_url'] ); ?>"
						class="lib-footer-link"
					><?php esc_html_e( 'Privacy Policy', 'gulo-link-in-bio' ); ?></a>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<p class="lib-footer-text">
			<?php
			printf(
				/* translators: %s: site name as a link */
				esc_html__( 'Powered by %s', 'gulo-link-in-bio' ),
				sprintf(
					'<a href="%s" class="lib-footer-link">%s</a>',
					esc_url( home_url( '/' ) ),
					esc_html( get_bloginfo( 'name' ) )
				)
			);
			?>
		</p>

	</footer>

</div>
