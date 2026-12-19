<?php
/**
 * Elementor widget: bulletin.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Integrations\Elementor;

/**
 * The bulletin component as an Elementor widget.
 */
final class BulletinWidget extends Widget {

	/**
	 * {@inheritDoc}
	 */
	protected static function componentName(): string {
		return 'bulletin';
	}

	/**
	 * {@inheritDoc}
	 */
	protected static function iconClass(): string {
		return 'eicon-text';
	}
}
