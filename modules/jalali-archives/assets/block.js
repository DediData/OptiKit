/**
 * Jalali Archives block: editor side (ADR-0024). The list is rendered on the
 * server (ServerSideRender); this file only adds the block settings.
 * No HTML strings: elements are created with wp.element.createElement.
 *
 * @package Optikit
 */

( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}
	const el = wp.element.createElement;
	const __ = wp.i18n.__;
	const blockEditor = wp.blockEditor;
	const components = wp.components;
	const ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'optikit/jalali-archives', {
		title: __( 'Jalali Archives', 'optikit' ),
		description: __( 'Jalali months that have posts, with links.', 'optikit' ),
		edit: function ( props ) {
			const attributes = props.attributes;
			const blockProps = blockEditor.useBlockProps();
			return el(
				'div',
				blockProps,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Settings', 'optikit' ) },
						el( components.ToggleControl, {
							label: __( 'Show post counts', 'optikit' ),
							checked: !! attributes.showCount,
							onChange: function ( value ) {
								props.setAttributes( { showCount: !! value } );
							},
						} ),
						el( components.RangeControl, {
							label: __( 'Number of months (0 = all)', 'optikit' ),
							value: attributes.limit,
							min: 0,
							max: 120,
							onChange: function ( value ) {
								props.setAttributes( { limit: parseInt( value, 10 ) || 0 } );
							},
						} )
					)
				),
				el( ServerSideRender, { block: 'optikit/jalali-archives', attributes: attributes } )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
