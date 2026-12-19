<?php
/**
 * Station references from 1.x and friendly names.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Legacy;

use MKDAIQ\Domain\Station;

/**
 * Resolves what people write in a "station" attribute to portal station ids:
 * ids ("1"), 1.x keys ("Centar", "Bitola1", "MobileGP"), region keys
 * ("Skopje", "Western", "Eastern"), names in either alphabet ("Гази Баба",
 * "Gazi Baba"), "all", or a comma separated list of these.
 */
final class StationAliases {

	/**
	 * 1.x station keys mapped to portal station ids.
	 */
	public const LEGACY = array(
		'centar'      => 1,
		'karpos'      => 48,
		'gazibaba'    => 31,
		'lisice'      => 32,
		'rektorat'    => 44,
		'miladinovci' => 46,
		'mobilegp'    => 64,
		'bitola1'     => 38,
		'bitola2'     => 39,
		'kicevo'      => 36,
		'lazaropole'  => 43,
		'tetovo'      => 42,
		'gostivar'    => 50,
		'strumica'    => 49,
		'veles2'      => 41,
		'kocani'      => 35,
		'kavadarci'   => 45,
		'kumanovo'    => 37,
	);

	/**
	 * Region keys (1.x and new) mapped to portal region ids.
	 */
	public const REGIONS = array(
		'skopje'  => 1,
		'western' => 2,
		'west'    => 2,
		'eastern' => 3,
		'east'    => 3,
		'скопје'  => 1,
		'западен' => 2,
		'запад'   => 2,
		'источен' => 3,
		'исток'   => 3,
	);

	/**
	 * Resolves a station reference.
	 *
	 * @param string              $input    Raw reference.
	 * @param array<int, Station> $stations Known stations keyed by id.
	 * @return list<int> Station ids, in the order given, without duplicates.
	 */
	public static function resolve( string $input, array $stations ): array {
		$ids = array();
		foreach ( explode( ',', $input ) as $part ) {
			foreach ( self::resolveOne( $part, $stations ) as $id ) {
				$ids[ $id ] = $id;
			}
		}
		return array_values( $ids );
	}

	/**
	 * Resolves one reference.
	 *
	 * @param string              $part     Raw reference.
	 * @param array<int, Station> $stations Known stations keyed by id.
	 * @return list<int>
	 */
	private static function resolveOne( string $part, array $stations ): array {
		$part = trim( $part );
		if ( '' === $part ) {
			return array();
		}

		if ( ctype_digit( $part ) ) {
			return isset( $stations[ (int) $part ] ) ? array( (int) $part ) : array();
		}

		$key = self::key( $part );

		if ( 'all' === $key ) {
			return array_keys( $stations );
		}

		if ( isset( self::LEGACY[ $key ] ) && isset( $stations[ self::LEGACY[ $key ] ] ) ) {
			return array( self::LEGACY[ $key ] );
		}

		if ( isset( self::REGIONS[ $key ] ) ) {
			$region = self::REGIONS[ $key ];
			return array_keys( array_filter( $stations, static fn( Station $s ): bool => $s->region_id === $region ) );
		}

		foreach ( $stations as $station ) {
			if ( in_array( $key, array( self::key( $station->name_en ), self::key( $station->name_mk ), self::key( $station->code ) ), true ) ) {
				return array( $station->id );
			}
		}

		// A town with several stations: "Bitola", "Битола".
		return array_keys(
			array_filter(
				$stations,
				static fn( Station $s ): bool => in_array( $key, array( self::key( $s->place( false ) ), self::key( $s->place( true ) ) ), true )
			)
		);
	}

	/**
	 * Comparable form of a name: lowercase, no spaces or punctuation,
	 * Latin diacritics removed ("Kočani" → "kocani", "Гази Баба" → "газибаба").
	 *
	 * @param string $name Name.
	 */
	public static function key( string $name ): string {
		$name = mb_strtolower( trim( $name ), 'UTF-8' );
		$name = strtr(
			$name,
			array(
				'č' => 'c',
				'ć' => 'c',
				'š' => 's',
				'ž' => 'z',
				'ǵ' => 'g',
				'ḱ' => 'k',
				'đ' => 'd',
			)
		);
		return (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', $name );
	}
}
