<?php
/**
 * Display language.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Support;

use MKDAIQ\Settings\Settings;

/**
 * Decides the language of everything the plugin shows to visitors, and
 * applies the "Language" setting, which can force Macedonian or English
 * regardless of the site language.
 */
final class Locale {

	public const TEXT_DOMAIN = 'wp-mkd-air-quality';

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 * @param string   $languages_dir Absolute path of the bundled languages folder.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly string $languages_dir,
	) {}

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'init', $this->load_translations( ... ), 1 );
	}

	/**
	 * Locale used for visitor-facing output.
	 */
	public function locale(): string {
		$forced = (string) $this->settings->get( 'language' );
		return 'default' === $forced || $this->is_admin_screen() ? determine_locale() : $forced;
	}

	/**
	 * Whether station names and dates should be shown in Macedonian.
	 */
	public function is_macedonian(): bool {
		return str_starts_with( $this->locale(), 'mk' );
	}

	/**
	 * BCP 47 tag for Intl in the browser.
	 */
	public function bcp47(): string {
		return str_replace( '_', '-', $this->locale() );
	}

	/**
	 * Loads translations.
	 *
	 * Language packs from translate.wordpress.org load on their own. This only
	 * steps in when the "Language" setting forces another language than the
	 * site's, or when the site is Macedonian and the language pack is not
	 * installed yet (then the bundled translation is used).
	 */
	private function load_translations(): void {
		$locale = $this->locale();
		$site   = determine_locale();

		if ( 'en_US' === $locale && 'en_US' !== $site ) {
			// Non-reloadable unload: just-in-time loading stays off for this request.
			unload_textdomain( self::TEXT_DOMAIN );
			return;
		}

		if ( 'en_US' === $locale ) {
			return;
		}

		$pack = WP_LANG_DIR . '/plugins/' . self::TEXT_DOMAIN . '-' . $locale . '.mo';
		if ( $locale === $site && is_readable( $pack ) ) {
			return;
		}

		$file = is_readable( $pack ) ? $pack : $this->languages_dir . '/' . self::TEXT_DOMAIN . '-' . $locale . '.mo';
		if ( is_readable( $file ) || is_readable( str_replace( '.mo', '.l10n.php', $file ) ) ) {
			unload_textdomain( self::TEXT_DOMAIN, true );
			// Loaded for the request's locale on purpose: translations are looked
			// up by the current locale, which stays the site's.
			load_textdomain( self::TEXT_DOMAIN, $file );
		}
	}

	/**
	 * Admin screens follow the user's language; the setting is for visitors.
	 */
	private function is_admin_screen(): bool {
		return is_admin() && ! wp_doing_ajax();
	}
}
