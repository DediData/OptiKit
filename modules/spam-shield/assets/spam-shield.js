/**
 * OptiKit Spam Shield (R139, ADR-0060): fetches a signed challenge for each
 * protected form from the REST API (so cached pages work), solves the small
 * proof-of-work with Web Crypto (SHA-256) and puts the answer in the form's
 * hidden field. On the block checkout it adds the answer to the Store API
 * request as a header. Vanilla JS, no dependencies, no cookies, no storage.
 * Anything failing here only means the server sees no answer: it scores
 * that, it never locks a login.
 *
 * @package Optikit
 */

( function () {
	'use strict';

	const config = window.optikitSpamShield;
	if ( ! config || ! window.fetch || ! window.crypto || ! window.crypto.subtle || ! window.TextEncoder ) {
		return;
	}

	const encoder = new TextEncoder();
	const cache = {};
	const BATCH = 256;
	const LIMIT = 4000000;

	function zeroBits( bytes ) {
		let bits = 0;
		for ( let i = 0; i < bytes.length; i++ ) {
			if ( 0 === bytes[ i ] ) {
				bits += 8;
				continue;
			}
			for ( let mask = 0x80; mask > 0 && 0 === ( bytes[ i ] & mask ); mask >>= 1 ) {
				bits++;
			}
			break;
		}
		return bits;
	}

	function solve( challenge ) {
		const token = String( challenge.token || '' );
		const bits = parseInt( challenge.bits, 10 ) || 0;
		if ( ! /^\d{10}\.[a-z_]{1,20}\.[a-f0-9]{16}\.\d{1,2}\.[a-f0-9]{32}$/.test( token ) ) {
			return Promise.reject( new Error( 'bad challenge' ) );
		}
		let start = 0;
		function round() {
			const jobs = [];
			for ( let i = 0; i < BATCH; i++ ) {
				jobs.push( window.crypto.subtle.digest( 'SHA-256', encoder.encode( token + ':' + ( start + i ) ) ) );
			}
			return Promise.all( jobs ).then( function ( hashes ) {
				for ( let i = 0; i < hashes.length; i++ ) {
					if ( zeroBits( new Uint8Array( hashes[ i ] ) ) >= bits ) {
						return token + '~' + ( start + i );
					}
				}
				start += BATCH;
				if ( start > LIMIT ) {
					throw new Error( 'not solved' );
				}
				return round();
			} );
		}
		return round();
	}

	function fetchChallenge( form ) {
		const url = config.rest + ( -1 === config.rest.indexOf( '?' ) ? '?' : '&' ) + 'form=' + encodeURIComponent( form );
		return window.fetch( url, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } } )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( 'challenge ' + response.status );
				}
				return response.json();
			} )
			.then( solve );
	}

	/**
	 * The answer for a form, fetched once and renewed before it expires.
	 *
	 * @param {string}  form  Form id.
	 * @param {boolean} fresh Force a new challenge.
	 * @return {Promise<string>} Answer.
	 */
	function answer( form, fresh ) {
		const maxAge = ( Math.max( 300, parseInt( config.lifetime, 10 ) || 7200 ) - 120 ) * 1000;
		const entry = cache[ form ];
		if ( fresh || ! entry || Date.now() - entry.at > maxAge ) {
			const promise = fetchChallenge( form );
			cache[ form ] = { at: Date.now(), promise: promise };
			promise.catch( function () {
				// Allow a new try on the next request.
				if ( cache[ form ] && cache[ form ].promise === promise ) {
					delete cache[ form ];
				}
			} );
			return promise;
		}
		return entry.promise;
	}

	function timeout( ms ) {
		return new Promise( function ( resolve, reject ) {
			window.setTimeout( function () {
				reject( new Error( 'timeout' ) );
			}, ms );
		} );
	}

	function fill( input ) {
		const form = input.getAttribute( 'data-optikit-shield' );
		return answer( form, false ).then( function ( value ) {
			input.value = value;
			input.setAttribute( 'data-at', String( Date.now() ) );
			return value;
		} );
	}

	function watch( input ) {
		const element = input.form;
		const form = input.getAttribute( 'data-optikit-shield' );
		fill( input ).catch( function () {} );
		// The classic checkout is sent by WooCommerce's own script; it reads the field as it is.
		if ( ! element || 'checkout' === form ) {
			return;
		}
		element.addEventListener( 'submit', function ( event ) {
			const stale = Date.now() - ( parseInt( input.getAttribute( 'data-at' ), 10 ) || 0 ) > ( ( parseInt( config.lifetime, 10 ) || 7200 ) - 120 ) * 1000;
			if ( ( input.value && ! stale ) || 'sending' === input.getAttribute( 'data-state' ) ) {
				return;
			}
			// Not solved yet (or expired): wait briefly, then send anyway.
			event.preventDefault();
			input.setAttribute( 'data-state', 'sending' );
			if ( stale ) {
				input.value = '';
				delete cache[ form ];
			}
			const submitter = event.submitter || null;
			Promise.race( [ fill( input ), timeout( 4000 ) ] )
				.catch( function () {} )
				.then( function () {
					if ( 'function' === typeof element.requestSubmit ) {
						element.requestSubmit( submitter && submitter.form === element ? submitter : undefined );
					} else {
						HTMLFormElement.prototype.submit.call( element );
					}
				} );
		} );
	}

	function start() {
		document.querySelectorAll( 'input[data-optikit-shield]' ).forEach( watch );
	}

	// Block checkout: add the answer to the Store API "place order" request.
	if ( window.wp && window.wp.apiFetch && 'function' === typeof window.wp.apiFetch.use ) {
		window.wp.apiFetch.use( function ( options, next ) {
			const path = String( options.path || options.url || '' );
			const method = String( options.method || 'GET' ).toUpperCase();
			if ( 'POST' !== method || ! /wc\/store(\/v\d+)?\/checkout/.test( path ) ) {
				return next( options );
			}
			return Promise.race( [ answer( 'checkout', false ), timeout( 3000 ) ] )
				.catch( function () {
					return '';
				} )
				.then( function ( value ) {
					if ( value ) {
						const headers = Object.assign( {}, options.headers || {} );
						headers[ config.header ] = value;
						options = Object.assign( {}, options, { headers: headers } );
					}
					// A new challenge for a retry (declined card, changed details).
					answer( 'checkout', true ).catch( function () {} );
					return next( options );
				} );
		} );
		if ( document.querySelector( '.wp-block-woocommerce-checkout, .wc-block-checkout' ) || document.body.classList.contains( 'woocommerce-checkout' ) ) {
			answer( 'checkout', false ).catch( function () {} );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
