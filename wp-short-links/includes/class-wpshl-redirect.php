<?php
/**
 * Public side: example.com/go/<code> redirects to the stored address.
 *
 * It reads the request path directly instead of registering a rewrite rule, so
 * changing the prefix never needs a permalink flush. An unknown code falls
 * through to the theme's normal 404 page.
 */

defined( 'ABSPATH' ) || exit;

class WPSHL_Redirect {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_redirect' ), 1 );
	}

	public static function maybe_redirect() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		$slug = self::slug_from_request();
		if ( null === $slug ) {
			return;
		}

		$link = WPSHL_Store::get_by_slug( $slug );
		if ( ! $link ) {
			return;
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( $_SERVER['REQUEST_METHOD'] ) ) : 'GET';
		if ( 'HEAD' !== $method && ! self::is_bot() ) {
			WPSHL_Store::record_click( (int) $link->id );
		}

		// 302, not 301: browsers cache a 301 for good, which would make editing
		// a link's destination useless for anyone who already opened it.
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		wp_redirect( $link->target_url, 302, 'Short Links' ); // phpcs:ignore WordPress.Security.SafeRedirect -- external targets are the point.
		exit;
	}

	/** Returns the code when the path is exactly /<prefix>/<code>, else null. */
	public static function slug_from_request() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$path = wp_parse_url( $uri, PHP_URL_PATH );
		if ( ! is_string( $path ) ) {
			return null;
		}
		$path = rawurldecode( $path );

		// Supports WordPress installed in a subfolder (example.com/site/go/abc).
		$base = trailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
		if ( 0 !== strpos( $path, $base ) ) {
			return null;
		}

		$parts = explode( '/', trim( substr( $path, strlen( $base ) ), '/' ) );
		if ( 2 !== count( $parts ) || strtolower( $parts[0] ) !== WPSHL_Settings::prefix() ) {
			return null;
		}

		$slug = strtolower( $parts[1] );
		return WPSHL_Store::is_valid_slug( $slug ) ? $slug : null;
	}

	/** Link-preview bots (Slack, Telegram, Facebook...) should not inflate click counts. */
	private static function is_bot() {
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '' === $agent ) {
			return true;
		}
		return (bool) preg_match( '/bot|crawl|spider|preview|facebookexternalhit|whatsapp|telegram|slack|discord|skype|curl|wget|python-requests/i', $agent );
	}
}
