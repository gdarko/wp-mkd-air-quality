<?php
/**
 * Blocks.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Integrations;

use MKDAIQ\View\Component;
use MKDAIQ\View\Registry;

/**
 * One dynamic block per component. Attributes come from the component
 * schema; the editor script builds the sidebar controls from the same schema
 * and previews the server rendering.
 */
final class Blocks {

	public const CATEGORY = 'mkd-air-quality';
	public const EDITOR   = 'mkdaiq-editor';

	/**
	 * Constructor.
	 *
	 * @param Registry $components  Components.
	 * @param string   $plugin_file Main plugin file.
	 */
	public function __construct(
		private readonly Registry $components,
		private readonly string $plugin_file,
	) {}

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		add_action( 'init', $this->registerBlocks( ... ), 20 );
		add_filter( 'block_categories_all', $this->category( ... ) );
		add_action( 'enqueue_block_editor_assets', $this->editorConfig( ... ) );
	}

	/**
	 * Registers the editor script and the blocks.
	 */
	private function registerBlocks(): void {
		$asset_file = dirname( $this->plugin_file ) . '/assets/build/editor.asset.php';
		$asset      = is_readable( $asset_file ) ? include $asset_file : array();
		wp_register_script(
			self::EDITOR,
			plugins_url( 'assets/build/editor.js', $this->plugin_file ),
			(array) ( $asset['dependencies'] ?? array() ),
			(string) ( $asset['version'] ?? '' ),
			true
		);
		wp_register_style( self::EDITOR, plugins_url( 'assets/build/editor.css', $this->plugin_file ), array(), (string) ( $asset['version'] ?? '' ) );
		wp_set_script_translations( self::EDITOR, 'wp-mkd-air-quality', dirname( $this->plugin_file ) . '/languages' );

		foreach ( $this->components->all() as $name => $component ) {
			register_block_type(
				'mkdaiq/' . $name,
				array(
					'api_version'           => 3,
					'title'                 => $component->title(),
					'description'           => $component->description(),
					'category'              => self::CATEGORY,
					'keywords'              => $component->keywords(),
					'textdomain'            => 'wp-mkd-air-quality',
					'attributes'            => $component->schema()->blockAttributes(),
					'supports'              => array(
						'html'    => false,
						'align'   => array( 'wide', 'full' ),
						'spacing' => array( 'margin' => true ),
					),
					'editor_script_handles' => array( self::EDITOR ),
					'editor_style_handles'  => array( self::EDITOR ),
					'style_handles'         => array( 'mkdaiq-frontend' ),
					'render_callback'       => fn( array $attributes ): string => $this->render( $component, $attributes ),
				)
			);
		}
	}

	/**
	 * Renders a block.
	 *
	 * @param Component            $component  Component.
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private function render( Component $component, array $attributes ): string {
		$html = $component->render( $component->schema()->props( $attributes ), array( 'source' => 'block' ) );
		if ( '' === $html ) {
			return '';
		}
		return sprintf( '<div %s>%s</div>', get_block_wrapper_attributes(), $html );
	}

	/**
	 * Adds the block category.
	 *
	 * @param array<int, array<string, mixed>> $categories Categories.
	 * @return array<int, array<string, mixed>>
	 */
	private function category( array $categories ): array {
		$categories[] = array(
			'slug'  => self::CATEGORY,
			'title' => __( 'Air Quality', 'wp-mkd-air-quality' ),
		);
		return $categories;
	}

	/**
	 * Passes the component schemas to the editor script.
	 */
	private function editorConfig(): void {
		wp_add_inline_script(
			self::EDITOR,
			'window.mkdaiqBlocks=' . wp_json_encode( $this->components->toArray(), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ';',
			'before'
		);
	}
}
