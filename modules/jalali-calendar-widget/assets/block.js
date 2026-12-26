/**
 * Jalali Calendar block: editor side. The calendar is rendered on the server
 * (ServerSideRender). No HTML strings: elements are created with
 * wp.element.createElement.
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
	const ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'optikit/jalali-calendar', {
		title: __( 'Jalali Calendar', 'optikit' ),
		description: __( 'A Jalali month calendar that links the days with posts.', 'optikit' ),
		edit: function ( props ) {
			return el(
				'div',
				blockEditor.useBlockProps(),
				el( ServerSideRender, { block: 'optikit/jalali-calendar', attributes: props.attributes } )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
