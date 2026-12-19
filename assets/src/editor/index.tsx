/**
 * Blocks: one per component, registered on the server with attributes from
 * the component schema. The sidebar controls come from the same schema and
 * the preview is the server rendering, so blocks, shortcodes and Elementor
 * widgets always match.
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { PanelBody } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';
import { FieldControl } from '../shared/fields';
import { ICONS } from '../shared/icons';
import type { ComponentDef, Values } from '../shared/types';
import './editor.css';

declare global {
	interface Window {
		mkdaiqBlocks?: ComponentDef[];
	}
}

for ( const def of window.mkdaiqBlocks ?? [] ) {
	const groups: [ string, string ][] = [
		[ 'content', __( 'Content', 'wp-mkd-air-quality' ) ],
		[ 'display', __( 'Display', 'wp-mkd-air-quality' ) ],
	];

	registerBlockType( `mkdaiq/${ def.name }`, {
		icon: ICONS[ def.name ],
		edit: function Edit( { attributes, setAttributes }: { attributes: Values; setAttributes: ( v: Values ) => void } ) {
			const blockProps = useBlockProps();
			return (
				<>
					<InspectorControls>
						{ groups.map( ( [ group, title ] ) => {
							const fields = def.fields.filter( ( f ) => ( f.group ?? 'content' ) === group );
							return fields.length ? (
								<PanelBody key={ group } title={ title } initialOpen={ group === 'content' }>
									<div className="mkdaiq-fields">
										{ fields.map( ( field ) => (
											<FieldControl key={ field.key } field={ field } value={ attributes[ field.key ] } onChange={ ( v ) => setAttributes( { [ field.key ]: v } ) } />
										) ) }
									</div>
								</PanelBody>
							) : null;
						} ) }
					</InspectorControls>
					<div { ...blockProps }>
						<ServerSideRender block={ `mkdaiq/${ def.name }` } attributes={ attributes } skipBlockSupportAttributes />
					</div>
				</>
			);
		},
		save: () => null,
	} as never );
}
