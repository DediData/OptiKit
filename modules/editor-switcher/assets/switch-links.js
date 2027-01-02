/**
 * Editor Switcher, posts lists: asks before an "Edit (Classic)" link opens a
 * post that contains blocks (R146, ADR-0061). No DOM is built.
 *
 * @package Optikit
 */

( function () {
	'use strict';

	const data = window.optikitEditorSwitcher || {};
	document.addEventListener( 'click', function ( event ) {
		const link = event.target && event.target.closest ? event.target.closest( 'a[data-optikit-blocks-warning]' ) : null;
		if ( link && data.warning && ! window.confirm( String( data.warning ) ) ) {
			event.preventDefault();
		}
	} );
}() );
