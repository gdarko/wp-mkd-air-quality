<?php
/**
 * Formatting shared by components.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View;

use DateTimeImmutable;
use MKDAIQ\Domain\Level;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Domain\Reading;
use MKDAIQ\Domain\Station;
use MKDAIQ\Support\Clock;
use MKDAIQ\Support\Locale;

/**
 * Turns domain objects into the plain arrays templates read, so templates
 * stay free of logic and safe to override in themes.
 */
final class Presenter {

	/**
	 * Constructor.
	 *
	 * @param Locale $locale Display language.
	 */
	public function __construct( private readonly Locale $locale ) {}

	/**
	 * Whether names are shown in Macedonian.
	 */
	public function macedonian(): bool {
		return $this->locale->is_macedonian();
	}

	/**
	 * Station data for templates.
	 *
	 * @param Station $station Station.
	 * @return array{id: int, name: string, city: string}
	 */
	public function station( Station $station ): array {
		$name = $station->name( $this->macedonian() );
		$city = $station->city( $this->macedonian() );
		return array(
			'id'   => $station->id,
			'name' => $name,
			// "Bitola 1 · Bitola 1" says nothing: drop the city when it repeats the name.
			'city' => 0 === strcasecmp( $city, $name ) ? '' : $city,
		);
	}

	/**
	 * A concentration for display: no decimals from 100 up, one below
	 * (two for CO, which is in mg/m³).
	 *
	 * @param float|null $value     Concentration.
	 * @param Pollutant  $pollutant Pollutant.
	 */
	public function number( ?float $value, Pollutant $pollutant ): string {
		if ( null === $value ) {
			return '–';
		}
		$decimals = match ( true ) {
			Pollutant::CO === $pollutant => 2,
			$value >= 100                => 0,
			default                      => 1,
		};
		return number_format_i18n( $value, $decimals );
	}

	/**
	 * Level data for templates, or a neutral "no data" entry.
	 *
	 * @param Level|null $level Level.
	 * @return array{value: int, slug: string, label: string, color: string, text: string}
	 */
	public function level( ?Level $level ): array {
		if ( null === $level ) {
			return array(
				'value' => 0,
				'slug'  => 'none',
				'label' => __( 'No data', 'wp-mkd-air-quality' ),
				'color' => '#9AA8AD',
				'text'  => '#FFFFFF',
			);
		}
		return array(
			'value' => $level->value,
			'slug'  => $level->slug(),
			'label' => $level->label(),
			'color' => $level->color(),
			'text'  => $level->textColor(),
		);
	}

	/**
	 * Every pollutant of a reading.
	 *
	 * @param Reading $reading Reading.
	 * @return list<array<string, mixed>>
	 */
	public function pollutants( Reading $reading ): array {
		$out = array();
		foreach ( Pollutant::cases() as $pollutant ) {
			$value = $reading->value( $pollutant );
			if ( null === $value ) {
				continue;
			}
			$level = $reading->level( $pollutant );
			$out[] = array(
				'key'     => $pollutant->value,
				'label'   => $pollutant->label(),
				'name'    => $pollutant->fullName(),
				'value'   => $this->number( $value, $pollutant ),
				'unit'    => $pollutant->unit(),
				'level'   => $level->value ?? 0,
				'level_t' => $level ? $level->label() : __( 'Not part of the index', 'wp-mkd-air-quality' ),
			);
		}
		return $out;
	}

	/**
	 * Time of day, e.g. "01:00".
	 *
	 * @param DateTimeImmutable $time Time.
	 */
	public function time( DateTimeImmutable $time ): string {
		$format = $this->foreign() ? ( $this->macedonian() ? 'H:i' : 'g:i a' ) : (string) get_option( 'time_format', 'H:i' );
		return wp_date( $format, $time->getTimestamp(), Clock::zone() ) ?: '';
	}

	/**
	 * Date, e.g. "19 December 2026".
	 *
	 * @param DateTimeImmutable $date Date.
	 */
	public function date( DateTimeImmutable $date ): string {
		if ( $this->foreign() ) {
			// The site's formats and month names are in another language.
			$local = $date->setTimezone( Clock::zone() );
			$month = self::months()[ (int) $local->format( 'n' ) - 1 ];
			return $this->macedonian() ? $local->format( 'j' ) . ' ' . $month . ' ' . $local->format( 'Y' ) : $month . ' ' . $local->format( 'j, Y' );
		}
		return wp_date( (string) get_option( 'date_format', 'j F Y' ), $date->getTimestamp(), Clock::zone() ) ?: '';
	}

	/**
	 * Whether the "Language for visitors" setting differs from the language
	 * WordPress itself runs in, so its date formats and names do not fit.
	 */
	private function foreign(): bool {
		return substr( $this->locale->locale(), 0, 2 ) !== substr( determine_locale(), 0, 2 );
	}

	/**
	 * Short day, e.g. "Mon 14", with the plugin's own names so it follows the
	 * visitor language setting.
	 *
	 * @param DateTimeImmutable $date Date.
	 */
	public function shortDay( DateTimeImmutable $date ): string {
		return self::weekdays()[ (int) $date->format( 'w' ) ] . ' ' . $date->format( 'j' );
	}

	/**
	 * Month abbreviations, January first.
	 *
	 * @return list<string>
	 */
	public static function months(): array {
		return array(
			_x( 'Jan', 'month abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Feb', 'month abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Mar', 'month abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Apr', 'month abbreviation', 'wp-mkd-air-quality' ),
			_x( 'May', 'month abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Jun', 'month abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Jul', 'month abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Aug', 'month abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Sep', 'month abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Oct', 'month abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Nov', 'month abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Dec', 'month abbreviation', 'wp-mkd-air-quality' ),
		);
	}

	/**
	 * Weekday abbreviations, Sunday first.
	 *
	 * @return list<string>
	 */
	public static function weekdays(): array {
		return array(
			_x( 'Sun', 'weekday abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Mon', 'weekday abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Tue', 'weekday abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Wed', 'weekday abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Thu', 'weekday abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Fri', 'weekday abbreviation', 'wp-mkd-air-quality' ),
			_x( 'Sat', 'weekday abbreviation', 'wp-mkd-air-quality' ),
		);
	}

	/**
	 * When a reading was taken: "Today, 01:00", "18 December 2026, 23:00".
	 *
	 * @param DateTimeImmutable $time Time (end of the hour).
	 */
	public function when( DateTimeImmutable $time ): string {
		$day = $time->modify( '-1 minute' );
		if ( Clock::isToday( $day ) ) {
			/* translators: %s: time of day. */
			return sprintf( __( 'Today, %s', 'wp-mkd-air-quality' ), $this->time( $time ) );
		}
		/* translators: 1: date, 2: time of day. */
		return sprintf( __( '%1$s, %2$s', 'wp-mkd-air-quality' ), $this->date( $time ), $this->time( $time ) );
	}

	/**
	 * Semicircle gauge with the six index colours and a needle.
	 *
	 * @param float|null $score Continuous index score (0–6).
	 * @param int        $level Level value (0 = no data).
	 */
	public function gauge( ?float $score, int $level ): string {
		$cx   = 100;
		$cy   = 100;
		$r    = 78;
		$arcs = '';
		foreach ( Level::cases() as $i => $case ) {
			$start = deg2rad( 180 + $i * 30 + 1.5 );
			$end   = deg2rad( 180 + ( $i + 1 ) * 30 - 1.5 );
			$arcs .= sprintf(
				'<path d="M%.1f %.1fA%d %d 0 0 1 %.1f %.1f" stroke="%s" stroke-width="16" fill="none" opacity="%s"/>',
				$cx + $r * cos( $start ),
				$cy + $r * sin( $start ),
				$r,
				$r,
				$cx + $r * cos( $end ),
				$cy + $r * sin( $end ),
				$case->color(),
				$case->value === $level ? '1' : '.3'
			);
		}
		$needle = '';
		if ( null !== $score ) {
			$angle  = deg2rad( 180 + 30 * max( 0.0, min( 6.0, $score ) ) );
			$needle = sprintf(
				'<line x1="%1$d" y1="%2$d" x2="%3$.1f" y2="%4$.1f" stroke="currentColor" stroke-width="5" stroke-linecap="round"/><circle cx="%1$d" cy="%2$d" r="8" fill="currentColor"/><circle cx="%1$d" cy="%2$d" r="3" class="mkdaiq-gauge__hub"/>',
				$cx,
				$cy,
				$cx + ( $r - 26 ) * cos( $angle ),
				$cy + ( $r - 26 ) * sin( $angle )
			);
		}
		return '<svg class="mkdaiq-gauge" viewBox="0 0 200 112" aria-hidden="true" focusable="false">' . $arcs . $needle . '</svg>';
	}

	/**
	 * JSON for a <script type="application/json"> element.
	 *
	 * @param mixed $data Data.
	 */
	public function json( mixed $data ): string {
		return (string) wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}
}
