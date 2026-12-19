<?php
/**
 * Component schema.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View;

/**
 * The fields of a component: the single source of truth for every way the
 * component can be placed.
 */
final readonly class Schema {

	/**
	 * Fields keyed by key.
	 *
	 * @var array<string, Field>
	 */
	public array $fields;

	/**
	 * Constructor.
	 *
	 * @param Field ...$fields Fields.
	 */
	public function __construct( Field ...$fields ) {
		$keyed = array();
		foreach ( $fields as $field ) {
			$keyed[ $field->key ] = $field;
		}
		$this->fields = $keyed;
	}

	/**
	 * Turns raw input (any adapter, any version) into valid props.
	 * Unknown keys are dropped; 1.x names are mapped through aliases.
	 *
	 * @param array<array-key, mixed> $raw Raw values.
	 */
	public function props( array $raw ): Props {
		$input = array();
		foreach ( $raw as $key => $value ) {
			$input[ strtolower( (string) $key ) ] = $value;
		}

		$values = array();
		foreach ( $this->fields as $key => $field ) {
			$value = $input[ $key ] ?? null;
			if ( null === $value ) {
				foreach ( $field->aliases as $alias ) {
					if ( array_key_exists( $alias, $input ) ) {
						$value = $input[ $alias ];
						break;
					}
				}
			}
			$values[ $key ] = $field->sanitize( $value );
		}

		return new Props( $values );
	}

	/**
	 * Attributes for block.json.
	 *
	 * @return array<string, array{type: string, default: mixed}>
	 */
	public function blockAttributes(): array {
		$attributes = array();
		foreach ( $this->fields as $key => $field ) {
			$attributes[ $key ] = array(
				'type'    => $field->type,
				'default' => $field->default,
			);
		}
		return $attributes;
	}

	/**
	 * Definition for JavaScript.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function toArray(): array {
		return array_values( array_map( static fn( Field $f ): array => $f->toArray(), $this->fields ) );
	}
}
