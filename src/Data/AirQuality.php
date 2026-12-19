<?php
/**
 * Read model used by every component, endpoint and ability.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Data;

use DateTimeImmutable;
use MKDAIQ\Api\PortalException;
use MKDAIQ\Cache\ResponseCache;
use MKDAIQ\Domain\Interval;
use MKDAIQ\Domain\Level;
use MKDAIQ\Domain\Period;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Domain\Reading;
use MKDAIQ\Domain\Series;
use MKDAIQ\Domain\Snapshot;
use MKDAIQ\Domain\Station;
use MKDAIQ\Support\Clock;

/**
 * Answers questions about air quality from the local table, and from the
 * portal (cached for a week) for dates older than what is stored.
 */
final class AirQuality {

	/**
	 * At most this many on-demand portal requests per hour, so visitors asking
	 * for many old dates cannot make the site hammer the portal.
	 */
	private const ON_DEMAND_PER_HOUR = 20;

	/**
	 * Constructor.
	 *
	 * @param StationRepository     $stations     Stations.
	 * @param MeasurementRepository $measurements Measurements.
	 * @param Sync                  $sync         Sync.
	 * @param ResponseCache         $cache        Response cache.
	 */
	public function __construct(
		private readonly StationRepository $stations,
		private readonly MeasurementRepository $measurements,
		private readonly Sync $sync,
		private readonly ResponseCache $cache,
	) {}

	/**
	 * Station registry.
	 */
	public function stations(): StationRepository {
		return $this->stations;
	}

	/**
	 * One station.
	 *
	 * @param int $id Station id.
	 */
	public function station( int $id ): ?Station {
		return $this->stations->get( $id );
	}

	/**
	 * Latest hour of every station, with the portal's official index levels.
	 */
	public function live(): Snapshot {
		$this->sync->maybeSync();
		$latest = $this->sync->latest();

		$readings = array();
		$newest   = null;
		foreach ( $latest['rows'] as $row ) {
			$time     = Clock::parse( (string) $row['time'] );
			$official = array();
			foreach ( (array) $row['levels'] as $key => $code ) {
				$level = Level::tryFrom( (int) $code );
				if ( $level ) {
					$official[ (string) $key ] = $level;
				}
			}
			$values = array_map( 'floatval', (array) $row['values'] );
			$id     = (int) $row['station'];
			if ( null === $this->stations->get( $id ) ) {
				continue;
			}
			$readings[ $id ] = new Reading( $id, $time, $values, $official );
			if ( $time && array() !== $values && ( null === $newest || $time > $newest ) ) {
				$newest = $time;
			}
		}

		return new Snapshot( Snapshot::MODE_LIVE, $newest, $readings );
	}

	/**
	 * Daily averages of every station on a day.
	 *
	 * @param DateTimeImmutable $day Day.
	 */
	public function daily( DateTimeImmutable $day ): Snapshot {
		[ $from, $to ] = Period::Day->window( $day );

		$values = $this->cache->remember(
			'daily|' . $day->format( 'Y-m-d' ),
			function () use ( $day, $from, $to ): array {
				if ( $this->measurements->covers( $from ) ) {
					return $this->measurements->averages( $from, $to );
				}
				$out = array();
				foreach ( $this->history( $day, $day, Interval::Day ) as [ $station_id, $key, , $value ] ) {
					$out[ $station_id ][ $key ] = $value;
				}
				return $out;
			}
		);

		$readings = array();
		foreach ( $values as $station_id => $pollutants ) {
			$readings[ (int) $station_id ] = new Reading( (int) $station_id, $day, $pollutants );
		}
		return new Snapshot( Snapshot::MODE_DAILY, $day, $readings );
	}

	/**
	 * Live data for today, daily averages for other days.
	 *
	 * @param DateTimeImmutable $day Day.
	 */
	public function snapshot( DateTimeImmutable $day ): Snapshot {
		return Clock::isToday( $day ) ? $this->live() : $this->daily( $day );
	}

	/**
	 * A pollutant's series at several stations over a period ending on a day.
	 *
	 * @param list<int>         $station_ids Station ids.
	 * @param Pollutant         $pollutant   Pollutant.
	 * @param Period            $period      Period.
	 * @param DateTimeImmutable $end         Last day.
	 * @param Interval|null     $interval    Resolution; the period's default when null.
	 */
	public function series( array $station_ids, Pollutant $pollutant, Period $period, DateTimeImmutable $end, ?Interval $interval = null ): Series {
		$interval    ??= $period->defaultInterval();
		[ $from, $to ] = $period->window( $end );

		if ( Interval::Day === $interval ) {
			$from = $from->setTime( 0, 0 );
			$to   = $end->setTime( 0, 0 );
		} elseif ( Clock::isToday( $end ) ) {
			// No empty future hours on today's chart.
			$to = min( $to, Clock::now()->setTime( (int) Clock::now()->format( 'H' ), 0 ) );
		}

		if ( Clock::isToday( $end ) ) {
			$this->sync->maybeSync();
		}

		$points = $this->cache->remember(
			implode( '|', array( 'series', implode( ',', $station_ids ), $pollutant->value, $period->value, $end->format( 'Y-m-d' ), $interval->value ) ),
			function () use ( $station_ids, $pollutant, $period, $end, $interval ): array {
				[ $first ] = $period->window( $end );
				if ( $this->measurements->covers( $first ) ) {
					[ $from, $to ] = $period->window( $end );
					return $this->measurements->series( $station_ids, $pollutant, $from, $to, $interval );
				}
				$wanted = array_flip( $station_ids );
				$out    = array();
				$start  = $end->modify( '-' . ( $period->days() - 1 ) . ' days' );
				foreach ( $this->history( $start, $end, $interval ) as [ $station_id, $key, $label, $value ] ) {
					if ( $key === $pollutant->value && isset( $wanted[ $station_id ] ) ) {
						$out[ $station_id ][ $label ] = $value;
					}
				}
				return $out;
			}
		);

		return Series::fromPoints( $pollutant, $interval, $from, $to, $station_ids, $points );
	}

	/**
	 * Values per station for a ranking: the last value in the period, or the
	 * period's average.
	 *
	 * @param Period            $period Period.
	 * @param DateTimeImmutable $end    Last day.
	 * @param bool              $average Average instead of last value.
	 * @return array<int, Reading> Readings keyed by station id.
	 */
	public function aggregate( Period $period, DateTimeImmutable $end, bool $average ): array {
		if ( ! $average && Clock::isToday( $end ) ) {
			return $this->live()->readings;
		}

		[ $from, $to ] = $period->window( $end );
		$values        = $this->cache->remember(
			implode( '|', array( 'aggregate', $period->value, $end->format( 'Y-m-d' ), $average ? 'avg' : 'last' ) ),
			function () use ( $from, $to, $end, $period, $average ): array {
				if ( $this->measurements->covers( $from ) ) {
					return $average ? $this->measurements->averages( $from, $to ) : $this->measurements->lastValues( $from, $to );
				}
				$start  = $end->modify( '-' . ( $period->days() - 1 ) . ' days' );
				$sums   = array();
				$last   = array();
				$counts = array();
				foreach ( $this->history( $start, $end, $average ? Interval::Day : Interval::Hour ) as [ $station_id, $key, $label, $value ] ) {
					$sums[ $station_id ][ $key ]   = ( $sums[ $station_id ][ $key ] ?? 0 ) + $value;
					$counts[ $station_id ][ $key ] = ( $counts[ $station_id ][ $key ] ?? 0 ) + 1;
					$last[ $station_id ][ $key ]   = $value;
				}
				if ( ! $average ) {
					return $last;
				}
				$out = array();
				foreach ( $sums as $station_id => $by_key ) {
					foreach ( $by_key as $key => $sum ) {
						$out[ $station_id ][ $key ] = $sum / $counts[ $station_id ][ $key ];
					}
				}
				return $out;
			}
		);

		$readings = array();
		foreach ( $values as $station_id => $pollutants ) {
			$readings[ (int) $station_id ] = new Reading( (int) $station_id, $end, $pollutants );
		}
		return $readings;
	}

	/**
	 * History of all stations from the portal, cached for a week (past data
	 * does not change). Returns no rows when the portal fails or the hourly
	 * budget of on-demand requests is spent.
	 *
	 * @param DateTimeImmutable $from     First day.
	 * @param DateTimeImmutable $to       Last day.
	 * @param Interval          $interval Resolution.
	 * @return list<array{0: int, 1: string, 2: string, 3: float}>
	 */
	private function history( DateTimeImmutable $from, DateTimeImmutable $to, Interval $interval ): array {
		$key    = 'mkdaiq_hist_' . md5( $from->format( 'Ymd' ) . $to->format( 'Ymd' ) . $interval->value );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$budget_key = 'mkdaiq_ondemand_' . gmdate( 'YmdH' );
		$used       = (int) get_transient( $budget_key );
		if ( $used >= self::ON_DEMAND_PER_HOUR ) {
			return array();
		}
		set_transient( $budget_key, $used + 1, HOUR_IN_SECONDS );

		try {
			$rows = $this->sync->fetchHistory( $from, $to, $interval );
		} catch ( PortalException ) {
			return array();
		}
		set_transient( $key, $rows, WEEK_IN_SECONDS );
		return $rows;
	}
}
