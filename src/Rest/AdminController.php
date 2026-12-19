<?php
/**
 * Admin REST endpoints.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Rest;

use MKDAIQ\Ai\Bulletin;
use MKDAIQ\Cache\ResponseCache;
use MKDAIQ\Data\MeasurementRepository;
use MKDAIQ\Data\StationRepository;
use MKDAIQ\Data\Sync;
use MKDAIQ\View\Registry;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Endpoints of the settings page: data status, manual sync, backfill, cache
 * purge and component previews.
 */
final class AdminController {

	/**
	 * Constructor.
	 *
	 * @param Sync                  $sync         Sync.
	 * @param MeasurementRepository $measurements Measurements.
	 * @param StationRepository     $stations     Stations.
	 * @param ResponseCache         $cache        Response cache.
	 * @param Registry              $components   Components.
	 */
	public function __construct(
		private readonly Sync $sync,
		private readonly MeasurementRepository $measurements,
		private readonly StationRepository $stations,
		private readonly ResponseCache $cache,
		private readonly Registry $components,
	) {}

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'rest_api_init', $this->routes( ... ) );
	}

	/**
	 * Registers the routes.
	 */
	private function routes(): void {
		$admin = static fn(): bool => current_user_can( 'manage_options' );

		register_rest_route(
			PublicController::NAMESPACE,
			'/status',
			array(
				'methods'             => 'GET',
				'callback'            => fn(): WP_REST_Response => new WP_REST_Response( $this->status() ),
				'permission_callback' => $admin,
			)
		);
		register_rest_route(
			PublicController::NAMESPACE,
			'/sync',
			array(
				'methods'             => 'POST',
				'callback'            => $this->syncNow( ... ),
				'permission_callback' => $admin,
			)
		);
		register_rest_route(
			PublicController::NAMESPACE,
			'/backfill',
			array(
				'methods'             => 'POST',
				'callback'            => $this->backfill( ... ),
				'permission_callback' => $admin,
				'args'                => array(
					'days' => array(
						'type'    => 'integer',
						'default' => 90,
						'minimum' => 1,
						'maximum' => 3650,
					),
				),
			)
		);
		register_rest_route(
			PublicController::NAMESPACE,
			'/purge',
			array(
				'methods'             => 'POST',
				'callback'            => function (): WP_REST_Response {
					$this->cache->purge();
					return new WP_REST_Response( $this->status() );
				},
				'permission_callback' => $admin,
			)
		);
		register_rest_route(
			PublicController::NAMESPACE,
			'/render',
			array(
				'methods'             => 'POST',
				'callback'            => $this->render( ... ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_posts' ),
				'args'                => array(
					'component' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array_keys( $this->components->all() ),
					),
					'props'     => array(
						'type'    => 'object',
						'default' => array(),
					),
				),
			)
		);
	}

	/**
	 * Data status.
	 *
	 * @return array<string, mixed>
	 */
	private function status(): array {
		$state    = $this->sync->state();
		$coverage = $this->measurements->coverage();
		$latest   = $this->sync->latest();

		return array(
			'stations'        => count( $this->stations->all() ),
			'stations_synced' => $this->stations->fetchedAt(),
			'rows'            => $coverage['rows'],
			'oldest'          => $coverage['oldest']?->format( 'Y-m-d H:i' ),
			'newest'          => $coverage['newest']?->format( 'Y-m-d H:i' ),
			'latest_fetched'  => $latest['fetched_at'],
			'last_run'        => (int) ( $state['last_run'] ?? 0 ),
			'last_success'    => (int) ( $state['last_success'] ?? 0 ),
			'last_error'      => (string) ( $state['last_error'] ?? '' ),
			'next_sync'       => (int) wp_next_scheduled( Sync::HOOK_HOURLY ),
			'backfill_queued' => Sync::backfillQueued(),
			'ai_available'    => Bulletin::aiAvailable(),
			'now'             => time(),
		);
	}

	/**
	 * POST /sync.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	private function syncNow(): WP_REST_Response|WP_Error {
		if ( ! $this->sync->hourly() ) {
			$status = $this->status();
			return new WP_Error(
				'mkdaiq_sync_failed',
				'' !== $status['last_error'] ? $status['last_error'] : __( 'Another sync is running. Try again in a minute.', 'wp-mkd-air-quality' ),
				array( 'status' => 502 )
			);
		}
		return new WP_REST_Response( $this->status() );
	}

	/**
	 * POST /backfill: loads up to a month right away, longer ranges in the background.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	private function backfill( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$days = (int) $request['days'];
		if ( $days > 31 ) {
			Sync::scheduleBackfill( $days );
			spawn_cron();
			return new WP_REST_Response( $this->status() + array( 'queued' => true ) );
		}
		if ( ! $this->sync->backfill( $days ) ) {
			return new WP_Error( 'mkdaiq_backfill_failed', (string) ( $this->sync->state()['last_error'] ?? '' ), array( 'status' => 502 ) );
		}
		return new WP_REST_Response( $this->status() );
	}

	/**
	 * POST /render: HTML of a component, for the shortcode builder preview.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	private function render( WP_REST_Request $request ): WP_REST_Response {
		$props = $request['props'];
		return new WP_REST_Response(
			array(
				'html' => $this->components->render( (string) $request['component'], is_array( $props ) ? $props : array(), array( 'source' => 'preview' ) ),
			)
		);
	}
}
