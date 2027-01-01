<?php
/**
 * Admin settings page — menu, settings registration, and page render.
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GULOLI_Admin
 *
 * Manages the WordPress admin settings page under the Gulo Link-in-Bio menu.
 * Uses the Settings API for saving; renders the form HTML directly for
 * maximum control over layout and the dynamic links repeater.
 */
class GULOLI_Admin {

	/** Admin page slug used as screen ID. */
	const PAGE_SLUG = 'gulo-link-in-bio';

	/** Settings group used with settings_fields(). */
	const SETTINGS_GROUP = 'guloli_settings_group';

	/** Base URL of the documentation site (GitHub Pages, built by .github/workflows/docs-pages.yml; change it together with readme.txt if the repository moves). Linked only, never requested by the plugin. */
	const DOCS_BASE_URL = 'https://habakuk007.github.io/Gulo-link-in-bio-Wordpress-Plugin/';

	/** Documentation languages; English is the fallback. */
	const DOCS_LANGUAGES = array( 'en', 'de', 'fr', 'es', 'uk', 'zh-cn', 'zh-tw' );

	/** Constructor — registers hooks. */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . GULOLI_PLUGIN_BASENAME, array( $this, 'add_action_links' ) );

		// Let users with the plugin capability save the settings (options.php defaults to manage_options).
		add_filter( 'option_page_capability_' . self::SETTINGS_GROUP, array( $this, 'settings_capability' ) );

		// Purge page cache after settings are saved.
		add_action( 'update_option_' . GULOLI_Settings::OPTION_SETTINGS, array( $this, 'purge_page_cache' ), 10, 2 );
	}

	/**
	 * Returns the capability required to save the plugin settings.
	 *
	 * The Settings API saves through wp-admin/options.php, which checks
	 * manage_options unless this filter overrides it. Without it, Editors
	 * could open the page but never save it.
	 *
	 * @return string Capability slug.
	 */
	public function settings_capability(): string {
		return GULOLI_Settings::CAP_CONTENT;
	}

	/**
	 * Adds the plugin settings page as a top-level admin menu item.
	 *
	 * Using a top-level page (rather than a sub-page of Settings) allows editors,
	 * who do not have manage_options, to access it via the guloli_manage_settings cap.
	 *
	 * @return void
	 */
	public function add_menu(): void {
		add_menu_page(
			__( 'Gulo Link-in-Bio Settings', 'gulo-link-in-bio' ),
			__( 'Gulo Link-in-Bio', 'gulo-link-in-bio' ),
			GULOLI_Settings::CAP_CONTENT,
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-admin-links',
			81
		);
	}

	/**
	 * Registers settings with the Settings API.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			self::SETTINGS_GROUP,
			GULOLI_Settings::OPTION_SETTINGS,
			array(
				'sanitize_callback' => array( 'GULOLI_Settings', 'sanitize_settings' ),
				'default'           => GULOLI_Settings::get_defaults(),
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			GULOLI_Settings::OPTION_LINKS,
			array(
				'sanitize_callback' => array( 'GULOLI_Settings', 'sanitize_links' ),
				'default'           => wp_json_encode( array() ),
			)
		);
	}

	/**
	 * Enqueues admin assets only on the plugin settings page.
	 *
	 * @param string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook ): void {
		if ( 'toplevel_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_media();

		wp_enqueue_style(
			'guloli-admin',
			GULOLI_PLUGIN_URL . 'assets/css/admin.css',
			array( 'wp-color-picker' ),
			GULOLI_VERSION
		);

		wp_enqueue_script(
			'guloli-admin',
			GULOLI_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-color-picker', 'jquery-ui-sortable', 'wp-a11y' ),
			GULOLI_VERSION,
			true
		);

		wp_localize_script(
			'guloli-admin',
			'guloAdmin',
			array(
				'links'         => GULOLI_Settings::get_links(),
				'mediaTitle'    => __( 'Select Profile Image', 'gulo-link-in-bio' ),
				'mediaButton'   => __( 'Use this image', 'gulo-link-in-bio' ),
				'removeConfirm' => __( 'Remove this link?', 'gulo-link-in-bio' ),
				'i18n'          => array(
					'headingPlaceholder' => __( 'Heading text', 'gulo-link-in-bio' ),
					'headingLabel'       => __( 'Heading text', 'gulo-link-in-bio' ),
					'removeHeading'      => __( 'Remove heading', 'gulo-link-in-bio' ),
					'headingBadge'       => __( 'Heading', 'gulo-link-in-bio' ),
					'headingDescription' => __( 'Description (optional)', 'gulo-link-in-bio' ),
					'dragHandle'         => __( 'Drag to reorder', 'gulo-link-in-bio' ),
					'linkTitle'          => __( 'Link title', 'gulo-link-in-bio' ),
					'linkUrl'            => __( 'Link URL', 'gulo-link-in-bio' ),
					'active'             => __( 'Active', 'gulo-link-in-bio' ),
					'remove'             => __( 'Remove', 'gulo-link-in-bio' ),
					'removeLink'         => __( 'Remove link', 'gulo-link-in-bio' ),
					'socialUrl'          => __( 'Profile URL', 'gulo-link-in-bio' ),
					'socialEnabled'      => __( 'Show', 'gulo-link-in-bio' ),
					/* translators: %s: social network name */
					'socialRemove'       => __( 'Remove %s', 'gulo-link-in-bio' ),
					/* translators: %s: social network name */
					'socialAdded'        => __( '%s added to the list above.', 'gulo-link-in-bio' ),
					/* translators: %s: social network name */
					'socialMoveUp'       => __( 'Move %s up', 'gulo-link-in-bio' ),
					/* translators: %s: social network name */
					'socialMoveDown'     => __( 'Move %s down', 'gulo-link-in-bio' ),
					/* translators: 1: social network name, 2: new position in the list */
					'socialMoved'        => __( '%1$s moved to position %2$d.', 'gulo-link-in-bio' ),
					/* translators: %s: social network name */
					'socialRemoved'      => __( '%s removed.', 'gulo-link-in-bio' ),
					'untitledLink'       => __( 'Untitled link', 'gulo-link-in-bio' ),
					'untitledHeading'    => __( 'Untitled heading', 'gulo-link-in-bio' ),
					/* translators: %s: style preset name, e.g. Dark */
					'presetApplied'      => __( '%s preset applied. Nothing is saved until you click Save Settings.', 'gulo-link-in-bio' ),
				),
				'presets'       => current_user_can( GULOLI_Settings::CAP_DESIGN ) ? GULOLI_Presets::get_all() : array(),
				'social'        => array(
					'platforms' => $this->get_social_platforms_for_js(),
					'links'     => GULOLI_Settings::get( 'social_links', array() ),
				),
				'canDesign'     => current_user_can( GULOLI_Settings::CAP_DESIGN ),
				'nonce'         => wp_create_nonce( 'guloli-admin' ),
			)
		);
	}

	/**
	 * Adds a "Settings" action link on the Plugins screen.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public function add_action_links( array $links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ),
			esc_html__( 'Settings', 'gulo-link-in-bio' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Returns the URL of the user guide in the language matching a WordPress locale.
	 *
	 * German, French, Spanish and Ukrainian locales map to their guide. Chinese has two guides: zh_TW and zh_HK map to
	 * Traditional Chinese, all other Chinese locales to Simplified Chinese. Every other locale falls back to English.
	 *
	 * @param string $locale WordPress locale, e.g. de_DE_formal or en_US.
	 * @return string Documentation URL ending in a slash.
	 */
	public static function get_docs_url( string $locale ): string {
		// The first two letters are the language, so regional variants such as de_CH or de_DE_formal share one guide.
		$lang = strtolower( substr( $locale, 0, 2 ) );
		if ( 'zh' === $lang ) {
			$lang = in_array( substr( $locale, 0, 5 ), array( 'zh_TW', 'zh_HK' ), true ) ? 'zh-tw' : 'zh-cn';
		}
		if ( ! in_array( $lang, self::DOCS_LANGUAGES, true ) ) {
			$lang = 'en';
		}

		return self::DOCS_BASE_URL . 'user/' . $lang . '/';
	}

	/**
	 * Renders the admin settings page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( GULOLI_Settings::CAP_CONTENT ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gulo-link-in-bio' ) );
		}

		// Design and technical options are editable for administrators only; editors get a read-only summary.
		$can_design = current_user_can( GULOLI_Settings::CAP_DESIGN );
		$s          = GULOLI_Settings::get();
		?>
		<div class="wrap lib-admin-wrap">
			<h1><?php esc_html_e( 'Gulo Link-in-Bio', 'gulo-link-in-bio' ); ?></h1>

			<?php settings_errors(); ?>

			<p class="lib-docs-link">
				<a
					href="<?php echo esc_url( self::get_docs_url( get_user_locale() ) ); ?>"
					target="_blank"
					rel="noopener noreferrer"
					aria-label="<?php esc_attr_e( 'Documentation (opens in new tab)', 'gulo-link-in-bio' ); ?>"
				><?php esc_html_e( 'Documentation', 'gulo-link-in-bio' ); ?></a>
			</p>

			<p class="lib-shortcode-tip">
				<?php
				if ( $can_design ) {
					esc_html_e( 'Create any WordPress Page, then select it below — the plugin will serve the Gulo Link-in-Bio layout for that page automatically.', 'gulo-link-in-bio' );
				} else {
					esc_html_e( 'Edit your profile, links and social links here. Design and technical settings are managed by administrators.', 'gulo-link-in-bio' );
				}
				?>
			</p>

			<form method="post" action="options.php" novalidate>
				<?php settings_fields( self::SETTINGS_GROUP ); ?>

				<?php if ( $can_design ) : ?>
				<!-- ── Page ─────────────────────────────────────────── -->
				<div class="lib-section">
					<h2 class="lib-section-title"><?php esc_html_e( 'Gulo Link-in-Bio Page', 'gulo-link-in-bio' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="lib-page-id"><?php esc_html_e( 'Page', 'gulo-link-in-bio' ); ?></label>
							</th>
							<td>
								<?php
								wp_dropdown_pages(
									array(
										'name'             => esc_attr( GULOLI_Settings::OPTION_SETTINGS ) . '[page_id]',
										'id'               => 'lib-page-id',
										'selected'         => (int) $s['page_id'],
										'show_option_none' => esc_html__( '— Select a page —', 'gulo-link-in-bio' ),
										'option_none_value' => '0',
									)
								);
								?>
								<p class="description">
									<?php esc_html_e( 'The selected page will display the Gulo Link-in-Bio profile layout, bypassing the active theme.', 'gulo-link-in-bio' ); ?>
								</p>
							</td>
						</tr>
					</table>
				</div>
				<?php endif; ?>

				<!-- ── Profile ──────────────────────────────────────── -->
				<div class="lib-section">
					<h2 class="lib-section-title"><?php esc_html_e( 'Profile', 'gulo-link-in-bio' ); ?></h2>
					<table class="form-table" role="presentation">
						<?php if ( $can_design ) : ?>
							<?php $profile_type = GULOLI_Social_Meta::profile_type( $s ); ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Profile Type', 'gulo-link-in-bio' ); ?></th>
							<td>
								<fieldset aria-describedby="lib-profile-type-desc">
									<legend class="screen-reader-text"><?php esc_html_e( 'Profile type', 'gulo-link-in-bio' ); ?></legend>
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[profile_type]"
											value="<?php echo esc_attr( GULOLI_Settings::PROFILE_PERSON ); ?>"
											<?php checked( $profile_type, GULOLI_Settings::PROFILE_PERSON ); ?>
										/>
										<?php esc_html_e( 'Person', 'gulo-link-in-bio' ); ?>
									</label>
									&nbsp;&nbsp;
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[profile_type]"
											value="<?php echo esc_attr( GULOLI_Settings::PROFILE_ORGANIZATION ); ?>"
											<?php checked( $profile_type, GULOLI_Settings::PROFILE_ORGANIZATION ); ?>
										/>
										<?php esc_html_e( 'Organization (club, church, company, band …)', 'gulo-link-in-bio' ); ?>
									</label>
								</fieldset>
								<p class="description" id="lib-profile-type-desc">
									<?php esc_html_e( 'Tells search engines and social networks whether this page is about a person or an organization.', 'gulo-link-in-bio' ); ?>
								</p>
							</td>
						</tr>
						<?php endif; ?>
						<tr>
							<th scope="row">
								<label for="lib-profile-name"><?php esc_html_e( 'Name', 'gulo-link-in-bio' ); ?></label>
							</th>
							<td>
								<input
									type="text"
									id="lib-profile-name"
									name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[profile_name]"
									value="<?php echo esc_attr( $s['profile_name'] ); ?>"
									class="regular-text"
									autocomplete="name"
								/>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="lib-profile-bio"><?php esc_html_e( 'Bio / Tagline', 'gulo-link-in-bio' ); ?></label>
							</th>
							<td>
								<textarea
									id="lib-profile-bio"
									name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[profile_bio]"
									rows="3"
									class="large-text"
								><?php echo esc_textarea( $s['profile_bio'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="lib-profile-image"><?php esc_html_e( 'Profile Image URL', 'gulo-link-in-bio' ); ?></label>
							</th>
							<td>
								<div class="lib-image-field">
									<input
										type="url"
										id="lib-profile-image"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[profile_image]"
										value="<?php echo esc_url( $s['profile_image'] ); ?>"
										class="regular-text"
										autocomplete="off"
									/>
									<button type="button" id="lib-upload-image" class="button">
										<?php esc_html_e( 'Select Image', 'gulo-link-in-bio' ); ?>
									</button>
									<button type="button" id="lib-remove-image" class="button button-link-delete<?php echo empty( $s['profile_image'] ) ? ' hidden' : ''; ?>">
										<?php esc_html_e( 'Remove', 'gulo-link-in-bio' ); ?>
									</button>
								</div>
								<?php if ( ! empty( $s['profile_image'] ) ) : ?>
									<div class="lib-image-preview-wrap">
										<img
											id="lib-image-preview"
											src="<?php echo esc_url( $s['profile_image'] ); ?>"
											alt="<?php esc_attr_e( 'Profile image preview', 'gulo-link-in-bio' ); ?>"
											width="80"
											height="80"
										/>
									</div>
								<?php else : ?>
									<div class="lib-image-preview-wrap hidden">
										<img id="lib-image-preview" src="" alt="<?php esc_attr_e( 'Profile image preview', 'gulo-link-in-bio' ); ?>" width="80" height="80" />
									</div>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Logo link', 'gulo-link-in-bio' ); ?></th>
							<td>
								<?php
								$image_links = array(
									GULOLI_Settings::IMAGE_LINK_NONE   => __( 'No link', 'gulo-link-in-bio' ),
									GULOLI_Settings::IMAGE_LINK_HOME   => __( 'Homepage', 'gulo-link-in-bio' ),
									GULOLI_Settings::IMAGE_LINK_CUSTOM => __( 'Custom URL', 'gulo-link-in-bio' ),
								);
								?>
								<fieldset aria-describedby="lib-image-link-desc">
									<legend class="screen-reader-text"><?php esc_html_e( 'Logo link', 'gulo-link-in-bio' ); ?></legend>
									<?php foreach ( $image_links as $value => $label ) : ?>
										<label>
											<input
												type="radio"
												name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[profile_image_link]"
												value="<?php echo esc_attr( $value ); ?>"
												class="lib-image-link-radio"
												<?php checked( $s['profile_image_link'], $value ); ?>
											/>
											<?php echo esc_html( $label ); ?>
										</label>
										&nbsp;&nbsp;
									<?php endforeach; ?>
								</fieldset>
								<p id="lib-image-link-custom"<?php echo GULOLI_Settings::IMAGE_LINK_CUSTOM === $s['profile_image_link'] ? '' : ' class="hidden"'; ?>>
									<label for="lib-image-link-url" class="screen-reader-text"><?php esc_html_e( 'Logo link URL', 'gulo-link-in-bio' ); ?></label>
									<input
										type="url"
										id="lib-image-link-url"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[profile_image_link_url]"
										value="<?php echo esc_url( $s['profile_image_link_url'] ); ?>"
										class="regular-text"
										placeholder="https://example.com"
									/>
								</p>
								<p class="description" id="lib-image-link-desc">
									<?php esc_html_e( 'Makes the profile image a link that opens in the same tab. Without a profile image, nothing is linked.', 'gulo-link-in-bio' ); ?>
								</p>
							</td>
						</tr>
					</table>
				</div>

				<?php if ( $can_design ) : ?>
				<!-- ── Appearance ───────────────────────────────────── -->
				<div class="lib-section">
					<h2 class="lib-section-title"><?php esc_html_e( 'Appearance', 'gulo-link-in-bio' ); ?></h2>
					<?php $this->render_presets(); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Background', 'gulo-link-in-bio' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'Background type', 'gulo-link-in-bio' ); ?></legend>
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[background_type]"
											value="gradient"
											<?php checked( $s['background_type'], 'gradient' ); ?>
											class="lib-bg-type-radio"
										/>
										<?php esc_html_e( 'Gradient', 'gulo-link-in-bio' ); ?>
									</label>
									&nbsp;&nbsp;
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[background_type]"
											value="solid"
											<?php checked( $s['background_type'], 'solid' ); ?>
											class="lib-bg-type-radio"
										/>
										<?php esc_html_e( 'Solid color', 'gulo-link-in-bio' ); ?>
									</label>
									&nbsp;&nbsp;
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[background_type]"
											value="image"
											<?php checked( $s['background_type'], 'image' ); ?>
											class="lib-bg-type-radio"
										/>
										<?php esc_html_e( 'Image', 'gulo-link-in-bio' ); ?>
									</label>
								</fieldset>

								<div id="lib-bg-gradient" class="lib-color-group<?php echo 'gradient' === $s['background_type'] ? '' : ' hidden'; ?>">
									<label for="lib-gradient-start"><?php esc_html_e( 'Gradient Start', 'gulo-link-in-bio' ); ?></label>
									<input
										type="text"
										id="lib-gradient-start"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[gradient_start]"
										value="<?php echo esc_attr( $s['gradient_start'] ); ?>"
										class="lib-color-picker"
										data-default-color="#1a1a2e"
									/>
									<label for="lib-gradient-end"><?php esc_html_e( 'Gradient End', 'gulo-link-in-bio' ); ?></label>
									<input
										type="text"
										id="lib-gradient-end"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[gradient_end]"
										value="<?php echo esc_attr( $s['gradient_end'] ); ?>"
										class="lib-color-picker"
										data-default-color="#16213e"
									/>
								</div>

								<?php
								$bg_image_id  = (int) $s['background_image'];
								$bg_image_url = $bg_image_id > 0 ? wp_get_attachment_image_url( $bg_image_id, 'medium' ) : '';
								?>
								<div id="lib-bg-image" class="lib-color-group<?php echo 'image' === $s['background_type'] ? '' : ' hidden'; ?>">
									<input
										type="hidden"
										id="lib-bg-image-id"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[background_image]"
										value="<?php echo esc_attr( (string) $bg_image_id ); ?>"
									/>
									<button type="button" id="lib-upload-bg-image" class="button">
										<?php esc_html_e( 'Select Background Image', 'gulo-link-in-bio' ); ?>
									</button>
									<button type="button" id="lib-remove-bg-image" class="button button-link-delete<?php echo $bg_image_url ? '' : ' hidden'; ?>">
										<?php esc_html_e( 'Remove', 'gulo-link-in-bio' ); ?>
									</button>
									<div class="lib-image-preview-wrap<?php echo $bg_image_url ? '' : ' hidden'; ?>">
										<img id="lib-bg-image-preview" src="<?php echo esc_url( (string) $bg_image_url ); ?>" alt="" width="160" />
									</div>
									<p class="description">
										<?php esc_html_e( 'An overlay keeps the profile text readable. Without a valid image, the background color is used.', 'gulo-link-in-bio' ); ?>
									</p>
									<?php if ( ! GULOLI_Frontend::overlay_for( (string) $s['profile_text_color'] )['reliable'] ) : ?>
										<p class="notice notice-warning inline">
											<?php esc_html_e( 'No overlay can keep a mid-tone text color readable on every photo. Choose a lighter or darker text color.', 'gulo-link-in-bio' ); ?>
										</p>
									<?php endif; ?>
								</div>

								<div id="lib-bg-solid" class="lib-color-group<?php echo in_array( $s['background_type'], array( 'solid', 'image' ), true ) ? '' : ' hidden'; ?>">
									<label for="lib-bg-color"><?php esc_html_e( 'Background Color', 'gulo-link-in-bio' ); ?></label>
									<input
										type="text"
										id="lib-bg-color"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[background_color]"
										value="<?php echo esc_attr( $s['background_color'] ); ?>"
										class="lib-color-picker"
										data-default-color="#1a1a2e"
									/>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="lib-text-color"><?php esc_html_e( 'Profile Text Color', 'gulo-link-in-bio' ); ?></label>
							</th>
							<td>
								<input
									type="text"
									id="lib-text-color"
									name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[profile_text_color]"
									value="<?php echo esc_attr( $s['profile_text_color'] ); ?>"
									class="lib-color-picker"
									data-default-color="#ffffff"
								/>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Button Style', 'gulo-link-in-bio' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'Button style', 'gulo-link-in-bio' ); ?></legend>
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[button_style]"
											value="filled"
											<?php checked( $s['button_style'], 'filled' ); ?>
										/>
										<?php esc_html_e( 'Solid', 'gulo-link-in-bio' ); ?>
									</label>
									&nbsp;&nbsp;
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[button_style]"
											value="glass"
											<?php checked( $s['button_style'], 'glass' ); ?>
										/>
										<?php esc_html_e( 'Glass (frosted)', 'gulo-link-in-bio' ); ?>
									</label>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Heading Descriptions', 'gulo-link-in-bio' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'Alignment of heading descriptions', 'gulo-link-in-bio' ); ?></legend>
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[heading_description_align]"
											value="center"
											<?php checked( $s['heading_description_align'], 'center' ); ?>
										/>
										<?php echo esc_html_x( 'Centered', 'text alignment', 'gulo-link-in-bio' ); ?>
									</label>
									&nbsp;&nbsp;
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[heading_description_align]"
											value="left"
											<?php checked( $s['heading_description_align'], 'left' ); ?>
										/>
										<?php echo esc_html_x( 'Left', 'text alignment', 'gulo-link-in-bio' ); ?>
									</label>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Button Colors', 'gulo-link-in-bio' ); ?></th>
							<td>
								<div class="lib-color-group">
									<label for="lib-btn-bg"><?php esc_html_e( 'Button Background', 'gulo-link-in-bio' ); ?></label>
									<input
										type="text"
										id="lib-btn-bg"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[button_bg_color]"
										value="<?php echo esc_attr( $s['button_bg_color'] ); ?>"
										class="lib-color-picker"
										data-default-color="#ffffff"
									/>
									<label for="lib-btn-text"><?php esc_html_e( 'Button Text', 'gulo-link-in-bio' ); ?></label>
									<input
										type="text"
										id="lib-btn-text"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[button_text_color]"
										value="<?php echo esc_attr( $s['button_text_color'] ); ?>"
										class="lib-color-picker"
										data-default-color="#1a1a1a"
									/>
								</div>
							</td>
						</tr>
					</table>
				</div>
				<?php endif; ?>

				<!-- ── Links ────────────────────────────────────────── -->
				<div class="lib-section">
					<h2 class="lib-section-title"><?php esc_html_e( 'Links', 'gulo-link-in-bio' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Drag rows to reorder. Uncheck "Active" to hide a link or heading without deleting it.', 'gulo-link-in-bio' ); ?>
						<?php esc_html_e( 'A heading is only shown when a visible link follows it.', 'gulo-link-in-bio' ); ?>
						<?php esc_html_e( 'A heading can have a description; keep it short.', 'gulo-link-in-bio' ); ?>
						<?php esc_html_e( 'A description without heading text belongs to the heading above and is hidden if no visible link follows before the next heading.', 'gulo-link-in-bio' ); ?>
						<?php esc_html_e( 'Above the first heading, it introduces the whole list.', 'gulo-link-in-bio' ); ?>
					</p>

					<div
						id="lib-links-list"
						class="lib-links-list"
						role="list"
						aria-label="<?php esc_attr_e( 'Manage links', 'gulo-link-in-bio' ); ?>"
					>
						<!-- Populated by admin.js from libAdmin.links -->
					</div>
					<p id="lib-links-status" class="screen-reader-text" role="status" aria-live="polite"></p>

					<button type="button" id="lib-add-link" class="button button-secondary lib-add-link-btn">
						<span aria-hidden="true">+</span>
						<?php esc_html_e( 'Add Link', 'gulo-link-in-bio' ); ?>
					</button>

					<button type="button" id="lib-add-heading" class="button button-secondary lib-add-link-btn">
						<span aria-hidden="true">+</span>
						<?php esc_html_e( 'Add Heading', 'gulo-link-in-bio' ); ?>
					</button>

					<?php if ( $can_design ) : ?>
					<p class="lib-links-option">
						<label>
							<input
								type="checkbox"
								name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[links_open_new_tab]"
								value="1"
								<?php checked( ! empty( $s['links_open_new_tab'] ) ); ?>
							/>
							<?php esc_html_e( 'Open links in a new tab', 'gulo-link-in-bio' ); ?>
						</label>
					</p>
					<?php endif; ?>

					<!-- Hidden input: JS serializes link rows to JSON here before submit -->
					<input
						type="hidden"
						id="lib-links-json"
						name="<?php echo esc_attr( GULOLI_Settings::OPTION_LINKS ); ?>"
						value="<?php echo esc_attr( wp_json_encode( GULOLI_Settings::get_links() ) ); ?>"
					/>
				</div>

				<!-- ── Blog posts ───────────────────────────────────── -->
				<div class="lib-section" id="lib-blog-section">
					<h2 class="lib-section-title"><?php esc_html_e( 'Blog Posts', 'gulo-link-in-bio' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Show your latest blog posts as link buttons below the links. New posts appear automatically.', 'gulo-link-in-bio' ); ?>
					</p>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Blog section', 'gulo-link-in-bio' ); ?></th>
							<td>
								<label>
									<input
										type="checkbox"
										id="lib-blog-enabled"
										aria-controls="lib-blog-options"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[blog_enabled]"
										value="1"
										<?php checked( ! empty( $s['blog_enabled'] ) ); ?>
									/>
									<?php esc_html_e( 'Show the latest blog posts', 'gulo-link-in-bio' ); ?>
								</label>
							</td>
						</tr>
					</table>

					<div id="lib-blog-options">
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row">
									<label for="lib-blog-count"><?php esc_html_e( 'Number of posts', 'gulo-link-in-bio' ); ?></label>
								</th>
								<td>
									<input
										type="number"
										id="lib-blog-count"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[blog_count]"
										value="<?php echo esc_attr( (string) GULOLI_Blog::clamp_count( $s['blog_count'] ) ); ?>"
										min="<?php echo esc_attr( (string) GULOLI_Blog::MIN_COUNT ); ?>"
										max="<?php echo esc_attr( (string) GULOLI_Blog::MAX_COUNT ); ?>"
										class="small-text"
									/>
									<p class="description"><?php esc_html_e( 'Between 1 and 20. The newest posts come first.', 'gulo-link-in-bio' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="lib-blog-label"><?php esc_html_e( 'Section heading', 'gulo-link-in-bio' ); ?></label>
								</th>
								<td>
									<input
										type="text"
										id="lib-blog-label"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[blog_section_label]"
										placeholder="<?php echo esc_attr_x( 'Blog', 'default heading of the blog section', 'gulo-link-in-bio' ); ?>"
										value="<?php echo esc_attr( $s['blog_section_label'] ); ?>"
										class="regular-text"
									/>
								</td>
							</tr>
							<?php if ( $can_design ) : ?>
							<tr>
								<th scope="row"><?php esc_html_e( 'Post links', 'gulo-link-in-bio' ); ?></th>
								<td>
									<label>
										<input
											type="checkbox"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[blog_open_in_new_tab]"
											value="1"
											<?php checked( ! empty( $s['blog_open_in_new_tab'] ) ); ?>
										/>
										<?php esc_html_e( 'Open blog post links in a new tab', 'gulo-link-in-bio' ); ?>
									</label>
								</td>
							</tr>
							<?php endif; ?>
						</table>
					</div>
				</div>

				<!-- ── Social links ─────────────────────────────────── -->
				<?php $this->render_social_section( $s, $can_design ); ?>

				<?php if ( $can_design ) : ?>
				<!-- ── Legal ───────────────────────────────────────────── -->
				<div class="lib-section">
					<h2 class="lib-section-title"><?php esc_html_e( 'Legal', 'gulo-link-in-bio' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Optional links shown in the page footer above "Powered by". Leave blank to hide.', 'gulo-link-in-bio' ); ?>
					</p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="lib-imprint-url"><?php esc_html_e( 'Imprint URL (Impressum)', 'gulo-link-in-bio' ); ?></label>
							</th>
							<td>
								<input
									type="url"
									id="lib-imprint-url"
									name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[imprint_url]"
									value="<?php echo esc_url( $s['imprint_url'] ); ?>"
									class="regular-text"
									placeholder="https://"
									autocomplete="off"
								/>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="lib-privacy-url"><?php esc_html_e( 'Privacy Policy URL (Datenschutzerklärung)', 'gulo-link-in-bio' ); ?></label>
							</th>
							<td>
								<input
									type="url"
									id="lib-privacy-url"
									name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[privacy_url]"
									value="<?php echo esc_url( $s['privacy_url'] ); ?>"
									class="regular-text"
									placeholder="https://"
									autocomplete="off"
								/>
							</td>
						</tr>
					</table>
				</div>

				<!-- ── SEO ──────────────────────────────────────────── -->
				<div class="lib-section">
					<h2 class="lib-section-title"><?php esc_html_e( 'SEO', 'gulo-link-in-bio' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Search Engines', 'gulo-link-in-bio' ); ?></th>
							<td>
								<label>
									<input
										type="checkbox"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[seo_noindex]"
										value="1"
										<?php checked( $s['seo_noindex'] ); ?>
									/>
									<?php esc_html_e( 'Exclude this page from search engines (noindex)', 'gulo-link-in-bio' ); ?>
								</label>
								<p class="description">
									<?php esc_html_e( 'Adds a noindex tag to the page. Use this if you prefer the page not to appear in Google or Bing results.', 'gulo-link-in-bio' ); ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Performance', 'gulo-link-in-bio' ); ?></th>
							<td>
								<label>
									<input
										type="checkbox"
										name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[clean_mode]"
										value="1"
										<?php checked( $s['clean_mode'] ); ?>
									/>
									<?php esc_html_e( 'Clean mode: do not load other plugins\' and the theme\'s styles and scripts on this page', 'gulo-link-in-bio' ); ?>
								</label>
								<p class="description">
									<?php esc_html_e( 'Only this plugin\'s files and the admin bar stay. Turn this off if analytics or a consent tool stops working.', 'gulo-link-in-bio' ); ?>
								</p>
							</td>
						</tr>
					</table>
				</div>
				<?php else : ?>
					<?php $this->render_readonly_summary( $s ); ?>
				<?php endif; ?>

				<p class="submit lib-submit-row">
					<?php submit_button( __( 'Save Settings', 'gulo-link-in-bio' ), 'primary', 'submit', false ); ?>
					<?php $this->render_view_page_link( (int) $s['page_id'] ); ?>
				</p>
			</form>

			<p class="lib-donate">
				<a
					href="<?php echo esc_url( 'https://trumpkin.de/donate' ); ?>"
					target="_blank"
					rel="noopener noreferrer"
					aria-label="<?php esc_attr_e( 'Buy me a coffee (opens in new tab)', 'gulo-link-in-bio' ); ?>"
				><?php esc_html_e( 'Buy me a coffee', 'gulo-link-in-bio' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Returns the platform data the admin script needs (names and URL hints only).
	 *
	 * @return array<string, array{name: string, placeholder: string}>
	 */
	private function get_social_platforms_for_js(): array {
		$out = array();
		foreach ( GULOLI_Social::get_platforms() as $id => $platform ) {
			$out[ $id ] = array(
				'name'        => $platform['name'],
				'placeholder' => $platform['placeholder'],
			);
		}
		return $out;
	}

	/**
	 * Renders the Social Links settings section.
	 *
	 * The platform rows are built by admin.js; this prints the options, the
	 * (empty) sortable list, the grouped platform picker and the hidden field
	 * the script serializes the list into.
	 *
	 * @param array<string, mixed> $s          Settings.
	 * @param bool                 $can_design Whether the user may edit the design options.
	 * @return void
	 */
	private function render_social_section( array $s, bool $can_design ): void {
		$platforms = GULOLI_Social::get_platforms();
		$by_group  = array();
		foreach ( $platforms as $id => $platform ) {
			$by_group[ $platform['group'] ][ $id ] = $platform;
		}

		$positions = array(
			'below-profile' => __( 'Below profile photo', 'gulo-link-in-bio' ),
			'below-links'   => __( 'Below main links', 'gulo-link-in-bio' ),
		);
		$sizes     = array(
			'sm' => __( 'Small', 'gulo-link-in-bio' ),
			'md' => __( 'Medium', 'gulo-link-in-bio' ),
			'lg' => __( 'Large', 'gulo-link-in-bio' ),
		);
		$styles    = array(
			'mono'   => __( 'Monochrome (matches the text color)', 'gulo-link-in-bio' ),
			'brand'  => __( 'Brand colors', 'gulo-link-in-bio' ),
			'custom' => __( 'Custom color', 'gulo-link-in-bio' ),
		);
		?>
		<div class="lib-section" id="lib-social-section">
			<h2 class="lib-section-title"><?php esc_html_e( 'Social Links', 'gulo-link-in-bio' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Show your social profiles as a compact row of icons. Only platforms with a URL are shown.', 'gulo-link-in-bio' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Social icons', 'gulo-link-in-bio' ); ?></th>
					<td>
						<label>
							<input
								type="checkbox"
								id="lib-social-enabled"
								name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[social_enabled]"
								value="1"
								<?php checked( ! empty( $s['social_enabled'] ) ); ?>
							/>
							<?php esc_html_e( 'Show the social icon row', 'gulo-link-in-bio' ); ?>
						</label>
					</td>
				</tr>
			</table>

			<div id="lib-social-options">
				<?php if ( $can_design ) : ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Position', 'gulo-link-in-bio' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Position', 'gulo-link-in-bio' ); ?></legend>
								<?php foreach ( $positions as $value => $label ) : ?>
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[social_position]"
											value="<?php echo esc_attr( $value ); ?>"
											<?php checked( $s['social_position'], $value ); ?>
										/>
										<?php echo esc_html( $label ); ?>
									</label>
									&nbsp;&nbsp;
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Icon size', 'gulo-link-in-bio' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Icon size', 'gulo-link-in-bio' ); ?></legend>
								<?php foreach ( $sizes as $value => $label ) : ?>
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[social_icon_size]"
											value="<?php echo esc_attr( $value ); ?>"
											<?php checked( $s['social_icon_size'], $value ); ?>
										/>
										<?php echo esc_html( $label ); ?>
									</label>
									&nbsp;&nbsp;
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Icon color', 'gulo-link-in-bio' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Icon color', 'gulo-link-in-bio' ); ?></legend>
								<?php foreach ( $styles as $value => $label ) : ?>
									<label class="lib-social-style-option">
										<input
											type="radio"
											class="lib-social-style-radio"
											name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[social_icon_style]"
											value="<?php echo esc_attr( $value ); ?>"
											<?php checked( $s['social_icon_style'], $value ); ?>
										/>
										<?php echo esc_html( $label ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
							<div id="lib-social-custom-color" class="lib-color-group">
								<label for="lib-social-icon-color"><?php esc_html_e( 'Custom icon color', 'gulo-link-in-bio' ); ?></label>
								<input
									type="text"
									id="lib-social-icon-color"
									name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[social_icon_color]"
									value="<?php echo esc_attr( $s['social_icon_color'] ); ?>"
									class="lib-color-picker"
									data-default-color="#ffffff"
								/>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Links', 'gulo-link-in-bio' ); ?></th>
						<td>
							<label>
								<input
									type="checkbox"
									name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[social_open_new_tab]"
									value="1"
									<?php checked( ! empty( $s['social_open_new_tab'] ) ); ?>
								/>
								<?php esc_html_e( 'Open in a new tab', 'gulo-link-in-bio' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php endif; ?>

				<h3><?php esc_html_e( 'Your social links', 'gulo-link-in-bio' ); ?></h3>
				<p class="description">
					<?php esc_html_e( 'Drag rows to reorder the icons. Uncheck "Show" to hide an icon without deleting it. Rows without a URL are not saved.', 'gulo-link-in-bio' ); ?>
				</p>
				<div id="lib-social-list" class="lib-links-list" role="list" aria-label="<?php esc_attr_e( 'Social links', 'gulo-link-in-bio' ); ?>"></div>
				<p id="lib-social-empty" class="description hidden"><?php esc_html_e( 'No social links yet. Add a platform below.', 'gulo-link-in-bio' ); ?></p>
				<p id="lib-social-status" class="screen-reader-text" role="status" aria-live="polite"></p>

				<h3><?php esc_html_e( 'Add a platform', 'gulo-link-in-bio' ); ?></h3>
				<div class="lib-social-groups">
					<?php foreach ( GULOLI_Social::get_groups() as $group_key => $group_label ) : ?>
						<?php
						if ( empty( $by_group[ $group_key ] ) ) {
							continue;
						}
						?>
						<details class="lib-social-group">
							<summary><?php echo esc_html( $group_label ); ?></summary>
							<ul class="lib-social-picker">
								<?php foreach ( $by_group[ $group_key ] as $id => $platform ) : ?>
									<li>
										<button type="button" class="button lib-social-add" data-platform="<?php echo esc_attr( $id ); ?>">
											<svg class="lib-social-icon" aria-hidden="true" focusable="false"><use href="#si-<?php echo esc_attr( $id ); ?>"></use></svg>
											<span><?php echo esc_html( $platform['name'] ); ?></span>
										</button>
									</li>
								<?php endforeach; ?>
							</ul>
						</details>
					<?php endforeach; ?>
				</div>

				<!-- Hidden input: JS serializes the social rows to JSON here before submit. -->
				<input
					type="hidden"
					id="lib-social-json"
					name="<?php echo esc_attr( GULOLI_Settings::OPTION_SETTINGS ); ?>[social_links]"
					value="<?php echo esc_attr( wp_json_encode( $s['social_links'] ) ); ?>"
				/>
			</div>

			<?php
			// Icon sprite for the admin UI: bundled files only, built from escaped path data.
			$sprite_links = array();
			foreach ( array_keys( $platforms ) as $id ) {
				$sprite_links[] = array( 'platform' => $id );
			}
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by GULOLI_Social::build_sprite() from escaped path data.
			echo GULOLI_Social::build_sprite( $sprite_links );
			?>
		</div>
		<?php
	}

	/**
	 * Renders the style preset picker (design capability only; the caller checks it).
	 *
	 * Plain buttons: admin.js fills the form fields on click. Nothing is saved until
	 * the form is submitted, and saving runs the normal sanitizers.
	 *
	 * @return void
	 */
	private function render_presets(): void {
		?>
		<div class="lib-presets" id="lib-presets">
			<h3 id="lib-presets-title"><?php esc_html_e( 'Style presets', 'gulo-link-in-bio' ); ?></h3>
			<p class="description" id="lib-presets-desc">
				<?php
				esc_html_e(
					'Pick a preset to fill in the background, text and button settings below. You can still change every value afterwards, and nothing is saved until you click Save Settings.',
					'gulo-link-in-bio'
				);
				?>
			</p>
			<ul class="lib-preset-list" aria-labelledby="lib-presets-title" aria-describedby="lib-presets-desc">
				<?php foreach ( GULOLI_Presets::get_all() as $id => $preset ) : ?>
					<?php $v = $preset['values']; ?>
					<li>
						<button type="button" class="button lib-preset-btn" data-preset="<?php echo esc_attr( $id ); ?>">
							<svg class="lib-preset-swatch" width="56" height="36" viewBox="0 0 56 36" aria-hidden="true" focusable="false">
								<?php if ( 'solid' === $v['background_type'] ) : ?>
									<rect width="56" height="36" fill="<?php echo esc_attr( $v['background_color'] ); ?>" />
								<?php else : ?>
									<rect width="28" height="36" fill="<?php echo esc_attr( $v['gradient_start'] ); ?>" />
									<rect x="28" width="28" height="36" fill="<?php echo esc_attr( $v['gradient_end'] ); ?>" />
								<?php endif; ?>
								<?php $glass = 'glass' === $v['button_style']; ?>
								<rect
									x="8" y="13" width="40" height="10" rx="5"
									fill="<?php echo esc_attr( $v['button_bg_color'] ); ?>"
									fill-opacity="<?php echo $glass ? '0.3' : '1'; ?>"
									stroke="<?php echo esc_attr( $v['profile_text_color'] ); ?>"
									stroke-opacity="0.4"
								/>
							</svg>
							<span><?php echo esc_html( $preset['label'] ); ?></span>
						</button>
					</li>
				<?php endforeach; ?>
			</ul>
			<p id="lib-preset-status" class="lib-preset-status"></p>
		</div>
		<?php
	}

	/**
	 * Builds the grouped rows of the read-only design summary for editors.
	 *
	 * Only values that affect the page are listed: the background rows follow the
	 * background type, and the custom icon color only shows with the custom icon style.
	 * Each row has a label, a text value, and optionally a color (hex) or image URL.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return array<int, array{title: string, rows: array<int, array{label: string, value: string, color?: string, image?: string}>}>
	 */
	public static function get_summary_groups( array $s ): array {
		$yes  = __( 'Yes', 'gulo-link-in-bio' );
		$no   = __( 'No', 'gulo-link-in-bio' );
		$none = __( 'Not set', 'gulo-link-in-bio' );

		$page_title = ! empty( $s['page_id'] ) ? get_the_title( (int) $s['page_id'] ) : '';
		$profile    = GULOLI_Social_Meta::profile_type( $s );

		// ── Appearance: only the rows of the chosen background type. ──
		$backgrounds = array(
			'gradient' => __( 'Gradient', 'gulo-link-in-bio' ),
			'solid'    => __( 'Solid color', 'gulo-link-in-bio' ),
			'image'    => __( 'Image', 'gulo-link-in-bio' ),
		);
		$bg_type     = isset( $backgrounds[ $s['background_type'] ] ) ? $s['background_type'] : 'gradient';
		$appearance  = array(
			array(
				'label' => __( 'Background', 'gulo-link-in-bio' ),
				'value' => $backgrounds[ $bg_type ],
			),
		);

		if ( 'image' === $bg_type ) {
			$image_url = self::summary_background_image_url( $s );
			if ( '' !== $image_url ) {
				$image_id     = (int) $s['background_image'];
				$image_title  = get_the_title( $image_id );
				$overlay      = GULOLI_Frontend::overlay_for( (string) $s['profile_text_color'] );
				$percent      = (int) round( $overlay['alpha'] * 100 );
				$appearance[] = array(
					'label' => __( 'Background image', 'gulo-link-in-bio' ),
					'value' => '' !== $image_title ? $image_title : '#' . $image_id,
					'image' => $image_url,
				);
				$appearance[] = array(
					'label' => __( 'Overlay', 'gulo-link-in-bio' ),
					'value' => $overlay['dark']
						/* translators: %d: overlay opacity in percent. */
						? sprintf( __( 'Dark, %d%% opacity', 'gulo-link-in-bio' ), $percent )
						/* translators: %d: overlay opacity in percent. */
						: sprintf( __( 'Light, %d%% opacity', 'gulo-link-in-bio' ), $percent ),
				);
			} else {
				// No image picked yet, or the attachment is gone: the frontend then shows the color.
				$appearance[] = array(
					'label' => __( 'Background image', 'gulo-link-in-bio' ),
					'value' => (int) $s['background_image'] > 0
						? __( 'Missing: the fallback color is shown instead.', 'gulo-link-in-bio' )
						: $none,
				);
			}
			$appearance[] = array(
				'label' => __( 'Background Color (fallback)', 'gulo-link-in-bio' ),
				'value' => (string) $s['background_color'],
				'color' => (string) $s['background_color'],
			);
		} elseif ( 'solid' === $bg_type ) {
			$appearance[] = array(
				'label' => __( 'Background Color', 'gulo-link-in-bio' ),
				'value' => (string) $s['background_color'],
				'color' => (string) $s['background_color'],
			);
		} else {
			$appearance[] = array(
				'label' => __( 'Gradient Start', 'gulo-link-in-bio' ),
				'value' => (string) $s['gradient_start'],
				'color' => (string) $s['gradient_start'],
			);
			$appearance[] = array(
				'label' => __( 'Gradient End', 'gulo-link-in-bio' ),
				'value' => (string) $s['gradient_end'],
				'color' => (string) $s['gradient_end'],
			);
		}

		$appearance[] = array(
			'label' => __( 'Profile Text Color', 'gulo-link-in-bio' ),
			'value' => (string) $s['profile_text_color'],
			'color' => (string) $s['profile_text_color'],
		);
		$appearance[] = array(
			'label' => __( 'Button Style', 'gulo-link-in-bio' ),
			'value' => 'glass' === $s['button_style'] ? __( 'Glass (frosted)', 'gulo-link-in-bio' ) : __( 'Solid', 'gulo-link-in-bio' ),
		);
		$appearance[] = array(
			'label' => __( 'Heading Descriptions', 'gulo-link-in-bio' ),
			'value' => 'left' === $s['heading_description_align'] ? _x( 'Left', 'text alignment', 'gulo-link-in-bio' ) : _x( 'Centered', 'text alignment', 'gulo-link-in-bio' ),
		);
		$appearance[] = array(
			'label' => __( 'Button Background', 'gulo-link-in-bio' ),
			'value' => (string) $s['button_bg_color'],
			'color' => (string) $s['button_bg_color'],
		);
		$appearance[] = array(
			'label' => __( 'Button Text', 'gulo-link-in-bio' ),
			'value' => (string) $s['button_text_color'],
			'color' => (string) $s['button_text_color'],
		);

		// ── Social icons. ──
		$positions = array(
			'below-profile' => __( 'Below profile photo', 'gulo-link-in-bio' ),
			'below-links'   => __( 'Below main links', 'gulo-link-in-bio' ),
		);
		$sizes     = array(
			'sm' => __( 'Small', 'gulo-link-in-bio' ),
			'md' => __( 'Medium', 'gulo-link-in-bio' ),
			'lg' => __( 'Large', 'gulo-link-in-bio' ),
		);
		$styles    = array(
			'mono'   => __( 'Monochrome (matches the text color)', 'gulo-link-in-bio' ),
			'brand'  => __( 'Brand colors', 'gulo-link-in-bio' ),
			'custom' => __( 'Custom color', 'gulo-link-in-bio' ),
		);
		$social    = array(
			array(
				'label' => __( 'Position', 'gulo-link-in-bio' ),
				'value' => (string) ( $positions[ $s['social_position'] ] ?? $s['social_position'] ),
			),
			array(
				'label' => __( 'Icon size', 'gulo-link-in-bio' ),
				'value' => (string) ( $sizes[ $s['social_icon_size'] ] ?? $s['social_icon_size'] ),
			),
			array(
				'label' => __( 'Icon color', 'gulo-link-in-bio' ),
				'value' => (string) ( $styles[ $s['social_icon_style'] ] ?? $s['social_icon_style'] ),
			),
		);
		if ( 'custom' === $s['social_icon_style'] ) {
			$social[] = array(
				'label' => __( 'Custom icon color', 'gulo-link-in-bio' ),
				'value' => (string) $s['social_icon_color'],
				'color' => (string) $s['social_icon_color'],
			);
		}
		$social[] = array(
			'label' => __( 'Open social links in a new tab', 'gulo-link-in-bio' ),
			'value' => ! empty( $s['social_open_new_tab'] ) ? $yes : $no,
		);

		return array(
			array(
				'title' => __( 'Gulo Link-in-Bio Page', 'gulo-link-in-bio' ),
				'rows'  => array(
					array(
						'label' => __( 'Page', 'gulo-link-in-bio' ),
						'value' => '' !== $page_title ? $page_title : $none,
					),
					array(
						'label' => __( 'Profile Type', 'gulo-link-in-bio' ),
						'value' => GULOLI_Settings::PROFILE_ORGANIZATION === $profile
							? __( 'Organization (club, church, company, band …)', 'gulo-link-in-bio' )
							: __( 'Person', 'gulo-link-in-bio' ),
					),
				),
			),
			array(
				'title' => __( 'Appearance', 'gulo-link-in-bio' ),
				'rows'  => $appearance,
			),
			array(
				'title' => __( 'Links', 'gulo-link-in-bio' ),
				'rows'  => array(
					array(
						'label' => __( 'Open links in a new tab', 'gulo-link-in-bio' ),
						'value' => ! empty( $s['links_open_new_tab'] ) ? $yes : $no,
					),
					array(
						'label' => __( 'Open blog post links in a new tab', 'gulo-link-in-bio' ),
						'value' => ! empty( $s['blog_open_in_new_tab'] ) ? $yes : $no,
					),
				),
			),
			array(
				'title' => __( 'Social Links', 'gulo-link-in-bio' ),
				'rows'  => $social,
			),
			array(
				'title' => __( 'Legal and SEO', 'gulo-link-in-bio' ),
				'rows'  => array(
					array(
						'label' => __( 'Imprint URL (Impressum)', 'gulo-link-in-bio' ),
						'value' => '' !== $s['imprint_url'] ? (string) $s['imprint_url'] : $none,
					),
					array(
						'label' => __( 'Privacy Policy URL (Datenschutzerklärung)', 'gulo-link-in-bio' ),
						'value' => '' !== $s['privacy_url'] ? (string) $s['privacy_url'] : $none,
					),
					array(
						'label' => __( 'Exclude this page from search engines (noindex)', 'gulo-link-in-bio' ),
						'value' => ! empty( $s['seo_noindex'] ) ? $yes : $no,
					),
					array(
						'label' => __( 'Clean mode', 'gulo-link-in-bio' ),
						'value' => ! empty( $s['clean_mode'] ) ? $yes : $no,
					),
				),
			),
		);
	}

	/**
	 * Returns the URL of the background image for the summary, or '' when none is shown.
	 *
	 * Mirrors the frontend: only the image background type uses it, and a deleted
	 * attachment falls back to the background color.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return string
	 */
	private static function summary_background_image_url( array $s ): string {
		$image_id = (int) $s['background_image'];
		if ( 'image' !== $s['background_type'] || $image_id <= 0 ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $image_id, 'medium' );
		return is_string( $url ) ? $url : '';
	}

	/**
	 * Renders a small, approximate picture of the page from the design settings.
	 *
	 * SVG with presentation attributes only (no inline CSS), like the preset swatches.
	 * Decorative: every value is also listed as text next to it.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return void
	 */
	public static function render_design_preview( array $s ): void {
		$text      = (string) sanitize_hex_color( (string) $s['profile_text_color'] );
		$btn_bg    = (string) sanitize_hex_color( (string) $s['button_bg_color'] );
		$btn_text  = (string) sanitize_hex_color( (string) $s['button_text_color'] );
		$glass     = 'glass' === $s['button_style'];
		$image_url = self::summary_background_image_url( $s );
		$name      = (string) $s['profile_name'];
		if ( function_exists( 'mb_strimwidth' ) ) {
			$name = mb_strimwidth( $name, 0, 22, '…' );
		}

		// Social row: drawn below the profile or below the buttons, like on the page.
		$show_social = ! empty( $s['social_enabled'] );
		$social_top  = 'below-links' !== $s['social_position'];
		if ( 'custom' === $s['social_icon_style'] ) {
			$icon_colors = array_fill( 0, 3, (string) sanitize_hex_color( (string) $s['social_icon_color'] ) );
		} elseif ( 'brand' === $s['social_icon_style'] ) {
			$icon_colors = array( '#1877f2', '#e4405f', '#25d366' );
		} else {
			// Monochrome icons sit on the page background and use the profile text color.
			$icon_colors = array_fill( 0, 3, $text );
		}

		$buttons_y = ( $show_social && $social_top ) ? 98 : 86;
		$icons_y   = $social_top ? 89 : $buttons_y + 4 * 22 + 6;
		?>
		<svg class="lib-design-preview" width="150" height="250" viewBox="0 0 120 200" aria-hidden="true" focusable="false">
			<defs>
				<clipPath id="lib-preview-frame"><rect width="120" height="200" rx="10" /></clipPath>
				<clipPath id="lib-preview-avatar"><circle cx="60" cy="32" r="15" /></clipPath>
				<?php if ( 'gradient' === $s['background_type'] ) : ?>
					<linearGradient id="lib-preview-gradient" x1="0.33" y1="0" x2="0.67" y2="1">
						<stop offset="0" stop-color="<?php echo esc_attr( (string) sanitize_hex_color( (string) $s['gradient_start'] ) ); ?>" />
						<stop offset="1" stop-color="<?php echo esc_attr( (string) sanitize_hex_color( (string) $s['gradient_end'] ) ); ?>" />
					</linearGradient>
				<?php endif; ?>
			</defs>
			<g clip-path="url(#lib-preview-frame)">
				<?php if ( 'gradient' === $s['background_type'] ) : ?>
					<rect width="120" height="200" fill="url(#lib-preview-gradient)" />
				<?php else : ?>
					<rect width="120" height="200" fill="<?php echo esc_attr( (string) sanitize_hex_color( (string) $s['background_color'] ) ); ?>" />
				<?php endif; ?>
				<?php
				if ( '' !== $image_url ) :
					$overlay = GULOLI_Frontend::overlay_for( (string) $s['profile_text_color'] );
					?>
					<image href="<?php echo esc_url( $image_url ); ?>" width="120" height="200" preserveAspectRatio="xMidYMid slice" />
					<rect
						width="120" height="200"
						fill="<?php echo esc_attr( $overlay['dark'] ? '#000000' : '#ffffff' ); ?>"
						fill-opacity="<?php echo esc_attr( number_format( (float) $overlay['alpha'], 2, '.', '' ) ); ?>"
					/>
				<?php endif; ?>

				<?php if ( '' !== (string) $s['profile_image'] ) : ?>
					<image
						href="<?php echo esc_url( (string) $s['profile_image'] ); ?>"
						x="45" y="17" width="30" height="30"
						preserveAspectRatio="xMidYMid slice" clip-path="url(#lib-preview-avatar)"
					/>
				<?php else : ?>
					<circle cx="60" cy="32" r="15" fill="<?php echo esc_attr( $text ); ?>" fill-opacity="0.25" />
				<?php endif; ?>
				<circle cx="60" cy="32" r="15" fill="none" stroke="<?php echo esc_attr( $text ); ?>" stroke-opacity="0.5" />

				<text x="60" y="62" text-anchor="middle" font-size="8" font-weight="700" font-family="sans-serif" fill="<?php echo esc_attr( $text ); ?>"><?php echo esc_html( $name ); ?></text>
				<rect x="24" y="68" width="72" height="2.5" rx="1.25" fill="<?php echo esc_attr( $text ); ?>" fill-opacity="0.7" />
				<rect x="34" y="74" width="52" height="2.5" rx="1.25" fill="<?php echo esc_attr( $text ); ?>" fill-opacity="0.7" />

				<?php if ( $show_social ) : ?>
					<?php foreach ( $icon_colors as $i => $icon_color ) : ?>
						<?php $cx = 48 + 12 * $i; ?>
						<?php if ( 'brand' === $s['social_icon_style'] ) : ?>
							<circle cx="<?php echo esc_attr( (string) $cx ); ?>" cy="<?php echo esc_attr( (string) $icons_y ); ?>" r="4" fill="#ffffff" />
							<circle cx="<?php echo esc_attr( (string) $cx ); ?>" cy="<?php echo esc_attr( (string) $icons_y ); ?>" r="2.2" fill="<?php echo esc_attr( $icon_color ); ?>" />
						<?php else : ?>
							<circle cx="<?php echo esc_attr( (string) $cx ); ?>" cy="<?php echo esc_attr( (string) $icons_y ); ?>" r="3.5" fill="<?php echo esc_attr( $icon_color ); ?>" />
						<?php endif; ?>
					<?php endforeach; ?>
				<?php endif; ?>

				<?php for ( $i = 0; $i < 4; $i++ ) : ?>
					<?php $y = $buttons_y + 22 * $i; ?>
					<rect
						x="12" y="<?php echo esc_attr( (string) $y ); ?>" width="96" height="16" rx="8"
						fill="<?php echo esc_attr( $btn_bg ); ?>"
						fill-opacity="<?php echo esc_attr( $glass ? '0.18' : '1' ); ?>"
						<?php if ( $glass ) : ?>
						stroke="<?php echo esc_attr( $btn_bg ); ?>" stroke-opacity="0.35"
						<?php endif; ?>
					/>
					<rect x="42" y="<?php echo esc_attr( (string) ( $y + 6.75 ) ); ?>" width="36" height="2.5" rx="1.25" fill="<?php echo esc_attr( $glass ? $text : $btn_text ); ?>" />
				<?php endfor; ?>
			</g>
			<rect x="0.5" y="0.5" width="119" height="199" rx="10" fill="none" stroke="#8c8f94" />
		</svg>
		<?php
	}

	/**
	 * Renders the read-only summary of the design and technical settings for editors.
	 *
	 * An approximate preview of the page, then the values as plain text grouped like the
	 * administrator's sections (no disabled inputs, so screen readers read the values).
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return void
	 */
	private function render_readonly_summary( array $s ): void {
		?>
		<details class="lib-section lib-readonly-summary">
			<summary class="lib-section-title lib-summary-title"><?php esc_html_e( 'Design & technical settings (managed by administrators)', 'gulo-link-in-bio' ); ?></summary>
			<?php // The summary text is not a heading; this one keeps the section in the heading outline above the group <h3>s. ?>
			<h2 class="screen-reader-text"><?php esc_html_e( 'Design & technical settings (managed by administrators)', 'gulo-link-in-bio' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'These settings can only be changed by administrators. You see the current values here for reference.', 'gulo-link-in-bio' ); ?>
			</p>
			<div class="lib-summary-layout">
				<div class="lib-summary-preview">
					<?php self::render_design_preview( $s ); ?>
					<p class="description"><?php esc_html_e( 'Approximate preview. "View page" shows the real page.', 'gulo-link-in-bio' ); ?></p>
				</div>
				<div class="lib-summary-groups">
					<?php foreach ( self::get_summary_groups( $s ) as $group ) : ?>
						<h3 class="lib-summary-group-title"><?php echo esc_html( $group['title'] ); ?></h3>
						<dl class="lib-summary-list">
							<?php foreach ( $group['rows'] as $row ) : ?>
								<dt><?php echo esc_html( $row['label'] ); ?></dt>
								<dd>
									<?php if ( ! empty( $row['image'] ) ) : ?>
										<img class="lib-summary-thumb" src="<?php echo esc_url( $row['image'] ); ?>" alt="" />
									<?php endif; ?>
									<?php if ( isset( $row['color'] ) ) : ?>
										<svg class="lib-color-swatch" width="16" height="16" aria-hidden="true" focusable="false">
											<rect width="16" height="16" fill="<?php echo esc_attr( (string) sanitize_hex_color( $row['color'] ) ); ?>" />
										</svg>
									<?php endif; ?>
									<?php echo esc_html( $row['value'] ); ?>
								</dd>
							<?php endforeach; ?>
						</dl>
					<?php endforeach; ?>
				</div>
			</div>
		</details>
		<?php
	}

	/**
	 * Returns the URL of the saved link-in-bio page when visitors can view it.
	 *
	 * Only a published page gets a URL: drafts, private and trashed pages
	 * would show a 404 or a preview to the visitor.
	 *
	 * @param int $page_id Saved page ID (guloli_settings['page_id']).
	 * @return string Permalink, or an empty string when there is nothing to view.
	 */
	public static function get_view_page_url( int $page_id ): string {
		if ( $page_id <= 0 || 'publish' !== get_post_status( $page_id ) ) {
			return '';
		}

		$url = get_permalink( $page_id );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * Prints the "View page" link next to the save button, or a hint when there is no page to view.
	 *
	 * The link reflects the saved page; a page picked in the dropdown counts after saving.
	 * render_page() checks guloli_manage_settings before this runs.
	 *
	 * @param int $page_id Saved page ID (guloli_settings['page_id']).
	 * @return void
	 */
	public function render_view_page_link( int $page_id ): void {
		$url = self::get_view_page_url( $page_id );

		if ( '' !== $url ) {
			printf(
				'<a href="%1$s" class="button button-secondary lib-view-page" target="_blank" rel="noopener" aria-label="%2$s">%3$s'
					. '<span class="dashicons dashicons-external" aria-hidden="true"></span></a>',
				esc_url( $url ),
				esc_attr__( 'View page (opens in new tab)', 'gulo-link-in-bio' ),
				esc_html__( 'View page', 'gulo-link-in-bio' )
			);
			return;
		}

		$status = $page_id > 0 ? get_post_status( $page_id ) : false;

		if ( $page_id <= 0 ) {
			$hint = __( 'Select a page above and save the settings to view it.', 'gulo-link-in-bio' );
		} elseif ( false === $status || 'trash' === $status ) {
			$hint = __( 'The selected page no longer exists. Select another page and save the settings.', 'gulo-link-in-bio' );
		} else {
			$hint = __( 'Publish the selected page to view it.', 'gulo-link-in-bio' );
		}

		printf(
			'<span class="description lib-view-page-hint">%s</span>',
			esc_html( $hint )
		);
	}

	/**
	 * Purges the Gulo Link-in-Bio page from all known caching layers when settings are saved.
	 *
	 * Fires on the update_option_GULOLI_Settings action so that changes to the profile,
	 * links, colors, or designated page are visible immediately without a manual flush.
	 * Handles both old and new page IDs so that re-assigning the page also clears
	 * the previously designated one.
	 *
	 * @param mixed $old_value Previous option value (array or false when not yet set).
	 * @param mixed $new_value New option value (array).
	 * @return void
	 */
	public function purge_page_cache( $old_value, $new_value ): void {
		$ids = array_unique(
			array_filter(
				array(
					isset( $old_value['page_id'] ) ? (int) $old_value['page_id'] : 0,
					isset( $new_value['page_id'] ) ? (int) $new_value['page_id'] : 0,
				)
			)
		);

		foreach ( $ids as $page_id ) {
			$this->purge_single_page( $page_id );
		}
	}

	/**
	 * Clears all known caching layers for a single WordPress page.
	 *
	 * Covers: WordPress object cache, WP Super Cache, WP Rocket, W3 Total Cache,
	 * WP Fastest Cache, LiteSpeed Cache, and Cache Enabler.
	 *
	 * @param int $page_id WordPress post/page ID.
	 * @return void
	 */
	private function purge_single_page( int $page_id ): void {
		// WordPress core object cache.
		clean_post_cache( $page_id );

		// WP Super Cache.
		if ( function_exists( 'wpsc_delete_post_cache' ) ) {
			wpsc_delete_post_cache( $page_id );
		}

		// WP Rocket.
		if ( function_exists( 'rocket_clean_post' ) ) {
			rocket_clean_post( $page_id );
		}

		// W3 Total Cache.
		if ( function_exists( 'w3tc_flush_post' ) ) {
			w3tc_flush_post( $page_id );
		}

		// WP Fastest Cache.
		if ( function_exists( 'wpfc_clear_post_cache_by_id' ) ) {
			wpfc_clear_post_cache_by_id( $page_id );
		}

		// LiteSpeed Cache (event-driven API).
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		do_action( 'litespeed_purge_post', $page_id );

		// Cache Enabler.
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		do_action( 'cache_enabler_clear_page_cache_by_post', $page_id );
	}
}
