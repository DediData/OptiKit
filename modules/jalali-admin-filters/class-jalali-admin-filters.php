<?php
/**
 * Jalali Admin Filters module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\I18n\Jalali_Months;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Jalali month filters on admin lists (ADR-0024). Core's Gregorian dropdown
 * is turned off with its own filter (`disable_months_dropdown`), not hidden
 * with scripts; the media grid gets Jalali months through
 * `media_view_settings` and its query is translated in
 * `ajax_query_attachments_args`.
 */
final class Jalali_Admin_Filters extends Module {

	/**
	 * Jalali years are told apart from Gregorian years by range (no upload has a Gregorian year below 1700).
	 */
	const JALALI_YEARS = array( 1200, 1699 );

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_filter( 'disable_months_dropdown', '__return_true', 20 );
		add_action( 'restrict_manage_posts', array( $this, 'dropdown' ), 5, 2 );
		add_action( 'pre_get_posts', array( $this, 'filter_list' ) );
		add_filter( 'media_view_settings', array( $this, 'media_months' ), 20 );
		add_filter( 'ajax_query_attachments_args', array( $this, 'media_query' ) );
	}

	/**
	 * Prints the Jalali month dropdown above a post or media list.
	 *
	 * @param mixed $post_type Post type of the list.
	 * @param mixed $which     top or bottom on post lists, bar on the media list.
	 * @return void
	 */
	public function dropdown( $post_type, $which = 'top' ): void {
		if ( ! in_array( $which, array( 'top', 'bar' ), true ) || ! is_string( $post_type ) || '' === $post_type ) {
			return;
		}
		$statuses = isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'] ? array( 'trash' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter, like core's.
		$months   = Jalali_Months::months( $post_type, $statuses );
		if ( array() === $months ) {
			return;
		}
		$current = Jalali_Months::parse( isset( $_GET[ Jalali_Months::QUERY_VAR ] ) ? sanitize_text_field( wp_unslash( $_GET[ Jalali_Months::QUERY_VAR ] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
		$value   = null === $current ? 0 : $current[0] * 100 + $current[1];
		echo '<label for="optikit-jmonth" class="screen-reader-text">' . esc_html__( 'Filter by Jalali month', 'optikit' ) . '</label>';
		echo '<select name="' . esc_attr( Jalali_Months::QUERY_VAR ) . '" id="optikit-jmonth">';
		echo '<option value="0">' . esc_html__( 'All dates', 'optikit' ) . '</option>';
		foreach ( $months as $month ) {
			$id = $month['year'] * 100 + $month['month'];
			echo '<option value="' . esc_attr( (string) $id ) . '"' . selected( $value, $id, false ) . '>' . esc_html( Jalali_Months::label( $month['year'], $month['month'] ) ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Applies the chosen Jalali month to the main query of a list screen.
	 *
	 * @param mixed $query Query.
	 * @return void
	 */
	public function filter_list( $query ): void {
		global $pagenow;
		if ( ! $query instanceof \WP_Query || ! $query->is_main_query() || ! in_array( $pagenow, array( 'edit.php', 'upload.php' ), true ) ) {
			return;
		}
		$month = Jalali_Months::parse( isset( $_GET[ Jalali_Months::QUERY_VAR ] ) ? sanitize_text_field( wp_unslash( $_GET[ Jalali_Months::QUERY_VAR ] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
		if ( null === $month ) {
			return;
		}
		$query->set( 'm', '' );
		$query->set( 'date_query', Jalali_Months::date_query( $month[0], $month[1] ) );
	}

	/**
	 * Media grid: Jalali months instead of Gregorian ones. Each entry's
	 * `year`/`month` are the Jalali values; media_query() translates them.
	 *
	 * @param mixed $settings Media view settings.
	 * @return mixed
	 */
	public function media_months( $settings ) {
		if ( ! is_array( $settings ) || ! isset( $settings['months'] ) ) {
			return $settings;
		}
		$months = array();
		foreach ( Jalali_Months::months( 'attachment', array( 'inherit', 'private' ) ) as $month ) {
			$months[] = (object) array(
				'year'  => $month['year'],
				'month' => $month['month'],
				'text'  => Jalali_Months::label( $month['year'], $month['month'] ),
			);
		}
		$settings['months'] = $months;
		return $settings;
	}

	/**
	 * Media grid query: a Jalali year/month pair becomes a date range.
	 *
	 * @param mixed $args Attachment query arguments.
	 * @return mixed
	 */
	public function media_query( $args ) {
		if ( ! is_array( $args ) || empty( $args['year'] ) || empty( $args['monthnum'] ) ) {
			return $args;
		}
		$year  = (int) $args['year'];
		$month = (int) $args['monthnum'];
		if ( $year < self::JALALI_YEARS[0] || $year > self::JALALI_YEARS[1] || null === Jalali_Months::parse( sprintf( '%d%02d', $year, $month ) ) ) {
			return $args;
		}
		unset( $args['year'], $args['monthnum'] );
		$args['date_query'] = Jalali_Months::date_query( $year, $month );
		return $args;
	}
}
