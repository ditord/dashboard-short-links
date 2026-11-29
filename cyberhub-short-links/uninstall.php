<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Links are kept unless "delete all short links" was ticked in Settings.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( wp_roles()->role_objects as $chsl_role ) {
	$chsl_role->remove_cap( 'chsl_manage_links' );
}

$chsl_settings = (array) get_option( 'chsl_settings', array() );
if ( ! empty( $chsl_settings['delete_on_uninstall'] ) ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removes the plugin's own table on uninstall.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'chsl_links' ) );
	delete_option( 'chsl_settings' );
	delete_option( 'chsl_db_version' );
}
