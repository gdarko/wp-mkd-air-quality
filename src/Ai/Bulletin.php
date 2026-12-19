<?php
/**
 * Air quality bulletin.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Ai;

use MKDAIQ\Data\AirQuality;
use MKDAIQ\Domain\Level;
use MKDAIQ\Domain\Reading;
use MKDAIQ\Settings\Settings;
use MKDAIQ\Support\Locale;

/**
 * A short written summary of the latest hour. A built-in writer always
 * produces one from sentence templates. When the site has an AI provider
 * under Settings → Connectors and the setting allows it, an AI-written
 * bulletin replaces it: generated in the background after each hour, grounded
 * only on the measured facts, and cached until the next hour.
 */
final class Bulletin {

	public const HOOK = 'mkdaiq_write_bulletin';

	/**
	 * Constructor.
	 *
	 * @param AirQuality $data     Read model.
	 * @param Settings   $settings Settings.
	 * @param Locale     $locale   Display language.
	 */
	public function __construct(
		private readonly AirQuality $data,
		private readonly Settings $settings,
		private readonly Locale $locale,
	) {}

	/**
	 * Registers the background job.
	 */
	public function register(): void {
		add_action( self::HOOK, fn( $ids = '', $locale = '' ) => $this->generate( (string) $ids, (string) $locale ) );
	}

	/**
	 * Whether AI bulletins can be written on this site.
	 */
	public static function aiAvailable(): bool {
		return function_exists( 'wp_supports_ai' ) && function_exists( 'wp_ai_client_prompt' ) && wp_supports_ai();
	}

	/**
	 * The bulletin for some stations.
	 *
	 * @param list<int> $ids Station ids.
	 * @return array{facts: array<string, mixed>, paragraphs: list<string>, source: string}
	 */
	public function get( array $ids ): array {
		$facts = $this->facts( $ids );
		if ( null === $facts['time'] ) {
			return array(
				'facts'      => $facts,
				'paragraphs' => array(),
				'source'     => 'none',
			);
		}

		if ( $this->settings->get( 'ai_bulletin' ) && self::aiAvailable() ) {
			$cached = get_transient( $this->key( $ids, $this->locale->locale(), (string) $facts['time'] ) );
			if ( is_array( $cached ) && array() !== $cached ) {
				return array(
					'facts'      => $facts,
					'paragraphs' => array_map( 'strval', $cached ),
					'source'     => 'ai',
				);
			}
			$args = array( implode( ',', $ids ), $this->locale->locale() );
			if ( ! wp_next_scheduled( self::HOOK, $args ) ) {
				wp_schedule_single_event( time(), self::HOOK, $args );
			}
		}

		return array(
			'facts'      => $facts,
			'paragraphs' => $this->automatic( $facts ),
			'source'     => 'auto',
		);
	}

	/**
	 * Writes and caches the AI bulletin (background job).
	 *
	 * @param string $ids    Station ids separated by commas.
	 * @param string $locale Locale to write in.
	 */
	public function generate( string $ids, string $locale ): void {
		if ( ! self::aiAvailable() || ! $this->settings->get( 'ai_bulletin' ) ) {
			return;
		}
		$station_ids = array_values( array_filter( array_map( 'intval', explode( ',', $ids ) ) ) );
		$switched    = '' !== $locale && switch_to_locale( $locale );

		try {
			$facts = $this->facts( $station_ids );
			if ( null === $facts['time'] ) {
				return;
			}
			$key = $this->key( $station_ids, $locale, (string) $facts['time'] );
			if ( false !== get_transient( $key ) ) {
				return;
			}

			$language = str_starts_with( $locale, 'mk' ) ? 'Macedonian (Cyrillic script)' : 'English';
			$builder  = wp_ai_client_prompt( (string) wp_json_encode( $facts, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) )
				->using_system_instruction( $this->instructions( $language ) )
				->using_temperature( 0.3 )
				->using_max_tokens( 500 );

			if ( ! $builder->is_supported_for_text_generation() ) {
				return;
			}

			$text = $builder->generate_text();
			if ( is_wp_error( $text ) ) {
				// Try again at the next hour rather than on every page view.
				set_transient( $key, array(), 30 * MINUTE_IN_SECONDS );
				return;
			}

			$paragraphs = array_values(
				array_filter(
					array_map( static fn( string $p ): string => trim( wp_strip_all_tags( $p ) ), preg_split( '/\n\s*\n/', (string) $text ) ?: array() )
				)
			);
			set_transient( $key, array_slice( $paragraphs, 0, 4 ), 2 * HOUR_IN_SECONDS );
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
		}
	}

	/**
	 * Measured facts the bulletin may use, in the display language.
	 *
	 * @param list<int> $ids Station ids.
	 * @return array<string, mixed>
	 */
	public function facts( array $ids ): array {
		$snapshot = $this->data->live();
		$mk       = $this->locale->is_macedonian();
		$wanted   = array_flip( $ids );

		$stations = array();
		$counts   = array();
		foreach ( $snapshot->readings as $id => $reading ) {
			$station = $this->data->station( $id );
			$level   = $reading->aqi();
			if ( null === $station || null === $level || ( array() !== $wanted && ! isset( $wanted[ $id ] ) ) ) {
				continue;
			}
			$dominant                = $reading->dominant();
			$stations[]              = array(
				'station'  => $station->name( $mk ),
				'city'     => $station->city( $mk ),
				'level'    => $level->label(),
				'level_no' => $level->value,
				'score'    => round( (float) $reading->aqiScore(), 2 ),
				'dominant' => $dominant?->label(),
				'value'    => $dominant ? round( (float) $reading->value( $dominant ), 1 ) : null,
				'unit'     => $dominant?->unit(),
			);
			$counts[ $level->value ] = ( $counts[ $level->value ] ?? 0 ) + 1;
		}
		usort( $stations, static fn( array $a, array $b ): int => $b['score'] <=> $a['score'] );

		$worst = $stations[0]['level_no'] ?? null;
		$level = null !== $worst ? Level::from( (int) $worst ) : null;

		$by_level = array();
		foreach ( Level::cases() as $case ) {
			if ( isset( $counts[ $case->value ] ) ) {
				$by_level[ $case->label() ] = $counts[ $case->value ];
			}
		}

		return array(
			'time'              => $snapshot->time?->format( 'Y-m-d H:i' ),
			'stations_count'    => count( $stations ),
			'stations_by_level' => $by_level,
			'worst'             => array_slice( $stations, 0, 3 ),
			'best'              => array_slice( array_reverse( $stations ), 0, 2 ),
			'official_advice'   => $level ? array(
				'general'   => $level->adviceGeneral(),
				'sensitive' => $level->adviceSensitive(),
			) : null,
		);
	}

	/**
	 * Bulletin written from sentence templates.
	 *
	 * @param array<string, mixed> $facts Facts.
	 * @return list<string>
	 */
	public function automatic( array $facts ): array {
		$total = (int) $facts['stations_count'];
		if ( 0 === $total ) {
			return array();
		}
		$worst = $facts['worst'];
		$best  = $facts['best'][0] ?? null;

		$bad    = 0;
		$levels = array();
		foreach ( Level::cases() as $case ) {
			$levels[ $case->label() ] = $case->value;
		}
		foreach ( (array) $facts['stations_by_level'] as $label => $count ) {
			if ( ( $levels[ $label ] ?? 0 ) >= Level::Poor->value ) {
				$bad += (int) $count;
			}
		}

		$paragraphs = array();
		if ( 0 === $bad ) {
			/* translators: %d: number of stations. */
			$first = sprintf( _n( 'The air is clean: the %d station reporting shows good to moderate air quality.', 'The air is clean: all %d stations reporting show good to moderate air quality.', $total, 'wp-mkd-air-quality' ), $total );
		} else {
			/* translators: 1: number of polluted stations (the plural form follows it), 2: number of stations reporting. */
			$first = sprintf( _n( '%1$d of %2$d stations shows poor air quality or worse.', '%1$d of %2$d stations show poor air quality or worse.', $bad, 'wp-mkd-air-quality' ), $bad, $total );
		}

		$top = $worst[0];
		if ( $top['dominant'] ) {
			/* translators: 1: station, 2: level, 3: pollutant, 4: concentration, 5: unit. */
			$first .= ' ' . sprintf( __( 'It is worst at %1$s (%2$s), where %3$s reaches %4$s %5$s.', 'wp-mkd-air-quality' ), $top['station'], mb_strtolower( (string) $top['level'] ), $top['dominant'], number_format_i18n( (float) $top['value'], $top['value'] >= 100 ? 0 : 1 ), $top['unit'] );
		}
		if ( $best && $best['station'] !== $top['station'] ) {
			/* translators: 1: station, 2: level. */
			$first .= ' ' . sprintf( __( 'The cleanest air is at %1$s (%2$s).', 'wp-mkd-air-quality' ), $best['station'], mb_strtolower( (string) $best['level'] ) );
		}
		$paragraphs[] = $first;

		if ( is_array( $facts['official_advice'] ) && $bad > 0 ) {
			/* translators: %s: health advice. */
			$paragraphs[] = sprintf( __( 'Advice for sensitive groups: %s', 'wp-mkd-air-quality' ), $facts['official_advice']['sensitive'] );
		}

		return $paragraphs;
	}

	/**
	 * System instruction of the AI bulletin.
	 *
	 * @param string $language Output language.
	 */
	private function instructions( string $language ): string {
		return "You write a short public air quality bulletin for a Macedonian website.\n"
			. "Write in {$language}. Use two short paragraphs of plain text, no headings, no lists, no markdown, no emoji.\n"
			. "Name places only by the town and station names in the facts. Never name the country.\n"
			. "Use ONLY the facts in the user's JSON: hourly measurements from the national monitoring network. Never invent numbers, places, causes, forecasts or trends.\n"
			. "Paragraph 1: the overall situation, the most polluted places with the pollutant and value, and the cleanest place.\n"
			. "Paragraph 2: the health advice, based on official_advice (rephrase it naturally, do not add medical claims).\n"
			. 'Keep it under 90 words, calm and factual.';
	}

	/**
	 * Transient key of an AI bulletin.
	 *
	 * @param list<int> $ids    Station ids.
	 * @param string    $locale Locale.
	 * @param string    $time   Data time.
	 */
	private function key( array $ids, string $locale, string $time ): string {
		return 'mkdaiq_bulletin_' . md5( implode( ',', $ids ) . '|' . $locale . '|' . $time );
	}
}
