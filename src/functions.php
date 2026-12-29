<?php
/**
 * Global developer functions (ADR-0023). Documented in docs/DEVELOPER_API.md.
 *
 * Always available once OptiKit is active, whether or not any Persian module
 * is on. Every function is a thin wrapper of Optikit\I18n\Jalali or
 * Optikit\I18n\Digits and never throws: invalid input gives null.
 *
 * @package Optikit
 */

use Optikit\I18n\Digits;
use Optikit\I18n\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'optikit_jalali_date' ) ) {
	/**
	 * Formats a moment as a Jalali date with PHP date() letters.
	 *
	 * @param string                             $format         PHP date() format; c, r and U stay Gregorian (machine output).
	 * @param int|string|\DateTimeInterface|null $timestamp      Unix timestamp, DateTimeInterface, date string, or null for now.
	 * @param \DateTimeZone|string|null          $timezone       Timezone (object or name); null = the site timezone.
	 * @param bool                               $persian_digits Persian digits (default) or Latin digits.
	 * @return string|null Null when the time or timezone cannot be read.
	 */
	function optikit_jalali_date( string $format, $timestamp = null, $timezone = null, bool $persian_digits = true ): ?string {
		try {
			return Jalali::format( $format, $timestamp, $timezone, $persian_digits );
		} catch ( \InvalidArgumentException $e ) {
			return null;
		}
	}
}

if ( ! function_exists( 'optikit_gregorian_to_jalali' ) ) {
	/**
	 * Converts a Gregorian date to Jalali.
	 *
	 * @param int $year  Gregorian year.
	 * @param int $month Gregorian month (1-12).
	 * @param int $day   Gregorian day.
	 * @return array{0: int, 1: int, 2: int}|null [ year, month, day ] or null for an invalid date.
	 */
	function optikit_gregorian_to_jalali( int $year, int $month, int $day ): ?array {
		try {
			return Jalali::from_gregorian( $year, $month, $day );
		} catch ( \InvalidArgumentException $e ) {
			return null;
		}
	}
}

if ( ! function_exists( 'optikit_jalali_to_gregorian' ) ) {
	/**
	 * Converts a Jalali date to Gregorian.
	 *
	 * @param int $year  Jalali year.
	 * @param int $month Jalali month (1-12).
	 * @param int $day   Jalali day.
	 * @return array{0: int, 1: int, 2: int}|null [ year, month, day ] or null for an invalid date.
	 */
	function optikit_jalali_to_gregorian( int $year, int $month, int $day ): ?array {
		try {
			return Jalali::to_gregorian( $year, $month, $day );
		} catch ( \InvalidArgumentException $e ) {
			return null;
		}
	}
}

if ( ! function_exists( 'optikit_jalali_to_datetime' ) ) {
	/**
	 * The moment at a Jalali date and wall-clock time.
	 *
	 * @param int                       $year     Jalali year.
	 * @param int                       $month    Jalali month.
	 * @param int                       $day      Jalali day.
	 * @param int                       $hour     Hour (0-23).
	 * @param int                       $minute   Minute.
	 * @param int                       $second   Second.
	 * @param \DateTimeZone|string|null $timezone Timezone; null = the site timezone.
	 * @return \DateTimeImmutable|null
	 */
	function optikit_jalali_to_datetime( int $year, int $month, int $day, int $hour = 0, int $minute = 0, int $second = 0, $timezone = null ): ?\DateTimeImmutable {
		try {
			return Jalali::to_datetime( $year, $month, $day, $hour, $minute, $second, $timezone );
		} catch ( \InvalidArgumentException $e ) {
			return null;
		}
	}
}

if ( ! function_exists( 'optikit_jalali_is_leap' ) ) {
	/**
	 * Whether a Jalali year is a leap year (Esfand has 30 days).
	 *
	 * @param int $year Jalali year.
	 * @return bool|null Null for a year out of range (-61 to 3177).
	 */
	function optikit_jalali_is_leap( int $year ): ?bool {
		try {
			return Jalali::is_leap( $year );
		} catch ( \InvalidArgumentException $e ) {
			return null;
		}
	}
}

if ( ! function_exists( 'optikit_jalali_month_days' ) ) {
	/**
	 * Days in a Jalali month.
	 *
	 * @param int $year  Jalali year.
	 * @param int $month Jalali month (1-12).
	 * @return int|null Null for an invalid month or year.
	 */
	function optikit_jalali_month_days( int $year, int $month ): ?int {
		$days = Jalali::month_days( $year, $month );
		return 0 === $days ? null : $days;
	}
}

if ( ! function_exists( 'optikit_digits_to_persian' ) ) {
	/**
	 * Latin (0-9) and Arabic-Indic (٠-٩) digits to Persian digits (۰-۹) in plain text.
	 *
	 * @param string $text Plain text (for HTML use Optikit\I18n\Digits::html()).
	 * @return string
	 */
	function optikit_digits_to_persian( string $text ): string {
		return Digits::to_persian( $text );
	}
}

if ( ! function_exists( 'optikit_digits_to_latin' ) ) {
	/**
	 * Persian (۰-۹) and Arabic-Indic (٠-٩) digits to Latin digits (0-9).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	function optikit_digits_to_latin( string $text ): string {
		return Digits::to_latin( $text );
	}
}

if ( ! function_exists( 'optikit_payments' ) ) {
	/**
	 * The payment layer, or null while the Payment Gateways feature is off
	 * or cannot run (docs/PAYMENTS.md). Register consumers on the
	 * `optikit_payments_ready` action.
	 *
	 * @return \Optikit\Payments\Payments|null
	 */
	function optikit_payments(): ?\Optikit\Payments\Payments {
		$features = optikit()->get( 'features' );
		if ( ! $features instanceof \Optikit\Core\Feature_Registry || ! in_array( 'payments', $features->booted(), true ) ) {
			return null;
		}
		return optikit_payments_layer();
	}
}

/**
 * The payment layer object (internal; use optikit_payments()).
 *
 * @return \Optikit\Payments\Payments
 */
function optikit_payments_layer(): \Optikit\Payments\Payments {
	$layer = optikit()->get( 'payments' );
	assert( $layer instanceof \Optikit\Payments\Payments );
	return $layer;
}
