/**
 * OptiKit: remember dismissed OptiKit notices (vanilla JS + wp.apiFetch).
 *
 * Notices carry data-optikit-notice="<id>"; WordPress adds the dismiss button
 * to .is-dismissible notices, this script stores the dismissal.
 *
 * @package Optikit
 */

( function () {
	'use strict';

	document.addEventListener(
		'click',
		function ( event ) {
			var button = event.target instanceof Element ? event.target.closest( '.notice-dismiss' ) : null;
			if ( ! button ) {
				return;
			}
			var notice = button.closest( '[data-optikit-notice]' );
			if ( ! notice || ! window.wp || ! window.wp.apiFetch ) {
				return;
			}
			var id = notice.getAttribute( 'data-optikit-notice' );
			if ( ! /^[a-z0-9-]+$/.test( id ) ) {
				return;
			}
			window.wp.apiFetch(
				{
					path: 'optikit/v1/notices/' + id + '/dismiss',
					method: 'POST'
				}
			).catch( function () {} );
		}
	);
}() );
