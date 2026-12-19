<?php
/**
 * Removes everything the plugin stored: the measurements table, options,
 * transients and scheduled events, on every site of a network.
 *
 * @package MKDAIQ
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
	return;
}

require_once __DIR__ . '/src/Data/Schema.php';
require_once __DIR__ . '/src/Data/Sync.php';

$mkdaiq_cleanup = static function () {
	MKDAIQ\Data\Sync::unschedule();
	MKDAIQ\Data\Schema::uninstall();
};

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $mkdaiq_site ) {
		switch_to_blog( (int) $mkdaiq_site );
		$mkdaiq_cleanup();
		restore_current_blog();
	}
} else {
	$mkdaiq_cleanup();
}
