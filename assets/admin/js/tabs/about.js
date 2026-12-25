/**
 * OptiKit screen, About & Help tab: versions, help and links.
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

	admin.registerTab( 'about', {
		mount: function ( root, data, ctx ) {
			const el = ctx.el;
			const i18n = data.i18n || {};

			const rows = el( 'tbody' );
			( data.versions || [] ).forEach( function ( item ) {
				rows.appendChild(
					el( 'tr', {}, [
						el( 'td', { text: item.name } ),
						el( 'td', { class: 'optikit-table__center' }, [ el( 'code', { text: item.version, attrs: { dir: 'ltr' } } ) ] ),
					] )
				);
			} );

			const help = el( 'ul', { class: 'optikit-list' } );
			( data.help || [] ).forEach( function ( line ) {
				help.appendChild( el( 'li', { text: line } ) );
			} );

			const links = el( 'ul', { class: 'optikit-list optikit-list--links' } );
			( data.links || [] ).forEach( function ( link ) {
				links.appendChild(
					el( 'li', {}, [
						el( 'a', {
							class: 'optikit-link',
							text: link.label,
							attrs: { href: link.url, target: '_blank', rel: 'noopener noreferrer' },
						}, [ el( 'span', { class: 'screen-reader-text', text: ' ' + i18n.newTab } ) ] ),
					] )
				);
			} );

			root.appendChild(
				el( 'div', { class: 'optikit-cards optikit-cards--wide' }, [
					el( 'section', { class: 'optikit-card' }, [
						el( 'h3', { class: 'optikit-card__title', text: i18n.help } ),
						help,
					] ),
					el( 'section', { class: 'optikit-card' }, [
						el( 'h3', { class: 'optikit-card__title', text: i18n.versions } ),
						el( 'table', { class: 'widefat striped optikit-table' }, [
							el( 'thead', {}, [
								el( 'tr', {}, [
									el( 'th', { text: i18n.component, attrs: { scope: 'col' } } ),
									el( 'th', { text: i18n.version, attrs: { scope: 'col' } } ),
								] ),
							] ),
							rows,
						] ),
						el( 'h3', { class: 'optikit-card__title', text: i18n.links } ),
						links,
					] ),
				] )
			);
		},
	} );
}() );
