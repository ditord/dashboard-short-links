<?php
/**
 * Plugin Name:       Short Links
 * Description:       A team URL shortener. Logged-in team members create short links such as example.com/go/k7qm2x that send anyone to any address: a report, a partner page, a YouTube video.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            CyberHUB
 * License:           GPL-2.0-or-later
 * Text Domain:       short-links
 */

defined( 'ABSPATH' ) || exit;

define( 'SHL_VERSION', '1.0.0' );
define( 'SHL_DB_VERSION', '1' );
define( 'SHL_CAP', 'manage_short_links' );
define( 'SHL_DIR', plugin_dir_path( __FILE__ ) );
define( 'SHL_URL', plugin_dir_url( __FILE__ ) );

require_once SHL_DIR . 'includes/class-shl-store.php';
require_once SHL_DIR . 'includes/class-shl-settings.php';
require_once SHL_DIR . 'includes/class-shl-redirect.php';

register_activation_hook( __FILE__, 'shl_activate' );

/**
 * Creates the links table and gives the allowed roles the capability.
 */
function shl_activate() {
	SHL_Store::install();
	SHL_Settings::ensure_defaults();
	SHL_Settings::sync_capabilities();
}

// Upgrade the table in place when a newer plugin version changes it.
add_action(
	'plugins_loaded',
	function () {
		if ( get_option( 'shl_db_version' ) !== SHL_DB_VERSION ) {
			SHL_Store::install();
		}
	}
);

SHL_Redirect::init();

if ( is_admin() ) {
	require_once SHL_DIR . 'includes/class-shl-admin.php';
	SHL_Admin::init();
}
