/**
 * Line chart drawn as SVG: one line per station over the index level bands.
 * With one station, the line takes the colour of the level at each point.
 */
import type { Series } from './types';
import {
	config,
	dayLabel,
	esc,
	fmt,
	fullLabel,
	h,
	level,
	levelFor,
	pollutant,
	segmented,
	stamp,
	stationName,
	t,
	timeLabel,
} from './util';

export interface ChartData {
	series: Series;
	stations: number[];
	period: string;
	interval: string;
	date: string;
	selector: boolean;
	xlabels: boolean;
	bands: boolean;
	height: number;
	periods: { value: string; label: string }[];
}

const PALETTE = [ '#0E7C8C', '#E8590C', '#4C6EF5', '#C2255C', '#2F9E44', '#7048E8', '#F59F00', '#1098AD', '#D6336C', '#5C940D', '#AE3EC9', '#495057' ];
const POLLUTANTS = [ 'PM10', 'PM25', 'NO2', 'O3', 'SO2', 'CO' ];
const NS = 'http://www.w3.org/2000/svg';

export function initChart( root: HTMLElement, data: ChartData ): void {
	const state = {
		series: data.series,
		stations: data.stations,
		pollutant: data.series.pollutant,
		period: data.period,
		hidden: new Set< number >(),
	};

	const plot = root.querySelector< HTMLElement >( '.mkdaiq-plot' );
	if ( ! plot ) {
		return;
	}

	const svg = document.createElementNS( NS, 'svg' );
	svg.setAttribute( 'role', 'img' );
	svg.classList.add( 'mkdaiq-svg' );
	const tip = h( 'div', { class: 'mkdaiq-tip', hidden: '' } );
	plot.replaceChildren( svg, tip );

	const colorOf = ( id: number ) => PALETTE[ state.stations.indexOf( id ) % PALETTE.length ];

	/* ---------------------------------------------------------------- tools */

	const tools = h( 'div', { class: 'mkdaiq-tools' } );
	const chips = h( 'div', { class: 'mkdaiq-chips' } );

	const renderChips = () => {
		if ( state.stations.length < 2 ) {
			chips.replaceChildren();
			return;
		}
		chips.replaceChildren(
			...state.stations.map( ( id ) => {
				const on = ! state.hidden.has( id );
				const b = h( 'button', { type: 'button', 'aria-pressed': String( on ), style: `--mkdaiq-c:${ colorOf( id ) }` }, h( 'i' ), stationName( id ) );
				b.addEventListener( 'click', () => {
					if ( on && state.hidden.size >= state.stations.length - 1 ) {
						return; // Keep at least one line.
					}
					if ( on ) {
						state.hidden.add( id );
					} else {
						state.hidden.delete( id );
					}
					renderChips();
					draw();
				} );
				return b;
			} )
		);
	};

	const load = async () => {
		const params = new URLSearchParams( {
			stations: state.stations.join( ',' ),
			pollutant: state.pollutant,
			period: state.period,
			interval: state.period === data.period ? data.interval : '',
			date: data.date,
		} );
		root.classList.add( 'is-loading' );
		try {
			const url = config().rest + 'series';
			const response = await fetch( url + ( url.includes( '?' ) ? '&' : '?' ) + params.toString(), { credentials: 'same-origin' } );
			if ( ! response.ok ) {
				throw new Error( String( response.status ) );
			}
			state.series = ( await response.json() ) as Series;
			plot.removeAttribute( 'data-error' );
			draw();
		} catch {
			plot.setAttribute( 'data-error', t( 'failed' ) );
		} finally {
			root.classList.remove( 'is-loading' );
		}
	};

	if ( data.selector ) {
		if ( state.stations.length === 1 ) {
			const select = h( 'select', { class: 'mkdaiq-select', 'aria-label': t( 'station' ) } );
			const entries = Object.entries( config().stations ).sort( ( a, b ) => a[ 1 ].name.localeCompare( b[ 1 ].name ) );
			for ( const [ id, info ] of entries ) {
				const option = h( 'option', { value: id }, info.name );
				option.selected = Number( id ) === state.stations[ 0 ];
				select.append( option );
			}
			select.addEventListener( 'change', () => {
				state.stations = [ Number( select.value ) ];
				load();
			} );
			tools.append( select );
		} else {
			tools.append( chips );
		}
		tools.append(
			segmented(
				t( 'pollutant' ),
				POLLUTANTS.map( ( key ) => ( { value: key, label: pollutant( key ).label } ) ),
				state.pollutant,
				( value ) => {
					state.pollutant = value;
					load();
				}
			),
			segmented( t( 'period' ), data.periods, state.period, ( value ) => {
				state.period = value;
				load();
			} )
		);
		root.insertBefore( tools, plot );
	} else if ( state.stations.length > 1 ) {
		tools.append( chips );
		root.insertBefore( tools, plot );
	}
	renderChips();

	/* ----------------------------------------------------------------- draw */

	let geometry: { x: ( i: number ) => number; left: number; right: number; width: number; n: number } | null = null;

	function draw(): void {
		const series = state.series;
		const info = pollutant( series.pollutant );
		const width = Math.max( 280, plot!.clientWidth || 600 );
		const height = data.height || 320;
		const left = 44;
		const right = 12;
		const top = 12;
		const bottom = data.xlabels ? 30 : 10;
		const n = series.labels.length;
		const visible = series.datasets.filter( ( d ) => ! state.hidden.has( d.station ) );
		const single = series.datasets.length === 1;

		const values = visible.flatMap( ( d ) => d.values.filter( ( v ): v is number => v !== null ) );
		const floor = info.bands ? info.bands[ 1 ] : 1;
		const max = Math.max( floor, ...values );
		const step = niceStep( ( max * 1.08 ) / 5 );
		const ceiling = Math.ceil( ( max * 1.08 ) / step ) * step;

		const x = ( i: number ) => left + ( ( width - left - right ) * ( n <= 1 ? 0.5 : i / ( n - 1 ) ) );
		const y = ( v: number ) => top + ( height - top - bottom ) * ( 1 - v / ceiling );
		geometry = { x, left, right, width, n };

		let out = '';

		if ( data.bands && info.bands ) {
			const bounds = [ 0, ...info.bands, Infinity ];
			for ( let l = 1; l <= 6; l++ ) {
				const lo = bounds[ l - 1 ];
				if ( lo >= ceiling ) {
					break;
				}
				const hi = Math.min( bounds[ l ], ceiling );
				out += `<rect x="${ left }" y="${ y( hi ).toFixed( 1 ) }" width="${ width - left - right }" height="${ ( y( lo ) - y( hi ) ).toFixed( 1 ) }" fill="${ level( l ).color }" opacity=".14"/>`;
			}
		}

		for ( let v = 0; v <= ceiling + step / 2; v += step ) {
			out += `<line x1="${ left }" x2="${ width - right }" y1="${ y( v ).toFixed( 1 ) }" y2="${ y( v ).toFixed( 1 ) }" class="mkdaiq-grid"/>`;
			out += `<text x="${ left - 8 }" y="${ ( y( v ) + 4 ).toFixed( 1 ) }" text-anchor="end">${ esc( fmt( v, series.pollutant === 'CO' ? 'CO' : '' ).replace( /[.,]0+$/, '' ) ) }</text>`;
		}

		if ( data.xlabels && n > 0 ) {
			out += xTicks( series, width - left - right )
				.map( ( i ) => {
					// Keep the outermost labels inside the chart.
					const anchor = x( i ) > width - right - 24 ? 'end' : x( i ) < left + 24 ? 'start' : 'middle';
					return `<text x="${ x( i ).toFixed( 1 ) }" y="${ height - 8 }" text-anchor="${ anchor }">${ esc( tickLabel( series, i ) ) }</text>`;
				} )
				.join( '' );
		}

		for ( const dataset of visible ) {
			let path = '';
			for ( let i = 1; i < n; i++ ) {
				const a = dataset.values[ i - 1 ];
				const b = dataset.values[ i ];
				if ( a === null || b === null ) {
					continue;
				}
				const color = single && info.bands ? level( levelFor( series.pollutant, b ) ).color : colorOf( dataset.station );
				path += `<line x1="${ x( i - 1 ).toFixed( 1 ) }" y1="${ y( a ).toFixed( 1 ) }" x2="${ x( i ).toFixed( 1 ) }" y2="${ y( b ).toFixed( 1 ) }" stroke="${ color }"/>`;
			}
			// Isolated points (gaps on both sides) as dots.
			dataset.values.forEach( ( v, i ) => {
				if ( v !== null && ( dataset.values[ i - 1 ] ?? null ) === null && ( dataset.values[ i + 1 ] ?? null ) === null ) {
					const color = single && info.bands ? level( levelFor( series.pollutant, v ) ).color : colorOf( dataset.station );
					path += `<circle cx="${ x( i ).toFixed( 1 ) }" cy="${ y( v ).toFixed( 1 ) }" r="2.5" fill="${ color }"/>`;
				}
			} );
			out += `<g class="mkdaiq-line${ single ? ' is-single' : '' }">${ path }</g>`;
		}

		if ( values.length === 0 ) {
			out += `<text x="${ width / 2 }" y="${ height / 2 }" text-anchor="middle" class="mkdaiq-nodata">${ esc( t( 'noData' ) ) }</text>`;
		}

		out += `<line class="mkdaiq-cross" y1="${ top }" y2="${ height - bottom }" x1="0" x2="0" opacity="0"/>`;

		svg.setAttribute( 'viewBox', `0 0 ${ width } ${ height }` );
		svg.setAttribute( 'height', String( height ) );
		const first = series.labels[ 0 ];
		const last = series.labels[ n - 1 ];
		svg.setAttribute(
			'aria-label',
			first && last ? t( 'chartLabel' ).replace( '%1$s', info.label ).replace( '%2$s', fullLabel( stamp( first ), false ) ).replace( '%3$s', fullLabel( stamp( last ), false ) ) : info.label
		);
		svg.innerHTML = out;
	}

	/* ------------------------------------------------------------- tooltip */

	svg.addEventListener( 'pointermove', ( event ) => {
		if ( ! geometry || geometry.n === 0 ) {
			return;
		}
		const { x, left, right, width, n } = geometry;
		const rect = svg.getBoundingClientRect();
		const px = ( ( event.clientX - rect.left ) * width ) / rect.width;
		const i = Math.max( 0, Math.min( n - 1, Math.round( ( ( px - left ) / ( width - left - right ) ) * ( n - 1 ) ) ) );
		const series = state.series;
		const info = pollutant( series.pollutant );
		const cross = svg.querySelector( '.mkdaiq-cross' );
		cross?.setAttribute( 'x1', String( x( i ) ) );
		cross?.setAttribute( 'x2', String( x( i ) ) );
		cross?.setAttribute( 'opacity', '.5' );

		const when = series.interval === 'hour' ? fullLabel( stamp( series.labels[ i ] ), true ) : `${ fullLabel( stamp( series.labels[ i ] ), false ) } · ${ t( 'dailyAverage' ) }`;
		const rows = series.datasets
			.filter( ( d ) => ! state.hidden.has( d.station ) )
			.map( ( d ) => {
				const v = d.values[ i ];
				const l = levelFor( series.pollutant, v );
				const dot = h( 'span', { class: 'mkdaiq-dot', style: `--mkdaiq-c:${ series.datasets.length === 1 && l ? level( l ).color : colorOf( d.station ) }` } );
				return h( 'div', {}, dot, `${ stationName( d.station ) }: `, h( 'b', {}, fmt( v, series.pollutant ) ), v === null ? '' : ` ${ info.unit }${ l ? ' · ' + level( l ).label : '' }` );
			} );
		tip.replaceChildren( h( 'b', {}, when ), ...rows );
		tip.hidden = false;
		const tx = ( x( i ) * rect.width ) / width;
		const tw = tip.offsetWidth;
		tip.style.left = `${ tx + 14 + tw > rect.width ? Math.max( 4, tx - tw - 14 ) : tx + 14 }px`;
	} );
	svg.addEventListener( 'pointerleave', () => {
		tip.hidden = true;
		svg.querySelector( '.mkdaiq-cross' )?.setAttribute( 'opacity', '0' );
	} );

	draw();
	let lastWidth = plot.clientWidth;
	new ResizeObserver( () => {
		if ( plot.clientWidth !== lastWidth ) {
			lastWidth = plot.clientWidth;
			draw();
		}
	} ).observe( plot );
}

/** 1, 2, 2.5 or 5 times a power of ten. */
function niceStep( raw: number ): number {
	const power = Math.pow( 10, Math.floor( Math.log10( Math.max( raw, 1e-6 ) ) ) );
	const unit = raw / power;
	return ( unit <= 1 ? 1 : unit <= 2 ? 2 : unit <= 2.5 ? 2.5 : unit <= 5 ? 5 : 10 ) * power;
}

/** Indexes of the axis labels, at least 64px apart. */
function xTicks( series: Series, plotWidth: number ): number[] {
	const n = series.labels.length;
	const room = Math.max( 1, Math.floor( plotWidth / 64 ) );
	if ( series.interval === 'day' ) {
		const every = Math.max( 1, Math.ceil( n / room ) );
		return series.labels.map( ( _, i ) => i ).filter( ( i ) => ( n - 1 - i ) % every === 0 );
	}
	const days = n / 24;
	if ( days <= 1.5 ) {
		const every = [ 1, 2, 3, 4, 6, 12 ].find( ( e ) => 24 / e <= room ) ?? 12;
		return series.labels.map( ( l, i ) => ( stamp( l ).h % every === 0 ? i : -1 ) ).filter( ( i ) => i >= 0 );
	}
	const everyDays = Math.max( 1, Math.ceil( days / room ) );
	return series.labels
		.map( ( l, i ) => ( { s: stamp( l ), i } ) )
		.filter( ( { s } ) => s.h === 0 )
		.filter( ( _, k ) => k % everyDays === 0 )
		.map( ( { i } ) => i );
}

function tickLabel( series: Series, i: number ): string {
	const s = stamp( series.labels[ i ] );
	if ( series.interval === 'day' ) {
		return dayLabel( s );
	}
	if ( series.labels.length <= 36 ) {
		return timeLabel( s );
	}
	// Midnight closes the previous day: label the day that starts.
	return dayLabel( s );
}
