<?php
/**
 * Import from the old "Horizontal scrolling announcement" plugin (up to 9.x).
 *
 * Data is copied, never moved or changed: the old plugin keeps working until
 * you deactivate it. Rows already imported are skipped, so importing twice
 * does not create duplicates.
 *
 * @package HSAM
 */

defined( 'ABSPATH' ) || exit;

/**
 * Table of the old plugin.
 *
 * @return string
 */
function hsam_legacy_table() {
	global $wpdb;
	return $wpdb->prefix . 'hsa_plugin';
}

/**
 * Whether the old plugin's table exists.
 *
 * @return bool
 */
function hsam_legacy_table_exists() {
	global $wpdb;
	$table = hsam_legacy_table();
	return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Whether the old plugin is active.
 *
 * @return bool
 */
function hsam_legacy_plugin_active() {
	return function_exists( 'HSA_shortcode' );
}

/**
 * IDs of old rows that were already imported.
 *
 * @return int[]
 */
function hsam_imported_legacy_ids() {
	global $wpdb;
	$table = hsam_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	return array_map( 'intval', (array) $wpdb->get_col( "SELECT legacy_id FROM {$table} WHERE legacy_id IS NOT NULL" ) );
}

/**
 * Old rows that have not been imported yet.
 *
 * @return array<int,array<string,mixed>>
 */
function hsam_legacy_pending_rows() {
	global $wpdb;
	if ( ! hsam_legacy_table_exists() ) {
		return array();
	}
	$table = hsam_legacy_table();
	$done  = hsam_imported_legacy_ids();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$rows = (array) $wpdb->get_results( "SELECT * FROM {$table} ORDER BY hsa_id", ARRAY_A );
	return array_values(
		array_filter(
			$rows,
			static function ( $row ) use ( $done ) {
				return ! in_array( (int) $row['hsa_id'], $done, true );
			}
		)
	);
}

/**
 * Convert an old DATETIME value. Zero dates and 9999-… meant "no limit".
 *
 * @param string|null $value Old value.
 * @return string|null
 */
function hsam_legacy_date( $value ) {
	if ( ! is_string( $value ) || ! preg_match( '/^(\d{4})-\d{2}-\d{2}/', $value, $m ) ) {
		return null;
	}
	$year = (int) $m[1];
	return ( $year < 1000 || $year >= 9999 ) ? null : substr( $value, 0, 19 );
}

/**
 * Translate the serialized options of an old fixed bar into the new format.
 * Objects are not allowed while reading. The old "hsa_author_css" switch, which
 * loaded remote code, is dropped.
 *
 * @param string $raw Serialized options.
 * @return array<string,mixed>
 */
function hsam_legacy_fixed_options( $raw ) {
	$old = array();
	if ( is_string( $raw ) && is_serialized( $raw ) ) {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- legacy data, objects disallowed.
		$old = @unserialize( trim( $raw ), array( 'allowed_classes' => false ) );
	}
	if ( ! is_array( $old ) ) {
		return hsam_fixed_defaults();
	}

	$get = static function ( $key ) use ( $old ) {
		return isset( $old[ $key ] ) && is_scalar( $old[ $key ] ) ? (string) $old[ $key ] : '';
	};

	$display_on = 'ids';
	if ( '1' === $get( 'hsa_homepage' ) ) {
		$display_on = 'home';
	} elseif ( '1' === $get( 'hsa_whole_site' ) ) {
		$display_on = 'all';
	}

	return hsam_sanitize_fixed_options(
		array(
			'display_on'         => $display_on,
			'post_ids'           => $get( 'hsa_posts_ids' ),
			'show_only_mobile'   => '1' === $get( 'hsa_show_only_mobile' ),
			'hide_on_mobile'     => '1' === $get( 'hsa_hide_only_mobile' ),
			'show_only_google'   => '1' === $get( 'hsa_show_only_google' ),
			'location'           => $get( 'hsa_fixed_position' ),
			'position'           => $get( 'hsa_position' ),
			'text_align'         => $get( 'hsa_text_alignment' ),
			'text_color'         => $get( 'hsa_text_color' ),
			'bg_color'           => $get( 'hsa_back_color' ),
			'font_size'          => $get( 'hsa_font_size' ),
			'bold'               => 'YES' === $get( 'hsa_textbold' ),
			'css_class'          => stripslashes( $get( 'hsa_append_class' ) ),
			'custom_css'         => stripslashes( $get( 'hsa_custom_css' ) ),
			'cta_text'           => $get( 'hsa_call_action_text' ),
			'cta_link'           => $get( 'hsa_call_action_link' ),
			'cta_position'       => $get( 'hsa_call_action_position' ),
			'button_color'       => $get( 'hsa_button_color' ),
			'button_text_color'  => $get( 'hsa_button_text_color' ),
			'show_social_icons'  => '1' === $get( 'hsa_show_socail_icons' ),
			'social_icons_align' => $get( 'hsa_align_socail_icons' ),
		)
	);
}

/**
 * Copy the old plugin's announcements and settings.
 *
 * @param bool $with_settings Also copy the old default settings.
 * @return int Number of announcements imported.
 */
function hsam_import_legacy( $with_settings ) {
	global $wpdb;
	$count = 0;

	foreach ( hsam_legacy_pending_rows() as $row ) {
		$fixed = 'fixed' === strtolower( (string) $row['hsa_group'] );
		$link  = trim( (string) $row['hsa_link'] );

		$data = array(
			'type'       => $fixed ? 'fixed' : 'scroll',
			// The old plugin stored text with added slashes and removed them on output.
			'content'    => wp_kses_post( stripslashes( (string) $row['hsa_text'] ) ),
			'link'       => '#' === $link ? '' : esc_url_raw( $link ),
			'new_tab'    => '_blank' === $row['hsa_target'] ? 1 : 0,
			'active'     => 'YES' === strtoupper( (string) $row['hsa_status'] ) ? 1 : 0,
			'sort_order' => max( 1, (int) $row['hsa_order'] ),
			'group_name' => $fixed ? '' : sanitize_text_field( (string) $row['hsa_group'] ),
			'date_start' => hsam_legacy_date( $row['hsa_datestart'] ),
			'date_end'   => hsam_legacy_date( $row['hsa_dateend'] ),
			'options'    => $fixed ? wp_json_encode( hsam_legacy_fixed_options( isset( $row['hsa_options'] ) ? $row['hsa_options'] : '' ) ) : null,
			'legacy_id'  => (int) $row['hsa_id'],
			'created_at' => current_time( 'mysql' ),
		);

		if ( $wpdb->insert( hsam_table(), $data ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			++$count;
		}
	}

	if ( $with_settings ) {
		$old = array(
			'scroll_amount' => get_option( 'hsa_scrollamount' ),
			'scroll_delay'  => get_option( 'hsa_scrolldelay' ),
			'direction'     => get_option( 'hsa_direction' ),
			'style'         => get_option( 'hsa_style' ),
			'empty_text'    => get_option( 'hsa_noannouncement' ),
			'capability'    => get_option( 'hsa_capability' ),
			'facebook_url'  => get_option( 'hsa_fb_page_url' ),
			'youtube_url'   => get_option( 'hsa_youtube_channel_url' ),
			'x_url'         => get_option( 'hsa_twitter_url' ),
		);
		$old = array_filter(
			$old,
			static function ( $v ) {
				return false !== $v && null !== $v;
			}
		);
		update_option( 'hsam_settings', hsam_sanitize_settings( array_merge( hsam_settings(), $old ) ) );
	}

	return $count;
}
