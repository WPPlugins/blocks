/**
 * This file is part of Blocks
 *
 * Copyright (C) 2010-2025, Renzo Johnson (email: renzo.johnson at gmail.com)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code, or visit:
 * https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */

/* global blocksPluginData */

/**
 * @param {Object} blocks           wp.blocks.
 * @param {Object} element          wp.element.
 * @param {Object} components       wp.components.
 * @param {Object} blockEditor      wp.blockEditor.
 * @param {Object} serverSideRender wp.serverSideRender.
 */
( function ( blocks, element, components, blockEditor, serverSideRender ) {
	const el = element.createElement;
	const registerBlockType = blocks.registerBlockType;
	const SelectControl = components.SelectControl;
	const InspectorControls = blockEditor.InspectorControls;
	const ServerSideRender = serverSideRender;

	registerBlockType( 'blocks/block', {
		apiVersion: 3,
		title: 'Block',
		icon: 'admin-page',
		category: 'widgets',
		attributes: {
			blockId: {
				type: 'string',
				default: '',
			},
		},

		edit( props ) {
			const blockId = props.attributes.blockId;
			const blockProps = blockEditor.useBlockProps( {
				key: 'editor-wrapper',
				className: 'blocks-gutenberg-editor',
			} );

			function onChangeBlockId( newBlockId ) {
				props.setAttributes( { blockId: newBlockId } );
			}

			return [
				el(
					InspectorControls,
					{ key: 'inspector' },
					el(
						components.PanelBody,
						{ title: 'Block Settings', initialOpen: true },
						el( SelectControl, {
							label: 'Select Block',
							value: blockId,
							options: blocksPluginData.blocks,
							onChange: onChangeBlockId,
						} )
					)
				),
				el(
					'div',
					blockProps,
					blockId
						? el( ServerSideRender, {
								block: 'blocks/block',
								attributes: props.attributes,
							} )
						: el(
								'p',
								{
									style: {
										textAlign: 'center',
										padding: '20px',
										background: '#f0f0f0',
										border: '1px dashed #ddd',
									},
								},
								'Please select a block from the sidebar settings.'
							)
				),
			];
		},

		save() {
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.components,
	window.wp.blockEditor,
	window.wp.serverSideRender
);
