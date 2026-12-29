/**
 * OptiKit screen, Features tab (ADR-0033, ADR-0040): one card per Feature
 * with an on/off switch and a real "Open" link to its own page.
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

	function card( ctx, feature, i18n ) {
		const el = ctx.el;
		const node = el( 'article', {
			class: 'optikit-card' + ( feature.enabled ? ' is-enabled' : '' ),
			attrs: { id: 'optikit-feature-' + feature.id },
		} );
		const status = el( 'p', { class: 'optikit-card__status', attrs: { 'aria-live': 'polite' } } );
		const open = el( 'a', {
			class: 'button button-primary optikit-feature__open',
			text: i18n.open,
			attrs: { href: feature.url, hidden: ! feature.enabled },
		} );
		const input = el( 'input', {
			class: 'optikit-switch__input',
			attrs: { type: 'checkbox', role: 'switch', 'aria-label': ctx.sprintf( i18n.enable, feature.name ) },
		} );
		const blocked = !! ( feature.problems && feature.problems.length );
		input.checked = !! feature.enabled;
		input.disabled = ! feature.enabled && blocked;
		input.addEventListener( 'change', function () {
			const wanted = input.checked;
			input.disabled = true;
			node.classList.add( 'is-saving' );
			status.textContent = ctx.l10n.saving;
			status.classList.remove( 'is-error' );
			ctx.api( 'optikit/v1/features/' + feature.id, 'POST', { enabled: wanted } )
				.then( function ( response ) {
					const on = !! response.enabled;
					input.checked = on;
					node.classList.toggle( 'is-enabled', on );
					open.hidden = ! on;
					status.textContent = on ? i18n.enabledNow : i18n.disabledNow;
				} )
				.catch( function ( error ) {
					input.checked = ! wanted;
					status.textContent = ( error && error.message ) || ctx.l10n.failed;
					status.classList.add( 'is-error' );
				} )
				.finally( function () {
					input.disabled = ! input.checked && blocked;
					node.classList.remove( 'is-saving' );
				} );
		} );
		// Scope badges (ADR-0044): languages, countries, currencies.
		const badges = ( feature.badges || [] ).map( function ( text ) {
			return el( 'span', { class: 'optikit-badge optikit-badge--language', text: text, attrs: { dir: 'auto', title: i18n.scope } } );
		} );
		node.appendChild( el( 'header', { class: 'optikit-card__header' }, [
			el( 'h3', { class: 'optikit-card__title', text: feature.name } ),
		].concat( badges, [
			el( 'label', { class: 'optikit-switch' }, [ input, el( 'span', { class: 'optikit-switch__track', attrs: { 'aria-hidden': 'true' } } ) ] ),
		] ) ) );
		node.appendChild( el( 'p', { class: 'optikit-card__description', text: feature.description } ) );
		if ( feature.note ) {
			node.appendChild( el( 'p', { class: 'optikit-card__note', text: feature.note } ) );
		}
		if ( blocked ) {
			node.appendChild( el( 'div', { class: 'optikit-card__problems', attrs: { role: 'note' } }, [
				el( 'p', { text: i18n.cannotOn } ),
				el( 'ul', {}, feature.problems.map( function ( text ) {
					return el( 'li', { text: text } );
				} ) ),
			] ) );
		}
		node.appendChild( el( 'footer', { class: 'optikit-card__footer' }, [
			status,
			feature.docsUrl ? el( 'a', { class: 'optikit-link', text: i18n.docs, attrs: { href: feature.docsUrl, target: '_blank' } }, [
				el( 'span', { class: 'screen-reader-text', text: ' ' + i18n.newTab } ),
			] ) : null,
			open,
		] ) );
		return node;
	}

	admin.registerTab( 'features', {
		mount: function ( root, data, ctx ) {
			const i18n = data.i18n || {};
			root.appendChild( ctx.el( 'p', { class: 'optikit-intro', text: i18n.intro } ) );
			const list = data.features || [];
			if ( ! list.length ) {
				root.appendChild( ctx.el( 'p', { class: 'optikit-empty', text: i18n.empty } ) );
				return;
			}
			root.appendChild( ctx.el( 'div', { class: 'optikit-cards' }, list.map( function ( feature ) {
				return card( ctx, feature, i18n );
			} ) ) );
		},
	} );
}() );
