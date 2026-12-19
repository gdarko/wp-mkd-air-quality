<?php
/**
 * Time periods.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Domain;

use DateTimeImmutable;

/**
 * A period ending on a given day.
 */
enum Period: string {

	case Day   = 'day';
	case Week  = 'week';
	case Month = 'month';

	/**
	 * Parses user input, including the 1.x values "Day", "Week" and "Month".
	 *
	 * @param string $input Raw value.
	 */
	public static function fromInput( string $input ): ?self {
		return self::tryFrom( strtolower( trim( $input ) ) );
	}

	/**
	 * Number of days covered.
	 */
	public function days(): int {
		return match ( $this ) {
			self::Day   => 1,
			self::Week  => 7,
			self::Month => 30,
		};
	}

	/**
	 * Human readable name.
	 */
	public function label(): string {
		return match ( $this ) {
			self::Day   => __( 'Day', 'wp-mkd-air-quality' ),
			self::Week  => __( 'Week', 'wp-mkd-air-quality' ),
			self::Month => __( 'Month', 'wp-mkd-air-quality' ),
		};
	}

	/**
	 * Interval used when a chart does not ask for one.
	 */
	public function defaultInterval(): Interval {
		return self::Month === $this ? Interval::Day : Interval::Hour;
	}

	/**
	 * First and last hour-ending timestamps of the period that ends on $end.
	 * Readings are labelled by the end of their hour, so day D runs from
	 * D 01:00 to D+1 00:00.
	 *
	 * @param DateTimeImmutable $end Last day (time is ignored).
	 * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
	 */
	public function window( DateTimeImmutable $end ): array {
		$last_day = $end->setTime( 0, 0 );
		$from     = $last_day->modify( '-' . ( $this->days() - 1 ) . ' days' )->setTime( 1, 0 );
		$to       = $last_day->modify( '+1 day' );
		return array( $from, $to );
	}
}
