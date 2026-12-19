<?php
/**
 * Elementor widget base.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Integrations\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;
use MKDAIQ\Plugin;
use MKDAIQ\View\Component;
use MKDAIQ\View\Field;

/**
 * Builds an Elementor widget from a component: its schema becomes the
 * controls and its render() the output. Elementor creates widgets by class
 * name, so each component has a tiny subclass naming it.
 */
abstract class Widget extends Widget_Base {

	/**
	 * Name of the component.
	 */
	abstract protected static function componentName(): string;

	/**
	 * Elementor icon class.
	 */
	abstract protected static function iconClass(): string;

	/**
	 * The component.
	 *
	 * @throws \LogicException When the component is not registered.
	 */
	protected function component(): Component {
		$component = Plugin::instance()->components()->get( static::componentName() );
		if ( null === $component ) {
			throw new \LogicException( 'Unknown component ' . esc_html( static::componentName() ) );
		}
		return $component;
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_name(): string {
		return 'mkdaiq-' . static::componentName();
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_title(): string {
		return $this->component()->title();
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_icon(): string {
		return static::iconClass();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return list<string>
	 */
	public function get_categories(): array {
		return array( Integration::CATEGORY );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return list<string>
	 */
	public function get_keywords(): array {
		return $this->component()->keywords();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return list<string>
	 */
	public function get_style_depends(): array {
		return array( 'mkdaiq-frontend' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return list<string>
	 */
	public function get_script_depends(): array {
		return array( 'mkdaiq-frontend' );
	}

	/**
	 * The output depends on live data, so Elementor must not cache it.
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Controls from the component schema.
	 */
	protected function register_controls(): void {
		$groups = array(
			'content' => array( __( 'Content', 'wp-mkd-air-quality' ), Controls_Manager::TAB_CONTENT ),
			'display' => array( __( 'Display', 'wp-mkd-air-quality' ), Controls_Manager::TAB_CONTENT ),
		);

		foreach ( $groups as $group => [ $label, $tab ] ) {
			$fields = array_filter( $this->component()->schema()->fields, static fn( Field $f ): bool => $f->group === $group );
			if ( array() === $fields ) {
				continue;
			}
			$this->start_controls_section(
				'mkdaiq_' . $group,
				array(
					'label' => $label,
					'tab'   => $tab,
				)
			);
			foreach ( $fields as $field ) {
				$this->add_control( $field->key, $this->control( $field ) );
			}
			$this->end_controls_section();
		}
	}

	/**
	 * Elementor control of a field.
	 *
	 * @param Field $field Field.
	 * @return array<string, mixed>
	 */
	private function control( Field $field ): array {
		$base = array(
			'label'       => $field->label,
			'description' => $field->help,
		);

		$options = array();
		foreach ( $field->choices() as $choice ) {
			$options[ $choice['value'] ] = $choice['label'];
		}

		return $base + match ( $field->control ) {
			'toggle'   => array(
				'type'    => Controls_Manager::SWITCHER,
				'default' => $field->default ? 'yes' : '',
			),
			'number'   => array(
				'type'    => Controls_Manager::NUMBER,
				'default' => $field->default,
				'min'     => $field->min,
				'max'     => $field->max,
			),
			'date'     => array(
				'type'           => Controls_Manager::DATE_TIME,
				'default'        => '',
				'picker_options' => array( 'enableTime' => false ),
			),
			'station'  => array(
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array( '' => __( 'Default from the settings', 'wp-mkd-air-quality' ) ) + $options,
			),
			'stations' => array(
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'default'     => array(),
				'options'     => $options,
				'description' => 'all' === $field->default
					? __( 'Empty shows every station.', 'wp-mkd-air-quality' )
					: __( 'Empty uses the default station from the settings.', 'wp-mkd-air-quality' ),
			),
			'select'   => array(
				'type'    => Controls_Manager::SELECT,
				'default' => $field->default,
				'options' => $options,
			),
			default    => array(
				'type'    => Controls_Manager::TEXT,
				'default' => $field->default,
			),
		};
	}

	/**
	 * Renders the component.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$raw      = array();
		foreach ( $this->component()->schema()->fields as $key => $field ) {
			$value = $settings[ $key ] ?? null;
			if ( is_array( $value ) ) {
				$value = array() === $value ? null : implode( ',', array_map( 'strval', $value ) );
			}
			if ( 'toggle' === $field->control ) {
				$value = 'yes' === $value;
			}
			if ( 'date' === $field->control && is_string( $value ) ) {
				$value = substr( $value, 0, 10 );
			}
			$raw[ $key ] = $value;
		}

		echo Plugin::instance()->components()->render( static::componentName(), $raw, array( 'source' => 'elementor' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Components escape their templates.
	}
}
