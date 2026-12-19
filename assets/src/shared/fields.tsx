/**
 * Controls generated from a component's field schema. The block sidebar and
 * the shortcode builder on the settings page both use them, so every way of
 * placing a component offers the same options.
 */
import {
	FormTokenField,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import type { FieldDef, Values } from './types';

const REGIONS = [ 'all', 'Skopje', 'Western', 'Eastern' ];

interface Props {
	field: FieldDef;
	value: Values[ string ];
	onChange: ( value: string | number | boolean ) => void;
}

export function FieldControl( { field, value, onChange }: Props ) {
	const current = value ?? field.default;
	const common = { label: field.label, help: field.help, __nextHasNoMarginBottom: true };

	switch ( field.control ) {
		case 'toggle':
			return <ToggleControl { ...common } checked={ Boolean( current ) } onChange={ ( v: boolean ) => onChange( v ) } />;

		case 'number':
			return (
				<RangeControl
					{ ...common }
					value={ Number( current ) }
					min={ field.min ?? 0 }
					max={ field.max ?? 100 }
					allowReset
					resetFallbackValue={ Number( field.default ) }
					onChange={ ( v?: number ) => onChange( v ?? Number( field.default ) ) }
					__next40pxDefaultSize
				/>
			);

		case 'date':
			return (
				<TextControl
					{ ...common }
					type="date"
					value={ String( current ?? '' ) }
					max={ new Date().toISOString().slice( 0, 10 ) }
					onChange={ ( v: string ) => onChange( v ) }
					__next40pxDefaultSize
				/>
			);

		case 'station':
			return (
				<SelectControl
					{ ...common }
					value={ String( current ?? '' ) }
					options={ [ { value: '', label: __( 'Default from the settings', 'wp-mkd-air-quality' ) }, ...( field.choices ?? [] ) ] }
					onChange={ ( v: string ) => onChange( v ) }
					__next40pxDefaultSize
				/>
			);

		case 'stations':
			return <StationsControl field={ field } value={ String( current ?? '' ) } onChange={ onChange } />;

		case 'select':
			return (
				<SelectControl
					{ ...common }
					value={ String( current ?? '' ) }
					options={ field.choices ?? [] }
					onChange={ ( v: string ) => onChange( v ) }
					__next40pxDefaultSize
				/>
			);

		default:
			return <TextControl { ...common } value={ String( current ?? '' ) } onChange={ ( v: string ) => onChange( v ) } __next40pxDefaultSize />;
	}
}

/** Station names as tokens, stored as ids separated by commas. */
function StationsControl( { field, value, onChange }: { field: FieldDef; value: string; onChange: ( v: string ) => void } ) {
	const choices = field.choices ?? [];
	const byId = new Map( choices.map( ( c ) => [ c.value, c.label ] ) );
	const byLabel = new Map( choices.map( ( c ) => [ c.label.toLowerCase(), c.value ] ) );
	const tokens = value
		.split( ',' )
		.map( ( part ) => part.trim() )
		.filter( Boolean )
		.map( ( part ) => byId.get( part ) ?? part );

	return (
		<FormTokenField
			label={ field.label }
			value={ tokens }
			suggestions={ [ ...REGIONS, ...choices.map( ( c ) => c.label ) ] }
			__experimentalExpandOnFocus
			__experimentalShowHowTo={ false }
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			onChange={ ( next ) =>
				onChange(
					next
						.map( ( token ) => ( typeof token === 'string' ? token : token.value ) )
						.map( ( label ) => byLabel.get( label.toLowerCase() ) ?? label )
						.join( ',' )
				)
			}
		/>
	);
}

/** Values that differ from the defaults, for compact shortcodes. */
export function changedValues( fields: FieldDef[], values: Values ): Values {
	const out: Values = {};
	for ( const field of fields ) {
		const v = values[ field.key ];
		if ( v !== undefined && v !== field.default ) {
			out[ field.key ] = v;
		}
	}
	return out;
}

/** The shortcode for a component and values. */
export function shortcode( tag: string, fields: FieldDef[], values: Values ): string {
	const attrs = Object.entries( changedValues( fields, values ) )
		.map( ( [ key, v ] ) => `${ key }="${ typeof v === 'boolean' ? ( v ? '1' : '0' ) : String( v ).replace( /"/g, '' ) }"` )
		.join( ' ' );
	return `[${ tag }${ attrs ? ' ' + attrs : '' }]`;
}
