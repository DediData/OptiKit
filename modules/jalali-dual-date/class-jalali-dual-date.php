<?php
/**
 * Dual Dates module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use DateTimeImmutable;
use Optikit\Core\Module;
use Optikit\I18n\Digits;
use Optikit\I18n\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the Gregorian date to the Jalali dates that Jalali Dates shows
 * (filter `optikit_jalali_display_date`), display layer only (ADR-0024):
 * machine formats never reach the filter, stored dates are not changed.
 * Formats that only show a time (get_the_time) are left alone.
 */
final class Jalali_Dual_Date extends Module {

	/**
	 * Separators of the styles: before, between, after.
	 */
	const STYLES = array(
		'parentheses' => array( '', ' (', ')' ),
		'slash'       => array( '', ' / ', '' ),
		'dash'        => array( '', ' – ', '' ),
		'pipe'        => array( '', ' | ', '' ),
	);

	/**
	 * Adds the filter.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( is_admin() && ! $this->setting( 'admin' ) ) {
			return;
		}
		add_filter( 'optikit_jalali_display_date', array( $this, 'dual' ), 10, 5 );
	}

	/**
	 * Whether a Gregorian format only uses allowed characters.
	 *
	 * @param string $format Format.
	 * @return bool
	 */
	public static function is_valid_format( string $format ): bool {
		return 1 === preg_match( '/^[djDlNSwzFMmnYy ,.\/\-]{1,30}$/', $format );
	}

	/**
	 * Whether a PHP date format shows a date (not only a time).
	 *
	 * @param string $format Format.
	 * @return bool
	 */
	public static function has_date( string $format ): bool {
		return 1 === preg_match( '/(?<!\\\\)[djDlNzFMmnYyoW]/', $format );
	}

	/**
	 * Joins the Jalali and the Gregorian date.
	 *
	 * @param mixed $text           Jalali text.
	 * @param mixed $moment         Moment.
	 * @param mixed $format         Format used for the Jalali text.
	 * @param mixed $kind           date | modified | comment.
	 * @param mixed $persian_digits Persian digits.
	 * @return mixed
	 */
	public function dual( $text, $moment, $format, $kind, $persian_digits ) {
		if ( ! is_string( $text ) || '' === $text || ! $moment instanceof DateTimeImmutable || ! is_string( $format ) || ! self::has_date( $format ) ) {
			return $text;
		}
		if ( ! in_array( $kind, array_map( 'strval', (array) $this->setting( 'kinds' ) ), true ) ) {
			return $text;
		}
		$gregorian = self::gregorian( $moment, (string) $this->setting( 'gregorian_format' ), 'english' !== $this->setting( 'month_names' ), (bool) $persian_digits );
		if ( '' === $gregorian ) {
			return $text;
		}
		$style                  = (string) $this->setting( 'style' );
		$parts                  = isset( self::STYLES[ $style ] ) ? self::STYLES[ $style ] : self::STYLES['parentheses'];
		list( $first, $second ) = 'gregorian_first' === $this->setting( 'order' ) ? array( $gregorian, $text ) : array( $text, $gregorian );
		return $parts[0] . $first . $parts[1] . $second . $parts[2];
	}

	/**
	 * A Gregorian date with Persian or English month and weekday names.
	 *
	 * @param DateTimeImmutable $moment         Moment.
	 * @param string            $format         Format (is_valid_format()).
	 * @param bool              $persian_names  Persian month names (ژانویه …).
	 * @param bool              $persian_digits Persian digits.
	 * @return string
	 */
	public static function gregorian( DateTimeImmutable $moment, string $format, bool $persian_names, bool $persian_digits ): string {
		if ( ! self::is_valid_format( $format ) ) {
			$format = 'j F Y';
		}
		$out    = '';
		$length = strlen( $format );
		for ( $i = 0; $i < $length; $i++ ) {
			$char = $format[ $i ];
			if ( $persian_names && ( 'F' === $char || 'M' === $char ) ) {
				$out .= Jalali::GREGORIAN_MONTHS[ (int) $moment->format( 'n' ) - 1 ];
			} elseif ( $persian_names && ( 'l' === $char || 'D' === $char ) ) {
				$out .= Jalali::weekday_name( ( (int) $moment->format( 'w' ) + 1 ) % 7 );
			} elseif ( $persian_names && 'S' === $char ) {
				$out .= '';
			} else {
				$out .= $moment->format( $char );
			}
		}
		$out = trim( $out );
		return $persian_digits ? Digits::to_persian( $out ) : $out;
	}
}
