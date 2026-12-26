<?php
/**
 * Jalali Archive Addresses module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use DateTimeImmutable;
use Optikit\Core\Module;
use Optikit\I18n\Digits;
use Optikit\I18n\Jalali;
use Optikit\I18n\Jalali_Months;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pretty Jalali year, month and day archives (ADR-0030).
 *
 * - Rewrite rules (added on `init`, top priority) map `[prefix/]YYYY[/MM[/DD]]`
 *   with a Jalali year 1200–1499 (Gregorian archives use 19xx/20xx, so the
 *   two never overlap) to the query variables optikit_jy, optikit_jm,
 *   optikit_jd (and paged). Plain permalinks use the same variables as query
 *   arguments.
 * - The main query gets a `date_query` on `post_date` (the site's local time)
 *   from the first second of the Jalali period to the last second before the
 *   next one (Jalali::to_datetime(), exact leap years and Esfand lengths). No
 *   SQL on dates is written by hand.
 * - The query is flagged as a date archive (is_archive, is_date, is_year /
 *   is_month / is_day), so themes use their date/archive templates; an
 *   invalid date (1405/12/30 in a common year, month 13) is a 404.
 * - Rules are rebuilt when the module is turned on or off and when the prefix
 *   changes (a stored signature), by dropping the stored rules so WordPress
 *   regenerates them on the next request.
 */
final class Jalali_Url_Archives extends Module {

	const VARS = array( 'optikit_jy', 'optikit_jm', 'optikit_jd' );

	/**
	 * Option with the signature of the rules last written.
	 */
	const SIGNATURE_OPTION = 'optikit_jalali_url_rules';

	/**
	 * Jalali years accepted in addresses.
	 */
	const YEAR_PATTERN = '(1[2-4][0-9]{2})';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_action( 'init', array( $this, 'add_rules' ), 5 );
		add_action( 'init', array( $this, 'maybe_rebuild_rules' ), 99 );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_filter( 'optikit_jalali_archive_url', array( $this, 'archive_url' ), 10, 4 );
		if ( is_admin() ) {
			return;
		}
		add_action( 'parse_query', array( $this, 'parse_query' ) );
		add_action( 'pre_get_posts', array( $this, 'pre_get_posts' ) );
		add_filter( 'get_the_archive_title', array( $this, 'archive_title' ), 30, 3 );
		add_filter( 'document_title_parts', array( $this, 'document_title' ), 30 );
		add_filter( 'redirect_canonical', array( $this, 'redirect_canonical' ), 10, 2 );
		add_action( 'template_redirect', array( $this, 'redirect_listing' ), 5 );
		add_action( 'template_redirect', array( $this, 'redirect_to_canonical' ), 9 );
		add_action( 'wp', array( $this, 'not_found_status' ) );
		// SEO plugins build date-archive canonicals from the Gregorian query vars, which are empty here.
		add_filter( 'wpseo_canonical', array( $this, 'seo_canonical' ) );
		add_filter( 'rank_math/frontend/canonical', array( $this, 'seo_canonical' ) );
	}

	/**
	 * Rules are rebuilt on the next request (this request still has the old filters).
	 *
	 * @return void
	 */
	public function on_enable(): void {
		delete_option( self::SIGNATURE_OPTION );
		delete_option( 'rewrite_rules' );
	}

	/**
	 * The Jalali rules disappear on the next request.
	 *
	 * @return void
	 */
	public function on_disable(): void {
		$this->on_enable();
	}

	/**
	 * OptiKit is deleted.
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
		$this->on_enable();
	}

	/**
	 * The address prefix without slashes ('' for none).
	 *
	 * @return string
	 */
	public function prefix(): string {
		$prefix = trim( (string) $this->setting( 'prefix' ), '/' );
		return 1 === preg_match( '/^[a-z0-9-]+(?:\/[a-z0-9-]+)*$/', $prefix ) ? $prefix : '';
	}

	/**
	 * Adds the rewrite rules (day, month, year; each with /page/N/).
	 *
	 * @return void
	 */
	public function add_rules(): void {
		$base = '' === $this->prefix() ? '' : preg_quote( $this->prefix(), '#' ) . '/';
		$page = '(?:page/([0-9]{1,6})/?)?$';
		// Any one- or two-digit month/day: impossible ones (13, 1404/12/30) become a 404 here instead of falling through to the Gregorian rules.
		$month = '([0-9]{1,2})';
		$day   = '([0-9]{1,2})';
		add_rewrite_rule( '^' . $base . self::YEAR_PATTERN . '/' . $month . '/' . $day . '/?' . $page, 'index.php?optikit_jy=$matches[1]&optikit_jm=$matches[2]&optikit_jd=$matches[3]&paged=$matches[4]', 'top' );
		add_rewrite_rule( '^' . $base . self::YEAR_PATTERN . '/' . $month . '/?' . $page, 'index.php?optikit_jy=$matches[1]&optikit_jm=$matches[2]&paged=$matches[3]', 'top' );
		add_rewrite_rule( '^' . $base . self::YEAR_PATTERN . '/?' . $page, 'index.php?optikit_jy=$matches[1]&paged=$matches[2]', 'top' );
	}

	/**
	 * Drops the stored rules once when the prefix (or this module's rule set) changed.
	 *
	 * @return void
	 */
	public function maybe_rebuild_rules(): void {
		$signature = 'v1|' . $this->prefix();
		if ( get_option( self::SIGNATURE_OPTION ) === $signature ) {
			return;
		}
		update_option( self::SIGNATURE_OPTION, $signature, true );
		// WordPress regenerates the rules (with this request's add_rewrite_rule() calls) when it next reads them.
		delete_option( 'rewrite_rules' );
	}

	/**
	 * Public query variables.
	 *
	 * @param mixed $vars Query variables.
	 * @return mixed
	 */
	public function query_vars( $vars ) {
		// The old month listing variable too, so its links can be redirected (redirect_listing()).
		return is_array( $vars ) ? array_merge( $vars, self::VARS, array( Jalali_Months::QUERY_VAR ) ) : $vars;
	}

	/**
	 * The Jalali period requested on a query: [year, month (0 = whole year), day (0 = whole month)],
	 * null when the query has none, false when it is not a real Jalali date.
	 *
	 * @param \WP_Query $query Query.
	 * @return array{0: int, 1: int, 2: int}|false|null
	 */
	public static function period( \WP_Query $query ) {
		$raw = array();
		foreach ( self::VARS as $var ) {
			$value = $query->get( $var );
			$raw[] = is_scalar( $value ) ? (string) $value : '';
		}
		if ( '' === $raw[0] ) {
			return null;
		}
		foreach ( $raw as $value ) {
			if ( '' !== $value && 1 !== preg_match( '/^\d{1,4}$/', $value ) ) {
				return false;
			}
		}
		$year  = (int) $raw[0];
		$month = (int) $raw[1];
		$day   = '' === $raw[1] ? 0 : (int) $raw[2];
		if ( $year < 1200 || $year > 1499 || ( '' !== $raw[2] && '' === $raw[1] ) ) {
			return false;
		}
		if ( ! Jalali::is_valid( $year, max( 1, $month ), max( 1, $day ) ) || ( '' !== $raw[1] && 0 === $month ) || ( '' !== $raw[2] && 0 === $day ) ) {
			return false;
		}
		return array( $year, $month, $day );
	}

	/**
	 * First moment of a period and first moment after it (site timezone).
	 *
	 * @param array{0: int, 1: int, 2: int} $period Period.
	 * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
	 */
	public static function range( array $period ): array {
		list( $year, $month, $day ) = $period;
		if ( $day > 0 ) {
			$start = Jalali::to_datetime( $year, $month, $day );
			$end   = $day < Jalali::month_days( $year, $month ) ? Jalali::to_datetime( $year, $month, $day + 1 ) : Jalali::month_range( $year, $month )[1];
			return array( $start, $end );
		}
		if ( $month > 0 ) {
			return Jalali::month_range( $year, $month );
		}
		return array( Jalali::to_datetime( $year, 1, 1 ), Jalali::to_datetime( $year + 1, 1, 1 ) );
	}

	/**
	 * Flags the main query as a date archive (or a 404 for an impossible date).
	 *
	 * @param mixed $query Query.
	 * @return void
	 */
	public function parse_query( $query ): void {
		if ( ! $query instanceof \WP_Query || ! $query->is_main_query() ) {
			return;
		}
		$period = self::period( $query );
		if ( null === $period ) {
			return;
		}
		if ( false === $period ) {
			$query->set_404();
			return;
		}
		$query->is_home     = false;
		$query->is_archive  = true;
		$query->is_date     = true;
		$query->is_year     = 0 === $period[1];
		$query->is_month    = $period[1] > 0 && 0 === $period[2];
		$query->is_day      = $period[2] > 0;
		$query->is_singular = false;
	}

	/**
	 * Sends the 404 status for an impossible Jalali date (WordPress skips its
	 * own 404 handling when the query is already a 404).
	 *
	 * @return void
	 */
	public function not_found_status(): void {
		global $wp_query;
		if ( $wp_query instanceof \WP_Query && $wp_query->is_404() && false === self::period( $wp_query ) ) {
			status_header( 404 );
			nocache_headers();
		}
	}

	/**
	 * Limits the main query to the Jalali period (local post_date).
	 *
	 * @param mixed $query Query.
	 * @return void
	 */
	public function pre_get_posts( $query ): void {
		if ( ! $query instanceof \WP_Query || ! $query->is_main_query() ) {
			return;
		}
		$period = self::period( $query );
		if ( ! is_array( $period ) ) {
			return;
		}
		list( $start, $end ) = self::range( $period );
		$query->set(
			'date_query',
			array(
				array(
					'column'    => 'post_date',
					'after'     => $start->format( 'Y-m-d H:i:s' ),
					'before'    => $end->modify( '-1 second' )->format( 'Y-m-d H:i:s' ),
					'inclusive' => true,
				),
			)
		);
	}

	/**
	 * The current Jalali archive period of the main query, or null.
	 *
	 * @return array{0: int, 1: int, 2: int}|null
	 */
	public static function current(): ?array {
		global $wp_query;
		if ( ! $wp_query instanceof \WP_Query || $wp_query->is_404() ) {
			return null;
		}
		$period = self::period( $wp_query );
		return is_array( $period ) ? $period : null;
	}

	/**
	 * Title text of a period: ۱۴۰۵ | دی ۱۴۰۵ | ۴ دی ۱۴۰۵.
	 *
	 * @param array{0: int, 1: int, 2: int} $period Period.
	 * @return string
	 */
	public function title_text( array $period ): string {
		list( $year, $month, $day ) = $period;
		if ( $day > 0 ) {
			$text = $day . ' ' . Jalali::month_name( $month ) . ' ' . $year;
		} elseif ( $month > 0 ) {
			$text = Jalali_Months::label( $year, $month, false );
		} else {
			$text = (string) $year;
		}
		return 'latin' === $this->setting( 'digits' ) ? $text : Digits::to_persian( $text );
	}

	/**
	 * Archive heading.
	 *
	 * @param mixed $title          Title (HTML).
	 * @param mixed $original_title Title without prefix.
	 * @param mixed $prefix         Prefix (WordPress 5.5+).
	 * @return mixed
	 */
	public function archive_title( $title, $original_title = '', $prefix = '' ) {
		$period = self::current();
		if ( null === $period || ! is_string( $title ) ) {
			return $title;
		}
		$text = esc_html( $this->title_text( $period ) );
		// Core already chose the translated prefix ("Month:") from the is_year/is_month/is_day flags set in parse_query().
		return is_string( $prefix ) && '' !== $prefix ? $prefix . ' <span>' . $text . '</span>' : $text;
	}

	/**
	 * Browser tab title.
	 *
	 * @param mixed $parts Title parts.
	 * @return mixed
	 */
	public function document_title( $parts ) {
		$period = self::current();
		if ( is_array( $parts ) && null !== $period ) {
			$parts['title'] = $this->title_text( $period );
		}
		return $parts;
	}

	/**
	 * Pretty URL of a Jalali year, month or day (filter `optikit_jalali_archive_url`).
	 *
	 * @param mixed $url Default URL.
	 * @param mixed $jy  Jalali year.
	 * @param mixed $jm  Jalali month (0 = year).
	 * @param mixed $jd  Jalali day (0 = month or year).
	 * @return mixed
	 */
	public function archive_url( $url, $jy, $jm, $jd ) {
		$jy = (int) $jy;
		$jm = (int) $jm;
		$jd = (int) $jd;
		if ( $jy < 1200 || $jy > 1499 || ! Jalali::is_valid( $jy, max( 1, $jm ), max( 1, $jd ) ) ) {
			return $url;
		}
		return self::url( $jy, $jm, $jd, $this->prefix() );
	}

	/**
	 * Builds the URL of a period (pretty with rewrite rules, query arguments with plain permalinks).
	 *
	 * @param int    $jy     Jalali year.
	 * @param int    $jm     Jalali month (0 = year).
	 * @param int    $jd     Jalali day (0 = month or year).
	 * @param string $prefix Address prefix.
	 * @param int    $page   Page number (1 = first).
	 * @return string
	 */
	public static function url( int $jy, int $jm, int $jd, string $prefix = '', int $page = 1 ): string {
		global $wp_rewrite;
		if ( ! $wp_rewrite instanceof \WP_Rewrite || ! $wp_rewrite->using_permalinks() ) {
			$args = array( 'optikit_jy' => $jy );
			if ( $jm > 0 ) {
				$args['optikit_jm'] = $jm;
				if ( $jd > 0 ) {
					$args['optikit_jd'] = $jd;
				}
			}
			if ( $page > 1 ) {
				$args['paged'] = $page;
			}
			return add_query_arg( $args, home_url( '/' ) );
		}
		$path = ( '' === $prefix ? '' : $prefix . '/' ) . $jy;
		if ( $jm > 0 ) {
			$path .= '/' . sprintf( '%02d', $jm );
			if ( $jd > 0 ) {
				$path .= '/' . sprintf( '%02d', $jd );
			}
		}
		if ( $page > 1 ) {
			$path .= '/' . $wp_rewrite->pagination_base . '/' . $page;
		}
		if ( $wp_rewrite->using_index_permalinks() ) {
			$path = $wp_rewrite->index . '/' . $path;
		}
		return home_url( user_trailingslashit( $path, 'day' ) );
	}

	/**
	 * The canonical URL of the current Jalali archive page ('' when not one).
	 *
	 * @return string
	 */
	public function canonical(): string {
		$period = self::current();
		if ( null === $period ) {
			return '';
		}
		return self::url( $period[0], $period[1], $period[2], $this->prefix(), max( 1, (int) get_query_var( 'paged' ) ) );
	}

	/**
	 * Keeps WordPress from redirecting a Jalali archive to another address:
	 * only a redirect to the archive's own canonical form (trailing slash,
	 * zero-padded month/day) is allowed.
	 *
	 * @param mixed $redirect_url  Proposed redirect.
	 * @param mixed $requested_url Requested URL.
	 * @return mixed
	 */
	public function redirect_canonical( $redirect_url, $requested_url ) {
		if ( null === self::current() ) {
			return $redirect_url;
		}
		$canonical = $this->canonical();
		$requested = is_string( $requested_url ) ? $requested_url : '';
		if ( '' === $canonical || strtok( $requested, '?' ) === $canonical ) {
			return false;
		}
		// Normalize /1405/1/ to /1405/01/ and add the trailing slash, keeping any query string.
		$query = (string) wp_parse_url( $requested, PHP_URL_QUERY );
		return '' === $query ? $canonical : $canonical . '?' . $query;
	}

	/**
	 * One address per archive page (301): /1405/9/ and ?optikit_jy=1405&optikit_jm=9
	 * go to /1405/09/ with pretty permalinks. Other query arguments are kept.
	 *
	 * @return void
	 */
	public function redirect_to_canonical(): void {
		global $wp_rewrite;
		if ( null === self::current() || is_preview() || ! $wp_rewrite instanceof \WP_Rewrite || ! $wp_rewrite->using_permalinks() || ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$request   = esc_url_raw( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by esc_url_raw().
		$canonical = $this->canonical();
		$path      = (string) wp_parse_url( $request, PHP_URL_PATH );
		$query     = (string) wp_parse_url( $request, PHP_URL_QUERY );
		$wanted    = (string) wp_parse_url( $canonical, PHP_URL_PATH );
		$has_vars  = '' !== $query && 1 === preg_match( '/(?:^|&)(?:optikit_j[ymd]|paged)=/', $query );
		if ( $path === $wanted && ! $has_vars ) {
			return;
		}
		$target = remove_query_arg( array_merge( self::VARS, array( 'paged' ) ), '' === $query ? $canonical : $canonical . '?' . $query );
		wp_safe_redirect( $target, 301 );
		exit;
	}

	/**
	 * Canonical URL for SEO plugins on Jalali archives.
	 *
	 * @param mixed $canonical Their canonical URL.
	 * @return mixed
	 */
	public function seo_canonical( $canonical ) {
		$own = $this->canonical();
		return '' === $own ? $canonical : $own;
	}

	/**
	 * Sends `?optikit_jmonth=YYYYMM` listings to the month address (301).
	 *
	 * @return void
	 */
	public function redirect_listing(): void {
		if ( ! $this->setting( 'redirect_listing' ) || is_preview() ) {
			return;
		}
		$month = Jalali_Months::parse( get_query_var( Jalali_Months::QUERY_VAR ) );
		if ( null === $month || $month[0] < 1200 || $month[0] > 1499 ) {
			return;
		}
		wp_safe_redirect( self::url( $month[0], $month[1], 0, $this->prefix() ), 301 );
		exit;
	}
}
