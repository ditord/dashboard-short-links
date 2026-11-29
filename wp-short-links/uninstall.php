<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Links are kept unless "delete all short links" was ticked in Settings.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( wp_roles()->role_objects as $wpshl_role ) {
	$wpshl_role->remove_cap( 'wpshl_manage_links' );
}

$wpshl_settings = (array) get_option( 'wpshl_settings', array() );
if ( ! empty( $wpshl_settings['delete_on_uninstall'] ) ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removes the plugin's own table on uninstall.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'wpshl_links' ) );
	delete_option( 'wpshl_settings' );
	delete_option( 'wpshl_db_version' );
}
