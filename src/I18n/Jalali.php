<?php
/**
 * Jalali (Solar Hijri) calendar engine (ADR-0023).
 *
 * @package Optikit
 */

namespace Optikit\I18n;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Conversion between the Gregorian and the Jalali calendar, and Jalali date
 * formatting with PHP `date()` letters.
 *
 * The conversion is exact arithmetic over Julian Day Numbers with the table of
 * the 33-year-cycle "breaks" (the arithmetic used by the Iranian calendar
 * authority's published tables, Borkowski's method), not the approximate
 * 2820/33-year rule: leap years such as 1403 (30 Esfand 1403 = 2025-03-20) and
 * 1408 come out right. Valid for Jalali years -61 to 3177.
 *
 * Every timestamp is shown in a timezone: the site timezone (`wp_timezone()`)
 * unless another is given. Pure PHP; needs no extension.
 */
final class Jalali {

	/**
	 * Jalali years where the 33-year leap pattern restarts (Borkowski).
	 */
	const BREAKS = array( -61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178 );

	/**
	 * Smallest supported Jalali year.
	 */
	const MIN_YEAR = -61;

	/**
	 * Largest supported Jalali year.
	 */
	const MAX_YEAR = 3177;

	/**
	 * Persian month names, Farvardin first.
	 */
	const MONTHS = array( 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );

	/**
	 * Persian weekday names, Saturday (first day of the Persian week) first.
	 */
	const WEEKDAYS = array( 'شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه' );

	/**
	 * Persian names of the Gregorian months, January first (for labels of Gregorian archives).
	 */
	const GREGORIAN_MONTHS = array( 'ژانویه', 'فوریه', 'مارس', 'آوریل', 'مه', 'ژوئن', 'ژوئیه', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر' );

	/**
	 * Date letters that always produce machine (Gregorian, Latin-digit) output.
	 */
	const MACHINE_LETTERS = array( 'c', 'r', 'U' );

	/**
	 * Converts a Gregorian date to Jalali.
	 *
	 * @param int $gy Gregorian year.
	 * @param int $gm Gregorian month (1-12).
	 * @param int $gd Gregorian day (1-31).
	 * @return array{0: int, 1: int, 2: int} Jalali year, month, day.
	 * @throws InvalidArgumentException For an invalid or out-of-range date.
	 */
	public static function from_gregorian( int $gy, int $gm, int $gd ): array {
		if ( ! checkdate( $gm, $gd, $gy ) ) {
			throw new InvalidArgumentException( 'Invalid Gregorian date.' );
		}
		return self::from_jdn( self::gregorian_to_jdn( $gy, $gm, $gd ) );
	}

	/**
	 * Converts a Jalali date to Gregorian.
	 *
	 * @param int $jy Jalali year.
	 * @param int $jm Jalali month (1-12).
	 * @param int $jd Jalali day (1-31).
	 * @return array{0: int, 1: int, 2: int} Gregorian year, month, day.
	 * @throws InvalidArgumentException For an invalid or out-of-range date.
	 */
	public static function to_gregorian( int $jy, int $jm, int $jd ): array {
		if ( ! self::is_valid( $jy, $jm, $jd ) ) {
			throw new InvalidArgumentException( 'Invalid Jalali date.' );
		}
		return self::jdn_to_gregorian( self::jalali_to_jdn( $jy, $jm, $jd ) );
	}

	/**
	 * Whether a Jalali date exists (30 Esfand only in leap years).
	 *
	 * @param int $jy Jalali year.
	 * @param int $jm Jalali month.
	 * @param int $jd Jalali day.
	 * @return bool
	 */
	public static function is_valid( int $jy, int $jm, int $jd ): bool {
		return $jy >= self::MIN_YEAR && $jy <= self::MAX_YEAR && $jm >= 1 && $jm <= 12 && $jd >= 1 && $jd <= self::month_days( $jy, $jm );
	}

	/**
	 * Whether a Jalali year is a leap year (Esfand has 30 days).
	 *
	 * @param int $jy Jalali year.
	 * @return bool
	 * @throws InvalidArgumentException When the year is out of range.
	 */
	public static function is_leap( int $jy ): bool {
		return 0 === self::cal( $jy )['leap'];
	}

	/**
	 * Days in a Jalali month: 31 in months 1-6, 30 in 7-11, 29 or 30 in Esfand.
	 *
	 * @param int $jy Jalali year.
	 * @param int $jm Jalali month (1-12).
	 * @return int 0 for an invalid month or year.
	 */
	public static function month_days( int $jy, int $jm ): int {
		if ( $jm < 1 || $jm > 12 || $jy < self::MIN_YEAR || $jy > self::MAX_YEAR ) {
			return 0;
		}
		if ( $jm <= 6 ) {
			return 31;
		}
		if ( $jm <= 11 ) {
			return 30;
		}
		return self::is_leap( $jy ) ? 30 : 29;
	}

	/**
	 * A moment as a DateTimeImmutable in a timezone.
	 *
	 * @param int|string|DateTimeInterface|null $time     Unix timestamp, DateTimeInterface, a string
	 *                                                    `strtotime()` understands (read in the timezone), or null for now.
	 * @param DateTimeZone|string|null          $timezone Timezone or its name; null = site timezone.
	 * @return DateTimeImmutable
	 * @throws InvalidArgumentException For an unreadable time or timezone.
	 */
	public static function moment( $time = null, $timezone = null ): DateTimeImmutable {
		$zone = self::zone( $timezone );
		if ( $time instanceof DateTimeInterface ) {
			return ( new DateTimeImmutable( '@' . $time->getTimestamp() ) )->setTimezone( $zone );
		}
		if ( null === $time ) {
			$time = time();
		}
		if ( is_int( $time ) || 1 === preg_match( '/^-?\d+$/', (string) $time ) ) {
			$moment = DateTimeImmutable::createFromFormat( 'U', (string) $time );
		} else {
			try {
				$moment = new DateTimeImmutable( (string) $time, $zone );
			} catch ( \Exception $e ) {
				throw new InvalidArgumentException( 'Unreadable time.' );
			}
		}
		if ( false === $moment ) {
			throw new InvalidArgumentException( 'Unreadable time.' );
		}
		return $moment->setTimezone( $zone );
	}

	/**
	 * The moment at a Jalali date and wall-clock time in a timezone.
	 *
	 * @param int                      $jy       Jalali year.
	 * @param int                      $jm       Jalali month.
	 * @param int                      $jd       Jalali day.
	 * @param int                      $hour     Hour (0-23).
	 * @param int                      $minute   Minute (0-59).
	 * @param int                      $second   Second (0-59).
	 * @param DateTimeZone|string|null $timezone Timezone; null = site timezone.
	 * @return DateTimeImmutable
	 * @throws InvalidArgumentException For an invalid date or time.
	 */
	public static function to_datetime( int $jy, int $jm, int $jd, int $hour = 0, int $minute = 0, int $second = 0, $timezone = null ): DateTimeImmutable {
		if ( $hour < 0 || $hour > 23 || $minute < 0 || $minute > 59 || $second < 0 || $second > 59 ) {
			throw new InvalidArgumentException( 'Invalid time.' );
		}
		list( $gy, $gm, $gd ) = self::to_gregorian( $jy, $jm, $jd );
		$moment               = DateTimeImmutable::createFromFormat( '!Y-n-j G:i:s', sprintf( '%d-%d-%d %d:%02d:%02d', $gy, $gm, $gd, $hour, $minute, $second ), self::zone( $timezone ) );
		if ( false === $moment ) {
			throw new InvalidArgumentException( 'Invalid date.' );
		}
		return $moment;
	}

	/**
	 * Formats a moment as a Jalali date with PHP `date()` letters.
	 *
	 * Jalali letters: d j (day), m n (month), F M (month name), Y y o (year),
	 * t (days in month), L (leap year), z (day of year, from 0), D l (weekday
	 * name), w (0 = Saturday … 6 = Friday), N (1 = Saturday … 7 = Friday),
	 * S (empty), a A (ق.ظ / ب.ظ, قبل از ظهر / بعد از ظهر). Time letters (g G h
	 * H i s u v B e I O P p T Z) come from PHP. Machine letters c, r and U stay
	 * Gregorian with Latin digits. A backslash escapes a letter.
	 *
	 * @param string                            $format         Format.
	 * @param int|string|DateTimeInterface|null $time           See moment().
	 * @param DateTimeZone|string|null          $timezone       Timezone; null = site timezone.
	 * @param bool                              $persian_digits Persian digits (machine letters keep Latin digits).
	 * @return string
	 * @throws InvalidArgumentException For an unreadable time or timezone.
	 */
	public static function format( string $format, $time = null, $timezone = null, bool $persian_digits = false ): string {
		$moment               = self::moment( $time, $timezone );
		list( $jy, $jm, $jd ) = self::from_gregorian( (int) $moment->format( 'Y' ), (int) $moment->format( 'n' ), (int) $moment->format( 'j' ) );
		$weekday              = ( (int) $moment->format( 'w' ) + 1 ) % 7; // 0 = Saturday.
		$day_of_year          = ( $jm <= 7 ? ( $jm - 1 ) * 31 : 186 + ( $jm - 7 ) * 30 ) + $jd - 1;
		$out                  = '';
		$length               = strlen( $format );
		for ( $i = 0; $i < $length; $i++ ) {
			$char = $format[ $i ];
			if ( '\\' === $char ) {
				++$i;
				$out .= $i < $length ? $format[ $i ] : '';
				continue;
			}
			$part    = null;
			$machine = false;
			switch ( $char ) {
				case 'd':
					$part = sprintf( '%02d', $jd );
					break;
				case 'j':
					$part = (string) $jd;
					break;
				case 'm':
					$part = sprintf( '%02d', $jm );
					break;
				case 'n':
					$part = (string) $jm;
					break;
				case 'F':
				case 'M':
					$part = self::month_name( $jm );
					break;
				case 'Y':
				case 'o':
					$part = (string) $jy;
					break;
				case 'y':
					$part = sprintf( '%02d', abs( $jy ) % 100 );
					break;
				case 't':
					$part = (string) self::month_days( $jy, $jm );
					break;
				case 'L':
					$part = self::is_leap( $jy ) ? '1' : '0';
					break;
				case 'z':
					$part = (string) $day_of_year;
					break;
				case 'D':
				case 'l':
					$part = self::weekday_name( $weekday );
					break;
				case 'w':
					$part = (string) $weekday;
					break;
				case 'N':
					$part = (string) ( $weekday + 1 );
					break;
				case 'S':
					$part = '';
					break;
				case 'a':
					$part = 'am' === $moment->format( 'a' ) ? 'ق.ظ' : 'ب.ظ';
					break;
				case 'A':
					$part = 'am' === $moment->format( 'a' ) ? 'قبل از ظهر' : 'بعد از ظهر';
					break;
				case 'c':
				case 'r':
				case 'U':
					$part    = $moment->format( $char );
					$machine = true;
					break;
				case 'g':
				case 'G':
				case 'h':
				case 'H':
				case 'i':
				case 's':
				case 'u':
				case 'v':
				case 'B':
				case 'e':
				case 'I':
				case 'O':
				case 'P':
				case 'p':
				case 'T':
				case 'Z':
					$part = $moment->format( $char );
					break;
				case 'W':
					// Week of the Jalali year, weeks starting on Saturday.
					$first = ( $weekday - $day_of_year % 7 + 7 ) % 7;
					$part  = sprintf( '%02d', intdiv( $day_of_year + $first, 7 ) + 1 );
					break;
				default:
					$out .= $char;
					continue 2;
			}
			$out .= ( $persian_digits && ! $machine ) ? Digits::to_persian( $part ) : $part;
		}
		return $out;
	}

	/**
	 * Persian name of a Jalali month (filter `optikit_jalali_month_names`).
	 *
	 * @param int $jm Month (1-12).
	 * @return string
	 */
	public static function month_name( int $jm ): string {
		$names = self::MONTHS;
		if ( function_exists( 'apply_filters' ) ) {
			/**
			 * Filters the Jalali month names (12 strings, Farvardin first).
			 *
			 * @param array<int, string> $names Month names.
			 */
			$filtered = (array) apply_filters( 'optikit_jalali_month_names', $names );
			if ( 12 === count( $filtered ) ) {
				$names = array_values( array_map( 'strval', $filtered ) );
			}
		}
		return isset( $names[ $jm - 1 ] ) ? $names[ $jm - 1 ] : '';
	}

	/**
	 * Persian weekday name.
	 *
	 * @param int $weekday 0 = Saturday … 6 = Friday.
	 * @return string
	 */
	public static function weekday_name( int $weekday ): string {
		return isset( self::WEEKDAYS[ $weekday ] ) ? self::WEEKDAYS[ $weekday ] : '';
	}

	/**
	 * Gregorian boundaries of a Jalali month in a timezone: the first moment of
	 * its first day and the first moment of the next month's first day.
	 *
	 * @param int                      $jy       Jalali year.
	 * @param int                      $jm       Jalali month.
	 * @param DateTimeZone|string|null $timezone Timezone; null = site timezone.
	 * @return array{0: DateTimeImmutable, 1: DateTimeImmutable} Start (inclusive) and end (exclusive).
	 * @throws InvalidArgumentException For an invalid month.
	 */
	public static function month_range( int $jy, int $jm, $timezone = null ): array {
		$start = self::to_datetime( $jy, $jm, 1, 0, 0, 0, $timezone );
		$end   = 12 === $jm ? self::to_datetime( $jy + 1, 1, 1, 0, 0, 0, $timezone ) : self::to_datetime( $jy, $jm + 1, 1, 0, 0, 0, $timezone );
		return array( $start, $end );
	}

	/**
	 * Resolves a timezone argument.
	 *
	 * @param DateTimeZone|string|null $timezone Timezone, its name, or null for the site timezone.
	 * @return DateTimeZone
	 * @throws InvalidArgumentException For an unknown timezone name.
	 */
	private static function zone( $timezone ): DateTimeZone {
		if ( $timezone instanceof DateTimeZone ) {
			return $timezone;
		}
		if ( is_string( $timezone ) && '' !== $timezone ) {
			try {
				return new DateTimeZone( $timezone );
			} catch ( \Exception $e ) {
				throw new InvalidArgumentException( 'Unknown timezone.' );
			}
		}
		return function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
	}

	/**
	 * Leap state, Gregorian year and March day of Nowruz for a Jalali year.
	 *
	 * @param int $jy Jalali year.
	 * @return array{leap: int, gy: int, march: int} leap 0 = leap year (1-4 = years since the last leap year).
	 * @throws InvalidArgumentException When the year is out of range.
	 */
	private static function cal( int $jy ): array {
		$breaks = self::BREAKS;
		$count  = count( $breaks );
		if ( $jy < $breaks[0] || $jy >= $breaks[ $count - 1 ] ) {
			throw new InvalidArgumentException( 'Jalali year out of range.' );
		}
		$gy     = $jy + 621;
		$leap_j = -14;
		$jp     = $breaks[0];
		$jump   = 0;
		for ( $i = 1; $i < $count; $i++ ) {
			$jm   = $breaks[ $i ];
			$jump = $jm - $jp;
			if ( $jy < $jm ) {
				break;
			}
			$leap_j += intdiv( $jump, 33 ) * 8 + intdiv( $jump % 33, 4 );
			$jp      = $jm;
		}
		$n       = $jy - $jp;
		$leap_j += intdiv( $n, 33 ) * 8 + intdiv( $n % 33 + 3, 4 );
		if ( 4 === $jump % 33 && 4 === $jump - $n ) {
			++$leap_j;
		}
		$leap_g = intdiv( $gy, 4 ) - intdiv( ( intdiv( $gy, 100 ) + 1 ) * 3, 4 ) - 150;
		$march  = 20 + $leap_j - $leap_g;
		if ( $jump - $n < 6 ) {
			$n = $n - $jump + intdiv( $jump + 4, 33 ) * 33;
		}
		$leap = ( ( $n + 1 ) % 33 - 1 ) % 4;
		if ( -1 === $leap ) {
			$leap = 4;
		}
		return array(
			'leap'  => $leap,
			'gy'    => $gy,
			'march' => $march,
		);
	}

	/**
	 * Julian Day Number of a Gregorian date.
	 *
	 * @param int $gy Year.
	 * @param int $gm Month.
	 * @param int $gd Day.
	 * @return int
	 */
	private static function gregorian_to_jdn( int $gy, int $gm, int $gd ): int {
		$d = intdiv( ( $gy + intdiv( $gm - 8, 6 ) + 100100 ) * 1461, 4 ) + intdiv( 153 * ( ( $gm + 9 ) % 12 ) + 2, 5 ) + $gd - 34840408;
		return $d - intdiv( intdiv( $gy + 100100 + intdiv( $gm - 8, 6 ), 100 ) * 3, 4 ) + 752;
	}

	/**
	 * Gregorian date of a Julian Day Number.
	 *
	 * @param int $jdn Julian Day Number.
	 * @return array{0: int, 1: int, 2: int}
	 */
	private static function jdn_to_gregorian( int $jdn ): array {
		$j  = 4 * $jdn + 139361631;
		$j += intdiv( intdiv( 4 * $jdn + 183187720, 146097 ) * 3, 4 ) * 4 - 3908;
		$i  = intdiv( $j % 1461, 4 ) * 5 + 308;
		$gd = intdiv( $i % 153, 5 ) + 1;
		$gm = intdiv( $i, 153 ) % 12 + 1;
		$gy = intdiv( $j, 1461 ) - 100100 + intdiv( 8 - $gm, 6 );
		return array( $gy, $gm, $gd );
	}

	/**
	 * Julian Day Number of a Jalali date.
	 *
	 * @param int $jy Year.
	 * @param int $jm Month.
	 * @param int $jd Day.
	 * @return int
	 */
	private static function jalali_to_jdn( int $jy, int $jm, int $jd ): int {
		$cal = self::cal( $jy );
		return self::gregorian_to_jdn( $cal['gy'], 3, $cal['march'] ) + ( $jm - 1 ) * 31 - intdiv( $jm, 7 ) * ( $jm - 7 ) + $jd - 1;
	}

	/**
	 * Jalali date of a Julian Day Number.
	 *
	 * @param int $jdn Julian Day Number.
	 * @return array{0: int, 1: int, 2: int}
	 * @throws InvalidArgumentException When the date is out of range.
	 */
	private static function from_jdn( int $jdn ): array {
		$gy    = self::jdn_to_gregorian( $jdn )[0];
		$jy    = $gy - 621;
		$cal   = self::cal( $jy );
		$first = self::gregorian_to_jdn( $gy, 3, $cal['march'] );
		$k     = $jdn - $first;
		if ( $k >= 0 ) {
			if ( $k <= 185 ) {
				return array( $jy, 1 + intdiv( $k, 31 ), $k % 31 + 1 );
			}
			$k -= 186;
		} else {
			--$jy;
			$k += 179;
			if ( 1 === $cal['leap'] ) {
				++$k;
			}
		}
		return array( $jy, 7 + intdiv( $k, 30 ), $k % 30 + 1 );
	}
}
