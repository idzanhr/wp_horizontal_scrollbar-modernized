<?php
/**
 * Remove all plugin data when the plugin is deleted from the Plugins screen.
 *
 * @package HorizontalScrollingAnnouncement
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$hsa_options = array(
	'hsa_title',
	'hsa_scrollamount',
	'hsa_scrolldelay',
	'hsa_direction',
	'hsa_style',
	'hsa_pluginversion',
	'hsa_noannouncement',
	'hsa_capability',
	'hsa_fb_page_url',
	'hsa_youtube_channel_url',
	'hsa_twitter_url',
	'hsa_googlep_url',
);

foreach ( $hsa_options as $hsa_option ) {
	delete_option( $hsa_option );
}

delete_option( 'widget_horizontalscrolling' );

$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}hsa_plugin" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
