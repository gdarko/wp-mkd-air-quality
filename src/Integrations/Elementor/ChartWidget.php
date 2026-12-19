<?php
/**
 * Elementor widget: chart.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Integrations\Elementor;

/**
 * The chart component as an Elementor widget.
 */
final class ChartWidget extends Widget {

	/**
	 * {@inheritDoc}
	 */
	protected static function componentName(): string {
		return 'chart';
	}

	/**
	 * {@inheritDoc}
	 */
	protected static function iconClass(): string {
		return 'eicon-skill-bar';
	}
}
