<?php
/**
 * Front-end display layer for text conversions (ADR-0024).
 *
 * @package Optikit
 */

namespace Optikit\I18n;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One whitelist of display hooks shared by the Persian text modules (digits,
 * letters). Each module adds a plain-text converter for the areas it covers;
 * every hook is added once and runs the chain of converters on the text nodes
 * of the output only (Digits::html()): attributes, tags, URLs and the content
 * of code, pre, script, style, textarea … are never changed.
 *
 * Nothing runs in the admin, feeds, REST/JSON, XML-RPC, cron, WP-CLI,
 * sitemaps or robots.txt, and stored data is never touched.
 */
final class Display {

	/**
	 * Areas and their hooks: filter name => accepted arguments.
	 */
	const AREAS = array(
		'content'        => array(
			'the_content' => 1,
		),
		'excerpts'       => array(
			'the_excerpt'                    => 1,
			'render_block_core/post-excerpt' => 1,
		),
		'titles'         => array(
			'the_title'                     => 1,
			'single_post_title'             => 1,
			'get_the_archive_title'         => 1,
			'render_block_core/query-title' => 1,
			'nav_menu_item_title'           => 1,
		),
		'comments'       => array(
			'comment_text'                      => 1,
			'comment_author'                    => 1,
			'render_block_core/comment-content' => 1,
		),
		'terms'          => array(
			'the_category'                 => 1,
			'the_tags'                     => 1,
			'wp_list_categories'           => 1,
			'single_term_title'            => 1,
			'single_cat_title'             => 1,
			'single_tag_title'             => 1,
			'wp_generate_tag_cloud'        => 1,
			'render_block_core/post-terms' => 1,
			'render_block_core/categories' => 1,
			'render_block_core/tag-cloud'  => 1,
		),
		'comment_counts' => array(
			'comments_number'                       => 1,
			'render_block_core/comments-title'      => 1,
			'render_block_core/post-comments-count' => 1,
		),
		'document_title' => array(
			'document_title_parts' => 1,
		),
	);

	/**
	 * Converters per area.
	 *
	 * @var array<string, array<string, callable>>
	 */
	private static $converters = array();

	/**
	 * Hooks already added.
	 *
	 * @var array<string, bool>
	 */
	private static $hooked = array();

	/**
	 * Adds a plain-text converter for display areas.
	 *
	 * @param string             $id      Converter id (one per module, e.g. persian-digits).
	 * @param array<int, string> $areas   Keys of AREAS.
	 * @param callable           $convert function ( string $text ): string.
	 * @return void
	 */
	public static function add( string $id, array $areas, callable $convert ): void {
		foreach ( $areas as $area ) {
			if ( ! isset( self::AREAS[ $area ] ) ) {
				continue;
			}
			self::$converters[ $area ][ $id ] = $convert;
			foreach ( self::AREAS[ $area ] as $hook => $args ) {
				$key = $hook . '|' . $area;
				if ( isset( self::$hooked[ $key ] ) ) {
					continue;
				}
				self::$hooked[ $key ] = true;
				$callback             = 'document_title_parts' === $hook
					? static function ( $parts ) use ( $area ) {
						return Display::filter_parts( $parts, $area );
					}
					: static function ( $value ) use ( $area, $hook ) {
						return Display::filter( $value, $area, $hook );
					};
				add_filter( $hook, $callback, 1000, $args );
			}
		}
	}

	/**
	 * Runs the converters of an area on an HTML (or text) value.
	 *
	 * @param mixed  $value Filtered value.
	 * @param string $area  Area.
	 * @param string $hook  Hook name.
	 * @return mixed
	 */
	public static function filter( $value, string $area, string $hook = '' ) {
		if ( ! is_string( $value ) || '' === $value || ! self::is_display_request() ) {
			return $value;
		}
		if ( 'the_title' === $hook && self::called_from( array( 'the_title_attribute' ) ) ) {
			// the_title_attribute() puts the title into an HTML attribute: never converted.
			return $value;
		}
		return Digits::html( $value, self::chain( $area ) );
	}

	/**
	 * Runs the converters of an area on the document title parts.
	 *
	 * @param mixed  $parts Title parts (title, page, tagline, site).
	 * @param string $area  Area.
	 * @return mixed
	 */
	public static function filter_parts( $parts, string $area ) {
		if ( ! is_array( $parts ) || ! self::is_display_request() ) {
			return $parts;
		}
		$chain = self::chain( $area );
		foreach ( $parts as $key => $part ) {
			if ( is_string( $part ) ) {
				$parts[ $key ] = Digits::html( $part, $chain );
			}
		}
		return $parts;
	}

	/**
	 * Whether this request shows pages to people: the front end, not the
	 * admin, feeds, REST/JSON, XML-RPC, cron, WP-CLI, sitemaps or robots.txt.
	 *
	 * @return bool
	 */
	public static function is_display_request(): bool {
		if ( is_admin() || wp_doing_cron() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return false;
		}
		if ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) {
			return false;
		}
		if ( did_action( 'parse_query' ) && ( is_feed() || is_robots() || '' !== (string) get_query_var( 'sitemap' ) ) ) {
			return false;
		}
		/**
		 * Filters whether OptiKit's display conversions (digits, letters) run on this request.
		 *
		 * @param bool $run Run them.
		 */
		return (bool) apply_filters( 'optikit_display_conversions', true );
	}

	/**
	 * The converters of an area as one callable.
	 *
	 * @param string $area Area.
	 * @return callable
	 */
	private static function chain( string $area ): callable {
		$converters = isset( self::$converters[ $area ] ) ? self::$converters[ $area ] : array();
		return static function ( string $text ) use ( $converters ): string {
			foreach ( $converters as $convert ) {
				$text = (string) $convert( $text );
			}
			return $text;
		};
	}

	/**
	 * Whether one of the functions is on the call stack (shallow look).
	 *
	 * @param array<int, string> $functions Function names.
	 * @return bool
	 */
	private static function called_from( array $functions ): bool {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Needed to keep titles out of HTML attributes; limited depth, no arguments.
		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 8 ) as $frame ) {
			if ( in_array( $frame['function'], $functions, true ) ) {
				return true;
			}
		}
		return false;
	}
}
