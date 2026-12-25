/**
 * OptiKit screen, Pro tab: add-on status and its modules.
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

	admin.registerTab( 'pro', {
		mount: function ( root, data, ctx ) {
			const el = ctx.el;
			const i18n = data.i18n || {};
			const states = {};

			const hero = el( 'div', { class: 'optikit-hero' + ( data.active ? ' is-active' : '' ) }, [
				el( 'h3', { class: 'optikit-hero__title', text: data.active ? ctx.sprintf( i18n.activeTitle, data.version ) : i18n.inactiveTitle } ),
				el( 'p', { text: data.active ? i18n.activeText : i18n.inactiveText } ),
				data.active ? null : el( 'p', {}, [
					el( 'a', {
						class: 'button button-primary',
						text: i18n.learnMore,
						attrs: { href: data.proUrl, target: '_blank', rel: 'noopener noreferrer' },
					}, [ el( 'span', { class: 'screen-reader-text', text: ' ' + i18n.newTab } ) ] ),
				] ),
			] );
			root.appendChild( hero );

			if ( ! data.modules || ! data.modules.length ) {
				root.appendChild( el( 'p', { class: 'optikit-empty', text: i18n.none } ) );
				return;
			}

			const body = el( 'tbody' );
			data.modules.forEach( function ( module ) {
				const state = el( 'span', { class: 'optikit-state is-' + module.status, text: i18n[ module.status ] || module.status } );
				states[ module.id ] = state;
				body.appendChild(
					el( 'tr', {}, [
						el( 'td', {}, [ el( 'strong', { text: module.name } ), el( 'p', { class: 'description', text: module.description } ) ] ),
						el( 'td', { class: 'optikit-table__center', text: module.category } ),
						el( 'td', { class: 'optikit-table__center' }, [ state ] ),
					] )
				);
			} );
			root.appendChild(
				el( 'table', { class: 'widefat striped optikit-table' }, [
					el( 'thead', {}, [
						el( 'tr', {}, [
							el( 'th', { text: i18n.module, attrs: { scope: 'col' } } ),
							el( 'th', { text: i18n.category, attrs: { scope: 'col' } } ),
							el( 'th', { text: i18n.status, attrs: { scope: 'col' } } ),
						] ),
					] ),
					body,
				] )
			);

			document.addEventListener( 'optikit:module-changed', function ( event ) {
				const detail = event.detail || {};
				const state = states[ detail.id ];
				if ( state && state.isConnected ) {
					state.className = 'optikit-state is-' + ( detail.enabled ? 'on' : 'off' );
					state.textContent = detail.enabled ? i18n.on : i18n.off;
				}
			} );
		},
	} );
}() );
