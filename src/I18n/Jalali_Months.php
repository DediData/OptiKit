<?php
/**
 * Jalali months that have posts, and Jalali-month query ranges (ADR-0024).
 *
 * @package Optikit
 */

namespace Optikit\I18n;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared by Jalali Admin Filters and Jalali Archives.
 *
 * Posts are counted per day of `post_date` (the site's local time, so the
 * result is already timezone-correct) with one grouped query, and the days are
 * folded into Jalali months in PHP. The result is cached in the object cache
 * until any post changes (`last_changed` of the posts group).
 */
final class Jalali_Months {

	/**
	 * Query variable / form field of a Jalali month (value YYYYMM, e.g. 140510).
	 */
	const QUERY_VAR = 'optikit_jmonth';

	/**
	 * Jalali months with posts, newest first.
	 *
	 * @param string             $post_type Post type.
	 * @param array<int, string> $statuses  Post statuses to count (empty: every status except auto-draft and trash).
	 * @return array<int, array{year: int, month: int, count: int}>
	 */
	public static function months( string $post_type, array $statuses = array() ): array {
		global $wpdb;
		$key    = 'jmonths:' . md5( $post_type . '|' . implode( ',', $statuses ) ) . ':' . wp_cache_get_last_changed( 'posts' );
		$cached = wp_cache_get( $key, 'optikit' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		if ( array() === $statuses ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT SUBSTRING(post_date, 1, 10) AS day, COUNT(*) AS total FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('auto-draft', 'trash') GROUP BY SUBSTRING(post_date, 1, 10)", $post_type ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Grouped count, cached below.
		} else {
			$placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
			$rows         = $wpdb->get_results( $wpdb->prepare( "SELECT SUBSTRING(post_date, 1, 10) AS day, COUNT(*) AS total FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ($placeholders) GROUP BY SUBSTRING(post_date, 1, 10)", array_merge( array( $post_type ), $statuses ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Placeholders built above; cached below.
		}
		$months = array();
		foreach ( (array) $rows as $row ) {
			if ( ! is_array( $row ) || 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $row['day'], $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
				continue; // 0000-00-00 and other invalid dates.
			}
			list( $jy, $jm ) = Jalali::from_gregorian( (int) $parts[1], (int) $parts[2], (int) $parts[3] );
			$id              = $jy * 100 + $jm;
			$months[ $id ]   = ( isset( $months[ $id ] ) ? $months[ $id ] : 0 ) + (int) $row['total'];
		}
		krsort( $months );
		$out = array();
		foreach ( $months as $id => $count ) {
			$out[] = array(
				'year'  => intdiv( $id, 100 ),
				'month' => $id % 100,
				'count' => $count,
			);
		}
		wp_cache_set( $key, $out, 'optikit', DAY_IN_SECONDS );
		return $out;
	}

	/**
	 * Parses a YYYYMM Jalali month value.
	 *
	 * @param mixed $value Raw value.
	 * @return array{0: int, 1: int}|null Year and month, or null when invalid.
	 */
	public static function parse( $value ): ?array {
		if ( ! is_scalar( $value ) || 1 !== preg_match( '/^(\d{3,4})(\d{2})$/', (string) $value, $parts ) ) {
			return null;
		}
		$year  = (int) $parts[1];
		$month = (int) $parts[2];
		return Jalali::is_valid( $year, $month, 1 ) ? array( $year, $month ) : null;
	}

	/**
	 * A WP_Query date_query for a Jalali month (local post_date, first second
	 * of the month to the last second before the next month).
	 *
	 * @param int $year  Jalali year.
	 * @param int $month Jalali month.
	 * @return array<int, array<string, mixed>>
	 */
	public static function date_query( int $year, int $month ): array {
		list( $start, $end ) = Jalali::month_range( $year, $month );
		return array(
			array(
				'column'    => 'post_date',
				'after'     => $start->format( 'Y-m-d H:i:s' ),
				'before'    => $end->modify( '-1 second' )->format( 'Y-m-d H:i:s' ),
				'inclusive' => true,
			),
		);
	}

	/**
	 * Label of a Jalali month, e.g. "دی ۱۴۰۵".
	 *
	 * @param int  $year           Jalali year.
	 * @param int  $month          Jalali month.
	 * @param bool $persian_digits Persian digits.
	 * @return string
	 */
	public static function label( int $year, int $month, bool $persian_digits = true ): string {
		$text = Jalali::month_name( $month ) . ' ' . $year;
		return $persian_digits ? Digits::to_persian( $text ) : $text;
	}
}
