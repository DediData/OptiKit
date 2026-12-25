/**
 * OptiKit screen, Settings tab: one form per module with settings.
 * Builds DOM with safe APIs only (ADR-0007). Latin inputs get dir="ltr".
 *
 * @package Optikit
 */

( function () {
	'use strict';

	const admin = window.optikitAdmin;
	if ( ! admin ) {
		return;
	}

	const DIRS = [ 'ltr', 'rtl', 'auto' ];

	function control( ctx, module, field ) {
		const el = ctx.el;
		const id = 'optikit-' + module.id + '-' + field.key;
		const dir = -1 !== DIRS.indexOf( field.dir ) ? field.dir : 'auto';
		let input;

		if ( 'bool' === field.type ) {
			input = el( 'input', { class: 'optikit-switch__input', attrs: { type: 'checkbox', id: id, name: field.key, role: 'switch' } } );
			input.checked = !! field.value;
			return el( 'div', { class: 'optikit-field optikit-field--bool' }, [
				el( 'label', { class: 'optikit-switch', attrs: { for: id } }, [ input, el( 'span', { class: 'optikit-switch__track', attrs: { 'aria-hidden': 'true' } } ) ] ),
				el( 'label', { class: 'optikit-field__label', text: field.label, attrs: { for: id } } ),
			] );
		}

		if ( 'enum' === field.type ) {
			input = el( 'select', { attrs: { id: id, name: field.key } } );
			( field.choices || [] ).forEach( function ( choice ) {
				const option = el( 'option', { text: choice.label, attrs: { value: choice.value } } );
				option.selected = String( field.value ) === String( choice.value );
				input.appendChild( option );
			} );
		} else if ( 'int' === field.type ) {
			input = el( 'input', {
				class: 'small-text',
				attrs: { type: 'number', id: id, name: field.key, dir: 'ltr', inputmode: 'numeric', min: field.min, max: field.max, step: '1' },
			} );
			input.value = String( field.value );
		} else {
			let type = 'text';
			if ( 'email' === field.format ) {
				type = 'email';
			} else if ( 'url' === field.format ) {
				type = 'url';
			}
			input = el( 'input', {
				class: 'regular-text',
				attrs: { type: type, id: id, name: field.key, dir: dir, maxlength: field.maxLength, spellcheck: 'ltr' === dir ? 'false' : null },
			} );
			input.value = String( field.value );
		}
		input.setAttribute( 'data-type', field.type );
		return el( 'div', { class: 'optikit-field' }, [ el( 'label', { class: 'optikit-field__label', text: field.label, attrs: { for: id } } ), input ] );
	}

	function read( form ) {
		const values = {};
		form.querySelectorAll( '[name]' ).forEach( function ( input ) {
			const type = input.getAttribute( 'data-type' );
			if ( 'checkbox' === input.type ) {
				values[ input.name ] = input.checked;
			} else if ( 'int' === type ) {
				values[ input.name ] = parseInt( input.value, 10 ) || 0;
			} else {
				values[ input.name ] = input.value;
			}
		} );
		return values;
	}

	function apply( form, settings ) {
		Object.keys( settings || {} ).forEach( function ( key ) {
			const input = form.elements.namedItem( key );
			if ( input instanceof HTMLInputElement && 'checkbox' === input.type ) {
				input.checked = !! settings[ key ];
			} else if ( input && 'value' in input ) {
				input.value = String( settings[ key ] );
			}
		} );
	}

	function moduleCard( ctx, module, i18n, badges ) {
		const el = ctx.el;
		const status = el( 'span', { class: 'optikit-form__status', attrs: { 'aria-live': 'polite' } } );
		const badge = el( 'span', {
			class: 'optikit-state' + ( module.enabled ? ' is-on' : '' ),
			text: module.enabled ? i18n.on : i18n.off,
		} );
		badges[ module.id ] = badge;
		const button = el( 'button', { class: 'button button-primary', text: i18n.save, attrs: { type: 'submit' } } );
		const form = el( 'form', { class: 'optikit-form', attrs: { novalidate: true } } );
		( module.fields || [] ).forEach( function ( field ) {
			form.appendChild( control( ctx, module, field ) );
		} );
		form.appendChild( el( 'div', { class: 'optikit-form__actions' }, [ button, status ] ) );
		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			if ( ! form.checkValidity() ) {
				status.textContent = i18n.invalid;
				form.reportValidity();
				return;
			}
			button.disabled = true;
			status.textContent = ctx.l10n.saving;
			ctx.saveModule( module.id, { settings: read( form ) } )
				.then( function ( response ) {
					apply( form, response.settings );
					status.textContent = ctx.l10n.saved;
				} )
				.catch( function ( error ) {
					status.textContent = ( error && error.message ) || ctx.l10n.failed;
				} )
				.finally( function () {
					button.disabled = false;
				} );
		} );

		return el( 'article', { class: 'optikit-card optikit-card--settings', attrs: { id: 'optikit-settings-' + module.id } }, [
			el( 'header', { class: 'optikit-card__header' }, [
				el( 'h3', { class: 'optikit-card__title', text: module.name } ),
				'pro' === module.tier ? el( 'span', { class: 'optikit-badge optikit-badge--pro', text: i18n.pro } ) : null,
				badge,
			] ),
			form,
		] );
	}

	admin.registerTab( 'settings', {
		mount: function ( root, data, ctx ) {
			const el = ctx.el;
			const i18n = data.i18n || {};
			const badges = {};
			root.appendChild( el( 'p', { class: 'optikit-intro', text: i18n.intro } ) );
			if ( ! data.modules || ! data.modules.length ) {
				root.appendChild( el( 'p', { class: 'optikit-empty', text: i18n.empty } ) );
				return;
			}
			const list = el( 'div', { class: 'optikit-cards optikit-cards--wide' } );
			data.modules.forEach( function ( module ) {
				list.appendChild( moduleCard( ctx, module, i18n, badges ) );
			} );
			root.appendChild( list );

			// A module switched on the Modules tab: update the badge only, keep the forms.
			document.addEventListener( 'optikit:module-changed', function ( event ) {
				const detail = event.detail || {};
				const badge = badges[ detail.id ];
				if ( badge && badge.isConnected ) {
					badge.classList.toggle( 'is-on', !! detail.enabled );
					badge.textContent = detail.enabled ? i18n.on : i18n.off;
				}
			} );
		},
	} );
}() );
