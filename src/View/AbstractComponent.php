<?php
/**
 * Base of the components.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View;

use DateTimeImmutable;
use MKDAIQ\Data\AirQuality;
use MKDAIQ\Domain\Period;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Domain\Snapshot;
use MKDAIQ\Domain\Station;
use MKDAIQ\Settings\Settings;
use MKDAIQ\Support\Clock;

/**
 * Shared plumbing: schema caching, common fields, station resolution, the
 * root element and rendering through overridable templates.
 */
abstract class AbstractComponent implements Component {

	/**
	 * Built schema.
	 *
	 * @var Schema|null
	 */
	private ?Schema $schema = null;

	/**
	 * Constructor.
	 *
	 * @param AirQuality $data      Read model.
	 * @param Settings   $settings  Settings.
	 * @param Presenter  $presenter Formatting.
	 * @param Templates  $templates Templates.
	 * @param Assets     $assets    Assets.
	 */
	public function __construct(
		protected readonly AirQuality $data,
		protected readonly Settings $settings,
		protected readonly Presenter $presenter,
		protected readonly Templates $templates,
		protected readonly Assets $assets,
	) {}

	/**
	 * Fields of the component.
	 */
	abstract protected function fields(): Schema;

	/**
	 * Template data.
	 *
	 * @param Props $props Validated props.
	 * @return array<string, mixed>
	 */
	abstract protected function view( Props $props ): array;

	/**
	 * {@inheritDoc}
	 */
	public function schema(): Schema {
		return $this->schema ??= $this->fields();
	}

	/**
	 * {@inheritDoc}
	 */
	public function shortcode(): string {
		return 'mkdaiq_' . $this->name();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param Props                $props   Validated props.
	 * @param array<string, mixed> $context Adapter context.
	 */
	public function render( Props $props, array $context = array() ): string {
		$this->assets->enqueue();

		$view         = $this->view( $props );
		$view['id']   = wp_unique_id( 'mkdaiq-' . $this->name() . '-' );
		$view['root'] = $this->rootAttributes( $props, $view );

		// Trimmed: a trailing newline after an inline component reads as a space before the next word or comma.
		$html = trim( $this->templates->render( $this->template( $props ), $view ) );

		/**
		 * Filters the HTML of a component.
		 *
		 * @param string               $html    HTML.
		 * @param string               $name    Component name.
		 * @param array<string, mixed> $props   Validated props.
		 * @param array<string, mixed> $context Adapter context.
		 */
		return (string) apply_filters( 'mkdaiq_render', $html, $this->name(), $props->values, $context );
	}

	/**
	 * Template name.
	 *
	 * @param Props $props Validated props.
	 */
	protected function template( Props $props ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Subclasses pick templates by props.
		return $this->name();
	}

	/**
	 * Attributes of the root element, already escaped.
	 *
	 * @param Props                $props Validated props.
	 * @param array<string, mixed> $view  Template data.
	 */
	private function rootAttributes( Props $props, array $view ): string {
		$theme = $props->string( 'theme' ) ?: (string) $this->settings->get( 'theme' );
		$attrs = array(
			'id'          => $view['id'],
			'class'       => trim( 'mkdaiq mkdaiq-' . $this->name() . ' mkdaiq--' . $theme . ' ' . ( $view['class'] ?? '' ) ),
			'data-mkdaiq' => $this->name(),
			'lang'        => $this->presenter->macedonian() ? 'mk' : 'en',
		);
		$out   = '';
		foreach ( $attrs as $name => $value ) {
			$out .= sprintf( ' %s="%s"', $name, esc_attr( (string) $value ) );
		}
		return ltrim( $out );
	}

	// Common fields.

	/**
	 * One station.
	 *
	 * @param list<string> $aliases 1.x attribute names.
	 */
	protected function stationField( array $aliases = array() ): Field {
		return new Field(
			key: 'station',
			type: Field::STRING,
			default: '',
			label: __( 'Station', 'wp-mkd-air-quality' ),
			control: 'station',
			help: __( 'Empty uses the default station from the settings.', 'wp-mkd-air-quality' ),
			choices: $this->stationChoices( ... ),
			aliases: $aliases,
		);
	}

	/**
	 * One station or one town; a town with several stations stands for its
	 * most polluted one.
	 */
	protected function placeField(): Field {
		return new Field(
			key: 'station',
			type: Field::STRING,
			default: '',
			label: __( 'Station or town', 'wp-mkd-air-quality' ),
			control: 'station',
			help: __( 'A town with several stations, such as Bitola, shows the most polluted one. Empty uses the default station from the settings.', 'wp-mkd-air-quality' ),
			choices: $this->placeChoices( ... ),
		);
	}

	/**
	 * Several stations.
	 *
	 * @param string       $default Default reference.
	 * @param list<string> $aliases 1.x attribute names.
	 * @param string       $help    Help text.
	 */
	protected function stationsField( string $default, array $aliases = array(), string $help = '' ): Field {
		return new Field(
			key: 'stations',
			type: Field::STRING,
			default: $default,
			label: __( 'Stations', 'wp-mkd-air-quality' ),
			control: 'stations',
			help: '' !== $help ? $help : __( 'Station ids or names separated by commas, a region (Skopje, Western, Eastern) or "all".', 'wp-mkd-air-quality' ),
			choices: $this->stationChoices( ... ),
			aliases: $aliases,
		);
	}

	/**
	 * Pollutant.
	 *
	 * @param string $default     Default: a pollutant key, "aqi" or "" (site default).
	 * @param bool   $with_index  Offer the overall index.
	 * @param bool   $with_site   Offer the site default.
	 */
	protected function pollutantField( string $default, bool $with_index, bool $with_site = false ): Field {
		$choices = array();
		if ( $with_site ) {
			$choices[] = array(
				'value' => '',
				'label' => __( 'Default from the settings', 'wp-mkd-air-quality' ),
			);
		}
		if ( $with_index ) {
			$choices[] = array(
				'value' => 'aqi',
				'label' => __( 'Air quality index', 'wp-mkd-air-quality' ),
			);
		}
		foreach ( Pollutant::cases() as $pollutant ) {
			$choices[] = array(
				'value' => $pollutant->value,
				'label' => $pollutant->label(),
			);
		}

		return new Field(
			key: 'pollutant',
			type: Field::STRING,
			default: $default,
			label: __( 'Pollutant', 'wp-mkd-air-quality' ),
			control: 'select',
			choices: $choices,
			aliases: array( 'unit' ),
			normalize: static function ( mixed $raw ) use ( $with_index, $with_site ): ?string {
				$text = strtolower( trim( (string) $raw ) );
				if ( '' === $text ) {
					return $with_site ? '' : null;
				}
				if ( 'aqi' === $text || 'index' === $text ) {
					return $with_index ? 'aqi' : null;
				}
				return Pollutant::fromInput( $text )?->value;
			},
		);
	}

	/**
	 * Period.
	 *
	 * @param string $default Default period.
	 */
	protected function periodField( string $default ): Field {
		return new Field(
			key: 'period',
			type: Field::STRING,
			default: $default,
			label: __( 'Period', 'wp-mkd-air-quality' ),
			control: 'select',
			choices: array_map(
				static fn( Period $p ): array => array(
					'value' => $p->value,
					'label' => $p->label(),
				),
				Period::cases()
			),
			aliases: array( 'timemode' ),
			normalize: static fn( mixed $raw ): ?string => Period::fromInput( (string) $raw )?->value,
		);
	}

	/**
	 * Date.
	 */
	protected function dateField(): Field {
		return new Field(
			key: 'date',
			type: Field::STRING,
			default: '',
			label: __( 'Date', 'wp-mkd-air-quality' ),
			control: 'date',
			help: __( 'Empty shows the latest data. Past days show daily averages.', 'wp-mkd-air-quality' ),
			normalize: static function ( mixed $raw ): string {
				$date = Clock::date( (string) $raw );
				return Clock::isToday( $date ) ? '' : $date->format( 'Y-m-d' );
			},
		);
	}

	/**
	 * Colour scheme.
	 */
	protected function themeField(): Field {
		return new Field(
			key: 'theme',
			type: Field::STRING,
			default: '',
			label: __( 'Colour scheme', 'wp-mkd-air-quality' ),
			control: 'select',
			choices: array(
				array(
					'value' => '',
					'label' => __( 'Default from the settings', 'wp-mkd-air-quality' ),
				),
				array(
					'value' => 'light',
					'label' => __( 'Light', 'wp-mkd-air-quality' ),
				),
				array(
					'value' => 'dark',
					'label' => __( 'Dark', 'wp-mkd-air-quality' ),
				),
				array(
					'value' => 'auto',
					'label' => __( 'Follow the visitor\'s device', 'wp-mkd-air-quality' ),
				),
			),
			group: 'display',
		);
	}

	// Helpers.

	/**
	 * Station choices in the display language.
	 *
	 * @return list<array{value: string, label: string}>
	 */
	protected function stationChoices(): array {
		$mk      = $this->presenter->macedonian();
		$choices = array();
		foreach ( $this->data->stations()->all() as $station ) {
			$choices[] = array(
				'value' => (string) $station->id,
				'label' => $station->name( $mk ),
			);
		}
		usort( $choices, static fn( array $a, array $b ): int => strcoll( $a['label'], $b['label'] ) );
		return $choices;
	}

	/**
	 * Towns with several stations, then every station.
	 *
	 * @return list<array{value: string, label: string}>
	 */
	protected function placeChoices(): array {
		$mk     = $this->presenter->macedonian();
		$places = array();
		foreach ( $this->data->stations()->all() as $station ) {
			$places[ $station->placeKey() ] ??= $station;
		}
		$choices = array();
		foreach ( $places as $station ) {
			$count = count( $this->data->stations()->resolve( $station->place( false ) ) );
			if ( $count > 1 ) {
				$choices[] = array(
					'value' => $station->place( false ),
					/* translators: 1: town, 2: number of stations. */
					'label' => sprintf( _n( '%1$s (%2$d station)', '%1$s (%2$d stations)', $count, 'wp-mkd-air-quality' ), $station->place( $mk ), $count ),
				);
			}
		}
		usort( $choices, static fn( array $a, array $b ): int => strcoll( $a['label'], $b['label'] ) );
		return array_merge( $choices, $this->stationChoices() );
	}

	/**
	 * The most polluted of the given stations in a snapshot, or the first one
	 * when none has data.
	 *
	 * @param list<int> $ids      Station ids.
	 * @param Snapshot  $snapshot Snapshot.
	 */
	protected function worstStation( array $ids, Snapshot $snapshot ): ?Station {
		$worst = null;
		$top   = -1.0;
		foreach ( $ids as $id ) {
			$score = $snapshot->reading( $id )?->aqiScore();
			if ( null !== $score && $score > $top ) {
				$top   = $score;
				$worst = $id;
			}
		}
		return $this->data->station( $worst ?? ( $ids[0] ?? 0 ) );
	}

	/**
	 * Town name when several stations all belong to one town.
	 *
	 * @param list<int> $ids Station ids.
	 */
	protected function placeName( array $ids ): ?string {
		$stations = array_filter( array_map( $this->data->station( ... ), $ids ) );
		$keys     = array_unique( array_map( static fn( Station $s ): string => $s->placeKey(), $stations ) );
		if ( count( $stations ) < 2 || count( $keys ) !== 1 ) {
			return null;
		}
		return reset( $stations )->place( $this->presenter->macedonian() );
	}

	/**
	 * Resolves a station reference, falling back to the default station.
	 *
	 * @param string $reference Reference.
	 * @return list<int>
	 */
	protected function stationIds( string $reference ): array {
		$ids = '' === trim( $reference ) ? array() : $this->data->stations()->resolve( $reference );
		if ( array() === $ids ) {
			$default = (int) $this->settings->get( 'default_station' );
			$ids     = null !== $this->data->station( $default ) ? array( $default ) : array_slice( array_keys( $this->data->stations()->all() ), 0, 1 );
		}
		return $ids;
	}

	/**
	 * First resolved station.
	 *
	 * @param string $reference Reference.
	 */
	protected function station( string $reference ): ?Station {
		$ids = $this->stationIds( $reference );
		return array() === $ids ? null : $this->data->station( $ids[0] );
	}

	/**
	 * Date of the props.
	 *
	 * @param Props $props Props.
	 */
	protected function date( Props $props ): DateTimeImmutable {
		return Clock::date( $props->string( 'date' ) );
	}

	/**
	 * Pollutant of the props, with "" meaning the site default.
	 *
	 * @param Props $props Props.
	 */
	protected function pollutant( Props $props ): ?Pollutant {
		$key = $props->string( 'pollutant' );
		if ( '' === $key ) {
			$key = (string) $this->settings->get( 'default_pollutant' );
		}
		return Pollutant::fromInput( $key );
	}

	/**
	 * Whether the data source credit is shown.
	 */
	protected function attribution(): bool {
		return (bool) $this->settings->get( 'show_attribution' );
	}
}
