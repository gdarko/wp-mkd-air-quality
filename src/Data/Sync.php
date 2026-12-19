<?php
/**
 * Data synchronisation.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Data;

use DateTimeImmutable;
use MKDAIQ\Api\PortalClient;
use MKDAIQ\Api\PortalException;
use MKDAIQ\Cache\ResponseCache;
use MKDAIQ\Domain\Interval;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Domain\Station;
use MKDAIQ\Settings\Settings;
use MKDAIQ\Support\Clock;

/**
 * Keeps the local copy of the network's data fresh: the latest hour every
 * hour, the last two days of hourly readings (so late corrections land), the
 * station registry daily, and old rows pruned by the retention setting.
 */
final class Sync {

	public const HOOK_HOURLY   = 'mkdaiq_sync_hourly';
	public const HOOK_DAILY    = 'mkdaiq_daily';
	public const HOOK_BACKFILL = 'mkdaiq_backfill';

	public const LATEST_OPTION = 'mkdaiq_latest';
	public const STATE_OPTION  = 'mkdaiq_sync';

	private const LOCK = 'mkdaiq_sync_lock';

	/**
	 * Sync on read when the last success is older than this (seconds).
	 */
	private const STALE_AFTER = 75 * MINUTE_IN_SECONDS;

	/**
	 * Constructor.
	 *
	 * @param PortalClient          $portal       Portal client.
	 * @param StationRepository     $stations     Stations.
	 * @param MeasurementRepository $measurements Measurements.
	 * @param ResponseCache         $cache        Response cache.
	 * @param Settings              $settings     Settings.
	 */
	public function __construct(
		private readonly PortalClient $portal,
		private readonly StationRepository $stations,
		private readonly MeasurementRepository $measurements,
		private readonly ResponseCache $cache,
		private readonly Settings $settings,
	) {}

	/**
	 * Registers cron callbacks.
	 */
	public function register(): void {
		add_action(
			self::HOOK_HOURLY,
			function (): void {
				$this->hourly();
			}
		);
		add_action( self::HOOK_DAILY, $this->daily( ... ) );
		add_action(
			self::HOOK_BACKFILL,
			function ( $days = 31 ): void {
				$this->backfill( (int) $days );
			}
		);
	}

	/**
	 * Schedules the recurring events (idempotent).
	 */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::HOOK_HOURLY ) ) {
			// Twenty minutes past the hour: the portal publishes an hour shortly after it ends.
			$next = Clock::now()->setTime( (int) Clock::now()->format( 'H' ), 20 );
			if ( $next <= Clock::now() ) {
				$next = $next->modify( '+1 hour' );
			}
			wp_schedule_event( $next->getTimestamp(), 'hourly', self::HOOK_HOURLY );
		}
		if ( ! wp_next_scheduled( self::HOOK_DAILY ) ) {
			wp_schedule_event( Clock::today()->modify( '+1 day' )->setTime( 3, 10 )->getTimestamp(), 'daily', self::HOOK_DAILY );
		}
	}

	/**
	 * Schedules a one-off backfill in the background.
	 *
	 * @param int $days Days of history to load.
	 */
	public static function scheduleBackfill( int $days = 31 ): void {
		if ( ! wp_next_scheduled( self::HOOK_BACKFILL, array( $days ) ) ) {
			wp_schedule_single_event( time() + 30, self::HOOK_BACKFILL, array( $days ) );
		}
	}

	/**
	 * Whether a backfill is waiting to run.
	 */
	public static function backfillQueued(): bool {
		foreach ( (array) _get_cron_array() as $events ) {
			if ( isset( $events[ self::HOOK_BACKFILL ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Removes every scheduled event of the plugin.
	 */
	public static function unschedule(): void {
		foreach ( array( self::HOOK_HOURLY, self::HOOK_DAILY, self::HOOK_BACKFILL, 'mkdaiq_self_clean' ) as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}
	}

	/**
	 * Hourly job: latest hour and the last two days of readings.
	 *
	 * @return bool Whether it succeeded.
	 */
	public function hourly(): bool {
		return $this->run(
			function (): int {
				if ( $this->stations->fetchedAt() < time() - DAY_IN_SECONDS ) {
					$this->refreshStations();
				}
				$this->refreshLatest();
				$today = Clock::today();
				return $this->load( $today->modify( '-1 day' ), $today );
			}
		);
	}

	/**
	 * Daily job: station registry and pruning.
	 */
	public function daily(): void {
		$this->run(
			function (): int {
				$this->refreshStations();
				$days = (int) $this->settings->get( 'retention_days' );
				if ( $days > 0 ) {
					$this->measurements->prune( Clock::today()->modify( '-' . $days . ' days' ) );
				}
				return 0;
			}
		);
	}

	/**
	 * Loads several days of history, one month per request.
	 *
	 * @param int $days Days to load, counting today.
	 * @return bool Whether it succeeded.
	 */
	public function backfill( int $days ): bool {
		$days = max( 1, min( 3650, $days ) );
		return $this->run(
			function () use ( $days ): int {
				if ( array() === get_option( StationRepository::OPTION, array() ) ) {
					$this->refreshStations();
				}
				$end   = Clock::today();
				$start = $end->modify( '-' . ( $days - 1 ) . ' days' );
				$rows  = 0;
				for ( $from = $start; $from <= $end; $from = $from->modify( '+' . PortalClient::MAX_DAYS_PER_REQUEST . ' days' ) ) {
					$to    = min( $end, $from->modify( '+' . ( PortalClient::MAX_DAYS_PER_REQUEST - 1 ) . ' days' ) );
					$rows += $this->load( $from, $to );
				}
				$this->setState( array( 'backfilled_from' => $start->format( 'Y-m-d' ) ) );
				return $rows;
			}
		);
	}

	/**
	 * Runs the hourly job when data is stale and cron did not, at most once
	 * at a time across requests.
	 */
	public function maybeSync(): void {
		$state = $this->state();
		if ( (int) ( $state['last_success'] ?? 0 ) > time() - self::STALE_AFTER ) {
			return;
		}
		if ( (int) ( $state['last_run'] ?? 0 ) > time() - 5 * MINUTE_IN_SECONDS ) {
			return; // Tried recently and failed: don't hammer the portal.
		}
		$this->hourly();
	}

	/**
	 * Sync state: last_run, last_success, last_error, last_rows, backfilled_from.
	 *
	 * @return array<string, mixed>
	 */
	public function state(): array {
		$state = get_option( self::STATE_OPTION, array() );
		return is_array( $state ) ? $state : array();
	}

	/**
	 * The stored latest hour, as the portal sent it.
	 *
	 * @return array{fetched_at: int, rows: list<array<string, mixed>>}
	 */
	public function latest(): array {
		$latest = get_option( self::LATEST_OPTION, array() );
		return array(
			'fetched_at' => is_array( $latest ) ? (int) ( $latest['fetched_at'] ?? 0 ) : 0,
			'rows'       => is_array( $latest ) && is_array( $latest['rows'] ?? null ) ? $latest['rows'] : array(),
		);
	}

	/**
	 * Fetches the history of all stations between two days without storing
	 * it (for dates older than what is stored).
	 *
	 * @param DateTimeImmutable $from     First day.
	 * @param DateTimeImmutable $to       Last day.
	 * @param Interval          $interval Resolution.
	 * @return list<array{0: int, 1: string, 2: string, 3: float}> Rows of [station id, pollutant key, label, value].
	 * @throws PortalException When the portal fails.
	 */
	public function fetchHistory( DateTimeImmutable $from, DateTimeImmutable $to, Interval $interval ): array {
		$out = array();
		foreach ( $this->portal->measurements( array_keys( $this->stations->all() ), $from, $to, $interval ) as $row ) {
			foreach ( $this->parseRow( $row ) as [ $station_id, $pollutant, $time, $value ] ) {
				$out[] = array( $station_id, $pollutant->value, $time->format( $interval->format() ), $value );
			}
		}
		return $out;
	}

	/**
	 * Wraps a job with locking, error capture and state bookkeeping.
	 *
	 * @param callable(): int $job Returns the number of rows written.
	 */
	private function run( callable $job ): bool {
		if ( get_transient( self::LOCK ) ) {
			return false;
		}
		set_transient( self::LOCK, 1, 5 * MINUTE_IN_SECONDS );
		$this->setState( array( 'last_run' => time() ) );

		try {
			$rows = $job();
			$this->cache->bump();
			$this->setState(
				array(
					'last_success' => time(),
					'last_error'   => '',
					'last_rows'    => $rows,
				)
			);
			return true;
		} catch ( PortalException $e ) {
			$this->setState( array( 'last_error' => $e->getMessage() ) );
			return false;
		} finally {
			delete_transient( self::LOCK );
		}
	}

	/**
	 * Replaces the station registry.
	 *
	 * @throws PortalException When the portal fails.
	 */
	private function refreshStations(): void {
		$stations = array_values(
			array_filter(
				array_map( Station::fromPortal( ... ), $this->portal->stations() ),
				static fn( Station $s ): bool => $s->id > 0
			)
		);
		$this->stations->replace( $stations );
	}

	/**
	 * Stores the latest hour of every station.
	 *
	 * @throws PortalException When the portal fails.
	 */
	private function refreshLatest(): void {
		$rows = array();
		foreach ( $this->portal->latest( array_keys( $this->stations->all() ) ) as $row ) {
			$values = array();
			$levels = array();
			foreach ( Pollutant::cases() as $pollutant ) {
				$value = $row[ $pollutant->apiValueKey() ] ?? null;
				if ( is_numeric( $value ) ) {
					$values[ $pollutant->value ] = (float) $value;
				}
				$code = $row[ $pollutant->apiIndexKey() ]['code'] ?? null;
				if ( is_string( $code ) && (int) $code >= 1 && (int) $code <= 6 ) {
					$levels[ $pollutant->value ] = (int) $code;
				}
			}
			$rows[] = array(
				'station' => (int) ( $row['stationID'] ?? 0 ),
				'time'    => (string) ( $row['toTime'] ?? '' ),
				'values'  => $values,
				'levels'  => $levels,
			);
		}
		update_option(
			self::LATEST_OPTION,
			array(
				'fetched_at' => time(),
				'rows'       => $rows,
			),
			false
		);
	}

	/**
	 * Loads hourly readings between two days into the table.
	 *
	 * @param DateTimeImmutable $from First day.
	 * @param DateTimeImmutable $to   Last day.
	 * @return int Rows written.
	 * @throws PortalException When the portal fails.
	 */
	private function load( DateTimeImmutable $from, DateTimeImmutable $to ): int {
		$rows = array();
		foreach ( $this->portal->measurements( array_keys( $this->stations->all() ), $from, $to, Interval::Hour ) as $row ) {
			foreach ( $this->parseRow( $row ) as [ $station_id, $pollutant, $time, $value ] ) {
				$rows[] = array( $station_id, $pollutant->id(), $time->format( 'Y-m-d H:i:s' ), $value );
			}
		}
		return $this->measurements->upsert( $rows );
	}

	/**
	 * Turns a portal measurement row into (station, pollutant, time, value) tuples.
	 *
	 * @param array<string, mixed> $row Portal row.
	 * @return list<array{0: int, 1: Pollutant, 2: DateTimeImmutable, 3: float}>
	 */
	private function parseRow( array $row ): array {
		$station_id = $this->stations->idByName( (string) ( $row['stationName'] ?? '' ), (string) ( $row['stationNameEN'] ?? '' ) );
		$time       = Clock::parse( (string) ( $row['date'] ?? '' ) );
		if ( null === $station_id || null === $time ) {
			return array();
		}
		$out = array();
		foreach ( Pollutant::cases() as $pollutant ) {
			$value = $row[ $pollutant->apiValueKey() ] ?? null;
			if ( is_numeric( $value ) && (float) $value >= 0 ) {
				$out[] = array( $station_id, $pollutant, $time, (float) $value );
			}
		}
		return $out;
	}

	/**
	 * Merges values into the sync state.
	 *
	 * @param array<string, mixed> $values Values.
	 */
	private function setState( array $values ): void {
		update_option( self::STATE_OPTION, array_merge( $this->state(), $values ), false );
	}
}
