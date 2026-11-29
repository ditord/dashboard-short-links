<?php
/**
 * Admin screens: create, list, edit and delete links, plus the settings page.
 * Every write goes through admin-post.php with a capability check and a nonce.
 */

defined( 'ABSPATH' ) || exit;

class DSHL_Admin {

	const PAGE          = 'dshl-links';
	const SETTINGS_PAGE = 'dshl-settings';
	const PER_PAGE      = 20;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_dshl_create', array( __CLASS__, 'handle_create' ) );
		add_action( 'admin_post_dshl_update', array( __CLASS__, 'handle_update' ) );
		add_action( 'admin_post_dshl_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_dshl_save_settings', array( __CLASS__, 'handle_settings' ) );
		add_filter( 'plugin_action_links_dashboard-short-links/dashboard-short-links.php', array( __CLASS__, 'plugin_links' ) );
	}

	public static function menu() {
		add_menu_page( __( 'Short Links', 'dashboard-short-links' ), __( 'Short Links', 'dashboard-short-links' ), DSHL_CAP, self::PAGE, array( __CLASS__, 'render_main' ), 'dashicons-admin-links', 26 );
		add_submenu_page( self::PAGE, __( 'Short Links', 'dashboard-short-links' ), __( 'All links', 'dashboard-short-links' ), DSHL_CAP, self::PAGE, array( __CLASS__, 'render_main' ) );
		add_submenu_page( self::PAGE, __( 'Short Links settings', 'dashboard-short-links' ), __( 'Settings', 'dashboard-short-links' ), 'manage_options', self::SETTINGS_PAGE, array( __CLASS__, 'render_settings' ) );
	}

	public static function plugin_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SETTINGS_PAGE ) ) . '">' . esc_html__( 'Settings', 'dashboard-short-links' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		if ( current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
		}
		wp_enqueue_style( 'dshl-admin', DSHL_URL . 'assets/admin.css', array(), DSHL_VERSION );
		wp_enqueue_script( 'dshl-admin', DSHL_URL . 'assets/admin.js', array( 'jquery' ), DSHL_VERSION, true );
		wp_localize_script(
			'dshl-admin',
			'dshlAdmin',
			array(
				'copied'        => __( 'Copied', 'dashboard-short-links' ),
				'confirmDelete' => __( 'Delete this short link? Anyone who opens it will get a "not found" page.', 'dashboard-short-links' ),
				'mediaTitle'    => __( 'Choose a file to link to', 'dashboard-short-links' ),
				'mediaButton'   => __( 'Use this file', 'dashboard-short-links' ),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	private static function guard( $cap, $nonce_action ) {
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'You are not allowed to manage short links.', 'dashboard-short-links' ), 403 );
		}
		check_admin_referer( $nonce_action );
	}

	/** One-shot notice (and, after an error, the form input) shown on the next page load. */
	private static function flash( $data ) {
		set_transient( 'dshl_flash_' . get_current_user_id(), $data, 120 );
	}

	private static function take_flash() {
		$key  = 'dshl_flash_' . get_current_user_id();
		$data = get_transient( $key );
		delete_transient( $key );
		return is_array( $data ) ? $data : array();
	}

	private static function go( $page = self::PAGE, $args = array() ) {
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=' . $page ) ) );
		exit;
	}

	private static function posted( $key ) {
		return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security -- nonce checked in guard(); values sanitized by DSHL_Store.
	}

	private static function copy_button( $url ) {
		return '<button type="button" class="button button-small dshl-copy" data-copy="' . esc_attr( $url ) . '">' . esc_html__( 'Copy', 'dashboard-short-links' ) . '</button>';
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
		self::guard( DSHL_CAP, 'dshl_create' );
		$form   = array(
			'target_url' => self::posted( 'target_url' ),
			'slug'       => self::posted( 'slug' ),
			'title'      => self::posted( 'title' ),
		);
		$result = DSHL_Store::create( $form['target_url'], $form['slug'], $form['title'] );

		if ( is_wp_error( $result ) ) {
			self::flash( array( 'type' => 'error', 'text' => $result->get_error_message(), 'form' => $form ) );
		} else {
			self::flash( array( 'type' => 'created', 'id' => $result ) );
		}
		self::go();
	}

	public static function handle_update() {
		self::guard( DSHL_CAP, 'dshl_update' );
		$id     = absint( self::posted( 'id' ) );
		$form   = array(
			'target_url' => self::posted( 'target_url' ),
			'slug'       => self::posted( 'slug' ),
			'title'      => self::posted( 'title' ),
		);
		$result = DSHL_Store::update( $id, $form['target_url'], $form['slug'], $form['title'] );

		if ( is_wp_error( $result ) ) {
			self::flash( array( 'type' => 'error', 'text' => $result->get_error_message(), 'form' => $form ) );
			self::go( self::PAGE, array( 'action' => 'edit', 'id' => $id ) );
		}
		self::flash( array( 'type' => 'success', 'text' => __( 'Link updated.', 'dashboard-short-links' ) ) );
		self::go();
	}

	public static function handle_delete() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
		self::guard( DSHL_CAP, 'dshl_delete_' . $id );
		DSHL_Store::delete( $id );
		self::flash( array( 'type' => 'success', 'text' => __( 'Link deleted.', 'dashboard-short-links' ) ) );
		self::go();
	}

	public static function handle_settings() {
		self::guard( 'manage_options', 'dshl_save_settings' );

		$prefix = DSHL_Settings::validate_prefix( self::posted( 'prefix' ) );
		if ( is_wp_error( $prefix ) ) {
			self::flash( array( 'type' => 'error', 'text' => $prefix->get_error_message() ) );
			self::go( self::SETTINGS_PAGE );
		}

		$roles = isset( $_POST['roles'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['roles'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
		$roles = array_values( array_intersect( $roles, array_keys( wp_roles()->get_names() ) ) );

		update_option(
			DSHL_Settings::OPTION,
			array(
				'prefix'              => $prefix,
				'roles'               => $roles,
				'delete_on_uninstall' => ! empty( $_POST['delete_on_uninstall'] ), // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
			)
		);
		DSHL_Settings::sync_capabilities();

		self::flash( array( 'type' => 'success', 'text' => __( 'Settings saved.', 'dashboard-short-links' ) ) );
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
			$link = DSHL_Store::get( (int) $flash['id'] );
			if ( ! $link ) {
				return;
			}
			$short = DSHL_Settings::short_url( $link->slug );
			echo '<div class="notice notice-success is-dismissible dshl-created"><p>' . esc_html__( 'Short link ready:', 'dashboard-short-links' ) . ' ';
			echo '<a href="' . esc_url( $short ) . '" target="_blank" rel="noopener"><strong>' . esc_html( $short ) . '</strong></a> ';
			echo self::copy_button( $short ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in copy_button().
			echo '</p></div>';
			return;
		}
		$class = 'error' === $flash['type'] ? 'notice-error' : 'notice-success';
		echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $flash['text'] ) . '</p></div>';
	}

	private static function render_fields( $values, $is_edit ) {
		$prefix_url = home_url( '/' . DSHL_Settings::prefix() . '/' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="dshl-target"><?php esc_html_e( 'Destination', 'dashboard-short-links' ); ?></label></th>
				<td>
					<div class="dshl-target-row">
						<input type="text" inputmode="url" autocomplete="off" spellcheck="false" id="dshl-target" name="target_url" class="large-text code" required maxlength="2048"
							placeholder="https://" value="<?php echo esc_attr( $values['target_url'] ); ?>">
						<?php if ( current_user_can( 'upload_files' ) ) : ?>
							<button type="button" class="button dshl-media"><?php esc_html_e( 'Choose from Media Library', 'dashboard-short-links' ); ?></button>
						<?php endif; ?>
					</div>
					<p class="description"><?php esc_html_e( 'Any web address: a report on this site, a partner\'s page, a YouTube video. Or upload a PDF to the Media Library and pick it.', 'dashboard-short-links' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="dshl-slug"><?php esc_html_e( 'Short code', 'dashboard-short-links' ); ?></label></th>
				<td>
					<code class="dshl-prefix"><?php echo esc_html( $prefix_url ); ?></code><input type="text" id="dshl-slug" name="slug" class="regular-text code"
						maxlength="64" pattern="[A-Za-z0-9 -]*" value="<?php echo esc_attr( $values['slug'] ); ?>"
						placeholder="<?php echo $is_edit ? '' : esc_attr__( 'leave empty for a random code', 'dashboard-short-links' ); ?>">
					<p class="description"><?php esc_html_e( 'Optional. Lowercase letters, digits and hyphens, e.g. annual-report-2026.', 'dashboard-short-links' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="dshl-title"><?php esc_html_e( 'Note', 'dashboard-short-links' ); ?></label></th>
				<td>
					<input type="text" id="dshl-title" name="title" class="regular-text" maxlength="255" value="<?php echo esc_attr( $values['title'] ); ?>">
					<p class="description"><?php esc_html_e( 'Optional. Only your team sees it; helps you find the link later.', 'dashboard-short-links' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	public static function render_main() {
		if ( ! current_user_can( DSHL_CAP ) ) {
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

		list( $items, $total ) = DSHL_Store::query(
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
		<div class="wrap dshl-wrap">
			<h1><?php esc_html_e( 'Short Links', 'dashboard-short-links' ); ?></h1>
			<?php self::render_notice( $flash ); ?>

			<div class="dshl-card">
				<h2><?php esc_html_e( 'Create a short link', 'dashboard-short-links' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="dshl_create">
					<?php wp_nonce_field( 'dshl_create' ); ?>
					<?php self::render_fields( $values, false ); ?>
					<?php submit_button( __( 'Create short link', 'dashboard-short-links' ) ); ?>
				</form>
			</div>

			<form method="get" class="dshl-search">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
				<p class="search-box">
					<label class="screen-reader-text" for="dshl-search"><?php esc_html_e( 'Search links', 'dashboard-short-links' ); ?></label>
					<input type="search" id="dshl-search" name="s" value="<?php echo esc_attr( $search ); ?>">
					<?php submit_button( __( 'Search links', 'dashboard-short-links' ), '', '', false ); ?>
				</p>
			</form>
			<h2 class="dshl-list-title">
				<?php
				/* translators: %d: number of links */
				echo esc_html( sprintf( _n( '%d link', '%d links', $total, 'dashboard-short-links' ), $total ) );
				?>
			</h2>

			<table class="wp-list-table widefat fixed striped dshl-table">
				<thead>
					<tr>
						<th class="column-primary"><?php esc_html_e( 'Short link', 'dashboard-short-links' ); ?></th>
						<th><?php esc_html_e( 'Destination', 'dashboard-short-links' ); ?></th>
						<th class="dshl-num"><?php self::sort_link( __( 'Clicks', 'dashboard-short-links' ), 'clicks', $orderby, $order, $search ); ?></th>
						<th class="dshl-date"><?php self::sort_link( __( 'Created', 'dashboard-short-links' ), 'created_at', $orderby, $order, $search ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $items ) : ?>
					<tr><td colspan="4"><?php echo $search ? esc_html__( 'No links match your search.', 'dashboard-short-links' ) : esc_html__( 'No short links yet. Create the first one above.', 'dashboard-short-links' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $items as $link ) : ?>
					<?php
					$short  = DSHL_Settings::short_url( $link->slug );
					$edit   = add_query_arg( array( 'page' => self::PAGE, 'action' => 'edit', 'id' => $link->id ), admin_url( 'admin.php' ) );
					$delete = wp_nonce_url( admin_url( 'admin-post.php?action=dshl_delete&id=' . $link->id ), 'dshl_delete_' . $link->id );
					$author = $link->created_by ? get_userdata( (int) $link->created_by ) : false;
					?>
					<tr>
						<td class="column-primary">
							<a href="<?php echo esc_url( $short ); ?>" target="_blank" rel="noopener" class="dshl-short"><code>/<?php echo esc_html( DSHL_Settings::prefix() . '/' . $link->slug ); ?></code></a>
							<?php echo self::copy_button( $short ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php if ( '' !== $link->title ) : ?>
								<div class="dshl-note"><?php echo esc_html( $link->title ); ?></div>
							<?php endif; ?>
							<div class="row-actions">
								<span class="edit"><a href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Edit', 'dashboard-short-links' ); ?></a> | </span>
								<span class="trash"><a href="<?php echo esc_url( $delete ); ?>" class="dshl-delete"><?php esc_html_e( 'Delete', 'dashboard-short-links' ); ?></a></span>
							</div>
						</td>
						<td class="dshl-dest"><a href="<?php echo esc_url( $link->target_url ); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr( $link->target_url ); ?>"><?php echo esc_html( $link->target_url ); ?></a></td>
						<td class="dshl-num"><?php echo esc_html( number_format_i18n( (int) $link->clicks ) ); ?></td>
						<td class="dshl-date">
							<?php echo self::format_date( $link->created_at ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in format_date(). ?>
							<?php if ( $author ) : ?>
								<br><span class="dshl-by"><?php echo esc_html( $author->display_name ); ?></span>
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
		$link = DSHL_Store::get( $id );
		$back = admin_url( 'admin.php?page=' . self::PAGE );
		if ( ! $link ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Edit short link', 'dashboard-short-links' ) . '</h1><p>' . esc_html__( 'That link no longer exists.', 'dashboard-short-links' ) . ' <a href="' . esc_url( $back ) . '">' . esc_html__( 'Back to all links', 'dashboard-short-links' ) . '</a></p></div>';
			return;
		}
		$flash  = self::take_flash();
		$values = isset( $flash['form'] ) ? $flash['form'] : array( 'target_url' => $link->target_url, 'slug' => $link->slug, 'title' => $link->title );
		$short  = DSHL_Settings::short_url( $link->slug );
		?>
		<div class="wrap dshl-wrap">
			<h1><?php esc_html_e( 'Edit short link', 'dashboard-short-links' ); ?></h1>
			<?php self::render_notice( $flash ); ?>
			<p>
				<a href="<?php echo esc_url( $short ); ?>" target="_blank" rel="noopener"><strong><?php echo esc_html( $short ); ?></strong></a>
				<?php echo self::copy_button( $short ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="dshl-by">
					<?php
					/* translators: 1: click count, 2: date */
					echo esc_html( sprintf( __( '%1$s clicks · last opened %2$s', 'dashboard-short-links' ), number_format_i18n( (int) $link->clicks ), $link->last_click_at ? get_date_from_gmt( $link->last_click_at, get_option( 'date_format' ) ) : __( 'never', 'dashboard-short-links' ) ) );
					?>
				</span>
			</p>
			<div class="dshl-card">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="dshl_update">
					<input type="hidden" name="id" value="<?php echo esc_attr( $link->id ); ?>">
					<?php wp_nonce_field( 'dshl_update' ); ?>
					<?php self::render_fields( $values, true ); ?>
					<p class="description dshl-warn"><?php esc_html_e( 'Changing the short code breaks the old short link for anyone who already has it. Changing the destination is safe: the same short link starts opening the new address.', 'dashboard-short-links' ); ?></p>
					<p class="submit">
						<?php submit_button( __( 'Save changes', 'dashboard-short-links' ), 'primary', 'submit', false ); ?>
						<a href="<?php echo esc_url( $back ); ?>" class="button"><?php esc_html_e( 'Cancel', 'dashboard-short-links' ); ?></a>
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
		$settings = DSHL_Settings::get();
		?>
		<div class="wrap dshl-wrap">
			<h1><?php esc_html_e( 'Short Links settings', 'dashboard-short-links' ); ?></h1>
			<?php self::render_notice( $flash ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="dshl_save_settings">
				<?php wp_nonce_field( 'dshl_save_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="dshl-prefix"><?php esc_html_e( 'Address prefix', 'dashboard-short-links' ); ?></label></th>
						<td>
							<input type="text" id="dshl-prefix" name="prefix" class="regular-text code" maxlength="32" required value="<?php echo esc_attr( $settings['prefix'] ); ?>">
							<p class="description">
								<?php esc_html_e( 'Short links look like', 'dashboard-short-links' ); ?>
								<code><?php echo esc_html( home_url( '/' ) ); ?><span id="dshl-prefix-preview"><?php echo esc_html( $settings['prefix'] ); ?></span>/abc123</code>.
								<?php esc_html_e( 'Changing it breaks every short link already shared.', 'dashboard-short-links' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Who can create links', 'dashboard-short-links' ); ?></th>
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
								<p class="description"><?php esc_html_e( 'Administrators always have access. Anyone with a short link can open it; it does not need a login.', 'dashboard-short-links' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'When uninstalling', 'dashboard-short-links' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="delete_on_uninstall" value="1" <?php checked( ! empty( $settings['delete_on_uninstall'] ) ); ?>>
								<?php esc_html_e( 'Delete all short links from the database when the plugin is deleted', 'dashboard-short-links' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Leave this off and your links survive a reinstall.', 'dashboard-short-links' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
