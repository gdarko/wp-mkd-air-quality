<?php
/**
 * Validated component props.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View;

/**
 * Values of a component's fields after validation.
 */
final readonly class Props {

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $values Values keyed by field key.
	 */
	public function __construct( public array $values ) {}

	/**
	 * String value.
	 *
	 * @param string $key Field key.
	 */
	public function string( string $key ): string {
		return (string) ( $this->values[ $key ] ?? '' );
	}

	/**
	 * Integer value.
	 *
	 * @param string $key Field key.
	 */
	public function int( string $key ): int {
		return (int) ( $this->values[ $key ] ?? 0 );
	}

	/**
	 * Boolean value.
	 *
	 * @param string $key Field key.
	 */
	public function bool( string $key ): bool {
		return (bool) ( $this->values[ $key ] ?? false );
	}

	/**
	 * Copy with some values replaced.
	 *
	 * @param array<string, mixed> $values Values.
	 */
	public function with( array $values ): self {
		return new self( array_merge( $this->values, $values ) );
	}
}
