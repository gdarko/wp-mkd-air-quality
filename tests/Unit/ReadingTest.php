<?php
declare( strict_types=1 );

namespace MKDAIQ\Tests\Unit;

use DateTimeImmutable;
use MKDAIQ\Domain\Level;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Domain\Reading;
use PHPUnit\Framework\TestCase;

final class ReadingTest extends TestCase {

	private function centar(): Reading {
		return new Reading(
			1,
			new DateTimeImmutable( '2026-12-19 01:00' ),
			array( 'PM10' => 125.02, 'PM25' => 108.19, 'NO2' => 32.89, 'O3' => 5.58, 'SO2' => 10.135 ),
			array( 'PM10' => Level::Poor, 'PM25' => Level::VeryPoor, 'NO2' => Level::Moderate, 'O3' => Level::Good, 'SO2' => Level::Good )
		);
	}

	public function test_overall_level_is_the_worst_pollutant(): void {
		$reading = $this->centar();
		$this->assertSame( Pollutant::PM25, $reading->dominant() );
		$this->assertSame( Level::VeryPoor, $reading->aqi() );
	}

	public function test_score_stays_inside_the_official_level(): void {
		$score = $this->centar()->aqiScore();
		$this->assertNotNull( $score );
		$this->assertGreaterThanOrEqual( 4.0, $score );
		$this->assertLessThan( 5.0, $score );
	}

	public function test_official_level_wins_over_computed_one(): void {
		// The portal may rate a value differently from the hourly bands (e.g. running means).
		$reading = new Reading( 1, null, array( 'PM10' => 40.0 ), array( 'PM10' => Level::Moderate ) );
		$this->assertSame( Level::Moderate, $reading->level( Pollutant::PM10 ) );
		$this->assertSame( Level::Fair, Pollutant::PM10->levelFor( 40.0 ) );
	}

	public function test_carbon_monoxide_alone_gives_no_index(): void {
		$reading = new Reading( 1, null, array( 'CO' => 2.0 ) );
		$this->assertNull( $reading->aqi() );
		$this->assertNull( $reading->dominant() );
		$this->assertFalse( $reading->isEmpty() );
	}

	public function test_to_array(): void {
		$data = $this->centar()->toArray();
		$this->assertSame( 5, $data['aqi'] );
		$this->assertSame( 'PM25', $data['dominant'] );
		$this->assertSame( '2026-12-19 01:00', $data['time'] );
	}
}
