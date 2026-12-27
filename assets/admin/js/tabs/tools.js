/**
 * OptiKit screen, Tools tab: settings export/import, data on uninstall.
 * Builds DOM with safe APIs only (ADR-0007, ADR-0009).
 *
 * @package Optikit
 */

( function () {
	'use strict';

	const admin = window.optikitAdmin;
	if ( ! admin ) {
		return;
	}

	const REPORT_KEYS = [ 'enabled', 'disabled', 'updated', 'skipped', 'failed', 'invalid', 'language', 'plugin' ];

	/**
	 * Starts a download of a JSON document. The link points to a Blob URL this
	 * script created, so it is built directly (el() allows only http(s) links).
	 *
	 * @param {Object} data     Document.
	 * @param {string} filename File name.
	 */
	function download( data, filename ) {
		const blob = new Blob( [ JSON.stringify( data, null, 2 ) + '\n' ], { type: 'application/json' } );
		const url = URL.createObjectURL( blob );
		const link = document.createElement( 'a' );
		link.href = url;
		link.download = filename;
		link.hidden = true;
		document.body.appendChild( link );
		link.click();
		link.remove();
		window.setTimeout( function () {
			URL.revokeObjectURL( url );
		}, 0 );
	}

	function reportList( ctx, i18n, report ) {
		const el = ctx.el;
		const list = el( 'ul', { class: 'optikit-report' } );
		REPORT_KEYS.forEach( function ( key ) {
			const ids = ( report && report[ key ] ) || [];
			if ( ids.length ) {
				list.appendChild( el( 'li', {}, [ el( 'strong', { text: i18n[ key ] + ': ' } ), el( 'code', { text: ids.join( ', ' ), attrs: { dir: 'ltr' } } ) ] ) );
			}
		} );
		return list.firstChild ? list : el( 'p', { text: i18n.nothing } );
	}

	function card( ctx, title, text, children ) {
		const el = ctx.el;
		return el( 'article', { class: 'optikit-card optikit-card--tool' }, [
			el( 'header', { class: 'optikit-card__header' }, [ el( 'h3', { class: 'optikit-card__title', text: title } ) ] ),
			el( 'p', { class: 'optikit-card__description', text: text } ),
		].concat( children ) );
	}

	admin.registerTab( 'tools', {
		mount: function ( root, data, ctx ) {
			const el = ctx.el;
			const i18n = data.i18n || {};
			const rest = data.rest || {};

			// Export.
			const exportStatus = el( 'span', { class: 'optikit-form__status', attrs: { 'aria-live': 'polite' } } );
			const exportButton = el( 'button', { class: 'button button-primary', text: i18n.exportButton, attrs: { type: 'button' } } );
			exportButton.addEventListener( 'click', function () {
				exportButton.disabled = true;
				exportStatus.textContent = ctx.l10n.loading;
				ctx.api( rest.export, 'GET' )
					.then( function ( doc ) {
						const day = new Date().toISOString().slice( 0, 10 );
						download( doc, 'optikit-settings-' + day + '.json' );
						exportStatus.textContent = '';
					} )
					.catch( function ( error ) {
						exportStatus.textContent = ( error && error.message ) || ctx.l10n.failed;
					} )
					.finally( function () {
						exportButton.disabled = false;
					} );
			} );

			// Import.
			const fileId = 'optikit-import-file';
			const file = el( 'input', { attrs: { type: 'file', id: fileId, accept: '.json,application/json', dir: 'ltr' } } );
			const result = el( 'div', { class: 'optikit-import-result', attrs: { 'aria-live': 'polite' } } );
			const checkButton = el( 'button', { class: 'button', text: i18n.check, attrs: { type: 'button' } } );
			const importButton = el( 'button', { class: 'button button-primary', text: i18n.import, attrs: { type: 'button' } } );

			function run( dryRun ) {
				const chosen = file.files && file.files[ 0 ];
				if ( ! chosen ) {
					result.replaceChildren( el( 'p', { text: i18n.noFile } ) );
					return;
				}
				checkButton.disabled = true;
				importButton.disabled = true;
				result.replaceChildren( el( 'p', { text: ctx.l10n.saving } ) );
				chosen.text()
					.then( function ( text ) {
						let doc;
						try {
							doc = JSON.parse( text );
						} catch ( e ) {
							throw new Error( i18n.badJson );
						}
						return ctx.api( rest.import, 'POST', { document: doc, dry_run: dryRun } );
					} )
					.then( function ( response ) {
						const report = response.report || {};
						result.replaceChildren( el( 'p', { text: dryRun ? i18n.checked : i18n.imported } ), reportList( ctx, i18n, report ) );
						if ( ! dryRun ) {
							( report.enabled || [] ).forEach( function ( id ) {
								ctx.emit( 'optikit:module-changed', { id: id, enabled: true } );
							} );
							( report.disabled || [] ).forEach( function ( id ) {
								ctx.emit( 'optikit:module-changed', { id: id, enabled: false } );
							} );
						}
					} )
					.catch( function ( error ) {
						result.replaceChildren( el( 'p', { class: 'optikit-error', text: ( error && error.message ) || ctx.l10n.failed } ) );
					} )
					.finally( function () {
						checkButton.disabled = false;
						importButton.disabled = false;
					} );
			}
			checkButton.addEventListener( 'click', function () {
				run( true );
			} );
			importButton.addEventListener( 'click', function () {
				run( false );
			} );

			// Plugin-wide switches: keep data on uninstall, show modules for all languages (ADR-0014, ADR-0021).
			function generalSwitch( id, key, checked, label, savedText ) {
				const status = el( 'span', { class: 'optikit-form__status', attrs: { 'aria-live': 'polite' } } );
				const input = el( 'input', { class: 'optikit-switch__input', attrs: { type: 'checkbox', id: id, role: 'switch' } } );
				input.checked = !! checked;
				input.addEventListener( 'change', function () {
					const wanted = input.checked;
					const body = {};
					body[ key ] = wanted;
					input.disabled = true;
					status.textContent = ctx.l10n.saving;
					ctx.api( rest.general, 'POST', body )
						.then( function ( response ) {
							input.checked = !! response[ key ];
							status.textContent = savedText;
						} )
						.catch( function ( error ) {
							input.checked = ! wanted;
							status.textContent = ( error && error.message ) || ctx.l10n.failed;
						} )
						.finally( function () {
							input.disabled = false;
						} );
				} );
				return el( 'div', { class: 'optikit-field optikit-field--bool' }, [
					el( 'label', { class: 'optikit-switch', attrs: { for: id } }, [ input, el( 'span', { class: 'optikit-switch__track', attrs: { 'aria-hidden': 'true' } } ) ] ),
					el( 'label', { class: 'optikit-field__label', text: label, attrs: { for: id } } ),
					status,
				] );
			}

			root.appendChild(
				el( 'div', { class: 'optikit-cards optikit-cards--wide' }, [
					card( ctx, i18n.exportTitle, i18n.exportText, [
						el( 'div', { class: 'optikit-form__actions' }, [ exportButton, exportStatus ] ),
					] ),
					card( ctx, i18n.importTitle, i18n.importText, [
						el( 'div', { class: 'optikit-field' }, [ el( 'label', { class: 'optikit-field__label', text: i18n.importFile, attrs: { for: fileId } } ), file ] ),
						el( 'div', { class: 'optikit-form__actions' }, [ checkButton, importButton ] ),
						result,
					] ),
					card( ctx, i18n.langTitle, i18n.langText, [
						generalSwitch( 'optikit-all-languages', 'all_languages', data.allLanguages, i18n.allLanguages, i18n.reloadNote ),
					] ),
					card( ctx, i18n.dataTitle, i18n.dataText, [
						generalSwitch( 'optikit-keep-data', 'keep_data', data.keepData, i18n.keepData, ctx.l10n.saved ),
					] ),
				] )
			);
		},
	} );
}() );
