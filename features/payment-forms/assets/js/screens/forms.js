/**
 * Payment Forms page, Forms tab: list of forms with real links to edit a
 * form and to its payments, shortcode copy, delete.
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

	function notices( el, list ) {
		return ( list || [] ).map( function ( notice ) {
			return el( 'div', { class: 'notice notice-' + notice.type + ' inline' }, [ el( 'p', {}, [
				notice.text + ' ',
				notice.link ? el( 'a', { text: notice.linkText, attrs: { href: notice.link } } ) : null,
			] ) ] );
		} );
	}

	admin.registerTab( 'forms', {
		mount: function ( root, data, ctx ) {
			const el = ctx.el;
			const i18n = data.i18n || {};
			const status = el( 'p', { class: 'optikit-form__status', attrs: { 'aria-live': 'polite' } } );
			const columns = [ i18n.id, i18n.title, i18n.amount, i18n.status, i18n.shortcode, i18n.paid, i18n.actions ];
			const body = el( 'tbody' );

			function copyButton( text ) {
				const button = el( 'button', { class: 'button button-small', text: i18n.copy, attrs: { type: 'button', 'aria-label': i18n.copy + ' ' + text } } );
				button.addEventListener( 'click', function () {
					if ( navigator.clipboard ) {
						navigator.clipboard.writeText( text ).then( function () {
							button.textContent = i18n.copied;
						} );
					}
				} );
				return button;
			}

			function row( form ) {
				const remove = el( 'button', { class: 'button-link optikit-link-danger', text: i18n.delete, attrs: { type: 'button' } } );
				const tr = el( 'tr', {}, [
					el( 'td', { class: 'optikit-table__center', text: String( form.id ) } ),
					el( 'td', {}, [ el( 'strong', {}, [ el( 'a', { text: form.title, attrs: { href: form.editUrl } } ) ] ), el( 'p', { class: 'description', text: form.mode } ) ] ),
					el( 'td', { class: 'optikit-table__center', text: form.amount } ),
					el( 'td', { class: 'optikit-table__center' }, [ el( 'span', { class: 'optikit-state' + ( form.active ? ' is-on' : '' ), text: form.active ? i18n.active : i18n.inactive } ) ] ),
					el( 'td', { class: 'optikit-table__center' }, [ el( 'code', { text: form.shortcode, attrs: { dir: 'ltr' } } ), ' ', copyButton( form.shortcode ) ] ),
					el( 'td', { class: 'optikit-table__center' }, [ el( 'span', { text: form.paid } ), el( 'p', { class: 'description', text: form.total } ) ] ),
					el( 'td', { class: 'optikit-table__center optikit-row-actions' }, [
						el( 'a', { text: i18n.edit, attrs: { href: form.editUrl } } ),
						' | ',
						el( 'a', { text: i18n.payments, attrs: { href: form.payments } } ),
						' | ',
						remove,
					] ),
				] );
				remove.addEventListener( 'click', function () {
					// eslint-disable-next-line no-alert
					if ( ! window.confirm( ctx.sprintf( i18n.confirm, form.title ) ) ) {
						return;
					}
					remove.disabled = true;
					ctx.api( 'optikit/v1/payment-forms/forms/' + form.id, 'DELETE' ).then( function () {
						tr.remove();
						status.classList.remove( 'is-error' );
						status.textContent = i18n.deleted;
						if ( ! body.children.length ) {
							render( [] );
						}
					} ).catch( function ( error ) {
						remove.disabled = false;
						status.textContent = ( error && error.message ) || ctx.l10n.failed;
						status.classList.add( 'is-error' );
					} );
				} );
				return tr;
			}

			function render( forms ) {
				body.replaceChildren.apply( body, forms.length ? forms.map( row ) : [ el( 'tr', {}, [ el( 'td', { class: 'optikit-empty', text: i18n.empty, attrs: { colspan: columns.length } } ) ] ) ] );
			}

			notices( el, data.notices ).forEach( function ( node ) {
				root.appendChild( node );
			} );
			root.appendChild( el( 'p', { class: 'optikit-intro', text: i18n.intro } ) );
			root.appendChild( el( 'p', {}, [ el( 'a', { class: 'button button-primary', text: i18n.add, attrs: { href: data.addUrl } } ), ' ', status ] ) );
			root.appendChild( el( 'div', { class: 'optikit-table-wrap' }, [ el( 'table', { class: 'widefat striped optikit-table optikit-pf-list' }, [
				el( 'thead', {}, [ el( 'tr', {}, columns.map( function ( text ) {
					return el( 'th', { text: text, attrs: { scope: 'col' } } );
				} ) ) ] ),
				body,
			] ) ] ) );
			render( data.forms || [] );
		},
	} );
}() );
