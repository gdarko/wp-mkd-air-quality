<?php
/**
 * Time helpers.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Support;

use DateTimeImmutable;
use DateTimeZone;

/**
 * The portal reports Macedonian local time (Europe/Skopje), whatever
 * the site's timezone is, so all data dates use this clock.
 */
final class Clock {

	public const TIMEZONE = 'Europe/Skopje';

	/**
	 * Cached timezone.
	 *
	 * @var DateTimeZone|null
	 */
	private static ?DateTimeZone $zone = null;

	/**
	 * The data timezone.
	 */
	public static function zone(): DateTimeZone {
		return self::$zone ??= new DateTimeZone( self::TIMEZONE );
	}

	/**
	 * Current time.
	 */
	public static function now(): DateTimeImmutable {
		return new DateTimeImmutable( 'now', self::zone() );
	}

	/**
	 * Today at midnight.
	 */
	public static function today(): DateTimeImmutable {
		return self::now()->setTime( 0, 0 );
	}

	/**
	 * Parses "today", "yesterday" or Y-m-d. Dates in the future, before the
	 * network's digital records (2005) or unparsable fall back to today.
	 *
	 * @param string|null $input Raw date.
	 */
	public static function date( ?string $input ): DateTimeImmutable {
		$input = strtolower( trim( (string) $input ) );
		if ( '' === $input || 'today' === $input || 'now' === $input ) {
			return self::today();
		}
		if ( 'yesterday' === $input ) {
			return self::today()->modify( '-1 day' );
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $input, self::zone() );
		if ( false === $date || $date->format( 'Y-m-d' ) !== $input ) {
			return self::today();
		}
		if ( $date > self::today() || (int) $date->format( 'Y' ) < 2005 ) {
			return self::today();
		}
		return $date;
	}

	/**
	 * Whether a date is today.
	 *
	 * @param DateTimeImmutable $date Date.
	 */
	public static function isToday( DateTimeImmutable $date ): bool {
		return $date->format( 'Y-m-d' ) === self::today()->format( 'Y-m-d' );
	}

	/**
	 * Parses a portal timestamp ("2026-12-19T01:00:00", "2026-12-19 01:00" or "2026-12-19").
	 *
	 * @param string|null $value Raw timestamp.
	 */
	public static function parse( ?string $value ): ?DateTimeImmutable {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return null;
		}
		foreach ( array( 'Y-m-d\TH:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i', '!Y-m-d' ) as $format ) {
			$parsed = DateTimeImmutable::createFromFormat( $format, $value, self::zone() );
			if ( false !== $parsed ) {
				return $parsed;
			}
		}
		return null;
	}
}
