<?php
/**
 * Plugin Name:       Horizontal Scrolling Announcement – Modernized
 * Plugin URI:        https://idzan.hr
 * Description:       Scrolling announcement ticker (shortcode, widget or automatic) and fixed top/bottom announcement bars. Can run next to the old "Horizontal scrolling announcement" plugin and import its data.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Marko Idzan
 * Author URI:        https://idzan.hr
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       horizontal-scrolling-announcement-modernized
 * Update URI:        https://idzan.hr/
 *
 * This is a separate plugin from the old "Horizontal scrolling announcement"
 * (slug horizontal-scrolling-announcement): its own table, settings, function
 * names and shortcode, so both can be active while you migrate.
 *
 * @package HSAM
 */

defined( 'ABSPATH' ) || exit;

define( 'HSAM_VERSION', '1.0.0' );
define( 'HSAM_DB_VERSION', '1' );
define( 'HSAM_FILE', __FILE__ );
define( 'HSAM_DIR', plugin_dir_path( __FILE__ ) );
define( 'HSAM_URL', plugin_dir_url( __FILE__ ) );
define( 'HSAM_SLUG', 'hsam' );
define( 'HSAM_TD', 'horizontal-scrolling-announcement-modernized' );
define( 'HSAM_HOME', 'https://idzan.hr' );

require_once HSAM_DIR . 'includes/functions.php';
require_once HSAM_DIR . 'includes/install.php';
require_once HSAM_DIR . 'includes/render.php';
require_once HSAM_DIR . 'includes/class-hsam-widget.php';

if ( is_admin() ) {
	require_once HSAM_DIR . 'includes/migrate.php';
	require_once HSAM_DIR . 'includes/admin.php';
}

register_activation_hook( __FILE__, 'hsam_install' );
add_action( 'plugins_loaded', 'hsam_maybe_upgrade' );
add_action( 'plugins_loaded', 'hsam_legacy_compat', 20 );
add_action( 'init', 'hsam_register_shortcodes', 20 );
add_action( 'widgets_init', 'hsam_register_widget' );
add_action( 'wp_enqueue_scripts', 'hsam_register_front_assets' );
add_action( 'wp_footer', 'hsam_render_fixed_bars' );
hsam_register_auto_display();

/**
 * Shortcodes. [hsa-ticker] always; the old [horizontal-scrolling] tag only once
 * the old plugin is no longer active, so existing posts keep working after you
 * switch it off.
 */
function hsam_register_shortcodes() {
	add_shortcode( 'hsa-ticker', 'hsam_shortcode' );
	if ( ! shortcode_exists( 'horizontal-scrolling' ) ) {
		add_shortcode( 'horizontal-scrolling', 'hsam_shortcode' );
	}
}

/**
 * Register the widget.
 */
function hsam_register_widget() {
	register_widget( 'HSAM_Widget' );
}

/**
 * Template tags of the old plugin (newannouncement() etc.). Defined only when
 * the old plugin is not active, so theme code keeps working after the switch.
 */
function hsam_legacy_compat() {
	if ( ! function_exists( 'newannouncement' ) ) {
		require_once HSAM_DIR . 'includes/legacy-template-tags.php';
	}
}
