<?php
/**
 * Map component.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View\Components;

use MKDAIQ\Domain\Pollutant;
use MKDAIQ\View\AbstractComponent;
use MKDAIQ\View\Field;
use MKDAIQ\View\Props;
use MKDAIQ\View\Schema;

/**
 * Map of the stations coloured by index level, with a pollutant switch and
 * a popup per station. The map itself is drawn by the frontend bundle; the
 * server renders a list of stations as a fallback.
 */
final class Map extends AbstractComponent {

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'map';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Air quality: map', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'Map of every Macedonian monitoring station, coloured by air quality.', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function keywords(): array {
		return array( 'air', 'map', 'pollution', 'stations', 'карта', 'воздух' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function fields(): Schema {
		return new Schema(
			$this->pollutantField( 'aqi', true ),
			$this->stationsField( 'all', array( 'station' ) ),
			$this->dateField(),
			new Field(
				key: 'selector',
				type: Field::BOOLEAN,
				default: true,
				label: __( 'Let visitors switch the pollutant', 'wp-mkd-air-quality' ),
				control: 'toggle',
				aliases: array( 'units_selector' ),
				group: 'display',
			),
			new Field(
				key: 'zoom',
				type: Field::INTEGER,
				default: 8,
				label: __( 'Zoom', 'wp-mkd-air-quality' ),
				control: 'number',
				min: 6,
				max: 14,
				group: 'display',
			),
			new Field(
				key: 'height',
				type: Field::INTEGER,
				default: 0,
				label: __( 'Height (px)', 'wp-mkd-air-quality' ),
				control: 'number',
				help: __( '0 uses the height from the settings.', 'wp-mkd-air-quality' ),
				min: 0,
				max: 1200,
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
		$ids      = $this->data->stations()->resolve( $props->string( 'stations' ) ?: 'all' );
		$ids      = array() === $ids ? array_keys( $this->data->stations()->all() ) : $ids;
		$snapshot = $this->data->snapshot( $this->date( $props ) );
		$height   = $props->int( 'height' ) ?: (int) $this->settings->get( 'map_height' );

		$readings = array();
		$list     = array();
		foreach ( $ids as $id ) {
			$station = $this->data->station( $id );
			if ( null === $station ) {
				continue;
			}
			$reading = $snapshot->reading( $id );
			if ( $reading ) {
				$readings[] = $reading->toArray();
			}
			$list[] = array(
				'station' => $this->presenter->station( $station ),
				'level'   => $this->presenter->level( $reading?->aqi() ),
			);
		}

		$snapshot_data             = $snapshot->toArray();
		$snapshot_data['readings'] = $readings;

		$pollutant = $props->string( 'pollutant' );

		return array(
			'height'      => $height,
			'list'        => $list,
			'attribution' => $this->attribution(),
			'data'        => $this->presenter->json(
				array(
					'pollutant' => '' === $pollutant ? 'aqi' : $pollutant,
					'selector'  => $props->bool( 'selector' ),
					'zoom'      => $props->int( 'zoom' ),
					'stations'  => $ids,
					'snapshot'  => $snapshot_data,
					'choices'   => array_merge(
						array( 'aqi' ),
						array_map( static fn( Pollutant $p ): string => $p->value, Pollutant::cases() )
					),
				)
			),
		);
	}
}
