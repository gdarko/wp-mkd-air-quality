<?php
/**
 * Public REST endpoints.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Rest;

use MKDAIQ\Data\AirQuality;
use MKDAIQ\Domain\Interval;
use MKDAIQ\Domain\Period;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Domain\Station;
use MKDAIQ\Support\Clock;
use MKDAIQ\Support\Locale;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Read-only data the frontend bundle loads when visitors switch a chart:
 * GET /mkdaiq/v1/stations, /snapshot and /series. Public data, cached.
 */
final class PublicController {

	public const NAMESPACE = 'mkdaiq/v1';

	/**
	 * Constructor.
	 *
	 * @param AirQuality $data   Read model.
	 * @param Locale     $locale Display language.
	 */
	public function __construct(
		private readonly AirQuality $data,
		private readonly Locale $locale,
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
		$date = array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'description'       => __( 'Day as Y-m-d; empty for the latest data.', 'wp-mkd-air-quality' ),
		);

		register_rest_route(
			self::NAMESPACE,
			'/stations',
			array(
				'methods'             => 'GET',
				'callback'            => $this->stations( ... ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/snapshot',
			array(
				'methods'             => 'GET',
				'callback'            => $this->snapshot( ... ),
				'permission_callback' => '__return_true',
				'args'                => array( 'date' => $date ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/series',
			array(
				'methods'             => 'GET',
				'callback'            => $this->series( ... ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'stations'  => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'pollutant' => array(
						'type'    => 'string',
						'default' => Pollutant::PM10->value,
						'enum'    => array_merge(
							array_map( static fn( Pollutant $p ): string => $p->value, Pollutant::cases() ),
							array_map( static fn( Pollutant $p ): string => strtolower( $p->value ), Pollutant::cases() )
						),
					),
					'period'    => array(
						'type'    => 'string',
						'default' => Period::Week->value,
						'enum'    => array_map( static fn( Period $p ): string => $p->value, Period::cases() ),
					),
					'interval'  => array(
						'type'    => 'string',
						'default' => '',
						'enum'    => array( '', 'hour', 'day' ),
					),
					'date'      => $date,
				),
			)
		);
	}

	/**
	 * GET /stations.
	 */
	private function stations(): WP_REST_Response {
		$mk  = $this->locale->is_macedonian();
		$out = array_map(
			static fn( Station $s ): array => array(
				'id'         => $s->id,
				'name'       => $s->name( $mk ),
				'city'       => $s->city( $mk ),
				'code'       => $s->code,
				'region'     => $s->region_id,
				'lat'        => $s->lat,
				'lng'        => $s->lng,
				'active'     => $s->active,
				'pollutants' => $s->pollutants,
			),
			array_values( $this->data->stations()->all() )
		);
		return $this->cached( $out, DAY_IN_SECONDS );
	}

	/**
	 * GET /snapshot.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	private function snapshot( WP_REST_Request $request ): WP_REST_Response {
		$date = Clock::date( (string) $request['date'] );
		return $this->cached( $this->data->snapshot( $date )->toArray(), Clock::isToday( $date ) ? 5 * MINUTE_IN_SECONDS : DAY_IN_SECONDS );
	}

	/**
	 * GET /series.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	private function series( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$ids = array_slice( $this->data->stations()->resolve( (string) $request['stations'] ), 0, 12 );
		if ( array() === $ids ) {
			return new WP_Error( 'mkdaiq_unknown_station', __( 'Unknown station.', 'wp-mkd-air-quality' ), array( 'status' => 400 ) );
		}
		$date   = Clock::date( (string) $request['date'] );
		$series = $this->data->series(
			$ids,
			Pollutant::fromInput( (string) $request['pollutant'] ) ?? Pollutant::PM10,
			Period::fromInput( (string) $request['period'] ) ?? Period::Week,
			$date,
			Interval::fromInput( (string) $request['interval'] )
		);
		return $this->cached( $series->toArray(), Clock::isToday( $date ) ? 5 * MINUTE_IN_SECONDS : DAY_IN_SECONDS );
	}

	/**
	 * Response that browsers and proxies may cache.
	 *
	 * @param mixed $data    Data.
	 * @param int   $max_age Seconds.
	 */
	private function cached( mixed $data, int $max_age ): WP_REST_Response {
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'public, max-age=' . $max_age );
		return $response;
	}
}
