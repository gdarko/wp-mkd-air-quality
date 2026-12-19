<?php
/**
 * Component registry.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View;

/**
 * The components every adapter (shortcodes, blocks, Elementor, REST
 * preview) exposes.
 */
final class Registry {

	/**
	 * Components keyed by name.
	 *
	 * @var array<string, Component>
	 */
	private array $components = array();

	/**
	 * Constructor.
	 *
	 * @param Component ...$components Components.
	 */
	public function __construct( Component ...$components ) {
		foreach ( $components as $component ) {
			$this->components[ $component->name() ] = $component;
		}
	}

	/**
	 * Every component.
	 *
	 * @return array<string, Component>
	 */
	public function all(): array {
		return $this->components;
	}

	/**
	 * One component.
	 *
	 * @param string $name Name.
	 */
	public function get( string $name ): ?Component {
		return $this->components[ $name ] ?? null;
	}

	/**
	 * Renders a component from raw input.
	 *
	 * @param string                  $name    Component name.
	 * @param array<array-key, mixed> $raw     Raw attributes.
	 * @param array<string, mixed>    $context Adapter context.
	 */
	public function render( string $name, array $raw, array $context = array() ): string {
		$component = $this->get( $name );
		return $component ? $component->render( $component->schema()->props( $raw ), $context ) : '';
	}

	/**
	 * Definitions for JavaScript (block editor, settings page builder).
	 *
	 * @return list<array<string, mixed>>
	 */
	public function toArray(): array {
		$out = array();
		foreach ( $this->components as $component ) {
			$out[] = array(
				'name'        => $component->name(),
				'shortcode'   => $component->shortcode(),
				'title'       => $component->title(),
				'description' => $component->description(),
				'keywords'    => $component->keywords(),
				'fields'      => $component->schema()->toArray(),
			);
		}
		return $out;
	}
}
