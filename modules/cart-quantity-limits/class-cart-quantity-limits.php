<?php
/**
 * Cart Quantity Limits module (ADR-0059).
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Maximum quantity of each product per order, enforced everywhere a cart
 * quantity changes: add to cart (classic form, AJAX, Store API, order again),
 * classic cart update, the quantity inputs (which also feed the Store API
 * limits of the block cart), the Store API's own maximum for cart items, and a
 * final check of the whole cart on the cart page, at classic checkout and at
 * block checkout (`woocommerce_check_cart_items`, which the Store API runs
 * too and turns into errors).
 *
 * Limit of a product: its own "Maximum quantity per order" (product meta
 * `_optikit_max_quantity`, when "per product" is on: empty = store-wide limit,
 * 0 = no limit, n = n), else the store-wide limit. A variation uses the limit
 * of its parent product. Counting: all variations of a product together
 * (default) or each variation separately.
 */
final class Cart_Quantity_Limits extends Module {

	/**
	 * Product meta holding a product's own limit.
	 */
	const META = '_optikit_max_quantity';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add' ), 20, 4 );
		add_filter( 'woocommerce_update_cart_validation', array( $this, 'validate_update' ), 20, 4 );
		add_filter( 'woocommerce_quantity_input_args', array( $this, 'input_args' ), 20, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'variation_data' ), 20, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_maximum', array( $this, 'store_api_maximum' ), 20, 3 );
		add_action( 'woocommerce_check_cart_items', array( $this, 'check_cart' ), 20 );
		if ( true === $this->setting( 'per_product' ) ) {
			add_action( 'woocommerce_product_options_inventory_product_data', array( $this, 'product_field' ) );
			add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_product_field' ) );
		}
	}

	/**
	 * Plugin deleted and data not kept: the products' own limits.
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
		delete_post_meta_by_key( self::META );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Limits and counting
	 * ---------------------------------------------------------------------
	 */

	/**
	 * A product's own limit as stored ('' = none, else a whole number ≥ 0).
	 *
	 * @param \WC_Product $product Product (not a variation).
	 * @return string
	 */
	public static function own_limit( \WC_Product $product ): string {
		$raw = $product->get_meta( self::META );
		if ( ! is_scalar( $raw ) ) {
			return '';
		}
		$raw = trim( (string) $raw );
		return 1 === preg_match( '/^\d{1,6}$/', $raw ) ? (string) (int) $raw : '';
	}

	/**
	 * Limit of a product or variation; 0 means no limit.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return int
	 */
	public function limit_for( \WC_Product $product ): int {
		$parent = $product;
		if ( $product->get_parent_id() > 0 && $product->is_type( 'variation' ) ) {
			$loaded = wc_get_product( $product->get_parent_id() );
			$parent = $loaded instanceof \WC_Product ? $loaded : $product;
		}
		$limit = max( 1, (int) $this->setting( 'max_quantity' ) );
		if ( true === $this->setting( 'per_product' ) ) {
			$own = self::own_limit( $parent );
			if ( '' !== $own ) {
				$limit = (int) $own;
			}
		}
		/**
		 * Filters the maximum quantity of a product per order (Cart Quantity Limits module).
		 *
		 * @since 1.19.0
		 *
		 * @param int         $limit   Maximum quantity; 0 = no limit.
		 * @param \WC_Product $product Product or variation.
		 */
		return max( 0, (int) apply_filters( 'optikit_cart_quantity_limit', $limit, $product ) );
	}

	/**
	 * Id the quantities of a product are counted under: the parent product
	 * (variations together) or the variation itself.
	 *
	 * @param int $product_id   Product id (parent of a variation).
	 * @param int $variation_id Variation id or 0.
	 * @return int
	 */
	private function group_of( int $product_id, int $variation_id ): int {
		return ( 'variation' === $this->setting( 'count_by' ) && $variation_id > 0 ) ? $variation_id : $product_id;
	}

	/**
	 * Product and variation ids of a product object.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return array{0: int, 1: int}
	 */
	private static function ids_of( \WC_Product $product ): array {
		if ( $product->is_type( 'variation' ) ) {
			return array( (int) $product->get_parent_id(), (int) $product->get_id() );
		}
		return array( (int) $product->get_id(), 0 );
	}

	/**
	 * The product whose name and limit a group uses.
	 *
	 * @param int $product_id   Product id.
	 * @param int $variation_id Variation id or 0.
	 * @return \WC_Product|null
	 */
	private function group_product( int $product_id, int $variation_id ): ?\WC_Product {
		$id      = $this->group_of( $product_id, $variation_id );
		$product = wc_get_product( $id );
		return $product instanceof \WC_Product ? $product : null;
	}

	/**
	 * The current cart, when there is one.
	 *
	 * @return \WC_Cart|null
	 */
	private static function cart(): ?\WC_Cart {
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}
		$vars = get_object_vars( WC() );
		return isset( $vars['cart'] ) && $vars['cart'] instanceof \WC_Cart ? $vars['cart'] : null;
	}

	/**
	 * Quantity of a group already in the cart.
	 *
	 * @param int    $group   Group id (see group_of()).
	 * @param string $exclude Cart item key left out ('' = none).
	 * @return int
	 */
	public function in_cart( int $group, string $exclude = '' ): int {
		$cart = self::cart();
		if ( null === $cart ) {
			return 0;
		}
		$total = 0;
		foreach ( $cart->get_cart() as $key => $item ) {
			if ( (string) $key === $exclude || ! is_array( $item ) ) {
				continue;
			}
			$product_id   = isset( $item['product_id'] ) ? (int) $item['product_id'] : 0;
			$variation_id = isset( $item['variation_id'] ) ? (int) $item['variation_id'] : 0;
			if ( $this->group_of( $product_id, $variation_id ) === $group ) {
				$total += isset( $item['quantity'] ) ? (int) $item['quantity'] : 0;
			}
		}
		return $total;
	}

	/**
	 * Notice for a quantity above the limit.
	 *
	 * @param int    $limit    Limit.
	 * @param string $name     Product name.
	 * @param int    $existing Quantity already in the cart (0 = do not mention).
	 * @return string
	 */
	private static function message( int $limit, string $name, int $existing = 0 ): string {
		if ( $existing > 0 ) {
			/* translators: 1: maximum quantity, 2: product name, 3: quantity already in the cart. */
			return sprintf( __( 'You can buy at most %1$d of "%2$s" per order. Your cart already has %3$d.', 'optikit' ), $limit, $name, $existing );
		}
		/* translators: 1: maximum quantity, 2: product name. */
		return sprintf( __( 'You can buy at most %1$d of "%2$s" per order.', 'optikit' ), $limit, $name );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Enforcement
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Add to cart (classic form, AJAX, Store API, order again): the new
	 * quantity plus what the cart already has must stay within the limit.
	 *
	 * @param mixed $passed       Validation result so far.
	 * @param mixed $product_id   Product id (may be a variation id on AJAX add to cart).
	 * @param mixed $quantity     Quantity added.
	 * @param mixed $variation_id Variation id.
	 * @return mixed
	 */
	public function validate_add( $passed, $product_id, $quantity, $variation_id = 0 ) {
		if ( ! $passed ) {
			return $passed;
		}
		$id      = is_numeric( $variation_id ) && (int) $variation_id > 0 ? (int) $variation_id : ( is_numeric( $product_id ) ? (int) $product_id : 0 );
		$product = wc_get_product( $id );
		if ( ! $product instanceof \WC_Product ) {
			return $passed;
		}
		$limit = $this->limit_for( $product );
		if ( 0 === $limit ) {
			return $passed;
		}
		list( $parent_id, $var_id ) = self::ids_of( $product );
		$group                      = $this->group_of( $parent_id, $var_id );
		$existing                   = $this->in_cart( $group );
		$adding                     = (int) wc_stock_amount( is_numeric( $quantity ) ? (float) $quantity : 0 );
		if ( $existing + $adding <= $limit ) {
			return $passed;
		}
		$named = $this->group_product( $parent_id, $var_id );
		wc_add_notice( self::message( $limit, null !== $named ? $named->get_name() : $product->get_name(), $existing ), 'error' );
		return false;
	}

	/**
	 * Classic cart update: the new quantity of an item plus the other items
	 * of its group must stay within the limit (the item keeps its quantity).
	 *
	 * @param mixed $passed   Validation result so far.
	 * @param mixed $key      Cart item key.
	 * @param mixed $values   Cart item.
	 * @param mixed $quantity New quantity.
	 * @return mixed
	 */
	public function validate_update( $passed, $key, $values, $quantity ) {
		if ( ! $passed || ! is_array( $values ) || ! isset( $values['data'] ) || ! $values['data'] instanceof \WC_Product ) {
			return $passed;
		}
		$limit = $this->limit_for( $values['data'] );
		if ( 0 === $limit ) {
			return $passed;
		}
		$product_id   = isset( $values['product_id'] ) ? (int) $values['product_id'] : 0;
		$variation_id = isset( $values['variation_id'] ) ? (int) $values['variation_id'] : 0;
		$others       = $this->in_cart( $this->group_of( $product_id, $variation_id ), (string) $key );
		if ( $others + (int) wc_stock_amount( is_numeric( $quantity ) ? (float) $quantity : 0 ) <= $limit ) {
			return $passed;
		}
		$named = $this->group_product( $product_id, $variation_id );
		wc_add_notice( self::message( $limit, null !== $named ? $named->get_name() : $values['data']->get_name() ), 'error' );
		return false;
	}

	/**
	 * Quantity inputs: the maximum of a product page input is the limit; a
	 * cart row's maximum leaves room for the other items of its group. The
	 * Store API reads the same arguments for block cart and product limits.
	 *
	 * @param mixed $args    Input arguments.
	 * @param mixed $product Product.
	 * @return mixed
	 */
	public function input_args( $args, $product ) {
		if ( ! is_array( $args ) || ! $product instanceof \WC_Product ) {
			return $args;
		}
		$limit = $this->limit_for( $product );
		if ( 0 === $limit ) {
			return $args;
		}
		$max  = $limit;
		$name = isset( $args['input_name'] ) ? (string) $args['input_name'] : '';
		if ( 1 === preg_match( '/^cart\[([A-Za-z0-9]+)\]\[qty\]$/', $name, $match ) ) {
			list( $parent_id, $var_id ) = self::ids_of( $product );
			$max                        = $limit - $this->in_cart( $this->group_of( $parent_id, $var_id ), $match[1] );
		}
		$min     = isset( $args['min_value'] ) && is_numeric( $args['min_value'] ) ? (int) $args['min_value'] : 0;
		$current = isset( $args['max_value'] ) && is_numeric( $args['max_value'] ) ? (int) $args['max_value'] : -1;
		$max     = max( $min, $max );
		// Keep a lower maximum set by WooCommerce (stock) or another plugin; -1/'' means none.
		$args['max_value'] = $current > 0 ? min( $current, $max ) : $max;
		return $args;
	}

	/**
	 * Variation data of the classic variable product form: its maximum.
	 *
	 * @param mixed $data      Variation data.
	 * @param mixed $product   Variable product.
	 * @param mixed $variation Variation.
	 * @return mixed
	 */
	public function variation_data( $data, $product, $variation ) {
		if ( ! is_array( $data ) || ! $variation instanceof \WC_Product ) {
			return $data;
		}
		$limit = $this->limit_for( $variation );
		if ( 0 === $limit ) {
			return $data;
		}
		$current         = isset( $data['max_qty'] ) && is_numeric( $data['max_qty'] ) ? (int) $data['max_qty'] : 0;
		$data['max_qty'] = $current > 0 ? min( $current, $limit ) : $limit;
		return $data;
	}

	/**
	 * Store API maximum (block cart quantity selectors, add to cart and cart
	 * item updates): the limit minus the other items of the group.
	 *
	 * @param mixed $value     Maximum so far.
	 * @param mixed $product   Product.
	 * @param mixed $cart_item Cart item, or null for a product.
	 * @return mixed
	 */
	public function store_api_maximum( $value, $product, $cart_item = null ) {
		if ( ! $product instanceof \WC_Product ) {
			return $value;
		}
		$limit = $this->limit_for( $product );
		if ( 0 === $limit ) {
			return $value;
		}
		list( $parent_id, $var_id ) = self::ids_of( $product );
		$exclude                    = is_array( $cart_item ) && isset( $cart_item['key'] ) ? (string) $cart_item['key'] : '';
		$room                       = max( 0, $limit - $this->in_cart( $this->group_of( $parent_id, $var_id ), $exclude ) );
		return is_numeric( $value ) && (float) $value > 0 ? min( (float) $value, $room ) : $room;
	}

	/**
	 * Final check of the whole cart: cart page, classic checkout (also when
	 * the order is placed) and Store API cart validation at block checkout.
	 *
	 * @return void
	 */
	public function check_cart(): void {
		$cart = self::cart();
		if ( null === $cart ) {
			return;
		}
		$groups = array();
		foreach ( $cart->get_cart() as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['data'] ) || ! $item['data'] instanceof \WC_Product ) {
				continue;
			}
			$product_id   = isset( $item['product_id'] ) ? (int) $item['product_id'] : 0;
			$variation_id = isset( $item['variation_id'] ) ? (int) $item['variation_id'] : 0;
			$group        = $this->group_of( $product_id, $variation_id );
			if ( ! isset( $groups[ $group ] ) ) {
				$groups[ $group ] = array(
					'quantity' => 0,
					'product'  => $item['data'],
					'ids'      => array( $product_id, $variation_id ),
				);
			}
			$groups[ $group ]['quantity'] += isset( $item['quantity'] ) ? (int) $item['quantity'] : 0;
		}
		foreach ( $groups as $group ) {
			$limit = $this->limit_for( $group['product'] );
			if ( 0 === $limit || $group['quantity'] <= $limit ) {
				continue;
			}
			$named = $this->group_product( $group['ids'][0], $group['ids'][1] );
			/* translators: 1: maximum quantity, 2: product name, 3: quantity in the cart. */
			wc_add_notice( sprintf( __( 'You can buy at most %1$d of "%2$s" per order, and your cart has %3$d. Please lower the quantity.', 'optikit' ), $limit, null !== $named ? $named->get_name() : $group['product']->get_name(), $group['quantity'] ), 'error' );
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * Product editor
	 * ---------------------------------------------------------------------
	 */

	/**
	 * "Maximum quantity per order" in the Inventory tab.
	 *
	 * @return void
	 */
	public function product_field(): void {
		global $product_object;
		$value = $product_object instanceof \WC_Product ? self::own_limit( $product_object ) : '';
		woocommerce_wp_text_input(
			array(
				'id'                => self::META,
				'value'             => $value,
				'label'             => __( 'Maximum quantity per order', 'optikit' ),
				'type'              => 'number',
				'placeholder'       => (string) max( 1, (int) $this->setting( 'max_quantity' ) ),
				'desc_tip'          => true,
				/* translators: %d: store-wide maximum quantity. */
				'description'       => sprintf( __( 'Leave empty to use the store-wide limit (%d). Enter 0 for no limit on this product.', 'optikit' ), max( 1, (int) $this->setting( 'max_quantity' ) ) ),
				'custom_attributes' => array(
					'min'  => '0',
					'max'  => '999999',
					'step' => '1',
					'dir'  => 'ltr',
				),
			)
		);
	}

	/**
	 * Saves the product's own limit (WooCommerce verified the product
	 * editor's nonce and the user's capability before this action).
	 *
	 * @param mixed $product Product being saved.
	 * @return void
	 */
	public function save_product_field( $product ): void {
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC_Admin_Meta_Boxes::save_meta_boxes() verified woocommerce_meta_nonce and edit_post.
		if ( ! isset( $_POST[ self::META ] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- See above.
		$raw = trim( sanitize_text_field( wp_unslash( $_POST[ self::META ] ) ) );
		$raw = \Optikit\I18n\Digits::to_latin( $raw );
		if ( 1 === preg_match( '/^\d{1,6}$/', $raw ) ) {
			$product->update_meta_data( self::META, (string) (int) $raw );
		} else {
			$product->delete_meta_data( self::META );
		}
	}
}
