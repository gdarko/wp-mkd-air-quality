<?php
/**
 * Plugin Name:       MKD Air Quality – Macedonian Air Pollution Map & Index
 * Plugin URI:        https://wordpress.org/plugins/wp-mkd-air-quality/
 * Description:       Live air quality from the Macedonian national monitoring network: station cards, badges, maps, charts, rankings, a clean air finder and AI bulletins as blocks, shortcodes and Elementor widgets.
 * Version:           2.0.1
 * Requires at least: 6.6
 * Requires PHP:      8.2
 * Author:            Darko Gjorgjijoski
 * Author URI:        https://darkog.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-mkd-air-quality
 * Domain Path:       /languages
 *
 * @package MKDAIQ
 */

defined( 'ABSPATH' ) || exit;

if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'MKD Air Quality needs PHP 8.2 or newer. Please ask your host to upgrade PHP.', 'wp-mkd-air-quality' ) . '</p></div>';
		}
	);
	return;
}

// PSR-4 autoloader for the MKDAIQ namespace (no Composer needed at runtime).
spl_autoload_register(
	static function ( $class_name ) {
		if ( 0 !== strpos( $class_name, 'MKDAIQ\\' ) ) {
			return;
		}
		$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, 7 ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( __FILE__, array( MKDAIQ\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( MKDAIQ\Plugin::class, 'deactivate' ) );

MKDAIQ\Plugin::boot( __FILE__ );
