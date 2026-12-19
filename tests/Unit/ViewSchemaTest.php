<?php
declare( strict_types=1 );

namespace MKDAIQ\Tests\Unit;

use MKDAIQ\Domain\Period;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\View\Field;
use MKDAIQ\View\Schema;
use PHPUnit\Framework\TestCase;

final class ViewSchemaTest extends TestCase {

	/** The chart's 1.x-compatible fields, as the component declares them. */
	private function chartSchema(): Schema {
		return new Schema(
			new Field( key: 'stations', type: Field::STRING, default: '', label: 'Stations', control: 'stations', aliases: array( 'station' ) ),
			new Field(
				key: 'pollutant',
				type: Field::STRING,
				default: '',
				label: 'Pollutant',
				control: 'select',
				choices: array(),
				aliases: array( 'unit' ),
				normalize: static fn( mixed $raw ): ?string => '' === trim( (string) $raw ) ? '' : Pollutant::fromInput( (string) $raw )?->value,
			),
			new Field( key: 'period', type: Field::STRING, default: 'week', label: 'Period', control: 'select', aliases: array( 'timemode' ), normalize: static fn( mixed $raw ): ?string => Period::fromInput( (string) $raw )?->value ),
			new Field( key: 'selector', type: Field::BOOLEAN, default: true, label: 'Selector', control: 'toggle', aliases: array( 'stations_selector' ) ),
			new Field( key: 'height', type: Field::INTEGER, default: 320, label: 'Height', control: 'number', min: 160, max: 800 ),
		);
	}

	public function test_legacy_shortcode_attributes_map_to_new_props(): void {
		// [mkdaiq_chart station='Kicevo' stations_selector=0 unit='CO' timemode='Week'] from the 1.x readme.
		$props = $this->chartSchema()->props( array( 'station' => 'Kicevo', 'stations_selector' => '0', 'unit' => 'CO', 'timemode' => 'Week' ) );
		$this->assertSame( 'Kicevo', $props->string( 'stations' ) );
		$this->assertSame( 'CO', $props->string( 'pollutant' ) );
		$this->assertSame( 'week', $props->string( 'period' ) );
		$this->assertFalse( $props->bool( 'selector' ) );
	}

	public function test_new_names_win_and_invalid_values_fall_back(): void {
		$props = $this->chartSchema()->props( array( 'STATIONS' => '1,31', 'station' => 'Kicevo', 'period' => 'decade', 'height' => '5000', 'selector' => 'yes', 'unknown' => 'x' ) );
		$this->assertSame( '1,31', $props->string( 'stations' ) );
		$this->assertSame( 'week', $props->string( 'period' ) );
		$this->assertSame( 800, $props->int( 'height' ) );
		$this->assertTrue( $props->bool( 'selector' ) );
		$this->assertArrayNotHasKey( 'unknown', $props->values );
	}

	public function test_block_attributes_come_from_the_schema(): void {
		$attributes = $this->chartSchema()->blockAttributes();
		$this->assertSame( array( 'type' => 'boolean', 'default' => true ), $attributes['selector'] );
		$this->assertSame( array( 'type' => 'integer', 'default' => 320 ), $attributes['height'] );
	}

	public function test_select_fields_accept_only_their_choices(): void {
		$field = new Field( key: 'order', type: Field::STRING, default: 'desc', label: 'Order', control: 'select', choices: array( array( 'value' => 'desc', 'label' => 'D' ), array( 'value' => 'asc', 'label' => 'A' ) ) );
		$this->assertSame( 'asc', $field->sanitize( 'ASC' ) );
		$this->assertSame( 'desc', $field->sanitize( 'sideways' ) );
	}
}
