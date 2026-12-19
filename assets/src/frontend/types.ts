export interface Level {
	value: number;
	slug: string;
	label: string;
	color: string;
	text: string;
}

export interface PollutantInfo {
	key: string;
	label: string;
	name: string;
	unit: string;
	bands: number[] | null;
	indexed: boolean;
}

export interface StationInfo {
	name: string;
	city: string;
	lat: number;
	lng: number;
	region: number;
}

export interface Config {
	rest: string;
	locale: string;
	number: { decimal: string; thousands: string };
	months: string[];
	weekdays: string[];
	assets: string;
	tiles: { url: string; attribution: string };
	levels: Level[];
	pollutants: Record< string, PollutantInfo >;
	stations: Record< string, StationInfo >;
	i18n: Record< string, string >;
}

export interface ReadingValue {
	value: number;
	level: number | null;
	score: number | null;
}

export interface Reading {
	station: number;
	time: string | null;
	aqi: number | null;
	score: number | null;
	dominant: string | null;
	values: Record< string, ReadingValue >;
}

export interface Snapshot {
	mode: 'live' | 'daily';
	time: string | null;
	readings: Reading[];
}

export interface Series {
	pollutant: string;
	interval: 'hour' | 'day';
	from: string;
	to: string;
	labels: string[];
	datasets: { station: number; values: ( number | null )[] }[];
}

declare global {
	interface Window {
		mkdaiq?: Config;
	}
}
