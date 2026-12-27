<?php
/**
 * Validation of CSS values typed by site owners.
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Strict parsers that return a value safe to print inside a CSS rule, or ''.
 * Use them both when a setting is saved (validate) and when it is printed,
 * so a value that was stored by an older version or by hand is never printed
 * unchecked.
 */
final class Css {

	/**
	 * Default units for content widths and their allowed ranges.
	 */
	const WIDTH_UNITS = array(
		'px'  => array( 320, 3840 ),
		'%'   => array( 30, 100 ),
		'rem' => array( 20, 240 ),
	);

	/**
	 * Parses a length such as "1200px", "90%" or "75.5rem".
	 *
	 * @param mixed                            $value Raw value.
	 * @param array<string, array<int, float>> $units Unit => array( min, max ).
	 * @return string Normalized length ("1200px"), or '' when invalid.
	 */
	public static function length( $value, array $units = self::WIDTH_UNITS ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = strtolower( trim( $value ) );
		if ( 1 !== preg_match( '/^(\d{1,4}(?:\.\d{1,2})?)(px|%|rem|em|vw)$/', $value, $m ) || ! isset( $units[ $m[2] ] ) ) {
			return '';
		}
		$number = (float) $m[1];
		if ( $number < $units[ $m[2] ][0] || $number > $units[ $m[2] ][1] ) {
			return '';
		}
		// 1200.50 → 1200.5; 1200.00 → 1200.
		$text = rtrim( rtrim( number_format( $number, 2, '.', '' ), '0' ), '.' );
		return $text . $m[2];
	}
}
