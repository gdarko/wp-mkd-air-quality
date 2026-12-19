<?php
/**
 * Station card component.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View\Components;

use MKDAIQ\Domain\Snapshot;
use MKDAIQ\View\AbstractComponent;
use MKDAIQ\View\Field;
use MKDAIQ\View\Props;
use MKDAIQ\View\Schema;

/**
 * Current air quality at one station: index gauge, level, dominant
 * pollutant, health advice and every measured pollutant. The compact layout
 * is a one-line badge.
 */
final class StationCard extends AbstractComponent {

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'station';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Air quality: station', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'Air quality index, health advice and pollutant levels at one monitoring station.', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function keywords(): array {
		return array( 'air', 'pollution', 'aqi', 'pm10', 'воздух', 'загадување' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function fields(): Schema {
		return new Schema(
			$this->placeField(),
			$this->dateField(),
			new Field(
				key: 'pollutants',
				type: Field::BOOLEAN,
				default: true,
				label: __( 'Show every pollutant', 'wp-mkd-air-quality' ),
				control: 'toggle',
				group: 'display',
			),
			new Field(
				key: 'advice',
				type: Field::BOOLEAN,
				default: true,
				label: __( 'Show health advice', 'wp-mkd-air-quality' ),
				control: 'toggle',
				help: __( 'Can be turned off for the whole site in the settings.', 'wp-mkd-air-quality' ),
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
	protected function template( Props $props ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		return 'station-card';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param Props $props Validated props.
	 */
	protected function view( Props $props ): array {
		$date     = $this->date( $props );
		$snapshot = $this->data->snapshot( $date );
		$station  = $this->worstStation( $this->stationIds( $props->string( 'station' ) ), $snapshot );
		if ( null === $station ) {
			return array( 'empty' => true );
		}
		$reading  = $snapshot->reading( $station->id );
		$level    = $reading?->aqi();
		$dominant = $reading?->dominant();
		$live     = Snapshot::MODE_LIVE === $snapshot->mode;

		if ( $reading && $reading->time && $live ) {
			/* translators: %s: date and time of the reading. */
			$when = sprintf( __( 'Updated %s', 'wp-mkd-air-quality' ), $this->presenter->when( $reading->time ) );
		} else {
			/* translators: %s: date. */
			$when = sprintf( __( 'Daily average, %s', 'wp-mkd-air-quality' ), $this->presenter->date( $date ) );
		}

		return array(
			'empty'       => false,
			'class'       => 'mkdaiq-level-' . $this->presenter->level( $level )['slug'],
			'station'     => $this->presenter->station( $station ),
			'live'        => $live && null !== $reading && ! $reading->isEmpty(),
			'when'        => $when,
			'has_data'    => null !== $reading && ! $reading->isEmpty(),
			'level'       => $this->presenter->level( $level ),
			'gauge'       => $this->presenter->gauge( $reading?->aqiScore(), $level->value ?? 0 ),
			'dominant'    => $dominant && $reading ? array(
				'label' => $dominant->label(),
				'value' => $this->presenter->number( $reading->value( $dominant ), $dominant ),
				'unit'  => $dominant->unit(),
			) : null,
			'advice'      => $level && $props->bool( 'advice' ) && $this->settings->get( 'show_health' ) ? array(
				'general'   => $level->adviceGeneral(),
				'sensitive' => $level->adviceSensitive(),
			) : null,
			'pollutants'  => $reading && $props->bool( 'pollutants' ) ? $this->presenter->pollutants( $reading ) : array(),
			'attribution' => $this->attribution(),
		);
	}
}
