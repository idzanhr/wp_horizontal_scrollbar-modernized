<?php
/**
 * Template tags of the old plugin, for themes that call them directly.
 * Loaded only when the old plugin is not active.
 *
 * @package HSAM
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'newannouncement' ) ) {
	/**
	 * Print the ticker for one group.
	 *
	 * @param string $group Group name.
	 */
	function newannouncement( $group = 'GROUP1' ) {
		echo hsam_shortcode( array( 'group' => $group ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in hsam_shortcode().
	}
}

if ( ! function_exists( 'horizontal_scrolling_announcement' ) ) {
	/**
	 * Print the ticker for every group.
	 */
	function horizontal_scrolling_announcement() {
		echo hsam_shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in hsam_shortcode().
	}
}

if ( ! function_exists( 'announcement' ) ) {
	/**
	 * Alias of horizontal_scrolling_announcement().
	 */
	function announcement() {
		horizontal_scrolling_announcement();
	}
}
