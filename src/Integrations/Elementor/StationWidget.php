<?php
/**
 * Elementor widget: station.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Integrations\Elementor;

/**
 * The station component as an Elementor widget.
 */
final class StationWidget extends Widget {

	/**
	 * {@inheritDoc}
	 */
	protected static function componentName(): string {
		return 'station';
	}

	/**
	 * {@inheritDoc}
	 */
	protected static function iconClass(): string {
		return 'eicon-info-box';
	}
}
