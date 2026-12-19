<?php
/**
 * Database schema and upgrades.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Data;

/**
 * Creates and upgrades the measurements table, and cleans up after 1.x.
 */
final class Schema {

	public const DB_VERSION        = '2';
	public const DB_VERSION_OPTION = 'mkdaiq_db_version';

	/**
	 * Name of the measurements table.
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'mkdaiq_measurements';
	}

	/**
	 * Whether the schema of this site is current.
	 */
	public static function isCurrent(): bool {
		return self::DB_VERSION === get_option( self::DB_VERSION_OPTION );
	}

	/**
	 * Creates or upgrades the table. Returns true when something changed.
	 */
	public static function install(): bool {
		global $wpdb;

		if ( self::isCurrent() ) {
			return false;
		}

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		// One row per station, pollutant and hour. Values are concentrations
		// (µg/m³, CO in mg/m³); measured_at is the end of the hour, local time.
		dbDelta(
			"CREATE TABLE {$table} (
				station_id smallint(5) unsigned NOT NULL,
				pollutant tinyint(3) unsigned NOT NULL,
				measured_at datetime NOT NULL,
				value decimal(10,4) NOT NULL,
				PRIMARY KEY  (station_id,pollutant,measured_at),
				KEY measured_at (measured_at)
			) {$charset};"
		);

		$previous = get_option( self::DB_VERSION_OPTION );
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );

		if ( false === $previous ) {
			self::cleanupLegacy();
		}

		return true;
	}

	/**
	 * Drops the table and deletes every option and transient of the plugin.
	 */
	public static function uninstall(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table() ) );

		foreach ( array( 'mkdaiq_settings', 'mkdaiq_stations', 'mkdaiq_latest', 'mkdaiq_sync', 'mkdaiq_data_version', self::DB_VERSION_OPTION ) as $option ) {
			delete_option( $option );
		}

		self::deleteTransients();
	}

	/**
	 * 1.x cached raw portal responses in transients and cleaned them with its
	 * own daily cron event. Both are obsolete.
	 */
	private static function cleanupLegacy(): void {
		wp_clear_scheduled_hook( 'mkdaiq_self_clean' );
		self::deleteTransients();
	}

	/**
	 * Deletes the plugin's transients stored in the options table.
	 */
	public static function deleteTransients(): void {
		global $wpdb;
		foreach ( array( '_transient_mkdaiq_', '_transient_timeout_mkdaiq_' ) as $prefix ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );
		}
	}
}
