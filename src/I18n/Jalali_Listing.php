<?php
/**
 * The `?optikit_jmonth=YYYYMM` listing of a Jalali month (ADR-0024, ADR-0030).
 *
 * @package Optikit
 */

namespace Optikit\I18n;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns `?optikit_jmonth=YYYYMM` on the main query into the date range of that
 * Jalali month, with a Jalali browser-tab title and `noindex` (the posts keep
 * their normal archives). Registered once per request by every module that
 * links to it (Jalali Archives, Jalali Calendar). Front end only.
 */
final class Jalali_Listing {

	/**
	 * Whether the hooks were added.
	 *
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * Adds the hooks once (front end only).
	 *
	 * @return void
	 */
	public static function register(): void {
		if ( self::$registered || is_admin() ) {
			return;
		}
		self::$registered = true;
		add_filter( 'query_vars', array( self::class, 'query_vars' ) );
		add_action( 'pre_get_posts', array( self::class, 'filter_listing' ) );
		add_filter( 'document_title_parts', array( self::class, 'document_title' ) );
		add_filter( 'wp_robots', array( self::class, 'robots' ) );
	}

	/**
	 * Makes the Jalali month a public query variable.
	 *
	 * @param mixed $vars Query variables.
	 * @return mixed
	 */
	public static function query_vars( $vars ) {
		if ( is_array( $vars ) ) {
			$vars[] = Jalali_Months::QUERY_VAR;
		}
		return $vars;
	}

	/**
	 * Posts of the requested Jalali month on the main query.
	 *
	 * @param mixed $query Query.
	 * @return void
	 */
	public static function filter_listing( $query ): void {
		if ( ! $query instanceof \WP_Query || ! $query->is_main_query() ) {
			return;
		}
		$month = Jalali_Months::parse( $query->get( Jalali_Months::QUERY_VAR ) );
		if ( null === $month ) {
			return;
		}
		$query->set( 'date_query', Jalali_Months::date_query( $month[0], $month[1] ) );
	}

	/**
	 * Browser tab title of a Jalali month listing.
	 *
	 * @param mixed $parts Title parts.
	 * @return mixed
	 */
	public static function document_title( $parts ) {
		$month = Jalali_Months::parse( get_query_var( Jalali_Months::QUERY_VAR ) );
		if ( is_array( $parts ) && null !== $month ) {
			$parts['title'] = Jalali_Months::label( $month[0], $month[1] );
		}
		return $parts;
	}

	/**
	 * Jalali month listings are not indexed (their posts have normal archives).
	 *
	 * @param mixed $robots Robots directives.
	 * @return mixed
	 */
	public static function robots( $robots ) {
		if ( is_array( $robots ) && null !== Jalali_Months::parse( get_query_var( Jalali_Months::QUERY_VAR ) ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
}
