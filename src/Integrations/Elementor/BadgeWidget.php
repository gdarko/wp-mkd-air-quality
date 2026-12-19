<?php
/**
 * Elementor widget: badge.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Integrations\Elementor;

/**
 * The badge component as an Elementor widget.
 */
final class BadgeWidget extends Widget {

	/**
	 * {@inheritDoc}
	 */
	protected static function componentName(): string {
		return 'badge';
	}

	/**
	 * {@inheritDoc}
	 */
	protected static function iconClass(): string {
		return 'eicon-favorite';
	}
}
