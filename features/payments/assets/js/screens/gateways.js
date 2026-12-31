/**
 * Payment Gateways page, Gateways tab: one card per gateway with an on/off
 * switch and its settings form. Secrets are never sent to the browser: a
 * saved secret shows only a mask; an empty secret field keeps it.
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

	const LATIN = [ 'text', 'secret', 'digits', 'url' ];

	function field( ctx, gateway, def, state ) {
		const el = ctx.el;
		const id = 'optikit-gw-' + gateway.id + '-' + def.key;
		const help = el( 'p', { class: 'description optikit-field__help', text: def.help || '', attrs: { id: id + '-help', hidden: ! def.help } } );
		const error = el( 'p', { class: 'optikit-field__error', attrs: { id: id + '-error', role: 'alert', hidden: true } } );
		if ( def.constant ) {
			// Set in wp-config.php: read-only, never sent back (ADR-0054).
			const shown = 'checkbox' === def.type ? '' : ( 'secret' === def.type ? def.mask : String( def.value || '' ) );
			return el( 'div', { class: 'optikit-field is-locked' }, [
				el( 'label', { class: 'optikit-field__label', attrs: { for: id } }, [
					def.label,
					' ',
					el( 'span', { class: 'optikit-state is-locked', text: state.i18n.locked } ),
				] ),
				el( 'input', { class: 'regular-text', attrs: { id: id, type: 'text', dir: 'ltr', readonly: true, value: shown, 'aria-describedby': id + '-locked' } } ),
				el( 'p', { class: 'description optikit-field__help', attrs: { id: id + '-locked' } }, [
					String( state.i18n.lockedHelp || '' ).split( '%s' )[ 0 ],
					el( 'code', { text: def.constant, attrs: { dir: 'ltr' } } ),
					String( state.i18n.lockedHelp || '' ).split( '%s' )[ 1 ] || '',
				] ),
			] );
		}
		if ( 'checkbox' === def.type ) {
			const box = el( 'input', { attrs: { type: 'checkbox', id: id } } );
			box.checked = !! def.value;
			state.inputs[ def.key ] = function () {
				return box.checked;
			};
			return el( 'div', { class: 'optikit-field optikit-field--bool' }, [
				el( 'div', { class: 'optikit-field__row' }, [ box, el( 'label', { class: 'optikit-field__label', text: def.label, attrs: { for: id } } ) ] ),
				help,
				error,
			] );
		}
		const input = el( 'input', {
			class: 'regular-text',
			attrs: {
				id: id,
				type: 'secret' === def.type ? 'password' : ( 'url' === def.type ? 'url' : 'text' ),
				// Latin values (codes, URLs) are always left-to-right, also in RTL admin.
				dir: -1 !== LATIN.indexOf( def.type ) ? 'ltr' : 'auto',
				inputmode: 'digits' === def.type ? 'numeric' : false,
				autocomplete: 'secret' === def.type ? 'new-password' : 'off',
				spellcheck: 'false',
				'aria-describedby': id + '-help ' + id + '-error',
				placeholder: 'secret' === def.type && def.hasValue ? def.mask : false,
			},
		} );
		input.value = 'secret' === def.type ? '' : String( def.value || '' );
		state.inputs[ def.key ] = function () {
			return input.value.trim();
		};
		state.errors[ def.key ] = error;
		const parts = [
			el( 'label', { class: 'optikit-field__label', attrs: { for: id } }, [
				def.label,
				def.required ? el( 'span', { class: 'optikit-muted', text: ' (' + state.i18n.required + ')' } ) : null,
			] ),
			input,
		];
		if ( 'secret' === def.type && def.unreadable ) {
			parts.push( el( 'p', { class: 'optikit-field__error', text: state.i18n.unreadable, attrs: { role: 'alert' } } ) );
		}
		if ( 'secret' === def.type && def.hasValue ) {
			const clear = el( 'input', { attrs: { type: 'checkbox', id: id + '-clear' } } );
			state.clear[ def.key ] = clear;
			parts.push( el( 'p', { class: 'optikit-field__help' }, [ state.i18n.secretSet ] ) );
			parts.push( el( 'div', { class: 'optikit-field__row' }, [ clear, el( 'label', { text: state.i18n.clear, attrs: { for: id + '-clear' } } ) ] ) );
		}
		parts.push( help, error );
		return el( 'div', { class: 'optikit-field' }, parts );
	}

	function textField( ctx, gateway, key, label, value, multiline, state ) {
		const el = ctx.el;
		const id = 'optikit-gw-' + gateway.id + '-' + key;
		const input = el( multiline ? 'textarea' : 'input', {
			class: multiline ? 'large-text' : 'regular-text',
			attrs: multiline ? { id: id, rows: 2, dir: 'auto', maxlength: 300 } : { id: id, type: 'text', dir: 'auto', maxlength: 80, placeholder: gateway.label },
		} );
		input.value = value || '';
		state.inputs[ key ] = function () {
			return input.value.trim();
		};
		return el( 'div', { class: 'optikit-field' }, [ el( 'label', { class: 'optikit-field__label', text: label, attrs: { for: id } } ), input ] );
	}

	function card( ctx, gateway, i18n ) {
		const el = ctx.el;
		const state = { inputs: {}, errors: {}, clear: {}, i18n: i18n };
		const node = el( 'article', {
			class: 'optikit-card optikit-gateway' + ( gateway.enabled ? ' is-enabled' : '' ),
			attrs: { id: 'optikit-gateway-' + gateway.id },
		} );
		const badge = el( 'span', {
			class: 'optikit-state' + ( gateway.configured ? ' is-on' : '' ),
			text: gateway.configured ? i18n.configured : i18n.notConfigured,
		} );
		const toggle = el( 'input', {
			class: 'optikit-switch__input',
			attrs: { type: 'checkbox', role: 'switch', 'aria-label': ctx.sprintf( i18n.enable, gateway.label ) },
		} );
		toggle.checked = !! gateway.enabled;
		const status = el( 'p', { class: 'optikit-form__status', attrs: { 'aria-live': 'polite' } } );
		const save = el( 'button', { class: 'button button-primary', text: i18n.save, attrs: { type: 'submit' } } );

		const header = el( 'header', { class: 'optikit-card__header' }, [
			el( 'h3', { class: 'optikit-card__title', text: gateway.label } ),
			el( 'label', { class: 'optikit-switch' }, [ toggle, el( 'span', { class: 'optikit-switch__track', attrs: { 'aria-hidden': 'true' } } ) ] ),
		] );
		node.appendChild( header );
		node.appendChild( el( 'p', { class: 'optikit-gateway__badges' }, [
			badge,
			gateway.liveTested ? null : el( 'span', { class: 'optikit-state is-locked', text: i18n.notLive } ),
			gateway.test ? el( 'span', { class: 'optikit-state is-planned', text: i18n.test } ) : null,
		] ) );
		node.appendChild( el( 'p', { class: 'optikit-card__description', text: gateway.description } ) );
		if ( ! gateway.liveTested ) {
			node.appendChild( el( 'p', { class: 'optikit-card__note', text: i18n.notLiveHelp } ) );
		}

		const form = el( 'form', { class: 'optikit-form', attrs: { novalidate: true } } );
		( gateway.fields || [] ).forEach( function ( def ) {
			form.appendChild( field( ctx, gateway, def, state ) );
		} );
		form.appendChild( textField( ctx, gateway, 'title', i18n.title, gateway.title, false, state ) );
		form.appendChild( textField( ctx, gateway, 'description', i18n.checkout, gateway.checkout, true, state ) );
		form.appendChild( el( 'p', { class: 'optikit-muted' }, [ i18n.endpoints + ': ', el( 'code', { text: ( gateway.endpoints || [] ).join( ', ' ), attrs: { dir: 'ltr' } } ) ] ) );
		form.appendChild( el( 'div', { class: 'optikit-form__actions' }, [ save, status ] ) );
		node.appendChild( form );

		function submit( enabled ) {
			const settings = {};
			const clear = [];
			Object.keys( state.inputs ).forEach( function ( key ) {
				if ( 'title' !== key && 'description' !== key ) {
					settings[ key ] = state.inputs[ key ]();
				}
			} );
			Object.keys( state.clear ).forEach( function ( key ) {
				if ( state.clear[ key ].checked ) {
					clear.push( key );
				}
			} );
			Object.keys( state.errors ).forEach( function ( key ) {
				state.errors[ key ].hidden = true;
			} );
			save.disabled = true;
			toggle.disabled = true;
			node.classList.add( 'is-saving' );
			status.classList.remove( 'is-error' );
			status.textContent = ctx.l10n.saving;
			return ctx.api( 'optikit/v1/payments/gateways/' + gateway.id, 'POST', {
				enabled: enabled,
				title: state.inputs.title(),
				description: state.inputs.description(),
				settings: settings,
				clear: clear,
			} ).then( function ( saved ) {
				status.textContent = i18n.saved;
				const fresh = card( ctx, saved, i18n );
				node.replaceWith( fresh );
				const freshStatus = fresh.querySelector( '.optikit-form__status' );
				if ( freshStatus ) {
					freshStatus.textContent = i18n.saved;
				}
			} ).catch( function ( error ) {
				toggle.checked = !! gateway.enabled;
				status.textContent = ( error && error.message ) || ctx.l10n.failed;
				status.classList.add( 'is-error' );
				const fields = error && error.data && error.data.fields ? error.data.fields : {};
				Object.keys( fields ).forEach( function ( key ) {
					if ( state.errors[ key ] ) {
						state.errors[ key ].textContent = fields[ key ];
						state.errors[ key ].hidden = false;
					}
				} );
			} ).finally( function () {
				save.disabled = false;
				toggle.disabled = false;
				node.classList.remove( 'is-saving' );
			} );
		}

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			submit( toggle.checked );
		} );
		toggle.addEventListener( 'change', function () {
			submit( toggle.checked );
		} );
		return node;
	}

	function optionsCard( ctx, data, i18n ) {
		const el = ctx.el;
		const options = data.options || {};
		const node = el( 'article', { class: 'optikit-card optikit-gateway optikit-payment-options', attrs: { id: 'optikit-payment-options' } } );
		node.appendChild( el( 'header', { class: 'optikit-card__header' }, [ el( 'h3', { class: 'optikit-card__title', text: i18n.general } ) ] ) );
		const form = el( 'form', { class: 'optikit-form', attrs: { novalidate: true } } );
		const radios = [ [ 'admins', i18n.testAdmins ], [ 'everyone', i18n.testEveryone ] ].map( function ( pair ) {
			const input = el( 'input', { attrs: { type: 'radio', name: 'optikit-test-visibility', id: 'optikit-test-visibility-' + pair[ 0 ], value: pair[ 0 ] } } );
			input.checked = pair[ 0 ] === ( options.test_visibility || 'admins' );
			return { input: input, row: el( 'div', { class: 'optikit-field__row' }, [ input, el( 'label', { text: pair[ 1 ], attrs: { for: input.id } } ) ] ) };
		} );
		form.appendChild( el( 'fieldset', { class: 'optikit-field' }, [ el( 'legend', { class: 'optikit-field__label', text: i18n.testWho } ) ].concat( radios.map( function ( r ) {
			return r.row;
		} ) ).concat( [ el( 'p', { class: 'description optikit-field__help', text: i18n.testHelp } ) ] ) ) );
		const years = el( 'input', {
			class: 'small-text',
			attrs: { id: 'optikit-payer-retention', type: 'number', min: 0, max: data.maxYears || 30, step: 1, dir: 'ltr', inputmode: 'numeric', 'aria-describedby': 'optikit-payer-retention-help optikit-payer-retention-error' },
		} );
		years.value = String( undefined === options.payer_retention_years ? 11 : options.payer_retention_years );
		const yearsError = el( 'p', { class: 'optikit-field__error', attrs: { id: 'optikit-payer-retention-error', role: 'alert', hidden: true } } );
		form.appendChild( el( 'div', { class: 'optikit-field' }, [
			el( 'label', { class: 'optikit-field__label', text: i18n.retention, attrs: { for: 'optikit-payer-retention' } } ),
			years,
			el( 'p', { class: 'description optikit-field__help', text: i18n.retentionHelp, attrs: { id: 'optikit-payer-retention-help' } } ),
			yearsError,
		] ) );
		let secrets = i18n.notEncrypted;
		if ( 'none' !== data.encryption ) {
			secrets = ctx.sprintf( data.ownKey ? i18n.encryptedOwn : i18n.encrypted, 'sodium' === data.encryption ? 'libsodium' : 'OpenSSL AES-256-GCM' );
		}
		form.appendChild( el( 'p', { class: 'optikit-muted', text: secrets } ) );
		form.appendChild( el( 'p', { class: 'optikit-muted', text: i18n.constantsHelp } ) );
		const status = el( 'p', { class: 'optikit-form__status', attrs: { 'aria-live': 'polite' } } );
		const save = el( 'button', { class: 'button button-primary', text: i18n.save, attrs: { type: 'submit' } } );
		form.appendChild( el( 'div', { class: 'optikit-form__actions' }, [ save, status ] ) );
		node.appendChild( form );
		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			let visibility = 'admins';
			radios.forEach( function ( r ) {
				if ( r.input.checked ) {
					visibility = r.input.value;
				}
			} );
			yearsError.hidden = true;
			save.disabled = true;
			status.classList.remove( 'is-error' );
			status.textContent = ctx.l10n.saving;
			ctx.api( 'optikit/v1/payments/options', 'POST', {
				test_visibility: visibility,
				payer_retention_years: parseInt( years.value, 10 ),
			} ).then( function ( saved ) {
				years.value = String( saved.payer_retention_years );
				status.textContent = i18n.saved;
			} ).catch( function ( error ) {
				status.textContent = ( error && error.message ) || ctx.l10n.failed;
				status.classList.add( 'is-error' );
				const fields = error && error.data && error.data.fields ? error.data.fields : {};
				if ( fields.payer_retention_years ) {
					yearsError.textContent = fields.payer_retention_years;
					yearsError.hidden = false;
				}
			} ).finally( function () {
				save.disabled = false;
			} );
		} );
		return node;
	}

	admin.registerTab( 'gateways', {
		mount: function ( root, data, ctx ) {
			const el = ctx.el;
			const i18n = data.i18n || {};
			root.appendChild( el( 'p', { class: 'optikit-intro', text: i18n.intro } ) );
			if ( ! data.woo && ! data.others ) {
				root.appendChild( el( 'div', { class: 'notice notice-info inline' }, [ el( 'p', { text: i18n.noWoo } ) ] ) );
			} else if ( ! data.currencyOk ) {
				root.appendChild( el( 'div', { class: 'notice notice-warning inline' }, [ el( 'p', { text: ctx.sprintf( i18n.badCurrency, data.currency ) } ) ] ) );
			}
			root.appendChild( el( 'div', { class: 'optikit-cards optikit-cards--wide' }, [ optionsCard( ctx, data, i18n ) ].concat( ( data.gateways || [] ).map( function ( gateway ) {
				return card( ctx, gateway, i18n );
			} ) ) ) );
		},
	} );
}() );
