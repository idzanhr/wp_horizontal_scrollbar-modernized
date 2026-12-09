<?php
/**
 * Admin screens (Settings → Horizontal Scrolling).
 *
 * @package HorizontalScrollingAnnouncement
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'hsa_admin_menu' );
add_action( 'admin_enqueue_scripts', 'hsa_admin_assets' );
add_action( 'admin_post_hsa_save_scroll', 'hsa_handle_save_scroll' );
add_action( 'admin_post_hsa_save_fixed', 'hsa_handle_save_fixed' );
add_action( 'admin_post_hsa_delete', 'hsa_handle_delete' );
add_action( 'admin_post_hsa_save_settings', 'hsa_handle_save_settings' );
add_filter( 'plugin_action_links_' . plugin_basename( HSA_FILE ), 'hsa_action_links' );

/**
 * Register the page.
 */
function hsa_admin_menu() {
	add_options_page(
		__( 'Horizontal Scrolling Announcement', 'horizontal-scrolling-announcement' ),
		__( 'Horizontal Scrolling', 'horizontal-scrolling-announcement' ),
		hsa_capability(),
		HSA_SLUG,
		'hsa_admin_page'
	);
}

/**
 * "Settings" link on the Plugins screen.
 *
 * @param string[] $links Links.
 * @return string[]
 */
function hsa_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( hsa_admin_url() ) . '">' . esc_html__( 'Settings', 'horizontal-scrolling-announcement' ) . '</a>' );
	return $links;
}

/**
 * URL of a plugin admin view.
 *
 * @param array<string,scalar> $args Query args.
 * @return string
 */
function hsa_admin_url( array $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => HSA_SLUG ), $args ), admin_url( 'options-general.php' ) );
}

/**
 * Stop unless the user may manage the plugin and the nonce is valid.
 *
 * @param string $action Nonce action.
 */
function hsa_check_request( $action ) {
	if ( ! current_user_can( hsa_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'horizontal-scrolling-announcement' ), 403 );
	}
	check_admin_referer( $action );
}

/**
 * Redirect back to the plugin page with a notice.
 *
 * @param string               $message Message key.
 * @param array<string,scalar> $args    Extra query args.
 */
function hsa_redirect( $message, array $args = array() ) {
	wp_safe_redirect( hsa_admin_url( array_merge( $args, array( 'hsa_msg' => $message ) ) ) );
	exit;
}

/**
 * Read a POST field as an unslashed string.
 *
 * @param string $key Field name.
 * @return string
 */
function hsa_post( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by the callers.
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
}

/**
 * Admin CSS/JS, only on this plugin's page.
 *
 * @param string $hook Current screen hook.
 */
function hsa_admin_assets( $hook ) {
	if ( 'settings_page_' . HSA_SLUG !== $hook ) {
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_style( 'hsa-admin', HSA_URL . 'assets/css/admin.css', array(), HSA_VERSION );
	wp_enqueue_style( 'hsa-front', HSA_URL . 'assets/css/front.css', array(), HSA_VERSION );
	wp_enqueue_script( 'hsa-admin', HSA_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), HSA_VERSION, true );
	wp_localize_script(
		'hsa-admin',
		'hsaAdmin',
		array(
			'confirmDelete' => __( 'Delete this announcement?', 'horizontal-scrolling-announcement' ),
			'previewText'   => __( 'Preview of your announcement', 'horizontal-scrolling-announcement' ),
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
function hsa_common_fields_from_post() {
	$text = trim( wp_kses_post( hsa_post( 'hsa_text' ) ) );
	if ( '' === $text ) {
		return new WP_Error( 'text' );
	}
	$target = '_blank' === hsa_post( 'hsa_target' ) ? '_blank' : '_self';

	$start = hsa_date_to_db( hsa_post( 'hsa_datestart' ), false );
	$end   = hsa_date_to_db( hsa_post( 'hsa_dateend' ), true );
	if ( $start && $end && $end < $start ) {
		return new WP_Error( 'dates' );
	}

	return array(
		'hsa_text'      => $text,
		'hsa_link'      => esc_url_raw( trim( hsa_post( 'hsa_link' ) ) ),
		'hsa_target'    => $target,
		'hsa_status'    => 'YES' === hsa_post( 'hsa_status' ) ? 'YES' : 'NO',
		'hsa_order'     => max( 1, absint( hsa_post( 'hsa_order' ) ) ),
		'hsa_datestart' => $start,
		'hsa_dateend'   => $end,
	);
}

/**
 * Insert or update a row.
 *
 * @param int                 $id   Row ID (0 to insert).
 * @param array<string,mixed> $data Columns.
 * @return int Row ID.
 */
function hsa_save_row( $id, array $data ) {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	if ( $id && hsa_get( $id ) ) {
		$wpdb->update( hsa_table(), $data, array( 'hsa_id' => $id ) );
		return $id;
	}
	$data['hsa_date'] = current_time( 'mysql' );
	$wpdb->insert( hsa_table(), $data );
	// phpcs:enable
	return (int) $wpdb->insert_id;
}

/**
 * Save a scrolling announcement.
 */
function hsa_handle_save_scroll() {
	hsa_check_request( 'hsa_save_scroll' );
	$id   = absint( hsa_post( 'hsa_id' ) );
	$data = hsa_common_fields_from_post();

	if ( is_wp_error( $data ) ) {
		hsa_redirect( 'error_' . $data->get_error_code(), array( 'ac' => 'edit', 'did' => $id ) );
	}

	$group = sanitize_text_field( hsa_post( 'hsa_group' ) );
	if ( '' === $group ) {
		$group = 'GROUP1';
	}
	if ( HSA_FIXED_GROUP === strtolower( $group ) ) {
		hsa_redirect( 'error_group', array( 'ac' => 'edit', 'did' => $id ) );
	}
	$data['hsa_group'] = $group;

	hsa_save_row( $id, $data );
	hsa_redirect( 'saved' );
}

/**
 * Save a fixed bar.
 */
function hsa_handle_save_fixed() {
	hsa_check_request( 'hsa_save_fixed' );
	$id   = absint( hsa_post( 'hsa_id' ) );
	$data = hsa_common_fields_from_post();

	if ( is_wp_error( $data ) ) {
		hsa_redirect( 'error_' . $data->get_error_code(), array( 'ac' => 'edit_fixed', 'did' => $id ) );
	}

	$options = array();
	foreach ( array_keys( hsa_fixed_defaults() ) as $key ) {
		$options[ $key ] = hsa_post( 'opt_' . $key );
	}
	$data['hsa_group']   = HSA_FIXED_GROUP;
	$data['hsa_options'] = wp_json_encode( hsa_sanitize_fixed_options( $options ) );

	hsa_save_row( $id, $data );
	hsa_redirect( 'saved' );
}

/**
 * Delete a row.
 */
function hsa_handle_delete() {
	$id = isset( $_GET['did'] ) ? absint( $_GET['did'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified below.
	hsa_check_request( 'hsa_delete_' . $id );
	global $wpdb;
	$wpdb->delete( hsa_table(), array( 'hsa_id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	hsa_redirect( 'deleted' );
}

/**
 * Save the default settings.
 */
function hsa_handle_save_settings() {
	hsa_check_request( 'hsa_save_settings' );

	$amount = absint( hsa_post( 'hsa_scrollamount' ) );
	$delay  = absint( hsa_post( 'hsa_scrolldelay' ) );

	update_option( 'hsa_title', sanitize_text_field( hsa_post( 'hsa_title' ) ) );
	update_option( 'hsa_scrollamount', $amount ? $amount : 2 );
	update_option( 'hsa_scrolldelay', $delay ? $delay : 5 );
	update_option( 'hsa_direction', hsa_pick( hsa_post( 'hsa_direction' ), array( 'left', 'right' ) ) );
	update_option( 'hsa_style', hsa_sanitize_inline_css( hsa_post( 'hsa_style' ) ) );
	update_option( 'hsa_noannouncement', wp_kses_post( hsa_post( 'hsa_noannouncement' ) ) );
	update_option( 'hsa_fb_page_url', esc_url_raw( hsa_post( 'hsa_fb_page_url' ) ) );
	update_option( 'hsa_youtube_channel_url', esc_url_raw( hsa_post( 'hsa_youtube_channel_url' ) ) );
	update_option( 'hsa_twitter_url', esc_url_raw( hsa_post( 'hsa_twitter_url' ) ) );

	// Only administrators decide who else gets access.
	if ( current_user_can( 'manage_options' ) ) {
		update_option( 'hsa_capability', hsa_pick( hsa_post( 'hsa_capability' ), hsa_allowed_capabilities() ) );
	}

	hsa_redirect( 'settings_saved', array( 'ac' => 'set' ) );
}

/*
 * ---------------------------------------------------------------------------
 * Views
 * ---------------------------------------------------------------------------
 */

/**
 * Page router.
 */
function hsa_admin_page() {
	if ( ! current_user_can( hsa_capability() ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only view selection.
	$view = isset( $_GET['ac'] ) ? sanitize_key( $_GET['ac'] ) : '';
	$id   = isset( $_GET['did'] ) ? absint( $_GET['did'] ) : 0;
	// phpcs:enable

	echo '<div class="wrap hsa-wrap">';
	hsa_admin_notice();

	switch ( $view ) {
		case 'add':
		case 'edit':
			hsa_view_scroll_form( $id );
			break;
		case 'add_fixed':
		case 'edit_fixed':
			hsa_view_fixed_form( $id );
			break;
		case 'set':
			hsa_view_settings();
			break;
		default:
			hsa_view_list();
	}

	printf(
		'<p class="hsa-footer">%s</p>',
		wp_kses_post(
			sprintf(
				/* translators: %s: developer link */
				__( 'Maintained by %s.', 'horizontal-scrolling-announcement' ),
				'<a href="' . esc_url( HSA_HOME ) . '" target="_blank" rel="noopener">Marko Idzan</a>'
			)
		)
	);
	echo '</div>';
}

/**
 * Notice after a redirect.
 */
function hsa_admin_notice() {
	$key = isset( $_GET['hsa_msg'] ) ? sanitize_key( $_GET['hsa_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$map = array(
		'saved'          => array( 'success', __( 'Announcement saved.', 'horizontal-scrolling-announcement' ) ),
		'deleted'        => array( 'success', __( 'Announcement deleted.', 'horizontal-scrolling-announcement' ) ),
		'settings_saved' => array( 'success', __( 'Settings saved.', 'horizontal-scrolling-announcement' ) ),
		'error_text'     => array( 'error', __( 'Please enter the announcement text.', 'horizontal-scrolling-announcement' ) ),
		'error_dates'    => array( 'error', __( 'The expiration date must be after the start date.', 'horizontal-scrolling-announcement' ) ),
		'error_group'    => array( 'error', __( 'The group name "fixed" is reserved for fixed bars.', 'horizontal-scrolling-announcement' ) ),
	);
	if ( isset( $map[ $key ] ) ) {
		printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $map[ $key ][0] ), esc_html( $map[ $key ][1] ) );
	}
}

/**
 * Load a row for a form, or defaults for a new one.
 *
 * @param int $id Row ID.
 * @return array<string,mixed>
 */
function hsa_form_row( $id ) {
	$row = $id ? hsa_get( $id ) : null;
	return $row ? $row : array(
		'hsa_id'        => 0,
		'hsa_text'      => '',
		'hsa_link'      => '',
		'hsa_target'    => '_self',
		'hsa_status'    => 'YES',
		'hsa_order'     => 1,
		'hsa_group'     => 'GROUP1',
		'hsa_datestart' => null,
		'hsa_dateend'   => null,
		'hsa_options'   => '',
	);
}

/**
 * Delete link for a row.
 *
 * @param int $id Row ID.
 * @return string
 */
function hsa_delete_url( $id ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=hsa_delete&did=' . $id ), 'hsa_delete_' . $id );
}

/**
 * Format a date column for the list.
 *
 * @param string|null $value DB value.
 * @return string
 */
function hsa_list_date( $value ) {
	$date = hsa_date_from_db( $value );
	return '' === $date ? '—' : $date;
}

/**
 * Main list of announcements.
 */
function hsa_view_list() {
	global $wpdb;
	$table = hsa_table();
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$scroll = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE hsa_group <> %s ORDER BY hsa_group, hsa_order, hsa_id", HSA_FIXED_GROUP ), ARRAY_A );
	$fixed  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE hsa_group = %s ORDER BY hsa_order, hsa_id", HSA_FIXED_GROUP ), ARRAY_A );
	// phpcs:enable
	?>
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Scrolling announcements', 'horizontal-scrolling-announcement' ); ?></h1>
	<a class="page-title-action" href="<?php echo esc_url( hsa_admin_url( array( 'ac' => 'add' ) ) ); ?>"><?php esc_html_e( 'Add New', 'horizontal-scrolling-announcement' ); ?></a>
	<a class="page-title-action" href="<?php echo esc_url( hsa_admin_url( array( 'ac' => 'set' ) ) ); ?>"><?php esc_html_e( 'Settings', 'horizontal-scrolling-announcement' ); ?></a>
	<hr class="wp-header-end">

	<?php
	hsa_list_table(
		$scroll,
		'edit',
		array(
			__( 'Group', 'horizontal-scrolling-announcement' ) => static function ( $r ) {
				return esc_html( $r['hsa_group'] );
			},
			__( 'Shown', 'horizontal-scrolling-announcement' ) => static function ( $r ) {
				return 'YES' === $r['hsa_status'] ? esc_html__( 'Yes', 'horizontal-scrolling-announcement' ) : esc_html__( 'No', 'horizontal-scrolling-announcement' );
			},
		)
	);
	?>

	<h2><?php esc_html_e( 'How to show the ticker', 'horizontal-scrolling-announcement' ); ?></h2>
	<ul class="hsa-help">
		<li><?php esc_html_e( 'Shortcode:', 'horizontal-scrolling-announcement' ); ?> <code>[horizontal-scrolling group="GROUP1"]</code> <?php esc_html_e( 'optional attributes: scrollamount, scrolldelay, direction (left/right), style', 'horizontal-scrolling-announcement' ); ?></li>
		<li><?php esc_html_e( 'Widget: "Horizontal Scrolling" under Appearance → Widgets.', 'horizontal-scrolling-announcement' ); ?></li>
		<li><?php esc_html_e( 'Theme code:', 'horizontal-scrolling-announcement' ); ?> <code>&lt;?php if ( function_exists( 'newannouncement' ) ) { newannouncement( 'GROUP1' ); } ?&gt;</code></li>
	</ul>

	<h1 class="wp-heading-inline"><?php esc_html_e( 'Fixed announcement bars', 'horizontal-scrolling-announcement' ); ?></h1>
	<a class="page-title-action" href="<?php echo esc_url( hsa_admin_url( array( 'ac' => 'add_fixed' ) ) ); ?>"><?php esc_html_e( 'Add New', 'horizontal-scrolling-announcement' ); ?></a>
	<p class="description"><?php esc_html_e( 'Fixed bars are added to the top or bottom of your pages automatically.', 'horizontal-scrolling-announcement' ); ?></p>
	<?php
	$where_labels = array(
		'all'  => __( 'Whole site', 'horizontal-scrolling-announcement' ),
		'home' => __( 'Home page', 'horizontal-scrolling-announcement' ),
		'ids'  => __( 'Selected pages', 'horizontal-scrolling-announcement' ),
	);
	hsa_list_table(
		$fixed,
		'edit_fixed',
		array(
			__( 'Shown on', 'horizontal-scrolling-announcement' ) => static function ( $r ) use ( $where_labels ) {
				$o = hsa_decode_fixed_options( (string) $r['hsa_options'] );
				return esc_html( $where_labels[ $o['display_on'] ] . ( 'ids' === $o['display_on'] ? ' (' . $o['post_ids'] . ')' : '' ) );
			},
			__( 'Shown', 'horizontal-scrolling-announcement' ) => static function ( $r ) {
				return 'YES' === $r['hsa_status'] ? esc_html__( 'Yes', 'horizontal-scrolling-announcement' ) : esc_html__( 'No', 'horizontal-scrolling-announcement' );
			},
		)
	);
}

/**
 * Render a list table.
 *
 * @param array<int,array<string,mixed>> $rows    Rows.
 * @param string                          $edit_ac Edit view key.
 * @param array<string,callable>          $extra   Extra columns: label => renderer.
 */
function hsa_list_table( array $rows, $edit_ac, array $extra ) {
	?>
	<table class="widefat striped hsa-table">
		<thead>
			<tr>
				<th scope="col" class="column-primary"><?php esc_html_e( 'Announcement', 'horizontal-scrolling-announcement' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Order', 'horizontal-scrolling-announcement' ); ?></th>
				<?php foreach ( array_keys( $extra ) as $label ) : ?>
					<th scope="col"><?php echo esc_html( $label ); ?></th>
				<?php endforeach; ?>
				<th scope="col"><?php esc_html_e( 'Start', 'horizontal-scrolling-announcement' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Expires', 'horizontal-scrolling-announcement' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( ! $rows ) : ?>
			<tr><td colspan="<?php echo (int) ( 4 + count( $extra ) ); ?>"><?php esc_html_e( 'No announcements yet.', 'horizontal-scrolling-announcement' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $rows as $r ) : ?>
			<tr>
				<td class="column-primary">
					<?php echo wp_kses_post( wp_unslash( $r['hsa_text'] ) ); ?>
					<div class="row-actions">
						<span class="edit"><a href="<?php echo esc_url( hsa_admin_url( array( 'ac' => $edit_ac, 'did' => (int) $r['hsa_id'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'horizontal-scrolling-announcement' ); ?></a> | </span>
						<span class="trash"><a class="hsa-delete" href="<?php echo esc_url( hsa_delete_url( (int) $r['hsa_id'] ) ); ?>"><?php esc_html_e( 'Delete', 'horizontal-scrolling-announcement' ); ?></a></span>
					</div>
				</td>
				<td><?php echo (int) $r['hsa_order']; ?></td>
				<?php foreach ( $extra as $render ) : ?>
					<td><?php echo $render( $r ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- renderers escape. ?></td>
				<?php endforeach; ?>
				<td><?php echo esc_html( hsa_list_date( $r['hsa_datestart'] ) ); ?></td>
				<td><?php echo esc_html( hsa_list_date( $r['hsa_dateend'] ) ); ?></td>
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
function hsa_common_form_fields( array $row ) {
	?>
	<tr>
		<th scope="row"><label for="hsa_text"><?php esc_html_e( 'Announcement text', 'horizontal-scrolling-announcement' ); ?></label></th>
		<td>
			<textarea name="hsa_text" id="hsa_text" rows="4" class="large-text" required><?php echo esc_textarea( wp_unslash( $row['hsa_text'] ) ); ?></textarea>
			<p class="description"><?php esc_html_e( 'Basic HTML is allowed.', 'horizontal-scrolling-announcement' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="hsa_link"><?php esc_html_e( 'Link', 'horizontal-scrolling-announcement' ); ?></label></th>
		<td>
			<input type="url" name="hsa_link" id="hsa_link" class="large-text" maxlength="1024" placeholder="https://" value="<?php echo esc_attr( '#' === $row['hsa_link'] ? '' : $row['hsa_link'] ); ?>">
			<p>
				<label><input type="checkbox" name="hsa_target" id="hsa_target" value="_blank" <?php checked( $row['hsa_target'], '_blank' ); ?>> <?php esc_html_e( 'Open the link in a new tab', 'horizontal-scrolling-announcement' ); ?></label>
			</p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Status', 'horizontal-scrolling-announcement' ); ?></th>
		<td><label><input type="checkbox" name="hsa_status" value="YES" <?php checked( $row['hsa_status'], 'YES' ); ?>> <?php esc_html_e( 'Show this announcement', 'horizontal-scrolling-announcement' ); ?></label></td>
	</tr>
	<tr>
		<th scope="row"><label for="hsa_order"><?php esc_html_e( 'Order', 'horizontal-scrolling-announcement' ); ?></label></th>
		<td><input type="number" min="1" max="999" name="hsa_order" id="hsa_order" class="small-text" value="<?php echo (int) $row['hsa_order']; ?>"></td>
	</tr>
	<tr>
		<th scope="row"><label for="hsa_datestart"><?php esc_html_e( 'Start date', 'horizontal-scrolling-announcement' ); ?></label></th>
		<td>
			<input type="date" name="hsa_datestart" id="hsa_datestart" value="<?php echo esc_attr( hsa_date_from_db( $row['hsa_datestart'] ) ); ?>">
			<p class="description"><?php esc_html_e( 'Leave empty to show it right away.', 'horizontal-scrolling-announcement' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="hsa_dateend"><?php esc_html_e( 'Expiration date', 'horizontal-scrolling-announcement' ); ?></label></th>
		<td>
			<input type="date" name="hsa_dateend" id="hsa_dateend" value="<?php echo esc_attr( hsa_date_from_db( $row['hsa_dateend'] ) ); ?>">
			<p class="description"><?php esc_html_e( 'Shown up to and including this day. Leave empty to never expire.', 'horizontal-scrolling-announcement' ); ?></p>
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
function hsa_form_open( $action, $id, $title ) {
	?>
	<h1><?php echo esc_html( $title ); ?></h1>
	<p><a href="<?php echo esc_url( hsa_admin_url() ); ?>">&larr; <?php esc_html_e( 'Back to the list', 'horizontal-scrolling-announcement' ); ?></a></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="hsa-form">
		<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
		<input type="hidden" name="hsa_id" value="<?php echo (int) $id; ?>">
		<?php wp_nonce_field( $action ); ?>
	<?php
}

/**
 * Edit form for a scrolling announcement.
 *
 * @param int $id Row ID (0 for new).
 */
function hsa_view_scroll_form( $id ) {
	global $wpdb;
	$row = hsa_form_row( $id );
	if ( HSA_FIXED_GROUP === $row['hsa_group'] ) {
		hsa_view_fixed_form( $id );
		return;
	}
	$table = hsa_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$groups = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT hsa_group FROM {$table} WHERE hsa_group <> %s ORDER BY hsa_group", HSA_FIXED_GROUP ) );

	hsa_form_open( 'hsa_save_scroll', (int) $row['hsa_id'], $row['hsa_id'] ? __( 'Edit scrolling announcement', 'horizontal-scrolling-announcement' ) : __( 'Add scrolling announcement', 'horizontal-scrolling-announcement' ) );
	?>
	<table class="form-table" role="presentation">
		<?php hsa_common_form_fields( $row ); ?>
		<tr>
			<th scope="row"><label for="hsa_group"><?php esc_html_e( 'Group', 'horizontal-scrolling-announcement' ); ?></label></th>
			<td>
				<input type="text" name="hsa_group" id="hsa_group" list="hsa_groups" maxlength="100" value="<?php echo esc_attr( $row['hsa_group'] ); ?>">
				<datalist id="hsa_groups">
					<?php foreach ( $groups as $g ) : ?>
						<option value="<?php echo esc_attr( $g ); ?>"></option>
					<?php endforeach; ?>
				</datalist>
				<p class="description"><?php esc_html_e( 'Use the same group name in the shortcode or widget, e.g. GROUP1.', 'horizontal-scrolling-announcement' ); ?></p>
			</td>
		</tr>
	</table>
	<?php submit_button(); ?>
	</form>
	<?php
}

/**
 * A <select> for a fixed bar option.
 *
 * @param string               $key     Option key.
 * @param string               $current Current value.
 * @param array<string,string> $choices Value => label.
 */
function hsa_select( $key, $current, array $choices ) {
	printf( '<select name="opt_%1$s" id="opt_%1$s">', esc_attr( $key ) );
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
function hsa_checkbox( $key, $checked, $label ) {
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
function hsa_color_field( $key, $value ) {
	printf( '<input type="text" class="hsa-color" name="opt_%1$s" id="opt_%1$s" value="%2$s" data-default-color="">', esc_attr( $key ), esc_attr( $value ) );
}

/**
 * Edit form for a fixed bar.
 *
 * @param int $id Row ID (0 for new).
 */
function hsa_view_fixed_form( $id ) {
	$row = hsa_form_row( $id );
	$o   = $row['hsa_id'] ? hsa_decode_fixed_options( (string) $row['hsa_options'] ) : hsa_fixed_defaults();

	hsa_form_open( 'hsa_save_fixed', (int) $row['hsa_id'], $row['hsa_id'] ? __( 'Edit fixed bar', 'horizontal-scrolling-announcement' ) : __( 'Add fixed bar', 'horizontal-scrolling-announcement' ) );
	?>
	<div class="hsa-preview-wrap">
		<strong><?php esc_html_e( 'Preview', 'horizontal-scrolling-announcement' ); ?></strong>
		<div id="hsa-preview" class="hsa-fixed-bar"><div class="hsa-fixed-bar__content"></div></div>
	</div>

	<h2><?php esc_html_e( 'Content', 'horizontal-scrolling-announcement' ); ?></h2>
	<table class="form-table" role="presentation">
		<?php hsa_common_form_fields( $row ); ?>
	</table>

	<h2><?php esc_html_e( 'Appearance', 'horizontal-scrolling-announcement' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Location', 'horizontal-scrolling-announcement' ); ?></th>
			<td>
				<?php
				hsa_select(
					'location',
					$o['location'],
					array(
						'top'    => __( 'Top of the page', 'horizontal-scrolling-announcement' ),
						'bottom' => __( 'Bottom of the page', 'horizontal-scrolling-announcement' ),
					)
				);
				hsa_select(
					'position',
					$o['position'],
					array(
						'fixed'    => __( 'Stays visible while scrolling', 'horizontal-scrolling-announcement' ),
						'absolute' => __( 'Scrolls away with the page', 'horizontal-scrolling-announcement' ),
					)
				);
				?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Text alignment', 'horizontal-scrolling-announcement' ); ?></th>
			<td>
				<?php
				hsa_select(
					'text_align',
					$o['text_align'],
					array(
						'center'  => __( 'Center', 'horizontal-scrolling-announcement' ),
						'left'    => __( 'Left', 'horizontal-scrolling-announcement' ),
						'right'   => __( 'Right', 'horizontal-scrolling-announcement' ),
						'justify' => __( 'Justify', 'horizontal-scrolling-announcement' ),
					)
				);
				?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Text color', 'horizontal-scrolling-announcement' ); ?></th>
			<td><?php hsa_color_field( 'text_color', $o['text_color'] ); ?></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Background color', 'horizontal-scrolling-announcement' ); ?></th>
			<td><?php hsa_color_field( 'bg_color', $o['bg_color'] ); ?></td>
		</tr>
		<tr>
			<th scope="row"><label for="opt_font_size"><?php esc_html_e( 'Font size (px)', 'horizontal-scrolling-announcement' ); ?></label></th>
			<td>
				<input type="number" min="8" max="72" name="opt_font_size" id="opt_font_size" class="small-text" value="<?php echo (int) $o['font_size']; ?>">
				<?php hsa_checkbox( 'bold', $o['bold'], __( 'Bold text', 'horizontal-scrolling-announcement' ) ); ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="opt_css_class"><?php esc_html_e( 'Extra CSS classes', 'horizontal-scrolling-announcement' ); ?></label></th>
			<td><input type="text" name="opt_css_class" id="opt_css_class" class="regular-text" value="<?php echo esc_attr( $o['css_class'] ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="opt_custom_css"><?php esc_html_e( 'Extra inline CSS', 'horizontal-scrolling-announcement' ); ?></label></th>
			<td>
				<input type="text" name="opt_custom_css" id="opt_custom_css" class="large-text code" placeholder="padding: 8px 0; border-bottom: 1px solid #000;" value="<?php echo esc_attr( $o['custom_css'] ); ?>">
			</td>
		</tr>
	</table>

	<h2><?php esc_html_e( 'Call-to-action button', 'horizontal-scrolling-announcement' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="opt_cta_text"><?php esc_html_e( 'Button text', 'horizontal-scrolling-announcement' ); ?></label></th>
			<td><input type="text" name="opt_cta_text" id="opt_cta_text" class="regular-text" value="<?php echo esc_attr( $o['cta_text'] ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="opt_cta_link"><?php esc_html_e( 'Button link', 'horizontal-scrolling-announcement' ); ?></label></th>
			<td><input type="url" name="opt_cta_link" id="opt_cta_link" class="large-text" placeholder="https://" value="<?php echo esc_attr( $o['cta_link'] ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Button position', 'horizontal-scrolling-announcement' ); ?></th>
			<td>
				<?php
				hsa_select(
					'cta_position',
					$o['cta_position'],
					array(
						'after'  => __( 'After the text', 'horizontal-scrolling-announcement' ),
						'before' => __( 'Before the text', 'horizontal-scrolling-announcement' ),
					)
				);
				?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Button color', 'horizontal-scrolling-announcement' ); ?></th>
			<td><?php hsa_color_field( 'button_color', $o['button_color'] ); ?></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Button text color', 'horizontal-scrolling-announcement' ); ?></th>
			<td><?php hsa_color_field( 'button_text_color', $o['button_text_color'] ); ?></td>
		</tr>
	</table>

	<h2><?php esc_html_e( 'Where to show it', 'horizontal-scrolling-announcement' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Pages', 'horizontal-scrolling-announcement' ); ?></th>
			<td>
				<?php
				hsa_select(
					'display_on',
					$o['display_on'],
					array(
						'all'  => __( 'Whole site', 'horizontal-scrolling-announcement' ),
						'home' => __( 'Home page only', 'horizontal-scrolling-announcement' ),
						'ids'  => __( 'Only these posts/pages', 'horizontal-scrolling-announcement' ),
					)
				);
				?>
				<p><input type="text" name="opt_post_ids" id="opt_post_ids" class="regular-text" placeholder="12, 34, 56" value="<?php echo esc_attr( $o['post_ids'] ); ?>"></p>
				<p class="description"><?php esc_html_e( 'Post or page IDs, separated by commas (used with "Only these posts/pages").', 'horizontal-scrolling-announcement' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Visitors', 'horizontal-scrolling-announcement' ); ?></th>
			<td>
				<?php
				hsa_checkbox( 'show_only_mobile', $o['show_only_mobile'], __( 'Only on mobile devices', 'horizontal-scrolling-announcement' ) );
				hsa_checkbox( 'hide_on_mobile', $o['hide_on_mobile'], __( 'Hide on mobile devices', 'horizontal-scrolling-announcement' ) );
				hsa_checkbox( 'show_only_google', $o['show_only_google'], __( 'Only for visitors coming from Google', 'horizontal-scrolling-announcement' ) );
				?>
				<p class="description"><?php esc_html_e( 'These checks happen on the server, so a page cache can serve the wrong variant.', 'horizontal-scrolling-announcement' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Social icons', 'horizontal-scrolling-announcement' ); ?></th>
			<td>
				<?php
				hsa_checkbox( 'show_social_icons', $o['show_social_icons'], __( 'Show social icons (links are set under Settings)', 'horizontal-scrolling-announcement' ) );
				hsa_select(
					'social_icons_align',
					$o['social_icons_align'],
					array(
						'right' => __( 'Right', 'horizontal-scrolling-announcement' ),
						'left'  => __( 'Left', 'horizontal-scrolling-announcement' ),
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
 * Default settings page.
 */
function hsa_view_settings() {
	$text_fields = array(
		'hsa_title'          => __( 'Default widget title', 'horizontal-scrolling-announcement' ),
		'hsa_style'          => __( 'Ticker inline CSS (e.g. color:#c00; font-weight:bold;)', 'horizontal-scrolling-announcement' ),
		'hsa_noannouncement' => __( 'Text shown when there is no announcement (empty = show nothing)', 'horizontal-scrolling-announcement' ),
	);
	$url_fields  = array(
		'hsa_fb_page_url'         => 'Facebook',
		'hsa_youtube_channel_url' => 'YouTube',
		'hsa_twitter_url'         => 'X (Twitter)',
	);
	$caps        = array(
		'manage_options'    => __( 'Administrators', 'horizontal-scrolling-announcement' ),
		'edit_others_pages' => __( 'Administrators and editors', 'horizontal-scrolling-announcement' ),
		'edit_posts'        => __( 'Administrators, editors, authors and contributors', 'horizontal-scrolling-announcement' ),
	);
	?>
	<h1><?php esc_html_e( 'Horizontal Scrolling settings', 'horizontal-scrolling-announcement' ); ?></h1>
	<p><a href="<?php echo esc_url( hsa_admin_url() ); ?>">&larr; <?php esc_html_e( 'Back to the list', 'horizontal-scrolling-announcement' ); ?></a></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="hsa_save_settings">
		<?php wp_nonce_field( 'hsa_save_settings' ); ?>

		<h2><?php esc_html_e( 'Scrolling ticker', 'horizontal-scrolling-announcement' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="hsa_scrollamount"><?php esc_html_e( 'Scroll amount', 'horizontal-scrolling-announcement' ); ?></label></th>
				<td><input type="number" min="1" max="999" name="hsa_scrollamount" id="hsa_scrollamount" class="small-text" value="<?php echo (int) hsa_setting( 'hsa_scrollamount' ); ?>">
				<p class="description"><?php esc_html_e( 'Pixels per step; higher is faster. Default 2.', 'horizontal-scrolling-announcement' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><label for="hsa_scrolldelay"><?php esc_html_e( 'Scroll delay (ms)', 'horizontal-scrolling-announcement' ); ?></label></th>
				<td><input type="number" min="1" max="999" name="hsa_scrolldelay" id="hsa_scrolldelay" class="small-text" value="<?php echo (int) hsa_setting( 'hsa_scrolldelay' ); ?>">
				<p class="description"><?php esc_html_e( 'Time between steps; values under 60 behave like 60, as in the old marquee. Default 5.', 'horizontal-scrolling-announcement' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><label for="hsa_direction"><?php esc_html_e( 'Direction', 'horizontal-scrolling-announcement' ); ?></label></th>
				<td>
					<select name="hsa_direction" id="hsa_direction">
						<option value="left" <?php selected( hsa_setting( 'hsa_direction' ), 'left' ); ?>><?php esc_html_e( 'Right to left', 'horizontal-scrolling-announcement' ); ?></option>
						<option value="right" <?php selected( hsa_setting( 'hsa_direction' ), 'right' ); ?>><?php esc_html_e( 'Left to right', 'horizontal-scrolling-announcement' ); ?></option>
					</select>
				</td>
			</tr>
			<?php foreach ( $text_fields as $key => $label ) : ?>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
					<td><input type="text" name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $key ); ?>" class="large-text" value="<?php echo esc_attr( hsa_setting( $key ) ); ?>"></td>
				</tr>
			<?php endforeach; ?>
		</table>

		<h2><?php esc_html_e( 'Social links for fixed bars', 'horizontal-scrolling-announcement' ); ?></h2>
		<table class="form-table" role="presentation">
			<?php foreach ( $url_fields as $key => $label ) : ?>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
					<td><input type="url" name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $key ); ?>" class="large-text" placeholder="https://" value="<?php echo esc_attr( hsa_setting( $key ) ); ?>"></td>
				</tr>
			<?php endforeach; ?>
		</table>

		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<h2><?php esc_html_e( 'Access', 'horizontal-scrolling-announcement' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="hsa_capability"><?php esc_html_e( 'Who can manage announcements', 'horizontal-scrolling-announcement' ); ?></label></th>
					<td>
						<select name="hsa_capability" id="hsa_capability">
							<?php foreach ( $caps as $cap => $label ) : ?>
								<option value="<?php echo esc_attr( $cap ); ?>" <?php selected( hsa_capability(), $cap ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
			</table>
		<?php endif; ?>

		<?php submit_button(); ?>
	</form>
	<?php
}
