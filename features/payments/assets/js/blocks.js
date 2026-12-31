/**
 * OptiKit payment methods in the WooCommerce Cart/Checkout blocks.
 * Text only (React escapes it); no HTML strings.
 *
 * @package Optikit
 */

( function () {
	'use strict';

	const wc = window.wc || {};
	const registry = wc.wcBlocksRegistry;
	const settings = wc.wcSettings;
	const element = window.wp && window.wp.element;
	if ( ! registry || ! settings || ! element ) {
		return;
	}
	const h = element.createElement;

	( window.optikitPaymentMethods || [] ).forEach( function ( name ) {
		if ( ! /^optikit_[a-z0-9_]+$/.test( name ) ) {
			return;
		}
		const data = settings.getSetting( name + '_data', null );
		if ( ! data ) {
			// Not active for this visitor (e.g. a gateway in test mode hidden from customers).
			return;
		}
		const title = String( data.title || '' );
		const description = String( data.description || '' );
		const content = h( 'p', { className: 'optikit-payment-method__description' }, description );
		registry.registerPaymentMethod( {
			name: name,
			label: h( 'span', { className: 'optikit-payment-method__title' }, title ),
			ariaLabel: title,
			content: content,
			edit: content,
			canMakePayment: function () {
				return true;
			},
			supports: { features: data.supports || [ 'products' ] },
		} );
	} );
}() );
