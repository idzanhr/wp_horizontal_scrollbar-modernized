<?php
/**
 * Shared helpers: table access, settings and option handling.
 *
 * @package HorizontalScrollingAnnouncement
 */

defined( 'ABSPATH' ) || exit;

/**
 * Group name reserved for fixed announcement bars.
 */
const HSA_FIXED_GROUP = 'fixed';

/**
 * Database table holding the announcements.
 *
 * @return string
 */
function hsa_table() {
	global $wpdb;
	return $wpdb->prefix . 'hsa_plugin';
}

/**
 * Global (default) settings with their defaults.
 *
 * @return array<string,mixed>
 */
function hsa_default_settings() {
	return array(
		'hsa_title'               => 'Announcement',
		'hsa_scrollamount'        => 2,
		'hsa_scrolldelay'         => 5,
		'hsa_direction'           => 'left',
		'hsa_style'               => '',
		'hsa_noannouncement'      => '',
		'hsa_capability'          => 'manage_options',
		'hsa_fb_page_url'         => '',
		'hsa_youtube_channel_url' => '',
		'hsa_twitter_url'         => '',
	);
}

/**
 * Read one global setting, falling back to its default.
 *
 * @param string $key Option name.
 * @return mixed
 */
function hsa_setting( $key ) {
	$defaults = hsa_default_settings();
	return get_option( $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
}

/**
 * Capability needed to manage the plugin.
 *
 * @return string
 */
function hsa_capability() {
	$cap = hsa_setting( 'hsa_capability' );
	return in_array( $cap, hsa_allowed_capabilities(), true ) ? $cap : 'manage_options';
}

/**
 * Capabilities an administrator can grant access with.
 *
 * @return string[]
 */
function hsa_allowed_capabilities() {
	return array( 'manage_options', 'edit_others_pages', 'edit_posts' );
}

/**
 * Default options for a fixed announcement bar.
 *
 * @return array<string,mixed>
 */
function hsa_fixed_defaults() {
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
 * Decode the stored options of a fixed bar.
 *
 * Stored as JSON since 10.0. Older versions stored PHP-serialized arrays;
 * those are read without allowing objects, so they cannot instantiate classes.
 *
 * @param string $raw Raw column value.
 * @return array<string,mixed>
 */
function hsa_decode_fixed_options( $raw ) {
	$data = array();

	if ( is_string( $raw ) && '' !== $raw ) {
		$json = json_decode( $raw, true );
		if ( is_array( $json ) ) {
			$data = $json;
		} elseif ( is_serialized( $raw ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- legacy data, objects disallowed.
			$legacy = @unserialize( trim( $raw ), array( 'allowed_classes' => false ) );
			if ( is_array( $legacy ) ) {
				$data = hsa_map_legacy_fixed_options( $legacy );
			}
		}
	}

	return hsa_sanitize_fixed_options( array_merge( hsa_fixed_defaults(), $data ) );
}

/**
 * Translate option keys used up to version 9.x into the current keys.
 *
 * The 9.x key "hsa_author_css" (which loaded remote code) is dropped.
 *
 * @param array<string,mixed> $old Legacy options.
 * @return array<string,mixed>
 */
function hsa_map_legacy_fixed_options( array $old ) {
	$get = static function ( $key ) use ( $old ) {
		return isset( $old[ $key ] ) ? $old[ $key ] : '';
	};

	$display_on = 'ids';
	if ( '1' === (string) $get( 'hsa_homepage' ) ) {
		$display_on = 'home';
	} elseif ( '1' === (string) $get( 'hsa_whole_site' ) ) {
		$display_on = 'all';
	}

	return array(
		'display_on'         => $display_on,
		'post_ids'           => $get( 'hsa_posts_ids' ),
		'show_only_mobile'   => '1' === (string) $get( 'hsa_show_only_mobile' ),
		'hide_on_mobile'     => '1' === (string) $get( 'hsa_hide_only_mobile' ),
		'show_only_google'   => '1' === (string) $get( 'hsa_show_only_google' ),
		'location'           => $get( 'hsa_fixed_position' ),
		'position'           => $get( 'hsa_position' ),
		'text_align'         => $get( 'hsa_text_alignment' ),
		'text_color'         => $get( 'hsa_text_color' ),
		'bg_color'           => $get( 'hsa_back_color' ),
		'font_size'          => $get( 'hsa_font_size' ),
		'bold'               => 'YES' === $get( 'hsa_textbold' ),
		'css_class'          => $get( 'hsa_append_class' ),
		'custom_css'         => $get( 'hsa_custom_css' ),
		'cta_text'           => $get( 'hsa_call_action_text' ),
		'cta_link'           => $get( 'hsa_call_action_link' ),
		'cta_position'       => $get( 'hsa_call_action_position' ),
		'button_color'       => $get( 'hsa_button_color' ),
		'button_text_color'  => $get( 'hsa_button_text_color' ),
		'show_social_icons'  => '1' === (string) $get( 'hsa_show_socail_icons' ),
		'social_icons_align' => $get( 'hsa_align_socail_icons' ),
	);
}

/**
 * Pick a value from a whitelist.
 *
 * @param mixed    $value    Input.
 * @param string[] $allowed  Allowed values; the first is the fallback.
 * @return string
 */
function hsa_pick( $value, array $allowed ) {
	return in_array( $value, $allowed, true ) ? $value : $allowed[0];
}

/**
 * Sanitize a colour; returns '' when it is not a hex colour.
 *
 * @param mixed $value Input.
 * @return string
 */
function hsa_color( $value ) {
	$color = sanitize_hex_color( is_string( $value ) ? trim( $value ) : '' );
	return $color ? $color : '';
}

/**
 * Sanitize the options of a fixed bar.
 *
 * @param array<string,mixed> $in Options.
 * @return array<string,mixed>
 */
function hsa_sanitize_fixed_options( array $in ) {
	$d   = hsa_fixed_defaults();
	$in  = array_merge( $d, $in );
	$ids = array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $in['post_ids'] ) ) );

	$classes = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $in['css_class'] ) ) );

	return array(
		'display_on'         => hsa_pick( $in['display_on'], array( 'all', 'home', 'ids' ) ),
		'post_ids'           => implode( ',', array_unique( $ids ) ),
		'show_only_mobile'   => (bool) $in['show_only_mobile'],
		'hide_on_mobile'     => (bool) $in['hide_on_mobile'],
		'show_only_google'   => (bool) $in['show_only_google'],
		'location'           => hsa_pick( $in['location'], array( 'top', 'bottom' ) ),
		'position'           => hsa_pick( $in['position'], array( 'fixed', 'absolute' ) ),
		'text_align'         => hsa_pick( $in['text_align'], array( 'center', 'left', 'right', 'justify' ) ),
		'text_color'         => hsa_color( $in['text_color'] ),
		'bg_color'           => hsa_color( $in['bg_color'] ),
		'font_size'          => min( 72, max( 8, absint( $in['font_size'] ) ? absint( $in['font_size'] ) : 16 ) ),
		'bold'               => (bool) $in['bold'],
		'css_class'          => implode( ' ', $classes ),
		'custom_css'         => hsa_sanitize_inline_css( $in['custom_css'] ),
		'cta_text'           => sanitize_text_field( (string) $in['cta_text'] ),
		'cta_link'           => esc_url_raw( (string) $in['cta_link'] ),
		'cta_position'       => hsa_pick( $in['cta_position'], array( 'after', 'before' ) ),
		'button_color'       => hsa_color( $in['button_color'] ),
		'button_text_color'  => hsa_color( $in['button_text_color'] ),
		'show_social_icons'  => (bool) $in['show_social_icons'],
		'social_icons_align' => hsa_pick( $in['social_icons_align'], array( 'right', 'left' ) ),
	);
}

/**
 * Sanitize a list of inline CSS declarations ("color:red; padding:4px").
 *
 * Uses WordPress' own allow-list of CSS properties.
 *
 * @param mixed $css Input.
 * @return string
 */
function hsa_sanitize_inline_css( $css ) {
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
function hsa_date_to_db( $date, $is_end ) {
	$date = is_string( $date ) ? trim( $date ) : '';
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) ) {
		return null;
	}
	if ( ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || '9999' === $m[1] ) {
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
function hsa_date_from_db( $value ) {
	if ( empty( $value ) || 0 === strpos( $value, '0000' ) || 0 === strpos( $value, '9999' ) ) {
		return '';
	}
	return substr( $value, 0, 10 );
}

/**
 * Fetch announcements that are active right now.
 *
 * @param string|null $group Group to load; null loads every scrolling group.
 * @return object[]
 */
function hsa_get_active( $group ) {
	global $wpdb;

	$table = hsa_table();
	$now   = current_time( 'mysql' );
	$where = "hsa_status = 'YES'
		AND ( hsa_datestart IS NULL OR hsa_datestart <= %s )
		AND ( hsa_dateend IS NULL OR hsa_dateend >= %s )";
	$args  = array( $now, $now );

	if ( null === $group ) {
		$where .= ' AND hsa_group <> %s';
	} else {
		$where .= ' AND hsa_group = %s';
	}
	$args[] = null === $group ? HSA_FIXED_GROUP : $group;

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table name is internal.
	return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$where} ORDER BY hsa_order, hsa_id", $args ) );
}

/**
 * Fetch one announcement.
 *
 * @param int $id Row ID.
 * @return array<string,mixed>|null
 */
function hsa_get( $id ) {
	global $wpdb;
	$table = hsa_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE hsa_id = %d", $id ), ARRAY_A );
	return $row ? $row : null;
}
