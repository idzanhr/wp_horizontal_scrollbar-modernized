<?php
/**
 * Plugin Name:       Horizontal Scrolling Announcement
 * Plugin URI:        https://idzan.hr
 * Description:       Scrolling announcement ticker (shortcode, widget, template tag) and fixed top/bottom announcement bars.
 * Version:           10.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Marko Idzan
 * Author URI:        https://idzan.hr
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       horizontal-scrolling-announcement
 * Domain Path:       /languages
 * Update URI:        https://idzan.hr/
 *
 * The "Update URI" header stops WordPress from replacing this maintained
 * version with the abandoned copy of the same slug from WordPress.org.
 *
 * @package HorizontalScrollingAnnouncement
 */

defined( 'ABSPATH' ) || exit;

define( 'HSA_VERSION', '10.0.0' );
define( 'HSA_DB_VERSION', '10.0' );
define( 'HSA_FILE', __FILE__ );
define( 'HSA_DIR', plugin_dir_path( __FILE__ ) );
define( 'HSA_URL', plugin_dir_url( __FILE__ ) );
define( 'HSA_SLUG', 'horizontal-scrolling-announcement' );
define( 'HSA_HOME', 'https://idzan.hr' );

require_once HSA_DIR . 'includes/functions.php';
require_once HSA_DIR . 'includes/install.php';
require_once HSA_DIR . 'includes/render.php';
require_once HSA_DIR . 'includes/class-hsa-widget.php';

if ( is_admin() ) {
	require_once HSA_DIR . 'includes/admin.php';
}

register_activation_hook( __FILE__, 'hsa_activate' );
add_action( 'plugins_loaded', 'hsa_maybe_upgrade' );
add_action( 'init', 'hsa_load_textdomain' );
add_action( 'init', 'hsa_register_shortcode' );
add_action( 'widgets_init', 'hsa_register_widget' );
add_action( 'wp_enqueue_scripts', 'hsa_enqueue_front_assets' );
add_action( 'wp_footer', 'hsa_render_fixed_bars' );

/**
 * Load translations.
 */
function hsa_load_textdomain() {
	load_plugin_textdomain( 'horizontal-scrolling-announcement', false, dirname( plugin_basename( HSA_FILE ) ) . '/languages' );
}

/**
 * Register the shortcode.
 */
function hsa_register_shortcode() {
	add_shortcode( 'horizontal-scrolling', 'hsa_shortcode' );
}

/**
 * Register the widget.
 */
function hsa_register_widget() {
	register_widget( 'HSA_Widget' );
}

/*
 * Template tags kept for themes that call the old functions directly.
 */
if ( ! function_exists( 'horizontal_scrolling_announcement' ) ) {
	/**
	 * Print the ticker for all scrolling groups.
	 */
	function horizontal_scrolling_announcement() {
		echo hsa_shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in hsa_shortcode().
	}
}

if ( ! function_exists( 'announcement' ) ) {
	/**
	 * Legacy alias of horizontal_scrolling_announcement().
	 */
	function announcement() {
		horizontal_scrolling_announcement();
	}
}

if ( ! function_exists( 'newannouncement' ) ) {
	/**
	 * Print the ticker for one group.
	 *
	 * @param string $group Group name.
	 */
	function newannouncement( $group = 'GROUP1' ) {
		echo hsa_shortcode( array( 'group' => $group ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in hsa_shortcode().
	}
}
