<?php
/**
 * Plugin uninstall handler.
 *
 * Runs when the plugin is deleted via Plugins → Delete.
 * Removes all plugin options and the custom capability from WordPress roles.
 *
 * NOTE: Deactivation does NOT run this file. This only runs on hard deletion.
 *
 * @package GuloLinkInBio
 */

// Bail if not called by WordPress during plugin deletion.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Delete stored options.
delete_option( 'guloli_settings' );
delete_option( 'guloli_links' );
delete_option( 'guloli_blog_cache_version' );
delete_option( 'guloli_user_caps_cleaned' );

// The blog cache keeps one transient per locale, language and version; remove them all.
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core table name.
		$wpdb->esc_like( '_transient_guloli_blog_posts' ) . '%',
		$wpdb->esc_like( '_transient_timeout_guloli_blog_posts' ) . '%'
	)
);

// Remove the custom capabilities from the roles and from every user that holds them directly in usermeta.
$guloli_remove_caps = static function () {
	global $wpdb;

	foreach ( array( 'administrator', 'editor' ) as $guloli_role_name ) {
		$guloli_role = get_role( $guloli_role_name );
		if ( $guloli_role instanceof WP_Role ) {
			$guloli_role->remove_cap( 'guloli_manage_settings' );
			$guloli_role->remove_cap( 'guloli_manage_design' );
		}
	}

	$guloli_meta_key = $wpdb->get_blog_prefix() . 'capabilities';
	foreach ( array( 'guloli_manage_settings', 'guloli_manage_design' ) as $guloli_cap ) {
		$guloli_query = new WP_User_Query(
			array(
				'meta_key'     => $guloli_meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-off cleanup on uninstall.
				'meta_value'   => '"' . $guloli_cap . '"', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One-off cleanup on uninstall.
				'meta_compare' => 'LIKE',
				'fields'       => 'ID',
				'number'       => -1,
			)
		);
		foreach ( (array) $guloli_query->get_results() as $guloli_user_id ) {
			$guloli_user = new WP_User( (int) $guloli_user_id );
			if ( $guloli_user->exists() ) {
				$guloli_user->remove_cap( $guloli_cap );
			}
		}
	}
};

if ( is_multisite() ) {
	// Roles and user capabilities are stored per site.
	$guloli_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $guloli_site_ids as $guloli_site_id ) {
		switch_to_blog( (int) $guloli_site_id );
		delete_option( 'guloli_user_caps_cleaned' );
		$guloli_remove_caps();
		restore_current_blog();
	}
} else {
	$guloli_remove_caps();
}
