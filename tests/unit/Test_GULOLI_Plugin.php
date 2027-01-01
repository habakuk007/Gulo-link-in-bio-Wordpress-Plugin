<?php
/**
 * Unit tests for GULOLI_Plugin (upgrade repair, user-cap cleanup, deactivation).
 *
 * @package GuloLinkInBio
 */

use Brain\Monkey;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * Test_GULOLI_Plugin class
 */
final class Test_GULOLI_Plugin extends TestCase {

	/**
	 * Sets up Brain\Monkey and resets the stubs.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		WP_User::$calls         = array();
		WP_User::$roles_by_id   = array();
		WP_User_Query::$results = array();
		WP_User_Query::$queries = array();

		global $wpdb;
		$wpdb = new class() {
			/**
			 * Table prefix of the current blog.
			 *
			 * @return string
			 */
			public function get_blog_prefix() {
				return 'wp_';
			}
		};
	}

	/**
	 * Tears down Brain\Monkey.
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Builds the plugin without running the constructor hooks.
	 *
	 * @return GULOLI_Plugin
	 */
	private function plugin(): GULOLI_Plugin {
		return ( new ReflectionClass( GULOLI_Plugin::class ) )->newInstanceWithoutConstructor();
	}

	/**
	 * Stubs init()'s collaborators that are irrelevant here.
	 *
	 * @param bool $admin Whether the request is an admin request.
	 */
	private function stub_boot( bool $admin = false ): void {
		Functions\when( 'is_admin' )->justReturn( $admin );
		Functions\when( 'determine_locale' )->justReturn( 'en_US' );
		Functions\when( 'unload_textdomain' )->justReturn( true );
		Functions\when( 'load_textdomain' )->justReturn( false );
		Functions\when( 'wp_get_current_user' )->alias(
			static function () {
				return new WP_User( 7 );
			}
		);
		if ( ! class_exists( 'GULOLI_Frontend' ) ) {
			eval( 'class GULOLI_Frontend {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test stub.
		}
	}

	/**
	 * Missing role cap: the current user's caps are rebuilt in memory, add_cap is never called.
	 */
	public function test_init_repair_refreshes_in_memory_without_add_cap(): void {
		$role = new WP_Role();
		Functions\when( 'get_role' )->justReturn( $role );
		Functions\when( 'get_option' )->justReturn( '1' ); // Cleanup flag already set.
		$this->stub_boot();
		$this->stubClasses();

		$this->plugin()->init();

		$this->assertTrue( $role->has_cap( 'guloli_manage_settings' ) );
		$this->assertTrue( $role->has_cap( 'guloli_manage_design' ) );
		$this->assertContains( 'get_role_caps:7', WP_User::$calls );
		foreach ( WP_User::$calls as $call ) {
			$this->assertStringStartsNotWith( 'add_cap', $call );
		}
	}

	/**
	 * Caps present on the role: no repair, no refresh.
	 */
	public function test_init_without_missing_cap_does_not_touch_the_user(): void {
		$role = new WP_Role();
		$role->add_cap( 'guloli_manage_settings' );
		$role->add_cap( 'guloli_manage_design' );
		Functions\when( 'get_role' )->justReturn( $role );
		Functions\when( 'get_option' )->justReturn( '1' );
		$this->stub_boot();
		$this->stubClasses();

		$this->plugin()->init();

		$this->assertSame( array(), WP_User::$calls );
	}

	/**
	 * The one-time cleanup runs when the flag is unset and stores the flag.
	 */
	public function test_init_runs_cleanup_once_and_sets_flag(): void {
		$role = new WP_Role();
		$role->add_cap( 'guloli_manage_settings' );
		$role->add_cap( 'guloli_manage_design' );
		Functions\when( 'get_role' )->justReturn( $role );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\expect( 'update_option' )->once()->with( GULOLI_Plugin::OPTION_USER_CAPS_CLEANED, '1', false );
		$this->stub_boot( true );
		$this->stubClasses();

		$this->plugin()->init();

		$this->assertCount( 2, WP_User_Query::$queries );
	}

	/**
	 * Frontend requests never run the cleanup.
	 */
	public function test_init_skips_cleanup_on_frontend(): void {
		$role = new WP_Role();
		$role->add_cap( 'guloli_manage_settings' );
		$role->add_cap( 'guloli_manage_design' );
		Functions\when( 'get_role' )->justReturn( $role );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\expect( 'update_option' )->never();
		$this->stub_boot( false );
		$this->stubClasses();

		$this->plugin()->init();

		$this->assertSame( array(), WP_User_Query::$queries );
	}

	/**
	 * Cleanup: design cap goes from everyone; settings cap only from admins and editors.
	 */
	public function test_cleanup_policy(): void {
		WP_User::$roles_by_id                             = array(
			1 => array( 'administrator' ),
			2 => array( 'editor' ),
			3 => array( 'subscriber' ),
		);
		WP_User_Query::$results['guloli_manage_design']   = array( 1, 2, 3 );
		WP_User_Query::$results['guloli_manage_settings'] = array( 1, 2, 3 );

		GULOLI_Plugin::cleanup_leaked_user_caps();

		$this->assertSame(
			array(
				'remove_cap:1:guloli_manage_design',
				'remove_cap:2:guloli_manage_design',
				'remove_cap:3:guloli_manage_design',
				'remove_cap:1:guloli_manage_settings',
				'remove_cap:2:guloli_manage_settings',
			),
			WP_User::$calls
		);
		$this->assertSame( 'wp_capabilities', WP_User_Query::$queries[0]['meta_key'] );
	}

	/**
	 * Deactivate: roles and every user holding a cap directly are cleaned.
	 */
	public function test_deactivate_removes_caps_from_roles_and_all_users(): void {
		$admin  = new WP_Role();
		$editor = new WP_Role();
		$admin->add_cap( 'guloli_manage_settings' );
		$admin->add_cap( 'guloli_manage_design' );
		$editor->add_cap( 'guloli_manage_settings' );
		$author = new WP_Role();
		$author->add_cap( 'guloli_manage_design' );
		Functions\when( 'wp_roles' )->justReturn(
			(object) array(
				'role_objects' => array(
					'administrator' => $admin,
					'editor'        => $editor,
					'author'        => $author,
				),
			)
		);
		WP_User::$roles_by_id                             = array( 3 => array( 'subscriber' ) );
		WP_User_Query::$results['guloli_manage_settings'] = array( 3 );

		GULOLI_Plugin::deactivate();

		$this->assertFalse( $admin->has_cap( 'guloli_manage_design' ) );
		$this->assertFalse( $editor->has_cap( 'guloli_manage_settings' ) );
		$this->assertFalse( $author->has_cap( 'guloli_manage_design' ) );
		$this->assertSame( array( 'remove_cap:3:guloli_manage_settings' ), WP_User::$calls );
	}

	/**
	 * Stubs get_role() with one empty role per name; unknown names return null.
	 *
	 * @return array<string,WP_Role>
	 */
	private function stub_roles(): array {
		$roles = array(
			'administrator' => new WP_Role(),
			'editor'        => new WP_Role(),
			'author'        => new WP_Role(),
		);
		Functions\when( 'get_role' )->alias(
			static function ( $name ) use ( $roles ) {
				return $roles[ $name ] ?? null;
			}
		);
		return $roles;
	}

	/**
	 * Stubs what activate() needs besides the roles.
	 */
	private function stub_activation(): void {
		Functions\when( 'get_option' )->justReturn( '1' ); // Options already exist.
		Functions\when( 'get_theme_root' )->justReturn( '/themes' );
		Functions\when( 'get_stylesheet' )->justReturn( 'theme' );
		Functions\when( 'wp_cache_delete' )->justReturn( true );
	}

	/**
	 * Without the filter, only administrators get the design cap on activation.
	 */
	public function test_activate_grants_design_cap_to_administrators_by_default(): void {
		$roles = $this->stub_roles();
		$this->stub_activation();

		GULOLI_Plugin::activate();

		$this->assertTrue( $roles['administrator']->has_cap( 'guloli_manage_design' ) );
		$this->assertFalse( $roles['editor']->has_cap( 'guloli_manage_design' ) );
		$this->assertFalse( $roles['author']->has_cap( 'guloli_manage_design' ) );
		$this->assertTrue( $roles['editor']->has_cap( 'guloli_manage_settings' ) );
	}

	/**
	 * Filtered roles get the design cap on activation; unknown and non-string entries are ignored.
	 */
	public function test_activate_grants_design_cap_to_filtered_roles(): void {
		$roles = $this->stub_roles();
		$this->stub_activation();
		Filters\expectApplied( 'guloli_design_roles' )
			->with( array( 'administrator' ) )
			->andReturn( array( 'editor', 'missing', 42 ) );

		GULOLI_Plugin::activate();

		$this->assertTrue( $roles['administrator']->has_cap( 'guloli_manage_design' ) );
		$this->assertTrue( $roles['editor']->has_cap( 'guloli_manage_design' ) );
		$this->assertFalse( $roles['author']->has_cap( 'guloli_manage_design' ) );
		$this->assertFalse( $roles['author']->has_cap( 'guloli_manage_settings' ) );
	}

	/**
	 * A role added by the filter after activation is granted on init, without
	 * giving guloli_manage_settings back to a role it was taken from.
	 */
	public function test_init_grants_design_cap_to_filtered_role(): void {
		$roles = $this->stub_roles();
		$roles['administrator']->add_cap( 'guloli_manage_settings' );
		$roles['administrator']->add_cap( 'guloli_manage_design' );
		Functions\when( 'get_option' )->justReturn( '1' );
		$this->stub_boot();
		$this->stubClasses();
		Filters\expectApplied( 'guloli_design_roles' )->andReturn( array( 'administrator', 'editor' ) );

		$this->plugin()->init();

		$this->assertTrue( $roles['editor']->has_cap( 'guloli_manage_design' ) );
		$this->assertFalse( $roles['editor']->has_cap( 'guloli_manage_settings' ) );
		$this->assertSame( array( 'get_role_caps:7' ), WP_User::$calls );
	}

	/**
	 * The language pack is loaded before the bundled file, after a clean start.
	 *
	 * @dataProvider provide_locales
	 *
	 * @param string $locale  WordPress locale.
	 * @param string $bundled Locale part of the bundled file name.
	 */
	public function test_language_pack_is_loaded_before_the_bundled_file( string $locale, string $bundled ): void {
		$calls = array();
		Functions\when( 'unload_textdomain' )->alias(
			static function ( $domain, $reloadable ) use ( &$calls ) {
				$calls[] = array( 'unload', $domain, $reloadable );
				return true;
			}
		);
		Functions\when( 'load_textdomain' )->alias(
			static function ( $domain, $file, $locale ) use ( &$calls ) {
				$calls[] = array( $domain, $file, $locale );
				return true;
			}
		);

		GULOLI_Plugin::load_translations( $locale );

		$this->assertSame(
			array(
				array( 'unload', 'gulo-link-in-bio', true ),
				array( 'gulo-link-in-bio', "/lang/plugins/gulo-link-in-bio-{$locale}.mo", $locale ),
				array( 'gulo-link-in-bio', "/plugin/languages/gulo-link-in-bio-{$bundled}.mo", $locale ),
			),
			$calls
		);
		$this->assertFileExists( dirname( __DIR__, 2 ) . "/languages/gulo-link-in-bio-{$bundled}.mo" );
	}

	/**
	 * The constructor hooks the loader to locale switches.
	 */
	public function test_constructor_reloads_translations_on_change_locale(): void {
		$create = Closure::bind(
			static function () {
				return new GULOLI_Plugin();
			},
			null,
			GULOLI_Plugin::class
		);
		$create();

		$this->assertSame( 10, has_action( 'change_locale', array( GULOLI_Plugin::class, 'load_translations' ) ) );
	}

	/**
	 * The translations of the current locale are loaded on init.
	 */
	public function test_init_loads_translations_of_the_current_locale(): void {
		$this->stub_roles();
		Functions\when( 'get_option' )->justReturn( '1' );
		$this->stub_boot();
		$this->stubClasses();
		Functions\when( 'determine_locale' )->justReturn( 'fr_FR' );
		$locales = array();
		Functions\when( 'load_textdomain' )->alias(
			static function ( $domain, $file, $locale ) use ( &$locales ) {
				$locales[] = $locale;
				return true;
			}
		);

		$this->plugin()->init();

		$this->assertSame( array( 'fr_FR', 'fr_FR' ), $locales );
	}

	/**
	 * Locales and the bundled file they use.
	 *
	 * @return array<string, string[]>
	 */
	public static function provide_locales(): array {
		return array(
			'German, file has another name' => array( 'de_DE', 'de' ),
			'German formal'                 => array( 'de_DE_formal', 'de_DE_formal' ),
			'French'                        => array( 'fr_FR', 'fr_FR' ),
		);
	}

	/**
	 * Defines empty stand-ins for the classes init() instantiates.
	 */
	private function stubClasses(): void {
		foreach ( array( 'GULOLI_Admin' ) as $name ) {
			if ( ! class_exists( $name ) ) {
				eval( "class {$name} {}" ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test stub.
			}
		}
		Functions\when( 'add_action' )->justReturn( true );
	}
}
