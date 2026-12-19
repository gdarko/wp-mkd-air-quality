/**
 * Station map on Leaflet. Loaded on demand: this module and Leaflet form a
 * separate chunk that only pages with a map download.
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import outline from './outline.json';
import type { Reading, Snapshot } from './types';
import { config, fmt, h, level, levelFor, pollutant, segmented, stationName, t, fullLabel, stamp } from './util';

export interface MapData {
	pollutant: string;
	selector: boolean;
	zoom: number;
	stations: number[];
	snapshot: Snapshot;
	choices: string[];
}

const DEFAULT_ZOOM = 8;

export function initMap( root: HTMLElement, data: MapData ): void {
	const stage = root.querySelector< HTMLElement >( '.mkdaiq-stage' );
	if ( ! stage ) {
		return;
	}
	const cfg = config();
	let current = data.pollutant;

	const canvas = h( 'div', { class: 'mkdaiq-canvas', role: 'region', 'aria-label': t( 'map' ) } );
	stage.replaceChildren( canvas );

	if ( data.selector ) {
		const tools = h( 'div', { class: 'mkdaiq-tools' } );
		tools.append(
			segmented(
				t( 'pollutant' ),
				data.choices.map( ( key ) => ( { value: key, label: key === 'aqi' ? t( 'index' ) : pollutant( key ).label } ) ),
				current,
				( value ) => {
					current = value;
					drawMarkers();
					drawLegend();
				}
			)
		);
		root.insertBefore( tools, stage );
	}

	const ring = outline.ring.map( ( point ) => L.latLng( point[ 1 ], point[ 0 ] ) );
	const bounds = L.latLngBounds( ring );

	const map = L.map( canvas, {
		scrollWheelZoom: false,
		zoomSnap: 0.25,
		minZoom: 6,
		maxBounds: bounds.pad( 1.5 ),
	} );

	if ( cfg.tiles.url ) {
		L.tileLayer( cfg.tiles.url, { attribution: cfg.tiles.attribution, maxZoom: 18 } ).addTo( map );
	}

	// Dim everything outside the country, then draw its border.
	const shade = getComputedStyle( root ).getPropertyValue( '--mkdaiq-bg' ).trim() || '#ffffff';
	const world = [ L.latLng( 89, -179 ), L.latLng( 89, 179 ), L.latLng( -89, 179 ), L.latLng( -89, -179 ) ];
	L.polygon( [ world, ring ], { stroke: false, fillColor: shade, fillOpacity: 0.6, interactive: false } ).addTo( map );
	L.polygon( ring, { color: getComputedStyle( root ).getPropertyValue( '--mkdaiq-accent' ).trim() || '#0e5e6f', weight: 2, fill: false, interactive: false } ).addTo( map );

	const fit = () => {
		map.fitBounds( bounds, { padding: [ 16, 16 ] } );
		if ( data.zoom && data.zoom !== DEFAULT_ZOOM ) {
			map.setZoom( data.zoom );
		}
	};
	fit();

	// "Whole country" button under the zoom buttons.
	const Home = L.Control.extend( {
		onAdd: () => {
			const button = h( 'button', { type: 'button', class: 'mkdaiq-home', title: t( 'resetView' ), 'aria-label': t( 'resetView' ) }, '⤢' );
			L.DomEvent.disableClickPropagation( button );
			button.addEventListener( 'click', fit );
			return button;
		},
	} );
	new Home( { position: 'topleft' } ).addTo( map );

	const readings = new Map< number, Reading >( data.snapshot.readings.map( ( r ) => [ r.station, r ] ) );
	const layer = L.layerGroup().addTo( map );

	function drawMarkers(): void {
		layer.clearLayers();
		const items = data.stations
			.filter( ( id ) => cfg.stations[ id ] )
			.map( ( id ) => {
				const reading = readings.get( id );
				const value = current === 'aqi' ? null : reading?.values[ current ];
				const lv = current === 'aqi' ? reading?.aqi ?? null : value?.level ?? levelFor( current, value?.value ) ?? null;
				return { id, reading, value, lv };
			} )
			// Worse levels on top.
			.sort( ( a, b ) => ( a.lv ?? 0 ) - ( b.lv ?? 0 ) );

		for ( const { id, reading, value, lv } of items ) {
			const info = cfg.stations[ id ];
			const lvl = level( lv );
			const text = current === 'aqi' ? '' : fmt( value?.value, current );
			const showText = current !== 'aqi' && value !== undefined;
			const size = showText ? 36 : 22;
			const html = `<span class="mkdaiq-pin${ showText ? ' has-value' : '' }" style="--mkdaiq-c:${ lvl.color };--mkdaiq-t:${ lvl.text }">${ showText ? text.replace( /[<&]/g, '' ) : '' }</span>`;
			const marker = L.marker( [ info.lat, info.lng ], {
				icon: L.divIcon( { className: 'mkdaiq-marker', html, iconSize: [ size, size ], iconAnchor: [ size / 2, size / 2 ], popupAnchor: [ 0, -size / 2 ] } ),
				title: `${ info.name }: ${ lvl.label }`,
				alt: `${ info.name }: ${ lvl.label }`,
				keyboard: true,
				riseOnHover: true,
			} );
			marker.bindPopup( () => popup( id, reading ), { maxWidth: 280, minWidth: 220, className: 'mkdaiq-popup' } );
			marker.addTo( layer );
		}
	}

	function popup( id: number, reading: Reading | undefined ): HTMLElement {
		const info = cfg.stations[ id ];
		const body = h( 'div', { class: 'mkdaiq-pop' }, h( 'h4', {}, stationName( id ) ) );
		const sub = [ info.city, reading?.time ? fullLabel( stamp( reading.time ), data.snapshot.mode === 'live' ) : '' ].filter( Boolean ).join( ' · ' );
		body.append( h( 'p', {}, sub ) );
		if ( ! reading || Object.keys( reading.values ).length === 0 ) {
			body.append( h( 'p', {}, t( 'noData' ) ) );
			return body;
		}
		const lvl = level( reading.aqi );
		body.append( h( 'p', {}, h( 'span', { class: 'mkdaiq-pill', style: `--mkdaiq-lv:${ lvl.color };--mkdaiq-lv-text:${ lvl.text }` }, lvl.label ) ) );
		const table = h( 'table' );
		for ( const [ key, v ] of Object.entries( reading.values ) ) {
			const l = level( v.level ?? levelFor( key, v.value ) );
			table.append(
				h(
					'tr',
					{},
					h( 'td', {}, h( 'span', { class: 'mkdaiq-dot', style: `--mkdaiq-c:${ pollutant( key ).indexed ? l.color : 'transparent' }` } ), pollutant( key ).label ),
					h( 'td', {}, `${ fmt( v.value, key ) } ${ pollutant( key ).unit }` )
				)
			);
		}
		body.append( table );
		return body;
	}

	const legend = new ( L.Control.extend( {
		onAdd: () => h( 'div', { class: 'mkdaiq-legend' } ),
	} ) )( { position: 'bottomleft' } );
	legend.addTo( map );

	function drawLegend(): void {
		const box = legend.getContainer();
		if ( ! box ) {
			return;
		}
		const bands = current === 'aqi' ? null : pollutant( current ).bands;
		if ( current !== 'aqi' && ! bands ) {
			box.replaceChildren( h( 'div', {}, `${ pollutant( current ).label } (${ pollutant( current ).unit })` ) );
			return;
		}
		box.replaceChildren(
			h( 'strong', {}, current === 'aqi' ? t( 'legend' ) : `${ pollutant( current ).label } (${ pollutant( current ).unit })` ),
			...cfg.levels.map( ( l, i ) => {
				const range = bands ? ( i === 0 ? `0–${ bands[ 0 ] }` : i === 5 ? `> ${ bands[ 4 ] }` : `${ bands[ i - 1 ] }–${ bands[ i ] }` ) : '';
				return h( 'div', {}, h( 'i', { style: `--mkdaiq-c:${ l.color }` } ), l.label, range ? h( 'small', {}, ` ${ range }` ) : '' );
			} )
		);
	}

	drawMarkers();
	drawLegend();

	new ResizeObserver( () => map.invalidateSize() ).observe( canvas );
}
