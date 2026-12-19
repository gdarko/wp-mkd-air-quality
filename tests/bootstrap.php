<?php
/**
 * Unit tests run without WordPress: the domain and view-schema classes only
 * need a few WordPress functions, stubbed here.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

// phpcs:disable
function __( $text, $domain = 'default' ) { return $text; }
function _x( $text, $context, $domain = 'default' ) { return $text; }
function _n( $single, $plural, $number, $domain = 'default' ) { return 1 === $number ? $single : $plural; }
function sanitize_text_field( $text ) { return trim( strip_tags( (string) $text ) ); }
