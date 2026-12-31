/**
 * OptiKit Invoices: the "Print / Save as PDF" button of the printable invoice page (ADR-0057).
 */
( function () {
	'use strict';
	document.addEventListener( 'click', function ( event ) {
		var target = event.target;
		if ( target instanceof Element && target.closest( '[data-optikit-print]' ) ) {
			event.preventDefault();
			window.print();
		}
	} );
}() );
