<?php
/**
 * Network snapshot.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Domain;

use DateTimeImmutable;

/**
 * Readings of every station at one moment: the latest hour ("live"), or a
 * day's averages ("daily").
 */
final readonly class Snapshot {

	public const MODE_LIVE  = 'live';
	public const MODE_DAILY = 'daily';

	/**
	 * Constructor.
	 *
	 * @param string                 $mode     self::MODE_LIVE or self::MODE_DAILY.
	 * @param DateTimeImmutable|null $time     Latest reading time (live) or the day (daily).
	 * @param array<int, Reading>    $readings Readings keyed by station id.
	 */
	public function __construct(
		public string $mode,
		public ?DateTimeImmutable $time,
		public array $readings,
	) {}

	/**
	 * Reading of one station.
	 *
	 * @param int $station_id Station id.
	 */
	public function reading( int $station_id ): ?Reading {
		return $this->readings[ $station_id ] ?? null;
	}

	/**
	 * Whether the snapshot has no data at all.
	 */
	public function isEmpty(): bool {
		foreach ( $this->readings as $reading ) {
			if ( ! $reading->isEmpty() ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Data for the frontend and the REST API.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return array(
			'mode'     => $this->mode,
			'time'     => $this->time?->format( self::MODE_DAILY === $this->mode ? 'Y-m-d' : 'Y-m-d H:i' ),
			'readings' => array_values( array_map( static fn( Reading $r ): array => $r->toArray(), $this->readings ) ),
		);
	}
}
