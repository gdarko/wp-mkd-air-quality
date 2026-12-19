export interface Choice {
	value: string;
	label: string;
}

export interface FieldDef {
	key: string;
	type: 'string' | 'integer' | 'boolean';
	default: string | number | boolean;
	label: string;
	control: 'select' | 'toggle' | 'number' | 'text' | 'date' | 'station' | 'stations';
	help?: string;
	choices?: Choice[];
	min?: number;
	max?: number;
	group?: 'content' | 'display';
}

export interface ComponentDef {
	name: string;
	shortcode: string;
	title: string;
	description: string;
	keywords: string[];
	fields: FieldDef[];
}

export type Values = Record< string, string | number | boolean | undefined >;
