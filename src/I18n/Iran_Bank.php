<?php
/**
 * Iranian bank identifiers: Sheba (IBAN) and Shetab card numbers (ADR-0037).
 *
 * @package Optikit
 */

namespace Optikit\I18n;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalizing, validating, formatting and masking of Sheba numbers
 * (IR + 24 digits, ISO 7064 mod-97), Shetab card numbers (16 digits, Luhn)
 * and account holder names. Pure functions, no WordPress state.
 */
final class Iran_Bank {

	/**
	 * Mask character.
	 */
	const MASK = '•';

	/**
	 * Latin digits and upper-case letters only: Persian/Arabic digits become
	 * Latin; spaces (also non-breaking), dashes, dots, underscores, slashes,
	 * ZWNJ/ZWJ and bidi marks are removed.
	 *
	 * @param string $value Typed value.
	 * @return string
	 */
	public static function compact( string $value ): string {
		$value = Digits::to_latin( $value );
		$value = (string) preg_replace( '/[\s\x{00A0}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}\x{2010}-\x{2015}\x{2212}._\/-]+/u', '', $value );
		return strtoupper( $value );
	}

	/**
	 * Normalized Sheba number: `IR` + 24 digits (24 digits alone get `IR`).
	 * Returns the compacted input when it does not have that shape, so
	 * validation can report it.
	 *
	 * @param string $value Typed value.
	 * @return string
	 */
	public static function normalize_sheba( string $value ): string {
		$value = self::compact( $value );
		if ( 1 === preg_match( '/^\d{24}$/', $value ) ) {
			$value = 'IR' . $value;
		}
		return $value;
	}

	/**
	 * Whether a normalized Sheba number is valid: IR + 24 digits and the
	 * ISO 7064 mod-97 check (remainder 1).
	 *
	 * @param string $sheba Normalized Sheba number.
	 * @return bool
	 */
	public static function is_valid_sheba( string $sheba ): bool {
		if ( 1 !== preg_match( '/^IR\d{24}$/', $sheba ) ) {
			return false;
		}
		// Move the country code and check digits to the end; I = 18, R = 27.
		$digits    = substr( $sheba, 4 ) . '1827' . substr( $sheba, 2, 2 );
		$remainder = 0;
		foreach ( str_split( $digits, 7 ) as $chunk ) {
			$remainder = (int) ( $remainder . $chunk ) % 97;
		}
		return 1 === $remainder;
	}

	/**
	 * Normalized card number (digits only).
	 *
	 * @param string $value Typed value.
	 * @return string
	 */
	public static function normalize_card( string $value ): string {
		return self::compact( $value );
	}

	/**
	 * Whether a normalized card number is valid: 16 digits and the Luhn check.
	 *
	 * @param string $card Normalized card number.
	 * @return bool
	 */
	public static function is_valid_card( string $card ): bool {
		if ( 1 !== preg_match( '/^\d{16}$/', $card ) ) {
			return false;
		}
		$sum = 0;
		for ( $i = 0; $i < 16; $i++ ) {
			$digit = (int) $card[ 15 - $i ];
			if ( 1 === $i % 2 ) {
				$digit *= 2;
				if ( $digit > 9 ) {
					$digit -= 9;
				}
			}
			$sum += $digit;
		}
		return 0 === $sum % 10;
	}

	/**
	 * Normalized account holder name: Persian/Arabic letter variants kept as
	 * typed, whitespace collapsed, tags removed.
	 *
	 * @param string $value Typed value.
	 * @return string
	 */
	public static function normalize_holder( string $value ): string {
		$value = wp_strip_all_tags( $value );
		$value = (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $value );
		return trim( $value );
	}

	/**
	 * Whether a normalized holder name is plausible: 2–100 characters of
	 * letters and combining marks, spaces, ZWNJ, `.`, `'` and `-`, with at
	 * least two letters.
	 *
	 * @param string $name Normalized name.
	 * @return bool
	 */
	public static function is_valid_holder( string $name ): bool {
		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $name, 'UTF-8' ) : strlen( $name );
		return $length <= 100
			&& 1 === preg_match( '/^[\p{L}\p{M}\x{200C} .\'’-]+$/u', $name )
			&& preg_match_all( '/\p{L}/u', $name ) >= 2;
	}

	/**
	 * A number in groups of four (`IR12 3456 …`, `6037 9912 …`).
	 *
	 * @param string $value Normalized Sheba or card number.
	 * @return string
	 */
	public static function format( string $value ): string {
		return trim( implode( ' ', self::chunks( $value ) ) );
	}

	/**
	 * A number in groups of four with every digit but the last four masked
	 * (`IR•• •••• … ••12 34`, `•••• •••• •••• 1234`). Letters (the country
	 * code) stay visible.
	 *
	 * @param string $value Normalized Sheba or card number.
	 * @return string
	 */
	public static function mask( string $value ): string {
		$chars = self::chars( $value );
		$count = count( $chars );
		$shown = 0;
		for ( $i = $count - 1; $i >= 0; $i-- ) {
			if ( 1 === preg_match( '/\d/', $chars[ $i ] ) ) {
				if ( $shown < 4 ) {
					++$shown;
				} else {
					$chars[ $i ] = self::MASK;
				}
			}
		}
		return self::format( implode( '', $chars ) );
	}

	/**
	 * Groups of four characters (multibyte safe).
	 *
	 * @param string $value Value.
	 * @return array<int, string>
	 */
	private static function chunks( string $value ): array {
		return array_map( 'implode', array_chunk( self::chars( $value ), 4 ) );
	}

	/**
	 * Characters of a UTF-8 string.
	 *
	 * @param string $value Value.
	 * @return array<int, string>
	 */
	private static function chars( string $value ): array {
		$chars = preg_split( '//u', $value, -1, PREG_SPLIT_NO_EMPTY );
		return is_array( $chars ) ? $chars : array();
	}
}
