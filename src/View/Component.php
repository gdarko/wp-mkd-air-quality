<?php
/**
 * Component contract.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\View;

/**
 * A visual component. Shortcodes, blocks and Elementor widgets are thin
 * adapters around implementations of this interface.
 */
interface Component {

	/**
	 * Machine name: station, map, chart, rank or bulletin.
	 */
	public function name(): string;

	/**
	 * Shortcode tag.
	 */
	public function shortcode(): string;

	/**
	 * Human readable title.
	 */
	public function title(): string;

	/**
	 * One sentence description.
	 */
	public function description(): string;

	/**
	 * Search keywords for the block inserter and Elementor panel.
	 *
	 * @return list<string>
	 */
	public function keywords(): array;

	/**
	 * Fields.
	 */
	public function schema(): Schema;

	/**
	 * Renders the component.
	 *
	 * @param Props                $props   Validated props.
	 * @param array<string, mixed> $context Adapter context: source (shortcode, block, elementor) and wrapper_attributes.
	 */
	public function render( Props $props, array $context = array() ): string;
}
