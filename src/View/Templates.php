<?php
/**
 * Template loader.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View;

/**
 * Renders PHP templates from templates/, which themes can override by
 * copying them to yourtheme/mkd-air-quality/.
 */
final class Templates {

	/**
	 * Constructor.
	 *
	 * @param string $dir Absolute path of the plugin's templates folder.
	 */
	public function __construct( private readonly string $dir ) {}

	/**
	 * Renders a template.
	 *
	 * @param string               $name Template name without extension, e.g. "station-card".
	 * @param array<string, mixed> $view Data the template reads as $view.
	 */
	public function render( string $name, array $view ): string {
		$name = sanitize_key( $name );
		$file = locate_template( 'mkd-air-quality/' . $name . '.php' );
		if ( '' === $file ) {
			$file = $this->dir . '/' . $name . '.php';
		}

		/**
		 * Filters the template file of a component.
		 *
		 * @param string               $file Absolute path.
		 * @param string               $name Template name.
		 * @param array<string, mixed> $view Template data.
		 */
		$file = (string) apply_filters( 'mkdaiq_template', $file, $name, $view );
		if ( ! is_readable( $file ) ) {
			return '';
		}

		ob_start();
		// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $view is read by the template.
		( static function ( string $__file, array $view ): void {
			include $__file;
		} )( $file, $view );
		return (string) ob_get_clean();
	}
}
