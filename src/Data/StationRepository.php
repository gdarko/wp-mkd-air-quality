<?php
/**
 * Station registry.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Data;

use MKDAIQ\Domain\Station;
use MKDAIQ\Legacy\StationAliases;

/**
 * Stations of the network, stored in the `mkdaiq_stations` option and
 * refreshed from the portal daily. A snapshot bundled with the plugin is used
 * until the first refresh succeeds.
 */
final class StationRepository {

	public const OPTION = 'mkdaiq_stations';

	/**
	 * Loaded stations.
	 *
	 * @var array<int, Station>|null
	 */
	private ?array $stations = null;

	/**
	 * Lookup of comparable names to ids.
	 *
	 * @var array<string, int>|null
	 */
	private ?array $names = null;

	/**
	 * Constructor.
	 *
	 * @param string $bundled_file Absolute path of the bundled snapshot.
	 */
	public function __construct( private readonly string $bundled_file ) {}

	/**
	 * Every station, keyed by id, in alphabetical order of the Macedonian name.
	 *
	 * @return array<int, Station>
	 */
	public function all(): array {
		if ( null === $this->stations ) {
			$stored = get_option( self::OPTION );
			$rows   = is_array( $stored ) && ! empty( $stored['stations'] ) ? $stored['stations'] : $this->bundled();

			$stations = array();
			foreach ( $rows as $row ) {
				$station                  = Station::fromArray( $row );
				$stations[ $station->id ] = $station;
			}
			uasort( $stations, static fn( Station $a, Station $b ): int => strcmp( $a->name_mk, $b->name_mk ) );
			$this->stations = $stations;
		}
		return $this->stations;
	}

	/**
	 * Active stations.
	 *
	 * @return array<int, Station>
	 */
	public function active(): array {
		return array_filter( $this->all(), static fn( Station $s ): bool => $s->active );
	}

	/**
	 * One station.
	 *
	 * @param int $id Station id.
	 */
	public function get( int $id ): ?Station {
		return $this->all()[ $id ] ?? null;
	}

	/**
	 * Resolves a station reference (ids, 1.x keys, regions, names).
	 *
	 * @param string $reference Raw reference.
	 * @return list<int>
	 */
	public function resolve( string $reference ): array {
		return StationAliases::resolve( $reference, $this->all() );
	}

	/**
	 * Finds a station by the name the portal uses in measurement rows.
	 *
	 * @param string $name_mk Macedonian name.
	 * @param string $name_en English name.
	 */
	public function idByName( string $name_mk, string $name_en = '' ): ?int {
		if ( null === $this->names ) {
			$this->names = array();
			foreach ( $this->all() as $station ) {
				$this->names[ StationAliases::key( $station->name_mk ) ] = $station->id;
				$this->names[ StationAliases::key( $station->name_en ) ] = $station->id;
			}
		}
		return $this->names[ StationAliases::key( $name_mk ) ] ?? $this->names[ StationAliases::key( $name_en ) ] ?? null;
	}

	/**
	 * Replaces the registry with a fresh list from the portal.
	 *
	 * @param list<Station> $stations Stations.
	 */
	public function replace( array $stations ): void {
		if ( array() === $stations ) {
			return;
		}
		update_option(
			self::OPTION,
			array(
				'fetched_at' => time(),
				'stations'   => array_map( static fn( Station $s ): array => $s->toArray(), $stations ),
			),
			false
		);
		$this->stations = null;
		$this->names    = null;
	}

	/**
	 * When the registry was last refreshed (0 = never).
	 */
	public function fetchedAt(): int {
		$stored = get_option( self::OPTION );
		return is_array( $stored ) ? (int) ( $stored['fetched_at'] ?? 0 ) : 0;
	}

	/**
	 * The snapshot bundled with the plugin.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function bundled(): array {
		$rows = is_readable( $this->bundled_file ) ? include $this->bundled_file : array();
		return is_array( $rows ) ? $rows : array();
	}
}
