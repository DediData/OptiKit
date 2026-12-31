<?php
/**
 * Iranian identity numbers: national code (کد ملی) and the national ID of a
 * legal entity (شناسه ملی) (ADR-0057).
 *
 * @package Optikit
 */

namespace Optikit\I18n;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalizing and checksum validation. Pure functions, no WordPress state;
 * shared by the invoice module and any later Iranian checkout validation.
 */
final class Iran_Id {

	/**
	 * Weights of the legal-entity national ID check digit.
	 */
	const LEGAL_WEIGHTS = array( 29, 27, 23, 19, 17 );

	/**
	 * Latin digits only: Persian/Arabic digits become Latin; spaces, dashes,
	 * dots, slashes, ZWNJ and bidi marks are removed. Other characters stay,
	 * so validation can refuse them.
	 *
	 * @param string $value Typed value.
	 * @return string
	 */
	public static function compact( string $value ): string {
		$value = Digits::to_latin( $value );
		return (string) preg_replace( '/[\s\x{00A0}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}\x{2010}-\x{2015}\x{2212}._\/-]+/u', '', $value );
	}

	/**
	 * Whether a national code (10 digits) is valid: the last digit is the
	 * mod-11 check digit of the first nine (weights 10 … 2), and the code is
	 * not ten identical digits.
	 *
	 * @param string $code Compacted national code.
	 * @return bool
	 */
	public static function is_valid_national_code( string $code ): bool {
		if ( 1 !== preg_match( '/^\d{10}$/', $code ) || 1 === preg_match( '/^(\d)\1{9}$/', $code ) ) {
			return false;
		}
		$sum = 0;
		for ( $i = 0; $i < 9; $i++ ) {
			$sum += (int) $code[ $i ] * ( 10 - $i );
		}
		$remainder = $sum % 11;
		$check     = (int) $code[9];
		return $remainder < 2 ? $remainder === $check : 11 - $remainder === $check;
	}

	/**
	 * Whether a legal entity's national ID (11 digits) is valid: the last
	 * digit is the check digit computed from the first ten, each increased by
	 * the tenth digit + 2 and weighted 29, 27, 23, 19, 17 (repeating), mod 11
	 * (10 counts as 0). Digits 4-9 may not all be zero.
	 *
	 * @param string $id Compacted national ID.
	 * @return bool
	 */
	public static function is_valid_legal_id( string $id ): bool {
		if ( 1 !== preg_match( '/^\d{11}$/', $id ) || '000000' === substr( $id, 3, 6 ) ) {
			return false;
		}
		$add = (int) $id[9] + 2;
		$sum = 0;
		for ( $i = 0; $i < 10; $i++ ) {
			$sum += ( (int) $id[ $i ] + $add ) * self::LEGAL_WEIGHTS[ $i % 5 ];
		}
		$remainder = $sum % 11;
		if ( 10 === $remainder ) {
			$remainder = 0;
		}
		return (int) $id[10] === $remainder;
	}

	/**
	 * Whether an economic code (کد اقتصادی) has a plausible shape: 11 to 14
	 * digits (legal entities use their 11-digit national ID, individuals
	 * historically 12 or 14 digits). No checksum is defined for it.
	 *
	 * @param string $code Compacted economic code.
	 * @return bool
	 */
	public static function is_valid_economic_code( string $code ): bool {
		return 1 === preg_match( '/^\d{10,14}$/', $code );
	}
}
