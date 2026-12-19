/**
 * Raises every selector of the frontend stylesheet by one ID level, so
 * themes that style post content through an ID (`#content p`, `#main ul li`)
 * cannot override the components, while the components' own cascade keeps
 * its order. `.mkdaiq-source` becomes `.mkdaiq-source:not(#mkdaiq)`: same
 * elements, specificity (1,1,0) instead of (0,1,0).
 */
const BOOST = ':not(#mkdaiq)';

/**
 * Splits a selector list at top-level commas.
 *
 * @param {string} list Selector list.
 * @return {string[]} Selectors.
 */
function split( list ) {
	const parts = [];
	let depth = 0;
	let start = 0;
	for ( let i = 0; i < list.length; i++ ) {
		const c = list[ i ];
		if ( c === '(' || c === '[' ) {
			depth++;
		} else if ( c === ')' || c === ']' ) {
			depth--;
		} else if ( c === ',' && depth === 0 ) {
			parts.push( list.slice( start, i ) );
			start = i + 1;
		}
	}
	parts.push( list.slice( start ) );
	return parts.map( ( s ) => s.trim() ).filter( Boolean );
}

/**
 * Adds the boost to the subject (last compound) of one selector, before a
 * trailing pseudo-element.
 *
 * @param {string} selector Complex selector.
 * @return {string} Boosted selector.
 */
function boost( selector ) {
	let depth = 0;
	let pseudo = -1;
	for ( let i = 0; i < selector.length; i++ ) {
		const c = selector[ i ];
		if ( c === '(' || c === '[' ) {
			depth++;
		} else if ( c === ')' || c === ']' ) {
			depth--;
		} else if ( depth === 0 && /[\s>+~]/.test( c ) ) {
			pseudo = -1;
		} else if ( depth === 0 && c === ':' && selector[ i + 1 ] === ':' && pseudo < 0 ) {
			pseudo = i;
		}
	}
	return pseudo < 0
		? selector + BOOST
		: selector.slice( 0, pseudo ) + BOOST + selector.slice( pseudo );
}

/**
 * PostCSS plugin.
 *
 * @param {{ include: RegExp }} options Files to boost.
 */
module.exports = ( { include } ) => ( {
	postcssPlugin: 'mkdaiq-boost',
	Once( root ) {
		if ( ! include.test( root.source?.input?.file ?? '' ) ) {
			return;
		}
		root.walkRules( ( rule ) => {
			const parent = rule.parent;
			if ( parent?.type === 'atrule' && /keyframes$/i.test( parent.name ) ) {
				return;
			}
			if ( rule.selector.includes( BOOST ) ) {
				return;
			}
			rule.selector = split( rule.selector ).map( boost ).join( ', ' );
		} );
	},
} );
module.exports.postcss = true;
module.exports.boost = boost;
module.exports.split = split;
