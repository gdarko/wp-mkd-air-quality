<?php
/**
 * Abilities.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Ai;

use MKDAIQ\Data\AirQuality;
use MKDAIQ\Data\CleanAir;
use MKDAIQ\Domain\Interval;
use MKDAIQ\Domain\Level;
use MKDAIQ\Domain\Period;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Domain\Reading;
use MKDAIQ\Domain\Station;
use MKDAIQ\Support\Clock;
use MKDAIQ\Support\Locale;

/**
 * Exposes the air quality data through the WordPress Abilities API (6.9+),
 * so AI assistants and agents connected to the site (MCP, the AI client,
 * other plugins) can answer questions such as "is it safe to run outside in
 * Bitola today?" from real measurements. All abilities are read-only and
 * return public data.
 */
final class Abilities {

	public const CATEGORY = 'air-quality';

	/**
	 * Constructor.
	 *
	 * @param AirQuality $data   Read model.
	 * @param Locale     $locale Display language.
	 * @param CleanAir   $finder Clean air finder.
	 */
	public function __construct(
		private readonly AirQuality $data,
		private readonly Locale $locale,
		private readonly CleanAir $finder,
	) {}

	/**
	 * Registers hooks (only on WordPress versions with the Abilities API).
	 */
	public function register(): void {
		add_action( 'wp_abilities_api_categories_init', $this->category( ... ) );
		add_action( 'wp_abilities_api_init', $this->abilities( ... ) );
	}

	/**
	 * Registers the category.
	 */
	private function category(): void {
		if ( function_exists( 'wp_register_ability_category' ) ) {
			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => __( 'Air quality', 'wp-mkd-air-quality' ),
					'description' => __( 'Air quality measurements from the Macedonian national monitoring network.', 'wp-mkd-air-quality' ),
				)
			);
		}
	}

	/**
	 * Registers the abilities.
	 */
	private function abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		$meta = array(
			'annotations' => array(
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
			),
			'public'      => true,
		);

		$pollutants = array_map( static fn( Pollutant $p ): string => $p->value, Pollutant::cases() );
		$periods    = array_map( static fn( Period $p ): string => $p->value, Period::cases() );
		$station    = array(
			'type'        => 'string',
			'description' => __( 'Station id or name (Macedonian or English), a region (Skopje, Western, Eastern), "all", or several separated by commas.', 'wp-mkd-air-quality' ),
		);
		$date       = array(
			'type'        => 'string',
			'description' => __( 'Day as YYYY-MM-DD. Omit for the latest hour; past days return daily averages.', 'wp-mkd-air-quality' ),
		);

		wp_register_ability(
			'mkdaiq/list-stations',
			array(
				'label'               => __( 'List air quality stations', 'wp-mkd-air-quality' ),
				'description'         => __( 'Lists the Macedonian air quality monitoring stations with their city, region, coordinates and the pollutants they measure.', 'wp-mkd-air-quality' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(),
				),
				'output_schema'       => array( 'type' => 'array' ),
				'execute_callback'    => fn(): array => array_values( array_map( $this->station( ... ), $this->data->stations()->all() ) ),
				'permission_callback' => '__return_true',
				'meta'                => $meta,
			)
		);

		wp_register_ability(
			'mkdaiq/get-air-quality',
			array(
				'label'               => __( 'Get air quality', 'wp-mkd-air-quality' ),
				'description'         => __( 'Returns the air quality index level (European Air Quality Index: Good, Fair, Moderate, Poor, Very poor, Extremely poor), the main pollutant, concentrations and official health advice at Macedonian monitoring stations, for the latest hour or a past day.', 'wp-mkd-air-quality' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'station' => $station,
						'date'    => $date,
					),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => $this->airQuality( ... ),
				'permission_callback' => '__return_true',
				'meta'                => $meta,
			)
		);

		wp_register_ability(
			'mkdaiq/get-history',
			array(
				'label'               => __( 'Get air quality history', 'wp-mkd-air-quality' ),
				'description'         => __( 'Returns hourly values or daily averages of one pollutant at one or more stations over the day, week or month ending on a date.', 'wp-mkd-air-quality' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'       => 'object',
					'required'   => array( 'station' ),
					'properties' => array(
						'station'   => $station,
						'pollutant' => array(
							'type'    => 'string',
							'enum'    => $pollutants,
							'default' => Pollutant::PM10->value,
						),
						'period'    => array(
							'type'    => 'string',
							'enum'    => $periods,
							'default' => Period::Week->value,
						),
						'interval'  => array(
							'type' => 'string',
							'enum' => array( 'hour', 'day' ),
						),
						'date'      => $date,
					),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => $this->history( ... ),
				'permission_callback' => '__return_true',
				'meta'                => $meta,
			)
		);

		wp_register_ability(
			'mkdaiq/rank-stations',
			array(
				'label'               => __( 'Rank stations by pollution', 'wp-mkd-air-quality' ),
				'description'         => __( 'Ranks stations from the most to the least polluted, by the overall index or one pollutant, using the latest value or the average over a period.', 'wp-mkd-air-quality' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'pollutant' => array(
							'type'    => 'string',
							'enum'    => array_merge( array( 'aqi' ), $pollutants ),
							'default' => 'aqi',
						),
						'period'    => array(
							'type'    => 'string',
							'enum'    => $periods,
							'default' => Period::Day->value,
						),
						'average'   => array(
							'type'    => 'boolean',
							'default' => false,
						),
						'limit'     => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 30,
							'default' => 5,
						),
						'date'      => $date,
					),
				),
				'output_schema'       => array( 'type' => 'array' ),
				'execute_callback'    => $this->rank( ... ),
				'permission_callback' => '__return_true',
				'meta'                => $meta,
			)
		);

		wp_register_ability(
			'mkdaiq/find-clean-air',
			array(
				'label'               => __( 'Find places with clean air', 'wp-mkd-air-quality' ),
				'description'         => __( 'Finds the Macedonian towns where the air is clean now, with how many of the last days it was clean and their coordinates, to help plan a trip, a hike or a day outside. A town counts only as clean as its most polluted station.', 'wp-mkd-air-quality' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'threshold' => array(
							'type'        => 'string',
							'enum'        => array( 'good', 'fair', 'moderate' ),
							'default'     => 'fair',
							'description' => __( 'Worst level that still counts as clean.', 'wp-mkd-air-quality' ),
						),
						'days'      => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => CleanAir::MAX_DAYS,
							'default' => 7,
						),
						'station'   => $station,
					),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => $this->cleanAir( ... ),
				'permission_callback' => '__return_true',
				'meta'                => $meta,
			)
		);
	}

	/**
	 * Executes mkdaiq/find-clean-air.
	 *
	 * @param array<string, mixed>|null $input Input.
	 * @return array<string, mixed>
	 */
	private function cleanAir( ?array $input = null ): array {
		$input     = (array) $input;
		$threshold = match ( (string) ( $input['threshold'] ?? 'fair' ) ) {
			'good'     => Level::Good,
			'moderate' => Level::Moderate,
			default    => Level::Fair,
		};
		$reference = trim( (string) ( $input['station'] ?? '' ) );
		$ids       = '' === $reference || 'all' === strtolower( $reference ) ? array() : $this->data->stations()->resolve( $reference );
		$result    = $this->finder->find( (int) ( $input['days'] ?? 7 ), $threshold, $ids );
		$mk        = $this->locale->is_macedonian();

		$places = array();
		foreach ( $result['places'] as $place ) {
			$days = array();
			foreach ( $place['days'] as $day => $level ) {
				$days[ $day ] = $level?->label();
			}
			$places[] = array(
				'place'          => $place['stations'][0]->place( $mk ),
				'stations'       => array_map( static fn( Station $s ): string => $s->name( $mk ), $place['stations'] ),
				'lat'            => round( $place['lat'], 4 ),
				'lng'            => round( $place['lng'], 4 ),
				'level_now'      => $place['now']?->label(),
				'main_pollutant' => $place['dominant']?->value,
				'clean_days'     => $place['clean_days'],
				'daily_levels'   => $days,
			);
		}

		return array(
			'clean_places_found' => $result['clean'],
			'note'               => $result['clean'] ? '' : 'No place is clean right now; these are the least polluted.',
			'time'               => $result['time']?->format( 'Y-m-d H:i' ),
			'timezone'           => Clock::TIMEZONE,
			'threshold'          => $threshold->label(),
			'places'             => $places,
			'source'             => 'Ministry of Environment and Physical Planning, https://air.moepp.gov.mk',
		);
	}

	/**
	 * Executes mkdaiq/get-air-quality.
	 *
	 * @param array<string, mixed>|null $input Input.
	 * @return array<string, mixed>
	 */
	private function airQuality( ?array $input = null ): array {
		$input    = (array) $input;
		$date     = Clock::date( (string) ( $input['date'] ?? '' ) );
		$snapshot = $this->data->snapshot( $date );
		$ids      = $this->data->stations()->resolve( (string) ( $input['station'] ?? 'all' ) ?: 'all' );

		$stations = array();
		foreach ( $ids as $id ) {
			$station = $this->data->station( $id );
			$reading = $snapshot->reading( $id );
			if ( $station && $reading && ! $reading->isEmpty() ) {
				$stations[] = $this->station( $station ) + $this->reading( $reading );
			}
		}

		return array(
			'time'     => $snapshot->toArray()['time'],
			'kind'     => $snapshot->mode,
			'timezone' => Clock::TIMEZONE,
			'source'   => 'Ministry of Environment and Physical Planning, https://air.moepp.gov.mk',
			'stations' => $stations,
		);
	}

	/**
	 * Executes mkdaiq/get-history.
	 *
	 * @param array<string, mixed>|null $input Input.
	 * @return array<string, mixed>
	 */
	private function history( ?array $input = null ): array {
		$input  = (array) $input;
		$ids    = array_slice( $this->data->stations()->resolve( (string) ( $input['station'] ?? '' ) ), 0, 12 );
		$series = $this->data->series(
			$ids,
			Pollutant::fromInput( (string) ( $input['pollutant'] ?? '' ) ) ?? Pollutant::PM10,
			Period::fromInput( (string) ( $input['period'] ?? '' ) ) ?? Period::Week,
			Clock::date( (string) ( $input['date'] ?? '' ) ),
			Interval::fromInput( (string) ( $input['interval'] ?? '' ) )
		);

		$out = $series->toArray();
		foreach ( $out['datasets'] as $i => $dataset ) {
			$station                       = $this->data->station( (int) $dataset['station'] );
			$out['datasets'][ $i ]['name'] = $station ? $station->name( $this->locale->is_macedonian() ) : '';
			$avg                           = $series->average( (int) $dataset['station'] );
			$out['datasets'][ $i ]['avg']  = null === $avg ? null : round( $avg, 1 );
		}
		$out['unit'] = $series->pollutant->unit();
		return $out;
	}

	/**
	 * Executes mkdaiq/rank-stations.
	 *
	 * @param array<string, mixed>|null $input Input.
	 * @return list<array<string, mixed>>
	 */
	private function rank( ?array $input = null ): array {
		$input     = (array) $input;
		$pollutant = Pollutant::fromInput( (string) ( $input['pollutant'] ?? '' ) );
		$readings  = $this->data->aggregate(
			Period::fromInput( (string) ( $input['period'] ?? '' ) ) ?? Period::Day,
			Clock::date( (string) ( $input['date'] ?? '' ) ),
			! empty( $input['average'] )
		);

		$rows = array();
		foreach ( $readings as $id => $reading ) {
			$station = $this->data->station( $id );
			$score   = $pollutant ? $reading->value( $pollutant ) : $reading->aqiScore();
			if ( $station && null !== $score ) {
				$rows[] = array( 'score' => $score ) + $this->station( $station ) + $this->reading( $reading );
			}
		}
		usort( $rows, static fn( array $a, array $b ): int => $b['score'] <=> $a['score'] );

		return array_slice( $rows, 0, max( 1, min( 30, (int) ( $input['limit'] ?? 5 ) ) ) );
	}

	/**
	 * Station data.
	 *
	 * @param Station $station Station.
	 * @return array<string, mixed>
	 */
	private function station( Station $station ): array {
		$mk = $this->locale->is_macedonian();
		return array(
			'id'         => $station->id,
			'name'       => $station->name( $mk ),
			'city'       => $station->city( $mk ),
			'region'     => $station->region_id,
			'lat'        => $station->lat,
			'lng'        => $station->lng,
			'pollutants' => $station->pollutants,
		);
	}

	/**
	 * Reading data.
	 *
	 * @param Reading $reading Reading.
	 * @return array<string, mixed>
	 */
	private function reading( Reading $reading ): array {
		$level  = $reading->aqi();
		$values = array();
		foreach ( Pollutant::cases() as $pollutant ) {
			$value = $reading->value( $pollutant );
			if ( null !== $value ) {
				$values[ $pollutant->value ] = array(
					'value' => round( $value, 1 ),
					'unit'  => $pollutant->unit(),
					'level' => $reading->level( $pollutant )?->label(),
				);
			}
		}
		return array(
			'level'            => $level?->label(),
			'level_number'     => $level?->value,
			'main_pollutant'   => $reading->dominant()?->value,
			'values'           => $values,
			'advice_general'   => $level?->adviceGeneral(),
			'advice_sensitive' => $level?->adviceSensitive(),
		);
	}
}
