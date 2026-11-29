<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Links are kept unless "delete all short links" was ticked in Settings.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( wp_roles()->role_objects as $dshl_role ) {
	$dshl_role->remove_cap( 'dshl_manage_links' );
}

$dshl_settings = (array) get_option( 'dshl_settings', array() );
if ( ! empty( $dshl_settings['delete_on_uninstall'] ) ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removes the plugin's own table on uninstall.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'dshl_links' ) );
	delete_option( 'dshl_settings' );
	delete_option( 'dshl_db_version' );
}
