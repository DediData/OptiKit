/**
 * OptiKit screen, Fonts tab: the font library (ADR-0034). Lists the fonts of
 * the scripts available on this site with their state, size and use; installs
 * (downloads and checks) and deletes fonts through optikit/v1/fonts.
 * Builds DOM with safe APIs only (ADR-0007). Previews of installed fonts are
 * loaded with the FontFace API from the site's own font files.
 *
 * @package Optikit
 */

( function () {
	'use strict';

	const admin = window.optikitAdmin;
	if ( ! admin ) {
		return;
	}

	const ORDER = [ 'latin', 'arabic', 'hebrew', 'other' ];
	const FAMILY = /^OptiKit [A-Za-z0-9 ]+$/;
	const RANGE = /^[U+0-9A-Fa-f, ?-]+$/;
	const WEIGHT = /^\d{3}( \d{3})?$/;
	const loaded = {};

	/**
	 * Loads an installed font for its preview (same-origin files only).
	 *
	 * @param {Object} font Font state.
	 * @return {boolean} Whether the family can be used.
	 */
	function preview( font ) {
		if ( ! window.FontFace || ! document.fonts || ! FAMILY.test( font.family || '' ) || ! ( font.faces || [] ).length ) {
			return false;
		}
		if ( loaded[ font.family ] ) {
			return true;
		}
		let ok = false;
		font.faces.forEach( function ( face ) {
			let url;
			try {
				url = new URL( face.url, window.location.href );
			} catch ( e ) {
				return;
			}
			if ( url.origin !== window.location.origin || ! /\.woff2$/.test( url.pathname ) || ! RANGE.test( face.range ) || ! WEIGHT.test( face.weight ) ) {
				return;
			}
			const fontFace = new window.FontFace( font.family, 'url(' + JSON.stringify( url.href ) + ') format("woff2")', {
				weight: face.weight,
				unicodeRange: face.range,
				display: 'swap',
			} );
			document.fonts.add( fontFace );
			fontFace.load().catch( function () {} );
			ok = true;
		} );
		loaded[ font.family ] = ok;
		return ok;
	}

	function stateBadge( ctx, font, i18n ) {
		const classes = {
			bundled: ' is-on',
			installed: ' is-on',
			damaged: ' is-locked',
			orphan: ' is-locked',
		};
		return ctx.el( 'span', { class: 'optikit-state' + ( classes[ font.state ] || '' ), text: i18n[ font.state ] || font.state } );
	}

	function usage( ctx, font, i18n ) {
		const el = ctx.el;
		const used = font.usedBy || [];
		const selected = font.selectedBy || [];
		if ( ! used.length && ! selected.length ) {
			return el( 'span', { class: 'optikit-muted', text: i18n.notUsed } );
		}
		return el( 'ul', { class: 'optikit-font__usage' }, used.map( function ( name ) {
			return el( 'li', {}, [ el( 'strong', { text: name } ) ] );
		} ).concat( selected.map( function ( name ) {
			return el( 'li', { class: 'optikit-muted', text: ctx.sprintf( i18n.selectedOff, name ) } );
		} ) ) );
	}

	admin.registerTab( 'fonts', {
		mount: function ( root, data, ctx ) {
			const el = ctx.el;
			const i18n = data.i18n || {};
			const samples = data.samples || {};
			const status = el( 'p', { class: 'optikit-form__status optikit-fonts__status', attrs: { 'aria-live': 'polite' } } );
			const body = el( 'div', { class: 'optikit-fonts' } );
			let busy = false;

			function setStatus( text, isError ) {
				status.textContent = text || '';
				status.classList.toggle( 'is-error', !! isError );
			}

			function act( font, method, path, progress, done ) {
				if ( busy ) {
					return;
				}
				busy = true;
				root.classList.add( 'is-busy' );
				setStatus( progress, false );
				ctx.api( data.rest + '/' + font.slug + path, method )
					.then( function ( response ) {
						render( response.fonts || [] );
						setStatus( ctx.sprintf( done, font.name ), false );
					} )
					.catch( function ( error ) {
						setStatus( ( error && error.message ) || ctx.l10n.failed, true );
					} )
					.finally( function () {
						busy = false;
						root.classList.remove( 'is-busy' );
					} );
			}

			function actions( font ) {
				const buttons = [];
				if ( 'available' === font.state || 'damaged' === font.state ) {
					buttons.push( el( 'button', {
						class: 'available' === font.state ? 'button button-primary' : 'button',
						text: 'available' === font.state ? i18n.install : i18n.repair,
						attrs: { type: 'button', disabled: !! data.problem, 'aria-label': ( 'available' === font.state ? i18n.install : i18n.repair ) + ' ' + font.name },
						on: {
							click: function () {
								act( font, 'POST', '/install', i18n.installing, i18n.installedNow );
							},
						},
					} ) );
				}
				if ( 'installed' === font.state || 'damaged' === font.state || 'orphan' === font.state ) {
					const inUse = ( font.usedBy || [] ).length > 0;
					buttons.push( el( 'button', {
						class: 'button button-link-delete optikit-font__delete',
						text: i18n.delete,
						attrs: { type: 'button', disabled: inUse, title: inUse ? i18n.inUse : null, 'aria-label': i18n.delete + ' ' + font.name },
						on: {
							click: function () {
								// eslint-disable-next-line no-alert -- A plain confirmation before deleting files, like core's delete links.
								if ( window.confirm( ctx.sprintf( i18n.confirmDelete, font.name ) ) ) {
									act( font, 'DELETE', '', i18n.deleting, i18n.deletedNow );
								}
							},
						},
					} ) );
				}
				if ( 'bundled' === font.state ) {
					buttons.push( el( 'span', { class: 'optikit-muted', text: i18n.includedNote } ) );
				}
				return el( 'div', { class: 'optikit-font__actions' }, buttons );
			}

			function row( font ) {
				const sample = el( 'p', { class: 'optikit-font__sample', text: samples[ font.script ] || '', attrs: { dir: 'auto', lang: 'arabic' === font.script ? 'fa' : null } } );
				if ( preview( font ) ) {
					// Set through the CSSOM (not a style attribute); the family name is checked above.
					// Important: the admin font of the font modules is applied with !important.
					sample.style.setProperty( 'font-family', '"' + font.family + '", sans-serif', 'important' );
				} else {
					sample.classList.add( 'is-placeholder' );
				}
				const meta = [];
				if ( i18n.styles && i18n.styles[ font.style ] ) {
					meta.push( el( 'span', { text: i18n.styles[ font.style ] } ) );
				}
				if ( font.license ) {
					meta.push( el( 'span', { text: i18n.license + ': ' + font.license, attrs: { dir: 'ltr' } } ) );
				}
				if ( font.upstream ) {
					meta.push( el( 'a', { class: 'optikit-link', text: i18n.project, attrs: { href: font.upstream, target: '_blank' } } ) );
				}
				const cells = [
					el( 'td', { class: 'optikit-font__name' }, [
						el( 'strong', { text: font.name, attrs: { dir: 'ltr' } } ),
						font.slug && 'orphan' !== font.state ? sample : null,
						el( 'p', { class: 'optikit-font__meta' }, meta ),
						font.error ? el( 'p', { class: 'optikit-field__error', text: font.error, attrs: { role: 'alert' } } ) : null,
					] ),
					el( 'td', { class: 'optikit-table__center' }, [ stateBadge( ctx, font, i18n ) ] ),
					el( 'td', {}, [ usage( ctx, font, i18n ) ] ),
					el( 'td', { class: 'optikit-table__center' }, [
						'available' === font.state
							? el( 'span', { class: 'optikit-muted', text: ctx.sprintf( i18n.download, font.sizeText ) } )
							: el( 'span', { text: font.sizeText } ),
					] ),
					el( 'td', { class: 'optikit-table__center' }, [ actions( font ) ] ),
				];
				return el( 'tr', { class: 'optikit-font is-' + font.state, attrs: { 'data-font': font.slug } }, cells );
			}

			function render( fonts ) {
				while ( body.firstChild ) {
					body.removeChild( body.firstChild );
				}
				let total = 0;
				const groups = {};
				fonts.forEach( function ( font ) {
					if ( 'installed' === font.state || 'damaged' === font.state || 'orphan' === font.state ) {
						total += font.diskSize || 0;
					}
					( groups[ font.script ] = groups[ font.script ] || [] ).push( font );
				} );
				if ( ! fonts.length ) {
					body.appendChild( el( 'p', { class: 'optikit-empty', text: i18n.empty } ) );
					return;
				}
				ORDER.forEach( function ( script ) {
					if ( ! groups[ script ] ) {
						return;
					}
					const id = 'optikit-fonts-' + script;
					body.appendChild( el( 'section', { class: 'optikit-fonts__group', attrs: { 'aria-labelledby': id } }, [
						el( 'h3', { class: 'optikit-fonts__title', text: ( data.scripts || {} )[ script ] || script, attrs: { id: id } } ),
						el( 'div', { class: 'optikit-table-wrap' }, [
							el( 'table', { class: 'widefat striped optikit-table optikit-fonts__table' }, [
								el( 'thead', {}, [ el( 'tr', {}, [
									el( 'th', { text: i18n.font, attrs: { scope: 'col' } } ),
									el( 'th', { text: i18n.status, attrs: { scope: 'col' } } ),
									el( 'th', { text: i18n.usedBy, attrs: { scope: 'col' } } ),
									el( 'th', { text: i18n.size, attrs: { scope: 'col' } } ),
									el( 'th', { text: i18n.actions, attrs: { scope: 'col' } } ),
								] ) ] ),
								el( 'tbody', {}, groups[ script ].map( row ) ),
							] ),
						] ),
					] ) );
				} );
				summary.textContent = ctx.sprintf( i18n.total, sizeText( total ) );
			}

			function sizeText( bytes ) {
				if ( bytes < 1024 ) {
					return bytes + ' B';
				}
				return ( bytes < 1048576 ? Math.round( bytes / 1024 ) + ' KB' : ( bytes / 1048576 ).toFixed( 1 ) + ' MB' );
			}

			const summary = el( 'span' );
			root.appendChild( el( 'p', { class: 'optikit-intro', text: i18n.intro } ) );
			root.appendChild( el( 'div', { class: 'optikit-fonts__summary' }, [
				summary,
				data.folder ? el( 'span', {}, [ ctx.sprintf( i18n.folder, '' ), el( 'code', { text: data.folder, attrs: { dir: 'ltr' } } ) ] ) : null,
				el( 'span', { text: i18n.source } ),
				el( 'a', { class: 'optikit-link', text: i18n.chooseHint, attrs: { href: data.settings || '#' } } ),
			] ) );
			if ( data.problem ) {
				root.appendChild( el( 'div', { class: 'notice notice-warning inline' }, [ el( 'p', { text: data.problem } ) ] ) );
			}
			root.appendChild( status );
			root.appendChild( body );
			render( data.fonts || [] );

			// A font was installed by saving a module on another tab: show the new state.
			ctx.on( 'optikit:fonts-changed', function () {
				if ( busy ) {
					return;
				}
				ctx.api( data.rest, 'GET' ).then( function ( response ) {
					render( response.fonts || [] );
				} ).catch( function () {} );
			} );
		},
	} );
}() );
