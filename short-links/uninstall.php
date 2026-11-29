<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Links are kept unless "delete all short links" was ticked in Settings.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( wp_roles()->role_objects as $shl_role ) {
	$shl_role->remove_cap( 'manage_short_links' );
}

$shl_settings = (array) get_option( 'shl_settings', array() );
if ( ! empty( $shl_settings['delete_on_uninstall'] ) ) {
	global $wpdb;
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}short_links" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	delete_option( 'shl_settings' );
	delete_option( 'shl_db_version' );
}
