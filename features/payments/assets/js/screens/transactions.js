/**
 * Payment Gateways page, Transactions tab: filterable, paged list of
 * payments; each row opens its details and log in place.
 * Builds DOM with safe APIs only (ADR-0007).
 *
 * @package Optikit
 */

( function () {
	'use strict';

	const admin = window.optikitAdmin;
	if ( ! admin ) {
		return;
	}

	const STATE_CLASS = { paid: 'is-on', failed: 'is-error', cancelled: '', redirected: 'is-locked', verifying: 'is-locked', pending: '' };

	function statusLabel( data, id ) {
		const found = ( data.statuses || [] ).filter( function ( status ) {
			return status.id === id;
		} )[ 0 ];
		return found ? found.label : id;
	}

	admin.registerTab( 'transactions', {
		mount: function ( root, data, ctx ) {
			const el = ctx.el;
			const i18n = data.i18n || {};
			// A real link may preselect the source: …&tab=transactions&for=<consumer>[:<ref>] (e.g. a payment form).
			const initial = new URLSearchParams( window.location.search ).get( 'for' ) || '';
			const query = { page: 1, status: '', gateway: '', search: '', source: /^[a-z0-9-]+(:[A-Za-z0-9_-]{1,64})?$/.test( initial ) ? initial : '' };

			function select( label, options, key ) {
				const id = 'optikit-tx-' + key;
				const node = el( 'select', { attrs: { id: id } }, [ el( 'option', { text: i18n.all, attrs: { value: '' } } ) ].concat( options.map( function ( option ) {
					return el( 'option', { text: option.label, attrs: { value: option.id } } );
				} ) ) );
				return { node: node, wrap: el( 'div', { class: 'optikit-field' }, [ el( 'label', { class: 'optikit-field__label', text: label, attrs: { for: id } } ), node ] ) };
			}
			const status = select( i18n.status, data.statuses || [], 'status' );
			const gateway = select( i18n.gateway, data.gateways || [], 'gateway' );
			const source = select( i18n.source, data.sources || [], 'source' );
			if ( query.source && ! ( data.sources || [] ).some( function ( item ) {
				return item.id === query.source;
			} ) ) {
				source.node.appendChild( el( 'option', { text: query.source, attrs: { value: query.source } } ) );
			}
			source.node.value = query.source;
			const search = el( 'input', { attrs: { type: 'search', id: 'optikit-tx-search', dir: 'ltr', maxlength: 100, placeholder: i18n.search, 'aria-label': i18n.search } } );
			const filter = el( 'button', { class: 'button', text: i18n.filter, attrs: { type: 'submit' } } );
			const form = el( 'form', { class: 'optikit-tx__filters' }, [ status.wrap, gateway.wrap, source.wrap, el( 'div', { class: 'optikit-field' }, [ el( 'label', { class: 'optikit-field__label', text: i18n.search, attrs: { for: 'optikit-tx-search' } } ), search ] ), filter ] );
			const body = el( 'tbody' );
			const pager = el( 'nav', { class: 'optikit-tx__pager', attrs: { 'aria-label': i18n.pageOf } } );
			const columns = [ i18n.id, i18n.date, i18n.gateway, i18n.for, i18n.amount, i18n.status, i18n.reference, '' ];
			const table = el( 'table', { class: 'widefat striped optikit-table optikit-tx' }, [
				el( 'thead', {}, [ el( 'tr', {}, columns.map( function ( text ) {
					return el( 'th', { text: text, attrs: { scope: 'col' } } );
				} ) ) ] ),
				body,
			] );

			function detail( row, item ) {
				const cell = el( 'td', { attrs: { colspan: columns.length } } );
				const tr = el( 'tr', { class: 'optikit-tx__detail' }, [ cell ] );
				cell.appendChild( el( 'p', { class: 'optikit-loading', text: ctx.l10n.loading } ) );
				function show( full ) {
					const facts = [
						[ i18n.authority, full.authority ],
						[ i18n.card, full.card ],
						[ i18n.error, full.error ],
					].filter( function ( pair ) {
						return pair[ 1 ];
					} );
					const details = ( full.details || [] ).map( function ( pair ) {
						return [ pair.label, pair.value ];
					} );
					const parts = [
						details.length ? el( 'h4', { text: i18n.payer } ) : null,
						details.length ? el( 'dl', { class: 'optikit-tx__facts' }, details.reduce( function ( list, pair ) {
							return list.concat( [ el( 'dt', { text: pair[ 0 ] } ), el( 'dd', { text: pair[ 1 ], attrs: { dir: 'auto' } } ) ] );
						}, [] ) ) : null,
						el( 'dl', { class: 'optikit-tx__facts' }, facts.reduce( function ( list, pair ) {
							return list.concat( [ el( 'dt', { text: pair[ 0 ] } ), el( 'dd', { text: pair[ 1 ], attrs: { dir: 'ltr' } } ) ] );
						}, [] ) ),
						el( 'h4', { text: i18n.log } ),
						el( 'ol', { class: 'optikit-tx__log' }, ( full.logs || [] ).map( function ( line ) {
							const extra = Object.keys( line.context || {} ).map( function ( key ) {
								return key + '=' + String( line.context[ key ] );
							} ).join( ' ' );
							return el( 'li', { class: 'is-' + line.level }, [
								el( 'time', { text: line.time, attrs: { dir: 'ltr' } } ),
								' ',
								el( 'strong', { text: line.event } ),
								' ',
								el( 'span', { text: line.message, attrs: { dir: 'auto' } } ),
								extra ? el( 'code', { text: extra, attrs: { dir: 'ltr' } } ) : null,
							] );
						} ) ),
					];
					if ( full.canCheck ) {
						const out = el( 'span', { class: 'optikit-form__status', attrs: { 'aria-live': 'polite' } } );
						const button = el( 'button', { class: 'button', text: i18n.check, attrs: { type: 'button' } } );
						button.addEventListener( 'click', function () {
							button.disabled = true;
							out.textContent = i18n.checking;
							ctx.api( 'optikit/v1/payments/transactions/' + item.id + '/check', 'POST' ).then( function ( fresh ) {
								const freshRow = buildRow( fresh );
								row.replaceWith( freshRow );
								tr.remove();
								freshRow.querySelector( 'button' ).click();
							} ).catch( function ( error ) {
								out.textContent = ( error && error.message ) || ctx.l10n.failed;
								button.disabled = false;
							} );
						} );
						parts.push( el( 'p', {}, [ button, ' ', out ] ) );
					}
					cell.replaceChildren.apply( cell, parts.filter( Boolean ) );
				}
				ctx.api( 'optikit/v1/payments/transactions/' + item.id, 'GET' ).then( show ).catch( function ( error ) {
					cell.replaceChildren( el( 'p', { class: 'optikit-field__error', text: ( error && error.message ) || ctx.l10n.loadError } ) );
				} );
				return tr;
			}

			function buildRow( item ) {
				let open = null;
				const toggle = el( 'button', { class: 'button-link', text: i18n.details, attrs: { type: 'button', 'aria-expanded': 'false' } } );
				const row = el( 'tr', {}, [
					el( 'td', { class: 'optikit-table__center', text: String( item.id ) } ),
					el( 'td', { class: 'optikit-table__center' }, [ el( 'time', { text: item.dateLocal, attrs: { datetime: item.date + 'Z', dir: 'auto' } } ) ] ),
					el( 'td', { text: item.gatewayName } ),
					el( 'td', {}, [
						item.consumer + ' ',
						item.editUrl ? el( 'a', { text: '#' + item.ref, attrs: { href: item.editUrl, dir: 'ltr' } } ) : el( 'span', { text: item.ref ? '#' + item.ref : '', attrs: { dir: 'ltr' } } ),
					] ),
					el( 'td', { class: 'optikit-table__center', text: item.amountText } ),
					el( 'td', { class: 'optikit-table__center' }, [
						el( 'span', { class: 'optikit-state ' + ( STATE_CLASS[ item.status ] || '' ), text: statusLabel( data, item.status ) } ),
						// Test-mode payments carry a badge: no real money (ADR-0052).
						item.test ? ' ' : false,
						item.test ? el( 'span', { class: 'optikit-state is-planned', text: i18n.test || 'Test', attrs: { title: i18n.testHelp || '' } } ) : false,
					] ),
					el( 'td', { class: 'optikit-table__center' }, [ item.reference ? el( 'code', { text: item.reference, attrs: { dir: 'ltr' } } ) : el( 'span', { class: 'optikit-muted', text: '—' } ) ] ),
					el( 'td', { class: 'optikit-table__center' }, [ toggle ] ),
				] );
				toggle.addEventListener( 'click', function () {
					if ( open ) {
						open.remove();
						open = null;
						toggle.textContent = i18n.details;
						toggle.setAttribute( 'aria-expanded', 'false' );
						return;
					}
					open = detail( row, item );
					row.after( open );
					toggle.textContent = i18n.hide;
					toggle.setAttribute( 'aria-expanded', 'true' );
				} );
				return row;
			}

			function render( list ) {
				const items = list.items || [];
				body.replaceChildren.apply( body, items.length ? items.map( buildRow ) : [ el( 'tr', {}, [ el( 'td', { class: 'optikit-empty', text: i18n.empty, attrs: { colspan: columns.length } } ) ] ) ] );
				const prev = el( 'button', { class: 'button', text: i18n.previous, attrs: { type: 'button', disabled: list.page <= 1 } } );
				const next = el( 'button', { class: 'button', text: i18n.next, attrs: { type: 'button', disabled: list.page >= list.pages } } );
				prev.addEventListener( 'click', function () {
					load( list.page - 1 );
				} );
				next.addEventListener( 'click', function () {
					load( list.page + 1 );
				} );
				const info = String( i18n.pageOf || '' ).replace( '%1$s', String( list.page ) ).replace( '%2$s', String( list.pages ) ).replace( '%3$s', String( list.total ) );
				pager.replaceChildren( prev, el( 'span', { text: info } ), next );
			}

			function load( page ) {
				query.page = page;
				root.setAttribute( 'aria-busy', 'true' );
				const params = new URLSearchParams( { page: String( page ), per_page: String( data.perPage || 20 ) } );
				[ 'status', 'gateway', 'search' ].forEach( function ( key ) {
					if ( query[ key ] ) {
						params.set( key, query[ key ] );
					}
				} );
				if ( query.source ) {
					const split = query.source.split( ':' );
					params.set( 'consumer', split[ 0 ] );
					if ( split[ 1 ] ) {
						params.set( 'ref', split[ 1 ] );
					}
				}
				return ctx.api( 'optikit/v1/payments/transactions?' + params.toString(), 'GET' ).then( render ).catch( function ( error ) {
					body.replaceChildren( el( 'tr', {}, [ el( 'td', { class: 'optikit-field__error', text: ( error && error.message ) || ctx.l10n.loadError, attrs: { colspan: columns.length } } ) ] ) );
				} ).finally( function () {
					root.removeAttribute( 'aria-busy' );
				} );
			}

			form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();
				query.status = status.node.value;
				query.gateway = gateway.node.value;
				query.source = source.node.value;
				query.search = search.value.trim();
				load( 1 );
			} );

			root.appendChild( form );
			root.appendChild( el( 'div', { class: 'optikit-table-wrap' }, [ table ] ) );
			root.appendChild( pager );
			if ( query.source ) {
				load( 1 );
			} else {
				render( data.list || { items: [], page: 1, pages: 1, total: 0 } );
			}
		},
	} );
}() );
