/**
 * The @wordpress/scripts defaults (its PostCSS preset, cssnano in
 * production) plus a specificity boost for the frontend stylesheet only, so
 * the components hold their look under themes with ID-scoped content styles.
 * The admin and editor styles and Leaflet's stylesheet are left as they are.
 */
const preset = require( '@wordpress/postcss-plugins-preset' );
const boost = require( './tools/postcss-boost' );

module.exports = ( { mode } ) => ( {
	plugins: [
		...preset,
		boost( { include: /assets[\\/]src[\\/]frontend[\\/]style\.css$/ } ),
		...( mode === 'production'
			? [ require( 'cssnano' )( { preset: [ 'default', { discardComments: { removeAll: true } } ] } ) ]
			: [] ),
	],
} );
