/**
 * Refund Bank Details: order screen box (ADR-0039).
 *
 * Copy buttons, "Record bank refund" and record deletion (admin-ajax with the
 * box's nonce), and the transfer fields added to WooCommerce's refund panel,
 * sent with WooCommerce's own refund request. DOM only through safe APIs.
 */
( function ( $ ) {
	'use strict';

	const data = window.optikitRefund || {};
	const i18n = data.i18n || {};
	const box = document.querySelector( '.optikit-refund-box' );
	if ( ! box ) {
		return;
	}
	const orderId = box.getAttribute( 'data-order' );
	const nonce = box.getAttribute( 'data-nonce' );

	function field( scope, name ) {
		return scope.querySelector( '[data-optikit-field="' + name + '"]' );
	}

	function values( scope ) {
		const out = {};
		[ 'amount', 'date', 'jy', 'jm', 'jd', 'dest', 'dest_other', 'ref', 'note' ].forEach( function ( name ) {
			const input = field( scope, name );
			if ( input ) {
				out[ name ] = input.value;
			}
		} );
		return out;
	}

	function showError( scope, message ) {
		const target = scope.querySelector( '.optikit-refund-box__error' );
		if ( target ) {
			target.textContent = message;
			target.hidden = '' === message;
		} else if ( message ) {
			window.alert( message );
		}
	}

	function post( action, fields, scope, button ) {
		const body = new window.URLSearchParams();
		body.append( 'action', action );
		body.append( 'order_id', orderId );
		body.append( 'nonce', nonce );
		Object.keys( fields ).forEach( function ( key ) {
			body.append( key, fields[ key ] );
		} );
		if ( button ) {
			button.disabled = true;
		}
		showError( scope, '' );
		return window.fetch( data.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json().catch( function () {
					return {};
				} );
			} )
			.then( function ( json ) {
				if ( json && json.success ) {
					window.location.reload();
					return;
				}
				showError( scope, json && json.data && json.data.message ? json.data.message : i18n.failed );
				if ( button ) {
					button.disabled = false;
				}
			} )
			.catch( function () {
				showError( scope, i18n.failed );
				if ( button ) {
					button.disabled = false;
				}
			} );
	}

	// Persian/Arabic digits to Latin; spaces and dashes removed.
	function plain( value ) {
		return String( value || '' ).replace( /[\u06F0-\u06F9]/g, function ( d ) {
			return String( d.charCodeAt( 0 ) - 0x06f0 );
		} ).replace( /[\u0660-\u0669]/g, function ( d ) {
			return String( d.charCodeAt( 0 ) - 0x0660 );
		} ).replace( /[\s\-\u200c]/g, '' ).toUpperCase();
	}

	function validSheba( value ) {
		let v = plain( value );
		if ( /^\d{24}$/.test( v ) ) {
			v = 'IR' + v;
		}
		if ( ! /^IR\d{24}$/.test( v ) ) {
			return false;
		}
		const digits = v.slice( 4 ) + '1827' + v.slice( 2, 4 );
		let rest = 0;
		for ( let i = 0; i < digits.length; i++ ) {
			rest = ( rest * 10 + Number( digits[ i ] ) ) % 97;
		}
		return 1 === rest;
	}

	function validCard( value ) {
		const v = plain( value );
		if ( ! /^\d{16}$/.test( v ) ) {
			return false;
		}
		let sum = 0;
		for ( let i = 0; i < 16; i++ ) {
			let d = Number( v[ 15 - i ] );
			if ( i % 2 ) {
				d *= 2;
				if ( d > 9 ) {
					d -= 9;
				}
			}
			sum += d;
		}
		return 0 === sum % 10;
	}

	// The typed "another account" destination must be a valid Sheba or card number.
	function destinationError( scope ) {
		const dest = field( scope, 'dest' );
		const other = field( scope, 'dest_other' );
		if ( ! other || ( dest && 'other' !== dest.value ) ) {
			return '';
		}
		return validSheba( other.value ) || validCard( other.value ) ? '' : i18n.destination;
	}

	function syncOther( scope ) {
		const dest = field( scope, 'dest' );
		const other = field( scope, 'dest_other' );
		if ( dest && other ) {
			other.hidden = 'other' !== dest.value;
		}
	}

	document.addEventListener( 'change', function ( event ) {
		const target = event.target;
		if ( ! ( target instanceof window.HTMLElement ) ) {
			return;
		}
		const scope = target.closest( '[data-optikit-form]' );
		if ( ! scope ) {
			return;
		}
		if ( 'dest' === target.getAttribute( 'data-optikit-field' ) ) {
			syncOther( scope );
		}
		if ( 'record' === target.getAttribute( 'data-optikit-field' ) ) {
			const fields = scope.querySelector( '.optikit-refund-panel__fields' );
			if ( fields ) {
				fields.hidden = ! target.checked;
			}
		}
	} );

	box.addEventListener( 'click', function ( event ) {
		const target = event.target instanceof window.HTMLElement ? event.target.closest( 'button' ) : null;
		if ( ! target ) {
			return;
		}
		if ( target.classList.contains( 'optikit-refund-copy' ) ) {
			const text = target.getAttribute( 'data-copy' ) || '';
			const label = target.textContent;
			const done = function () {
				target.textContent = i18n.copied;
				window.setTimeout( function () {
					target.textContent = label;
				}, 1500 );
			};
			if ( window.navigator.clipboard && window.isSecureContext ) {
				window.navigator.clipboard.writeText( text ).then( done );
			} else {
				const area = document.createElement( 'textarea' );
				area.value = text;
				area.setAttribute( 'readonly', '' );
				area.style.position = 'fixed';
				area.style.opacity = '0';
				document.body.appendChild( area );
				area.select();
				document.execCommand( 'copy' );
				area.remove();
				done();
			}
		} else if ( target.classList.contains( 'optikit-refund-save' ) ) {
			const scope = target.closest( '[data-optikit-form]' );
			const error = destinationError( scope );
			if ( error ) {
				showError( scope, error );
				return;
			}
			post( 'optikit_refund_transfer', values( scope ), scope, target );
		} else if ( target.classList.contains( 'optikit-refund-delete' ) ) {
			if ( window.confirm( i18n.confirm ) ) {
				post( 'optikit_refund_transfer_delete', { id: target.getAttribute( 'data-id' ) || '' }, box, target );
			}
		}
	} );

	// WooCommerce's refund panel: add the transfer fields when it opens (its
	// items area is re-rendered by AJAX, so this runs on every opening).
	const template = document.getElementById( 'optikit-refund-panel' );
	function addPanel() {
		const panel = document.querySelector( '.wc-order-refund-items' );
		if ( ! template || ! panel || panel.querySelector( '.optikit-refund-panel' ) ) {
			return;
		}
		const clone = template.content.cloneNode( true );
		const actions = panel.querySelector( '.refund-actions' );
		panel.insertBefore( clone, actions );
		const added = panel.querySelector( '.optikit-refund-panel' );
		const toggle = field( added, 'record' );
		added.querySelector( '.optikit-refund-panel__fields' ).hidden = ! ( toggle && toggle.checked );
		syncOther( added );
	}
	// Before WooCommerce's refund buttons act (capture phase): an invalid typed
	// destination stops the refund so nothing is refunded without its record.
	document.addEventListener( 'click', function ( event ) {
		const button = event.target instanceof window.HTMLElement ? event.target.closest( 'button.do-api-refund, button.do-manual-refund' ) : null;
		const added = button ? document.querySelector( '.wc-order-refund-items .optikit-refund-panel' ) : null;
		const toggle = added ? field( added, 'record' ) : null;
		if ( ! toggle || ! toggle.checked ) {
			return;
		}
		const error = destinationError( added );
		if ( error ) {
			event.preventDefault();
			event.stopImmediatePropagation();
			window.alert( error );
		}
	}, true );
	// Bound on WooCommerce's own container: its handler returns false, which stops bubbling.
	$( '#woocommerce-order-items' ).on( 'click', 'button.refund-items', function () {
		window.setTimeout( addPanel, 0 );
	} );
	$( '#woocommerce-order-items' ).on( 'woocommerce_order_meta_box_do_refund_ajax_data', function ( event, request ) {
		const added = document.querySelector( '.wc-order-refund-items .optikit-refund-panel' );
		const toggle = added ? field( added, 'record' ) : null;
		if ( ! toggle || ! toggle.checked ) {
			return request;
		}
		const fields = values( added );
		request.optikit_transfer = '1';
		request.optikit_nonce = nonce;
		Object.keys( fields ).forEach( function ( key ) {
			request[ 'optikit_' + key ] = fields[ key ];
		} );
		return request;
	} );
}( window.jQuery ) );
