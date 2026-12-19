<?php
/**
 * Ranking component.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View\Components;

use MKDAIQ\Domain\Period;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Domain\Reading;
use MKDAIQ\Support\Clock;
use MKDAIQ\View\AbstractComponent;
use MKDAIQ\View\Field;
use MKDAIQ\View\Props;
use MKDAIQ\View\Schema;

/**
 * Stations ranked from the most to the least polluted (or the other way
 * round), by the overall index or by one pollutant.
 */
final class Rank extends AbstractComponent {

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'rank';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Air quality: ranking', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'Stations ranked from the most to the least polluted.', 'wp-mkd-air-quality' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function keywords(): array {
		return array( 'air', 'rank', 'top', 'polluted', 'рангирање', 'воздух' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function fields(): Schema {
		return new Schema(
			$this->pollutantField( 'aqi', true ),
			$this->periodField( Period::Day->value ),
			new Field(
				key: 'type',
				type: Field::STRING,
				default: 'last',
				label: __( 'Value', 'wp-mkd-air-quality' ),
				control: 'select',
				choices: array(
					array(
						'value' => 'last',
						'label' => __( 'Latest value', 'wp-mkd-air-quality' ),
					),
					array(
						'value' => 'average',
						'label' => __( 'Average over the period', 'wp-mkd-air-quality' ),
					),
				),
			),
			$this->stationsField( 'all', array( 'station' ) ),
			$this->dateField(),
			new Field(
				key: 'order',
				type: Field::STRING,
				default: 'desc',
				label: __( 'Order', 'wp-mkd-air-quality' ),
				control: 'select',
				choices: array(
					array(
						'value' => 'desc',
						'label' => __( 'Most polluted first', 'wp-mkd-air-quality' ),
					),
					array(
						'value' => 'asc',
						'label' => __( 'Cleanest first', 'wp-mkd-air-quality' ),
					),
				),
				normalize: static fn( mixed $raw ): ?string => match ( strtolower( trim( (string) $raw ) ) ) {
					'desc', '1', 'true', 'yes' => 'desc',
					'asc', '0', 'false', 'no' => 'asc',
					default => null,
				},
				group: 'display',
			),
			new Field(
				key: 'limit',
				type: Field::INTEGER,
				default: 10,
				label: __( 'Number of stations', 'wp-mkd-air-quality' ),
				control: 'number',
				help: __( '0 shows every station.', 'wp-mkd-air-quality' ),
				min: 0,
				max: 50,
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
		$period  = Period::fromInput( $props->string( 'period' ) ) ?? Period::Day;
		$average = 'average' === $props->string( 'type' );
		$date    = $this->date( $props );
		$key     = $props->string( 'pollutant' );
		$single  = 'aqi' === $key ? null : Pollutant::fromInput( $key );
		$wanted  = array_flip( $this->data->stations()->resolve( $props->string( 'stations' ) ?: 'all' ) );

		$rows = array();
		foreach ( $this->data->aggregate( $period, $date, $average ) as $id => $reading ) {
			$station = $this->data->station( $id );
			if ( null === $station || ( array() !== $wanted && ! isset( $wanted[ $id ] ) ) ) {
				continue;
			}
			$row = $this->row( $reading, $single );
			if ( null === $row ) {
				continue;
			}
			$row['station'] = $this->presenter->station( $station );
			$rows[]         = $row;
		}

		usort( $rows, static fn( array $a, array $b ): int => $b['score'] <=> $a['score'] );
		if ( 'asc' === $props->string( 'order' ) ) {
			$rows = array_reverse( $rows );
		}
		if ( $props->int( 'limit' ) > 0 ) {
			$rows = array_slice( $rows, 0, $props->int( 'limit' ) );
		}

		$max = max( array( 0.0001, ...array_column( $rows, 'score' ) ) );
		foreach ( $rows as $i => $row ) {
			$rows[ $i ]['width'] = round( max( 2, $row['score'] / $max * 100 ), 1 );
		}

		$what = null === $single ? __( 'Air quality index', 'wp-mkd-air-quality' ) : $single->label();
		if ( ! $average && Clock::isToday( $date ) ) {
			$note = __( 'Latest hour', 'wp-mkd-air-quality' );
		} elseif ( $average ) {
			$note = match ( $period ) {
				Period::Day   => __( 'Average over the day', 'wp-mkd-air-quality' ),
				Period::Week  => __( 'Average over the week', 'wp-mkd-air-quality' ),
				Period::Month => __( 'Average over the month', 'wp-mkd-air-quality' ),
			};
		} else {
			$note = __( 'Latest value', 'wp-mkd-air-quality' );
		}

		return array(
			'rows'        => $rows,
			'index'       => null === $single,
			'caption'     => $what,
			'note'        => $note,
			'date'        => $this->presenter->date( $date ),
			'attribution' => $this->attribution(),
		);
	}

	/**
	 * Ranking row of one reading.
	 *
	 * @param Reading        $reading Reading.
	 * @param Pollutant|null $single  Pollutant, or null for the overall index.
	 * @return array<string, mixed>|null
	 */
	private function row( Reading $reading, ?Pollutant $single ): ?array {
		if ( null === $single ) {
			$dominant = $reading->dominant();
			$score    = $reading->aqiScore();
			if ( null === $dominant || null === $score ) {
				return null;
			}
			return array(
				'score'     => $score,
				'value'     => $this->presenter->number( $reading->value( $dominant ), $dominant ),
				'unit'      => $dominant->unit(),
				'pollutant' => $dominant->label(),
				'level'     => $this->presenter->level( $reading->aqi() ),
			);
		}

		$value = $reading->value( $single );
		if ( null === $value ) {
			return null;
		}
		return array(
			'score'     => $value,
			'value'     => $this->presenter->number( $value, $single ),
			'unit'      => $single->unit(),
			'pollutant' => $single->label(),
			'level'     => $this->presenter->level( $reading->level( $single ) ),
		);
	}
}
