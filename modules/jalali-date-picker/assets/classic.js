/**
 * Jalali date picker for the classic publish box and Quick Edit (ADR-0025).
 *
 * Adds a Jalali day / month / year row next to core's date fields (mm, jj,
 * aa) and keeps both in sync. Only core's Gregorian fields are submitted, so
 * WordPress saves the date exactly as it always does. DOM is built with
 * createElement/textContent only.
 *
 * @package Optikit
 */

( function () {
	'use strict';

	const J = window.optikitJalali;
	const data = window.optikitJalaliPicker || {};
	const i18n = data.i18n || {};
	const months = data.months || [];
	const where = window.optikitJalaliPickerScope || { classic: true, quick: true };
	if ( ! J ) {
		return;
	}

	function el( tag, attrs, children ) {
		const node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			if ( 'text' === key ) {
				node.textContent = String( attrs[ key ] );
			} else if ( 'class' === key ) {
				node.className = String( attrs[ key ] );
			} else {
				node.setAttribute( key, String( attrs[ key ] ) );
			}
		} );
		( children || [] ).forEach( function ( child ) {
			node.appendChild( 'string' === typeof child ? document.createTextNode( child ) : child );
		} );
		return node;
	}

	function pad( value ) {
		return ( value < 10 ? '0' : '' ) + value;
	}

	function show( value ) {
		return 'latin' === data.digits ? String( value ) : J.persianDigits( value );
	}

	/**
	 * Adds the Jalali row to a container that holds core's mm/jj/aa fields.
	 *
	 * @param {Element}       wrap  The .timestamp-wrap element.
	 * @param {Element|null}  stamp Element showing the chosen date (classic box), or null.
	 */
	function enhance( wrap, stamp ) {
		const scope = wrap.parentNode;
		if ( ! scope || scope.querySelector( '.optikit-jalali-picker' ) ) {
			return;
		}
		const core = {
			mm: scope.querySelector( '[name="mm"]' ),
			jj: scope.querySelector( '[name="jj"]' ),
			aa: scope.querySelector( '[name="aa"]' ),
			hh: scope.querySelector( '[name="hh"]' ),
			mn: scope.querySelector( '[name="mn"]' ),
		};
		if ( ! core.mm || ! core.jj || ! core.aa ) {
			return;
		}
		const day = el( 'input', { type: 'text', inputmode: 'numeric', size: '2', maxlength: '2', dir: 'ltr', class: 'optikit-jalali-picker__day', 'aria-label': i18n.day } );
		const month = el( 'select', { class: 'optikit-jalali-picker__month', 'aria-label': i18n.month } );
		months.forEach( function ( name, index ) {
			month.appendChild( el( 'option', { value: String( index + 1 ), text: name } ) );
		} );
		const year = el( 'input', { type: 'text', inputmode: 'numeric', size: '4', maxlength: '4', dir: 'ltr', class: 'optikit-jalali-picker__year', 'aria-label': i18n.year } );
		const row = el( 'fieldset', { class: 'optikit-jalali-picker' }, [
			el( 'legend', { class: 'optikit-jalali-picker__legend', text: i18n.legend } ),
			day, ' ', month, ' ', year,
		] );
		wrap.parentNode.insertBefore( row, wrap );

		function fromCore() {
			const gy = parseInt( core.aa.value, 10 );
			const gm = parseInt( core.mm.value, 10 );
			const gd = parseInt( core.jj.value, 10 );
			const date = new Date( Date.UTC( gy, gm - 1, gd ) );
			if ( ! gy || ! gm || ! gd || date.getUTCDate() !== gd || date.getUTCMonth() !== gm - 1 ) {
				return;
			}
			const j = J.toJalali( gy, gm, gd );
			year.value = show( j[ 0 ] );
			month.value = String( j[ 1 ] );
			day.value = show( j[ 2 ] );
			setValid( true );
			updateStamp();
		}

		function toCore() {
			const jy = J.toNumber( year.value );
			const jm = parseInt( month.value, 10 );
			const jd = J.toNumber( day.value );
			let g;
			try {
				g = J.toGregorian( jy, jm, jd );
			} catch ( e ) {
				setValid( false );
				return;
			}
			setValid( true );
			core.aa.value = String( g[ 0 ] );
			core.mm.value = pad( g[ 1 ] );
			core.jj.value = pad( g[ 2 ] );
			[ core.aa, core.mm, core.jj ].forEach( function ( field ) {
				field.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			} );
			updateStamp();
		}

		function setValid( valid ) {
			[ day, year ].forEach( function ( field ) {
				if ( valid ) {
					field.removeAttribute( 'aria-invalid' );
				} else {
					field.setAttribute( 'aria-invalid', 'true' );
				}
			} );
		}

		function updateStamp() {
			if ( ! stamp ) {
				return;
			}
			const time = core.hh && core.mn ? ' ' + show( pad( parseInt( core.hh.value, 10 ) || 0 ) + ':' + pad( parseInt( core.mn.value, 10 ) || 0 ) ) : '';
			stamp.textContent = day.value && year.value ? '(' + day.value + ' ' + months[ parseInt( month.value, 10 ) - 1 ] + ' ' + year.value + time + ')' : '';
		}

		[ core.mm, core.jj, core.aa, core.hh, core.mn ].forEach( function ( field ) {
			if ( field ) {
				field.addEventListener( 'change', fromCore );
				field.addEventListener( 'input', fromCore );
			}
		} );
		day.addEventListener( 'change', toCore );
		year.addEventListener( 'change', toCore );
		month.addEventListener( 'change', toCore );
		fromCore();
	}

	function init() {
		// Classic publish box.
		const box = where.classic ? document.querySelector( '#timestampdiv .timestamp-wrap' ) : null;
		if ( box ) {
			const label = document.getElementById( 'timestamp' );
			let stamp = null;
			if ( label && label.parentNode ) {
				stamp = el( 'span', { class: 'optikit-jalali-stamp', dir: 'auto' } );
				label.parentNode.insertBefore( stamp, label.nextSibling );
			}
			enhance( box, stamp );
			// Cancel restores core's fields without a change event.
			const cancel = document.querySelector( '#timestampdiv .cancel-timestamp' );
			if ( cancel ) {
				cancel.addEventListener( 'click', function () {
					window.requestAnimationFrame( function () {
						box.parentNode.querySelector( '[name="aa"]' ).dispatchEvent( new Event( 'change' ) );
					} );
				} );
			}
		}
		// Quick Edit rows are cloned and filled by inline-edit-post.js, then inserted.
		const list = document.getElementById( 'the-list' );
		if ( where.quick && list && 'MutationObserver' in window ) {
			new window.MutationObserver( function ( mutations ) {
				mutations.forEach( function ( mutation ) {
					mutation.addedNodes.forEach( function ( node ) {
						if ( node.nodeType === 1 && node.classList.contains( 'inline-editor' ) ) {
							const wrap = node.querySelector( '.inline-edit-date .timestamp-wrap' );
							if ( wrap ) {
								enhance( wrap, null );
							}
						}
					} );
				} );
			} ).observe( list, { childList: true } );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
