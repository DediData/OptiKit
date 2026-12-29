/**
 * OptiKit screen, Modules tab: cards grouped by category (ADR-0022) with on/off switches.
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
					// Notices of listeners, e.g. "Sahel was downloaded and installed" (optikit_module_saved_notices).
					status.textContent = [ on ? i18n.enabledNow : i18n.disabledNow ].concat( ( response.notices || [] ).map( function ( notice ) {
						return notice.message;
					} ) ).join( ' ' );
					status.classList.toggle( 'is-error', ( response.notices || [] ).some( function ( notice ) {
						return 'error' === notice.type;
					} ) );
					ctx.emit( 'optikit:module-changed', { id: module.id, enabled: on } );
					if ( ( response.notices || [] ).length ) {
						ctx.emit( 'optikit:fonts-changed', { id: module.id } );
					}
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
		const planned = 'planned' === module.lock;
		if ( module.locked ) {
			classes.push( 'is-locked' );
		}
		if ( planned ) {
			classes.push( 'is-planned' );
		}
		const node = el( 'article', {
			class: classes.join( ' ' ),
			attrs: { id: 'optikit-module-' + module.id, 'data-module': module.id },
		} );
		const status = el( 'p', { class: 'optikit-card__status', attrs: { 'aria-live': 'polite' } } );
		// Language modules (ADR-0021): one badge per language, e.g. "فارسی / Persian".
		const languages = ( module.languages || [] ).map( function ( language ) {
			return el( 'span', {
				class: 'optikit-badge optikit-badge--language',
				text: language,
				attrs: { dir: 'auto', title: i18n.language },
			} );
		} );
		const header = el( 'header', { class: 'optikit-card__header' }, [
			el( 'h3', { class: 'optikit-card__title', text: module.name } ),
			'pro' === module.tier ? el( 'span', { class: 'optikit-badge optikit-badge--pro', text: i18n.pro } ) : null,
			// Not built yet, free or Pro (ADR-0050): a compact "Coming soon" badge instead of the switch.
			planned ? el( 'span', {
				class: 'optikit-state is-planned optikit-card__soon',
				attrs: { title: i18n.plannedHint },
			}, [
				el( 'span', { class: 'dashicons dashicons-clock', attrs: { 'aria-hidden': 'true' } } ),
				el( 'span', { text: i18n.planned } ),
			] ) : null,
		].concat( languages, [
			module.locked ? null : switchControl( ctx, module, i18n, node, status ),
		] ) );
		node.appendChild( header );
		node.appendChild( el( 'p', { class: 'optikit-card__description', text: module.description } ) );
		if ( module.addon ) {
			node.appendChild( el( 'p', { class: 'optikit-card__source', text: ctx.sprintf( i18n.from, module.addon ) } ) );
		}
		if ( module.languageNote ) {
			node.appendChild( el( 'p', { class: 'optikit-card__note', text: module.languageNote } ) );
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
		// Optional documentation link (metadata docs_url, https only, ADR-0023); opens in a new tab.
		const docs = module.docsUrl
			? el( 'a', {
				class: 'optikit-link optikit-card__docs',
				text: i18n.docs,
				attrs: { href: module.docsUrl, target: '_blank', rel: 'noopener noreferrer' },
			}, [ el( 'span', { class: 'screen-reader-text', text: ' ' + i18n.newTab } ) ] )
			: null;
		if ( planned ) {
			// Planned (ADR-0048, ADR-0050): the header badge says it all; no upgrade offer.
			if ( docs ) {
				footer.appendChild( docs );
			}
		} else if ( module.locked ) {
			// Upgrade offers exist only without OptiKit Pro (ADR-0049).
			footer.appendChild(
				el( 'p', { class: 'optikit-card__locked' }, [
					el( 'span', { class: 'dashicons dashicons-lock', attrs: { 'aria-hidden': 'true' } } ),
					el( 'span', { text: i18n.locked } ),
					'pro' === module.lock ? ' ' : null,
					'pro' === module.lock ? el( 'a', {
						class: 'optikit-link',
						text: i18n.upgrade,
						attrs: { href: data.proUrl, target: '_blank', rel: 'noopener noreferrer' },
					}, [ el( 'span', { class: 'screen-reader-text', text: ' ' + i18n.newTab } ) ] ) : null,
				] )
			);
			if ( docs ) {
				footer.appendChild( docs );
			}
		} else {
			footer.appendChild( status );
			if ( docs ) {
				footer.appendChild( docs );
			}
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
		if ( footer.firstChild ) {
			node.appendChild( footer );
		}
		return node;
	}

	admin.registerTab( 'modules', {
		mount: function ( root, data, ctx ) {
			// Grouped by category with a sticky category bar and search (ADR-0022).
			ctx.categoryView( root, data.categories || [], {
				prefix: 'optikit-cat-',
				intro: ( data.i18n || {} ).intro,
				i18n: data.i18n || {},
				build: function ( module ) {
					return {
						node: card( ctx, module, data ),
						text: module.name + ' ' + module.description + ' ' + ( module.languages || [] ).join( ' ' ),
					};
				},
			} );
		},
	} );
}() );
