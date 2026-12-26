<?php
/**
 * Persian Letters module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\I18n\Digits;
use Optikit\I18n\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ي/ك shown as ی/ک (display layer) and search that matches both forms
 * (ADR-0024).
 */
final class Persian_Letters extends Module {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->setting( 'display' ) && ! is_admin() ) {
			Display::add( 'persian-letters', array( 'content', 'titles', 'excerpts', 'comments', 'terms', 'comment_counts', 'document_title' ), array( Digits::class, 'to_persian_letters' ) );
		}
		if ( $this->setting( 'search' ) ) {
			add_filter( 'posts_search', array( $this, 'search' ), 20, 2 );
		}
	}

	/**
	 * Rebuilds the search condition of a query whose words contain ی/ي or
	 * ک/ك so that each word matches its Persian and its Arabic spelling. The
	 * clause has the same shape as core's (columns, exclusions with "-",
	 * exact phrases, password rule); every value goes through
	 * $wpdb->prepare() and esc_like().
	 *
	 * @param mixed $search Search SQL from core (or an earlier filter).
	 * @param mixed $query  Query.
	 * @return mixed
	 */
	public function search( $search, $query ) {
		global $wpdb;
		if ( ! is_string( $search ) || '' === $search || ! $query instanceof \WP_Query ) {
			return $search;
		}
		$terms  = (array) $query->get( 'search_terms' );
		$joined = implode( ' ', array_map( 'strval', $terms ) );
		if ( 1 !== preg_match( '/[یيکك]/u', $joined ) ) {
			return $search;
		}
		$columns = array_values( array_intersect( (array) $query->get( 'search_columns' ), array( 'post_title', 'post_excerpt', 'post_content' ) ) );
		if ( array() === $columns ) {
			$columns = array( 'post_title', 'post_excerpt', 'post_content' );
		}
		$exact    = (bool) $query->get( 'exact' );
		$wildcard = $exact ? '' : '%';
		/** This filter is documented in wp-includes/class-wp-query.php */
		$exclusion = (string) apply_filters( 'wp_query_search_exclusion_prefix', '-' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
		$clauses   = array();
		foreach ( $terms as $term ) {
			$term    = (string) $term;
			$exclude = '' !== $exclusion && 0 === strpos( $term, $exclusion );
			if ( $exclude ) {
				$term = substr( $term, strlen( $exclusion ) );
			}
			$variants = array_values( array_unique( array( $term, Digits::to_persian_letters( $term ), Digits::to_arabic_letters( $term ) ) ) );
			$parts    = array();
			foreach ( $variants as $variant ) {
				$like = $wildcard . $wpdb->esc_like( $variant ) . $wildcard;
				foreach ( $columns as $column ) {
					// $column is one of three fixed column names.
					$parts[] = $wpdb->prepare( "({$wpdb->posts}.{$column} LIKE %s)", $like ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				}
			}
			$clauses[] = $exclude ? 'NOT (' . implode( ' OR ', $parts ) . ')' : '(' . implode( ' OR ', $parts ) . ')';
		}
		if ( array() === $clauses ) {
			return $search;
		}
		$sql = ' AND (' . implode( ' AND ', $clauses ) . ')';
		if ( ! is_user_logged_in() ) {
			$sql .= " AND ({$wpdb->posts}.post_password = '') ";
		}
		return $sql;
	}
}
