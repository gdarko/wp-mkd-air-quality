<?php
/**
 * Settings page.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Admin;

use MKDAIQ\Ai\Bulletin;
use MKDAIQ\Settings\Settings;
use MKDAIQ\View\Assets;
use MKDAIQ\View\Registry;

/**
 * Settings → Air Quality: a React app built with WordPress components. It
 * saves through the core settings endpoint and talks to /mkdaiq/v1 for the
 * data status and component previews.
 */
final class SettingsPage {

	public const SLUG   = 'mkd-air-quality';
	public const HANDLE = 'mkdaiq-admin';

	/**
	 * Screen hook suffix.
	 *
	 * @var string
	 */
	private string $hook = '';

	/**
	 * Constructor.
	 *
	 * @param string   $plugin_file Main plugin file.
	 * @param string   $version     Plugin version.
	 * @param Registry $components  Components.
	 * @param Assets   $assets      Frontend assets (for previews).
	 */
	public function __construct(
		private readonly string $plugin_file,
		private readonly string $version,
		private readonly Registry $components,
		private readonly Assets $assets,
	) {}

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'init', $this->registerSetting( ... ) );
		add_action( 'admin_menu', $this->menu( ... ) );
		add_action( 'admin_enqueue_scripts', $this->enqueue( ... ) );
		add_filter( 'plugin_action_links_' . plugin_basename( $this->plugin_file ), $this->actionLinks( ... ) );
	}

	/**
	 * URL of the page.
	 */
	public static function url(): string {
		return admin_url( 'options-general.php?page=' . self::SLUG );
	}

	/**
	 * Registers the option for the REST API.
	 */
	private function registerSetting(): void {
		register_setting(
			'mkdaiq',
			Settings::OPTION,
			array(
				'type'              => 'object',
				'default'           => Settings::defaults(),
				'sanitize_callback' => static fn( $value ): array => Settings::sanitize( is_array( $value ) ? $value : array() ),
				'show_in_rest'      => array(
					'name'   => Settings::OPTION,
					'schema' => Settings::schema(),
				),
			)
		);
	}

	/**
	 * Adds the page.
	 */
	private function menu(): void {
		$this->hook = (string) add_options_page(
			__( 'MKD Air Quality', 'wp-mkd-air-quality' ),
			__( 'Air Quality', 'wp-mkd-air-quality' ),
			'manage_options',
			self::SLUG,
			static function (): void {
				echo '<div class="wrap"><div id="mkdaiq-settings"><p>' . esc_html__( 'Loading…', 'wp-mkd-air-quality' ) . '</p></div></div>';
			}
		);
	}

	/**
	 * Enqueues the app.
	 *
	 * @param string $hook Current screen hook.
	 */
	private function enqueue( string $hook ): void {
		if ( $hook !== $this->hook ) {
			return;
		}

		$dir        = dirname( $this->plugin_file );
		$asset_file = $dir . '/assets/build/admin.asset.php';
		$asset      = is_readable( $asset_file ) ? include $asset_file : array();

		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'assets/build/admin.js', $this->plugin_file ),
			(array) ( $asset['dependencies'] ?? array() ),
			(string) ( $asset['version'] ?? $this->version ),
			true
		);
		wp_enqueue_style( 'wp-components' );
		wp_enqueue_style( self::HANDLE, plugins_url( 'assets/build/style-admin.css', $this->plugin_file ), array( 'wp-components' ), (string) ( $asset['version'] ?? $this->version ) );
		wp_set_script_translations( self::HANDLE, 'wp-mkd-air-quality', $dir . '/languages' );

		// Previews render real components on this screen.
		$this->assets->enqueue();

		wp_add_inline_script(
			self::HANDLE,
			'window.mkdaiqAdmin=' . wp_json_encode(
				array(
					'version'     => $this->version,
					'components'  => $this->components->toArray(),
					'defaults'    => Settings::defaults(),
					'aiAvailable' => Bulletin::aiAvailable(),
					'connectors'  => admin_url( 'options-connectors.php' ),
					'siteLocale'  => determine_locale(),
				),
				JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			) . ';',
			'before'
		);
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param array<string, string> $links Links.
	 * @return array<string, string>
	 */
	private function actionLinks( array $links ): array {
		return array( 'settings' => sprintf( '<a href="%s">%s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'wp-mkd-air-quality' ) ) ) + $links;
	}
}
