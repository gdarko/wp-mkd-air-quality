<?php
/**
 * Where the air is clean.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Data;

use DateTimeImmutable;
use MKDAIQ\Domain\Level;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Domain\Reading;
use MKDAIQ\Domain\Snapshot;
use MKDAIQ\Domain\Station;
use MKDAIQ\Support\Clock;

/**
 * Finds the places (towns, or Skopje as a whole) where the air is clean now,
 * and how often it was clean over the last days, to help plan a trip or an
 * outdoor day. A place counts only as clean as its most polluted station.
 *
 * @phpstan-type PlaceSummary array{
 *     key: string,
 *     stations: list<Station>,
 *     lat: float,
 *     lng: float,
 *     now: ?Level,
 *     score: ?float,
 *     dominant: ?Pollutant,
 *     value: ?float,
 *     days: array<string, ?Level>,
 *     clean_days: int,
 *     mean: ?float,
 * }
 */
final class CleanAir {

	public const MAX_DAYS = 14;

	/**
	 * Constructor.
	 *
	 * @param AirQuality $data Read model.
	 */
	public function __construct( private readonly AirQuality $data ) {}

	/**
	 * Places whose air is at or below the threshold now, most reliably clean
	 * first. When no place qualifies, the least polluted places instead, with
	 * $clean set to false.
	 *
	 * @param int       $days        Days of history including today.
	 * @param Level     $threshold   Worst level that still counts as clean.
	 * @param list<int> $station_ids Stations to consider; empty for all.
	 * @return array{clean: bool, time: ?DateTimeImmutable, days: list<DateTimeImmutable>, places: list<PlaceSummary>}
	 */
	public function find( int $days, Level $threshold, array $station_ids = array() ): array {
		$days  = max( 1, min( self::MAX_DAYS, $days ) );
		$today = Clock::today();
		$live  = $this->data->live();

		$dates = array();
		$daily = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$day                              = $today->modify( '-' . $i . ' days' );
			$dates[]                          = $day;
			$daily[ $day->format( 'Y-m-d' ) ] = $this->data->daily( $day );
		}

		$places = array();
		foreach ( $this->groups( $station_ids ) as $key => $stations ) {
			$places[] = $this->summary( $key, $stations, $live, $daily, $threshold );
		}

		$clean = array_values( array_filter( $places, static fn( array $p ): bool => null !== $p['now'] && $p['now']->value <= $threshold->value ) );
		usort(
			$clean,
			static fn( array $a, array $b ): int => array( $b['clean_days'], $a['mean'] ?? PHP_FLOAT_MAX, $a['score'] ) <=> array( $a['clean_days'], $b['mean'] ?? PHP_FLOAT_MAX, $b['score'] )
		);

		if ( array() === $clean ) {
			$least = array_values( array_filter( $places, static fn( array $p ): bool => null !== $p['now'] ) );
			usort( $least, static fn( array $a, array $b ): int => $a['score'] <=> $b['score'] );
			return array(
				'clean'  => false,
				'time'   => $live->time,
				'days'   => $dates,
				'places' => array_slice( $least, 0, 3 ),
			);
		}

		return array(
			'clean'  => true,
			'time'   => $live->time,
			'days'   => $dates,
			'places' => $clean,
		);
	}

	/**
	 * Active stations grouped by place.
	 *
	 * @param list<int> $station_ids Stations to consider; empty for all.
	 * @return array<string, list<Station>>
	 */
	private function groups( array $station_ids ): array {
		$wanted = array_flip( $station_ids );
		$groups = array();
		foreach ( $this->data->stations()->active() as $station ) {
			if ( array() === $wanted || isset( $wanted[ $station->id ] ) ) {
				$groups[ $station->placeKey() ][] = $station;
			}
		}
		return $groups;
	}

	/**
	 * Summary of one place.
	 *
	 * @param string                  $key       Place key.
	 * @param list<Station>           $stations  Its stations.
	 * @param Snapshot                $live      Latest hour.
	 * @param array<string, Snapshot> $daily     Daily averages by Y-m-d.
	 * @param Level                   $threshold Worst clean level.
	 * @return PlaceSummary
	 */
	private function summary( string $key, array $stations, Snapshot $live, array $daily, Level $threshold ): array {
		[ $now, $score, $reading ] = $this->worst( $stations, $live );

		$days   = array();
		$scores = array();
		$clean  = 0;
		foreach ( $daily as $date => $snapshot ) {
			[ $level, $day_score ] = $this->worst( $stations, $snapshot );
			$days[ $date ]         = $level;
			if ( null !== $day_score ) {
				$scores[] = $day_score;
			}
			if ( null !== $level && $level->value <= $threshold->value ) {
				++$clean;
			}
		}

		$dominant = $reading?->dominant();
		return array(
			'key'        => $key,
			'stations'   => $stations,
			'lat'        => array_sum( array_map( static fn( Station $s ): float => $s->lat, $stations ) ) / count( $stations ),
			'lng'        => array_sum( array_map( static fn( Station $s ): float => $s->lng, $stations ) ) / count( $stations ),
			'now'        => $now,
			'score'      => $score,
			'dominant'   => $dominant,
			'value'      => $dominant ? $reading?->value( $dominant ) : null,
			'days'       => $days,
			'clean_days' => $clean,
			'mean'       => array() === $scores ? null : array_sum( $scores ) / count( $scores ),
		);
	}

	/**
	 * The most polluted reading among stations.
	 *
	 * @param list<Station> $stations Stations.
	 * @param Snapshot      $snapshot Snapshot.
	 * @return array{0: ?Level, 1: ?float, 2: ?Reading}
	 */
	private function worst( array $stations, Snapshot $snapshot ): array {
		$worst = array( null, null, null );
		foreach ( $stations as $station ) {
			$reading = $snapshot->reading( $station->id );
			$level   = $reading?->aqi();
			$score   = $reading?->aqiScore();
			if ( null === $level || null === $score ) {
				continue;
			}
			if ( null === $worst[1] || array( $level->value, $score ) > array( $worst[0]->value ?? 0, $worst[1] ) ) {
				$worst = array( $level, $score, $reading );
			}
		}
		return $worst;
	}
}
