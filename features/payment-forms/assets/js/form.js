/**
 * Payment form on the front end (ADR-0047): thousands separators while
 * typing, Persian/Arabic digits to Latin, a signed token fetched when the
 * visitor starts (the cached page holds none), submit through the REST API,
 * inline errors, redirect to the gateway. The server decides the amount.
 * No HTML strings: text only through textContent.
 *
 * @package Optikit
 */

( function () {
	'use strict';

	const DIGITS = { '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9', '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9' };

	function latin( text ) {
		return String( text ).replace( /[۰-۹٠-٩]/g, function ( digit ) {
			return DIGITS[ digit ];
		} );
	}

	function digitsOnly( text ) {
		return latin( text ).replace( /\D+/g, '' ).replace( /^0+(?=\d)/, '' );
	}

	function group( digits, separator ) {
		return digits.replace( /\B(?=(\d{3})+(?!\d))/g, separator );
	}

	function setup( form ) {
		const separator = form.getAttribute( 'data-separator' ) || ',';
		const unit = form.getAttribute( 'data-unit' ) || '';
		const payText = form.getAttribute( 'data-pay' ) || '%s';
		const amount = form.querySelector( 'input[name="amount"]' );
		const custom = form.querySelector( '.optikit-pf__custom' );
		const button = form.querySelector( '.optikit-pf__submit' );
		const status = form.querySelector( '.optikit-pf__status' );
		let token = null;
		let tokenAt = 0;
		let busy = false;

		function chosenAmount() {
			const mode = form.getAttribute( 'data-mode' );
			if ( 'fixed' === mode ) {
				return form.getAttribute( 'data-fixed' ) || '';
			}
			if ( 'presets' === mode ) {
				const picked = form.querySelector( 'input[name="preset"]:checked' );
				if ( picked && 'custom' !== picked.value ) {
					return picked.value;
				}
			}
			return amount ? digitsOnly( amount.value ) : '';
		}

		function refreshButton() {
			// A custom button text without %s stays as the author wrote it.
			if ( 'fixed' === form.getAttribute( 'data-mode' ) || -1 === payText.indexOf( '%s' ) ) {
				return;
			}
			const value = chosenAmount();
			button.textContent = value ? payText.replace( '%s', group( value, separator ) + ' ' + unit ) : payText.replace( '%s', '' ).trim();
		}

		function fetchToken() {
			if ( token ) {
				return Promise.resolve( token );
			}
			return fetch( form.getAttribute( 'data-token' ), { credentials: 'omit', cache: 'no-store' } ).then( function ( response ) {
				return response.json();
			} ).then( function ( body ) {
				token = body && body.token ? body.token : null;
				tokenAt = Date.now();
				return token;
			} );
		}

		function wait( ms ) {
			return new Promise( function ( resolve ) {
				setTimeout( resolve, ms );
			} );
		}

		function clearErrors() {
			form.querySelectorAll( '.optikit-pf__error' ).forEach( function ( node ) {
				node.hidden = true;
				node.textContent = '';
			} );
			form.querySelectorAll( '[aria-invalid]' ).forEach( function ( node ) {
				node.removeAttribute( 'aria-invalid' );
			} );
		}

		function showErrors( fields ) {
			let first = null;
			Object.keys( fields || {} ).forEach( function ( key ) {
				const node = form.querySelector( '[data-error-for="' + key + '"]' );
				if ( node ) {
					node.textContent = String( fields[ key ] );
					node.hidden = false;
				}
				const input = form.querySelector( '[name="' + key + '"]' );
				if ( input ) {
					input.setAttribute( 'aria-invalid', 'true' );
					first = first || input;
				}
			} );
			if ( first && first.focus && 'hidden' !== first.type ) {
				first.focus();
			}
		}

		if ( amount ) {
			amount.addEventListener( 'input', function () {
				const digits = digitsOnly( amount.value ).slice( 0, 15 );
				amount.value = digits ? group( digits, separator ) : '';
				refreshButton();
			} );
		}
		form.querySelectorAll( 'input[name="preset"]' ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				if ( custom ) {
					custom.hidden = 'custom' !== radio.value;
					if ( 'custom' === radio.value && amount ) {
						amount.focus();
					}
				}
				refreshButton();
			} );
		} );
		[ 'mobile', 'email' ].forEach( function ( name ) {
			const input = form.querySelector( '[name="' + name + '"]' );
			if ( input ) {
				input.addEventListener( 'change', function () {
					input.value = latin( input.value ).trim();
				} );
			}
		} );
		// The token is fetched once the visitor starts: cached pages carry none.
		form.addEventListener( 'focusin', function () {
			fetchToken().catch( function () {} );
		}, { once: true } );
		refreshButton();

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			if ( busy ) {
				return;
			}
			busy = true;
			clearErrors();
			button.disabled = true;
			form.setAttribute( 'aria-busy', 'true' );
			status.classList.remove( 'is-error' );
			status.textContent = form.getAttribute( 'data-sending' );
			const data = {
				amount: chosenAmount(),
				gateway: ( form.querySelector( 'input[name="gateway"]:checked' ) || form.querySelector( 'input[name="gateway"]' ) || { value: '' } ).value,
				website: form.querySelector( 'input[name="website"]' ).value,
				page: window.location.href,
			};
			[ 'name', 'mobile', 'email', 'note' ].forEach( function ( name ) {
				const input = form.querySelector( '[name="' + name + '"]' );
				if ( input ) {
					data[ name ] = 'mobile' === name || 'email' === name ? latin( input.value ).trim() : input.value.trim();
				}
			} );
			fetchToken().then( function ( value ) {
				data.token = value || '';
				// The server refuses tokens younger than 2 seconds.
				const age = Date.now() - tokenAt;
				return age < 2500 ? wait( 2500 - age ) : null;
			} ).then( function () {
				// Visitors post anonymously. An administrator testing a gateway in test mode posts signed in
				// (REST nonce printed only for them), so the server offers that gateway to them alone.
				const nonce = form.getAttribute( 'data-nonce' );
				const headers = { 'Content-Type': 'application/json' };
				if ( nonce ) {
					headers[ 'X-WP-Nonce' ] = nonce;
				}
				return fetch( form.getAttribute( 'data-submit' ), {
					method: 'POST',
					credentials: nonce ? 'same-origin' : 'omit',
					headers: headers,
					body: JSON.stringify( data ),
				} );
			} ).then( function ( response ) {
				return response.json().then( function ( body ) {
					return { ok: response.ok, body: body };
				} );
			} ).then( function ( result ) {
				if ( result.ok && result.body && result.body.redirect ) {
					status.textContent = form.getAttribute( 'data-redirect' );
					window.location.assign( result.body.redirect );
					return;
				}
				const body = result.body || {};
				if ( 'optikit_form_token' === body.code ) {
					token = null;
				}
				status.textContent = body.message || form.getAttribute( 'data-error' );
				status.classList.add( 'is-error' );
				showErrors( body.data && body.data.fields );
				busy = false;
				button.disabled = false;
				form.removeAttribute( 'aria-busy' );
			} ).catch( function () {
				status.textContent = form.getAttribute( 'data-error' );
				status.classList.add( 'is-error' );
				busy = false;
				button.disabled = false;
				form.removeAttribute( 'aria-busy' );
			} );
		} );
	}

	function init() {
		document.querySelectorAll( 'form.optikit-pf[data-form]' ).forEach( setup );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
