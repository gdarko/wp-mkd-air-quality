import type { ReactElement } from 'react';

/**
 * Block and screen icons: the plugin's gauge mark and one icon per component.
 */
const LEVELS = [ '#50F0E6', '#50CCAA', '#F0E641', '#FF5050', '#960032', '#7D2181' ];

export function Logo( { size = 24 }: { size?: number } ) {
	const cx = 32;
	const cy = 35;
	const r = 19;
	const point = ( a: number ) => [ cx + r * Math.cos( ( a * Math.PI ) / 180 ), cy + r * Math.sin( ( a * Math.PI ) / 180 ) ];
	return (
		<svg width={ size } height={ size } viewBox="0 0 64 64" aria-hidden="true" focusable="false">
			<rect width="64" height="64" rx="15" fill="#0B3A44" />
			{ LEVELS.map( ( color, i ) => {
				const [ x1, y1 ] = point( 150 + i * 40 + 2.5 );
				const [ x2, y2 ] = point( 150 + ( i + 1 ) * 40 - 2.5 );
				return <path key={ color } d={ `M${ x1 } ${ y1 }A${ r } ${ r } 0 0 1 ${ x2 } ${ y2 }` } stroke={ color } strokeWidth="6" strokeLinecap="round" fill="none" />;
			} ) }
			<g fill="none" stroke="#fff" strokeWidth="3.4" strokeLinecap="round">
				<path d="M20 31h15.5a4.5 4.5 0 1 0-4.5-4.5" />
				<path d="M17 38h25a4.5 4.5 0 1 1-4.5 4.5" />
				<path d="M22 45h9" />
			</g>
		</svg>
	);
}

const stroke = { fill: 'none', stroke: 'currentColor', strokeWidth: 1.6, strokeLinecap: 'round' as const, strokeLinejoin: 'round' as const };

export const ICONS: Record< string, ReactElement > = {
	station: (
		<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
			<path { ...stroke } d="M4 16a8 8 0 0 1 16 0" />
			<path { ...stroke } d="M12 16l4-5" />
			<circle cx="12" cy="16" r="1.6" fill="currentColor" />
		</svg>
	),
	map: (
		<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
			<path { ...stroke } d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2zM9 4v14M15 6v14" />
		</svg>
	),
	chart: (
		<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
			<path { ...stroke } d="M3 20h18M4 16l5-6 4 3 7-8" />
		</svg>
	),
	rank: (
		<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
			<path { ...stroke } d="M4 6h16M4 12h11M4 18h6" />
		</svg>
	),
	badge: (
		<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
			<rect { ...stroke } x="2.5" y="7" width="19" height="10" rx="5" />
			<circle cx="7.5" cy="12" r="2.2" fill="currentColor" />
			<path { ...stroke } d="M12 12h5" />
		</svg>
	),
	'clean-air': (
		<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
			<path { ...stroke } d="M3 19l5.5-8 3.5 5 2.5-3.5L21 19z" />
			<path { ...stroke } d="M3 7h7a2 2 0 1 0-2-2M5 10h9a2 2 0 1 1-2 2" />
		</svg>
	),
	bulletin: (
		<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
			<path { ...stroke } d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5" />
		</svg>
	),
};
