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

// The blog cache uses one transient per locale/language/version; remove them all (they hold no secrets and expire after 5 minutes anyway).
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core table name.
		$wpdb->esc_like( '_transient_guloli_blog_posts' ) . '%',
		$wpdb->esc_like( '_transient_timeout_guloli_blog_posts' ) . '%'
	)
);

// Remove custom capability from all roles that might have it.
foreach ( array( 'administrator', 'editor' ) as $guloli_role_name ) {
	$guloli_role = get_role( $guloli_role_name );
	if ( $guloli_role instanceof WP_Role ) {
		$guloli_role->remove_cap( 'guloli_manage_settings' );
		$guloli_role->remove_cap( 'guloli_manage_design' );
	}
}
