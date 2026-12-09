<?php
/**
 * Installation and schema upgrades.
 *
 * @package HSAM
 */

defined( 'ABSPATH' ) || exit;

/**
 * Create or update the table and the default settings.
 */
function hsam_install() {
	global $wpdb;

	$table   = hsam_table();
	$collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		type varchar(10) NOT NULL DEFAULT 'scroll',
		content text NOT NULL,
		link varchar(1024) NOT NULL DEFAULT '',
		new_tab tinyint(1) NOT NULL DEFAULT 0,
		active tinyint(1) NOT NULL DEFAULT 1,
		sort_order int(11) NOT NULL DEFAULT 1,
		group_name varchar(100) NOT NULL DEFAULT 'GROUP1',
		date_start datetime NULL DEFAULT NULL,
		date_end datetime NULL DEFAULT NULL,
		options longtext NULL,
		legacy_id bigint(20) unsigned NULL DEFAULT NULL,
		created_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY type_group (type,group_name),
		KEY legacy_id (legacy_id)
	) {$collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	add_option( 'hsam_settings', hsam_default_settings() );
	update_option( 'hsam_db_version', HSAM_DB_VERSION );
}

/**
 * Run the installer when the stored schema version differs from this code.
 */
function hsam_maybe_upgrade() {
	if ( get_option( 'hsam_db_version' ) !== HSAM_DB_VERSION ) {
		hsam_install();
	}
}
