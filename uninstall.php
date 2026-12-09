<?php
/**
 * Remove this plugin's data when it is deleted from the Plugins screen.
 * The old plugin's table and settings are never touched.
 *
 * @package HSAM
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

delete_option( 'hsam_settings' );
delete_option( 'hsam_db_version' );
delete_option( 'widget_hsam_ticker' );

$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}hsam_announcements" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
