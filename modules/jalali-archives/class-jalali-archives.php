<?php
/**
 * Jalali Archives module.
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
 * Jalali monthly archives (ADR-0024): a dynamic block and a classic widget
 * that list Jalali months with posts (one grouped, cached query), linking to
 * the blog with `?optikit_jmonth=YYYYMM`, which this module turns into a
 * date range on the main query. Those listings are `noindex` (the posts keep
 * their normal archives); pretty Jalali URLs are an OptiKit Pro feature.
 */
final class Jalali_Archives extends Module {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'widgets_init', array( $this, 'register_widget' ) );
		if ( ! is_admin() ) {
			add_filter( 'query_vars', array( $this, 'query_vars' ) );
			add_action( 'pre_get_posts', array( $this, 'filter_listing' ) );
			add_filter( 'document_title_parts', array( $this, 'document_title' ) );
			add_filter( 'wp_robots', array( $this, 'robots' ) );
		}
	}

	/**
	 * Registers the block (metadata from block.json, server-side render).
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
			'optikit-jalali-archives-editor',
			$src,
			array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
			OPTIKIT_VERSION,
			true
		);
		wp_set_script_translations( 'optikit-jalali-archives-editor', 'optikit' );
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
		require_once __DIR__ . '/class-jalali-archives-widget.php';
		register_widget( 'Optikit\\Modules\\Jalali_Archives_Widget' );
	}

	/**
	 * Block output.
	 *
	 * @param mixed $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ): string {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$list       = self::render_list( ! isset( $attributes['showCount'] ) || (bool) $attributes['showCount'], isset( $attributes['limit'] ) ? (int) $attributes['limit'] : 0 );
		return '' === $list ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $list . '</div>';
	}

	/**
	 * The list of Jalali months with published posts (escaped HTML).
	 *
	 * @param bool $show_count Show post counts.
	 * @param int  $limit      Number of months (0 = all).
	 * @return string
	 */
	public static function render_list( bool $show_count, int $limit ): string {
		$months = Jalali_Months::months( 'post', array( 'publish' ) );
		if ( $limit > 0 ) {
			$months = array_slice( $months, 0, $limit );
		}
		if ( array() === $months ) {
			return '';
		}
		$base = get_option( 'page_for_posts' ) ? (string) get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
		$html = '<ul class="optikit-jalali-archives">';
		foreach ( $months as $month ) {
			$url   = add_query_arg( Jalali_Months::QUERY_VAR, (string) ( $month['year'] * 100 + $month['month'] ), $base );
			$html .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( Jalali_Months::label( $month['year'], $month['month'] ) ) . '</a>';
			if ( $show_count ) {
				$html .= ' (' . esc_html( \Optikit\I18n\Digits::to_persian( (string) $month['count'] ) ) . ')';
			}
			$html .= '</li>';
		}
		return $html . '</ul>';
	}

	/**
	 * Makes the Jalali month a public query variable.
	 *
	 * @param mixed $vars Query variables.
	 * @return mixed
	 */
	public function query_vars( $vars ) {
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
	public function filter_listing( $query ): void {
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
	public function document_title( $parts ) {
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
	public function robots( $robots ) {
		if ( is_array( $robots ) && null !== Jalali_Months::parse( get_query_var( Jalali_Months::QUERY_VAR ) ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
}
