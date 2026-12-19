<?php
/**
 * Site Health test.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Admin;

use MKDAIQ\Data\Sync;

/**
 * Tells site owners in Tools → Site Health when air quality data stops
 * updating (blocked outgoing requests, disabled cron, portal outages).
 */
final class SiteHealth {

	/**
	 * Constructor.
	 *
	 * @param Sync $sync Sync.
	 */
	public function __construct( private readonly Sync $sync ) {}

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_filter(
			'site_status_tests',
			function ( array $tests ): array {
				$tests['direct']['mkdaiq_sync'] = array(
					'label' => __( 'Air quality data is up to date', 'wp-mkd-air-quality' ),
					'test'  => $this->test( ... ),
				);
				return $tests;
			}
		);
	}

	/**
	 * Runs the test.
	 *
	 * @return array<string, mixed>
	 */
	private function test(): array {
		$state   = $this->sync->state();
		$success = (int) ( $state['last_success'] ?? 0 );
		$error   = (string) ( $state['last_error'] ?? '' );
		$result  = array(
			'label'       => __( 'Air quality data is up to date', 'wp-mkd-air-quality' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'MKD Air Quality', 'wp-mkd-air-quality' ),
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html__( 'Readings from the national monitoring network are synced every hour.', 'wp-mkd-air-quality' ) . '</p>',
			'actions'     => sprintf( '<p><a href="%s">%s</a></p>', esc_url( SettingsPage::url() ), esc_html__( 'Open the air quality settings', 'wp-mkd-air-quality' ) ),
			'test'        => 'mkdaiq_sync',
		);

		if ( $success < time() - 3 * HOUR_IN_SECONDS ) {
			$result['status'] = 'recommended';
			$result['label']  = __( 'Air quality data is not updating', 'wp-mkd-air-quality' );
			if ( 0 === $success ) {
				$message = __( 'The plugin has not loaded data from the air quality portal yet.', 'wp-mkd-air-quality' );
			} else {
				/* translators: %s: time since the last successful sync, e.g. "3 hours". */
				$message = sprintf( __( 'The last successful sync was %s ago.', 'wp-mkd-air-quality' ), human_time_diff( $success ) );
			}
			$result['description'] = '<p>' . esc_html( $message ) . '</p>';
			if ( '' !== $error ) {
				/* translators: %s: error message. */
				$result['description'] .= '<p>' . esc_html( sprintf( __( 'Last error: %s', 'wp-mkd-air-quality' ), $error ) ) . '</p>';
			}
			if ( ! wp_next_scheduled( Sync::HOOK_HOURLY ) ) {
				Sync::schedule();
			}
		}

		return $result;
	}
}
