<?php
declare( strict_types=1 );

namespace MKDAIQ\Tests\Unit;

use MKDAIQ\Domain\Station;
use MKDAIQ\Legacy\StationAliases;
use PHPUnit\Framework\TestCase;

final class StationAliasesTest extends TestCase {

	/** @var array<int, Station> */
	private array $stations;

	protected function setUp(): void {
		$rows           = require dirname( __DIR__, 2 ) . '/data/stations.php';
		$this->stations = array();
		foreach ( $rows as $row ) {
			$this->stations[ $row['id'] ] = Station::fromArray( $row );
		}
	}

	public function test_ids_and_legacy_keys(): void {
		$this->assertSame( array( 1 ), StationAliases::resolve( '1', $this->stations ) );
		$this->assertSame( array( 1 ), StationAliases::resolve( 'Centar', $this->stations ) );
		$this->assertSame( array( 38 ), StationAliases::resolve( 'Bitola1', $this->stations ) );
		$this->assertSame( array( 64 ), StationAliases::resolve( 'MobileGP', $this->stations ) );
		$this->assertSame( array(), StationAliases::resolve( '9999', $this->stations ) );
	}

	public function test_names_in_both_alphabets(): void {
		$this->assertSame( array( 31 ), StationAliases::resolve( 'Гази Баба', $this->stations ) );
		$this->assertSame( array( 31 ), StationAliases::resolve( 'gazi baba', $this->stations ) );
		$this->assertSame( array( 35 ), StationAliases::resolve( 'Kočani', $this->stations ) );
		$this->assertSame( array( 70 ), StationAliases::resolve( 'Штип', $this->stations ) );
	}

	public function test_places_group_their_stations(): void {
		$this->assertSame( array( 38, 39 ), StationAliases::resolve( 'Bitola', $this->stations ) );
		$this->assertSame( array( 38, 39 ), StationAliases::resolve( 'битола', $this->stations ) );
		$this->assertSame( array( 43 ), StationAliases::resolve( 'Лазарополе', $this->stations ) );
		$this->assertSame( 'Skopje', $this->stations[64]->place( false ) );
		$this->assertSame( 'Скопје', $this->stations[44]->place( true ) );
		$this->assertSame( 'Битола', $this->stations[39]->place( true ) );
		$this->assertSame( 'Лазарополе', $this->stations[43]->place( true ) );
		$this->assertSame( 'veles', $this->stations[41]->placeKey() );

		$places = array();
		foreach ( $this->stations as $station ) {
			$places[ $station->placeKey() ][] = $station->id;
		}
		$this->assertCount( 6, $places['skopje'] );
		$this->assertCount( 17, $places );
	}

	public function test_regions_lists_and_all(): void {
		$skopje = StationAliases::resolve( 'Skopje', $this->stations );
		$this->assertContains( 1, $skopje );
		$this->assertNotContains( 38, $skopje );
		$this->assertSame( $skopje, StationAliases::resolve( 'Скопје', $this->stations ) );
		$this->assertContains( 38, StationAliases::resolve( 'Западен', $this->stations ) );
		$this->assertSame( array( 1, 31, 44 ), StationAliases::resolve( '1, gazibaba ,Rektorat,1', $this->stations ) );
		$this->assertCount( count( $this->stations ), StationAliases::resolve( 'all', $this->stations ) );
	}

	public function test_portal_names_are_title_cased(): void {
		$station = Station::fromPortal( array( 'id' => 64, 'name' => 'МОБИЛНА ЃП', 'nameEN' => 'MOBILNA GJORCE PETROV', 'pollutants' => 'SO₂, NO-NOx-NO₂, CO, O₃, PM10, PM2.5 ' ) );
		$this->assertSame( 'Мобилна ЃП', $station->name_mk );
		$this->assertSame( 'Mobilna Gjorce Petrov', $station->name_en );
		$this->assertSame( array( 'SO2', 'NO2', 'CO', 'O3', 'PM10', 'PM25' ), $station->pollutants );
	}
}
