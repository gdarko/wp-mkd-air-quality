<?php
/**
 * Elementor widget: clean-air.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Integrations\Elementor;

/**
 * The clean-air component as an Elementor widget.
 */
final class CleanAirWidget extends Widget {

	/**
	 * {@inheritDoc}
	 */
	protected static function componentName(): string {
		return 'clean-air';
	}

	/**
	 * {@inheritDoc}
	 */
	protected static function iconClass(): string {
		return 'eicon-map-pin';
	}
}
