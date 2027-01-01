<?php
/**
 * Main plugin bootstrap class.
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

/**
 * GULOLI_Plugin class
 *
 * Singleton that bootstraps the plugin, wires hooks, and coordinates
 * the admin and frontend sub-systems.
 */
class GULOLI_Plugin {

	/**
	 * Option flag: the one-time user-level capability cleanup has run.
	 *
	 * @var string
	 */
	const OPTION_USER_CAPS_CLEANED = 'guloli_user_caps_cleaned';

	/**
	 * WordPress locales whose bundled translation file has another name.
	 *
	 * @var array<string, string>
	 */
	const BUNDLED_LOCALES = array( 'de_DE' => 'de' );

	/**
	 * Single instance.
	 *
	 * @var GULOLI_Plugin|null
	 */
	private static ?GULOLI_Plugin $instance = null;

	/**
	 * Returns (and creates on first call) the singleton instance.
	 *
	 * @return self
	 */
	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/** Constructor — registers hooks. */
	private function __construct() {
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'change_locale', array( __CLASS__, 'load_translations' ) );
	}

	/**
	 * Fires on WordPress 'init' — boots sub-systems.
	 *
	 * Also ensures the guloli_manage_settings and guloli_manage_design capabilities are present on existing
	 * installations that pre-date this feature (upgrade compatibility).
	 *
	 * @return void
	 */
	public function init(): void {
		self::load_translations( determine_locale() );

		// Grant the capability if it is missing (handles plugin upgrades).
		$changed = false;
		$role    = get_role( 'administrator' );
		if (
			$role instanceof WP_Role
			&& ( ! $role->has_cap( 'guloli_manage_settings' ) || ! $role->has_cap( 'guloli_manage_design' ) )
		) {
			self::grant_settings_capability();
			$changed = true;
		}

		// Roles added with the guloli_design_roles filter get the design cap without a re-activation.
		if ( self::grant_design_capability() ) {
			$changed = true;
		}

		if ( $changed ) {
			// The role object is updated, but the already loaded current user still
			// carries the old merged capability list. Rebuild it from the roles in
			// memory so this request sees the new caps. get_role_caps() only sets
			// the in-memory property and writes nothing; never use WP_User::add_cap()
			// here, it persists the cap into the user's own usermeta.
			$current_user = wp_get_current_user();
			if ( $current_user instanceof WP_User && $current_user->exists() ) {
				$current_user->get_role_caps();
			}
		}

		// One-time cleanup of caps that earlier builds wrote into usermeta. Admin requests only,
		// so a public page load never pays for the user query.
		if ( is_admin() && ! get_option( self::OPTION_USER_CAPS_CLEANED ) ) {
			self::cleanup_leaked_user_caps();
			update_option( self::OPTION_USER_CAPS_CLEANED, '1', false );
		}

		GULOLI_Blog::register();
		new GULOLI_Frontend();
		new GULOLI_SEO_Compat();

		if ( is_admin() ) {
			new GULOLI_Admin();
		}
	}

	/**
	 * Loads the translations: the language pack from translate.wordpress.org first,
	 * then the file bundled in languages/.
	 *
	 * WordPress uses the first loaded file that has a string, so the bundled file
	 * only fills in what the language pack lacks, or everything when no pack is
	 * installed. Also runs on 'change_locale', for switch_to_locale().
	 *
	 * @param string $locale Locale to load.
	 * @return void
	 */
	public static function load_translations( string $locale ): void {
		$domain  = 'gulo-link-in-bio';
		$bundled = self::BUNDLED_LOCALES[ $locale ] ?? $locale;

		// Before WordPress 6.5, strings that are already loaded win over the files loaded here, and core
		// may have loaded the bundled file on its own. Newer versions keep loaded files per locale.
		unload_textdomain( $domain, true );

		load_textdomain( $domain, WP_LANG_DIR . "/plugins/{$domain}-{$locale}.mo", $locale );
		load_textdomain( $domain, GULOLI_PLUGIN_DIR . "languages/{$domain}-{$bundled}.mo", $locale );
	}

	/**
	 * Runs on plugin activation.
	 * Sets default options when none exist yet and grants the settings capability.
	 *
	 * @return void
	 */
	public static function activate(): void {
		if ( false === get_option( GULOLI_Settings::OPTION_SETTINGS ) ) {
			update_option( GULOLI_Settings::OPTION_SETTINGS, GULOLI_Settings::get_defaults() );
		}

		if ( false === get_option( GULOLI_Settings::OPTION_LINKS ) ) {
			update_option( GULOLI_Settings::OPTION_LINKS, wp_json_encode( array() ) );
		}

		// WordPress caches the page template list per theme. Clear it so our
		// template appears in the dropdown immediately after activation.
		wp_cache_delete( 'page_templates-' . md5( get_theme_root() . '/' . get_stylesheet() ), 'themes' );

		self::grant_settings_capability();
	}

	/**
	 * Runs on plugin deactivation.
	 * Removes the custom capabilities from all roles and from every user that
	 * holds them directly in usermeta.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		// Every role, not only administrator and editor: a role-editor plugin may have granted the caps elsewhere.
		foreach ( wp_roles()->role_objects as $role ) {
			$role->remove_cap( 'guloli_manage_settings' );
			$role->remove_cap( 'guloli_manage_design' );
		}

		self::remove_user_caps( array( 'guloli_manage_settings', 'guloli_manage_design' ) );
	}

	/**
	 * Removes caps that earlier builds persisted into users' own usermeta.
	 *
	 * WP_User::add_cap() used to be called on the current administrator during the
	 * upgrade repair, which wrote the caps into usermeta where they outlive role
	 * changes. Administrators and editors get both caps through their role anyway, so
	 * the entries are redundant for them. guloli_manage_design had no per-user grant
	 * before 1.0.0, so it is removed from every user that holds it directly.
	 * guloli_manage_settings is kept for users that are neither administrator nor
	 * editor, because a site admin may have granted it on purpose. Runs once.
	 *
	 * @return void
	 */
	public static function cleanup_leaked_user_caps(): void {
		self::remove_user_caps( array( 'guloli_manage_design' ) );
		self::remove_user_caps( array( 'guloli_manage_settings' ), array( 'administrator', 'editor' ) );
	}

	/**
	 * Removes capabilities from the users that hold them directly in usermeta.
	 *
	 * @param string[]      $caps       Capability slugs to remove.
	 * @param string[]|null $only_roles Only touch users with one of these roles; null for all users.
	 * @return void
	 */
	private static function remove_user_caps( array $caps, ?array $only_roles = null ): void {
		global $wpdb;

		$meta_key = $wpdb->get_blog_prefix() . 'capabilities';
		foreach ( $caps as $cap ) {
			$query = new WP_User_Query(
				array(
					'meta_key'     => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Rare one-time cleanup.
					'meta_value'   => '"' . $cap . '"', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Rare one-time cleanup.
					'meta_compare' => 'LIKE',
					'fields'       => 'ID',
					'number'       => -1,
				)
			);
			foreach ( (array) $query->get_results() as $user_id ) {
				$user = new WP_User( (int) $user_id );
				if ( ! $user->exists() ) {
					continue;
				}
				if ( null !== $only_roles && ! array_intersect( $only_roles, (array) $user->roles ) ) {
					continue;
				}
				$user->remove_cap( $cap );
			}
		}
	}

	/**
	 * Grants guloli_manage_settings to administrators and editors, and
	 * guloli_manage_design (design and technical options) to the design roles.
	 *
	 * @return void
	 */
	private static function grant_settings_capability(): void {
		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( $role instanceof WP_Role ) {
				$role->add_cap( 'guloli_manage_settings' );
			}
		}

		self::grant_design_capability();
	}

	/**
	 * Grants guloli_manage_design to every design role that does not have it yet.
	 *
	 * Nothing is revoked here: a role that leaves the filter keeps the cap until
	 * deactivation or uninstall, which clean all roles.
	 *
	 * @return bool True when a role was changed.
	 */
	private static function grant_design_capability(): bool {
		$changed = false;
		foreach ( self::get_design_roles() as $role_name ) {
			$role = get_role( $role_name );
			if ( $role instanceof WP_Role && ! $role->has_cap( 'guloli_manage_design' ) ) {
				$role->add_cap( 'guloli_manage_design' );
				$changed = true;
			}
		}
		return $changed;
	}

	/**
	 * Returns the roles that get guloli_manage_design. Administrators are always included.
	 *
	 * @return string[] Role slugs.
	 */
	private static function get_design_roles(): array {
		/**
		 * Filters the roles that get the guloli_manage_design capability.
		 *
		 * Add the filter when your plugin or theme loads, so that it is in place on
		 * 'init' and on activation. A role also needs guloli_manage_settings to open
		 * the settings page. Administrators cannot be removed from the list.
		 * The grant is stored in the roles table and stays when a role leaves the
		 * list, so do not make the result depend on the current user or request.
		 *
		 * @since 1.1.0
		 *
		 * @param string[] $roles Role slugs.
		 */
		$roles = (array) apply_filters( 'guloli_design_roles', array( 'administrator' ) );
		$roles = array_filter( $roles, 'is_string' );

		return array_values( array_unique( array_merge( array( 'administrator' ), $roles ) ) );
	}
}
