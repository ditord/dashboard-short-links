<?php
/**
 * Plugin Name:       WP Short Links
 * Description:       A team URL shortener. Logged-in team members create short links such as example.com/go/k7qm2x that send anyone to any address: a report, a partner page, a YouTube video.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Plugin URI:        https://github.com/ditord/wp-short-links
 * Author:            CyberHUB-AM
 * Author URI:        https://cyberhub.am
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-short-links
 */

defined( 'ABSPATH' ) || exit;

define( 'WPSHL_VERSION', '1.0.0' );
define( 'WPSHL_DB_VERSION', '1' );
define( 'WPSHL_CAP', 'wpshl_manage_links' );
define( 'WPSHL_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPSHL_URL', plugin_dir_url( __FILE__ ) );

require_once WPSHL_DIR . 'includes/class-wpshl-store.php';
require_once WPSHL_DIR . 'includes/class-wpshl-settings.php';
require_once WPSHL_DIR . 'includes/class-wpshl-redirect.php';

register_activation_hook( __FILE__, 'wpshl_activate' );

/**
 * Creates the links table and gives the allowed roles the capability.
 */
function wpshl_activate() {
	WPSHL_Store::install();
	WPSHL_Settings::ensure_defaults();
	WPSHL_Settings::sync_capabilities();
}

// Upgrade the table in place when a newer plugin version changes it.
add_action(
	'plugins_loaded',
	function () {
		if ( get_option( 'wpshl_db_version' ) !== WPSHL_DB_VERSION ) {
			WPSHL_Store::install();
		}
	}
);

WPSHL_Redirect::init();

if ( is_admin() ) {
	require_once WPSHL_DIR . 'includes/class-wpshl-admin.php';
	WPSHL_Admin::init();
}
