/**
 * OptiKit screen, Modules tab: cards grouped by category (ADR-0022) with on/off switches,
 * and each module's settings in a collapsible panel under its card (R133, ADR-0058):
 * a "Settings" disclosure button (aria-expanded) shows while the module is on and has
 * settings; the form is built on first open and saves with its own button through the
 * module REST route (capability + wp_rest nonce). `#optikit-settings-<id>` or
 * `&module=<id>` opens a panel (old Settings tab links are redirected here).
 * Module API v2 fields (ADR-0018): bool, int, string, enum/select, textarea,
 * multiselect, list (repeater), color, url, email, secret, map (one select per
 * key, ADR-0061); sections, help text,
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

			case 'map': {
				// One select per row (post type, role…); the first choice is the default and is not stored.
				const selects = [];
				const group = el( 'fieldset', { class: 'optikit-field optikit-field--group optikit-field--map', attrs: { 'aria-describedby': describedBy } }, [
					el( 'legend', { class: 'optikit-field__label', text: field.label } ),
				] );
				const grid = el( 'div', { class: 'optikit-map' } );
				const choices = field.choices || [];
				( field.rows || [] ).forEach( function ( row ) {
					const rowId = nextId( id );
					const select = el( 'select', { attrs: { id: rowId } } );
					choices.forEach( function ( choice ) {
						select.appendChild( el( 'option', { text: choice.label, attrs: { value: choice.value } } ) );
					} );
					selects.push( { key: String( row.key ), select: select } );
					grid.appendChild( el( 'label', { class: 'optikit-map__label', text: row.label, attrs: { for: rowId } } ) );
					grid.appendChild( select );
				} );
				group.appendChild( grid );
				group.appendChild( help || document.createTextNode( '' ) );
				group.appendChild( errorNode );
				get = function () {
					const out = {};
					const first = choices.length ? String( choices[ 0 ].value ) : '';
					selects.forEach( function ( item ) {
						if ( item.select.value !== first ) {
							out[ item.key ] = item.select.value;
						}
					} );
					return out;
				};
				set = function ( value ) {
					const map = value && 'object' === typeof value && ! Array.isArray( value ) ? value : {};
					selects.forEach( function ( item ) {
						const wanted = Object.prototype.hasOwnProperty.call( map, item.key ) ? String( map[ item.key ] ) : '';
						const known = choices.some( function ( choice ) {
							return String( choice.value ) === wanted;
						} );
						item.select.value = known ? wanted : ( choices.length ? String( choices[ 0 ].value ) : '' );
					} );
				};
				wrap = group;
				input = selects.length ? selects[ 0 ].select : null;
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

			case 'secret': {
				// Secret fields (R144): the stored value never reaches the browser. Empty keeps it,
				// the "Remove" box clears it (sent as false), anything typed replaces it.
				let saved = !! field.saved;
				input = textInput( 'password', { dir: 'ltr', spellcheck: 'false', autocomplete: 'new-password', maxlength: field.maxLength } );
				const note = el( 'p', { class: 'description optikit-field__help', text: i18n.secretSaved } );
				const clearId = nextId( id + '-clear' );
				const clear = el( 'input', { attrs: { type: 'checkbox', id: clearId } } );
				const clearRow = el( 'label', { class: 'optikit-choice', attrs: { for: clearId } }, [ clear, ' ', i18n.secretClear ] );
				const paint = function () {
					note.hidden = ! saved;
					clearRow.hidden = ! saved;
				};
				get = function () {
					return clear.checked ? false : input.value.trim();
				};
				set = function () {
					if ( clear.checked ) {
						saved = false;
					} else if ( input.value.trim() ) {
						saved = true;
					}
					input.value = '';
					clear.checked = false;
					paint();
				};
				wrap = el( 'div', { class: 'optikit-field optikit-field--secret' }, [ labelFor(), input, note, clearRow, help, errorNode ] );
				paint();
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

	/**
	 * The settings form of one module (shown in the panel under its card).
	 *
	 * @param {Object} ctx    Tab context.
	 * @param {Object} module Module entry with its sections.
	 * @param {Object} i18n   Strings.
	 * @return {HTMLFormElement} Form.
	 */
	function settingsForm( ctx, module, i18n ) {
		const el = ctx.el;
		const status = el( 'span', { class: 'optikit-form__status', attrs: { 'aria-live': 'polite' } } );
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

		return form;
	}

	function switchControl( ctx, module, i18n, card, status, changed ) {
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
					changed( on );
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

	function card( ctx, module, data, openers ) {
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
		const panel = settingsPanel( ctx, module, i18n, node );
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
			module.locked ? null : switchControl( ctx, module, i18n, node, status, panel.changed ),
		] ) );
		node.appendChild( header );
		node.appendChild( el( 'p', { class: 'optikit-card__description', text: module.description } ) );
		if ( module.addon ) {
			node.appendChild( el( 'p', { class: 'optikit-card__source', text: ctx.sprintf( i18n.from, module.addon ) } ) );
		}
		if ( module.languageNote ) {
			node.appendChild( el( 'p', { class: 'optikit-card__note', text: module.languageNote } ) );
		}
		// Card extras (metadata `card`, R144): a highlighted note, a status line and admin links.
		if ( module.card && module.card.note ) {
			node.appendChild( el( 'p', { class: 'optikit-card__note optikit-card__note--info', text: module.card.note, attrs: { role: 'note' } } ) );
		}
		if ( module.card && ( module.card.text || ( module.card.links || [] ).length ) ) {
			node.appendChild( el( 'p', { class: 'optikit-card__info' }, [
				module.card.text ? el( 'span', { text: module.card.text } ) : null,
			].concat( ( module.card.links || [] ).map( function ( link ) {
				return /^https?:\/\//.test( link.url ) ? el( 'a', { class: 'optikit-link', text: link.label, attrs: { href: link.url } } ) : null;
			} ) ) ) );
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
			if ( panel.toggle ) {
				footer.appendChild( panel.toggle );
			}
		}
		if ( footer.firstChild ) {
			node.appendChild( footer );
		}
		if ( panel.node ) {
			node.appendChild( panel.node );
			openers[ panel.node.id ] = panel.reveal;
		}
		return node;
	}

	/**
	 * Collapsible settings panel under a card (ADR-0058). Panels open
	 * independently; the form is built on first open.
	 *
	 * @param {Object}      ctx    Tab context.
	 * @param {Object}      module Module entry.
	 * @param {Object}      i18n   Strings.
	 * @param {HTMLElement} node   The card.
	 * @return {Object} { toggle, node, changed( on ), reveal() }; toggle and node are null without settings.
	 */
	function settingsPanel( ctx, module, i18n, node ) {
		const el = ctx.el;
		if ( module.locked || ! module.hasSettings || ! ( module.sections || [] ).length ) {
			return { toggle: null, node: null, changed: function () {}, reveal: null };
		}
		const id = 'optikit-settings-' + module.id;
		const panel = el( 'div', {
			class: 'optikit-card__settings',
			attrs: { id: id, role: 'region', 'aria-label': ctx.sprintf( i18n.settingsOf, module.name ), hidden: true },
		} );
		const toggle = el( 'button', {
			class: 'button-link optikit-card__toggle',
			attrs: { type: 'button', 'aria-expanded': 'false', 'aria-controls': id },
		}, [
			el( 'span', { text: i18n.settings } ),
			el( 'span', { class: 'dashicons dashicons-arrow-down-alt2', attrs: { 'aria-hidden': 'true' } } ),
		] );
		let built = false;
		toggle.hidden = ! module.enabled;

		function setOpen( open, keepUrl ) {
			if ( open && ! built ) {
				panel.appendChild( settingsForm( ctx, module, i18n ) );
				built = true;
			}
			panel.hidden = ! open;
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			node.classList.toggle( 'is-expanded', open );
			if ( ! keepUrl ) {
				// The address names the open panel, so it can be bookmarked or shared.
				const base = window.location.href.split( '#' )[ 0 ];
				if ( open ) {
					window.history.replaceState( window.history.state, '', base + '#' + id );
				} else if ( window.location.hash === '#' + id ) {
					window.history.replaceState( window.history.state, '', base );
				}
			}
		}

		toggle.addEventListener( 'click', function () {
			setOpen( panel.hidden, false );
		} );

		return {
			toggle: toggle,
			node: panel,
			// The module was switched: the toggle shows only while it is on.
			changed: function ( on ) {
				module.enabled = on;
				toggle.hidden = ! on;
				if ( ! on && ! panel.hidden ) {
					setOpen( false, false );
				}
			},
			// Deep link: opens the panel while the module is on.
			reveal: function () {
				if ( module.enabled ) {
					setOpen( true, true );
				}
			},
		};
	}

	admin.registerTab( 'modules', {
		mount: function ( root, data, ctx ) {
			const openers = {};
			// Grouped by category with a sticky category bar and search (ADR-0022).
			ctx.categoryView( root, data.categories || [], {
				prefix: 'optikit-cat-',
				intro: ( data.i18n || {} ).intro,
				i18n: data.i18n || {},
				build: function ( module ) {
					const labels = [];
					( module.sections || [] ).forEach( function ( section ) {
						labels.push( section.title || '' );
						( section.fields || [] ).forEach( function ( field ) {
							labels.push( field.label || '' );
						} );
					} );
					return {
						node: card( ctx, module, data, openers ),
						text: [ module.name, module.description ].concat( module.languages || [], labels ).join( ' ' ),
					};
				},
			} );

			// Deep links (#optikit-settings-<id>, &module=<id>): open the panel, scroll to its card.
			ctx.on( 'optikit:reveal', function ( event ) {
				const detail = event.detail || {};
				if ( Object.prototype.hasOwnProperty.call( openers, detail.id ) ) {
					openers[ detail.id ]();
					detail.target = document.getElementById( detail.id ).closest( '.optikit-card' );
				}
			} );
		},
	} );
}() );
