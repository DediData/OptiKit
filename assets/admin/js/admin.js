/**
 * OptiKit admin screen shell (ADR-0007).
 *
 * - Tabs are real links (admin.php?page=optikit&tab=<id>); plain left-clicks
 *   are handled here with history.pushState, other clicks keep browser behaviour.
 * - Each tab's script (assets/admin/js/tabs/<id>.js) is loaded once, on first
 *   open, and registers itself with registerTab(). Its data comes from
 *   GET optikit/v1/admin/tabs/<id> as plain JSON.
 * - Panels are only hidden/shown on tab switches, so built DOM, data and
 *   half-filled forms persist. Data reloads only on a browser refresh, the
 *   tab's Refresh button or a save.
 * - Anti-XSS: the DOM is built only with createElement, textContent and
 *   setAttribute with validated names and values. No HTML strings anywhere.
 *
 * @package Optikit
 */

( function () {
	'use strict';

	const config = window.optikitAdminConfig || {};
	const tabs = config.tabs || {};
	const l10n = config.l10n || {};
	const apiFetch = window.wp && window.wp.apiFetch;

	const definitions = {};
	const waiting = {};
	const scripts = {};
	const mounted = {};
	const ID_PATTERN = /^[a-z0-9-]+$/;
	const URL_ATTRIBUTES = [ 'href', 'src', 'action' ];

	/**
	 * Whether a URL is safe for href/src: http(s) only, resolved against the page.
	 *
	 * @param {string} value URL.
	 * @return {boolean} Safe or not.
	 */
	function isSafeUrl( value ) {
		try {
			const url = new URL( String( value ), window.location.href );
			return 'https:' === url.protocol || 'http:' === url.protocol;
		} catch ( e ) {
			return false;
		}
	}

	/**
	 * Creates an element.
	 *
	 * @param {string} tag        Tag name.
	 * @param {Object} [props]    class, text, attrs (name => value), on (event => handler).
	 * @param {Array}  [children] Child nodes or strings (added as text).
	 * @return {HTMLElement} Element.
	 */
	function el( tag, props, children ) {
		const node = document.createElement( tag );
		const options = props || {};
		if ( options.class ) {
			node.className = String( options.class );
		}
		if ( undefined !== options.text && null !== options.text ) {
			node.textContent = String( options.text );
		}
		Object.keys( options.attrs || {} ).forEach( function ( name ) {
			const value = options.attrs[ name ];
			if ( false === value || null === value || undefined === value ) {
				return;
			}
			if ( ! /^(aria-[a-z-]+|data-[a-z0-9-]+|[a-z]+)$/.test( name ) || /^on/i.test( name ) ) {
				return;
			}
			if ( -1 !== URL_ATTRIBUTES.indexOf( name ) && ! isSafeUrl( value ) ) {
				return;
			}
			node.setAttribute( name, true === value ? '' : String( value ) );
		} );
		Object.keys( options.on || {} ).forEach( function ( type ) {
			node.addEventListener( type, options.on[ type ] );
		} );
		( children || [] ).forEach( function ( child ) {
			if ( null === child || undefined === child || false === child ) {
				return;
			}
			node.appendChild( child instanceof Node ? child : document.createTextNode( String( child ) ) );
		} );
		return node;
	}

	/**
	 * Replaces %s in a translated string.
	 *
	 * @param {string} text  Text with %s.
	 * @param {string} value Value.
	 * @return {string} Text.
	 */
	function sprintf( text, value ) {
		return String( text || '' ).replace( '%s', String( value ) );
	}

	/**
	 * Calls the REST API (wp.apiFetch sends the nonce).
	 *
	 * @param {string} path   Path below /wp-json/.
	 * @param {string} method HTTP method.
	 * @param {Object} [data] Body.
	 * @return {Promise<Object>} Response.
	 */
	function api( path, method, data ) {
		if ( ! apiFetch ) {
			return Promise.reject( new Error( l10n.failed || 'Error' ) );
		}
		const request = { path: path, method: method || 'GET' };
		if ( data ) {
			request.data = data;
		}
		return apiFetch( request );
	}

	/**
	 * Saves a module: enabled state and/or settings.
	 *
	 * @param {string} id   Module id.
	 * @param {Object} data { enabled } and/or { settings }.
	 * @return {Promise<Object>} Saved state.
	 */
	function saveModule( id, data ) {
		if ( ! ID_PATTERN.test( id ) ) {
			return Promise.reject( new Error( 'Invalid module id' ) );
		}
		return api( config.rest.modules + id, 'POST', data );
	}

	/**
	 * Cross-tab events (e.g. optikit:module-changed), applied in place.
	 *
	 * @param {string} name   Event name.
	 * @param {Object} detail Detail.
	 */
	function emit( name, detail ) {
		document.dispatchEvent( new CustomEvent( name, { detail: detail } ) );
	}

	/**
	 * Called by every tab script once it runs.
	 *
	 * @param {string} id         Tab id.
	 * @param {Object} definition { mount( panel, data, ctx ) }.
	 */
	function registerTab( id, definition ) {
		if ( ! ID_PATTERN.test( id ) || ! definition || 'function' !== typeof definition.mount ) {
			return;
		}
		definitions[ id ] = definition;
		if ( waiting[ id ] ) {
			waiting[ id ].forEach( function ( resolve ) {
				resolve( definition );
			} );
			delete waiting[ id ];
		}
	}

	/**
	 * Loads a tab's script once and resolves when it registered.
	 *
	 * @param {string} id Tab id.
	 * @return {Promise<Object>} Tab definition.
	 */
	function loadScript( id ) {
		if ( definitions[ id ] ) {
			return Promise.resolve( definitions[ id ] );
		}
		const promise = new Promise( function ( resolve, reject ) {
			( waiting[ id ] = waiting[ id ] || [] ).push( resolve );
			if ( id === config.current || scripts[ id ] ) {
				// Preloaded by PHP, or already requested: wait for registerTab().
				return;
			}
			const src = tabs[ id ] && tabs[ id ].script;
			if ( ! src || ! isSafeUrl( src ) ) {
				reject( new Error( 'Invalid tab script' ) );
				return;
			}
			const script = document.createElement( 'script' );
			script.src = src;
			script.async = true;
			script.addEventListener( 'error', function () {
				delete scripts[ id ];
				reject( new Error( 'Script failed' ) );
			} );
			scripts[ id ] = script;
			document.body.appendChild( script );
		} );
		return promise;
	}

	/**
	 * Loads a tab's data.
	 *
	 * @param {string}  id    Tab id.
	 * @param {boolean} fresh Ignore the preloaded data.
	 * @return {Promise<Object>} Data.
	 */
	function loadData( id, fresh ) {
		if ( ! fresh && config.initial && config.initial.tab === id && config.initial.data ) {
			const data = config.initial.data;
			config.initial = null;
			return Promise.resolve( data );
		}
		return api( config.rest.tabs + id, 'GET' ).then( function ( response ) {
			return response.data || {};
		} );
	}

	function panelFor( id ) {
		return document.querySelector( '[data-optikit-panel="' + id + '"]' );
	}

	/**
	 * Builds (or rebuilds after Refresh) a tab's panel.
	 *
	 * @param {string}  id    Tab id.
	 * @param {boolean} fresh Reload the data from the server.
	 * @return {Promise} Done.
	 */
	function mount( id, fresh ) {
		const panel = panelFor( id );
		if ( ! panel ) {
			return Promise.resolve();
		}
		panel.setAttribute( 'aria-busy', 'true' );
		if ( ! panel.firstChild ) {
			panel.appendChild( el( 'div', { class: 'optikit-loading', text: l10n.loading } ) );
		}
		return Promise.all( [ loadScript( id ), loadData( id, fresh ) ] )
			.then( function ( results ) {
				const content = el( 'div', { class: 'optikit-panel__content' } );
				results[ 0 ].mount( content, results[ 1 ], context( id ) );
				panel.replaceChildren( toolbar( id ), content );
			} )
			.catch( function ( error ) {
				mounted[ id ] = false;
				panel.replaceChildren(
					el( 'div', { class: 'notice notice-error inline optikit-load-error' }, [
						el( 'p', { text: l10n.loadError + ( error && error.message ? ' (' + error.message + ')' : '' ) } ),
						el( 'p', {}, [
							el( 'button', {
								class: 'button',
								text: l10n.retry,
								attrs: { type: 'button' },
								on: {
									click: function () {
										mounted[ id ] = true;
										mount( id, true );
									},
								},
							} ),
						] ),
					] )
				);
			} )
			.finally( function () {
				panel.removeAttribute( 'aria-busy' );
			} );
	}

	function toolbar( id ) {
		return el( 'div', { class: 'optikit-panel__toolbar' }, [
			el( 'h2', { class: 'optikit-panel__title', text: tabs[ id ].label } ),
			el( 'button', {
				class: 'button optikit-refresh',
				text: l10n.refresh,
				attrs: { type: 'button' },
				on: {
					click: function ( event ) {
						event.currentTarget.disabled = true;
						mount( id, true );
					},
				},
			} ),
		] );
	}

	function context( id ) {
		return {
			id: id,
			el: el,
			sprintf: sprintf,
			l10n: l10n,
			api: api,
			saveModule: saveModule,
			emit: emit,
			tabUrl: function ( tab ) {
				return tabs[ tab ] ? tabs[ tab ].url : '';
			},
		};
	}

	/**
	 * Shows a tab: hides the others, builds it on first open.
	 *
	 * @param {string}  id   Tab id.
	 * @param {boolean} push Add a history entry.
	 * @param {string}  hash Element id to scroll to after showing.
	 */
	function show( id, push, hash ) {
		if ( ! tabs[ id ] ) {
			id = Object.keys( tabs )[ 0 ];
		}
		document.querySelectorAll( '[data-optikit-panel]' ).forEach( function ( panel ) {
			panel.hidden = panel.getAttribute( 'data-optikit-panel' ) !== id;
		} );
		document.querySelectorAll( '.optikit-tabs [data-optikit-tab]' ).forEach( function ( link ) {
			const active = link.getAttribute( 'data-optikit-tab' ) === id;
			link.classList.toggle( 'is-active', active );
			if ( active ) {
				link.setAttribute( 'aria-current', 'page' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
		} );
		if ( push ) {
			window.history.pushState( { optikitTab: id }, '', tabs[ id ].url + ( hash ? '#' + hash : '' ) );
		}
		let ready = Promise.resolve();
		if ( ! mounted[ id ] ) {
			mounted[ id ] = true;
			ready = mount( id, false );
		}
		if ( hash ) {
			ready.then( function () {
				const target = document.getElementById( hash );
				if ( target ) {
					target.scrollIntoView( { block: 'start' } );
					target.classList.add( 'is-highlighted' );
					window.setTimeout( function () {
						target.classList.remove( 'is-highlighted' );
					}, 1600 );
				}
			} );
		}
	}

	function tabFromUrl() {
		const params = new URLSearchParams( window.location.search );
		return params.get( 'tab' ) || config.current;
	}

	document.addEventListener( 'click', function ( event ) {
		if ( event.defaultPrevented || 0 !== event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
			return;
		}
		const link = event.target instanceof Element ? event.target.closest( 'a[data-optikit-tab]' ) : null;
		if ( ! link || ! link.closest( '.optikit' ) ) {
			return;
		}
		const id = link.getAttribute( 'data-optikit-tab' );
		if ( ! tabs[ id ] ) {
			return;
		}
		event.preventDefault();
		const hash = link.hash ? link.hash.slice( 1 ) : '';
		show( id, true, /^[a-z0-9-]+$/.test( hash ) ? hash : '' );
	} );

	window.addEventListener( 'popstate', function () {
		show( tabFromUrl(), false, '' );
	} );

	window.optikitAdmin = {
		registerTab: registerTab,
		el: el,
	};

	function init() {
		const hash = window.location.hash.slice( 1 );
		show( config.current, false, /^[a-z0-9-]+$/.test( hash ) ? hash : '' );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
