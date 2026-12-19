<?php
/**
 * Client of the national air quality portal.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Api;

use DateTimeImmutable;
use MKDAIQ\Domain\Interval;
use MKDAIQ\Domain\Pollutant;

/**
 * Talks to the JSON API behind https://air.moepp.gov.mk, the air quality
 * portal of the Ministry of Environment and Physical Planning. Only public,
 * anonymous endpoints are used and no visitor data is sent.
 */
final class PortalClient {

	public const BASE_URL = 'https://air.moepp.gov.mk/api/data';

	/**
	 * The portal limits history requests to about one month.
	 */
	public const MAX_DAYS_PER_REQUEST = 31;

	/**
	 * Constructor.
	 *
	 * @param string $version Plugin version, for the User-Agent.
	 */
	public function __construct( private readonly string $version ) {}

	/**
	 * All stations.
	 *
	 * @return list<array<string, mixed>>
	 * @throws PortalException When the portal cannot be reached or answers nonsense.
	 */
	public function stations(): array {
		return $this->request( 'GET', '/stations' );
	}

	/**
	 * Latest hourly readings of the given stations, with the portal's index
	 * levels. The portal always returns the latest hour.
	 *
	 * @param list<int> $station_ids Station ids.
	 * @return list<array<string, mixed>>
	 * @throws PortalException When the portal cannot be reached or answers nonsense.
	 */
	public function latest( array $station_ids ): array {
		$today = gmdate( 'Y-m-d' );
		return $this->request(
			'POST',
			'/latest-measures-hour-stations',
			array(
				'StationIds'      => array_map( 'intval', $station_ids ),
				'DateFrom'        => $today,
				'DateTo'          => $today,
				'AggregationType' => 1,
			)
		);
	}

	/**
	 * Measurements of the given stations between two days (inclusive), at an
	 * hourly or daily resolution. Rows identify stations by name and are
	 * labelled with the end of their hour (or the day).
	 *
	 * @param list<int>         $station_ids Station ids.
	 * @param DateTimeImmutable $from        First day.
	 * @param DateTimeImmutable $to          Last day.
	 * @param Interval          $interval    Resolution.
	 * @return list<array<string, mixed>>
	 * @throws PortalException When the portal cannot be reached or answers nonsense.
	 */
	public function measurements( array $station_ids, DateTimeImmutable $from, DateTimeImmutable $to, Interval $interval ): array {
		return $this->request(
			'POST',
			'/measurements-filtered',
			array(
				'StationIds'  => array_map( 'strval', $station_ids ),
				'Parameters'  => array_map( static fn( Pollutant $p ): string => $p->value, Pollutant::cases() ),
				'FromDate'    => $from->format( 'Y-m-d' ),
				'ToDate'      => $to->format( 'Y-m-d' ),
				'Aggregation' => $interval->portalAggregation(),
			)
		);
	}

	/**
	 * Performs a request.
	 *
	 * @param string                    $method HTTP method.
	 * @param string                    $path   Path below the base URL.
	 * @param array<string, mixed>|null $body   JSON body.
	 * @return list<array<string, mixed>>
	 * @throws PortalException When the portal cannot be reached or answers nonsense.
	 */
	private function request( string $method, string $path, ?array $body = null ): array {
		/**
		 * Filters the base URL of the portal API.
		 *
		 * @param string $url Base URL, without a trailing slash.
		 */
		$base = untrailingslashit( (string) apply_filters( 'mkdaiq_portal_base_url', self::BASE_URL ) );

		$args = array(
			'method'     => $method,
			/** This filter is documented in 1.x: seconds to wait for the portal. */
			'timeout'    => (int) apply_filters( 'mkdaiq_timeout', 20 ),
			'user-agent' => 'MKD-Air-Quality/' . $this->version . ' (WordPress plugin; +https://wordpress.org/plugins/wp-mkd-air-quality/)',
			'headers'    => array( 'Accept' => 'application/json' ),
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = (string) wp_json_encode( $body );
		}

		$response = wp_remote_request( $base . $path, $args );
		if ( is_wp_error( $response ) ) {
			throw new PortalException( esc_html( $response->get_error_message() ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code. */
			throw new PortalException( esc_html( sprintf( __( 'The air quality portal answered with HTTP %d.', 'wp-mkd-air-quality' ), $code ) ), (int) $code );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || ! array_is_list( $data ) ) {
			throw new PortalException( esc_html__( 'The air quality portal sent an unexpected response.', 'wp-mkd-air-quality' ) );
		}

		return array_values( array_filter( $data, 'is_array' ) );
	}
}
