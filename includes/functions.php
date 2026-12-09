<?php
/**
 * Shared helpers: table access, settings and option handling.
 *
 * @package HSAM
 */

defined( 'ABSPATH' ) || exit;

/**
 * Database table holding the announcements.
 *
 * @return string
 */
function hsam_table() {
	global $wpdb;
	return $wpdb->prefix . 'hsam_announcements';
}

/**
 * Settings with their defaults.
 *
 * @return array<string,mixed>
 */
function hsam_default_settings() {
	return array(
		'scroll_amount' => 2,
		'scroll_delay'  => 5,
		'direction'     => 'left',     // left | right.
		'style'         => '',
		'empty_text'    => '',
		'capability'    => 'manage_options',
		'facebook_url'  => '',
		'youtube_url'   => '',
		'x_url'         => '',
		// How the ticker is placed on the site.
		'auto_mode'     => 'off',      // off | top | before_content | after_content | footer.
		'auto_group'    => '',         // '' = all groups.
		'auto_where'    => 'all',      // all | home | singular.
	);
}

/**
 * All settings.
 *
 * @return array<string,mixed>
 */
function hsam_settings() {
	$saved = get_option( 'hsam_settings', array() );
	return array_merge( hsam_default_settings(), is_array( $saved ) ? $saved : array() );
}

/**
 * One setting.
 *
 * @param string $key Setting name.
 * @return mixed
 */
function hsam_setting( $key ) {
	$settings = hsam_settings();
	return isset( $settings[ $key ] ) ? $settings[ $key ] : '';
}

/**
 * Sanitize the settings array.
 *
 * @param array<string,mixed> $in Input.
 * @return array<string,mixed>
 */
function hsam_sanitize_settings( array $in ) {
	$in     = array_merge( hsam_default_settings(), $in );
	$amount = absint( $in['scroll_amount'] );
	$delay  = absint( $in['scroll_delay'] );

	return array(
		'scroll_amount' => $amount ? min( 999, $amount ) : 2,
		'scroll_delay'  => $delay ? min( 999, $delay ) : 5,
		'direction'     => hsam_pick( $in['direction'], array( 'left', 'right' ) ),
		'style'         => hsam_sanitize_inline_css( $in['style'] ),
		'empty_text'    => wp_kses_post( (string) $in['empty_text'] ),
		'capability'    => hsam_pick( $in['capability'], hsam_allowed_capabilities() ),
		'facebook_url'  => esc_url_raw( (string) $in['facebook_url'] ),
		'youtube_url'   => esc_url_raw( (string) $in['youtube_url'] ),
		'x_url'         => esc_url_raw( (string) $in['x_url'] ),
		'auto_mode'     => hsam_pick( $in['auto_mode'], array_keys( hsam_auto_modes() ) ),
		'auto_group'    => sanitize_text_field( (string) $in['auto_group'] ),
		'auto_where'    => hsam_pick( $in['auto_where'], array( 'all', 'home', 'singular' ) ),
	);
}

/**
 * Ways the ticker can be placed on the site.
 *
 * @return array<string,string>
 */
function hsam_auto_modes() {
	return array(
		'off'            => __( 'Only where I put the shortcode, widget or theme code', 'horizontal-scrolling-announcement-modernized' ),
		'top'            => __( 'Automatically at the top of every page', 'horizontal-scrolling-announcement-modernized' ),
		'before_content' => __( 'Automatically above the post/page content', 'horizontal-scrolling-announcement-modernized' ),
		'after_content'  => __( 'Automatically below the post/page content', 'horizontal-scrolling-announcement-modernized' ),
		'footer'         => __( 'Automatically at the bottom of every page', 'horizontal-scrolling-announcement-modernized' ),
	);
}

/**
 * Capability needed to manage the plugin.
 *
 * @return string
 */
function hsam_capability() {
	return hsam_pick( hsam_setting( 'capability' ), hsam_allowed_capabilities() );
}

/**
 * Capabilities an administrator can grant access with.
 *
 * @return string[]
 */
function hsam_allowed_capabilities() {
	return array( 'manage_options', 'edit_others_pages', 'edit_posts' );
}

/**
 * Default options for a fixed announcement bar.
 *
 * @return array<string,mixed>
 */
function hsam_fixed_defaults() {
	return array(
		'display_on'         => 'all',     // all | home | ids.
		'post_ids'           => '',
		'show_only_mobile'   => false,
		'hide_on_mobile'     => false,
		'show_only_google'   => false,
		'location'           => 'top',     // top | bottom.
		'position'           => 'fixed',   // fixed | absolute.
		'text_align'         => 'center',  // left | right | center | justify.
		'text_color'         => '#ffffff',
		'bg_color'           => '#1e1e1e',
		'font_size'          => 16,
		'bold'               => true,
		'css_class'          => '',
		'custom_css'         => '',
		'cta_text'           => '',
		'cta_link'           => '',
		'cta_position'       => 'after',   // before | after.
		'button_color'       => '',
		'button_text_color'  => '',
		'show_social_icons'  => false,
		'social_icons_align' => 'right',   // left | right.
	);
}

/**
 * Decode the stored (JSON) options of a fixed bar.
 *
 * @param string|null $raw Raw column value.
 * @return array<string,mixed>
 */
function hsam_decode_fixed_options( $raw ) {
	$data = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : array();
	return hsam_sanitize_fixed_options( array_merge( hsam_fixed_defaults(), is_array( $data ) ? $data : array() ) );
}

/**
 * Pick a value from a whitelist.
 *
 * @param mixed    $value   Input.
 * @param string[] $allowed Allowed values; the first is the fallback.
 * @return string
 */
function hsam_pick( $value, array $allowed ) {
	return in_array( $value, $allowed, true ) ? $value : $allowed[0];
}

/**
 * Sanitize a colour; returns '' when it is not a hex colour.
 *
 * @param mixed $value Input.
 * @return string
 */
function hsam_color( $value ) {
	$color = sanitize_hex_color( is_string( $value ) ? trim( $value ) : '' );
	return $color ? $color : '';
}

/**
 * Sanitize the options of a fixed bar.
 *
 * @param array<string,mixed> $in Options.
 * @return array<string,mixed>
 */
function hsam_sanitize_fixed_options( array $in ) {
	$in      = array_merge( hsam_fixed_defaults(), $in );
	$ids     = array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $in['post_ids'] ) ) );
	$classes = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $in['css_class'] ) ) );
	$size    = absint( $in['font_size'] );

	return array(
		'display_on'         => hsam_pick( $in['display_on'], array( 'all', 'home', 'ids' ) ),
		'post_ids'           => implode( ',', array_unique( $ids ) ),
		'show_only_mobile'   => (bool) $in['show_only_mobile'],
		'hide_on_mobile'     => (bool) $in['hide_on_mobile'],
		'show_only_google'   => (bool) $in['show_only_google'],
		'location'           => hsam_pick( $in['location'], array( 'top', 'bottom' ) ),
		'position'           => hsam_pick( $in['position'], array( 'fixed', 'absolute' ) ),
		'text_align'         => hsam_pick( $in['text_align'], array( 'center', 'left', 'right', 'justify' ) ),
		'text_color'         => hsam_color( $in['text_color'] ),
		'bg_color'           => hsam_color( $in['bg_color'] ),
		'font_size'          => min( 72, max( 8, $size ? $size : 16 ) ),
		'bold'               => (bool) $in['bold'],
		'css_class'          => implode( ' ', $classes ),
		'custom_css'         => hsam_sanitize_inline_css( $in['custom_css'] ),
		'cta_text'           => sanitize_text_field( (string) $in['cta_text'] ),
		'cta_link'           => esc_url_raw( (string) $in['cta_link'] ),
		'cta_position'       => hsam_pick( $in['cta_position'], array( 'after', 'before' ) ),
		'button_color'       => hsam_color( $in['button_color'] ),
		'button_text_color'  => hsam_color( $in['button_text_color'] ),
		'show_social_icons'  => (bool) $in['show_social_icons'],
		'social_icons_align' => hsam_pick( $in['social_icons_align'], array( 'right', 'left' ) ),
	);
}

/**
 * Sanitize a list of inline CSS declarations ("color:red; padding:4px"),
 * using WordPress' allow-list of CSS properties.
 *
 * @param mixed $css Input.
 * @return string
 */
function hsam_sanitize_inline_css( $css ) {
	$css = wp_strip_all_tags( (string) $css );
	$css = str_replace( array( '{', '}', '<', '>' ), '', $css );
	return trim( safecss_filter_attr( $css ) );
}

/**
 * Turn a "YYYY-MM-DD" date into a DATETIME value, or null when empty/invalid.
 *
 * @param mixed $date   Input.
 * @param bool  $is_end True for an end date: the whole day is included.
 * @return string|null
 */
function hsam_date_to_db( $date, $is_end ) {
	$date = is_string( $date ) ? trim( substr( $date, 0, 10 ) ) : '';
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) ) {
		return null;
	}
	if ( ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || (int) $m[1] < 1000 || (int) $m[1] >= 9999 ) {
		return null;
	}
	return $date . ( $is_end ? ' 23:59:59' : ' 00:00:00' );
}

/**
 * Turn a DATETIME value into "YYYY-MM-DD" for a date input ('' when unset).
 *
 * @param string|null $value DB value.
 * @return string
 */
function hsam_date_from_db( $value ) {
	return empty( $value ) ? '' : substr( $value, 0, 10 );
}

/**
 * Fetch announcements that are active right now.
 *
 * @param string      $type  'scroll' or 'fixed'.
 * @param string|null $group Scroll group; null for all.
 * @return object[]
 */
function hsam_get_active( $type, $group = null ) {
	global $wpdb;

	$table = hsam_table();
	$now   = current_time( 'mysql' );
	$sql   = "SELECT * FROM {$table} WHERE type = %s AND active = 1
		AND ( date_start IS NULL OR date_start <= %s )
		AND ( date_end IS NULL OR date_end >= %s )";
	$args  = array( $type, $now, $now );

	if ( null !== $group && '' !== $group ) {
		$sql   .= ' AND group_name = %s';
		$args[] = $group;
	}

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- table name is internal.
	return (array) $wpdb->get_results( $wpdb->prepare( $sql . ' ORDER BY sort_order, id', $args ) );
}

/**
 * Fetch one announcement.
 *
 * @param int $id Row ID.
 * @return array<string,mixed>|null
 */
function hsam_get( $id ) {
	global $wpdb;
	$table = hsam_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
	return $row ? $row : null;
}
