<?php
/**
 * Admin screens (Settings → Scrolling Announcement).
 *
 * @package HSAM
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'hsam_admin_menu' );
add_action( 'admin_enqueue_scripts', 'hsam_admin_assets' );
add_action( 'admin_post_hsam_save_scroll', 'hsam_handle_save_scroll' );
add_action( 'admin_post_hsam_save_fixed', 'hsam_handle_save_fixed' );
add_action( 'admin_post_hsam_delete', 'hsam_handle_delete' );
add_action( 'admin_post_hsam_save_settings', 'hsam_handle_save_settings' );
add_action( 'admin_post_hsam_import', 'hsam_handle_import' );
add_filter( 'plugin_action_links_' . plugin_basename( HSAM_FILE ), 'hsam_action_links' );

/**
 * Register the page.
 */
function hsam_admin_menu() {
	add_options_page(
		__( 'Scrolling Announcement', 'horizontal-scrolling-announcement-modernized' ),
		__( 'Scrolling Announcement', 'horizontal-scrolling-announcement-modernized' ),
		hsam_capability(),
		HSAM_SLUG,
		'hsam_admin_page'
	);
}

/**
 * "Settings" link on the Plugins screen.
 *
 * @param string[] $links Links.
 * @return string[]
 */
function hsam_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( hsam_admin_url() ) . '">' . esc_html__( 'Settings', 'horizontal-scrolling-announcement-modernized' ) . '</a>' );
	return $links;
}

/**
 * URL of a plugin admin view.
 *
 * @param array<string,scalar> $args Query args.
 * @return string
 */
function hsam_admin_url( array $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => HSAM_SLUG ), $args ), admin_url( 'options-general.php' ) );
}

/**
 * Stop unless the user may manage the plugin and the nonce is valid.
 *
 * @param string $action Nonce action.
 */
function hsam_check_request( $action ) {
	if ( ! current_user_can( hsam_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'horizontal-scrolling-announcement-modernized' ), 403 );
	}
	check_admin_referer( $action );
}

/**
 * Redirect back to the plugin page with a notice.
 *
 * @param string               $message Message key.
 * @param array<string,scalar> $args    Extra query args.
 */
function hsam_redirect( $message, array $args = array() ) {
	wp_safe_redirect( hsam_admin_url( array_merge( $args, array( 'hsam_msg' => $message ) ) ) );
	exit;
}

/**
 * Read a POST field as an unslashed string.
 *
 * @param string $key Field name.
 * @return string
 */
function hsam_post( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked by callers; sanitized by callers.
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
}

/**
 * Admin CSS/JS, only on this plugin's page.
 *
 * @param string $hook Current screen hook.
 */
function hsam_admin_assets( $hook ) {
	if ( 'settings_page_' . HSAM_SLUG !== $hook ) {
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_style( 'hsam-admin', HSAM_URL . 'assets/css/admin.css', array(), HSAM_VERSION );
	wp_enqueue_style( 'hsam-front', HSAM_URL . 'assets/css/front.css', array(), HSAM_VERSION );
	wp_enqueue_script( 'hsam-admin', HSAM_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), HSAM_VERSION, true );
	wp_localize_script(
		'hsam-admin',
		'hsamAdmin',
		array(
			'confirmDelete' => __( 'Delete this announcement?', 'horizontal-scrolling-announcement-modernized' ),
			'previewText'   => __( 'Preview of your announcement', 'horizontal-scrolling-announcement-modernized' ),
			'copied'        => __( 'Copied', 'horizontal-scrolling-announcement-modernized' ),
		)
	);
}

/*
 * ---------------------------------------------------------------------------
 * Form handlers
 * ---------------------------------------------------------------------------
 */

/**
 * Columns shared by both announcement types, from the submitted form.
 *
 * @return array<string,mixed>|WP_Error
 */
function hsam_common_fields_from_post() {
	$text = trim( wp_kses_post( hsam_post( 'content' ) ) );
	if ( '' === $text ) {
		return new WP_Error( 'text' );
	}

	$start = hsam_date_to_db( hsam_post( 'date_start' ), false );
	$end   = hsam_date_to_db( hsam_post( 'date_end' ), true );
	if ( $start && $end && $end < $start ) {
		return new WP_Error( 'dates' );
	}

	return array(
		'content'    => $text,
		'link'       => esc_url_raw( trim( hsam_post( 'link' ) ) ),
		'new_tab'    => '1' === hsam_post( 'new_tab' ) ? 1 : 0,
		'active'     => '1' === hsam_post( 'active' ) ? 1 : 0,
		'sort_order' => max( 1, absint( hsam_post( 'sort_order' ) ) ),
		'date_start' => $start,
		'date_end'   => $end,
	);
}

/**
 * Insert or update a row.
 *
 * @param int                 $id   Row ID (0 to insert).
 * @param array<string,mixed> $data Columns.
 * @return int Row ID.
 */
function hsam_save_row( $id, array $data ) {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	if ( $id && hsam_get( $id ) ) {
		$wpdb->update( hsam_table(), $data, array( 'id' => $id ) );
		return $id;
	}
	$data['created_at'] = current_time( 'mysql' );
	$wpdb->insert( hsam_table(), $data );
	// phpcs:enable
	return (int) $wpdb->insert_id;
}

/**
 * Save a scrolling announcement.
 */
function hsam_handle_save_scroll() {
	hsam_check_request( 'hsam_save_scroll' );
	$id   = absint( hsam_post( 'id' ) );
	$data = hsam_common_fields_from_post();

	if ( is_wp_error( $data ) ) {
		hsam_redirect( 'error_' . $data->get_error_code(), array( 'ac' => $id ? 'edit' : 'add', 'did' => $id ) );
	}

	$group             = sanitize_text_field( hsam_post( 'group_name' ) );
	$data['type']      = 'scroll';
	$data['group_name'] = '' === $group ? 'GROUP1' : $group;

	hsam_save_row( $id, $data );
	hsam_redirect( 'saved' );
}

/**
 * Save a fixed bar.
 */
function hsam_handle_save_fixed() {
	hsam_check_request( 'hsam_save_fixed' );
	$id   = absint( hsam_post( 'id' ) );
	$data = hsam_common_fields_from_post();

	if ( is_wp_error( $data ) ) {
		hsam_redirect( 'error_' . $data->get_error_code(), array( 'ac' => $id ? 'edit_fixed' : 'add_fixed', 'did' => $id ) );
	}

	$options = array();
	foreach ( array_keys( hsam_fixed_defaults() ) as $key ) {
		$options[ $key ] = hsam_post( 'opt_' . $key );
	}
	$data['type']       = 'fixed';
	$data['group_name'] = '';
	$data['options']    = wp_json_encode( hsam_sanitize_fixed_options( $options ) );

	hsam_save_row( $id, $data );
	hsam_redirect( 'saved' );
}

/**
 * Delete a row.
 */
function hsam_handle_delete() {
	$id = isset( $_GET['did'] ) ? absint( $_GET['did'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified below.
	hsam_check_request( 'hsam_delete_' . $id );
	global $wpdb;
	$wpdb->delete( hsam_table(), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	hsam_redirect( 'deleted' );
}

/**
 * Save the settings.
 */
function hsam_handle_save_settings() {
	hsam_check_request( 'hsam_save_settings' );

	$in = array();
	foreach ( array_keys( hsam_default_settings() ) as $key ) {
		$in[ $key ] = hsam_post( $key );
	}
	// Only administrators decide who else gets access.
	if ( ! current_user_can( 'manage_options' ) ) {
		$in['capability'] = hsam_capability();
	}

	update_option( 'hsam_settings', hsam_sanitize_settings( $in ) );
	hsam_redirect( 'settings_saved', array( 'ac' => 'set' ) );
}

/**
 * Import from the old plugin.
 */
function hsam_handle_import() {
	hsam_check_request( 'hsam_import' );
	$count = hsam_import_legacy( '1' === hsam_post( 'with_settings' ) );
	hsam_redirect( 'imported', array( 'n' => $count ) );
}

/*
 * ---------------------------------------------------------------------------
 * Views
 * ---------------------------------------------------------------------------
 */

/**
 * Page router.
 */
function hsam_admin_page() {
	if ( ! current_user_can( hsam_capability() ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only view selection.
	$view = isset( $_GET['ac'] ) ? sanitize_key( $_GET['ac'] ) : '';
	$id   = isset( $_GET['did'] ) ? absint( $_GET['did'] ) : 0;
	// phpcs:enable

	echo '<div class="wrap hsam-wrap">';
	hsam_admin_notice();

	switch ( $view ) {
		case 'add':
		case 'edit':
			hsam_view_scroll_form( $id );
			break;
		case 'add_fixed':
		case 'edit_fixed':
			hsam_view_fixed_form( $id );
			break;
		case 'set':
			hsam_view_settings();
			break;
		default:
			hsam_view_list();
	}

	printf(
		'<p class="hsam-footer">%s</p>',
		wp_kses_post(
			sprintf(
				/* translators: %s: developer link */
				__( 'Horizontal Scrolling Announcement – Modernized %1$s, maintained by %2$s.', 'horizontal-scrolling-announcement-modernized' ),
				esc_html( HSAM_VERSION ),
				'<a href="' . esc_url( HSAM_HOME ) . '" target="_blank" rel="noopener">Marko Idzan</a>'
			)
		)
	);
	echo '</div>';
}

/**
 * Notice after a redirect.
 */
function hsam_admin_notice() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$key = isset( $_GET['hsam_msg'] ) ? sanitize_key( $_GET['hsam_msg'] ) : '';
	$n   = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;
	// phpcs:enable
	$map = array(
		'saved'          => array( 'success', __( 'Announcement saved.', 'horizontal-scrolling-announcement-modernized' ) ),
		'deleted'        => array( 'success', __( 'Announcement deleted.', 'horizontal-scrolling-announcement-modernized' ) ),
		'settings_saved' => array( 'success', __( 'Settings saved.', 'horizontal-scrolling-announcement-modernized' ) ),
		/* translators: %d: number of announcements */
		'imported'       => array( 'success', sprintf( _n( '%d announcement imported from the old plugin.', '%d announcements imported from the old plugin.', $n, 'horizontal-scrolling-announcement-modernized' ), $n ) ),
		'error_text'     => array( 'error', __( 'Please enter the announcement text.', 'horizontal-scrolling-announcement-modernized' ) ),
		'error_dates'    => array( 'error', __( 'The expiration date must be after the start date.', 'horizontal-scrolling-announcement-modernized' ) ),
	);
	if ( isset( $map[ $key ] ) ) {
		printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $map[ $key ][0] ), esc_html( $map[ $key ][1] ) );
	}
}

/**
 * Load a row for a form, or defaults for a new one.
 *
 * @param int    $id   Row ID.
 * @param string $type 'scroll' or 'fixed'.
 * @return array<string,mixed>
 */
function hsam_form_row( $id, $type ) {
	$row = $id ? hsam_get( $id ) : null;
	return $row ? $row : array(
		'id'         => 0,
		'type'       => $type,
		'content'    => '',
		'link'       => '',
		'new_tab'    => 0,
		'active'     => 1,
		'sort_order' => 1,
		'group_name' => 'GROUP1',
		'date_start' => null,
		'date_end'   => null,
		'options'    => '',
	);
}

/**
 * Delete link for a row.
 *
 * @param int $id Row ID.
 * @return string
 */
function hsam_delete_url( $id ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=hsam_delete&did=' . $id ), 'hsam_delete_' . $id );
}

/**
 * A copyable shortcode.
 *
 * @param string $shortcode Shortcode text.
 * @return string
 */
function hsam_copy_code( $shortcode ) {
	return sprintf(
		'<code class="hsam-copy" tabindex="0" role="button" title="%2$s">%1$s</code>',
		esc_html( $shortcode ),
		esc_attr__( 'Click to copy', 'horizontal-scrolling-announcement-modernized' )
	);
}

/**
 * Main list of announcements.
 */
function hsam_view_list() {
	global $wpdb;
	$table = hsam_table();
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$scroll = $wpdb->get_results( "SELECT * FROM {$table} WHERE type = 'scroll' ORDER BY group_name, sort_order, id", ARRAY_A );
	$fixed  = $wpdb->get_results( "SELECT * FROM {$table} WHERE type = 'fixed' ORDER BY sort_order, id", ARRAY_A );
	$groups = $wpdb->get_col( "SELECT DISTINCT group_name FROM {$table} WHERE type = 'scroll' ORDER BY group_name" );
	// phpcs:enable

	hsam_view_import_box();

	$yes_no = static function ( $r ) {
		return $r['active'] ? esc_html__( 'Yes', 'horizontal-scrolling-announcement-modernized' ) : esc_html__( 'No', 'horizontal-scrolling-announcement-modernized' );
	};
	?>
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Scrolling announcements', 'horizontal-scrolling-announcement-modernized' ); ?></h1>
	<a class="page-title-action" href="<?php echo esc_url( hsam_admin_url( array( 'ac' => 'add' ) ) ); ?>"><?php esc_html_e( 'Add New', 'horizontal-scrolling-announcement-modernized' ); ?></a>
	<a class="page-title-action" href="<?php echo esc_url( hsam_admin_url( array( 'ac' => 'set' ) ) ); ?>"><?php esc_html_e( 'Settings', 'horizontal-scrolling-announcement-modernized' ); ?></a>
	<hr class="wp-header-end">

	<?php
	hsam_list_table(
		$scroll,
		'edit',
		array(
			__( 'Group', 'horizontal-scrolling-announcement-modernized' )     => static function ( $r ) {
				return esc_html( $r['group_name'] );
			},
			__( 'Shortcode', 'horizontal-scrolling-announcement-modernized' ) => static function ( $r ) {
				return hsam_copy_code( '[hsa-ticker group="' . $r['group_name'] . '"]' );
			},
			__( 'Shown', 'horizontal-scrolling-announcement-modernized' )     => $yes_no,
		)
	);
	?>

	<div class="hsam-howto">
		<h2><?php esc_html_e( 'How the ticker is shown', 'horizontal-scrolling-announcement-modernized' ); ?></h2>
		<p>
			<strong><?php esc_html_e( 'Current setting:', 'horizontal-scrolling-announcement-modernized' ); ?></strong>
			<?php echo esc_html( hsam_auto_modes()[ hsam_setting( 'auto_mode' ) ] ); ?>
			– <a href="<?php echo esc_url( hsam_admin_url( array( 'ac' => 'set' ) ) . '#hsam-placement' ); ?>"><?php esc_html_e( 'change', 'horizontal-scrolling-announcement-modernized' ); ?></a>
		</p>
		<ol>
			<li><?php esc_html_e( 'Shortcode in a post, page or block (click to copy):', 'horizontal-scrolling-announcement-modernized' ); ?>
				<?php
				echo hsam_copy_code( '[hsa-ticker]' ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in hsam_copy_code().
				foreach ( $groups as $g ) {
					echo hsam_copy_code( '[hsa-ticker group="' . $g . '"]' ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
				<br><span class="description"><?php esc_html_e( 'Optional attributes: scrollamount, scrolldelay, direction="left|right", style. Old [horizontal-scrolling] shortcodes keep working once the old plugin is deactivated.', 'horizontal-scrolling-announcement-modernized' ); ?></span>
			</li>
			<li><?php esc_html_e( 'Widget: "Scrolling Announcement (Modernized)" under Appearance → Widgets.', 'horizontal-scrolling-announcement-modernized' ); ?></li>
			<li><?php esc_html_e( 'Theme code:', 'horizontal-scrolling-announcement-modernized' ); ?> <?php echo hsam_copy_code( "<?php echo do_shortcode( '[hsa-ticker group=\"GROUP1\"]' ); ?>" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
			<li><?php esc_html_e( 'Automatically on every page: choose a placement under Settings.', 'horizontal-scrolling-announcement-modernized' ); ?></li>
		</ol>
	</div>

	<h1 class="wp-heading-inline"><?php esc_html_e( 'Fixed announcement bars', 'horizontal-scrolling-announcement-modernized' ); ?></h1>
	<a class="page-title-action" href="<?php echo esc_url( hsam_admin_url( array( 'ac' => 'add_fixed' ) ) ); ?>"><?php esc_html_e( 'Add New', 'horizontal-scrolling-announcement-modernized' ); ?></a>
	<p class="description"><?php esc_html_e( 'Fixed bars are added to the top or bottom of your pages automatically; no shortcode needed.', 'horizontal-scrolling-announcement-modernized' ); ?></p>
	<?php
	$where_labels = array(
		'all'  => __( 'Whole site', 'horizontal-scrolling-announcement-modernized' ),
		'home' => __( 'Home page', 'horizontal-scrolling-announcement-modernized' ),
		'ids'  => __( 'Selected pages', 'horizontal-scrolling-announcement-modernized' ),
	);
	hsam_list_table(
		$fixed,
		'edit_fixed',
		array(
			__( 'Shown on', 'horizontal-scrolling-announcement-modernized' ) => static function ( $r ) use ( $where_labels ) {
				$o = hsam_decode_fixed_options( $r['options'] );
				return esc_html( $where_labels[ $o['display_on'] ] . ( 'ids' === $o['display_on'] ? ' (' . $o['post_ids'] . ')' : '' ) );
			},
			__( 'Shown', 'horizontal-scrolling-announcement-modernized' )    => $yes_no,
		)
	);
}

/**
 * "Import from the old plugin" box, shown while there is something to import.
 */
function hsam_view_import_box() {
	if ( ! hsam_legacy_table_exists() ) {
		return;
	}
	$pending = count( hsam_legacy_pending_rows() );
	$done    = count( hsam_imported_legacy_ids() );
	if ( ! $pending && ! hsam_legacy_plugin_active() ) {
		return;
	}
	?>
	<div class="notice notice-info hsam-import">
		<h2><?php esc_html_e( 'Migrating from the old "Horizontal scrolling announcement" plugin', 'horizontal-scrolling-announcement-modernized' ); ?></h2>
		<?php if ( $pending ) : ?>
			<p>
				<?php
				/* translators: %d: number of announcements */
				echo esc_html( sprintf( _n( 'The old plugin has %d announcement that is not imported yet.', 'The old plugin has %d announcements that are not imported yet.', $pending, 'horizontal-scrolling-announcement-modernized' ), $pending ) );
				?>
				<?php esc_html_e( 'Importing copies them; the old plugin and its data are left unchanged.', 'horizontal-scrolling-announcement-modernized' ); ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hsam_import">
				<?php wp_nonce_field( 'hsam_import' ); ?>
				<p><label><input type="checkbox" name="with_settings" value="1" <?php checked( 0 === $done ); ?>> <?php esc_html_e( 'Also copy its settings (speed, direction, style, social links)', 'horizontal-scrolling-announcement-modernized' ); ?></label></p>
				<?php submit_button( __( 'Import from old plugin', 'horizontal-scrolling-announcement-modernized' ), 'secondary', 'submit', false ); ?>
			</form>
		<?php else : ?>
			<p><?php esc_html_e( 'Everything from the old plugin has been imported.', 'horizontal-scrolling-announcement-modernized' ); ?></p>
		<?php endif; ?>
		<?php if ( hsam_legacy_plugin_active() ) : ?>
			<p>
				<strong><?php esc_html_e( 'The old plugin is still active.', 'horizontal-scrolling-announcement-modernized' ); ?></strong>
				<?php esc_html_e( 'Version 9.x of it loads scripts from an outside server (juliencayzac.me) into your admin area. Once you have checked the imported announcements, deactivate and delete it under Plugins. Your existing [horizontal-scrolling] shortcodes will then be handled by this plugin. Its fixed bars may show twice until then.', 'horizontal-scrolling-announcement-modernized' ); ?>
			</p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Render a list table.
 *
 * @param array<int,array<string,mixed>> $rows    Rows.
 * @param string                          $edit_ac Edit view key.
 * @param array<string,callable>          $extra   Extra columns: label => renderer.
 */
function hsam_list_table( array $rows, $edit_ac, array $extra ) {
	?>
	<table class="widefat striped hsam-table">
		<thead>
			<tr>
				<th scope="col" class="column-primary"><?php esc_html_e( 'Announcement', 'horizontal-scrolling-announcement-modernized' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Order', 'horizontal-scrolling-announcement-modernized' ); ?></th>
				<?php foreach ( array_keys( $extra ) as $label ) : ?>
					<th scope="col"><?php echo esc_html( $label ); ?></th>
				<?php endforeach; ?>
				<th scope="col"><?php esc_html_e( 'Start', 'horizontal-scrolling-announcement-modernized' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Expires', 'horizontal-scrolling-announcement-modernized' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( ! $rows ) : ?>
			<tr><td colspan="<?php echo (int) ( 4 + count( $extra ) ); ?>"><?php esc_html_e( 'No announcements yet.', 'horizontal-scrolling-announcement-modernized' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $rows as $r ) : ?>
			<tr>
				<td class="column-primary">
					<?php echo wp_kses_post( $r['content'] ); ?>
					<div class="row-actions">
						<span class="edit"><a href="<?php echo esc_url( hsam_admin_url( array( 'ac' => $edit_ac, 'did' => (int) $r['id'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'horizontal-scrolling-announcement-modernized' ); ?></a> | </span>
						<span class="trash"><a class="hsam-delete" href="<?php echo esc_url( hsam_delete_url( (int) $r['id'] ) ); ?>"><?php esc_html_e( 'Delete', 'horizontal-scrolling-announcement-modernized' ); ?></a></span>
					</div>
				</td>
				<td><?php echo (int) $r['sort_order']; ?></td>
				<?php foreach ( $extra as $render ) : ?>
					<td><?php echo $render( $r ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- renderers escape. ?></td>
				<?php endforeach; ?>
				<td><?php echo esc_html( hsam_date_from_db( $r['date_start'] ) ? hsam_date_from_db( $r['date_start'] ) : '—' ); ?></td>
				<td><?php echo esc_html( hsam_date_from_db( $r['date_end'] ) ? hsam_date_from_db( $r['date_end'] ) : '—' ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Fields shared by both edit forms.
 *
 * @param array<string,mixed> $row Row.
 */
function hsam_common_form_fields( array $row ) {
	?>
	<tr>
		<th scope="row"><label for="hsam_content"><?php esc_html_e( 'Announcement text', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
		<td>
			<textarea name="content" id="hsam_content" rows="4" class="large-text" required><?php echo esc_textarea( $row['content'] ); ?></textarea>
			<p class="description"><?php esc_html_e( 'Basic HTML is allowed.', 'horizontal-scrolling-announcement-modernized' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="link"><?php esc_html_e( 'Link', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
		<td>
			<input type="url" name="link" id="link" class="large-text" maxlength="1024" placeholder="https://" value="<?php echo esc_attr( $row['link'] ); ?>">
			<p><label><input type="checkbox" name="new_tab" value="1" <?php checked( (int) $row['new_tab'], 1 ); ?>> <?php esc_html_e( 'Open the link in a new tab', 'horizontal-scrolling-announcement-modernized' ); ?></label></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Status', 'horizontal-scrolling-announcement-modernized' ); ?></th>
		<td><label><input type="checkbox" name="active" value="1" <?php checked( (int) $row['active'], 1 ); ?>> <?php esc_html_e( 'Show this announcement', 'horizontal-scrolling-announcement-modernized' ); ?></label></td>
	</tr>
	<tr>
		<th scope="row"><label for="sort_order"><?php esc_html_e( 'Order', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
		<td><input type="number" min="1" max="999" name="sort_order" id="sort_order" class="small-text" value="<?php echo (int) $row['sort_order']; ?>"></td>
	</tr>
	<tr>
		<th scope="row"><label for="date_start"><?php esc_html_e( 'Start date', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
		<td>
			<input type="date" name="date_start" id="date_start" value="<?php echo esc_attr( hsam_date_from_db( $row['date_start'] ) ); ?>">
			<p class="description"><?php esc_html_e( 'Leave empty to show it right away.', 'horizontal-scrolling-announcement-modernized' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="date_end"><?php esc_html_e( 'Expiration date', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
		<td>
			<input type="date" name="date_end" id="date_end" value="<?php echo esc_attr( hsam_date_from_db( $row['date_end'] ) ); ?>">
			<p class="description"><?php esc_html_e( 'Shown up to and including this day. Leave empty to never expire.', 'horizontal-scrolling-announcement-modernized' ); ?></p>
		</td>
	</tr>
	<?php
}

/**
 * Start of an edit form.
 *
 * @param string $action admin-post action.
 * @param int    $id     Row ID.
 * @param string $title  Heading.
 */
function hsam_form_open( $action, $id, $title ) {
	?>
	<h1><?php echo esc_html( $title ); ?></h1>
	<p><a href="<?php echo esc_url( hsam_admin_url() ); ?>">&larr; <?php esc_html_e( 'Back to the list', 'horizontal-scrolling-announcement-modernized' ); ?></a></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="hsam-form">
		<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
		<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
		<?php wp_nonce_field( $action ); ?>
	<?php
}

/**
 * Edit form for a scrolling announcement.
 *
 * @param int $id Row ID (0 for new).
 */
function hsam_view_scroll_form( $id ) {
	global $wpdb;
	$row = hsam_form_row( $id, 'scroll' );
	if ( 'fixed' === $row['type'] ) {
		hsam_view_fixed_form( $id );
		return;
	}
	$table = hsam_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$groups = $wpdb->get_col( "SELECT DISTINCT group_name FROM {$table} WHERE type = 'scroll' ORDER BY group_name" );

	hsam_form_open( 'hsam_save_scroll', (int) $row['id'], $row['id'] ? __( 'Edit scrolling announcement', 'horizontal-scrolling-announcement-modernized' ) : __( 'Add scrolling announcement', 'horizontal-scrolling-announcement-modernized' ) );
	?>
	<table class="form-table" role="presentation">
		<?php hsam_common_form_fields( $row ); ?>
		<tr>
			<th scope="row"><label for="group_name"><?php esc_html_e( 'Group', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
			<td>
				<input type="text" name="group_name" id="group_name" list="hsam_groups" maxlength="100" value="<?php echo esc_attr( $row['group_name'] ); ?>">
				<datalist id="hsam_groups">
					<?php foreach ( $groups as $g ) : ?>
						<option value="<?php echo esc_attr( $g ); ?>"></option>
					<?php endforeach; ?>
				</datalist>
				<p class="description"><?php esc_html_e( 'Use the same group name in the shortcode, widget or automatic placement, e.g. GROUP1.', 'horizontal-scrolling-announcement-modernized' ); ?></p>
			</td>
		</tr>
	</table>
	<?php submit_button(); ?>
	</form>
	<?php
}

/**
 * A <select> for a fixed bar option or setting.
 *
 * @param string               $name    Field name.
 * @param string               $current Current value.
 * @param array<string,string> $choices Value => label.
 */
function hsam_select( $name, $current, array $choices ) {
	printf( '<select name="%1$s" id="%1$s">', esc_attr( $name ) );
	foreach ( $choices as $value => $label ) {
		printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $label ) );
	}
	echo '</select>';
}

/**
 * A checkbox for a fixed bar option.
 *
 * @param string $key     Option key.
 * @param bool   $checked Current value.
 * @param string $label   Label.
 */
function hsam_checkbox( $key, $checked, $label ) {
	printf(
		'<label><input type="checkbox" name="opt_%1$s" id="opt_%1$s" value="1" %2$s> %3$s</label><br>',
		esc_attr( $key ),
		checked( $checked, true, false ),
		esc_html( $label )
	);
}

/**
 * A colour field for a fixed bar option.
 *
 * @param string $key   Option key.
 * @param string $value Current value.
 */
function hsam_color_field( $key, $value ) {
	printf( '<input type="text" class="hsam-color" name="opt_%1$s" id="opt_%1$s" value="%2$s">', esc_attr( $key ), esc_attr( $value ) );
}

/**
 * Edit form for a fixed bar.
 *
 * @param int $id Row ID (0 for new).
 */
function hsam_view_fixed_form( $id ) {
	$row = hsam_form_row( $id, 'fixed' );
	$o   = $row['id'] ? hsam_decode_fixed_options( $row['options'] ) : hsam_fixed_defaults();

	hsam_form_open( 'hsam_save_fixed', (int) $row['id'], $row['id'] ? __( 'Edit fixed bar', 'horizontal-scrolling-announcement-modernized' ) : __( 'Add fixed bar', 'horizontal-scrolling-announcement-modernized' ) );
	?>
	<div class="hsam-preview-wrap">
		<strong><?php esc_html_e( 'Preview', 'horizontal-scrolling-announcement-modernized' ); ?></strong>
		<div id="hsam-preview" class="hsam-fixed-bar"><div class="hsam-fixed-bar__content"></div></div>
	</div>

	<h2><?php esc_html_e( 'Content', 'horizontal-scrolling-announcement-modernized' ); ?></h2>
	<table class="form-table" role="presentation">
		<?php hsam_common_form_fields( $row ); ?>
	</table>

	<h2><?php esc_html_e( 'Appearance', 'horizontal-scrolling-announcement-modernized' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Location', 'horizontal-scrolling-announcement-modernized' ); ?></th>
			<td>
				<?php
				hsam_select(
					'opt_location',
					$o['location'],
					array(
						'top'    => __( 'Top of the page', 'horizontal-scrolling-announcement-modernized' ),
						'bottom' => __( 'Bottom of the page', 'horizontal-scrolling-announcement-modernized' ),
					)
				);
				hsam_select(
					'opt_position',
					$o['position'],
					array(
						'fixed'    => __( 'Stays visible while scrolling', 'horizontal-scrolling-announcement-modernized' ),
						'absolute' => __( 'Scrolls away with the page', 'horizontal-scrolling-announcement-modernized' ),
					)
				);
				?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Text alignment', 'horizontal-scrolling-announcement-modernized' ); ?></th>
			<td>
				<?php
				hsam_select(
					'opt_text_align',
					$o['text_align'],
					array(
						'center'  => __( 'Center', 'horizontal-scrolling-announcement-modernized' ),
						'left'    => __( 'Left', 'horizontal-scrolling-announcement-modernized' ),
						'right'   => __( 'Right', 'horizontal-scrolling-announcement-modernized' ),
						'justify' => __( 'Justify', 'horizontal-scrolling-announcement-modernized' ),
					)
				);
				?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Text color', 'horizontal-scrolling-announcement-modernized' ); ?></th>
			<td><?php hsam_color_field( 'text_color', $o['text_color'] ); ?></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Background color', 'horizontal-scrolling-announcement-modernized' ); ?></th>
			<td><?php hsam_color_field( 'bg_color', $o['bg_color'] ); ?></td>
		</tr>
		<tr>
			<th scope="row"><label for="opt_font_size"><?php esc_html_e( 'Font size (px)', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
			<td>
				<input type="number" min="8" max="72" name="opt_font_size" id="opt_font_size" class="small-text" value="<?php echo (int) $o['font_size']; ?>">
				<?php hsam_checkbox( 'bold', $o['bold'], __( 'Bold text', 'horizontal-scrolling-announcement-modernized' ) ); ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="opt_css_class"><?php esc_html_e( 'Extra CSS classes', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
			<td><input type="text" name="opt_css_class" id="opt_css_class" class="regular-text" value="<?php echo esc_attr( $o['css_class'] ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="opt_custom_css"><?php esc_html_e( 'Extra inline CSS', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
			<td><input type="text" name="opt_custom_css" id="opt_custom_css" class="large-text code" placeholder="padding: 8px 0; border-bottom: 1px solid #000;" value="<?php echo esc_attr( $o['custom_css'] ); ?>"></td>
		</tr>
	</table>

	<h2><?php esc_html_e( 'Call-to-action button', 'horizontal-scrolling-announcement-modernized' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="opt_cta_text"><?php esc_html_e( 'Button text', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
			<td><input type="text" name="opt_cta_text" id="opt_cta_text" class="regular-text" value="<?php echo esc_attr( $o['cta_text'] ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="opt_cta_link"><?php esc_html_e( 'Button link', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
			<td><input type="url" name="opt_cta_link" id="opt_cta_link" class="large-text" placeholder="https://" value="<?php echo esc_attr( $o['cta_link'] ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Button position', 'horizontal-scrolling-announcement-modernized' ); ?></th>
			<td>
				<?php
				hsam_select(
					'opt_cta_position',
					$o['cta_position'],
					array(
						'after'  => __( 'After the text', 'horizontal-scrolling-announcement-modernized' ),
						'before' => __( 'Before the text', 'horizontal-scrolling-announcement-modernized' ),
					)
				);
				?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Button color', 'horizontal-scrolling-announcement-modernized' ); ?></th>
			<td><?php hsam_color_field( 'button_color', $o['button_color'] ); ?></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Button text color', 'horizontal-scrolling-announcement-modernized' ); ?></th>
			<td><?php hsam_color_field( 'button_text_color', $o['button_text_color'] ); ?></td>
		</tr>
	</table>

	<h2><?php esc_html_e( 'Where to show it', 'horizontal-scrolling-announcement-modernized' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Pages', 'horizontal-scrolling-announcement-modernized' ); ?></th>
			<td>
				<?php
				hsam_select(
					'opt_display_on',
					$o['display_on'],
					array(
						'all'  => __( 'Whole site', 'horizontal-scrolling-announcement-modernized' ),
						'home' => __( 'Home page only', 'horizontal-scrolling-announcement-modernized' ),
						'ids'  => __( 'Only these posts/pages', 'horizontal-scrolling-announcement-modernized' ),
					)
				);
				?>
				<p><input type="text" name="opt_post_ids" id="opt_post_ids" class="regular-text" placeholder="12, 34, 56" value="<?php echo esc_attr( $o['post_ids'] ); ?>"></p>
				<p class="description"><?php esc_html_e( 'Post or page IDs, separated by commas (used with "Only these posts/pages").', 'horizontal-scrolling-announcement-modernized' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Visitors', 'horizontal-scrolling-announcement-modernized' ); ?></th>
			<td>
				<?php
				hsam_checkbox( 'show_only_mobile', $o['show_only_mobile'], __( 'Only on mobile devices', 'horizontal-scrolling-announcement-modernized' ) );
				hsam_checkbox( 'hide_on_mobile', $o['hide_on_mobile'], __( 'Hide on mobile devices', 'horizontal-scrolling-announcement-modernized' ) );
				hsam_checkbox( 'show_only_google', $o['show_only_google'], __( 'Only for visitors coming from Google', 'horizontal-scrolling-announcement-modernized' ) );
				?>
				<p class="description"><?php esc_html_e( 'These checks happen on the server, so a page cache (e.g. WP Rocket) can serve the wrong variant.', 'horizontal-scrolling-announcement-modernized' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Social icons', 'horizontal-scrolling-announcement-modernized' ); ?></th>
			<td>
				<?php
				hsam_checkbox( 'show_social_icons', $o['show_social_icons'], __( 'Show social icons (links are set under Settings)', 'horizontal-scrolling-announcement-modernized' ) );
				hsam_select(
					'opt_social_icons_align',
					$o['social_icons_align'],
					array(
						'right' => __( 'Right', 'horizontal-scrolling-announcement-modernized' ),
						'left'  => __( 'Left', 'horizontal-scrolling-announcement-modernized' ),
					)
				);
				?>
			</td>
		</tr>
	</table>
	<?php submit_button(); ?>
	</form>
	<?php
}

/**
 * Settings page.
 */
function hsam_view_settings() {
	global $wpdb;
	$s     = hsam_settings();
	$table = hsam_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$groups = $wpdb->get_col( "SELECT DISTINCT group_name FROM {$table} WHERE type = 'scroll' ORDER BY group_name" );

	$group_choices = array( '' => __( 'All groups', 'horizontal-scrolling-announcement-modernized' ) );
	foreach ( $groups as $g ) {
		$group_choices[ $g ] = $g;
	}
	if ( '' !== $s['auto_group'] && ! isset( $group_choices[ $s['auto_group'] ] ) ) {
		$group_choices[ $s['auto_group'] ] = $s['auto_group'];
	}
	?>
	<h1><?php esc_html_e( 'Scrolling Announcement settings', 'horizontal-scrolling-announcement-modernized' ); ?></h1>
	<p><a href="<?php echo esc_url( hsam_admin_url() ); ?>">&larr; <?php esc_html_e( 'Back to the list', 'horizontal-scrolling-announcement-modernized' ); ?></a></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="hsam_save_settings">
		<?php wp_nonce_field( 'hsam_save_settings' ); ?>

		<h2 id="hsam-placement"><?php esc_html_e( 'Where the ticker appears', 'horizontal-scrolling-announcement-modernized' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Placement', 'horizontal-scrolling-announcement-modernized' ); ?></th>
				<td>
					<fieldset>
						<?php foreach ( hsam_auto_modes() as $mode => $label ) : ?>
							<label><input type="radio" name="auto_mode" value="<?php echo esc_attr( $mode ); ?>" <?php checked( $s['auto_mode'], $mode ); ?>> <?php echo esc_html( $label ); ?></label><br>
						<?php endforeach; ?>
					</fieldset>
					<p class="description"><?php esc_html_e( 'Shortcodes, widgets and theme code always work. "Top of every page" needs a theme that supports wp_body_open (all current themes do).', 'horizontal-scrolling-announcement-modernized' ); ?></p>
				</td>
			</tr>
			<tr class="hsam-auto-only">
				<th scope="row"><label for="auto_group"><?php esc_html_e( 'Group to show', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
				<td><?php hsam_select( 'auto_group', $s['auto_group'], $group_choices ); ?></td>
			</tr>
			<tr class="hsam-auto-only">
				<th scope="row"><label for="auto_where"><?php esc_html_e( 'On which pages', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
				<td>
					<?php
					hsam_select(
						'auto_where',
						$s['auto_where'],
						array(
							'all'      => __( 'Every page', 'horizontal-scrolling-announcement-modernized' ),
							'home'     => __( 'Home page only', 'horizontal-scrolling-announcement-modernized' ),
							'singular' => __( 'Single posts and pages only', 'horizontal-scrolling-announcement-modernized' ),
						)
					);
					?>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Ticker defaults', 'horizontal-scrolling-announcement-modernized' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="scroll_amount"><?php esc_html_e( 'Scroll amount', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
				<td><input type="number" min="1" max="999" name="scroll_amount" id="scroll_amount" class="small-text" value="<?php echo (int) $s['scroll_amount']; ?>">
				<p class="description"><?php esc_html_e( 'Pixels per step; higher is faster. Default 2.', 'horizontal-scrolling-announcement-modernized' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><label for="scroll_delay"><?php esc_html_e( 'Scroll delay (ms)', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
				<td><input type="number" min="1" max="999" name="scroll_delay" id="scroll_delay" class="small-text" value="<?php echo (int) $s['scroll_delay']; ?>">
				<p class="description"><?php esc_html_e( 'Time between steps; values under 60 behave like 60, as in the old plugin. Default 5.', 'horizontal-scrolling-announcement-modernized' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><label for="direction"><?php esc_html_e( 'Direction', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
				<td>
					<?php
					hsam_select(
						'direction',
						$s['direction'],
						array(
							'left'  => __( 'Right to left', 'horizontal-scrolling-announcement-modernized' ),
							'right' => __( 'Left to right', 'horizontal-scrolling-announcement-modernized' ),
						)
					);
					?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="style"><?php esc_html_e( 'Ticker inline CSS', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
				<td><input type="text" name="style" id="style" class="large-text code" placeholder="color:#c00; font-weight:bold;" value="<?php echo esc_attr( $s['style'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="empty_text"><?php esc_html_e( 'Text when there is no announcement', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
				<td><input type="text" name="empty_text" id="empty_text" class="large-text" value="<?php echo esc_attr( $s['empty_text'] ); ?>">
				<p class="description"><?php esc_html_e( 'Leave empty to show nothing.', 'horizontal-scrolling-announcement-modernized' ); ?></p></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Social links for fixed bars', 'horizontal-scrolling-announcement-modernized' ); ?></h2>
		<table class="form-table" role="presentation">
			<?php
			foreach ( array(
				'facebook_url' => 'Facebook',
				'youtube_url'  => 'YouTube',
				'x_url'        => 'X (Twitter)',
			) as $key => $label ) :
				?>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
					<td><input type="url" name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $key ); ?>" class="large-text" placeholder="https://" value="<?php echo esc_attr( $s[ $key ] ); ?>"></td>
				</tr>
			<?php endforeach; ?>
		</table>

		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<h2><?php esc_html_e( 'Access', 'horizontal-scrolling-announcement-modernized' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="capability"><?php esc_html_e( 'Who can manage announcements', 'horizontal-scrolling-announcement-modernized' ); ?></label></th>
					<td>
						<?php
						hsam_select(
							'capability',
							hsam_capability(),
							array(
								'manage_options'    => __( 'Administrators', 'horizontal-scrolling-announcement-modernized' ),
								'edit_others_pages' => __( 'Administrators and editors', 'horizontal-scrolling-announcement-modernized' ),
								'edit_posts'        => __( 'Administrators, editors, authors and contributors', 'horizontal-scrolling-announcement-modernized' ),
							)
						);
						?>
					</td>
				</tr>
			</table>
		<?php endif; ?>

		<?php submit_button(); ?>
	</form>
	<?php
}
