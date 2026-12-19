<?php
/**
 * Plugin settings.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Settings;

use MKDAIQ\Domain\Pollutant;

/**
 * Typed access to the `mkdaiq_settings` option. The option name is the one
 * 1.x used, and its only 1.x key ("language") keeps its meaning.
 */
final class Settings {

	public const OPTION = 'mkdaiq_settings';

	public const DEFAULT_TILES       = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
	public const DEFAULT_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

	/**
	 * Loaded values.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $values = null;

	/**
	 * Default values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'language'          => 'default',
			'default_station'   => 1,
			'default_pollutant' => Pollutant::PM10->value,
			'theme'             => 'light',
			'show_attribution'  => true,
			'show_health'       => true,
			'map_height'        => 480,
			'map_tiles'         => self::DEFAULT_TILES,
			'map_attribution'   => self::DEFAULT_ATTRIBUTION,
			'retention_days'    => 90,
			'cache_minutes'     => 10,
			'ai_bulletin'       => false,
		);
	}

	/**
	 * JSON schema of the option, for register_setting() and the REST API.
	 *
	 * @return array<string, mixed>
	 */
	public static function schema(): array {
		return array(
			'type'                 => 'object',
			'additionalProperties' => false,
			'properties'           => array(
				'language'          => array(
					'type' => 'string',
					'enum' => array( 'default', 'mk_MK', 'en_US' ),
				),
				'default_station'   => array(
					'type'    => 'integer',
					'minimum' => 1,
				),
				'default_pollutant' => array(
					'type' => 'string',
					'enum' => array_map( static fn( Pollutant $p ): string => $p->value, Pollutant::cases() ),
				),
				'theme'             => array(
					'type' => 'string',
					'enum' => array( 'light', 'dark', 'auto' ),
				),
				'show_attribution'  => array( 'type' => 'boolean' ),
				'show_health'       => array( 'type' => 'boolean' ),
				'map_height'        => array(
					'type'    => 'integer',
					'minimum' => 200,
					'maximum' => 1200,
				),
				'map_tiles'         => array(
					'type'   => 'string',
					'format' => 'text-field',
				),
				'map_attribution'   => array( 'type' => 'string' ),
				'retention_days'    => array(
					'type'    => 'integer',
					'minimum' => 0,
					'maximum' => 3650,
				),
				'cache_minutes'     => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 120,
				),
				'ai_bulletin'       => array( 'type' => 'boolean' ),
			),
		);
	}

	/**
	 * All values, merged over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		if ( null === $this->values ) {
			$stored       = get_option( self::OPTION, array() );
			$this->values = self::sanitize( is_array( $stored ) ? $stored : array() );
		}
		return $this->values;
	}

	/**
	 * One value.
	 *
	 * @param string $key Setting key.
	 */
	public function get( string $key ): mixed {
		return $this->all()[ $key ] ?? self::defaults()[ $key ] ?? null;
	}

	/**
	 * Forgets loaded values (after an update).
	 */
	public function reset(): void {
		$this->values = null;
	}

	/**
	 * Sanitizes a raw settings array. Unknown keys are dropped, invalid values
	 * fall back to the defaults.
	 *
	 * @param array<string, mixed> $input Raw values.
	 * @return array<string, mixed>
	 */
	public static function sanitize( array $input ): array {
		$defaults = self::defaults();
		$clean    = array();

		$clean['language'] = in_array( $input['language'] ?? null, array( 'default', 'mk_MK', 'en_US' ), true )
			? $input['language'] : $defaults['language'];

		$clean['default_station'] = max( 1, absint( $input['default_station'] ?? $defaults['default_station'] ) );

		$pollutant                  = Pollutant::fromInput( (string) ( $input['default_pollutant'] ?? '' ) );
		$clean['default_pollutant'] = $pollutant ? $pollutant->value : $defaults['default_pollutant'];

		$clean['theme'] = in_array( $input['theme'] ?? null, array( 'light', 'dark', 'auto' ), true )
			? $input['theme'] : $defaults['theme'];

		foreach ( array( 'show_attribution', 'show_health', 'ai_bulletin' ) as $flag ) {
			$clean[ $flag ] = array_key_exists( $flag, $input ) ? (bool) filter_var( $input[ $flag ], FILTER_VALIDATE_BOOLEAN ) : $defaults[ $flag ];
		}

		$clean['map_height']     = min( 1200, max( 200, absint( $input['map_height'] ?? $defaults['map_height'] ) ) );
		$clean['retention_days'] = min( 3650, absint( $input['retention_days'] ?? $defaults['retention_days'] ) );
		$clean['cache_minutes']  = min( 120, max( 1, absint( $input['cache_minutes'] ?? $defaults['cache_minutes'] ) ) );

		$tiles              = trim( (string) ( $input['map_tiles'] ?? '' ) );
		$clean['map_tiles'] = ( '' !== $tiles && str_contains( $tiles, '{z}' ) && preg_match( '#^https://#', $tiles ) )
			? esc_url_raw( $tiles, array( 'https' ) ) : $defaults['map_tiles'];
		// esc_url_raw() encodes the braces of the template.
		$clean['map_tiles'] = str_replace( array( '%7B', '%7D' ), array( '{', '}' ), $clean['map_tiles'] );

		$attribution              = trim( (string) ( $input['map_attribution'] ?? '' ) );
		$clean['map_attribution'] = '' !== $attribution
			? wp_kses( $attribution, array( 'a' => array( 'href' => true ) ) ) : $defaults['map_attribution'];

		return $clean;
	}
}
