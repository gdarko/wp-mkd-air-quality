<?php
declare( strict_types=1 );

namespace MKDAIQ\Tests\Unit;

use MKDAIQ\Domain\Level;
use MKDAIQ\Domain\Pollutant;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PollutantTest extends TestCase {

	/**
	 * Values checked against the levels the portal reported on 19 Dec 2026.
	 *
	 * @return iterable<string, array{Pollutant, float, Level}>
	 */
	public static function portalReadings(): iterable {
		yield 'Centar PM10' => array( Pollutant::PM10, 125.02, Level::Poor );
		yield 'Centar PM2.5' => array( Pollutant::PM25, 108.19, Level::VeryPoor );
		yield 'Centar NO2' => array( Pollutant::NO2, 32.89, Level::Moderate );
		yield 'Centar O3' => array( Pollutant::O3, 5.58, Level::Good );
		yield 'Kocani PM2.5' => array( Pollutant::PM25, 50.751, Level::Poor );
	}

	#[DataProvider( 'portalReadings' )]
	public function test_levels_match_the_portal( Pollutant $pollutant, float $value, Level $expected ): void {
		$this->assertSame( $expected, $pollutant->levelFor( $value ) );
	}

	public function test_band_upper_bounds_are_inclusive(): void {
		$this->assertSame( Level::Good, Pollutant::PM10->levelFor( 15.0 ) );
		$this->assertSame( Level::Fair, Pollutant::PM10->levelFor( 15.01 ) );
		$this->assertSame( Level::VeryPoor, Pollutant::PM10->levelFor( 270.0 ) );
		$this->assertSame( Level::ExtremelyPoor, Pollutant::PM10->levelFor( 270.5 ) );
	}

	public function test_carbon_monoxide_is_not_indexed(): void {
		$this->assertFalse( Pollutant::CO->isIndexed() );
		$this->assertNull( Pollutant::CO->levelFor( 3.2 ) );
		$this->assertNull( Pollutant::CO->subIndex( 3.2 ) );
		$this->assertSame( 'mg/m³', Pollutant::CO->unit() );
	}

	public function test_sub_index_is_continuous_and_within_level(): void {
		$this->assertEqualsWithDelta( 0.0, Pollutant::PM10->subIndex( 0.0 ), 1e-9 );
		$this->assertEqualsWithDelta( 1.0, Pollutant::PM10->subIndex( 15.0 ), 1e-9 );
		$this->assertEqualsWithDelta( 1.5, Pollutant::PM10->subIndex( 30.0 ), 1e-9 );
		$this->assertLessThanOrEqual( 6.0, Pollutant::PM10->subIndex( 5000.0 ) );

		$previous = -1.0;
		for ( $v = 0.0; $v < 400; $v += 0.5 ) {
			$sub = Pollutant::PM25->subIndex( $v );
			$this->assertGreaterThanOrEqual( $previous, $sub );
			$previous = $sub;
		}
	}

	public function test_parses_user_input(): void {
		$this->assertSame( Pollutant::PM25, Pollutant::fromInput( 'pm2.5' ) );
		$this->assertSame( Pollutant::PM25, Pollutant::fromInput( 'PM25' ) );
		$this->assertSame( Pollutant::PM10, Pollutant::fromInput( 'PM10D' ) );
		$this->assertSame( Pollutant::NO2, Pollutant::fromInput( ' no2 ' ) );
		$this->assertNull( Pollutant::fromInput( 'aqi' ) );
	}

	public function test_table_ids_round_trip(): void {
		foreach ( Pollutant::cases() as $pollutant ) {
			$this->assertSame( $pollutant, Pollutant::fromId( $pollutant->id() ) );
		}
	}

	public function test_portal_keys(): void {
		$this->assertSame( 'pM25_Value', Pollutant::PM25->apiValueKey() );
		$this->assertSame( 'nO2_Index', Pollutant::NO2->apiIndexKey() );
	}
}
