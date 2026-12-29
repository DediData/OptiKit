<?php
/**
 * Jalali Dates module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use DateTimeImmutable;
use Optikit\Core\Module;
use Optikit\I18n\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Jalali dates in the display layer only (ADR-0024): a whitelist of date
 * filters (post, modified and comment dates), date-archive titles and the
 * admin bar. Machine formats (c, r, U, ISO 8601 and the other formats in
 * machine_formats()) are never converted; wp_date()/date_i18n() are never
 * filtered; stored dates are never changed.
 */
final class Jalali_Dates extends Module {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_filter( 'get_the_date', array( $this, 'post_date' ), 20, 3 );
		add_filter( 'get_the_time', array( $this, 'post_time' ), 20, 3 );
		add_filter( 'get_the_modified_date', array( $this, 'modified_date' ), 20, 3 );
		add_filter( 'get_the_modified_time', array( $this, 'modified_time' ), 20, 3 );
		add_filter( 'get_comment_date', array( $this, 'comment_date' ), 20, 3 );
		add_filter( 'get_comment_time', array( $this, 'comment_time' ), 20, 5 );
		// WordPress 6.9+ renders the Post Date block with wp_date() (no get_the_date filter).
		add_filter( 'render_block_core/post-date', array( $this, 'post_date_block' ), 20, 3 );
		if ( $this->setting( 'archive_titles' ) && ! is_admin() ) {
			add_filter( 'get_the_archive_title', array( $this, 'archive_title' ), 20, 3 );
			add_filter( 'document_title_parts', array( $this, 'document_title' ), 20 );
		}
		if ( $this->setting( 'admin_bar' ) ) {
			add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 100 );
		}
	}

	/**
	 * Filter of get_the_date().
	 *
	 * @param mixed $value  Formatted date.
	 * @param mixed $format Format ('' = the site's date format).
	 * @param mixed $post   Post.
	 * @return mixed
	 */
	public function post_date( $value, $format, $post ) {
		return $this->post_value( $value, $format, $post, 'date', 'date_format' );
	}

	/**
	 * Filter of get_the_time().
	 *
	 * @param mixed $value  Formatted time.
	 * @param mixed $format Format ('' = the site's time format).
	 * @param mixed $post   Post.
	 * @return mixed
	 */
	public function post_time( $value, $format, $post ) {
		return $this->post_value( $value, $format, $post, 'date', 'time_format' );
	}

	/**
	 * Filter of get_the_modified_date().
	 *
	 * @param mixed $value  Formatted date.
	 * @param mixed $format Format.
	 * @param mixed $post   Post.
	 * @return mixed
	 */
	public function modified_date( $value, $format, $post ) {
		return $this->post_value( $value, $format, $post, 'modified', 'date_format' );
	}

	/**
	 * Filter of get_the_modified_time().
	 *
	 * @param mixed $value  Formatted time.
	 * @param mixed $format Format.
	 * @param mixed $post   Post.
	 * @return mixed
	 */
	public function modified_time( $value, $format, $post ) {
		return $this->post_value( $value, $format, $post, 'modified', 'time_format' );
	}

	/**
	 * Filter of get_comment_date().
	 *
	 * @param mixed $value   Formatted date.
	 * @param mixed $format  Format.
	 * @param mixed $comment Comment.
	 * @return mixed
	 */
	public function comment_date( $value, $format, $comment ) {
		return $this->comment_value( $value, $format, $comment, false, 'date_format' );
	}

	/**
	 * Filter of get_comment_time().
	 *
	 * @param mixed $value     Formatted time.
	 * @param mixed $format    Format.
	 * @param mixed $gmt       Whether the GMT time was asked for.
	 * @param mixed $translate Whether it was translated.
	 * @param mixed $comment   Comment.
	 * @return mixed
	 */
	public function comment_time( $value, $format, $gmt, $translate, $comment ) {
		if ( ! $translate ) {
			// Untranslated output is meant for machines.
			return $value;
		}
		return $this->comment_value( $value, $format, $comment, (bool) $gmt, 'time_format' );
	}

	/**
	 * Date-archive titles (day, month, year archives are Gregorian periods).
	 *
	 * @param mixed $title          Title (HTML).
	 * @param mixed $original_title Title without prefix.
	 * @param mixed $prefix         Prefix ("Month:"), WordPress 5.5+.
	 * @return mixed
	 */
	public function archive_title( $title, $original_title = '', $prefix = '' ) {
		$text = $this->is_display() && is_date() ? $this->date_archive_text() : '';
		if ( '' === $text ) {
			return $title;
		}
		$text = esc_html( $text );
		return is_string( $prefix ) && '' !== $prefix ? $prefix . ' <span>' . $text . '</span>' : $text;
	}

	/**
	 * Browser tab title of date archives.
	 *
	 * @param mixed $parts Title parts.
	 * @return mixed
	 */
	public function document_title( $parts ) {
		if ( is_array( $parts ) && $this->is_display() && is_date() ) {
			$text = $this->date_archive_text();
			if ( '' !== $text ) {
				$parts['title'] = $text;
			}
		}
		return $parts;
	}

	/**
	 * Today's Jalali date in the admin bar (right side; left in RTL).
	 *
	 * @param mixed $bar Admin bar.
	 * @return void
	 */
	public function admin_bar( $bar ): void {
		if ( ! $bar instanceof \WP_Admin_Bar ) {
			return;
		}
		$now = Jalali::moment();
		$bar->add_node(
			array(
				'id'     => 'optikit-jalali-today',
				'parent' => 'top-secondary',
				'title'  => esc_html( Jalali::format( 'l j F Y', $now, null, $this->persian_digits() ) ),
				'meta'   => array(
					'title' => $now->format( 'Y-m-d' ),
				),
			)
		);
	}

	/**
	 * Formats that are machine-readable and never converted (filter
	 * `optikit_jalali_machine_formats`). The site's own date and time formats
	 * are display formats even when they look like one of these.
	 *
	 * @return array<int, string>
	 */
	public static function machine_formats(): array {
		$formats = array( DATE_ATOM, DATE_COOKIE, DATE_ISO8601, DATE_RFC822, DATE_RFC850, DATE_RFC1036, DATE_RFC1123, DATE_RFC2822, DATE_RFC3339, DATE_RFC3339_EXTENDED, DATE_RSS, DATE_W3C, 'Y-m-d', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i', 'Y-m-d\TH:i:sP', 'Y-m-d\TH:i:sO', 'Y-m-d\TH:i:s\Z', 'Ymd', 'YmdHis', 'H:i:s', 'G:i:s' );
		/**
		 * Filters the date formats Jalali Dates leaves Gregorian (machine-readable output).
		 *
		 * @param array<int, string> $formats PHP date formats.
		 */
		return array_map( 'strval', (array) apply_filters( 'optikit_jalali_machine_formats', $formats ) );
	}

	/**
	 * Whether a format is for machines: it has an unescaped c, r or U, or is
	 * one of machine_formats(). The site's own date or time format is a
	 * display format when the caller left the format empty (the site
	 * default); a theme that asks for "Y-m-d" by name gets Gregorian even when
	 * the site format is also "Y-m-d", because that is how `datetime` and
	 * schema values are written.
	 *
	 * @param string $format   Format.
	 * @param bool   $explicit Whether the caller named the format (false: the site default was used).
	 * @return bool
	 */
	public static function is_machine_format( string $format, bool $explicit = false ): bool {
		if ( '' === $format ) {
			return false;
		}
		if ( 1 === preg_match( '/(?<!\\\\)[crU]/', $format ) ) {
			return true;
		}
		if ( ! $explicit && in_array( $format, array( (string) get_option( 'date_format' ), (string) get_option( 'time_format' ) ), true ) ) {
			return false;
		}
		return in_array( $format, self::machine_formats(), true );
	}

	/**
	 * Post Date block: the text inside <time> becomes the Jalali date in the
	 * block's format. The datetime attribute and links are not touched;
	 * relative dates ("2 hours ago") are left to core.
	 *
	 * @param mixed $content Block HTML.
	 * @param mixed $block   Parsed block.
	 * @param mixed $instance Block instance.
	 * @return mixed
	 */
	public function post_date_block( $content, $block, $instance ) {
		if ( ! is_string( $content ) || '' === $content || ! is_array( $block ) || ! $instance instanceof \WP_Block || ! $this->is_display() ) {
			return $content;
		}
		$attrs   = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$post_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;
		$format  = isset( $attrs['format'] ) && is_string( $attrs['format'] ) ? $attrs['format'] : '';
		if ( $post_id < 1 || 'human-diff' === $format ) {
			return $content;
		}
		$format = '' !== $format ? $format : (string) get_option( 'date_format' );
		if ( self::is_machine_format( $format ) ) {
			return $content;
		}
		$modified = ( isset( $attrs['displayType'] ) && 'modified' === $attrs['displayType'] )
			|| ( isset( $attrs['metadata']['bindings']['datetime']['args']['field'] ) && 'modified' === $attrs['metadata']['bindings']['datetime']['args']['field'] );
		$moment   = get_post_datetime( $post_id, $modified ? 'modified' : 'date' );
		if ( ! $moment instanceof DateTimeImmutable ) {
			return $content;
		}
		$text = esc_html( $this->display( Jalali::format( $format, $moment, $moment->getTimezone(), $this->persian_digits() ), $moment, $format, $modified ? 'modified' : 'date' ) );
		$out  = preg_replace_callback(
			'#(<time\b[^>]*>)(.*?)(</time>)#s',
			static function ( array $found ) use ( $text ): string {
				return $found[1] . $text . $found[3];
			},
			$content,
			1
		);
		return is_string( $out ) ? $out : $content;
	}

	/**
	 * Converts a post date value.
	 *
	 * @param mixed  $value  Value from core.
	 * @param mixed  $format Format.
	 * @param mixed  $post   Post.
	 * @param string $field  date or modified.
	 * @param string $option Default format option.
	 * @return mixed
	 */
	private function post_value( $value, $format, $post, string $field, string $option ) {
		if ( ! is_string( $value ) || '' === $value || ! $this->is_display() ) {
			return $value;
		}
		$explicit = is_string( $format ) && '' !== $format;
		$format   = $explicit ? (string) $format : (string) get_option( $option );
		if ( self::is_machine_format( $format, $explicit ) ) {
			return $value;
		}
		$moment = get_post_datetime( $post, 'modified' === $field ? 'modified' : 'date' );
		return $moment instanceof DateTimeImmutable ? $this->display( Jalali::format( $format, $moment, $moment->getTimezone(), $this->persian_digits() ), $moment, $format, $field ) : $value;
	}

	/**
	 * Converts a comment date value.
	 *
	 * @param mixed  $value   Value from core.
	 * @param mixed  $format  Format.
	 * @param mixed  $comment Comment.
	 * @param bool   $gmt     GMT time.
	 * @param string $option  Default format option.
	 * @return mixed
	 */
	private function comment_value( $value, $format, $comment, bool $gmt, string $option ) {
		if ( ! is_string( $value ) || '' === $value || ! $this->is_display() || ! $comment instanceof \WP_Comment ) {
			return $value;
		}
		$explicit = is_string( $format ) && '' !== $format;
		$format   = $explicit ? (string) $format : (string) get_option( $option );
		if ( self::is_machine_format( $format, $explicit ) ) {
			return $value;
		}
		$zone   = $gmt ? new \DateTimeZone( 'UTC' ) : wp_timezone();
		$moment = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $gmt ? $comment->comment_date_gmt : $comment->comment_date, $zone );
		return false === $moment ? $value : $this->display( Jalali::format( $format, $moment, $zone, $this->persian_digits() ), $moment, $format, 'comment' );
	}

	/**
	 * Final display text of a converted date: filter
	 * `optikit_jalali_display_date` (used by Dual Dates to add the Gregorian
	 * date). Only called for display formats, never machine formats.
	 *
	 * @param string            $text   Jalali text (plain text, not escaped).
	 * @param DateTimeImmutable $moment The moment.
	 * @param string            $format PHP date format used.
	 * @param string            $kind   date | modified | comment.
	 * @return string
	 */
	private function display( string $text, DateTimeImmutable $moment, string $format, string $kind ): string {
		/**
		 * Filters a Jalali date shown by Jalali Dates (plain text; escaped by the caller where needed).
		 *
		 * @param string            $text           Jalali date text.
		 * @param DateTimeImmutable $moment         The moment (its timezone is the one shown).
		 * @param string            $format         PHP date format.
		 * @param string            $kind           date | modified | comment.
		 * @param bool              $persian_digits Whether Persian digits are used.
		 */
		return (string) apply_filters( 'optikit_jalali_display_date', $text, $moment, $format, $kind, $this->persian_digits() );
	}

	/**
	 * Title text of the current date archive ('' when it cannot be built).
	 *
	 * @return string
	 */
	private function date_archive_text(): string {
		$year  = (int) get_query_var( 'year' );
		$month = (int) get_query_var( 'monthnum' );
		$day   = (int) get_query_var( 'day' );
		$m     = (string) get_query_var( 'm' );
		if ( 0 === $year && 1 === preg_match( '/^(\d{4})(\d{2})?(\d{2})?/', $m, $parts ) ) {
			// Plain permalinks: ?m=YYYY, YYYYMM or YYYYMMDD.
			$year  = (int) $parts[1];
			$month = isset( $parts[2] ) ? (int) $parts[2] : 0;
			$day   = isset( $parts[3] ) ? (int) $parts[3] : 0;
		}
		$digits = $this->persian_digits();
		$zone   = wp_timezone();
		if ( $year < 1 || ( $month > 0 && ! checkdate( $month, max( 1, $day ), $year ) ) ) {
			return '';
		}
		if ( $day > 0 && $month > 0 ) {
			return Jalali::format( 'j F Y', new DateTimeImmutable( sprintf( '%04d-%02d-%02d 12:00:00', $year, $month, $day ), $zone ), $zone, $digits );
		}
		if ( $month > 0 ) {
			$first = new DateTimeImmutable( sprintf( '%04d-%02d-01 12:00:00', $year, $month ), $zone );
			$last  = $first->modify( 'last day of this month' );
			$label = Jalali::GREGORIAN_MONTHS[ $month - 1 ] . ' ' . $year;
		} else {
			$first = new DateTimeImmutable( sprintf( '%04d-01-01 12:00:00', $year ), $zone );
			$last  = new DateTimeImmutable( sprintf( '%04d-12-31 12:00:00', $year ), $zone );
			$label = (string) $year;
		}
		$same_year = Jalali::format( 'Y', $first, $zone ) === Jalali::format( 'Y', $last, $zone );
		$range     = Jalali::format( $same_year ? 'j F' : 'j F Y', $first, $zone ) . ' – ' . Jalali::format( 'j F Y', $last, $zone );
		$text      = $label . ' (' . $range . ')';
		return $digits ? \Optikit\I18n\Digits::to_persian( $text ) : $text;
	}

	/**
	 * Whether dates of this request are shown to people: the front end (not
	 * feeds, REST/JSON, XML-RPC, cron, WP-CLI, sitemaps) and, when the option
	 * is on, admin screens and their AJAX list updates.
	 *
	 * @return bool
	 */
	private function is_display(): bool {
		if ( wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return false;
		}
		if ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) {
			return false;
		}
		if ( is_admin() ) {
			return (bool) $this->setting( 'admin' );
		}
		return ! ( did_action( 'parse_query' ) && ( is_feed() || '' !== (string) get_query_var( 'sitemap' ) ) );
	}

	/**
	 * Whether dates use Persian digits.
	 *
	 * @return bool
	 */
	private function persian_digits(): bool {
		return 'latin' !== $this->setting( 'digits' );
	}
}
