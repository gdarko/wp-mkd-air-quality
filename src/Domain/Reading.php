<?php
/**
 * Station reading.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Domain;

use DateTimeImmutable;

/**
 * The concentrations of one station at one time (an hour, or a daily average).
 */
final readonly class Reading {

	/**
	 * Constructor.
	 *
	 * @param int                    $station_id Station id.
	 * @param DateTimeImmutable|null $time       End of the measured hour, or the day for averages.
	 * @param array<string, float>   $values     Concentrations keyed by pollutant key.
	 * @param array<string, Level>   $official   Index levels the portal reported, keyed by pollutant key.
	 */
	public function __construct(
		public int $station_id,
		public ?DateTimeImmutable $time,
		public array $values,
		public array $official = array(),
	) {}

	/**
	 * Concentration of a pollutant.
	 *
	 * @param Pollutant $pollutant Pollutant.
	 */
	public function value( Pollutant $pollutant ): ?float {
		return $this->values[ $pollutant->value ] ?? null;
	}

	/**
	 * Index level of a pollutant: the official one when the portal sent it,
	 * otherwise computed from the concentration.
	 *
	 * @param Pollutant $pollutant Pollutant.
	 */
	public function level( Pollutant $pollutant ): ?Level {
		return $this->official[ $pollutant->value ] ?? $pollutant->levelFor( $this->value( $pollutant ) );
	}

	/**
	 * The pollutant that determines the overall index (the worst one).
	 */
	public function dominant(): ?Pollutant {
		$worst = null;
		$score = -1.0;
		foreach ( Pollutant::cases() as $pollutant ) {
			$level = $this->level( $pollutant );
			if ( null === $level ) {
				continue;
			}
			$candidate = $level->value + ( $pollutant->subIndex( $this->value( $pollutant ) ) ?? 0.0 ) / 10;
			if ( $candidate > $score ) {
				$score = $candidate;
				$worst = $pollutant;
			}
		}
		return $worst;
	}

	/**
	 * Overall index level: the worst level of the indexed pollutants.
	 */
	public function aqi(): ?Level {
		$dominant = $this->dominant();
		return $dominant ? $this->level( $dominant ) : null;
	}

	/**
	 * Continuous overall sub-index (0–6), for ranking and gauges.
	 */
	public function aqiScore(): ?float {
		$score = null;
		foreach ( Pollutant::cases() as $pollutant ) {
			$sub = $pollutant->subIndex( $this->value( $pollutant ) );
			if ( null !== $sub ) {
				$score = max( $score ?? 0.0, $sub );
			}
		}
		$level = $this->aqi();
		if ( null !== $score && null !== $level ) {
			// Keep the score inside the (official) level's band.
			$score = min( max( $score, $level->value - 1 ), $level->value - 0.001 );
		}
		return $score;
	}

	/**
	 * Whether the reading holds any value.
	 */
	public function isEmpty(): bool {
		return array() === $this->values;
	}

	/**
	 * Data for the frontend and the REST API.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		$pollutants = array();
		foreach ( Pollutant::cases() as $pollutant ) {
			$value = $this->value( $pollutant );
			if ( null === $value ) {
				continue;
			}
			$pollutants[ $pollutant->value ] = array(
				'value' => round( $value, 3 ),
				'level' => $this->level( $pollutant )?->value,
				'score' => self::rounded( $pollutant->subIndex( $value ) ),
			);
		}

		return array(
			'station'  => $this->station_id,
			'time'     => $this->time?->format( 'Y-m-d H:i' ),
			'aqi'      => $this->aqi()?->value,
			'score'    => self::rounded( $this->aqiScore() ),
			'dominant' => $this->dominant()?->value,
			'values'   => (object) $pollutants,
		);
	}

	/**
	 * Rounds a score for output.
	 *
	 * @param float|null $value Score.
	 */
	private static function rounded( ?float $value ): ?float {
		return null === $value ? null : round( $value, 3 );
	}
}
