<?php
/**
 * Installation and upgrades.
 *
 * @package HorizontalScrollingAnnouncement
 */

defined( 'ABSPATH' ) || exit;

/**
 * Activation: create the table and default settings.
 */
function hsa_activate() {
	hsa_install_schema();

	foreach ( hsa_default_settings() as $key => $value ) {
		add_option( $key, $value );
	}

	hsa_migrate_legacy();
	update_option( 'hsa_pluginversion', HSA_DB_VERSION );
}

/**
 * Run the upgrade when the stored schema version is older than this code.
 *
 * Earlier versions asked users to deactivate and reactivate after updating;
 * this makes that unnecessary.
 */
function hsa_maybe_upgrade() {
	if ( get_option( 'hsa_pluginversion' ) !== HSA_DB_VERSION ) {
		hsa_activate();
	}
}

/**
 * Create or update the table with dbDelta().
 */
function hsa_install_schema() {
	global $wpdb;

	$table   = hsa_table();
	$collate = $wpdb->get_charset_collate();

	// Dates are NULL when there is no limit: zero dates ('0000-00-00') are
	// rejected by MySQL in strict mode, which is the default nowadays.
	$sql = "CREATE TABLE {$table} (
		hsa_id mediumint(9) NOT NULL AUTO_INCREMENT,
		hsa_text text NOT NULL,
		hsa_order int(11) NOT NULL DEFAULT 1,
		hsa_status char(3) NOT NULL DEFAULT 'YES',
		hsa_date datetime NULL DEFAULT NULL,
		hsa_link varchar(1024) NOT NULL DEFAULT '',
		hsa_group varchar(100) NOT NULL DEFAULT 'GROUP1',
		hsa_dateend datetime NULL DEFAULT NULL,
		hsa_datestart datetime NULL DEFAULT NULL,
		hsa_target varchar(20) NOT NULL DEFAULT '_self',
		hsa_extra1 varchar(100) NOT NULL DEFAULT '',
		hsa_extra2 varchar(100) NOT NULL DEFAULT '',
		hsa_extra3 varchar(100) NOT NULL DEFAULT '',
		hsa_extra4 varchar(100) NOT NULL DEFAULT '',
		hsa_options text NULL,
		PRIMARY KEY  (hsa_id),
		KEY hsa_group (hsa_group)
	) {$collate};";

	$table_exists = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table );

	// Old tables may hold zero dates; let MySQL convert them before dbDelta runs.
	$mode = $wpdb->get_var( 'SELECT @@SESSION.sql_mode' );
	$wpdb->query( "SET SESSION sql_mode = ''" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	if ( $table_exists ) {
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query(
			"ALTER TABLE {$table}
				MODIFY hsa_date datetime NULL DEFAULT NULL,
				MODIFY hsa_dateend datetime NULL DEFAULT NULL,
				MODIFY hsa_datestart datetime NULL DEFAULT NULL"
		);
		$wpdb->query( "UPDATE {$table} SET hsa_date = NULL WHERE hsa_date < '1000-01-01'" );
		$wpdb->query( "UPDATE {$table} SET hsa_datestart = NULL WHERE hsa_datestart < '1000-01-01'" );
		$wpdb->query( "UPDATE {$table} SET hsa_dateend = NULL WHERE hsa_dateend < '1000-01-01' OR hsa_dateend >= '9999-01-01'" );
		$engine = $wpdb->get_var( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table ) );
		if ( $engine && 'innodb' !== strtolower( $engine ) ) {
			$wpdb->query( "ALTER TABLE {$table} ENGINE=InnoDB" );
		}
		// Up to 9.x the table had a UNIQUE key instead of a primary key.
		$has_primary = $wpdb->get_var( "SHOW INDEX FROM {$table} WHERE Key_name = 'PRIMARY'" );
		if ( ! $has_primary ) {
			$wpdb->query( "ALTER TABLE {$table} DROP INDEX hsa_id, ADD PRIMARY KEY (hsa_id)" );
		}
		// phpcs:enable
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	// Old tables were created as utf8 (no emoji support); match the site charset.
	if ( $table_exists && 'utf8mb4' === $wpdb->charset ) {
		$collation = $wpdb->get_var( $wpdb->prepare( 'SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table ) );
		if ( $collation && 0 !== strpos( $collation, 'utf8mb4' ) ) {
			$collate = $wpdb->collate ? ' COLLATE ' . esc_sql( $wpdb->collate ) : '';
			$wpdb->query( "ALTER TABLE {$table} CONVERT TO CHARACTER SET utf8mb4{$collate}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		}
	}

	$wpdb->query( $wpdb->prepare( 'SET SESSION sql_mode = %s', (string) $mode ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	if ( ! $table_exists ) {
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$table,
			array(
				'hsa_text'  => __( 'Horizontal Scrolling Announcement is installed. Edit this text under Settings → Horizontal Scrolling.', 'horizontal-scrolling-announcement' ),
				'hsa_group' => 'GROUP1',
			)
		);
	}
}

/**
 * Clean up data left by versions up to 9.x.
 *
 * - Converts the serialized options of fixed bars to JSON, dropping
 *   "hsa_author_css", the switch that loaded remote code.
 * - Removes the Google+ setting (the service closed in 2019).
 */
function hsa_migrate_legacy() {
	global $wpdb;
	$table = hsa_table();

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( "SELECT hsa_id, hsa_options FROM {$table} WHERE hsa_options IS NOT NULL AND hsa_options <> ''" );

	foreach ( (array) $rows as $row ) {
		if ( is_array( json_decode( $row->hsa_options, true ) ) ) {
			continue;
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$table,
			array( 'hsa_options' => wp_json_encode( hsa_decode_fixed_options( $row->hsa_options ) ) ),
			array( 'hsa_id' => (int) $row->hsa_id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	delete_option( 'hsa_googlep_url' );
}
