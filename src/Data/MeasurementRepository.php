<?php
/**
 * Stored measurements.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Data;

use DateTimeImmutable;
use MKDAIQ\Domain\Interval;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Support\Clock;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- The plugin's own table; results are cached one level up by ResponseCache.

/**
 * Hourly measurements in the `{prefix}mkdaiq_measurements` table.
 */
final class MeasurementRepository {

	private const BATCH = 400;

	/**
	 * Inserts or updates rows. Values sent again by the portal (late
	 * corrections) overwrite the stored ones.
	 *
	 * @param list<array{0: int, 1: int, 2: string, 3: float}> $rows Rows of [station id, pollutant id, Y-m-d H:i:s, value].
	 * @return int Number of rows sent to the database.
	 */
	public function upsert( array $rows ): int {
		global $wpdb;
		$table = Schema::table();
		$count = 0;

		foreach ( array_chunk( $rows, self::BATCH ) as $chunk ) {
			$placeholders = implode( ',', array_fill( 0, count( $chunk ), '(%d,%d,%s,%f)' ) );
			$values       = array_merge( array( $table ), ...array_map( 'array_values', $chunk ) );
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $placeholders holds only %d/%s/%f placeholders, filled from $values.
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO %i (station_id,pollutant,measured_at,value) VALUES {$placeholders} ON DUPLICATE KEY UPDATE value=VALUES(value)",
					$values
				)
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber

			$count += count( $chunk );
		}

		return $count;
	}

	/**
	 * Values of one pollutant at several stations, hourly or as daily averages.
	 * A day's average covers its readings from 01:00 to 24:00, since readings
	 * are labelled with the end of their hour.
	 *
	 * @param list<int>         $station_ids Station ids.
	 * @param Pollutant         $pollutant   Pollutant.
	 * @param DateTimeImmutable $from        First hour-ending timestamp.
	 * @param DateTimeImmutable $to          Last hour-ending timestamp.
	 * @param Interval          $interval    Resolution.
	 * @return array<int, array<string, float>> Values per station id, keyed by Interval::format() label.
	 */
	public function series( array $station_ids, Pollutant $pollutant, DateTimeImmutable $from, DateTimeImmutable $to, Interval $interval ): array {
		global $wpdb;
		if ( array() === $station_ids ) {
			return array();
		}
		$in   = implode( ',', array_fill( 0, count( $station_ids ), '%d' ) );
		$args = array_merge( array( Schema::table() ), $station_ids, array( $pollutant->id(), $from->format( 'Y-m-d H:i:s' ), $to->format( 'Y-m-d H:i:s' ) ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $in holds only %d placeholders, filled from $args.
		if ( Interval::Hour === $interval ) {
			$query = $wpdb->prepare(
				"SELECT station_id, DATE_FORMAT(measured_at, '%%Y-%%m-%%d %%H:%%i') AS label, value FROM %i WHERE station_id IN ({$in}) AND pollutant = %d AND measured_at BETWEEN %s AND %s",
				$args
			);
		} else {
			$query = $wpdb->prepare(
				"SELECT station_id, DATE(DATE_SUB(measured_at, INTERVAL 1 HOUR)) AS label, AVG(value) AS value FROM %i WHERE station_id IN ({$in}) AND pollutant = %d AND measured_at BETWEEN %s AND %s GROUP BY station_id, label",
				$args
			);
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber

		$points = array();
		foreach ( (array) $wpdb->get_results( $query, ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared above.
			$points[ (int) $row['station_id'] ][ (string) $row['label'] ] = (float) $row['value'];
		}
		return $points;
	}

	/**
	 * Average of every pollutant at every station between two timestamps.
	 *
	 * @param DateTimeImmutable $from First hour-ending timestamp.
	 * @param DateTimeImmutable $to   Last hour-ending timestamp.
	 * @return array<int, array<string, float>> Averages per station id, keyed by pollutant key.
	 */
	public function averages( DateTimeImmutable $from, DateTimeImmutable $to ): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT station_id, pollutant, AVG(value) AS value FROM %i WHERE measured_at BETWEEN %s AND %s GROUP BY station_id, pollutant',
				Schema::table(),
				$from->format( 'Y-m-d H:i:s' ),
				$to->format( 'Y-m-d H:i:s' )
			),
			ARRAY_A
		);
		return $this->byStation( (array) $rows );
	}

	/**
	 * Last value of every pollutant at every station between two timestamps.
	 *
	 * @param DateTimeImmutable $from First hour-ending timestamp.
	 * @param DateTimeImmutable $to   Last hour-ending timestamp.
	 * @return array<int, array<string, float>> Values per station id, keyed by pollutant key.
	 */
	public function lastValues( DateTimeImmutable $from, DateTimeImmutable $to ): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT m.station_id, m.pollutant, m.value
				FROM %i m
				INNER JOIN (
					SELECT station_id, pollutant, MAX(measured_at) AS last_at
					FROM %i WHERE measured_at BETWEEN %s AND %s
					GROUP BY station_id, pollutant
				) l ON l.station_id = m.station_id AND l.pollutant = m.pollutant AND l.last_at = m.measured_at',
				Schema::table(),
				Schema::table(),
				$from->format( 'Y-m-d H:i:s' ),
				$to->format( 'Y-m-d H:i:s' )
			),
			ARRAY_A
		);
		return $this->byStation( (array) $rows );
	}

	/**
	 * First and last stored timestamps and the row count.
	 *
	 * @return array{oldest: ?DateTimeImmutable, newest: ?DateTimeImmutable, rows: int}
	 */
	public function coverage(): array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT MIN(measured_at) AS oldest, MAX(measured_at) AS newest, COUNT(*) AS total FROM %i', Schema::table() ), ARRAY_A );

		return array(
			'oldest' => Clock::parse( is_array( $row ) ? (string) $row['oldest'] : null ),
			'newest' => Clock::parse( is_array( $row ) ? (string) $row['newest'] : null ),
			'rows'   => is_array( $row ) ? (int) $row['total'] : 0,
		);
	}

	/**
	 * Whether stored data covers a range.
	 *
	 * @param DateTimeImmutable $from Start.
	 */
	public function covers( DateTimeImmutable $from ): bool {
		$oldest = $this->coverage()['oldest'];
		return null !== $oldest && $oldest <= $from->modify( '+1 hour' );
	}

	/**
	 * Deletes rows measured before a timestamp.
	 *
	 * @param DateTimeImmutable $before Cut-off.
	 * @return int Deleted rows.
	 */
	public function prune( DateTimeImmutable $before ): int {
		global $wpdb;
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE measured_at < %s', Schema::table(), $before->format( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * Groups (station_id, pollutant, value) rows.
	 *
	 * @param array<int, array<string, mixed>> $rows Rows.
	 * @return array<int, array<string, float>>
	 */
	private function byStation( array $rows ): array {
		$out = array();
		foreach ( $rows as $row ) {
			$pollutant = Pollutant::fromId( (int) $row['pollutant'] );
			if ( $pollutant ) {
				$out[ (int) $row['station_id'] ][ $pollutant->value ] = (float) $row['value'];
			}
		}
		return $out;
	}
}
