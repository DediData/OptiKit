/**
 * Payment Forms page, "Add or edit a form" tab. The form to edit comes from
 * the real link …&tab=edit&form=<id>; without it a new form is created.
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

	const DIGITS = { '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9', '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9' };

	function digitsOnly( text ) {
		return String( text ).replace( /[۰-۹٠-٩]/g, function ( digit ) {
			return DIGITS[ digit ];
		} ).replace( /\D+/g, '' ).replace( /^0+(?=\d)/, '' );
	}

	function group( digits ) {
		return digits.replace( /\B(?=(\d{3})+(?!\d))/g, ',' );
	}

	function editor( root, data, ctx, form ) {
		const el = ctx.el;
		const i18n = data.i18n || {};
		const isNew = ! form.id;
		const inputs = {};
		const errors = {};
		const fieldsWrap = {};
		let uid = 0;

		function field( key, label, control, help ) {
			const error = el( 'p', { class: 'optikit-field__error', attrs: { id: 'optikit-pf-' + key + '-error', role: 'alert', hidden: true } } );
			errors[ key ] = error;
			const wrap = el( 'div', { class: 'optikit-field' }, [
				label ? el( 'label', { class: 'optikit-field__label', text: label, attrs: { for: control.id || false } } ) : null,
				control,
				help ? el( 'p', { class: 'optikit-field__help', text: help } ) : null,
				error,
			] );
			fieldsWrap[ key ] = wrap;
			return wrap;
		}

		function text( key, label, value, opts ) {
			const options = opts || {};
			const input = el( options.multiline ? 'textarea' : 'input', {
				class: options.multiline ? 'large-text' : 'regular-text',
				attrs: options.multiline
					? { id: 'optikit-pf-' + key, rows: options.rows || 3, dir: options.dir || 'auto', maxlength: options.max || 1000 }
					: { id: 'optikit-pf-' + key, type: options.type || 'text', dir: options.dir || 'auto', maxlength: options.max || 120, inputmode: options.inputmode || false, autocomplete: 'off', placeholder: options.placeholder || false },
			} );
			input.value = null === value || undefined === value ? '' : String( value );
			inputs[ key ] = function () {
				return input.value.trim();
			};
			return field( key, label, input, options.help );
		}

		function money( key, label, value, help ) {
			const wrap = text( key, label, value ? group( String( value ) ) : '', { dir: 'ltr', inputmode: 'numeric', max: 20, help: help } );
			const input = wrap.querySelector( 'input' );
			input.addEventListener( 'input', function () {
				const digits = digitsOnly( input.value ).slice( 0, 15 );
				input.value = digits ? group( digits ) : '';
			} );
			inputs[ key ] = function () {
				return digitsOnly( input.value ) || '0';
			};
			return wrap;
		}

		function check( key, label, value ) {
			const id = 'optikit-pf-' + key;
			const box = el( 'input', { attrs: { type: 'checkbox', id: id } } );
			box.checked = !! value;
			inputs[ key ] = function () {
				return box.checked;
			};
			const error = el( 'p', { class: 'optikit-field__error', attrs: { role: 'alert', hidden: true } } );
			errors[ key ] = error;
			const wrap = el( 'div', { class: 'optikit-field optikit-field--bool' }, [ el( 'div', { class: 'optikit-field__row' }, [ box, el( 'label', { text: label, attrs: { for: id } } ) ] ), error ] );
			fieldsWrap[ key ] = wrap;
			return { wrap: wrap, box: box };
		}

		function radios( key, legend, options, value ) {
			const name = 'optikit-pf-' + key + '-' + ( ++uid );
			const list = options.map( function ( option ) {
				const input = el( 'input', { attrs: { type: 'radio', name: name, value: option.id, id: name + '-' + option.id } } );
				input.checked = option.id === value;
				return { input: input, node: el( 'span', { class: 'optikit-choice' }, [ input, el( 'label', { text: option.label, attrs: { for: name + '-' + option.id } } ) ] ) };
			} );
			inputs[ key ] = function () {
				const picked = list.filter( function ( item ) {
					return item.input.checked;
				} )[ 0 ];
				return picked ? picked.input.value : value;
			};
			const error = el( 'p', { class: 'optikit-field__error', attrs: { role: 'alert', hidden: true } } );
			errors[ key ] = error;
			return {
				wrap: el( 'fieldset', { class: 'optikit-field' }, [ el( 'legend', { class: 'optikit-field__label', text: legend } ), el( 'div', { class: 'optikit-choices' }, list.map( function ( item ) {
					return item.node;
				} ) ), error ] ),
				inputs: list.map( function ( item ) {
					return item.input;
				} ),
			};
		}

		function section( title, children ) {
			return el( 'fieldset', { class: 'optikit-section optikit-card' }, [ el( 'legend', { class: 'optikit-section__title', text: title } ) ].concat( children ) );
		}

		// General.
		const active = check( 'active', i18n.active, form.active );
		const general = section( i18n.general, [
			text( 'title', i18n.title, form.title, { max: 120 } ),
			text( 'intro', i18n.intro, form.intro, { multiline: true, max: 1000 } ),
			active.wrap,
		] );

		// Amount.
		const currency = radios( 'currency', i18n.currency, [ { id: 'IRT', label: i18n.IRT }, { id: 'IRR', label: i18n.IRR } ], form.currency );
		const mode = radios( 'mode', i18n.mode, [ { id: 'fixed', label: i18n.fixed }, { id: 'free', label: i18n.free }, { id: 'presets', label: i18n.presets } ], form.mode );
		const amount = money( 'amount', i18n.amount, form.amount );
		const min = money( 'min', i18n.min, form.min, i18n.limitHelp );
		const max = money( 'max', i18n.max, form.max, i18n.limitHelp );
		const presetsInput = el( 'textarea', { class: 'large-text', attrs: { id: 'optikit-pf-presets', rows: 2, dir: 'ltr', maxlength: 300 } } );
		presetsInput.value = ( form.presets || [] ).map( function ( value ) {
			return group( String( value ) );
		} ).join( '\n' );
		inputs.presets = function () {
			return presetsInput.value.split( /[\n؛;،]+|\s+|,(?!\d{3}(?!\d))/ ).map( digitsOnly ).filter( Boolean );
		};
		const presets = field( 'presets', i18n.presetList, presetsInput, i18n.presetHelp );
		const custom = check( 'custom', i18n.custom, form.custom );

		function showMode() {
			const value = inputs.mode();
			amount.hidden = 'fixed' !== value;
			presets.hidden = 'presets' !== value;
			custom.wrap.hidden = 'presets' !== value;
			const limits = 'free' === value || ( 'presets' === value && custom.box.checked );
			min.hidden = ! limits;
			max.hidden = ! limits;
		}
		mode.inputs.forEach( function ( input ) {
			input.addEventListener( 'change', showMode );
		} );
		custom.box.addEventListener( 'change', showMode );
		const amountSection = section( i18n.amountTitle, [ currency.wrap, mode.wrap, amount, presets, custom.wrap, min, max ] );

		// Payer fields.
		const states = [ { id: 'off', label: i18n.off }, { id: 'optional', label: i18n.optional }, { id: 'required', label: i18n.required } ];
		const fieldInputs = {};
		const payer = section( i18n.fieldsTitle, [ 'name', 'mobile', 'email', 'note' ].map( function ( key ) {
			const choice = radios( 'field_' + key, i18n[ key ], states, ( form.fields || {} )[ key ] || 'off' );
			fieldInputs[ key ] = inputs[ 'field_' + key ];
			delete inputs[ 'field_' + key ];
			return choice.wrap;
		} ) );

		// Gateways.
		const chosen = form.gateways || [];
		const gatewayBoxes = ( data.gateways || [] ).map( function ( gateway ) {
			const id = 'optikit-pf-gw-' + gateway.id;
			const box = el( 'input', { attrs: { type: 'checkbox', id: id, value: gateway.id } } );
			box.checked = -1 !== chosen.indexOf( gateway.id );
			return { box: box, node: el( 'span', { class: 'optikit-choice' }, [ box, el( 'label', { attrs: { for: id } }, [ gateway.label, gateway.enabled ? null : el( 'span', { class: 'optikit-muted', text: ' (' + i18n.notEnabled + ')' } ) ] ) ] ) };
		} );
		inputs.gateways = function () {
			return gatewayBoxes.filter( function ( item ) {
				return item.box.checked;
			} ).map( function ( item ) {
				return item.box.value;
			} );
		};
		errors.gateways = el( 'p', { class: 'optikit-field__error', attrs: { role: 'alert', hidden: true } } );
		const gatewaySection = section( i18n.gatewayTitle, [
			el( 'div', { class: 'optikit-choices' }, gatewayBoxes.map( function ( item ) {
				return item.node;
			} ) ),
			el( 'p', { class: 'optikit-field__help', text: i18n.gatewayHelp } ),
			errors.gateways,
		] );

		// Messages and e-mails.
		const notifyAdmin = check( 'notify_admin', i18n.notifyAdmin, form.notify_admin );
		const adminEmail = text( 'admin_email', i18n.adminEmail, form.admin_email, { type: 'email', dir: 'ltr', max: 100, placeholder: data.adminEmail } );
		notifyAdmin.box.addEventListener( 'change', function () {
			adminEmail.hidden = ! notifyAdmin.box.checked;
		} );
		adminEmail.hidden = ! notifyAdmin.box.checked;
		const messages = section( i18n.messages, [
			text( 'button', i18n.button, form.button, { max: 60, help: i18n.buttonHelp } ),
			text( 'success', i18n.success, form.success, { multiline: true, rows: 2 } ),
			text( 'failure', i18n.failure, form.failure, { multiline: true, rows: 2 } ),
			notifyAdmin.wrap,
			adminEmail,
			check( 'notify_payer', i18n.notifyPayer, form.notify_payer ).wrap,
		] );

		const status = el( 'p', { class: 'optikit-form__status', attrs: { 'aria-live': 'polite' } } );
		const save = el( 'button', { class: 'button button-primary', text: i18n.save, attrs: { type: 'submit' } } );
		const info = el( 'div', { class: 'optikit-pf-info' } );
		const formNode = el( 'form', { class: 'optikit-form optikit-pf-editor', attrs: { novalidate: true } }, [ general, amountSection, payer, gatewaySection, messages, el( 'div', { class: 'optikit-form__actions' }, [ save, status ] ) ] );

		function showInfo( saved ) {
			info.replaceChildren(
				el( 'p', {}, [ i18n.shortcode + ': ', el( 'code', { text: saved.shortcode, attrs: { dir: 'ltr' } } ) ] ),
				el( 'p', {}, [ el( 'a', { text: i18n.payments, attrs: { href: saved.payments } } ) ] )
			);
		}

		formNode.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			const body = {};
			Object.keys( inputs ).forEach( function ( key ) {
				body[ key ] = inputs[ key ]();
			} );
			body.fields = {};
			Object.keys( fieldInputs ).forEach( function ( key ) {
				body.fields[ key ] = fieldInputs[ key ]();
			} );
			Object.keys( errors ).forEach( function ( key ) {
				errors[ key ].hidden = true;
				if ( fieldsWrap[ key ] ) {
					fieldsWrap[ key ].classList.remove( 'has-error' );
				}
			} );
			save.disabled = true;
			status.classList.remove( 'is-error' );
			status.textContent = ctx.l10n.saving;
			ctx.api( 'optikit/v1/payment-forms/forms' + ( form.id ? '/' + form.id : '' ), 'POST', body ).then( function ( saved ) {
				form = saved;
				status.textContent = i18n.saved;
				heading.textContent = i18n.editForm + ': ' + saved.title;
				showInfo( saved );
				if ( isNew && window.history && window.history.replaceState ) {
					window.history.replaceState( null, '', saved.editUrl );
				}
			} ).catch( function ( error ) {
				status.textContent = ( error && error.message ) || ctx.l10n.failed;
				status.classList.add( 'is-error' );
				const fields = error && error.data && error.data.fields ? error.data.fields : {};
				let first = null;
				Object.keys( fields ).forEach( function ( key ) {
					if ( errors[ key ] ) {
						errors[ key ].textContent = fields[ key ];
						errors[ key ].hidden = false;
						if ( fieldsWrap[ key ] ) {
							fieldsWrap[ key ].classList.add( 'has-error' );
							first = first || fieldsWrap[ key ].querySelector( 'input, textarea' );
						}
					}
				} );
				if ( first ) {
					first.focus();
				}
			} ).finally( function () {
				save.disabled = false;
			} );
		} );

		const heading = el( 'h2', { class: 'optikit-pf-editor__title', text: isNew ? i18n.newForm : i18n.editForm + ': ' + form.title } );
		root.replaceChildren(
			el( 'p', {}, [ el( 'a', { text: '← ' + i18n.back, attrs: { href: data.listUrl } } ) ] ),
			heading,
			info,
			formNode
		);
		( data.notices || [] ).forEach( function ( notice ) {
			root.insertBefore( el( 'div', { class: 'notice notice-' + notice.type + ' inline' }, [ el( 'p', {}, [ notice.text + ' ', el( 'a', { text: notice.linkText, attrs: { href: notice.link } } ) ] ) ] ), heading );
		} );
		if ( ! isNew ) {
			showInfo( form );
		}
		showMode();
	}

	admin.registerTab( 'edit', {
		mount: function ( root, data, ctx ) {
			const id = parseInt( new URLSearchParams( window.location.search ).get( 'form' ) || '0', 10 );
			if ( ! id ) {
				editor( root, data, ctx, Object.assign( {}, data.defaults || {} ) );
				return;
			}
			root.appendChild( ctx.el( 'p', { class: 'optikit-loading', text: ctx.l10n.loading } ) );
			ctx.api( 'optikit/v1/payment-forms/forms/' + id, 'GET' ).then( function ( form ) {
				editor( root, data, ctx, form );
			} ).catch( function ( error ) {
				root.replaceChildren( ctx.el( 'p', { class: 'optikit-field__error', text: ( error && error.message ) || data.i18n.notFound } ) );
			} );
		},
	} );
}() );
