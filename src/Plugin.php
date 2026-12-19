<?php
/**
 * Composition root.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ;

use MKDAIQ\Admin\SettingsPage;
use MKDAIQ\Admin\SiteHealth;
use MKDAIQ\Ai\Abilities;
use MKDAIQ\Ai\Bulletin;
use MKDAIQ\Api\PortalClient;
use MKDAIQ\Cache\ResponseCache;
use MKDAIQ\Data\AirQuality;
use MKDAIQ\Data\CleanAir;
use MKDAIQ\Data\MeasurementRepository;
use MKDAIQ\Data\Schema;
use MKDAIQ\Data\StationRepository;
use MKDAIQ\Data\Sync;
use MKDAIQ\Integrations\Blocks;
use MKDAIQ\Integrations\Elementor\Integration as Elementor;
use MKDAIQ\Integrations\Shortcodes;
use MKDAIQ\Rest\AdminController;
use MKDAIQ\Rest\PublicController;
use MKDAIQ\Settings\Settings;
use MKDAIQ\Support\Locale;
use MKDAIQ\View\Assets;
use MKDAIQ\View\Components\Badge;
use MKDAIQ\View\Components\BulletinCard;
use MKDAIQ\View\Components\CleanAirList;
use MKDAIQ\View\Components\Chart;
use MKDAIQ\View\Components\Map;
use MKDAIQ\View\Components\Rank;
use MKDAIQ\View\Components\StationCard;
use MKDAIQ\View\Presenter;
use MKDAIQ\View\Registry;
use MKDAIQ\View\Templates;

/**
 * Builds the object graph once and registers every hook.
 */
final class Plugin {

	public const VERSION = '2.0.1';

	/**
	 * The instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Components.
	 *
	 * @var Registry
	 */
	private Registry $components;

	/**
	 * Read model.
	 *
	 * @var AirQuality
	 */
	private AirQuality $data;

	/**
	 * Constructor.
	 *
	 * @param string $file Main plugin file.
	 */
	private function __construct( private readonly string $file ) {
		$dir = dirname( $file );

		$settings     = new Settings();
		$locale       = new Locale( $settings, $dir . '/languages' );
		$stations     = new StationRepository( $dir . '/data/stations.php' );
		$measurements = new MeasurementRepository();
		$cache        = new ResponseCache( (int) $settings->get( 'cache_minutes' ) * MINUTE_IN_SECONDS );
		$sync         = new Sync( new PortalClient( self::VERSION ), $stations, $measurements, $cache, $settings );
		$this->data   = new AirQuality( $stations, $measurements, $sync, $cache );

		$presenter = new Presenter( $locale );
		$templates = new Templates( $dir . '/templates' );
		$assets    = new Assets( $file, self::VERSION, $settings, $locale, $stations );
		$bulletin  = new Bulletin( $this->data, $settings, $locale );
		$clean_air = new CleanAir( $this->data );
		$shared    = array( $this->data, $settings, $presenter, $templates, $assets );

		$this->components = new Registry(
			new StationCard( ...$shared ),
			new Badge( ...$shared ),
			new Map( ...$shared ),
			new Chart( ...$shared ),
			new Rank( ...$shared ),
			new CleanAirList( ...$shared, finder: $clean_air ),
			new BulletinCard( ...$shared, bulletin: $bulletin ),
		);

		$locale->register();
		$sync->register();
		$assets->register();
		$bulletin->register();
		( new Shortcodes( $this->components ) )->register();
		( new Blocks( $this->components, $file ) )->register();
		( new Elementor() )->register();
		( new PublicController( $this->data, $locale ) )->register();
		( new AdminController( $sync, $measurements, $stations, $cache, $this->components ) )->register();
		( new Abilities( $this->data, $locale, $clean_air ) )->register();
		( new SettingsPage( $file, self::VERSION, $this->components, $assets ) )->register();
		( new SiteHealth( $sync ) )->register();

		add_action( 'init', self::upgrade( ... ), 5 );
	}

	/**
	 * Boots the plugin.
	 *
	 * @param string $file Main plugin file.
	 */
	public static function boot( string $file ): self {
		return self::$instance ??= new self( $file );
	}

	/**
	 * The booted instance.
	 *
	 * @throws \LogicException When called before boot().
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			throw new \LogicException( 'MKD Air Quality is not booted.' );
		}
		return self::$instance;
	}

	/**
	 * Components.
	 */
	public function components(): Registry {
		return $this->components;
	}

	/**
	 * Read model.
	 */
	public function data(): AirQuality {
		return $this->data;
	}

	/**
	 * Main plugin file.
	 */
	public function file(): string {
		return $this->file;
	}

	/**
	 * Activation: table, schedule and a month of history in the background.
	 */
	public static function activate(): void {
		self::upgrade();
		Sync::schedule();
	}

	/**
	 * Deactivation: stop the scheduled jobs. Data stays until uninstall.
	 */
	public static function deactivate(): void {
		Sync::unschedule();
	}

	/**
	 * Installs or upgrades the schema of the current site (also after an
	 * update from 1.x, and on each site of a network on first use).
	 */
	public static function upgrade(): void {
		if ( Schema::install() ) {
			Sync::schedule();
			Sync::scheduleBackfill( 31 );
		}
	}
}
