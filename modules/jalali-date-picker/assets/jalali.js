/**
 * Jalali calendar arithmetic for the date pickers (ADR-0025). Same algorithm
 * as Optikit\I18n\Jalali (exact, with the 33-year-cycle breaks); a change in
 * one must be made in the other. Exposes window.optikitJalali.
 *
 * @package Optikit
 */

( function () {
	'use strict';

	const BREAKS = [ -61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178 ];

	function div( a, b ) {
		return Math.trunc( a / b );
	}

	function mod( a, b ) {
		return a - div( a, b ) * b;
	}

	function cal( jy ) {
		const count = BREAKS.length;
		if ( jy < BREAKS[ 0 ] || jy >= BREAKS[ count - 1 ] ) {
			throw new RangeError( 'Jalali year out of range' );
		}
		const gy = jy + 621;
		let leapJ = -14;
		let jp = BREAKS[ 0 ];
		let jump = 0;
		for ( let i = 1; i < count; i++ ) {
			const jm = BREAKS[ i ];
			jump = jm - jp;
			if ( jy < jm ) {
				break;
			}
			leapJ += div( jump, 33 ) * 8 + div( mod( jump, 33 ), 4 );
			jp = jm;
		}
		let n = jy - jp;
		leapJ += div( n, 33 ) * 8 + div( mod( n, 33 ) + 3, 4 );
		if ( 4 === mod( jump, 33 ) && 4 === jump - n ) {
			leapJ += 1;
		}
		const leapG = div( gy, 4 ) - div( ( div( gy, 100 ) + 1 ) * 3, 4 ) - 150;
		const march = 20 + leapJ - leapG;
		if ( jump - n < 6 ) {
			n = n - jump + div( jump + 4, 33 ) * 33;
		}
		let leap = mod( mod( n + 1, 33 ) - 1, 4 );
		if ( -1 === leap ) {
			leap = 4;
		}
		return { leap: leap, gy: gy, march: march };
	}

	function g2d( gy, gm, gd ) {
		let d = div( ( gy + div( gm - 8, 6 ) + 100100 ) * 1461, 4 ) + div( 153 * mod( gm + 9, 12 ) + 2, 5 ) + gd - 34840408;
		d = d - div( div( gy + 100100 + div( gm - 8, 6 ), 100 ) * 3, 4 ) + 752;
		return d;
	}

	function d2g( jdn ) {
		let j = 4 * jdn + 139361631;
		j = j + div( div( 4 * jdn + 183187720, 146097 ) * 3, 4 ) * 4 - 3908;
		const i = div( mod( j, 1461 ), 4 ) * 5 + 308;
		const gd = div( mod( i, 153 ), 5 ) + 1;
		const gm = mod( div( i, 153 ), 12 ) + 1;
		const gy = div( j, 1461 ) - 100100 + div( 8 - gm, 6 );
		return [ gy, gm, gd ];
	}

	function monthDays( jy, jm ) {
		if ( jm < 1 || jm > 12 ) {
			return 0;
		}
		if ( jm <= 6 ) {
			return 31;
		}
		if ( jm <= 11 ) {
			return 30;
		}
		return 0 === cal( jy ).leap ? 30 : 29;
	}

	function toGregorian( jy, jm, jd ) {
		if ( jd < 1 || jd > monthDays( jy, jm ) ) {
			throw new RangeError( 'Invalid Jalali date' );
		}
		const r = cal( jy );
		return d2g( g2d( r.gy, 3, r.march ) + ( jm - 1 ) * 31 - div( jm, 7 ) * ( jm - 7 ) + jd - 1 );
	}

	function toJalali( gy, gm, gd ) {
		const jdn = g2d( gy, gm, gd );
		let jy = d2g( jdn )[ 0 ] - 621;
		const r = cal( jy );
		let k = jdn - g2d( r.gy, 3, r.march );
		if ( k >= 0 ) {
			if ( k <= 185 ) {
				return [ jy, 1 + div( k, 31 ), mod( k, 31 ) + 1 ];
			}
			k -= 186;
		} else {
			jy -= 1;
			k += 179;
			if ( 1 === r.leap ) {
				k += 1;
			}
		}
		return [ jy, 7 + div( k, 30 ), mod( k, 30 ) + 1 ];
	}

	const PERSIAN = '۰۱۲۳۴۵۶۷۸۹';

	window.optikitJalali = {
		toJalali: toJalali,
		toGregorian: toGregorian,
		monthDays: monthDays,
		/**
		 * Latin, Persian or Arabic-Indic digits in a string to a number (NaN when empty or not a number).
		 *
		 * @param {string} value Text.
		 * @return {number} Number.
		 */
		toNumber: function ( value ) {
			const latin = String( value ).trim().replace( /[۰-۹]/g, function ( d ) {
				return String( PERSIAN.indexOf( d ) );
			} ).replace( /[٠-٩]/g, function ( d ) {
				return String( d.charCodeAt( 0 ) - 0x0660 );
			} );
			return /^\d+$/.test( latin ) ? parseInt( latin, 10 ) : NaN;
		},
		/**
		 * Latin digits to Persian digits.
		 *
		 * @param {string|number} value Text.
		 * @return {string} Text.
		 */
		persianDigits: function ( value ) {
			return String( value ).replace( /[0-9]/g, function ( d ) {
				return PERSIAN.charAt( parseInt( d, 10 ) );
			} );
		},
	};
}() );
