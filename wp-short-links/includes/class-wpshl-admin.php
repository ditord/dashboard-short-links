<?php
/**
 * Admin screens: create, list, edit and delete links, plus the settings page.
 * Every write goes through admin-post.php with a capability check and a nonce.
 */

defined( 'ABSPATH' ) || exit;

class WPSHL_Admin {

	const PAGE          = 'wpshl-links';
	const SETTINGS_PAGE = 'wpshl-settings';
	const PER_PAGE      = 20;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wpshl_create', array( __CLASS__, 'handle_create' ) );
		add_action( 'admin_post_wpshl_update', array( __CLASS__, 'handle_update' ) );
		add_action( 'admin_post_wpshl_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_wpshl_save_settings', array( __CLASS__, 'handle_settings' ) );
		add_filter( 'plugin_action_links_wp-short-links/wp-short-links.php', array( __CLASS__, 'plugin_links' ) );
	}

	public static function menu() {
		add_menu_page( __( 'Short Links', 'wp-short-links' ), __( 'Short Links', 'wp-short-links' ), WPSHL_CAP, self::PAGE, array( __CLASS__, 'render_main' ), 'dashicons-admin-links', 26 );
		add_submenu_page( self::PAGE, __( 'Short Links', 'wp-short-links' ), __( 'All links', 'wp-short-links' ), WPSHL_CAP, self::PAGE, array( __CLASS__, 'render_main' ) );
		add_submenu_page( self::PAGE, __( 'Short Links settings', 'wp-short-links' ), __( 'Settings', 'wp-short-links' ), 'manage_options', self::SETTINGS_PAGE, array( __CLASS__, 'render_settings' ) );
	}

	public static function plugin_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SETTINGS_PAGE ) ) . '">' . esc_html__( 'Settings', 'wp-short-links' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		if ( current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
		}
		wp_enqueue_style( 'wpshl-admin', WPSHL_URL . 'assets/admin.css', array(), WPSHL_VERSION );
		wp_enqueue_script( 'wpshl-admin', WPSHL_URL . 'assets/admin.js', array( 'jquery' ), WPSHL_VERSION, true );
		wp_localize_script(
			'wpshl-admin',
			'wpshlAdmin',
			array(
				'copied'        => __( 'Copied', 'wp-short-links' ),
				'confirmDelete' => __( 'Delete this short link? Anyone who opens it will get a "not found" page.', 'wp-short-links' ),
				'mediaTitle'    => __( 'Choose a file to link to', 'wp-short-links' ),
				'mediaButton'   => __( 'Use this file', 'wp-short-links' ),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	private static function guard( $cap, $nonce_action ) {
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'You are not allowed to manage short links.', 'wp-short-links' ), 403 );
		}
		check_admin_referer( $nonce_action );
	}

	/** One-shot notice (and, after an error, the form input) shown on the next page load. */
	private static function flash( $data ) {
		set_transient( 'wpshl_flash_' . get_current_user_id(), $data, 120 );
	}

	private static function take_flash() {
		$key  = 'wpshl_flash_' . get_current_user_id();
		$data = get_transient( $key );
		delete_transient( $key );
		return is_array( $data ) ? $data : array();
	}

	private static function go( $page = self::PAGE, $args = array() ) {
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=' . $page ) ) );
		exit;
	}

	private static function posted( $key ) {
		return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security -- nonce checked in guard(); values sanitized by WPSHL_Store.
	}

	private static function copy_button( $url ) {
		return '<button type="button" class="button button-small wpshl-copy" data-copy="' . esc_attr( $url ) . '">' . esc_html__( 'Copy', 'wp-short-links' ) . '</button>';
	}

	private static function format_date( $gmt ) {
		if ( ! $gmt ) {
			return '—';
		}
		return esc_html( get_date_from_gmt( $gmt, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) );
	}

	/* ------------------------------------------------------------------ */
	/* Handlers                                                            */
	/* ------------------------------------------------------------------ */

	public static function handle_create() {
		self::guard( WPSHL_CAP, 'wpshl_create' );
		$form   = array(
			'target_url' => self::posted( 'target_url' ),
			'slug'       => self::posted( 'slug' ),
			'title'      => self::posted( 'title' ),
		);
		$result = WPSHL_Store::create( $form['target_url'], $form['slug'], $form['title'] );

		if ( is_wp_error( $result ) ) {
			self::flash( array( 'type' => 'error', 'text' => $result->get_error_message(), 'form' => $form ) );
		} else {
			self::flash( array( 'type' => 'created', 'id' => $result ) );
		}
		self::go();
	}

	public static function handle_update() {
		self::guard( WPSHL_CAP, 'wpshl_update' );
		$id     = absint( self::posted( 'id' ) );
		$form   = array(
			'target_url' => self::posted( 'target_url' ),
			'slug'       => self::posted( 'slug' ),
			'title'      => self::posted( 'title' ),
		);
		$result = WPSHL_Store::update( $id, $form['target_url'], $form['slug'], $form['title'] );

		if ( is_wp_error( $result ) ) {
			self::flash( array( 'type' => 'error', 'text' => $result->get_error_message(), 'form' => $form ) );
			self::go( self::PAGE, array( 'action' => 'edit', 'id' => $id ) );
		}
		self::flash( array( 'type' => 'success', 'text' => __( 'Link updated.', 'wp-short-links' ) ) );
		self::go();
	}

	public static function handle_delete() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
		self::guard( WPSHL_CAP, 'wpshl_delete_' . $id );
		WPSHL_Store::delete( $id );
		self::flash( array( 'type' => 'success', 'text' => __( 'Link deleted.', 'wp-short-links' ) ) );
		self::go();
	}

	public static function handle_settings() {
		self::guard( 'manage_options', 'wpshl_save_settings' );

		$prefix = WPSHL_Settings::validate_prefix( self::posted( 'prefix' ) );
		if ( is_wp_error( $prefix ) ) {
			self::flash( array( 'type' => 'error', 'text' => $prefix->get_error_message() ) );
			self::go( self::SETTINGS_PAGE );
		}

		$roles = isset( $_POST['roles'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['roles'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
		$roles = array_values( array_intersect( $roles, array_keys( wp_roles()->get_names() ) ) );

		update_option(
			WPSHL_Settings::OPTION,
			array(
				'prefix'              => $prefix,
				'roles'               => $roles,
				'delete_on_uninstall' => ! empty( $_POST['delete_on_uninstall'] ), // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
			)
		);
		WPSHL_Settings::sync_capabilities();

		self::flash( array( 'type' => 'success', 'text' => __( 'Settings saved.', 'wp-short-links' ) ) );
		self::go( self::SETTINGS_PAGE );
	}

	/* ------------------------------------------------------------------ */
	/* Screens                                                             */
	/* ------------------------------------------------------------------ */

	private static function render_notice( $flash ) {
		if ( empty( $flash['type'] ) ) {
			return;
		}
		if ( 'created' === $flash['type'] ) {
			$link = WPSHL_Store::get( (int) $flash['id'] );
			if ( ! $link ) {
				return;
			}
			$short = WPSHL_Settings::short_url( $link->slug );
			echo '<div class="notice notice-success is-dismissible wpshl-created"><p>' . esc_html__( 'Short link ready:', 'wp-short-links' ) . ' ';
			echo '<a href="' . esc_url( $short ) . '" target="_blank" rel="noopener"><strong>' . esc_html( $short ) . '</strong></a> ';
			echo self::copy_button( $short ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in copy_button().
			echo '</p></div>';
			return;
		}
		$class = 'error' === $flash['type'] ? 'notice-error' : 'notice-success';
		echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $flash['text'] ) . '</p></div>';
	}

	private static function render_fields( $values, $is_edit ) {
		$prefix_url = home_url( '/' . WPSHL_Settings::prefix() . '/' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="wpshl-target"><?php esc_html_e( 'Destination', 'wp-short-links' ); ?></label></th>
				<td>
					<div class="wpshl-target-row">
						<input type="text" inputmode="url" autocomplete="off" spellcheck="false" id="wpshl-target" name="target_url" class="large-text code" required maxlength="2048"
							placeholder="https://" value="<?php echo esc_attr( $values['target_url'] ); ?>">
						<?php if ( current_user_can( 'upload_files' ) ) : ?>
							<button type="button" class="button wpshl-media"><?php esc_html_e( 'Choose from Media Library', 'wp-short-links' ); ?></button>
						<?php endif; ?>
					</div>
					<p class="description"><?php esc_html_e( 'Any web address: a report on this site, a partner\'s page, a YouTube video. Or upload a PDF to the Media Library and pick it.', 'wp-short-links' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="wpshl-slug"><?php esc_html_e( 'Short code', 'wp-short-links' ); ?></label></th>
				<td>
					<code class="wpshl-prefix"><?php echo esc_html( $prefix_url ); ?></code><input type="text" id="wpshl-slug" name="slug" class="regular-text code"
						maxlength="64" pattern="[A-Za-z0-9 -]*" value="<?php echo esc_attr( $values['slug'] ); ?>"
						placeholder="<?php echo $is_edit ? '' : esc_attr__( 'leave empty for a random code', 'wp-short-links' ); ?>">
					<p class="description"><?php esc_html_e( 'Optional. Lowercase letters, digits and hyphens, e.g. annual-report-2026.', 'wp-short-links' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="wpshl-title"><?php esc_html_e( 'Note', 'wp-short-links' ); ?></label></th>
				<td>
					<input type="text" id="wpshl-title" name="title" class="regular-text" maxlength="255" value="<?php echo esc_attr( $values['title'] ); ?>">
					<p class="description"><?php esc_html_e( 'Optional. Only your team sees it; helps you find the link later.', 'wp-short-links' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	public static function render_main() {
		if ( ! current_user_can( WPSHL_CAP ) ) {
			return;
		}
		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'edit' === $action ) {
			self::render_edit();
			return;
		}

		$flash  = self::take_flash();
		$values = wp_parse_args( isset( $flash['form'] ) ? $flash['form'] : array(), array( 'target_url' => '', 'slug' => '', 'title' => '' ) );

		// phpcs:disable WordPress.Security.NonceVerification -- read-only list filters.
		$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : 'created_at';
		$order   = isset( $_GET['order'] ) ? sanitize_key( $_GET['order'] ) : 'desc';
		// phpcs:enable

		list( $items, $total ) = WPSHL_Store::query(
			array(
				'search'   => $search,
				'paged'    => $paged,
				'per_page' => self::PER_PAGE,
				'orderby'  => $orderby,
				'order'    => $order,
			)
		);
		$pages = (int) ceil( $total / self::PER_PAGE );
		?>
		<div class="wrap wpshl-wrap">
			<h1><?php esc_html_e( 'Short Links', 'wp-short-links' ); ?></h1>
			<?php self::render_notice( $flash ); ?>

			<div class="wpshl-card">
				<h2><?php esc_html_e( 'Create a short link', 'wp-short-links' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wpshl_create">
					<?php wp_nonce_field( 'wpshl_create' ); ?>
					<?php self::render_fields( $values, false ); ?>
					<?php submit_button( __( 'Create short link', 'wp-short-links' ) ); ?>
				</form>
			</div>

			<form method="get" class="wpshl-search">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
				<p class="search-box">
					<label class="screen-reader-text" for="wpshl-search"><?php esc_html_e( 'Search links', 'wp-short-links' ); ?></label>
					<input type="search" id="wpshl-search" name="s" value="<?php echo esc_attr( $search ); ?>">
					<?php submit_button( __( 'Search links', 'wp-short-links' ), '', '', false ); ?>
				</p>
			</form>
			<h2 class="wpshl-list-title">
				<?php
				/* translators: %d: number of links */
				echo esc_html( sprintf( _n( '%d link', '%d links', $total, 'wp-short-links' ), $total ) );
				?>
			</h2>

			<table class="wp-list-table widefat fixed striped wpshl-table">
				<thead>
					<tr>
						<th class="column-primary"><?php esc_html_e( 'Short link', 'wp-short-links' ); ?></th>
						<th><?php esc_html_e( 'Destination', 'wp-short-links' ); ?></th>
						<th class="wpshl-num"><?php self::sort_link( __( 'Clicks', 'wp-short-links' ), 'clicks', $orderby, $order, $search ); ?></th>
						<th class="wpshl-date"><?php self::sort_link( __( 'Created', 'wp-short-links' ), 'created_at', $orderby, $order, $search ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $items ) : ?>
					<tr><td colspan="4"><?php echo $search ? esc_html__( 'No links match your search.', 'wp-short-links' ) : esc_html__( 'No short links yet. Create the first one above.', 'wp-short-links' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $items as $link ) : ?>
					<?php
					$short  = WPSHL_Settings::short_url( $link->slug );
					$edit   = add_query_arg( array( 'page' => self::PAGE, 'action' => 'edit', 'id' => $link->id ), admin_url( 'admin.php' ) );
					$delete = wp_nonce_url( admin_url( 'admin-post.php?action=wpshl_delete&id=' . $link->id ), 'wpshl_delete_' . $link->id );
					$author = $link->created_by ? get_userdata( (int) $link->created_by ) : false;
					?>
					<tr>
						<td class="column-primary">
							<a href="<?php echo esc_url( $short ); ?>" target="_blank" rel="noopener" class="wpshl-short"><code>/<?php echo esc_html( WPSHL_Settings::prefix() . '/' . $link->slug ); ?></code></a>
							<?php echo self::copy_button( $short ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php if ( '' !== $link->title ) : ?>
								<div class="wpshl-note"><?php echo esc_html( $link->title ); ?></div>
							<?php endif; ?>
							<div class="row-actions">
								<span class="edit"><a href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Edit', 'wp-short-links' ); ?></a> | </span>
								<span class="trash"><a href="<?php echo esc_url( $delete ); ?>" class="wpshl-delete"><?php esc_html_e( 'Delete', 'wp-short-links' ); ?></a></span>
							</div>
						</td>
						<td class="wpshl-dest"><a href="<?php echo esc_url( $link->target_url ); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr( $link->target_url ); ?>"><?php echo esc_html( $link->target_url ); ?></a></td>
						<td class="wpshl-num"><?php echo esc_html( number_format_i18n( (int) $link->clicks ) ); ?></td>
						<td class="wpshl-date">
							<?php echo self::format_date( $link->created_at ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in format_date(). ?>
							<?php if ( $author ) : ?>
								<br><span class="wpshl-by"><?php echo esc_html( $author->display_name ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( $pages > 1 ) : ?>
				<div class="tablenav bottom"><div class="tablenav-pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'    => add_query_arg( 'paged', '%#%' ),
								'format'  => '',
								'current' => $paged,
								'total'   => $pages,
							)
						)
					);
					?>
				</div></div>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function sort_link( $label, $column, $orderby, $order, $search ) {
		$next  = ( $orderby === $column && 'desc' === $order ) ? 'asc' : 'desc';
		$url   = add_query_arg( array_filter( array( 'page' => self::PAGE, 'orderby' => $column, 'order' => $next, 's' => $search ) ), admin_url( 'admin.php' ) );
		$arrow = $orderby === $column ? ( 'desc' === $order ? ' ↓' : ' ↑' ) : '';
		echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label . $arrow ) . '</a>';
	}

	private static function render_edit() {
		$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$link = WPSHL_Store::get( $id );
		$back = admin_url( 'admin.php?page=' . self::PAGE );
		if ( ! $link ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Edit short link', 'wp-short-links' ) . '</h1><p>' . esc_html__( 'That link no longer exists.', 'wp-short-links' ) . ' <a href="' . esc_url( $back ) . '">' . esc_html__( 'Back to all links', 'wp-short-links' ) . '</a></p></div>';
			return;
		}
		$flash  = self::take_flash();
		$values = isset( $flash['form'] ) ? $flash['form'] : array( 'target_url' => $link->target_url, 'slug' => $link->slug, 'title' => $link->title );
		$short  = WPSHL_Settings::short_url( $link->slug );
		?>
		<div class="wrap wpshl-wrap">
			<h1><?php esc_html_e( 'Edit short link', 'wp-short-links' ); ?></h1>
			<?php self::render_notice( $flash ); ?>
			<p>
				<a href="<?php echo esc_url( $short ); ?>" target="_blank" rel="noopener"><strong><?php echo esc_html( $short ); ?></strong></a>
				<?php echo self::copy_button( $short ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="wpshl-by">
					<?php
					/* translators: 1: click count, 2: date */
					echo esc_html( sprintf( __( '%1$s clicks · last opened %2$s', 'wp-short-links' ), number_format_i18n( (int) $link->clicks ), $link->last_click_at ? get_date_from_gmt( $link->last_click_at, get_option( 'date_format' ) ) : __( 'never', 'wp-short-links' ) ) );
					?>
				</span>
			</p>
			<div class="wpshl-card">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wpshl_update">
					<input type="hidden" name="id" value="<?php echo esc_attr( $link->id ); ?>">
					<?php wp_nonce_field( 'wpshl_update' ); ?>
					<?php self::render_fields( $values, true ); ?>
					<p class="description wpshl-warn"><?php esc_html_e( 'Changing the short code breaks the old short link for anyone who already has it. Changing the destination is safe: the same short link starts opening the new address.', 'wp-short-links' ); ?></p>
					<p class="submit">
						<?php submit_button( __( 'Save changes', 'wp-short-links' ), 'primary', 'submit', false ); ?>
						<a href="<?php echo esc_url( $back ); ?>" class="button"><?php esc_html_e( 'Cancel', 'wp-short-links' ); ?></a>
					</p>
				</form>
			</div>
		</div>
		<?php
	}

	public static function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$flash    = self::take_flash();
		$settings = WPSHL_Settings::get();
		?>
		<div class="wrap wpshl-wrap">
			<h1><?php esc_html_e( 'Short Links settings', 'wp-short-links' ); ?></h1>
			<?php self::render_notice( $flash ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="wpshl_save_settings">
				<?php wp_nonce_field( 'wpshl_save_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="wpshl-prefix"><?php esc_html_e( 'Address prefix', 'wp-short-links' ); ?></label></th>
						<td>
							<input type="text" id="wpshl-prefix" name="prefix" class="regular-text code" maxlength="32" required value="<?php echo esc_attr( $settings['prefix'] ); ?>">
							<p class="description">
								<?php esc_html_e( 'Short links look like', 'wp-short-links' ); ?>
								<code><?php echo esc_html( home_url( '/' ) ); ?><span id="wpshl-prefix-preview"><?php echo esc_html( $settings['prefix'] ); ?></span>/abc123</code>.
								<?php esc_html_e( 'Changing it breaks every short link already shared.', 'wp-short-links' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Who can create links', 'wp-short-links' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( wp_roles()->get_names() as $role => $name ) : ?>
									<?php $is_admin = 'administrator' === $role; ?>
									<label>
										<input type="checkbox" name="roles[]" value="<?php echo esc_attr( $role ); ?>"
											<?php checked( $is_admin || in_array( $role, (array) $settings['roles'], true ) ); ?>
											<?php disabled( $is_admin ); ?>>
										<?php echo esc_html( translate_user_role( $name ) ); ?>
									</label><br>
								<?php endforeach; ?>
								<p class="description"><?php esc_html_e( 'Administrators always have access. Anyone with a short link can open it; it does not need a login.', 'wp-short-links' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'When uninstalling', 'wp-short-links' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="delete_on_uninstall" value="1" <?php checked( ! empty( $settings['delete_on_uninstall'] ) ); ?>>
								<?php esc_html_e( 'Delete all short links from the database when the plugin is deleted', 'wp-short-links' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Leave this off and your links survive a reinstall.', 'wp-short-links' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
