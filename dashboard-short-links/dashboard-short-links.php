<?php
/**
 * Plugin Name:       Dashboard Short Links
 * Description:       A team URL shortener. Logged-in team members create short links such as example.com/go/k7qm2x that send anyone to any address: a report, a partner page, a YouTube video.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Plugin URI:        https://github.com/ditord/dashboard-short-links
 * Author:            CyberHUB-AM
 * Author URI:        https://cyberhub.am
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dashboard-short-links
 */

defined( 'ABSPATH' ) || exit;

define( 'DSHL_VERSION', '1.0.0' );
define( 'DSHL_DB_VERSION', '1' );
define( 'DSHL_CAP', 'dshl_manage_links' );
define( 'DSHL_DIR', plugin_dir_path( __FILE__ ) );
define( 'DSHL_URL', plugin_dir_url( __FILE__ ) );

require_once DSHL_DIR . 'includes/class-dshl-store.php';
require_once DSHL_DIR . 'includes/class-dshl-settings.php';
require_once DSHL_DIR . 'includes/class-dshl-redirect.php';

register_activation_hook( __FILE__, 'dshl_activate' );

/**
 * Creates the links table and gives the allowed roles the capability.
 */
function dshl_activate() {
	DSHL_Store::install();
	DSHL_Settings::ensure_defaults();
	DSHL_Settings::sync_capabilities();
}

// Upgrade the table in place when a newer plugin version changes it.
add_action(
	'plugins_loaded',
	function () {
		if ( get_option( 'dshl_db_version' ) !== DSHL_DB_VERSION ) {
			DSHL_Store::install();
		}
	}
);

DSHL_Redirect::init();

if ( is_admin() ) {
	require_once DSHL_DIR . 'includes/class-dshl-admin.php';
	DSHL_Admin::init();
}
