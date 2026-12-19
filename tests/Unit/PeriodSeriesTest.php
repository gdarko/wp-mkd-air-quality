<?php
declare( strict_types=1 );

namespace MKDAIQ\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use MKDAIQ\Domain\Interval;
use MKDAIQ\Domain\Period;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Domain\Series;
use PHPUnit\Framework\TestCase;

final class PeriodSeriesTest extends TestCase {

	private function day( string $date ): DateTimeImmutable {
		return new DateTimeImmutable( $date, new DateTimeZone( 'Europe/Skopje' ) );
	}

	public function test_a_day_runs_from_one_am_to_midnight(): void {
		[ $from, $to ] = Period::Day->window( $this->day( '2026-12-18 15:30' ) );
		$this->assertSame( '2026-12-18 01:00', $from->format( 'Y-m-d H:i' ) );
		$this->assertSame( '2026-12-19 00:00', $to->format( 'Y-m-d H:i' ) );
	}

	public function test_a_week_covers_seven_days(): void {
		[ $from, $to ] = Period::Week->window( $this->day( '2026-12-19' ) );
		$this->assertSame( '2026-12-13 01:00', $from->format( 'Y-m-d H:i' ) );
		$this->assertSame( '2026-12-20 00:00', $to->format( 'Y-m-d H:i' ) );
	}

	public function test_legacy_period_names(): void {
		$this->assertSame( Period::Week, Period::fromInput( 'Week' ) );
		$this->assertSame( Period::Month, Period::fromInput( ' MONTH ' ) );
		$this->assertNull( Period::fromInput( 'year' ) );
		$this->assertSame( Interval::Day, Period::Month->defaultInterval() );
		$this->assertSame( Interval::Hour, Period::Week->defaultInterval() );
	}

	public function test_series_fills_gaps_with_null(): void {
		$series = Series::fromPoints(
			Pollutant::PM10,
			Interval::Hour,
			$this->day( '2026-12-19 01:00' ),
			$this->day( '2026-12-19 04:00' ),
			array( 1, 31 ),
			array( 1 => array( '2026-12-19 01:00' => 10.0, '2026-12-19 03:00' => 30.0 ) )
		);
		$this->assertSame( array( '2026-12-19 01:00', '2026-12-19 02:00', '2026-12-19 03:00', '2026-12-19 04:00' ), $series->labels );
		$this->assertSame( array( 10.0, null, 30.0, null ), $series->values[1] );
		$this->assertSame( array( null, null, null, null ), $series->values[31] );
		$this->assertSame( 30.0, $series->last( 1 ) );
		$this->assertSame( 20.0, $series->average( 1 ) );
		$this->assertNull( $series->average( 31 ) );
	}
}
