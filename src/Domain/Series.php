<?php
/**
 * Time series.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Domain;

use DateTimeImmutable;

/**
 * Concentrations of one pollutant at several stations over time, on a
 * regular axis (gaps are null).
 */
final readonly class Series {

	/**
	 * Constructor.
	 *
	 * @param Pollutant                    $pollutant Pollutant.
	 * @param Interval                     $interval  Resolution.
	 * @param DateTimeImmutable            $from      First point.
	 * @param DateTimeImmutable            $to        Last point.
	 * @param list<string>                 $labels    Axis labels (Interval::format()).
	 * @param array<int, list<float|null>> $values    Values per station id, aligned with $labels.
	 */
	public function __construct(
		public Pollutant $pollutant,
		public Interval $interval,
		public DateTimeImmutable $from,
		public DateTimeImmutable $to,
		public array $labels,
		public array $values,
	) {}

	/**
	 * Builds a series on a regular axis from sparse points.
	 *
	 * @param Pollutant                        $pollutant Pollutant.
	 * @param Interval                         $interval  Resolution.
	 * @param DateTimeImmutable                $from      First point.
	 * @param DateTimeImmutable                $to        Last point.
	 * @param list<int>                        $stations  Station ids, in display order.
	 * @param array<int, array<string, float>> $points    Values per station id, keyed by label.
	 */
	public static function fromPoints( Pollutant $pollutant, Interval $interval, DateTimeImmutable $from, DateTimeImmutable $to, array $stations, array $points ): self {
		$labels = array();
		for ( $t = $from; $t <= $to; $t = $t->modify( $interval->step() ) ) {
			$labels[] = $t->format( $interval->format() );
		}

		$values = array();
		foreach ( $stations as $station_id ) {
			$row = array();
			foreach ( $labels as $label ) {
				$row[] = isset( $points[ $station_id ][ $label ] ) ? round( $points[ $station_id ][ $label ], 3 ) : null;
			}
			$values[ $station_id ] = $row;
		}

		return new self( $pollutant, $interval, $from, $to, $labels, $values );
	}

	/**
	 * Last non-empty value of a station.
	 *
	 * @param int $station_id Station id.
	 */
	public function last( int $station_id ): ?float {
		$values = array_filter( $this->values[ $station_id ] ?? array(), static fn( $v ): bool => null !== $v );
		return array() === $values ? null : (float) end( $values );
	}

	/**
	 * Average of a station's values.
	 *
	 * @param int $station_id Station id.
	 */
	public function average( int $station_id ): ?float {
		$values = array_filter( $this->values[ $station_id ] ?? array(), static fn( $v ): bool => null !== $v );
		return array() === $values ? null : array_sum( $values ) / count( $values );
	}

	/**
	 * Data for the frontend and the REST API.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		$datasets = array();
		foreach ( $this->values as $station_id => $values ) {
			$datasets[] = array(
				'station' => $station_id,
				'values'  => $values,
			);
		}

		return array(
			'pollutant' => $this->pollutant->value,
			'interval'  => $this->interval->value,
			'from'      => $this->from->format( 'Y-m-d H:i' ),
			'to'        => $this->to->format( 'Y-m-d H:i' ),
			'labels'    => $this->labels,
			'datasets'  => $datasets,
		);
	}
}
