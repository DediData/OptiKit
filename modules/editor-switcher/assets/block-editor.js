/**
 * Editor Switcher, block editor: "Switch to the classic editor" in the
 * Options (⋮) menu and in the post summary of the sidebar (R146, ADR-0061).
 * Asks first when the post contains blocks. Built with wp.element only; no
 * HTML strings.
 *
 * @package Optikit
 */

( function ( wp ) {
	'use strict';

	const data = window.optikitEditorSwitcher || {};
	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data || ! data.url ) {
		return;
	}
	const el = wp.element.createElement;
	const MenuItem = ( wp.editor && wp.editor.PluginMoreMenuItem ) || ( wp.editPost && wp.editPost.PluginMoreMenuItem );
	const StatusInfo = ( wp.editor && wp.editor.PluginPostStatusInfo ) || ( wp.editPost && wp.editPost.PluginPostStatusInfo );
	const Button = wp.components && wp.components.Button;

	function hasBlocks() {
		const editor = wp.data.select( 'core/editor' );
		const content = editor && editor.getEditedPostContent ? editor.getEditedPostContent() : '';
		return /<!--\s+wp:/.test( String( content || '' ) );
	}

	function go() {
		if ( hasBlocks() && data.warning && ! window.confirm( String( data.warning ) ) ) {
			return;
		}
		window.location.href = String( data.url );
	}

	function Switcher() {
		const items = [];
		if ( MenuItem ) {
			items.push( el( MenuItem, { key: 'menu', onClick: go }, data.label ) );
		}
		if ( StatusInfo && Button ) {
			items.push(
				el(
					StatusInfo,
					{ key: 'status', className: 'optikit-editor-switcher' },
					el( 'span', { className: 'optikit-editor-switcher__label' }, data.editor ),
					el( Button, { variant: 'link', onClick: go }, data.label )
				)
			);
		}
		return el( wp.element.Fragment, null, items );
	}

	wp.plugins.registerPlugin( 'optikit-editor-switcher', { render: Switcher } );
}( window.wp ) );
