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
	const listeners = {};
	const ID_PATTERN = /^[a-z0-9-]+$/;
	const SCRIPT_TIMEOUT = 15000;

	// el() builds only these elements: no script, style, iframe, object, embed, link, meta, base, svg, math, template.
	const TAGS = [
		'a', 'abbr', 'article', 'aside', 'br', 'button', 'caption', 'code', 'col', 'colgroup', 'dd', 'del', 'details', 'div', 'dl', 'dt',
		'em', 'fieldset', 'figcaption', 'figure', 'footer', 'form', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'i', 'img',
		'input', 'ins', 'kbd', 'label', 'legend', 'li', 'mark', 'nav', 'ol', 'optgroup', 'option', 'output', 'p', 'pre', 'progress',
		'meter', 'section', 'select', 'small', 'span', 'strong', 'sub', 'summary', 'sup', 'table', 'tbody', 'td', 'textarea', 'tfoot',
		'th', 'thead', 'time', 'tr', 'u', 'ul',
	];
	// Attributes whose value is a URL: only http(s) (resolved against the page) is allowed.
	const URL_ATTRIBUTES = [ 'href', 'src', 'action', 'formaction', 'poster', 'data', 'cite', 'background', 'ping', 'xlink:href' ];
	// Never set, whatever the value.
	const DENIED_ATTRIBUTES = [ 'srcdoc', 'srcset', 'style', 'imagesrcset' ];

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
	 * Whether an attribute may be set to a value (anti-XSS, ADR-0007/ADR-0009).
	 *
	 * @param {string} name  Attribute name (lowercase).
	 * @param {*}      value Value.
	 * @return {boolean} Allowed or not.
	 */
	function isSafeAttribute( name, value ) {
		if ( ! /^(aria-[a-z-]+|data-[a-z0-9-]+|[a-z]+)$/.test( name ) || /^on/.test( name ) || -1 !== DENIED_ATTRIBUTES.indexOf( name ) ) {
			return false;
		}
		if ( -1 === URL_ATTRIBUTES.indexOf( name ) ) {
			return true;
		}
		if ( 'ping' === name ) {
			// Space-separated URL list: every entry must be http(s).
			return String( value ).trim().split( /\s+/ ).every( isSafeUrl );
		}
		return isSafeUrl( value );
	}

	/**
	 * Creates an element.
	 *
	 * Only tags in TAGS; attribute names must be [a-z]+, aria-* or data-*;
	 * on*, style, srcdoc and srcset are refused; URL attributes must be
	 * http(s). A link or form with a target always gets rel="noopener noreferrer".
	 *
	 * @param {string} tag        Tag name.
	 * @param {Object} [props]    class, text, attrs (name => value), on (event => handler).
	 * @param {Array}  [children] Child nodes or strings (added as text).
	 * @return {HTMLElement} Element.
	 */
	function el( tag, props, children ) {
		const name = String( tag ).toLowerCase();
		if ( -1 === TAGS.indexOf( name ) ) {
			throw new Error( 'OptiKit el(): tag not allowed: ' + name );
		}
		const node = document.createElement( name );
		const options = props || {};
		if ( options.class ) {
			node.className = String( options.class );
		}
		if ( undefined !== options.text && null !== options.text ) {
			node.textContent = String( options.text );
		}
		const attrs = options.attrs || {};
		Object.keys( attrs ).forEach( function ( key ) {
			const value = attrs[ key ];
			const attribute = String( key ).toLowerCase();
			if ( false === value || null === value || undefined === value || 'rel' === attribute ) {
				return;
			}
			if ( ! isSafeAttribute( attribute, value ) ) {
				return;
			}
			node.setAttribute( attribute, true === value ? '' : String( value ) );
		} );
		if ( node.hasAttribute( 'target' ) || undefined !== attrs.rel ) {
			// Any rel given is replaced: a link opening a new tab never gets window.opener or a referrer.
			node.setAttribute( 'rel', 'noopener noreferrer' );
		}
		Object.keys( options.on || {} ).forEach( function ( type ) {
			if ( 'function' === typeof options.on[ type ] ) {
				node.addEventListener( type, options.on[ type ] );
			}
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
	 * Loads a tab's script once and resolves when it registered. Rejects after
	 * SCRIPT_TIMEOUT or on a network error; a retry injects a fresh script
	 * element (also for the tab PHP preloaded, if its script never registered).
	 *
	 * @param {string} id Tab id.
	 * @return {Promise<Object>} Tab definition.
	 */
	function loadScript( id ) {
		if ( definitions[ id ] ) {
			return Promise.resolve( definitions[ id ] );
		}
		return new Promise( function ( resolve, reject ) {
			let timer = 0;
			const done = function ( definition ) {
				window.clearTimeout( timer );
				resolve( definition );
			};
			const fail = function ( error ) {
				window.clearTimeout( timer );
				const queue = waiting[ id ] || [];
				const index = queue.indexOf( done );
				if ( -1 !== index ) {
					queue.splice( index, 1 );
				}
				// Forget the element so the next attempt injects a new one.
				if ( scripts[ id ] && scripts[ id ].parentNode ) {
					scripts[ id ].parentNode.removeChild( scripts[ id ] );
				}
				scripts[ id ] = null;
				reject( error );
			};
			( waiting[ id ] = waiting[ id ] || [] ).push( done );
			timer = window.setTimeout( function () {
				fail( new Error( l10n.timeout || 'Timeout' ) );
			}, SCRIPT_TIMEOUT );
			// The tab in the URL was enqueued by PHP: wait for it unless an earlier attempt failed.
			if ( scripts[ id ] || ( id === config.current && undefined === scripts[ id ] ) ) {
				return;
			}
			const src = tabs[ id ] && tabs[ id ].script;
			if ( ! src || ! isSafeUrl( src ) ) {
				fail( new Error( 'Invalid tab script' ) );
				return;
			}
			const script = document.createElement( 'script' );
			script.src = src;
			script.async = true;
			script.addEventListener( 'error', function () {
				fail( new Error( 'Script failed' ) );
			} );
			scripts[ id ] = script;
			document.body.appendChild( script );
		} );
	}

	/**
	 * Loads a tab's data.
	 *
	 * @param {string}  id    Tab id.
	 * @param {boolean} fresh Ignore the preloaded data.
	 * @return {Promise<Object>} Data.
	 */
	function loadData( id, fresh ) {
		if ( ! fresh && config.initial && config.initial.tab === id ) {
			const initial = config.initial;
			config.initial = null;
			if ( initial.error || ! initial.data ) {
				// The server could not build this tab's data; Retry asks the REST API again.
				return Promise.reject( new Error( l10n.loadError || 'Error' ) );
			}
			return Promise.resolve( initial.data );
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
				// A rebuild (Refresh) drops the document listeners of the previous build.
				removeListeners( id );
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

	/**
	 * Removes the document listeners a tab added through ctx.on().
	 *
	 * @param {string} id Tab id.
	 */
	function removeListeners( id ) {
		( listeners[ id ] || [] ).forEach( function ( entry ) {
			document.removeEventListener( entry[ 0 ], entry[ 1 ] );
		} );
		listeners[ id ] = [];
	}

	/**
	 * Splits a group's cards into its two column stacks (R154, ADR-0062): the
	 * first half of the visible cards (the extra one when odd) in the first
	 * stack, the rest in the second, each in the original order. Visual order
	 * is down the first column, then down the second (the first column is on
	 * the right in RTL), which is also the DOM and keyboard order; on one
	 * column the stacks follow each other, so the list reads as before.
	 * Only search changes the split, never an open settings panel.
	 *
	 * @param {HTMLElement[]} stacks The two stack elements.
	 * @param {Array}         cards  [{ node }] in display order.
	 */
	function balance( stacks, cards ) {
		const visible = cards.filter( function ( card ) {
			return ! card.node.hidden;
		} ).length;
		const first = Math.ceil( visible / 2 );
		const wanted = [ [], [] ];
		let seen = 0;
		cards.forEach( function ( card ) {
			wanted[ seen < first ? 0 : 1 ].push( card.node );
			if ( ! card.node.hidden ) {
				seen++;
			}
		} );
		// Nodes move only when the split changes, so focus and open panels stay put.
		stacks.forEach( function ( stack, index ) {
			const same = stack.children.length === wanted[ index ].length && wanted[ index ].every( function ( node, i ) {
				return stack.children[ i ] === node;
			} );
			if ( ! same ) {
				wanted[ index ].forEach( function ( node ) {
					stack.appendChild( node );
				} );
			}
		} );
	}

	/**
	 * Category view shared by the Modules and Settings tabs (ADR-0022): a sticky
	 * bar with a search box and one real link (<a href="…#id">) per category with
	 * its count, then one section per category (heading + count), each with
	 * optional sub-group headings. Search hides non-matching items, updates the
	 * counts and hides empty sections and their links.
	 *
	 * @param {string}      tab        Tab id (for the link URLs).
	 * @param {HTMLElement} root       Container.
	 * @param {Array}       categories [{ id, label, count, groups: [{ id, label, language, sublabel, modules: [] }] }].
	 * @param {Object}      options    prefix (id prefix), build( module ) => { node, text }, gridClass, i18n { search, noMatch, nav }, intro.
	 */
	function categoryView( tab, root, categories, options ) {
		const i18n = options.i18n || {};
		const base = tabs[ tab ] ? tabs[ tab ].url : window.location.href.split( '#' )[ 0 ];
		const sections = [];
		const empty = el( 'p', { class: 'optikit-empty', text: i18n.noMatch, attrs: { hidden: true } } );
		const search = el( 'input', {
			class: 'optikit-search',
			attrs: { type: 'search', 'aria-label': i18n.search, placeholder: i18n.search, dir: 'auto' },
		} );
		const links = el( 'ul', { class: 'optikit-catnav__list' } );
		const nav = el( 'nav', { class: 'optikit-catnav', attrs: { 'aria-label': i18n.nav } }, [ links, search ] );

		function countNode( value ) {
			return el( 'span', { class: 'optikit-count', text: String( value ) } );
		}

		( categories || [] ).forEach( function ( category ) {
			const id = options.prefix + String( category.id ).replace( /_/g, '-' );
			if ( ! ID_PATTERN.test( id ) ) {
				return;
			}
			const headCount = countNode( category.count );
			const linkCount = countNode( category.count );
			const heading = el( 'h3', { class: 'optikit-category__title', attrs: { id: id + '-title', tabindex: '-1' } }, [ el( 'span', { text: category.label } ), headCount ] );
			const section = el( 'section', { class: 'optikit-category', attrs: { id: id, 'aria-labelledby': id + '-title' } }, [ heading ] );
			const link = el( 'a', { class: 'optikit-catnav__link', attrs: { href: base + '#' + id } }, [ el( 'span', { text: category.label } ), linkCount ] );
			link.addEventListener( 'click', function ( event ) {
				if ( 0 !== event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
					return;
				}
				event.preventDefault();
				section.scrollIntoView( { block: 'start' } );
				heading.focus( { preventScroll: true } );
				window.history.replaceState( window.history.state, '', base + '#' + id );
			} );
			const item = el( 'li', {}, [ link ] );
			links.appendChild( item );
			const groups = [];
			( category.groups || [] ).forEach( function ( group ) {
				// Two column stacks (R154, ADR-0062): an open settings panel grows only its own column.
				const stacks = [ el( 'div', { class: 'optikit-cards__stack' } ), el( 'div', { class: 'optikit-cards__stack' } ) ];
				const grid = el( 'div', { class: ( options.gridClass || 'optikit-cards' ) + ' optikit-cards--stacks' }, stacks );
				const groupCount = countNode( ( group.modules || [] ).length );
				// Language as its own badge (isolated bidi run), then the sub-group: reads well in LTR and RTL.
				const groupHeading = group.label
					? el( 'h4', { class: 'optikit-group__title' }, [
						group.language ? el( 'span', { class: 'optikit-badge optikit-badge--language', text: group.language, attrs: { dir: 'auto' } } ) : null,
						group.sublabel ? el( 'span', { text: group.sublabel } ) : null,
						group.language || group.sublabel ? null : el( 'span', { text: group.label } ),
						groupCount,
					] )
					: null;
				const wrap = el( 'div', { class: 'optikit-group' }, [ groupHeading, grid ] );
				const cards = ( group.modules || [] ).map( function ( module ) {
					const built = options.build( module );
					return { node: built.node, text: String( built.text || '' ).toLowerCase() };
				} );
				balance( stacks, cards );
				groups.push( { node: wrap, count: groupCount, cards: cards, stacks: stacks } );
				section.appendChild( wrap );
			} );
			sections.push( { node: section, item: item, counts: [ headCount, linkCount ], groups: groups } );
			root.appendChild( section );
		} );

		search.addEventListener( 'input', function () {
			const term = search.value.trim().toLowerCase();
			let visible = 0;
			sections.forEach( function ( section ) {
				let inSection = 0;
				section.groups.forEach( function ( group ) {
					let shown = 0;
					group.cards.forEach( function ( card ) {
						const match = '' === term || -1 !== card.text.indexOf( term );
						card.node.hidden = ! match;
						shown += match ? 1 : 0;
					} );
					group.node.hidden = 0 === shown;
					group.count.textContent = String( shown );
					balance( group.stacks, group.cards );
					inSection += shown;
				} );
				section.node.hidden = 0 === inSection;
				section.item.hidden = 0 === inSection;
				section.counts.forEach( function ( node ) {
					node.textContent = String( inSection );
				} );
				visible += inSection;
			} );
			empty.hidden = 0 !== visible;
		} );

		// The current category is marked in the bar while scrolling.
		if ( 'IntersectionObserver' in window ) {
			const observer = new window.IntersectionObserver( function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( ! entry.isIntersecting ) {
						return;
					}
					sections.forEach( function ( section ) {
						const link = section.item.firstChild;
						if ( section.node === entry.target ) {
							link.setAttribute( 'aria-current', 'location' );
						} else {
							link.removeAttribute( 'aria-current' );
						}
					} );
				} );
			}, { rootMargin: '-35% 0px -60% 0px' } );
			sections.forEach( function ( section ) {
				observer.observe( section.node );
			} );
		}

		root.insertBefore( nav, root.firstChild );
		if ( options.intro ) {
			root.insertBefore( el( 'p', { class: 'optikit-intro', text: options.intro } ), nav );
		}
		root.appendChild( empty );
	}

	function context( id ) {
		return {
			id: id,
			el: el,
			/**
			 * Adds a document listener that is removed when the tab is rebuilt
			 * (Refresh), so listeners do not pile up.
			 *
			 * @param {string}   type    Event name, e.g. optikit:module-changed.
			 * @param {Function} handler Handler.
			 */
			on: function ( type, handler ) {
				document.addEventListener( type, handler );
				( listeners[ id ] = listeners[ id ] || [] ).push( [ type, handler ] );
			},
			sprintf: sprintf,
			l10n: l10n,
			api: api,
			saveModule: saveModule,
			emit: emit,
			categoryView: function ( root, categories, options ) {
				categoryView( id, root, categories, options );
			},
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
				// A tab may prepare the target first, e.g. open a module's settings panel (ADR-0058).
				const detail = { id: hash, target: null };
				emit( 'optikit:reveal', detail );
				const target = detail.target || document.getElementById( hash );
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
		let hash = window.location.hash.slice( 1 );
		// &module=<id> opens that module's settings panel on the Modules tab (ADR-0058).
		const module = new URLSearchParams( window.location.search ).get( 'module' );
		if ( ! hash && module && /^[a-z0-9-]+$/.test( module ) ) {
			hash = 'optikit-settings-' + module;
		}
		show( config.current, false, /^[a-z0-9-]+$/.test( hash ) ? hash : '' );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
