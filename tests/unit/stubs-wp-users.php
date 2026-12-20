<?php
// phpcs:ignoreFile -- Minimal WordPress class stand-ins for unit tests.
/**
 * Stand-ins for WP_Role, WP_User and WP_User_Query used by Test_GULOLI_Plugin.
 *
 * @package GuloLinkInBio
 */

if ( ! class_exists( 'WP_Role', false ) ) {
	/** Minimal WP_Role stand-in. */
	class WP_Role { // phpcs:ignore
		/** @var string[] */
		public $caps = array();
		/** @param string $cap Capability. */
		public function has_cap( $cap ) {
			return isset( $this->caps[ $cap ] );
		}
		/** @param string $cap Capability. */
		public function add_cap( $cap ) {
			$this->caps[ $cap ] = true;
		}
		/** @param string $cap Capability. */
		public function remove_cap( $cap ) {
			unset( $this->caps[ $cap ] );
		}
	}
}

if ( ! class_exists( 'WP_User', false ) ) {
	/** Minimal WP_User stand-in that records calls. */
	class WP_User { // phpcs:ignore
		/** @var array<int,array> Role list per user ID, set by the tests. */
		public static $roles_by_id = array();
		/** @var string[] Calls recorded as "method:arg". */
		public static $calls = array();
		/** @var int */
		public $ID = 0;
		/** @var string[] */
		public $roles = array();
		/** @param int $id User ID. */
		public function __construct( $id = 0 ) {
			$this->ID    = $id;
			$this->roles = self::$roles_by_id[ $id ] ?? array();
		}
		public function exists() {
			return $this->ID > 0;
		}
		public function get_role_caps() {
			self::$calls[] = 'get_role_caps:' . $this->ID;
		}
		/** @param string $cap Capability. */
		public function add_cap( $cap ) {
			self::$calls[] = 'add_cap:' . $this->ID . ':' . $cap;
		}
		/** @param string $cap Capability. */
		public function remove_cap( $cap ) {
			self::$calls[] = 'remove_cap:' . $this->ID . ':' . $cap;
		}
	}
}

if ( ! class_exists( 'WP_User_Query', false ) ) {
	/** Minimal WP_User_Query stand-in; returns IDs configured per cap. */
	class WP_User_Query { // phpcs:ignore
		/** @var array<string,int[]> */
		public static $results = array();
		/** @var array[] Recorded query args. */
		public static $queries = array();
		/** @var int[] */
		private $ids = array();
		/** @param array $args Query args. */
		public function __construct( $args = array() ) {
			self::$queries[] = $args;
			$needle          = trim( (string) $args['meta_value'], '"' );
			$this->ids       = self::$results[ $needle ] ?? array();
		}
		public function get_results() {
			return $this->ids;
		}
	}
}
