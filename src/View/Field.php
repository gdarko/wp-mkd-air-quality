<?php
/**
 * Component field.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View;

use Closure;

/**
 * One option of a component. The same definition drives the shortcode
 * attribute, the block attribute and sidebar control, and the Elementor
 * control.
 */
final readonly class Field {

	public const STRING  = 'string';
	public const INTEGER = 'integer';
	public const BOOLEAN = 'boolean';

	/**
	 * Constructor.
	 *
	 * @param string                                                 $key       Attribute name (snake_case).
	 * @param string                                                 $type      self::STRING, self::INTEGER or self::BOOLEAN.
	 * @param mixed                                                  $default   Default value.
	 * @param string                                                 $label     Control label.
	 * @param string                                                 $control   select, toggle, number, text, date, station or stations.
	 * @param string                                                 $help      Help text.
	 * @param list<array{value: string, label: string}>|Closure|null $choices Choices, or a closure returning them.
	 * @param list<string>                                           $aliases   Other attribute names accepted (1.x names).
	 * @param int|null                                               $min       Minimum (numbers).
	 * @param int|null                                               $max       Maximum (numbers).
	 * @param Closure|null                                           $normalize Turns a raw value into a valid one, or null for the default.
	 * @param string                                                 $group     Sidebar section: content or display.
	 */
	public function __construct(
		public string $key,
		public string $type,
		public mixed $default,
		public string $label,
		public string $control,
		public string $help = '',
		public array|Closure|null $choices = null,
		public array $aliases = array(),
		public ?int $min = null,
		public ?int $max = null,
		public ?Closure $normalize = null,
		public string $group = 'content',
	) {}

	/**
	 * Resolved choices.
	 *
	 * @return list<array{value: string, label: string}>
	 */
	public function choices(): array {
		$choices = $this->choices instanceof Closure ? ( $this->choices )() : $this->choices;
		return is_array( $choices ) ? array_values( $choices ) : array();
	}

	/**
	 * Converts a raw value (shortcode string, block attribute, Elementor
	 * setting) into a valid value of the field's type.
	 *
	 * @param mixed $raw Raw value.
	 */
	public function sanitize( mixed $raw ): mixed {
		if ( null === $raw ) {
			return $this->default;
		}

		if ( $this->normalize ) {
			$value = ( $this->normalize )( $raw );
			return null === $value ? $this->default : $value;
		}

		switch ( $this->type ) {
			case self::BOOLEAN:
				if ( is_bool( $raw ) ) {
					return $raw;
				}
				$text = strtolower( trim( (string) $raw ) );
				if ( in_array( $text, array( '1', 'true', 'yes', 'on' ), true ) ) {
					return true;
				}
				if ( in_array( $text, array( '0', 'false', 'no', 'off', '' ), true ) ) {
					return false;
				}
				return $this->default;

			case self::INTEGER:
				if ( ! is_numeric( $raw ) ) {
					return $this->default;
				}
				$value = (int) $raw;
				if ( null !== $this->min ) {
					$value = max( $this->min, $value );
				}
				if ( null !== $this->max ) {
					$value = min( $this->max, $value );
				}
				return $value;

			default:
				$text = sanitize_text_field( (string) $raw );
				if ( null !== $this->choices && 'station' !== $this->control && 'stations' !== $this->control ) {
					foreach ( $this->choices() as $choice ) {
						if ( 0 === strcasecmp( $choice['value'], $text ) ) {
							return $choice['value'];
						}
					}
					return $this->default;
				}
				return $text;
		}
	}

	/**
	 * Definition for JavaScript (block sidebar, settings builder).
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return array_filter(
			array(
				'key'     => $this->key,
				'type'    => $this->type,
				'default' => $this->default,
				'label'   => $this->label,
				'control' => $this->control,
				'help'    => $this->help,
				'choices' => null !== $this->choices ? $this->choices() : null,
				'min'     => $this->min,
				'max'     => $this->max,
				'group'   => $this->group,
			),
			static fn( $v ): bool => null !== $v && '' !== $v
		);
	}
}
