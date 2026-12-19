<?php
/**
 * Monitoring station.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Domain;

/**
 * A station of the national air quality monitoring network.
 */
final readonly class Station {

	/**
	 * Skopje municipalities whose stations the portal lists without the city.
	 */
	private const SKOPJE_MUNICIPALITIES = array( 'Gjorce Petrov', 'Ѓорче Петров' );

	/**
	 * Constructor.
	 *
	 * @param int          $id         Portal station id.
	 * @param string       $code       EU station code, e.g. STA-MK0001A.
	 * @param string       $name_mk    Name in Macedonian.
	 * @param string       $name_en    Name in English (Latin script).
	 * @param string       $city_mk    City in Macedonian.
	 * @param string       $city_en    City in English.
	 * @param int          $region_id  1 Skopje agglomeration, 2 western zone, 3 eastern zone.
	 * @param float        $lat        Latitude.
	 * @param float        $lng        Longitude.
	 * @param bool         $active     Whether the station reports data.
	 * @param list<string> $pollutants Pollutant keys the station measures.
	 */
	public function __construct(
		public int $id,
		public string $code,
		public string $name_mk,
		public string $name_en,
		public string $city_mk,
		public string $city_en,
		public int $region_id,
		public float $lat,
		public float $lng,
		public bool $active,
		public array $pollutants,
	) {}

	/**
	 * Builds a station from a row of the portal's /api/data/stations response.
	 *
	 * @param array<string, mixed> $row Portal row.
	 */
	public static function fromPortal( array $row ): self {
		$pollutants = array();
		foreach ( explode( ',', (string) ( $row['pollutants'] ?? '' ) ) as $label ) {
			$label = trim( str_replace( array( '₂', '₃', 'NO-NOx-' ), array( '2', '3', '' ), $label ) );
			$found = Pollutant::fromInput( $label );
			if ( $found ) {
				$pollutants[] = $found->value;
			}
		}

		return new self(
			id: (int) ( $row['id'] ?? 0 ),
			code: trim( (string) ( $row['code'] ?? '' ) ),
			name_mk: self::title( (string) ( $row['name'] ?? '' ) ),
			name_en: self::title( (string) ( $row['nameEN'] ?? $row['name'] ?? '' ) ),
			city_mk: trim( (string) ( $row['city'] ?? '' ) ),
			city_en: trim( (string) ( $row['cityEN'] ?? $row['city'] ?? '' ) ),
			region_id: (int) ( $row['regionID'] ?? 0 ),
			lat: (float) ( $row['latitude'] ?? 0 ),
			lng: (float) ( $row['longitude'] ?? 0 ),
			active: (bool) ( $row['isActive'] ?? true ),
			pollutants: array_values( array_unique( $pollutants ) ),
		);
	}

	/**
	 * Builds a station from its stored array form.
	 *
	 * @param array<string, mixed> $data Stored data.
	 */
	public static function fromArray( array $data ): self {
		return new self(
			id: (int) $data['id'],
			code: (string) $data['code'],
			name_mk: (string) $data['name_mk'],
			name_en: (string) $data['name_en'],
			city_mk: (string) $data['city_mk'],
			city_en: (string) $data['city_en'],
			region_id: (int) $data['region_id'],
			lat: (float) $data['lat'],
			lng: (float) $data['lng'],
			active: (bool) $data['active'],
			pollutants: array_values( array_map( 'strval', (array) $data['pollutants'] ) ),
		);
	}

	/**
	 * Stored array form.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return get_object_vars( $this );
	}

	/**
	 * Name in the display language.
	 *
	 * @param bool $macedonian Whether to use Macedonian.
	 */
	public function name( bool $macedonian ): string {
		return $macedonian ? $this->name_mk : $this->name_en;
	}

	/**
	 * City in the display language.
	 *
	 * @param bool $macedonian Whether to use Macedonian.
	 */
	public function city( bool $macedonian ): string {
		return $macedonian ? $this->city_mk : $this->city_en;
	}

	/**
	 * The town or village of the station, for grouping stations into places:
	 * "Skopje - Center" and "Gjorce Petrov" are Skopje, "Bitola 1" is Bitola,
	 * "с. Лазарополе" is Лазарополе.
	 *
	 * @param bool $macedonian Whether to use Macedonian.
	 */
	public function place( bool $macedonian ): string {
		$city = $this->city( $macedonian );
		$city = (string) preg_replace( '/\s+-\s+.*$/u', '', $city );
		$city = (string) preg_replace( '/\s+\d+$/u', '', $city );
		$city = (string) preg_replace( '/^с\.\s*/u', '', $city );
		if ( in_array( $city, self::SKOPJE_MUNICIPALITIES, true ) ) {
			return $macedonian ? 'Скопје' : 'Skopje';
		}
		return trim( $city );
	}

	/**
	 * Language-independent key of the place, e.g. "bitola".
	 */
	public function placeKey(): string {
		return (string) preg_replace( '/[^a-z0-9]+/', '', strtolower( $this->place( false ) ) );
	}

	/**
	 * The portal sends names in capitals ("ГАЗИ БАБА"); display them in title case.
	 *
	 * @param string $name Raw name.
	 */
	private static function title( string $name ): string {
		$name = trim( preg_replace( '/\s+/u', ' ', $name ) ?? $name );
		$name = mb_convert_case( mb_strtolower( $name, 'UTF-8' ), MB_CASE_TITLE, 'UTF-8' );
		// Keep known abbreviations in capitals ("Мобилна ЃП").
		return (string) preg_replace_callback(
			'/(?<!\pL)(Ѓп|Gp)(?!\pL)/u',
			static fn( array $m ): string => mb_strtoupper( $m[1], 'UTF-8' ),
			$name
		);
	}
}
