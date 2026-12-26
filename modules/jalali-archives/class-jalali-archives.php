<?php
/**
 * Jalali Archives module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\I18n\Jalali_Listing;
use Optikit\I18n\Jalali_Months;
use Optikit\I18n\Jalali_Urls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Jalali monthly archives (ADR-0024): a dynamic block and a classic widget
 * that list Jalali months with posts (one grouped, cached query), linking to
 * the blog with `?optikit_jmonth=YYYYMM` (Jalali_Listing turns it into a date
 * range on the main query; `noindex`), or to pretty addresses such as
 * /1405/10/ when Jalali Archive Addresses is on (Jalali_Urls, ADR-0030).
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
		Jalali_Listing::register();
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
		$html = '<ul class="optikit-jalali-archives">';
		foreach ( $months as $month ) {
			$url   = Jalali_Urls::month( $month['year'], $month['month'] );
			$html .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( Jalali_Months::label( $month['year'], $month['month'] ) ) . '</a>';
			if ( $show_count ) {
				$html .= ' (' . esc_html( \Optikit\I18n\Digits::to_persian( (string) $month['count'] ) ) . ')';
			}
			$html .= '</li>';
		}
		return $html . '</ul>';
	}
}
