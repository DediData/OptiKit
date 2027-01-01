<?php
/**
 * Price Label module (ADR-0059).
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts a label before the price HTML of WooCommerce products.
 */
final class Price_Label extends Module {

	/**
	 * Class of the label element (theme authors can style it).
	 */
	const CSS_CLASS = 'optikit-price-label';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_filter( 'woocommerce_get_price_html', array( $this, 'filter_price_html' ), 20, 2 );
	}

	/**
	 * The label text: the setting, or "Price:" in the site language.
	 *
	 * @return string
	 */
	public function text(): string {
		$text = trim( (string) $this->setting( 'text' ) );
		if ( '' === $text ) {
			$text = __( 'Price:', 'optikit' );
		}
		/**
		 * Filters the text printed before product prices by the Price Label module.
		 *
		 * @since 1.19.0
		 *
		 * @param string $text Label text (plain text, escaped on output; '' prints nothing).
		 */
		return trim( (string) apply_filters( 'optikit_price_label_text', $text ) );
	}

	/**
	 * Whether a price is the main product's price on its own product page
	 * (the product, or one of its variations), as opposed to a product list
	 * (shop, categories, related products, blocks, Store API).
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public static function is_single_context( \WC_Product $product ): bool {
		// Variation prices fetched with wc-ajax on a product page with many variations.
		if ( did_action( 'wc_ajax_get_variation' ) > 0 ) {
			return true;
		}
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return false;
		}
		$queried = (int) get_queried_object_id();
		return $queried > 0 && ( (int) $product->get_id() === $queried || (int) $product->get_parent_id() === $queried );
	}

	/**
	 * Adds the label before a non-empty price.
	 *
	 * @param mixed $html    Price HTML.
	 * @param mixed $product Product.
	 * @return mixed
	 */
	public function filter_price_html( $html, $product ) {
		if ( ! is_string( $html ) || ! $product instanceof \WC_Product ) {
			return $html;
		}
		// Empty price (no price set, or a theme that hides it): no lonely label.
		if ( '' === trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) ) {
			return $html;
		}
		// Admin product lists and order screens keep the plain price.
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $html;
		}
		if ( false !== strpos( $html, self::CSS_CLASS ) ) {
			return $html;
		}
		$where  = (string) $this->setting( 'where' );
		$single = self::is_single_context( $product );
		if ( ( 'single' === $where && ! $single ) || ( 'lists' === $where && $single ) ) {
			return $html;
		}
		$text = $this->text();
		if ( '' === $text ) {
			return $html;
		}
		return '<span class="' . esc_attr( self::CSS_CLASS ) . '">' . esc_html( $text ) . '</span> ' . $html;
	}
}
