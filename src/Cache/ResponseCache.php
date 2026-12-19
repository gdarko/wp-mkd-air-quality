<?php
/**
 * Short-lived cache of computed data.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Cache;

use MKDAIQ\Data\Schema;

/**
 * Caches computed responses in transients (so persistent object caches serve
 * them from memory). Keys include a data version that every sync bumps, so a
 * sync invalidates everything at once without deleting anything.
 */
final class ResponseCache {

	public const VERSION_OPTION = 'mkdaiq_data_version';

	/**
	 * Constructor.
	 *
	 * @param int $ttl Lifetime in seconds.
	 */
	public function __construct( private readonly int $ttl ) {}

	/**
	 * Returns the cached value or computes and stores it.
	 *
	 * @template T
	 * @param string        $key      Cache key (any string).
	 * @param callable(): T $callback Computes the value.
	 * @param int|null      $ttl      Lifetime in seconds; defaults to the configured one.
	 * @return T
	 */
	public function remember( string $key, callable $callback, ?int $ttl = null ): mixed {
		$name   = 'mkdaiq_rc_' . md5( $this->version() . '|' . $key );
		$cached = get_transient( $name );
		if ( is_array( $cached ) && array_key_exists( 'v', $cached ) ) {
			return $cached['v'];
		}
		$value = $callback();
		set_transient( $name, array( 'v' => $value ), $ttl ?? $this->ttl );
		return $value;
	}

	/**
	 * Invalidates every cached value.
	 */
	public function bump(): void {
		update_option( self::VERSION_OPTION, (string) microtime( true ), true );
	}

	/**
	 * Invalidates and deletes cached values.
	 */
	public function purge(): void {
		$this->bump();
		Schema::deleteTransients();
	}

	/**
	 * Current data version.
	 */
	private function version(): string {
		return (string) get_option( self::VERSION_OPTION, '0' );
	}
}
