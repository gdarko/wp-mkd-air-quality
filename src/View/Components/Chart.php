<?php
/**
 * Chart component.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View\Components;

use MKDAIQ\Domain\Interval;
use MKDAIQ\Domain\Period;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Support\Clock;
use MKDAIQ\View\AbstractComponent;
use MKDAIQ\View\Field;
use MKDAIQ\View\Props;
use MKDAIQ\View\Schema;

/**
 * Line chart of a pollutant at one or more stations over a day, a week or a
 * month, over the index level bands. Drawn as SVG by the frontend bundle;
 * the server renders a summary table as a fallback.
 */
final class Chart extends AbstractComponent {

	/**
	 * Most stations one chart draws.
	 */
	private const MAX_STATIONS = 12;

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'chart';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Air quality: chart', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'Pollutant levels over a day, a week or a month, at one or more stations.', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function keywords(): array {
		return array( 'air', 'chart', 'graph', 'history', 'графикон', 'воздух' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function fields(): Schema {
		return new Schema(
			$this->stationsField( '', array( 'station' ), __( 'One or more stations separated by commas. Empty uses the default station from the settings.', 'wp-mkd-air-quality' ) ),
			$this->pollutantField( '', false, true ),
			$this->periodField( Period::Week->value ),
			new Field(
				key: 'interval',
				type: Field::STRING,
				default: '',
				label: __( 'Resolution', 'wp-mkd-air-quality' ),
				control: 'select',
				choices: array(
					array(
						'value' => '',
						'label' => __( 'Automatic', 'wp-mkd-air-quality' ),
					),
					array(
						'value' => 'hour',
						'label' => __( 'Hourly values', 'wp-mkd-air-quality' ),
					),
					array(
						'value' => 'day',
						'label' => __( 'Daily averages', 'wp-mkd-air-quality' ),
					),
				),
			),
			$this->dateField(),
			new Field(
				key: 'selector',
				type: Field::BOOLEAN,
				default: true,
				label: __( 'Let visitors switch station, pollutant and period', 'wp-mkd-air-quality' ),
				control: 'toggle',
				aliases: array( 'stations_selector' ),
				group: 'display',
			),
			new Field(
				key: 'xlabels',
				type: Field::BOOLEAN,
				default: true,
				label: __( 'Show dates on the time axis', 'wp-mkd-air-quality' ),
				control: 'toggle',
				group: 'display',
			),
			new Field(
				key: 'bands',
				type: Field::BOOLEAN,
				default: true,
				label: __( 'Show index level bands', 'wp-mkd-air-quality' ),
				control: 'toggle',
				group: 'display',
			),
			new Field(
				key: 'height',
				type: Field::INTEGER,
				default: 320,
				label: __( 'Height (px)', 'wp-mkd-air-quality' ),
				control: 'number',
				min: 160,
				max: 800,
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
		$ids       = array_slice( $this->stationIds( $props->string( 'stations' ) ), 0, self::MAX_STATIONS );
		$pollutant = $this->pollutant( $props ) ?? Pollutant::PM10;
		$period    = Period::fromInput( $props->string( 'period' ) ) ?? Period::Week;
		$interval  = Interval::fromInput( $props->string( 'interval' ) );
		$date      = $this->date( $props );
		$series    = $this->data->series( $ids, $pollutant, $period, $date, $interval );

		$summary = array();
		foreach ( $ids as $id ) {
			$station = $this->data->station( $id );
			if ( null === $station ) {
				continue;
			}
			$last      = $series->last( $id );
			$summary[] = array(
				'station' => $this->presenter->station( $station ),
				'last'    => $this->presenter->number( $last, $pollutant ),
				'average' => $this->presenter->number( $series->average( $id ), $pollutant ),
				'level'   => $this->presenter->level( $pollutant->levelFor( $last ) ),
			);
		}

		return array(
			'pollutant'   => $pollutant->toArray(),
			'period'      => $period->label(),
			'summary'     => $summary,
			'height'      => $props->int( 'height' ),
			'attribution' => $this->attribution(),
			'data'        => $this->presenter->json(
				array(
					'series'   => $series->toArray(),
					'stations' => $ids,
					'period'   => $period->value,
					'interval' => $props->string( 'interval' ),
					'date'     => Clock::isToday( $date ) ? '' : $date->format( 'Y-m-d' ),
					'selector' => $props->bool( 'selector' ),
					'xlabels'  => $props->bool( 'xlabels' ),
					'bands'    => $props->bool( 'bands' ),
					'height'   => $props->int( 'height' ),
					'periods'  => array_map(
						static fn( Period $p ): array => array(
							'value' => $p->value,
							'label' => $p->label(),
						),
						Period::cases()
					),
				)
			),
		);
	}
}
