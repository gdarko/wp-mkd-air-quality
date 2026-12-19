/**
 * Three bundles, all built by @wordpress/scripts:
 *
 * - frontend: the components' own script (plain TypeScript, no jQuery, no
 *   WordPress script dependencies). Leaflet is split into a chunk that loads
 *   only when a map is on the page.
 * - admin: the settings page (React + WordPress components).
 * - editor: the blocks (React + WordPress components).
 */
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
		frontend: './assets/src/frontend/index.ts',
		admin: './assets/src/admin/index.tsx',
		editor: './assets/src/editor/index.tsx',
	},
	output: {
		...defaultConfig.output,
		path: path.resolve( __dirname, 'assets/build' ),
	},
};
