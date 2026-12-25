/**
 * OptiKit screen, Modules tab: cards by category with on/off switches.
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

	function switchControl( ctx, module, i18n, card, status ) {
		const el = ctx.el;
		const input = el( 'input', {
			class: 'optikit-switch__input',
			attrs: {
				type: 'checkbox',
				role: 'switch',
				'aria-label': ctx.sprintf( i18n.enable, module.name ),
			},
		} );
		input.checked = !! module.enabled;
		// Requirements or conflicts not met: it cannot be turned on (it can always be turned off).
		input.disabled = ! module.enabled && !! ( module.problems && module.problems.length );
		input.addEventListener( 'change', function () {
			const wanted = input.checked;
			input.disabled = true;
			card.classList.add( 'is-saving' );
			status.textContent = ctx.l10n.saving;
			ctx.saveModule( module.id, { enabled: wanted } )
				.then( function ( response ) {
					const on = !! response.enabled;
					input.checked = on;
					card.classList.toggle( 'is-enabled', on );
					status.textContent = on ? i18n.enabledNow : i18n.disabledNow;
					ctx.emit( 'optikit:module-changed', { id: module.id, enabled: on } );
					// Requirements of other modules may have changed: they are re-checked on the next load or Refresh.
				} )
				.catch( function ( error ) {
					input.checked = ! wanted;
					status.textContent = ( error && error.message ) || ctx.l10n.failed;
				} )
				.finally( function () {
					input.disabled = ! input.checked && !! ( module.problems && module.problems.length );
					card.classList.remove( 'is-saving' );
				} );
		} );
		return el( 'label', { class: 'optikit-switch' }, [ input, el( 'span', { class: 'optikit-switch__track', attrs: { 'aria-hidden': 'true' } } ) ] );
	}

	function card( ctx, module, data ) {
		const el = ctx.el;
		const i18n = data.i18n;
		const classes = [ 'optikit-card' ];
		if ( module.enabled ) {
			classes.push( 'is-enabled' );
		}
		if ( module.locked ) {
			classes.push( 'is-locked' );
		}
		const node = el( 'article', {
			class: classes.join( ' ' ),
			attrs: { id: 'optikit-module-' + module.id, 'data-module': module.id },
		} );
		const status = el( 'p', { class: 'optikit-card__status', attrs: { 'aria-live': 'polite' } } );
		const header = el( 'header', { class: 'optikit-card__header' }, [
			el( 'h3', { class: 'optikit-card__title', text: module.name } ),
			'pro' === module.tier ? el( 'span', { class: 'optikit-badge optikit-badge--pro', text: i18n.pro } ) : null,
			module.locked ? null : switchControl( ctx, module, i18n, node, status ),
		] );
		node.appendChild( header );
		node.appendChild( el( 'p', { class: 'optikit-card__description', text: module.description } ) );
		if ( module.addon ) {
			node.appendChild( el( 'p', { class: 'optikit-card__source', text: ctx.sprintf( i18n.from, module.addon ) } ) );
		}
		if ( module.problems && module.problems.length ) {
			node.appendChild(
				el( 'div', { class: 'optikit-card__problems', attrs: { role: 'note' } }, [
					el( 'p', { text: module.enabled ? i18n.notRunning : i18n.cannotOn } ),
					el( 'ul', {}, module.problems.map( function ( text ) {
						return el( 'li', { text: text } );
					} ) ),
				] )
			);
		}

		const footer = el( 'footer', { class: 'optikit-card__footer' } );
		if ( module.locked ) {
			footer.appendChild(
				el( 'p', { class: 'optikit-card__locked' }, [
					el( 'span', { class: 'dashicons dashicons-lock', attrs: { 'aria-hidden': 'true' } } ),
					el( 'span', { text: i18n.locked } ),
					' ',
					el( 'a', {
						class: 'optikit-link',
						text: i18n.upgrade,
						attrs: { href: data.proUrl, target: '_blank', rel: 'noopener noreferrer' },
					}, [ el( 'span', { class: 'screen-reader-text', text: ' ' + i18n.newTab } ) ] ),
				] )
			);
		} else {
			footer.appendChild( status );
			if ( module.hasSettings ) {
				footer.appendChild(
					el( 'a', {
						class: 'optikit-link',
						text: i18n.settings,
						attrs: {
							href: data.settingsUrl + '#optikit-settings-' + module.id,
							'data-optikit-tab': 'settings',
						},
					} )
				);
			}
		}
		node.appendChild( footer );
		return node;
	}

	admin.registerTab( 'modules', {
		mount: function ( root, data, ctx ) {
			const el = ctx.el;
			const i18n = data.i18n || {};
			const sections = [];
			const empty = el( 'p', { class: 'optikit-empty', text: i18n.noMatch, attrs: { hidden: true } } );

			const search = el( 'input', {
				class: 'optikit-search',
				attrs: { type: 'search', 'aria-label': i18n.search, placeholder: i18n.search, dir: 'auto' },
			} );
			search.addEventListener( 'input', function () {
				const term = search.value.trim().toLowerCase();
				let visible = 0;
				sections.forEach( function ( section ) {
					let shown = 0;
					section.cards.forEach( function ( item ) {
						const match = '' === term || -1 !== item.text.indexOf( term );
						item.node.hidden = ! match;
						shown += match ? 1 : 0;
					} );
					section.node.hidden = 0 === shown;
					visible += shown;
				} );
				empty.hidden = 0 !== visible;
			} );

			root.appendChild(
				el( 'div', { class: 'optikit-intro-row' }, [ el( 'p', { class: 'optikit-intro', text: i18n.intro } ), search ] )
			);

			( data.categories || [] ).forEach( function ( category ) {
				const headingId = 'optikit-cat-' + category.id;
				const grid = el( 'div', { class: 'optikit-cards' } );
				const section = el( 'section', { class: 'optikit-category', attrs: { 'aria-labelledby': headingId } }, [
					el( 'h3', { class: 'optikit-category__title', text: category.label, attrs: { id: headingId } } ),
					grid,
				] );
				const cards = [];
				( category.modules || [] ).forEach( function ( module ) {
					const node = card( ctx, module, data );
					grid.appendChild( node );
					cards.push( { node: node, text: ( module.name + ' ' + module.description ).toLowerCase() } );
				} );
				sections.push( { node: section, cards: cards } );
				root.appendChild( section );
			} );
			root.appendChild( empty );
		},
	} );
}() );
