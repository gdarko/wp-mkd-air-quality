<?php
/**
 * Series intervals.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Domain;

/**
 * Resolution of a time series.
 */
enum Interval: string {

	case Hour = 'hour';
	case Day  = 'day';

	/**
	 * Parses user input ("hourly", "daily", "hour", "day", "1", "24").
	 *
	 * @param string $input Raw value.
	 */
	public static function fromInput( string $input ): ?self {
		return match ( strtolower( trim( $input ) ) ) {
			'hour', 'hourly', '1', '1h' => self::Hour,
			'day', 'daily', '24', '24h' => self::Day,
			default => null,
		};
	}

	/**
	 * Aggregation parameter of the portal API.
	 */
	public function portalAggregation(): string {
		return self::Hour === $this ? '1' : '24';
	}

	/**
	 * Label format of the series axis.
	 */
	public function format(): string {
		return self::Hour === $this ? 'Y-m-d H:i' : 'Y-m-d';
	}

	/**
	 * Step between two points.
	 */
	public function step(): string {
		return self::Hour === $this ? '+1 hour' : '+1 day';
	}
}
