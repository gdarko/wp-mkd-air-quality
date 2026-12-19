import type { Config, Level, PollutantInfo } from './types';

const FALLBACK: Config = {
	rest: '/wp-json/mkdaiq/v1/',
	locale: 'en',
	number: { decimal: '.', thousands: ',' },
	months: [ 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' ],
	weekdays: [ 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ],
	assets: '',
	tiles: { url: '', attribution: '' },
	levels: [],
	pollutants: {},
	stations: {},
	i18n: {},
};

/** Configuration printed by the plugin before this script. */
export const config = (): Config => window.mkdaiq ?? FALLBACK;

export const t = ( key: string ): string => config().i18n[ key ] ?? key;

export const NO_DATA: Level = { value: 0, slug: 'none', label: '', color: '#9AA8AD', text: '#FFFFFF' };

export const level = ( value: number | null | undefined ): Level =>
	( value && config().levels[ value - 1 ] ) || { ...NO_DATA, label: t( 'noData' ) };

export const pollutant = ( key: string ): PollutantInfo =>
	config().pollutants[ key ] ?? { key, label: key, name: key, unit: '', bands: null, indexed: false };

/** Index level of a concentration (upper band bounds are inclusive). */
export const levelFor = ( key: string, value: number | null | undefined ): number | null => {
	const bands = pollutant( key ).bands;
	if ( value === null || value === undefined || ! bands ) {
		return null;
	}
	const i = bands.findIndex( ( upper ) => value <= upper );
	return i === -1 ? 6 : i + 1;
};

/** Concentration for display: no decimals from 100 up, one below, two for CO. */
export const fmt = ( value: number | null | undefined, key = '' ): string => {
	if ( value === null || value === undefined || Number.isNaN( value ) ) {
		return '–';
	}
	const decimals = key === 'CO' ? 2 : value >= 100 ? 0 : 1;
	const [ int, frac ] = value.toFixed( decimals ).split( '.' );
	const { decimal, thousands } = config().number;
	const grouped = int.replace( /\B(?=(\d{3})+(?!\d))/g, thousands );
	return frac ? grouped + decimal + frac : grouped;
};

export interface Stamp {
	y: number;
	m: number;
	d: number;
	h: number;
	i: number;
	weekday: number;
}

/** Parses "Y-m-d" or "Y-m-d H:i" without involving the browser's timezone. */
export const stamp = ( label: string ): Stamp => {
	const [ date, time = '00:00' ] = label.split( ' ' );
	const [ y, m, d ] = date.split( '-' ).map( Number );
	const [ h, i ] = time.split( ':' ).map( Number );
	return { y, m, d, h, i, weekday: new Date( Date.UTC( y, m - 1, d ) ).getUTCDay() };
};

const pad = ( n: number ) => String( n ).padStart( 2, '0' );

export const dayLabel = ( s: Stamp ): string => `${ s.d } ${ config().months[ s.m - 1 ] }`;
export const timeLabel = ( s: Stamp ): string => `${ pad( s.h ) }:${ pad( s.i ) }`;
export const fullLabel = ( s: Stamp, withTime: boolean ): string =>
	`${ config().weekdays[ s.weekday ] } ${ dayLabel( s ) }${ withTime ? ', ' + timeLabel( s ) : '' }`;

export const esc = ( value: unknown ): string =>
	String( value ).replace( /[&<>"']/g, ( c ) => `&#${ c.charCodeAt( 0 ) };` );

/** Creates an element with attributes and text or children. */
export const h = < K extends keyof HTMLElementTagNameMap >(
	tag: K,
	attrs: Record< string, string > = {},
	...children: ( Node | string )[]
): HTMLElementTagNameMap[ K ] => {
	const el = document.createElement( tag );
	for ( const [ name, value ] of Object.entries( attrs ) ) {
		el.setAttribute( name, value );
	}
	el.append( ...children );
	return el;
};

/** Segmented buttons; calls back with the chosen value. */
export const segmented = (
	label: string,
	items: { value: string; label: string }[],
	current: string,
	onChange: ( value: string ) => void
): HTMLElement => {
	const group = h( 'div', { class: 'mkdaiq-seg', role: 'group', 'aria-label': label } );
	const render = ( active: string ) => {
		group.replaceChildren(
			...items.map( ( item ) => {
				const b = h( 'button', { type: 'button', 'aria-pressed': String( item.value === active ) }, item.label );
				b.addEventListener( 'click', () => {
					render( item.value );
					onChange( item.value );
				} );
				return b;
			} )
		);
	};
	render( current );
	return group;
};

/** Reads the JSON a component printed for this script. */
export const readData = < T >( root: HTMLElement ): T | null => {
	const script = root.querySelector( 'script.mkdaiq-data' );
	if ( ! script?.textContent ) {
		return null;
	}
	try {
		return JSON.parse( script.textContent ) as T;
	} catch {
		return null;
	}
};

export const stationName = ( id: number ): string => config().stations[ id ]?.name ?? String( id );
