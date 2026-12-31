<?php
/**
 * Whole numbers in Persian words, for amounts in words on invoices (ADR-0057).
 *
 * @package Optikit
 */

namespace Optikit\I18n;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts an integer to Persian words: 6910000 → «شش میلیون و نهصد و ده هزار».
 * Pure functions, no WordPress state.
 */
final class Persian_Words {

	/**
	 * 0-19.
	 */
	const SMALL = array( 'صفر', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه', 'ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده' );

	/**
	 * Tens 20-90 (index = tens digit).
	 */
	const TENS = array( '', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود' );

	/**
	 * Hundreds 100-900 (index = hundreds digit).
	 */
	const HUNDREDS = array( '', 'صد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد' );

	/**
	 * Scales of thousands.
	 */
	const SCALES = array( '', 'هزار', 'میلیون', 'میلیارد', 'تریلیون' );

	/**
	 * Separator between parts («و» with spaces).
	 */
	const AND_WORD = ' و ';

	/**
	 * Persian words of an integer (|n| < 10^15).
	 *
	 * @param int $number Number.
	 * @return string Words, or '' when the number is out of range.
	 */
	public static function number( int $number ): string {
		if ( 0 === $number ) {
			return self::SMALL[0];
		}
		if ( $number < 0 ) {
			// -PHP_INT_MAX - 1 has no positive counterpart; the range check below refuses it anyway.
			return $number < -999999999999999 ? '' : 'منفی ' . self::number( -$number );
		}
		if ( $number > 999999999999999 ) {
			return '';
		}
		$parts = array();
		$scale = 0;
		while ( $number > 0 ) {
			$group = $number % 1000;
			if ( $group > 0 ) {
				$words = self::below_thousand( $group );
				if ( $scale > 0 ) {
					$words .= ' ' . self::SCALES[ $scale ];
				}
				array_unshift( $parts, $words );
			}
			$number = intdiv( $number, 1000 );
			++$scale;
		}
		return implode( self::AND_WORD, $parts );
	}

	/**
	 * Words of 1-999.
	 *
	 * @param int $number Number.
	 * @return string
	 */
	private static function below_thousand( int $number ): string {
		$parts    = array();
		$hundreds = intdiv( $number, 100 );
		$rest     = $number % 100;
		if ( $hundreds > 0 ) {
			$parts[] = self::HUNDREDS[ $hundreds ];
		}
		if ( $rest > 0 && $rest < 20 ) {
			$parts[] = self::SMALL[ $rest ];
		} elseif ( $rest >= 20 ) {
			$parts[] = self::TENS[ intdiv( $rest, 10 ) ];
			if ( 0 !== $rest % 10 ) {
				$parts[] = self::SMALL[ $rest % 10 ];
			}
		}
		return implode( self::AND_WORD, $parts );
	}
}
