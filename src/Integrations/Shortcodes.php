<?php
/**
 * Shortcodes.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Integrations;

use MKDAIQ\View\Registry;

/**
 * [mkdaiq_station], [mkdaiq_map], [mkdaiq_chart], [mkdaiq_rank] and
 * [mkdaiq_bulletin]. The 1.x shortcodes and their attributes keep working.
 */
final class Shortcodes {

	/**
	 * Constructor.
	 *
	 * @param Registry $components Components.
	 */
	public function __construct( private readonly Registry $components ) {}

	/**
	 * Registers the shortcodes.
	 */
	public function register(): void {
		add_action( 'init', $this->addShortcodes( ... ) );
	}

	/**
	 * Adds one shortcode per component.
	 */
	private function addShortcodes(): void {
		foreach ( $this->components->all() as $name => $component ) {
			add_shortcode(
				$component->shortcode(),
				fn( $atts ): string => $this->components->render( $name, is_array( $atts ) ? $atts : array(), array( 'source' => 'shortcode' ) )
			);
		}
	}
}
