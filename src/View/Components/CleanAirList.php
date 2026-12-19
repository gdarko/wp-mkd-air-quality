<?php
/**
 * Clean air component.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View\Components;

use MKDAIQ\Data\AirQuality;
use MKDAIQ\Data\CleanAir;
use MKDAIQ\Domain\Level;
use MKDAIQ\Domain\Station;
use MKDAIQ\Settings\Settings;
use MKDAIQ\View\AbstractComponent;
use MKDAIQ\View\Assets;
use MKDAIQ\View\Field;
use MKDAIQ\View\Presenter;
use MKDAIQ\View\Props;
use MKDAIQ\View\Schema;
use MKDAIQ\View\Templates;

/**
 * Where the air is clean right now, and how reliably it has been over the
 * last days: for planning a trip, a hike or a day outside. Visitors can sort
 * the places by distance; their location never leaves the browser.
 */
final class CleanAirList extends AbstractComponent {

	/**
	 * Constructor.
	 *
	 * @param AirQuality $data      Read model.
	 * @param Settings   $settings  Settings.
	 * @param Presenter  $presenter Presenter.
	 * @param Templates  $templates Templates.
	 * @param Assets     $assets    Assets.
	 * @param CleanAir   $finder    Clean air finder.
	 */
	public function __construct(
		AirQuality $data,
		Settings $settings,
		Presenter $presenter,
		Templates $templates,
		Assets $assets,
		private readonly CleanAir $finder,
	) {
		parent::__construct( $data, $settings, $presenter, $templates, $assets );
	}

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'clean-air';
	}

	/**
	 * {@inheritDoc}
	 */
	public function shortcode(): string {
		return 'mkdaiq_clean_air';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Air quality: clean air', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'Towns where the air is clean right now and over the last days, to plan a trip or a day outside.', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function keywords(): array {
		return array( 'air', 'clean', 'trip', 'travel', 'чист', 'воздух', 'патување' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function fields(): Schema {
		return new Schema(
			new Field(
				key: 'threshold',
				type: Field::STRING,
				default: 'fair',
				label: __( 'Counts as clean', 'wp-mkd-air-quality' ),
				control: 'select',
				choices: array(
					array(
						'value' => 'good',
						'label' => __( 'Good only', 'wp-mkd-air-quality' ),
					),
					array(
						'value' => 'fair',
						'label' => __( 'Good or fair', 'wp-mkd-air-quality' ),
					),
					array(
						'value' => 'moderate',
						'label' => __( 'Up to moderate', 'wp-mkd-air-quality' ),
					),
				),
			),
			new Field(
				key: 'days',
				type: Field::INTEGER,
				default: 7,
				label: __( 'Days of history', 'wp-mkd-air-quality' ),
				control: 'number',
				help: __( 'How many past days, today included, the squares show and the ranking considers.', 'wp-mkd-air-quality' ),
				min: 1,
				max: CleanAir::MAX_DAYS,
			),
			$this->stationsField( 'all', array( 'station' ), __( 'Limit the search, e.g. to a region (Skopje, Western, Eastern). Empty or "all" searches the whole country.', 'wp-mkd-air-quality' ) ),
			new Field(
				key: 'limit',
				type: Field::INTEGER,
				default: 6,
				label: __( 'Number of places', 'wp-mkd-air-quality' ),
				control: 'number',
				help: __( '0 shows every clean place.', 'wp-mkd-air-quality' ),
				min: 0,
				max: 30,
				group: 'display',
			),
			new Field(
				key: 'nearest',
				type: Field::BOOLEAN,
				default: true,
				label: __( 'Let visitors sort by distance', 'wp-mkd-air-quality' ),
				control: 'toggle',
				help: __( 'Uses the visitor’s location in their browser only; it is never sent anywhere.', 'wp-mkd-air-quality' ),
				group: 'display',
			),
			new Field(
				key: 'heading',
				type: Field::BOOLEAN,
				default: true,
				label: __( 'Show the heading', 'wp-mkd-air-quality' ),
				control: 'toggle',
				group: 'display',
			),
			$this->themeField(),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param Props $props Validated props.
	 */
	protected function view( Props $props ): array {
		$threshold = match ( $props->string( 'threshold' ) ) {
			'good'     => Level::Good,
			'moderate' => Level::Moderate,
			default    => Level::Fair,
		};
		$reference = trim( $props->string( 'stations' ) );
		$ids       = '' === $reference || 'all' === strtolower( $reference ) ? array() : $this->data->stations()->resolve( $reference );
		$result    = $this->finder->find( $props->int( 'days' ), $threshold, $ids );
		$mk        = $this->presenter->macedonian();

		$places = $result['places'];
		if ( $result['clean'] && $props->int( 'limit' ) > 0 ) {
			$places = array_slice( $places, 0, $props->int( 'limit' ) );
		}

		$count = count( $result['days'] );
		$rows  = array();
		foreach ( $places as $place ) {
			$days = array();
			foreach ( $result['days'] as $day ) {
				$level  = $place['days'][ $day->format( 'Y-m-d' ) ] ?? null;
				$data   = $this->presenter->level( $level );
				$days[] = array(
					'color' => $data['color'],
					'empty' => null === $level,
					'label' => $this->presenter->shortDay( $day ) . ': ' . $data['label'],
				);
			}
			$dominant = $place['dominant'];
			$rows[]   = array(
				'name'     => $place['stations'][0]->place( $mk ),
				'stations' => implode( ', ', array_map( static fn( Station $s ): string => $s->name( $mk ), $place['stations'] ) ),
				'lat'      => round( $place['lat'], 4 ),
				'lng'      => round( $place['lng'], 4 ),
				'level'    => $this->presenter->level( $place['now'] ),
				'value'    => $dominant ? $dominant->label() . ' ' . $this->presenter->number( $place['value'], $dominant ) . ' ' . $dominant->unit() : '',
				'days'     => $days,
				'note'     => sprintf(
					/* translators: 1: number of clean days, 2: number of days. */
					_n( 'Clean on %1$d of the last %2$d days', 'Clean on %1$d of the last %2$d days', $count, 'wp-mkd-air-quality' ),
					$place['clean_days'],
					$count
				),
			);
		}

		$wanted = match ( $threshold ) {
			Level::Good     => __( 'Places with good air now', 'wp-mkd-air-quality' ),
			Level::Moderate => __( 'Places with good to moderate air now', 'wp-mkd-air-quality' ),
			default         => __( 'Places with good or fair air now', 'wp-mkd-air-quality' ),
		};
		if ( $result['time'] ) {
			/* translators: %s: date and time of the reading. */
			$wanted .= ' · ' . sprintf( __( 'Updated %s', 'wp-mkd-air-quality' ), $this->presenter->when( $result['time'] ) );
		}

		return array(
			'heading'     => $props->bool( 'heading' ),
			'sub'         => $wanted,
			'clean'       => $result['clean'],
			'rows'        => $rows,
			'nearest'     => $props->bool( 'nearest' ) && count( $rows ) > 1,
			'legend'      => sprintf(
				/* translators: %d: number of days. */
				_n( 'Squares show the daily air quality of the last %d day, today last.', 'Squares show the daily air quality of the last %d days, today last.', $count, 'wp-mkd-air-quality' ),
				$count
			),
			'attribution' => $this->attribution(),
		);
	}
}
