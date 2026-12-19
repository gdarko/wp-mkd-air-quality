<?php
/**
 * Frontend assets.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View;

use MKDAIQ\Data\StationRepository;
use MKDAIQ\Domain\Level;
use MKDAIQ\Domain\Pollutant;
use MKDAIQ\Settings\Settings;
use MKDAIQ\Support\Locale;

/**
 * Registers the plugin's own frontend bundle (plain TypeScript, no jQuery,
 * no WordPress script dependencies) and its stylesheet, and enqueues them
 * only on pages that show a component. The map library loads on demand.
 */
final class Assets {

	public const HANDLE = 'mkdaiq-frontend';

	/**
	 * Whether the configuration has been attached in this request.
	 *
	 * @var bool
	 */
	private bool $configured = false;

	/**
	 * Constructor.
	 *
	 * @param string            $plugin_file Main plugin file.
	 * @param string            $version     Plugin version.
	 * @param Settings          $settings    Settings.
	 * @param Locale            $locale      Display language.
	 * @param StationRepository $stations    Stations.
	 */
	public function __construct(
		private readonly string $plugin_file,
		private readonly string $version,
		private readonly Settings $settings,
		private readonly Locale $locale,
		private readonly StationRepository $stations,
	) {}

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'init', $this->registerHandles( ... ) );
		// Blocks and Elementor widgets preview inside the editor canvas, which needs the bundle too.
		add_action(
			'enqueue_block_assets',
			function (): void {
				if ( is_admin() ) {
					$this->enqueue();
				}
			}
		);
	}

	/**
	 * Registers the script and style handles.
	 */
	public function registerHandles(): void {
		$asset_file = dirname( $this->plugin_file ) . '/assets/build/frontend.asset.php';
		$asset      = is_readable( $asset_file ) ? include $asset_file : array();
		$version    = is_array( $asset ) && isset( $asset['version'] ) ? (string) $asset['version'] : $this->version;

		wp_register_script(
			self::HANDLE,
			plugins_url( 'assets/build/frontend.js', $this->plugin_file ),
			array(),
			$version,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_style( self::HANDLE, plugins_url( 'assets/build/style-frontend.css', $this->plugin_file ), array(), $version );
		wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
	}

	/**
	 * Enqueues the bundle and attaches its configuration once.
	 */
	public function enqueue(): void {
		if ( ! wp_script_is( self::HANDLE, 'registered' ) ) {
			$this->registerHandles();
		}
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );

		if ( ! $this->configured ) {
			$this->configured = true;
			wp_add_inline_script( self::HANDLE, 'window.mkdaiq=' . wp_json_encode( $this->config(), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
		}
	}

	/**
	 * Configuration shared by all components on the page.
	 *
	 * @return array<string, mixed>
	 */
	public function config(): array {
		$mk       = $this->locale->is_macedonian();
		$stations = array();
		foreach ( $this->stations->all() as $station ) {
			$stations[ $station->id ] = array(
				'name'   => $station->name( $mk ),
				'city'   => $station->city( $mk ),
				'lat'    => $station->lat,
				'lng'    => $station->lng,
				'region' => $station->region_id,
			);
		}

		$pollutants = array();
		foreach ( Pollutant::cases() as $pollutant ) {
			$pollutants[ $pollutant->value ] = $pollutant->toArray();
		}

		global $wp_locale;

		return array(
			'rest'       => esc_url_raw( rest_url( 'mkdaiq/v1/' ) ),
			'locale'     => $this->locale->bcp47(),
			'number'     => array(
				'decimal'   => $mk ? ',' : (string) ( $wp_locale->number_format['decimal_point'] ?? '.' ),
				'thousands' => $mk ? '.' : (string) ( $wp_locale->number_format['thousands_sep'] ?? ',' ),
			),
			// Browsers often lack Macedonian date data, so names come from the plugin's translations.
			'months'     => Presenter::months(),
			'weekdays'   => Presenter::weekdays(),
			'assets'     => plugins_url( 'assets/', $this->plugin_file ),
			'tiles'      => array(
				'url'         => (string) $this->settings->get( 'map_tiles' ),
				'attribution' => (string) $this->settings->get( 'map_attribution' ),
			),
			'levels'     => array_map(
				static fn( Level $l ): array => array(
					'value' => $l->value,
					'slug'  => $l->slug(),
					'label' => $l->label(),
					'color' => $l->color(),
					'text'  => $l->textColor(),
				),
				Level::cases()
			),
			'pollutants' => $pollutants,
			'stations'   => (object) $stations,
			'i18n'       => array(
				'index'            => __( 'Index', 'wp-mkd-air-quality' ),
				'noData'           => __( 'No data', 'wp-mkd-air-quality' ),
				'close'            => __( 'Close', 'wp-mkd-air-quality' ),
				'dailyAverage'     => __( 'Daily average', 'wp-mkd-air-quality' ),
				'loading'          => __( 'Loading…', 'wp-mkd-air-quality' ),
				'failed'           => __( 'The data could not be loaded. Please try again later.', 'wp-mkd-air-quality' ),
				'map'              => __( 'Air quality map of the Macedonian monitoring stations', 'wp-mkd-air-quality' ),
				/* translators: 1: pollutant, 2: first date, 3: last date. */
				'chartLabel'       => __( '%1$s from %2$s to %3$s', 'wp-mkd-air-quality' ),
				'resetView'        => __( 'Show the whole country', 'wp-mkd-air-quality' ),
				'station'          => __( 'Station', 'wp-mkd-air-quality' ),
				'pollutant'        => __( 'Pollutant', 'wp-mkd-air-quality' ),
				'period'           => __( 'Period', 'wp-mkd-air-quality' ),
				'legend'           => __( 'Air quality index', 'wp-mkd-air-quality' ),
				'locating'         => __( 'Finding you…', 'wp-mkd-air-quality' ),
				'locationFailed'   => __( 'Your location is not available, so the places stay in their order.', 'wp-mkd-air-quality' ),
				'sortedByDistance' => __( 'Sorted by distance from you. Your location stays in your browser.', 'wp-mkd-air-quality' ),
				/* translators: %s: distance in kilometres. */
				'km'               => __( '%s km', 'wp-mkd-air-quality' ),
			),
		);
	}
}
