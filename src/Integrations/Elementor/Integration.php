<?php
/**
 * Elementor integration.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Integrations\Elementor;

/**
 * Registers the widgets and their category when Elementor is active.
 */
final class Integration {

	public const CATEGORY = 'mkd-air-quality';

	/**
	 * Registers hooks. Elementor classes are only touched inside its own hooks.
	 */
	public function register(): void {
		add_action( 'elementor/elements/categories_registered', $this->category( ... ) );
		add_action( 'elementor/widgets/register', $this->widgets( ... ) );
	}

	/**
	 * Adds the widget category.
	 *
	 * @param object $manager \Elementor\Elements_Manager.
	 */
	private function category( object $manager ): void {
		if ( method_exists( $manager, 'add_category' ) ) {
			$manager->add_category(
				self::CATEGORY,
				array(
					'title' => __( 'Air Quality', 'wp-mkd-air-quality' ),
					'icon'  => 'eicon-globe',
				)
			);
		}
	}

	/**
	 * Registers the widgets.
	 *
	 * @param object $manager \Elementor\Widgets_Manager.
	 */
	private function widgets( object $manager ): void {
		if ( ! method_exists( $manager, 'register' ) ) {
			return;
		}
		foreach ( array( StationWidget::class, BadgeWidget::class, MapWidget::class, ChartWidget::class, RankWidget::class, CleanAirWidget::class, BulletinWidget::class ) as $class ) {
			$manager->register( new $class() );
		}
	}
}
