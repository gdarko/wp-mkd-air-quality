/**
 * Settings → Air Quality. Built with WordPress components; settings save
 * through the core settings endpoint, status and previews come from
 * /mkdaiq/v1.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	Card,
	CardBody,
	CardHeader,
	ExternalLink,
	Notice,
	RangeControl,
	SelectControl,
	Spinner,
	TabPanel,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useCopyToClipboard } from '@wordpress/compose';
import { createRoot, useEffect, useMemo, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { FieldControl, shortcode } from '../shared/fields';
import { Logo } from '../shared/icons';
import type { ComponentDef, Values } from '../shared/types';
import './style.css';

interface AdminConfig {
	version: string;
	components: ComponentDef[];
	defaults: Settings;
	aiAvailable: boolean;
	connectors: string;
	siteLocale: string;
}

interface Settings {
	language: string;
	default_station: number;
	default_pollutant: string;
	theme: string;
	show_attribution: boolean;
	show_health: boolean;
	map_height: number;
	map_tiles: string;
	map_attribution: string;
	retention_days: number;
	cache_minutes: number;
	ai_bulletin: boolean;
}

interface Status {
	stations: number;
	stations_synced: number;
	rows: number;
	oldest: string | null;
	newest: string | null;
	latest_fetched: number;
	last_run: number;
	last_success: number;
	last_error: string;
	next_sync: number;
	backfill_queued: boolean;
	ai_available: boolean;
	now: number;
	queued?: boolean;
}

declare global {
	interface Window {
		mkdaiqAdmin: AdminConfig;
	}
}

const config = window.mkdaiqAdmin;

/** Options typed as plain strings, so SelectControl accepts any string value. */
const options = ( list: { value: string; label: string }[] ) => list;

const stationChoices = () => config.components.find( ( c ) => c.name === 'station' )?.fields.find( ( f ) => f.key === 'station' )?.choices ?? [];

const ago = ( timestamp: number, now: number ): string => {
	if ( ! timestamp ) {
		return __( 'never', 'wp-mkd-air-quality' );
	}
	const minutes = Math.round( ( now - timestamp ) / 60 );
	if ( minutes < 1 ) {
		return __( 'just now', 'wp-mkd-air-quality' );
	}
	if ( minutes < 120 ) {
		return sprintf(
			/* translators: %d: number of minutes. */
			__( '%d min ago', 'wp-mkd-air-quality' ),
			minutes
		);
	}
	return sprintf(
		/* translators: %d: number of hours. */
		__( '%d h ago', 'wp-mkd-air-quality' ),
		Math.round( minutes / 60 )
	);
};

/* ------------------------------------------------------------------ Settings */

function SettingsTab() {
	const [ values, setValues ] = useState< Settings | null >( null );
	const [ saving, setSaving ] = useState( false );
	const [ notice, setNotice ] = useState< { status: 'success' | 'error'; text: string } | null >( null );

	useEffect( () => {
		apiFetch< Record< string, Settings > >( { path: '/wp/v2/settings' } )
			.then( ( data ) => setValues( { ...config.defaults, ...( data.mkdaiq_settings ?? {} ) } ) )
			.catch( () => setValues( config.defaults ) );
	}, [] );

	if ( ! values ) {
		return <Spinner />;
	}

	const set = < K extends keyof Settings >( key: K, value: Settings[ K ] ) => setValues( { ...values, [ key ]: value } );

	const save = async () => {
		setSaving( true );
		setNotice( null );
		try {
			const data = await apiFetch< Record< string, Settings > >( { path: '/wp/v2/settings', method: 'POST', data: { mkdaiq_settings: values } } );
			setValues( { ...config.defaults, ...data.mkdaiq_settings } );
			setNotice( { status: 'success', text: __( 'Settings saved.', 'wp-mkd-air-quality' ) } );
		} catch ( error ) {
			setNotice( { status: 'error', text: ( error as { message?: string } ).message ?? __( 'The settings could not be saved.', 'wp-mkd-air-quality' ) } );
		} finally {
			setSaving( false );
		}
	};

	return (
		<>
			<div className="mkdaiq-admin__cards">
				<Card>
					<CardHeader>
						<h2>{ __( 'Display', 'wp-mkd-air-quality' ) }</h2>
					</CardHeader>
					<CardBody className="mkdaiq-admin__fields">
						<SelectControl
							label={ __( 'Language for visitors', 'wp-mkd-air-quality' ) }
							help={ __( 'Station names, levels and health advice. Admin screens always follow your own language.', 'wp-mkd-air-quality' ) }
							value={ values.language }
							options={ options( [
								{ value: 'default', label: __( 'Site language', 'wp-mkd-air-quality' ) },
								{ value: 'mk_MK', label: 'Македонски' },
								{ value: 'en_US', label: 'English' },
							] ) }
							onChange={ ( v: string ) => set( 'language', v ) }
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
						<SelectControl
							label={ __( 'Default station', 'wp-mkd-air-quality' ) }
							help={ __( 'Used by components that do not name a station.', 'wp-mkd-air-quality' ) }
							value={ String( values.default_station ) }
							options={ stationChoices() }
							onChange={ ( v: string ) => set( 'default_station', Number( v ) ) }
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
						<SelectControl
							label={ __( 'Default pollutant for charts', 'wp-mkd-air-quality' ) }
							value={ values.default_pollutant }
							options={ [ 'PM10', 'PM25', 'NO2', 'O3', 'SO2', 'CO' ].map( ( key ) => ( { value: key, label: key === 'PM25' ? 'PM2.5' : key.replace( '2', '₂' ).replace( '3', '₃' ) } ) ) }
							onChange={ ( v: string ) => set( 'default_pollutant', v ) }
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
						<SelectControl
							label={ __( 'Colour scheme', 'wp-mkd-air-quality' ) }
							value={ values.theme }
							options={ options( [
								{ value: 'light', label: __( 'Light', 'wp-mkd-air-quality' ) },
								{ value: 'dark', label: __( 'Dark', 'wp-mkd-air-quality' ) },
								{ value: 'auto', label: __( 'Follow the visitor\u2019s device', 'wp-mkd-air-quality' ) },
							] ) }
							onChange={ ( v: string ) => set( 'theme', v ) }
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
						<ToggleControl
							label={ __( 'Show health advice', 'wp-mkd-air-quality' ) }
							help={ __( 'The official advice for the general population and sensitive groups.', 'wp-mkd-air-quality' ) }
							checked={ values.show_health }
							onChange={ ( v: boolean ) => set( 'show_health', v ) }
							__nextHasNoMarginBottom
						/>
						<ToggleControl
							label={ __( 'Credit the data source', 'wp-mkd-air-quality' ) }
							help={ __( 'A small line naming the Ministry of Environment and Physical Planning under each component.', 'wp-mkd-air-quality' ) }
							checked={ values.show_attribution }
							onChange={ ( v: boolean ) => set( 'show_attribution', v ) }
							__nextHasNoMarginBottom
						/>
					</CardBody>
				</Card>

				<Card>
					<CardHeader>
						<h2>{ __( 'Map and data', 'wp-mkd-air-quality' ) }</h2>
					</CardHeader>
					<CardBody className="mkdaiq-admin__fields">
						<RangeControl
							label={ __( 'Map height (px)', 'wp-mkd-air-quality' ) }
							value={ values.map_height }
							min={ 200 }
							max={ 1200 }
							step={ 10 }
							onChange={ ( v?: number ) => set( 'map_height', v ?? 480 ) }
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
						<TextControl
							label={ __( 'Map tiles', 'wp-mkd-air-quality' ) }
							help={ __( 'An https URL template with {z}, {x} and {y}. OpenStreetMap tiles are free for moderate traffic; busy sites should use their own tile provider.', 'wp-mkd-air-quality' ) }
							value={ values.map_tiles }
							onChange={ ( v: string ) => set( 'map_tiles', v ) }
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
						<TextControl
							label={ __( 'Map attribution', 'wp-mkd-air-quality' ) }
							help={ __( 'Required by most tile providers. Links are allowed.', 'wp-mkd-air-quality' ) }
							value={ values.map_attribution }
							onChange={ ( v: string ) => set( 'map_attribution', v ) }
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
						<SelectControl
							label={ __( 'Keep hourly readings', 'wp-mkd-air-quality' ) }
							help={ __( 'Stored in their own table for fast charts. Older dates are still fetched from the portal when someone asks for them.', 'wp-mkd-air-quality' ) }
							value={ String( values.retention_days ) }
							options={ options( [
								{ value: '31', label: __( '1 month', 'wp-mkd-air-quality' ) },
								{ value: '90', label: __( '3 months', 'wp-mkd-air-quality' ) },
								{ value: '365', label: __( '1 year', 'wp-mkd-air-quality' ) },
								{ value: '0', label: __( 'Forever', 'wp-mkd-air-quality' ) },
							] ) }
							onChange={ ( v: string ) => set( 'retention_days', Number( v ) ) }
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
						<ToggleControl
							label={ __( 'Write bulletins with AI', 'wp-mkd-air-quality' ) }
							help={
								config.aiAvailable
									? __( 'The bulletin component is written by the AI provider set up under Settings → Connectors, once an hour, from the measurements only. Without it, a built-in summary is shown.', 'wp-mkd-air-quality' )
									: __( 'AI is not available on this site. The bulletin component shows a built-in summary instead.', 'wp-mkd-air-quality' )
							}
							checked={ values.ai_bulletin }
							disabled={ ! config.aiAvailable }
							onChange={ ( v: boolean ) => set( 'ai_bulletin', v ) }
							__nextHasNoMarginBottom
						/>
						{ config.aiAvailable && <ExternalLink href={ config.connectors }>{ __( 'Manage AI connectors', 'wp-mkd-air-quality' ) }</ExternalLink> }
					</CardBody>
				</Card>
			</div>

			{ notice && (
				<Notice status={ notice.status } onRemove={ () => setNotice( null ) }>
					{ notice.text }
				</Notice>
			) }
			<p>
				<Button variant="primary" isBusy={ saving } disabled={ saving } onClick={ save } __next40pxDefaultSize>
					{ __( 'Save changes', 'wp-mkd-air-quality' ) }
				</Button>
			</p>
		</>
	);
}

/* ------------------------------------------------------------------ Builder */

function BuilderTab() {
	const [ name, setName ] = useState( config.components[ 0 ]?.name ?? 'station' );
	const [ values, setValues ] = useState< Record< string, Values > >( {} );
	const [ html, setHtml ] = useState< string | null >( null );
	const def = config.components.find( ( c ) => c.name === name ) ?? config.components[ 0 ];
	const current = useMemo( () => values[ name ] ?? {}, [ values, name ] );
	const code = shortcode( def.shortcode, def.fields, current );
	const [ copied, setCopied ] = useState( false );
	const copyRef = useCopyToClipboard( code, () => {
		setCopied( true );
		setTimeout( () => setCopied( false ), 1500 );
	} );

	const timer = useRef< number | undefined >( undefined );
	useEffect( () => {
		window.clearTimeout( timer.current );
		timer.current = window.setTimeout( () => {
			apiFetch< { html: string } >( { path: '/mkdaiq/v1/render', method: 'POST', data: { component: name, props: current } } )
				.then( ( r ) => setHtml( r.html ) )
				.catch( () => setHtml( '' ) );
		}, 350 );
		return () => window.clearTimeout( timer.current );
	}, [ name, current ] );

	return (
		<div className="mkdaiq-admin__builder">
			<Card>
				<CardBody className="mkdaiq-admin__fields">
					<SelectControl
						label={ __( 'Component', 'wp-mkd-air-quality' ) }
						value={ name }
						options={ config.components.map( ( c ) => ( { value: c.name, label: c.title } ) ) }
						onChange={ ( v: string ) => setName( v ) }
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
					<p className="description">{ def.description }</p>
					{ def.fields.map( ( field ) => (
						<FieldControl
							key={ `${ name }-${ field.key }` }
							field={ field }
							value={ current[ field.key ] }
							onChange={ ( v ) => setValues( { ...values, [ name ]: { ...current, [ field.key ]: v } } ) }
						/>
					) ) }
				</CardBody>
			</Card>
			<div className="mkdaiq-admin__preview">
				<Card>
					<CardHeader>
						<h2>{ __( 'Shortcode', 'wp-mkd-air-quality' ) }</h2>
					</CardHeader>
					<CardBody>
						<div className="mkdaiq-admin__code">
							<code>{ code }</code>
							<Button variant="secondary" ref={ copyRef as never } __next40pxDefaultSize>
								{ copied ? __( 'Copied', 'wp-mkd-air-quality' ) : __( 'Copy', 'wp-mkd-air-quality' ) }
							</Button>
						</div>
						<p className="description">
							{ sprintf(
								/* translators: 1: block name, 2: widget category. */
								__( 'In the block editor, add the “%1$s” block. In Elementor, find the same widget in the “%2$s” category.', 'wp-mkd-air-quality' ),
								def.title,
								__( 'Air Quality', 'wp-mkd-air-quality' )
							) }
						</p>
					</CardBody>
				</Card>
				<div className="mkdaiq-admin__live">{ html === null ? <Spinner /> : <div dangerouslySetInnerHTML={ { __html: html } } /> }</div>
			</div>
		</div>
	);
}

/* ------------------------------------------------------------------- Status */

function StatusTab() {
	const [ status, setStatus ] = useState< Status | null >( null );
	const [ busy, setBusy ] = useState< string | null >( null );
	const [ error, setError ] = useState< string | null >( null );
	const [ days, setDays ] = useState( '90' );

	const load = () => apiFetch< Status >( { path: '/mkdaiq/v1/status' } ).then( setStatus ).catch( () => setStatus( null ) );
	useEffect( () => {
		load();
	}, [] );

	const run = async ( action: string, data: Record< string, unknown > = {} ) => {
		setBusy( action );
		setError( null );
		try {
			setStatus( await apiFetch< Status >( { path: `/mkdaiq/v1/${ action }`, method: 'POST', data } ) );
		} catch ( e ) {
			setError( ( e as { message?: string } ).message ?? __( 'Something went wrong.', 'wp-mkd-air-quality' ) );
			load();
		} finally {
			setBusy( null );
		}
	};

	if ( ! status ) {
		return <Spinner />;
	}

	const healthy = status.last_success > status.now - 3 * 3600;

	return (
		<div className="mkdaiq-admin__cards">
			<Card>
				<CardHeader>
					<h2>{ __( 'Sync', 'wp-mkd-air-quality' ) }</h2>
				</CardHeader>
				<CardBody>
					<p className={ `mkdaiq-admin__health ${ healthy ? 'is-ok' : 'is-bad' }` }>
						{ healthy
							? sprintf(
									/* translators: %s: relative time, e.g. "4 min ago". */
									__( 'Data is up to date · last sync %s', 'wp-mkd-air-quality' ),
									ago( status.last_success, status.now )
							  )
							: sprintf(
									/* translators: %s: relative time. */
									__( 'Data is not updating · last successful sync %s', 'wp-mkd-air-quality' ),
									ago( status.last_success, status.now )
							  ) }
					</p>
					{ status.last_error && ! healthy && <Notice status="warning" isDismissible={ false }>{ status.last_error }</Notice> }
					{ error && (
						<Notice status="error" onRemove={ () => setError( null ) }>
							{ error }
						</Notice>
					) }
					<dl className="mkdaiq-admin__stats">
						<div>
							<dt>{ __( 'Stations', 'wp-mkd-air-quality' ) }</dt>
							<dd>{ status.stations }</dd>
						</div>
						<div>
							<dt>{ __( 'Stored readings', 'wp-mkd-air-quality' ) }</dt>
							<dd>{ status.rows.toLocaleString() }</dd>
						</div>
						<div>
							<dt>{ __( 'From', 'wp-mkd-air-quality' ) }</dt>
							<dd>{ status.oldest?.slice( 0, 10 ) ?? '–' }</dd>
						</div>
						<div>
							<dt>{ __( 'Latest hour', 'wp-mkd-air-quality' ) }</dt>
							<dd>{ status.newest ?? '–' }</dd>
						</div>
					</dl>
					<div className="mkdaiq-admin__actions">
						<Button variant="primary" isBusy={ busy === 'sync' } disabled={ !! busy } onClick={ () => run( 'sync' ) } __next40pxDefaultSize>
							{ __( 'Sync now', 'wp-mkd-air-quality' ) }
						</Button>
						<Button variant="secondary" isBusy={ busy === 'purge' } disabled={ !! busy } onClick={ () => run( 'purge' ) } __next40pxDefaultSize>
							{ __( 'Clear cache', 'wp-mkd-air-quality' ) }
						</Button>
					</div>
				</CardBody>
			</Card>
			<Card>
				<CardHeader>
					<h2>{ __( 'History', 'wp-mkd-air-quality' ) }</h2>
				</CardHeader>
				<CardBody className="mkdaiq-admin__fields">
					<p>{ __( 'Load past readings so charts and rankings for earlier dates are instant. Up to a month loads right away; longer periods load in the background.', 'wp-mkd-air-quality' ) }</p>
					<SelectControl
						label={ __( 'Days to load', 'wp-mkd-air-quality' ) }
						value={ days }
						options={ [ '31', '90', '365' ].map( ( d ) => ( { value: d, label: d } ) ) }
						onChange={ ( v: string ) => setDays( v ) }
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
					<div className="mkdaiq-admin__actions">
						<Button variant="secondary" isBusy={ busy === 'backfill' } disabled={ !! busy || status.backfill_queued } onClick={ () => run( 'backfill', { days: Number( days ) } ) } __next40pxDefaultSize>
							{ status.backfill_queued ? __( 'Loading in the background…', 'wp-mkd-air-quality' ) : __( 'Load history', 'wp-mkd-air-quality' ) }
						</Button>
					</div>
					<p className="description">
						{ __( 'Source:', 'wp-mkd-air-quality' ) } <ExternalLink href="https://air.moepp.gov.mk/">air.moepp.gov.mk</ExternalLink>
					</p>
				</CardBody>
			</Card>
		</div>
	);
}

/* --------------------------------------------------------------------- App */

function App() {
	return (
		<div className="mkdaiq-admin">
			<header className="mkdaiq-admin__head">
				<Logo size={ 40 } />
				<h1>
					{ __( 'MKD Air Quality', 'wp-mkd-air-quality' ) } <small>{ config.version }</small>
				</h1>
			</header>
			<TabPanel
				className="mkdaiq-admin__tabs"
				tabs={ [
					{ name: 'settings', title: __( 'Settings', 'wp-mkd-air-quality' ) },
					{ name: 'builder', title: __( 'Shortcodes & blocks', 'wp-mkd-air-quality' ) },
					{ name: 'status', title: __( 'Data & status', 'wp-mkd-air-quality' ) },
				] }
			>
				{ ( tab: { name: string } ) => ( tab.name === 'builder' ? <BuilderTab /> : tab.name === 'status' ? <StatusTab /> : <SettingsTab /> ) }
			</TabPanel>
		</div>
	);
}

const mount = document.getElementById( 'mkdaiq-settings' );
if ( mount ) {
	createRoot( mount ).render( <App /> );
}
