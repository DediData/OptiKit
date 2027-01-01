/**
 * Block Editor Cleanup: the post editor opens without fullscreen mode and the
 * welcome guide (R149, ADR-0061). Only the defaults change: a user who turns
 * fullscreen mode on keeps it (WordPress stores their own choice).
 *
 * @package Optikit
 */

( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.data || ! wp.domReady ) {
		return;
	}
	// Runs after the editor's own initialization (also on domReady), which sets core's defaults.
	wp.domReady( function () {
		const preferences = wp.data.dispatch( 'core/preferences' );
		if ( preferences && preferences.setDefaults ) {
			preferences.setDefaults( 'core/edit-post', { fullscreenMode: false, welcomeGuide: false } );
		}
	} );
}( window.wp ) );
