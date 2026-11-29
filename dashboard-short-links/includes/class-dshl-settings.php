<?php
/**
 * Per-site settings: the address prefix (/go/) and which roles may manage links.
 */

defined( 'ABSPATH' ) || exit;

class DSHL_Settings {

	const OPTION = 'dshl_settings';

	/** Prefixes that would clash with WordPress's own addresses. */
	const RESERVED = array(
		'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'wp-login', 'wp-login.php', 'feed', 'comments',
		'page', 'author', 'category', 'tag', 'search', 'embed', 'trackback', 'xmlrpc', 'sitemap', 'robots',
	);

	public static function defaults() {
		return array(
			'prefix'              => 'go',
			'roles'               => array( 'administrator', 'editor' ),
			'delete_on_uninstall' => false,
		);
	}

	public static function get( $key = null ) {
		$settings = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		return null === $key ? $settings : ( isset( $settings[ $key ] ) ? $settings[ $key ] : null );
	}

	public static function ensure_defaults() {
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}

	public static function prefix() {
		return (string) self::get( 'prefix' );
	}

	public static function short_url( $slug ) {
		return home_url( '/' . self::prefix() . '/' . $slug );
	}

	/** Administrators always keep access, so nobody can lock themselves out. */
	public static function sync_capabilities() {
		$allowed   = (array) self::get( 'roles' );
		$allowed[] = 'administrator';
		foreach ( wp_roles()->role_objects as $name => $role ) {
			if ( in_array( $name, $allowed, true ) ) {
				$role->add_cap( DSHL_CAP );
			} else {
				$role->remove_cap( DSHL_CAP );
			}
		}
	}

	/** @return string|WP_Error */
	public static function validate_prefix( $prefix ) {
		$prefix = strtolower( trim( (string) $prefix, " /\t\n" ) );
		if ( ! preg_match( '/^[a-z0-9][a-z0-9-]{0,31}$/', $prefix ) ) {
			return new WP_Error( 'prefix_bad', __( 'The prefix can use only lowercase letters, digits and hyphens (32 at most).', 'dashboard-short-links' ) );
		}
		if ( in_array( $prefix, self::RESERVED, true ) ) {
			return new WP_Error( 'prefix_reserved', __( 'WordPress already uses that address. Pick another prefix.', 'dashboard-short-links' ) );
		}
		if ( get_page_by_path( $prefix, OBJECT, array( 'page', 'post' ) ) ) {
			return new WP_Error( 'prefix_taken', __( 'A page or post already uses that address. Pick another prefix.', 'dashboard-short-links' ) );
		}
		return $prefix;
	}
}
