<?php
/**
 * Links to Jalali archives (ADR-0030).
 *
 * @package Optikit
 */

namespace Optikit\I18n;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URLs of Jalali year, month and day archives, used by Jalali Archives and
 * the Jalali Calendar widget. Without Jalali Archive Addresses, a month links
 * to the `?optikit_jmonth=YYYYMM` listing (Jalali_Listing) and a day to the
 * core Gregorian day archive (a Jalali day is exactly one Gregorian day).
 * Jalali Archive Addresses filters them (`optikit_jalali_archive_url`) to
 * pretty addresses such as /1405/10/.
 */
final class Jalali_Urls {

	/**
	 * URL of a Jalali month.
	 *
	 * @param int $jy Jalali year.
	 * @param int $jm Jalali month.
	 * @return string Unescaped URL.
	 */
	public static function month( int $jy, int $jm ): string {
		return self::filter( add_query_arg( Jalali_Months::QUERY_VAR, (string) ( $jy * 100 + $jm ), self::blog_url() ), $jy, $jm, 0 );
	}

	/**
	 * URL of a Jalali day.
	 *
	 * @param int $jy Jalali year.
	 * @param int $jm Jalali month.
	 * @param int $jd Jalali day.
	 * @return string Unescaped URL.
	 */
	public static function day( int $jy, int $jm, int $jd ): string {
		list( $gy, $gm, $gd ) = Jalali::to_gregorian( $jy, $jm, $jd );
		return self::filter( (string) get_day_link( $gy, $gm, $gd ), $jy, $jm, $jd );
	}

	/**
	 * URL of a Jalali year ('' when no module provides year archives).
	 *
	 * @param int $jy Jalali year.
	 * @return string Unescaped URL.
	 */
	public static function year( int $jy ): string {
		return self::filter( '', $jy, 0, 0 );
	}

	/**
	 * The page that lists the posts (posts page or home).
	 *
	 * @return string
	 */
	public static function blog_url(): string {
		$page = (int) get_option( 'page_for_posts' );
		return $page > 0 && 'page' === get_option( 'show_on_front' ) ? (string) get_permalink( $page ) : home_url( '/' );
	}

	/**
	 * Applies `optikit_jalali_archive_url`.
	 *
	 * @param string $url Default URL.
	 * @param int    $jy  Jalali year.
	 * @param int    $jm  Jalali month (0 for a year).
	 * @param int    $jd  Jalali day (0 for a month or a year).
	 * @return string
	 */
	private static function filter( string $url, int $jy, int $jm, int $jd ): string {
		/**
		 * Filters the URL of a Jalali archive (year, month or day).
		 *
		 * @param string $url Default URL ('' for a year without a module that provides year archives).
		 * @param int    $jy  Jalali year.
		 * @param int    $jm  Jalali month, 0 for a year.
		 * @param int    $jd  Jalali day, 0 for a month or a year.
		 */
		return (string) apply_filters( 'optikit_jalali_archive_url', $url, $jy, $jm, $jd );
	}
}
