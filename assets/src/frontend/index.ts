/**
 * MKD Air Quality frontend. Plain TypeScript, no dependencies: finds the
 * components on the page and brings charts, maps and the clean air list to
 * life. Station cards, badges, rankings and bulletins are complete HTML from
 * the server and need nothing.
 * Leaflet is loaded only when a map is present.
 */
import './style.css';
import { initChart } from './chart';
import { initClean } from './clean';
import type { ChartData } from './chart';
import type { MapData } from './map';
import { readData, t } from './util';

const fail = ( root: HTMLElement ) => {
	root.querySelector( '.mkdaiq-stage, .mkdaiq-plot' )?.setAttribute( 'data-error', t( 'failed' ) );
};

const init = (): void => {
	document.querySelectorAll< HTMLElement >( [ 'chart', 'map', 'clean-air' ].map( ( name ) => `[data-mkdaiq="${ name }"]:not([data-mkdaiq-ready])` ).join( ',' ) ).forEach( ( root ) => {
		root.dataset.mkdaiqReady = '1';
		if ( root.dataset.mkdaiq === 'clean-air' ) {
			initClean( root );
			return;
		}
		if ( root.dataset.mkdaiq === 'chart' ) {
			const data = readData< ChartData >( root );
			if ( data ) {
				initChart( root, data );
			}
			return;
		}
		const data = readData< MapData >( root );
		if ( data ) {
			import( /* webpackChunkName: "map" */ './map' )
				.then( ( module ) => module.initMap( root, data ) )
				.catch( () => fail( root ) );
		}
	} );
};

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', init );
} else {
	init();
}

// Components added later: block editor previews, Elementor, page builders, AJAX.
let queued = false;
new MutationObserver( ( mutations ) => {
	if ( queued || ! mutations.some( ( m ) => m.addedNodes.length > 0 ) ) {
		return;
	}
	queued = true;
	requestAnimationFrame( () => {
		queued = false;
		init();
	} );
} ).observe( document.documentElement, { childList: true, subtree: true } );
