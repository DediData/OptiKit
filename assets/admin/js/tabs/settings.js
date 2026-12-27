/**
 * OptiKit screen, Settings tab: one form per module with settings, grouped by category (ADR-0022).
 * Module API v2 fields (ADR-0018): bool, int, string, enum/select, textarea,
 * multiselect, list (repeater), color, url, email; sections, help text,
 * placeholders, show_if conditions and server-side validation errors.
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
	const COLOR = /^#[0-9a-fA-F]{6}$/;
	let uid = 0;

	function nextId( base ) {
		uid += 1;
		return base + '-' + uid;
	}

	function asKey( value ) {
		if ( true === value ) {
			return '1';
		}
		if ( false === value || null === value || undefined === value ) {
			return '';
		}
		return String( value );
	}

	/**
	 * Same rule as Fields::is_visible(): every condition must match one of its values.
	 *
	 * @param {Object|null} showIf Field key => list of values.
	 * @param {Object}      values Current values.
	 * @return {boolean} Visible.
	 */
	function visible( showIf, values ) {
		return Object.keys( showIf || {} ).every( function ( key ) {
			const actual = Array.isArray( values[ key ] ) ? values[ key ].map( asKey ) : [ asKey( values[ key ] ) ];
			const expected = ( Array.isArray( showIf[ key ] ) ? showIf[ key ] : [ showIf[ key ] ] ).map( asKey );
			return actual.some( function ( item ) {
				return -1 !== expected.indexOf( item );
			} );
		} );
	}

	/**
	 * Builds one field. Returns { key, field, wrap, get(), set( value ), error( message ) }.
	 *
	 * @param {Object} ctx    Tab context.
	 * @param {string} base   Id prefix.
	 * @param {Object} field  Field description from Settings_Tab::field().
	 * @param {Object} i18n   Strings.
	 * @return {Object} Field controller.
	 */
	function buildField( ctx, base, field, i18n ) {
		const el = ctx.el;
		const id = nextId( base + '-' + field.key );
		const dir = -1 !== DIRS.indexOf( field.dir ) ? field.dir : 'auto';
		const helpId = id + '-help';
		const errorId = id + '-error';
		const help = field.help ? el( 'p', { class: 'description optikit-field__help', text: field.help, attrs: { id: helpId } } ) : null;
		const errorNode = el( 'p', { class: 'optikit-field__error', attrs: { id: errorId, role: 'alert', hidden: true } } );
		const describedBy = ( help ? helpId + ' ' : '' ) + errorId;
		const placeholder = field.placeholder || null;
		let wrap;
		let input;
		let get;
		let set;

		function labelFor() {
			return el( 'label', { class: 'optikit-field__label', text: field.label, attrs: { for: id } } );
		}

		function textInput( type, extra ) {
			const attrs = Object.assign( { type: type, id: id, placeholder: placeholder, 'aria-describedby': describedBy }, extra || {} );
			return el( 'input', { class: 'regular-text', attrs: attrs } );
		}

		switch ( field.type ) {
			case 'bool':
				input = el( 'input', { class: 'optikit-switch__input', attrs: { type: 'checkbox', id: id, role: 'switch', 'aria-describedby': describedBy } } );
				get = function () {
					return input.checked;
				};
				set = function ( value ) {
					input.checked = !! value;
				};
				wrap = el( 'div', { class: 'optikit-field optikit-field--bool' }, [
					el( 'div', { class: 'optikit-field__row' }, [
						el( 'label', { class: 'optikit-switch', attrs: { for: id } }, [ input, el( 'span', { class: 'optikit-switch__track', attrs: { 'aria-hidden': 'true' } } ) ] ),
						labelFor(),
					] ),
					help,
					errorNode,
				] );
				break;

			case 'enum':
				input = el( 'select', { attrs: { id: id, 'aria-describedby': describedBy } } );
				( field.choices || [] ).forEach( function ( choice ) {
					input.appendChild( el( 'option', { text: choice.label, attrs: { value: choice.value } } ) );
				} );
				get = function () {
					return input.value;
				};
				set = function ( value ) {
					input.value = String( value );
				};
				break;

			case 'multiselect': {
				const boxes = [];
				const group = el( 'fieldset', { class: 'optikit-field optikit-field--group', attrs: { 'aria-describedby': describedBy } }, [
					el( 'legend', { class: 'optikit-field__label', text: field.label } ),
				] );
				const list = el( 'div', { class: 'optikit-choices' } );
				( field.choices || [] ).forEach( function ( choice ) {
					const boxId = nextId( id );
					const box = el( 'input', { attrs: { type: 'checkbox', id: boxId, value: choice.value } } );
					boxes.push( box );
					list.appendChild( el( 'label', { class: 'optikit-choice', attrs: { for: boxId } }, [ box, ' ', choice.label ] ) );
				} );
				group.appendChild( list );
				group.appendChild( help || document.createTextNode( '' ) );
				group.appendChild( errorNode );
				get = function () {
					return boxes.filter( function ( box ) {
						return box.checked;
					} ).map( function ( box ) {
						return box.value;
					} );
				};
				set = function ( value ) {
					const wanted = ( Array.isArray( value ) ? value : [] ).map( String );
					boxes.forEach( function ( box ) {
						box.checked = -1 !== wanted.indexOf( box.value );
					} );
				};
				wrap = group;
				input = boxes[ 0 ] || null;
				break;
			}

			case 'int':
				input = el( 'input', {
					class: 'small-text',
					attrs: { type: 'number', id: id, dir: 'ltr', inputmode: 'numeric', min: field.min, max: field.max, step: '1', placeholder: placeholder, 'aria-describedby': describedBy },
				} );
				get = function () {
					return parseInt( input.value, 10 ) || 0;
				};
				set = function ( value ) {
					input.value = String( value );
				};
				break;

			case 'textarea':
				input = el( 'textarea', {
					class: 'large-text',
					attrs: { id: id, rows: field.rows || 4, dir: dir, maxlength: field.maxLength, placeholder: placeholder, 'aria-describedby': describedBy },
				} );
				get = function () {
					return input.value;
				};
				set = function ( value ) {
					input.value = String( value );
				};
				break;

			case 'color': {
				input = textInput( 'text', { dir: 'ltr', spellcheck: 'false', pattern: '#[0-9a-fA-F]{6}', maxlength: '7', placeholder: placeholder || '#rrggbb' } );
				input.className = 'optikit-color__text';
				const swatch = el( 'input', { class: 'optikit-color__swatch', attrs: { type: 'color', 'aria-label': field.label, tabindex: '-1' } } );
				swatch.addEventListener( 'input', function () {
					input.value = swatch.value;
					input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				} );
				input.addEventListener( 'input', function () {
					if ( COLOR.test( input.value ) ) {
						swatch.value = input.value.toLowerCase();
					}
				} );
				get = function () {
					return input.value.trim();
				};
				set = function ( value ) {
					input.value = String( value || '' );
					swatch.value = COLOR.test( input.value ) ? input.value.toLowerCase() : '#000000';
				};
				wrap = el( 'div', { class: 'optikit-field optikit-field--color' }, [ labelFor(), el( 'div', { class: 'optikit-color' }, [ swatch, input ] ), help, errorNode ] );
				break;
			}

			case 'list': {
				const rows = [];
				const body = el( 'div', { class: 'optikit-list__rows' } );
				const full = el( 'p', { class: 'description', text: i18n.maxRows, attrs: { hidden: true } } );
				const add = el( 'button', { class: 'button optikit-list__add', text: i18n.addItem, attrs: { type: 'button' } } );
				const group = el( 'fieldset', { class: 'optikit-field optikit-field--list', attrs: { 'aria-describedby': describedBy } }, [
					el( 'legend', { class: 'optikit-field__label', text: field.label } ),
					help,
					body,
					el( 'div', { class: 'optikit-list__actions' }, [ add, full ] ),
					errorNode,
				] );
				const renumber = function () {
					rows.forEach( function ( row, index ) {
						row.title.textContent = ctx.sprintf( i18n.item, index + 1 );
					} );
					const max = field.maxItems || 50;
					add.disabled = rows.length >= max;
					full.hidden = rows.length < max;
				};
				const addRow = function ( value ) {
					const subs = ( field.fields || [] ).map( function ( sub ) {
						const control = buildField( ctx, id, sub, i18n );
						control.set( value && Object.prototype.hasOwnProperty.call( value, sub.key ) ? value[ sub.key ] : sub.value );
						return control;
					} );
					const title = el( 'span', { class: 'optikit-list__title' } );
					const remove = el( 'button', { class: 'button-link optikit-list__remove', text: i18n.remove, attrs: { type: 'button' } } );
					const node = el( 'div', { class: 'optikit-list__row' }, [
						el( 'div', { class: 'optikit-list__head' }, [ title, remove ] ),
						el( 'div', { class: 'optikit-list__fields' }, subs.map( function ( sub ) {
							return sub.wrap;
						} ) ),
					] );
					const row = { node: node, subs: subs, title: title };
					remove.addEventListener( 'click', function () {
						rows.splice( rows.indexOf( row ), 1 );
						node.remove();
						renumber();
						group.dispatchEvent( new Event( 'change', { bubbles: true } ) );
					} );
					rows.push( row );
					body.appendChild( node );
					renumber();
					return row;
				};
				add.addEventListener( 'click', function () {
					const row = addRow( null );
					const first = row.node.querySelector( 'input, select, textarea' );
					if ( first ) {
						first.focus();
					}
					group.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				} );
				get = function () {
					return rows.map( function ( row ) {
						const value = {};
						row.subs.forEach( function ( sub ) {
							value[ sub.key ] = sub.get();
						} );
						return value;
					} );
				};
				set = function ( value ) {
					rows.splice( 0 ).forEach( function ( row ) {
						row.node.remove();
					} );
					( Array.isArray( value ) ? value : [] ).forEach( addRow );
					renumber();
				};
				wrap = group;
				input = add;
				break;
			}

			case 'url':
			case 'email':
				input = textInput( field.type, { dir: 'ltr', spellcheck: 'false' } );
				get = function () {
					return input.value.trim();
				};
				set = function ( value ) {
					input.value = String( value );
				};
				break;

			default:
				input = textInput( 'text', { dir: dir, maxlength: field.maxLength, spellcheck: 'ltr' === dir ? 'false' : null } );
				get = function () {
					return input.value;
				};
				set = function ( value ) {
					input.value = String( value );
				};
		}

		if ( ! wrap ) {
			wrap = el( 'div', { class: 'optikit-field' }, [ labelFor(), input, help, errorNode ] );
		}
		set( field.value );

		return {
			key: field.key,
			field: field,
			wrap: wrap,
			get: get,
			set: set,
			error: function ( message ) {
				errorNode.textContent = message || '';
				errorNode.hidden = ! message;
				wrap.classList.toggle( 'has-error', !! message );
				if ( input ) {
					if ( message ) {
						input.setAttribute( 'aria-invalid', 'true' );
					} else {
						input.removeAttribute( 'aria-invalid' );
					}
				}
			},
			focus: function () {
				const target = wrap.querySelector( 'input, select, textarea, button' );
				if ( target ) {
					target.focus();
				}
			},
		};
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
		const controls = [];
		const base = 'optikit-' + module.id;

		( module.sections || [] ).forEach( function ( section ) {
			const holder = section.title
				? el( 'fieldset', { class: 'optikit-section' }, [ el( 'legend', { class: 'optikit-section__title', text: section.title } ) ] )
				: el( 'div', { class: 'optikit-section optikit-section--plain' } );
			( section.fields || [] ).forEach( function ( field ) {
				const control = buildField( ctx, base, field, i18n );
				controls.push( control );
				holder.appendChild( control.wrap );
			} );
			form.appendChild( holder );
		} );
		form.appendChild( el( 'div', { class: 'optikit-form__actions' }, [ button, status ] ) );

		function values() {
			const out = {};
			controls.forEach( function ( control ) {
				out[ control.key ] = control.get();
			} );
			return out;
		}

		// show_if: hidden fields are also disabled, so the browser does not validate them.
		function refresh() {
			const current = values();
			controls.forEach( function ( control ) {
				if ( ! control.field.showIf ) {
					return;
				}
				const show = visible( control.field.showIf, current );
				control.wrap.hidden = ! show;
				control.wrap.querySelectorAll( 'input, select, textarea, button' ).forEach( function ( node ) {
					node.disabled = ! show;
				} );
			} );
		}

		form.addEventListener( 'change', refresh );
		form.addEventListener( 'input', refresh );
		refresh();

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			controls.forEach( function ( control ) {
				control.error( '' );
			} );
			if ( ! form.checkValidity() ) {
				status.textContent = i18n.invalid;
				form.reportValidity();
				return;
			}
			button.disabled = true;
			status.textContent = ctx.l10n.saving;
			ctx.saveModule( module.id, { settings: values() } )
				.then( function ( response ) {
					const saved = response.settings || {};
					controls.forEach( function ( control ) {
						if ( Object.prototype.hasOwnProperty.call( saved, control.key ) ) {
							control.set( saved[ control.key ] );
						}
					} );
					refresh();
					// Notices of listeners, e.g. "Sahel was downloaded and installed" (optikit_module_saved_notices).
					const notices = response.notices || [];
					status.textContent = [ ctx.l10n.saved ].concat( notices.map( function ( notice ) {
						return notice.message;
					} ) ).join( ' ' );
					status.classList.toggle( 'is-error', notices.some( function ( notice ) {
						return 'error' === notice.type;
					} ) );
					if ( notices.length ) {
						ctx.emit( 'optikit:fonts-changed', { id: module.id } );
					}
				} )
				.catch( function ( error ) {
					const errors = ( error && error.data && error.data.errors ) || {};
					let first = null;
					controls.forEach( function ( control ) {
						if ( 'string' === typeof errors[ control.key ] ) {
							control.error( errors[ control.key ] );
							first = first || control;
						}
					} );
					if ( first ) {
						first.focus();
					}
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
				module.addon ? el( 'span', { class: 'optikit-badge optikit-badge--addon', text: module.addon } ) : null,
			].concat( ( module.languages || [] ).map( function ( language ) {
				return el( 'span', { class: 'optikit-badge optikit-badge--language', text: language, attrs: { dir: 'auto' } } );
			} ), [
				badge,
			] ) ),
			form,
		] );
	}

	admin.registerTab( 'settings', {
		mount: function ( root, data, ctx ) {
			const el = ctx.el;
			const i18n = data.i18n || {};
			const badges = {};
			if ( ! data.categories || ! data.categories.length ) {
				root.appendChild( el( 'p', { class: 'optikit-intro', text: i18n.intro } ) );
				root.appendChild( el( 'p', { class: 'optikit-empty', text: i18n.empty } ) );
				return;
			}
			// Same category grouping as the Modules tab (ADR-0022).
			ctx.categoryView( root, data.categories, {
				prefix: 'optikit-scat-',
				intro: i18n.intro,
				gridClass: 'optikit-cards optikit-cards--wide',
				i18n: i18n,
				build: function ( module ) {
					const node = moduleCard( ctx, module, i18n, badges );
					const labels = [];
					( module.sections || [] ).forEach( function ( section ) {
						labels.push( section.title || '' );
						( section.fields || [] ).forEach( function ( field ) {
							labels.push( field.label || '' );
						} );
					} );
					return { node: node, text: module.name + ' ' + labels.join( ' ' ) + ' ' + ( module.languages || [] ).join( ' ' ) };
				},
			} );

			// A module switched on the Modules tab: update the badge only, keep the forms.
			ctx.on( 'optikit:module-changed', function ( event ) {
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
