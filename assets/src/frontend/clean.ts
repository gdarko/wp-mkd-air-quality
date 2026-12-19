/**
 * "Nearest first" for the clean air list: sorts the places by distance from
 * the visitor. The position is used in the browser only and never sent.
 */
import { config, t } from './util';

const EARTH_KM = 6371;

const distance = ( lat1: number, lng1: number, lat2: number, lng2: number ): number => {
	const rad = Math.PI / 180;
	const dLat = ( lat2 - lat1 ) * rad;
	const dLng = ( lng2 - lng1 ) * rad;
	const a = Math.sin( dLat / 2 ) ** 2 + Math.cos( lat1 * rad ) * Math.cos( lat2 * rad ) * Math.sin( dLng / 2 ) ** 2;
	return 2 * EARTH_KM * Math.asin( Math.sqrt( a ) );
};

const km = ( value: number ): string => {
	const rounded = value < 10 ? Math.round( value * 10 ) / 10 : Math.round( value );
	const text = String( rounded ).replace( '.', config().number.decimal );
	return t( 'km' ).replace( '%s', text );
};

export const initClean = ( root: HTMLElement ): void => {
	const button = root.querySelector< HTMLButtonElement >( '[data-mkdaiq-near]' );
	const list = root.querySelector< HTMLOListElement >( '.mkdaiq-places' );
	const status = root.querySelector< HTMLElement >( '.mkdaiq-status' );
	if ( ! button || ! list || ! ( 'geolocation' in navigator ) || ! window.isSecureContext ) {
		return;
	}

	const items = Array.from( list.children ) as HTMLElement[];
	const label = button.querySelector( 'span' );
	const text = label?.textContent ?? '';
	let distances: Map< HTMLElement, number > | null = null;

	const arrange = ( nearest: boolean ): void => {
		const known = distances;
		const sorted = nearest && known ? [ ...items ].sort( ( a, b ) => ( known.get( a ) ?? 0 ) - ( known.get( b ) ?? 0 ) ) : items;
		sorted.forEach( ( item ) => list.appendChild( item ) );
		button.setAttribute( 'aria-pressed', String( nearest ) );
		if ( status ) {
			status.textContent = nearest ? t( 'sortedByDistance' ) : '';
		}
	};

	const busy = ( on: boolean ): void => {
		button.disabled = on;
		if ( label ) {
			label.textContent = on ? t( 'locating' ) : text;
		}
	};

	button.hidden = false;
	button.addEventListener( 'click', () => {
		if ( button.getAttribute( 'aria-pressed' ) === 'true' ) {
			arrange( false );
			return;
		}
		if ( distances ) {
			arrange( true );
			return;
		}
		busy( true );
		navigator.geolocation.getCurrentPosition(
			( position ) => {
				const { latitude, longitude } = position.coords;
				distances = new Map();
				for ( const item of items ) {
					const d = distance( latitude, longitude, Number( item.dataset.lat ), Number( item.dataset.lng ) );
					distances.set( item, d );
					const slot = item.querySelector( '.mkdaiq-place-km' );
					if ( slot ) {
						slot.textContent = km( d );
					}
				}
				busy( false );
				arrange( true );
			},
			() => {
				busy( false );
				if ( status ) {
					status.textContent = t( 'locationFailed' );
				}
			},
			{ maximumAge: 10 * 60 * 1000, timeout: 15000 }
		);
	} );
};
