<?php
/**
 * Plugin Name:       CyberHUB Short Links
 * Description:       A team URL shortener. Logged-in team members create short links such as example.com/go/k7qm2x that send anyone to any address: a report, a partner page, a YouTube video.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Plugin URI:        https://github.com/ditord/cyberhub-short-links
 * Author:            CyberHUB-AM
 * Author URI:        https://cyberhub.am
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cyberhub-short-links
 */

defined( 'ABSPATH' ) || exit;

define( 'CHSL_VERSION', '1.0.0' );
define( 'CHSL_DB_VERSION', '1' );
define( 'CHSL_CAP', 'chsl_manage_links' );
define( 'CHSL_DIR', plugin_dir_path( __FILE__ ) );
define( 'CHSL_URL', plugin_dir_url( __FILE__ ) );

require_once CHSL_DIR . 'includes/class-chsl-store.php';
require_once CHSL_DIR . 'includes/class-chsl-settings.php';
require_once CHSL_DIR . 'includes/class-chsl-redirect.php';

register_activation_hook( __FILE__, 'chsl_activate' );

/**
 * Creates the links table and gives the allowed roles the capability.
 */
function chsl_activate() {
	CHSL_Store::install();
	CHSL_Settings::ensure_defaults();
	CHSL_Settings::sync_capabilities();
}

// Upgrade the table in place when a newer plugin version changes it.
add_action(
	'plugins_loaded',
	function () {
		if ( get_option( 'chsl_db_version' ) !== CHSL_DB_VERSION ) {
			CHSL_Store::install();
		}
	}
);

CHSL_Redirect::init();

if ( is_admin() ) {
	require_once CHSL_DIR . 'includes/class-chsl-admin.php';
	CHSL_Admin::init();
}
