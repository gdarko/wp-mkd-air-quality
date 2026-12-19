<?php
/**
 * Measured pollutants.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Domain;

/**
 * The pollutants the national monitoring network measures. The backing value
 * is the parameter name the portal API uses.
 */
enum Pollutant: string {

	case PM10 = 'PM10';
	case PM25 = 'PM25';
	case NO2  = 'NO2';
	case O3   = 'O3';
	case SO2  = 'SO2';
	case CO   = 'CO';

	/**
	 * Parses user input such as "pm2.5", "PM25" or the 1.x value "PM10D".
	 *
	 * @param string $input Raw value.
	 */
	public static function fromInput( string $input ): ?self {
		$normalized = strtoupper( str_replace( array( '.', ' ', '_', '-' ), '', trim( $input ) ) );
		return match ( $normalized ) {
			'PM10', 'PM10D' => self::PM10,
			'PM25'          => self::PM25,
			'NO2'           => self::NO2,
			'O3'            => self::O3,
			'SO2'           => self::SO2,
			'CO'            => self::CO,
			default         => null,
		};
	}

	/**
	 * Compact integer id for the measurements table.
	 */
	public function id(): int {
		return match ( $this ) {
			self::PM10 => 1,
			self::PM25 => 2,
			self::NO2  => 3,
			self::O3   => 4,
			self::SO2  => 5,
			self::CO   => 6,
		};
	}

	/**
	 * Inverse of id().
	 *
	 * @param int $id Table id.
	 */
	public static function fromId( int $id ): ?self {
		foreach ( self::cases() as $case ) {
			if ( $case->id() === $id ) {
				return $case;
			}
		}
		return null;
	}

	/**
	 * Short label with Unicode subscripts, e.g. "NO₂".
	 */
	public function label(): string {
		return match ( $this ) {
			self::PM10 => 'PM10',
			self::PM25 => 'PM2.5',
			self::NO2  => 'NO₂',
			self::O3   => 'O₃',
			self::SO2  => 'SO₂',
			self::CO   => 'CO',
		};
	}

	/**
	 * Full name.
	 */
	public function fullName(): string {
		return match ( $this ) {
			self::PM10 => __( 'Particulate matter (PM10)', 'wp-mkd-air-quality' ),
			self::PM25 => __( 'Fine particulate matter (PM2.5)', 'wp-mkd-air-quality' ),
			self::NO2  => __( 'Nitrogen dioxide (NO₂)', 'wp-mkd-air-quality' ),
			self::O3   => __( 'Ozone (O₃)', 'wp-mkd-air-quality' ),
			self::SO2  => __( 'Sulphur dioxide (SO₂)', 'wp-mkd-air-quality' ),
			self::CO   => __( 'Carbon monoxide (CO)', 'wp-mkd-air-quality' ),
		};
	}

	/**
	 * Measurement unit.
	 */
	public function unit(): string {
		return self::CO === $this ? 'mg/m³' : 'µg/m³';
	}

	/**
	 * Upper bounds of the Good … Very poor bands (hourly concentrations,
	 * European Air Quality Index 2025). Anything above the last bound is
	 * Extremely poor. CO is not part of the index.
	 *
	 * @return list<float>|null
	 */
	public function bands(): ?array {
		return match ( $this ) {
			self::PM25 => array( 5.0, 15.0, 50.0, 90.0, 140.0 ),
			self::PM10 => array( 15.0, 45.0, 120.0, 195.0, 270.0 ),
			self::O3   => array( 60.0, 100.0, 120.0, 160.0, 180.0 ),
			self::NO2  => array( 10.0, 25.0, 60.0, 100.0, 150.0 ),
			self::SO2  => array( 20.0, 40.0, 125.0, 190.0, 275.0 ),
			self::CO   => null,
		};
	}

	/**
	 * Whether the pollutant takes part in the air quality index.
	 */
	public function isIndexed(): bool {
		return null !== $this->bands();
	}

	/**
	 * Index level for a concentration.
	 *
	 * @param float|null $value Concentration.
	 */
	public function levelFor( ?float $value ): ?Level {
		$bands = $this->bands();
		if ( null === $value || null === $bands ) {
			return null;
		}
		foreach ( $bands as $index => $upper ) {
			if ( $value <= $upper ) {
				return Level::from( $index + 1 );
			}
		}
		return Level::ExtremelyPoor;
	}

	/**
	 * Continuous sub-index between 0 and 6 (level − 1 + position inside the
	 * band), used to rank stations and to place gauge needles.
	 *
	 * @param float|null $value Concentration.
	 */
	public function subIndex( ?float $value ): ?float {
		$bands = $this->bands();
		if ( null === $value || null === $bands ) {
			return null;
		}
		$value = max( 0.0, $value );
		$lower = 0.0;
		foreach ( $bands as $index => $upper ) {
			if ( $value <= $upper ) {
				return $index + ( $value - $lower ) / max( 0.0001, $upper - $lower );
			}
			$lower = $upper;
		}
		// Extremely poor: grows slowly with the excess over the last bound, capped at 6.
		$last = end( $bands );
		return min( 6.0, 5.0 + ( $value - $last ) / max( 1.0, $last ) );
	}

	/**
	 * Key of the value in portal API rows, e.g. "pM25_Value".
	 */
	public function apiValueKey(): string {
		return $this->apiPrefix() . '_Value';
	}

	/**
	 * Key of the index object in portal API rows, e.g. "pM25_Index".
	 */
	public function apiIndexKey(): string {
		return $this->apiPrefix() . '_Index';
	}

	/**
	 * Portal field prefix.
	 */
	private function apiPrefix(): string {
		return match ( $this ) {
			self::PM10 => 'pM10',
			self::PM25 => 'pM25',
			self::NO2  => 'nO2',
			self::O3   => 'o3',
			self::SO2  => 'sO2',
			self::CO   => 'cO',
		};
	}

	/**
	 * Data for the frontend and the REST API.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return array(
			'key'     => $this->value,
			'label'   => $this->label(),
			'name'    => $this->fullName(),
			'unit'    => $this->unit(),
			'bands'   => $this->bands(),
			'indexed' => $this->isIndexed(),
		);
	}
}
