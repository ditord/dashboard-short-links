<?php
/**
 * Storage for short links: one table in the site's own WordPress database.
 */

defined( 'ABSPATH' ) || exit;

// The links live in the plugin's own table, so direct queries are the right tool here.
// Each lookup reads one indexed row once per request; an object cache would add little.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

class DSHL_Store {

	/** Random codes avoid look-alike characters (0/o, 1/l/i). */
	const ALPHABET      = 'abcdefghjkmnpqrstuvwxyz23456789';
	const RANDOM_LENGTH = 6;
	const MAX_URL       = 2048;

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'dshl_links';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  slug varchar(64) NOT NULL,
  target_url text NOT NULL,
  title varchar(255) NOT NULL DEFAULT '',
  clicks bigint(20) unsigned NOT NULL DEFAULT 0,
  last_click_at datetime NULL DEFAULT NULL,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY slug (slug)
) {$charset};"
		);

		update_option( 'dshl_db_version', DSHL_DB_VERSION );
	}

	/** Lowercase letters, digits and inner hyphens, 1 to 64 characters. */
	public static function is_valid_slug( $slug ) {
		return is_string( $slug ) && (bool) preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?$/', $slug );
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), $id ) );
	}

	public static function get_by_slug( $slug ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE slug = %s', self::table(), $slug ) );
	}

	public static function slug_exists( $slug, $except_id = 0 ) {
		global $wpdb;
		return (bool) $wpdb->get_var(
			$wpdb->prepare( 'SELECT id FROM %i WHERE slug = %s AND id <> %d', self::table(), $slug, $except_id )
		);
	}

	public static function random_slug() {
		$max = strlen( self::ALPHABET ) - 1;
		for ( $attempt = 0; $attempt < 20; $attempt++ ) {
			$slug = '';
			for ( $i = 0; $i < self::RANDOM_LENGTH; $i++ ) {
				$slug .= self::ALPHABET[ random_int( 0, $max ) ];
			}
			if ( ! self::slug_exists( $slug ) ) {
				return $slug;
			}
		}
		return new WP_Error( 'slug_random', __( 'Could not generate a free code. Please try again.', 'dashboard-short-links' ) );
	}

	/**
	 * Accepts http(s) addresses only. A pasted address without a scheme
	 * ("youtube.com/watch?v=...") gets https:// added.
	 */
	public static function normalize_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return new WP_Error( 'url_empty', __( 'Enter the address the short link should open.', 'dashboard-short-links' ) );
		}
		if ( strlen( $url ) > self::MAX_URL ) {
			return new WP_Error( 'url_long', __( 'That address is too long (2048 characters at most).', 'dashboard-short-links' ) );
		}
		if ( ! preg_match( '#^[a-z][a-z0-9+.-]*://#i', $url ) ) {
			$url = 'https://' . $url;
		}
		$clean = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( '' === $clean || ! wp_parse_url( $clean, PHP_URL_HOST ) ) {
			return new WP_Error( 'url_bad', __( 'Enter a full web address starting with http:// or https://.', 'dashboard-short-links' ) );
		}
		return $clean;
	}

	/** Empty input means "make one up"; anything else must be valid and free. */
	public static function prepare_slug( $slug, $except_id = 0 ) {
		$slug = strtolower( trim( (string) $slug ) );
		$slug = preg_replace( '/\s+/', '-', $slug );
		if ( '' === $slug ) {
			return self::random_slug();
		}
		if ( ! self::is_valid_slug( $slug ) ) {
			return new WP_Error(
				'slug_bad',
				__( 'The code can use only lowercase letters, digits and hyphens (64 at most), and cannot start or end with a hyphen.', 'dashboard-short-links' )
			);
		}
		if ( self::slug_exists( $slug, $except_id ) ) {
			/* translators: %s: short link code */
			return new WP_Error( 'slug_taken', sprintf( __( 'The code "%s" is already used by another link.', 'dashboard-short-links' ), $slug ) );
		}
		return $slug;
	}

	private static function clean_title( $title ) {
		$title = sanitize_text_field( (string) $title );
		return function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 255 ) : substr( $title, 0, 255 );
	}

	/** @return int|WP_Error New link id. */
	public static function create( $url, $slug = '', $title = '' ) {
		global $wpdb;

		$url = self::normalize_url( $url );
		if ( is_wp_error( $url ) ) {
			return $url;
		}
		$slug = self::prepare_slug( $slug );
		if ( is_wp_error( $slug ) ) {
			return $slug;
		}

		$now = current_time( 'mysql', true );
		$ok  = $wpdb->insert(
			self::table(),
			array(
				'slug'       => $slug,
				'target_url' => $url,
				'title'      => self::clean_title( $title ),
				'clicks'     => 0,
				'created_by' => get_current_user_id(),
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);
		if ( ! $ok ) {
			return new WP_Error( 'db', __( 'Could not save the link.', 'dashboard-short-links' ) );
		}
		return (int) $wpdb->insert_id;
	}

	/** @return true|WP_Error */
	public static function update( $id, $url, $slug, $title ) {
		global $wpdb;

		$link = self::get( $id );
		if ( ! $link ) {
			return new WP_Error( 'missing', __( 'That link no longer exists.', 'dashboard-short-links' ) );
		}
		$url = self::normalize_url( $url );
		if ( is_wp_error( $url ) ) {
			return $url;
		}
		$slug = '' === trim( (string) $slug ) ? $link->slug : self::prepare_slug( $slug, (int) $id );
		if ( is_wp_error( $slug ) ) {
			return $slug;
		}

		$ok = $wpdb->update(
			self::table(),
			array(
				'slug'       => $slug,
				'target_url' => $url,
				'title'      => self::clean_title( $title ),
				'updated_at' => current_time( 'mysql', true ),
			),
			array( 'id' => (int) $id ),
			array( '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);
		if ( false === $ok ) {
			return new WP_Error( 'db', __( 'Could not save the link.', 'dashboard-short-links' ) );
		}
		return true;
	}

	public static function delete( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) );
	}

	public static function record_click( $id ) {
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				'UPDATE %i SET clicks = clicks + 1, last_click_at = %s WHERE id = %d',
				self::table(),
				current_time( 'mysql', true ),
				$id
			)
		);
	}

	/** @return array{0: object[], 1: int} Rows for one page, and the total count. */
	public static function query( $args ) {
		global $wpdb;
		$table = self::table();

		// An empty search becomes LIKE '%%', which matches every row, so the SQL never changes shape.
		$like = '%' . $wpdb->esc_like( (string) $args['search'] ) . '%';

		$orderby  = in_array( $args['orderby'], array( 'created_at', 'clicks', 'slug', 'title' ), true ) ? $args['orderby'] : 'created_at';
		$per_page = max( 1, (int) $args['per_page'] );
		$offset   = max( 0, ( (int) $args['paged'] - 1 ) * $per_page );

		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE slug LIKE %s OR target_url LIKE %s OR title LIKE %s',
				$table,
				$like,
				$like,
				$like
			)
		);

		// ORDER BY direction cannot be a placeholder, so each direction is its own fixed query.
		if ( 'ASC' === strtoupper( (string) $args['order'] ) ) {
			$items = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE slug LIKE %s OR target_url LIKE %s OR title LIKE %s ORDER BY %i ASC, id DESC LIMIT %d OFFSET %d',
					$table,
					$like,
					$like,
					$like,
					$orderby,
					$per_page,
					$offset
				)
			);
		} else {
			$items = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE slug LIKE %s OR target_url LIKE %s OR title LIKE %s ORDER BY %i DESC, id DESC LIMIT %d OFFSET %d',
					$table,
					$like,
					$like,
					$like,
					$orderby,
					$per_page,
					$offset
				)
			);
		}

		return array( $items, $total );
	}
}
