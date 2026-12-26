<?php
/**
 * Jalali Calendar Widget module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\I18n\Digits;
use Optikit\I18n\Jalali;
use Optikit\I18n\Jalali_Listing;
use Optikit\I18n\Jalali_Months;
use Optikit\I18n\Jalali_Urls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A Jalali month calendar as a dynamic block and a classic widget.
 *
 * The month shown is the Jalali archive being viewed (Jalali Archive
 * Addresses or a `?optikit_jmonth=` listing), otherwise the current month.
 * Days with published posts come from one grouped query on the month's local
 * `post_date` range, cached in the object cache until any post changes; the
 * previous/next links use the cached list of months with posts
 * (Jalali_Months). Every value is escaped; the markup uses the core calendar
 * class names so themes style it.
 */
final class Jalali_Calendar_Widget extends Module {

	/**
	 * Digits setting of the running module (for the static renderer).
	 *
	 * @var bool
	 */
	private static $persian_digits = true;

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		self::$persian_digits = 'latin' !== $this->setting( 'digits' );
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'widgets_init', array( $this, 'register_widget' ) );
		Jalali_Listing::register();
	}

	/**
	 * Registers the block, its editor script and its style.
	 *
	 * @return void
	 */
	public function register_block(): void {
		$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		$src = plugins_url( 'assets/block' . $min . '.js', __FILE__ );
		if ( '' === $src ) {
			return;
		}
		wp_register_script(
			'optikit-jalali-calendar-editor',
			$src,
			array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-server-side-render' ),
			OPTIKIT_VERSION,
			true
		);
		wp_set_script_translations( 'optikit-jalali-calendar-editor', 'optikit' );
		wp_register_style( 'optikit-jalali-calendar', plugins_url( 'assets/calendar' . $min . '.css', __FILE__ ), array(), OPTIKIT_VERSION );
		register_block_type(
			__DIR__ . '/block.json',
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Registers the classic widget.
	 *
	 * @return void
	 */
	public function register_widget(): void {
		require_once __DIR__ . '/class-jalali-calendar-widget-widget.php';
		register_widget( 'Optikit\\Modules\\Jalali_Calendar_Widget_Widget' );
	}

	/**
	 * Block output.
	 *
	 * @return string
	 */
	public function render_block(): string {
		return '<div ' . get_block_wrapper_attributes() . '>' . self::render() . '</div>';
	}

	/**
	 * The Jalali month to show: [year, month].
	 *
	 * @return array{0: int, 1: int}
	 */
	public static function current_month(): array {
		$class = 'Optikit\\Modules\\Jalali_Url_Archives';
		if ( ! is_admin() && class_exists( $class, false ) ) {
			$period = call_user_func( array( $class, 'current' ) );
			if ( is_array( $period ) && $period[1] > 0 ) {
				return array( $period[0], $period[1] );
			}
		}
		$listing = Jalali_Months::parse( get_query_var( Jalali_Months::QUERY_VAR ) );
		if ( null !== $listing ) {
			return $listing;
		}
		$today  = Jalali::moment();
		$jalali = Jalali::from_gregorian( (int) $today->format( 'Y' ), (int) $today->format( 'n' ), (int) $today->format( 'j' ) );
		return array( $jalali[0], $jalali[1] );
	}

	/**
	 * Published posts per Jalali day of a month (cached).
	 *
	 * @param int $jy Jalali year.
	 * @param int $jm Jalali month.
	 * @return array<int, int> Jalali day => number of posts.
	 */
	public static function days_with_posts( int $jy, int $jm ): array {
		global $wpdb;
		$key    = 'jcal:' . $jy . '-' . $jm . ':' . wp_cache_get_last_changed( 'posts' );
		$cached = wp_cache_get( $key, 'optikit' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		list( $start, $end ) = Jalali::month_range( $jy, $jm );
		$rows                = $wpdb->get_results( $wpdb->prepare( "SELECT SUBSTRING(post_date, 1, 10) AS day, COUNT(*) AS total FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_date >= %s AND post_date < %s GROUP BY SUBSTRING(post_date, 1, 10)", $start->format( 'Y-m-d H:i:s' ), $end->format( 'Y-m-d H:i:s' ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Grouped count, cached below.
		$days                = array();
		foreach ( (array) $rows as $row ) {
			if ( ! is_array( $row ) || 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $row['day'], $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
				continue;
			}
			$jalali             = Jalali::from_gregorian( (int) $parts[1], (int) $parts[2], (int) $parts[3] );
			$days[ $jalali[2] ] = ( isset( $days[ $jalali[2] ] ) ? $days[ $jalali[2] ] : 0 ) + (int) $row['total'];
		}
		wp_cache_set( $key, $days, 'optikit', DAY_IN_SECONDS );
		return $days;
	}

	/**
	 * The calendar (escaped HTML).
	 *
	 * @param int $jy Jalali year (0 = current_month()).
	 * @param int $jm Jalali month.
	 * @return string
	 */
	public static function render( int $jy = 0, int $jm = 0 ): string {
		if ( $jy < 1 || ! Jalali::is_valid( $jy, $jm, 1 ) ) {
			list( $jy, $jm ) = self::current_month();
		}
		$digits = self::$persian_digits;
		$num    = static function ( string $text ) use ( $digits ): string {
			return $digits ? Digits::to_persian( $text ) : $text;
		};
		$days   = self::days_with_posts( $jy, $jm );
		$total  = Jalali::month_days( $jy, $jm );
		$first  = Jalali::to_datetime( $jy, $jm, 1 );
		$offset = ( (int) $first->format( 'w' ) + 1 ) % 7; // 0 = Saturday.
		$today  = Jalali::moment();
		$now    = Jalali::from_gregorian( (int) $today->format( 'Y' ), (int) $today->format( 'n' ), (int) $today->format( 'j' ) );
		$html   = '<div class="optikit-jalali-calendar"><table class="wp-calendar-table"><caption>' . esc_html( Jalali_Months::label( $jy, $jm, $digits ) ) . '</caption><thead><tr>';
		for ( $w = 0; $w < 7; $w++ ) {
			$name  = Jalali::weekday_name( $w );
			$html .= '<th scope="col"><abbr title="' . esc_attr( $name ) . '">' . esc_html( mb_substr( $name, 0, 1 ) ) . '</abbr></th>';
		}
		$html .= '</tr></thead><tbody><tr>';
		if ( $offset > 0 ) {
			$html .= '<td colspan="' . esc_attr( (string) $offset ) . '" class="pad">&nbsp;</td>';
		}
		$cell = $offset;
		for ( $d = 1; $d <= $total; $d++ ) {
			if ( $cell > 0 && 0 === $cell % 7 ) {
				$html .= '</tr><tr>';
			}
			$is_today = $now[0] === $jy && $now[1] === $jm && $now[2] === $d;
			$html    .= '<td' . ( $is_today ? ' class="is-today" aria-current="date"' : '' ) . '>';
			if ( isset( $days[ $d ] ) ) {
				$label = $num( $d . ' ' . Jalali::month_name( $jm ) . ' ' . $jy );
				$html .= '<a href="' . esc_url( Jalali_Urls::day( $jy, $jm, $d ) ) . '" aria-label="' . esc_attr( $label ) . '">' . esc_html( $num( (string) $d ) ) . '</a>';
			} else {
				$html .= esc_html( $num( (string) $d ) );
			}
			$html .= '</td>';
			++$cell;
		}
		$rest = ( 7 - $cell % 7 ) % 7;
		if ( $rest > 0 ) {
			$html .= '<td colspan="' . esc_attr( (string) $rest ) . '" class="pad">&nbsp;</td>';
		}
		$html .= '</tr></tbody></table>';
		$html .= self::nav( $jy, $jm, $digits );
		return $html . '</div>';
	}

	/**
	 * Links to the nearest earlier and later months with posts.
	 *
	 * @param int  $jy     Jalali year.
	 * @param int  $jm     Jalali month.
	 * @param bool $digits Persian digits.
	 * @return string
	 */
	private static function nav( int $jy, int $jm, bool $digits ): string {
		$current = $jy * 100 + $jm;
		$prev    = null;
		$next    = null;
		foreach ( Jalali_Months::months( 'post', array( 'publish' ) ) as $month ) {
			$id = $month['year'] * 100 + $month['month'];
			if ( $id < $current && ( null === $prev || $id > $prev[0] * 100 + $prev[1] ) ) {
				$prev = array( $month['year'], $month['month'] );
			}
			if ( $id > $current && ( null === $next || $id < $next[0] * 100 + $next[1] ) ) {
				$next = array( $month['year'], $month['month'] );
			}
		}
		if ( null === $prev && null === $next ) {
			return '';
		}
		$html  = '<nav class="wp-calendar-nav" aria-label="' . esc_attr__( 'Previous and next months', 'optikit' ) . '">';
		$html .= '<span class="wp-calendar-nav-prev">';
		if ( null !== $prev ) {
			$html .= '<a href="' . esc_url( Jalali_Urls::month( $prev[0], $prev[1] ) ) . '">&laquo; ' . esc_html( Jalali_Months::label( $prev[0], $prev[1], $digits ) ) . '</a>';
		}
		$html .= '</span><span class="wp-calendar-nav-next">';
		if ( null !== $next ) {
			$html .= '<a href="' . esc_url( Jalali_Urls::month( $next[0], $next[1] ) ) . '">' . esc_html( Jalali_Months::label( $next[0], $next[1], $digits ) ) . ' &raquo;</a>';
		}
		return $html . '</span></nav>';
	}
}
