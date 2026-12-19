<?php
/**
 * Minimal Elementor stubs for static analysis. Never loaded at runtime.
 *
 * @package MKDAIQ
 */

namespace Elementor;

abstract class Widget_Base {
	/** @param array<string, mixed> $data @param array<string, mixed>|null $args */
	public function __construct( $data = array(), $args = null ) {}
	abstract public function get_name();
	public function get_title() { return ''; }
	public function get_icon() { return ''; }
	/** @return list<string> */
	public function get_categories() { return array(); }
	/** @return list<string> */
	public function get_keywords() { return array(); }
	/** @return list<string> */
	public function get_style_depends() { return array(); }
	/** @return list<string> */
	public function get_script_depends() { return array(); }
	protected function is_dynamic_content(): bool { return false; }
	protected function register_controls() {}
	protected function render() {}
	/** @param array<string, mixed> $args */
	public function start_controls_section( string $id, array $args = array() ): void {}
	public function end_controls_section(): void {}
	/** @param array<string, mixed> $args */
	public function add_control( string $id, array $args, array $options = array() ): bool { return true; }
	/** @return array<string, mixed> */
	public function get_settings_for_display( ?string $key = null ) { return array(); }
}

class Controls_Manager {
	const TAB_CONTENT = 'content';
	const SELECT      = 'select';
	const SELECT2     = 'select2';
	const SWITCHER    = 'switcher';
	const NUMBER      = 'number';
	const TEXT        = 'text';
	const DATE_TIME   = 'date_time';
}
