<?php
/**
 * Badge component.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View\Components;

use MKDAIQ\View\AbstractComponent;
use MKDAIQ\View\Field;
use MKDAIQ\View\Props;
use MKDAIQ\View\Schema;

/**
 * The smallest component: the air quality of one station or town right now,
 * as a pill or as inline text. Made for local sites, headers and sidebars.
 */
final class Badge extends AbstractComponent {

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'badge';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Air quality: badge', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'A tiny live badge with the air quality of one station or town, for headers, sidebars and local sites.', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function keywords(): array {
		return array( 'air', 'badge', 'aqi', 'local', 'воздух', 'значка' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function fields(): Schema {
		return new Schema(
			$this->placeField(),
			new Field(
				key: 'label',
				type: Field::STRING,
				default: '',
				label: __( 'Label', 'wp-mkd-air-quality' ),
				control: 'text',
				help: __( 'Shown instead of the station or town name, e.g. "Air in Bitola".', 'wp-mkd-air-quality' ),
			),
			new Field(
				key: 'link',
				type: Field::STRING,
				default: '',
				label: __( 'Link', 'wp-mkd-air-quality' ),
				control: 'text',
				help: __( 'Optional address the badge links to, such as a page with the full station card.', 'wp-mkd-air-quality' ),
				normalize: static fn( mixed $raw ): string => esc_url_raw( trim( (string) $raw ) ),
			),
			new Field(
				key: 'style',
				type: Field::STRING,
				default: 'pill',
				label: __( 'Style', 'wp-mkd-air-quality' ),
				control: 'select',
				choices: array(
					array(
						'value' => 'pill',
						'label' => __( 'Pill', 'wp-mkd-air-quality' ),
					),
					array(
						'value' => 'inline',
						'label' => __( 'Inline text', 'wp-mkd-air-quality' ),
					),
				),
				group: 'display',
			),
			new Field(
				key: 'value',
				type: Field::BOOLEAN,
				default: false,
				label: __( 'Show the main pollutant', 'wp-mkd-air-quality' ),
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
		$ids      = $this->stationIds( $props->string( 'station' ) );
		$snapshot = $this->data->live();
		$station  = $this->worstStation( $ids, $snapshot );
		if ( null === $station ) {
			return array( 'empty' => true );
		}

		$reading  = $snapshot->reading( $station->id );
		$level    = $this->presenter->level( $reading?->aqi() );
		$dominant = $reading?->dominant();
		$place    = $this->placeName( $ids );
		$name     = $this->presenter->station( $station )['name'];

		$title = array();
		if ( $reading && $reading->time ) {
			/* translators: %s: date and time of the reading. */
			$title[] = sprintf( __( 'Updated %s', 'wp-mkd-air-quality' ), $this->presenter->when( $reading->time ) );
		}
		if ( null !== $place ) {
			/* translators: %s: station name. */
			$title[] = sprintf( __( 'Most polluted station: %s', 'wp-mkd-air-quality' ), $name );
		}

		return array(
			'empty'    => false,
			'class'    => 'inline' === $props->string( 'style' ) ? 'mkdaiq-badge--inline' : 'mkdaiq-badge--pill',
			'name'     => $props->string( 'label' ) ?: ( $place ?? $name ),
			'level'    => $level,
			'title'    => implode( ' · ', $title ),
			'link'     => $props->string( 'link' ),
			'dominant' => $dominant && $reading && $props->bool( 'value' ) ? array(
				'label' => $dominant->label(),
				'name'  => $dominant->fullName(),
				'value' => $this->presenter->number( $reading->value( $dominant ), $dominant ),
				'unit'  => $dominant->unit(),
			) : null,
		);
	}
}
