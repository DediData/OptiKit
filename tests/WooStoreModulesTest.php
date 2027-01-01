<?php
/**
 * WooCommerce store modules of 1.19.0 (ADR-0059): Price Label, Show Empty
 * Categories, Cart Quantity Limits and the paper invoice request of the
 * invoices module.
 *
 * Kept because the quantity limit is a store rule that must hold on every
 * path a customer can take (classic add to cart and cart update, the block
 * cart and checkout through the Store API, the final checkout check), with a
 * per-product override whose empty/0 semantics are easy to break; and because
 * the paper invoice request and the buyer fields tied to it end up on orders
 * (HPOS meta, e-mails, privacy export and erasure).
 *
 * Needs WooCommerce on the test site. The modules are booted directly with
 * explicit settings; their hooks are removed after each test.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Invoices\Buyer_Fields;
use Optikit\Invoices\Paper_Invoice;

final class WooStoreModulesTest extends Test_Case {

	/**
	 * Module instances booted by the test.
	 *
	 * @var array<int, object>
	 */
	private $booted = array();

	/**
	 * Objects to delete: list of [type, id].
	 *
	 * @var array<int, array{0: string, 1: int}>
	 */
	private $created = array();

	/**
	 * Cash on delivery settings before the test (the checkout tests turn it on).
	 *
	 * @var mixed
	 */
	private $cod;

	protected function setUp(): void {
		parent::setUp();
		$this->cod = get_option( 'woocommerce_cod_settings', null );
		if ( ! function_exists( 'wc_create_order' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active on the test site.' );
		}
		add_filter( 'woocommerce_store_api_disable_nonce_check', '__return_true' );
		wc_load_cart();
		WC()->cart->empty_cart();
		wc_clear_notices();
	}

	protected function tearDown(): void {
		global $wp_filter;
		foreach ( $this->booted as $module ) {
			foreach ( $wp_filter as $hook => $filter ) {
				foreach ( $filter->callbacks as $priority => $callbacks ) {
					foreach ( $callbacks as $callback ) {
						if ( is_array( $callback['function'] ) && $callback['function'][0] === $module ) {
							remove_filter( $hook, $callback['function'], $priority );
						}
					}
				}
			}
		}
		remove_filter( 'woocommerce_store_api_disable_nonce_check', '__return_true' );
		if ( null === $this->cod ) {
			delete_option( 'woocommerce_cod_settings' );
		} else {
			update_option( 'woocommerce_cod_settings', $this->cod );
		}
		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->empty_cart();
		}
		wc_clear_notices();
		$_POST = array();
		foreach ( array_reverse( $this->created ) as $item ) {
			list( $type, $id ) = $item;
			$object = 'order' === $type ? wc_get_order( $id ) : wc_get_product( $id );
			if ( $object ) {
				$object->delete( true );
			}
		}
		parent::tearDown();
	}

	/*
	 * Helpers.
	 */

	/**
	 * Boots a free module with the given settings (defaults for the rest).
	 *
	 * @param string               $id       Module id.
	 * @param array<string, mixed> $settings Settings.
	 * @return object
	 */
	private function boot( string $id, array $settings = array() ) {
		optikit()->registry()->load_catalogue();
		$meta = optikit()->registry()->get( $id );
		$this->assertIsArray( $meta, $id );
		$defaults = array();
		foreach ( (array) ( $meta['settings'] ?? array() ) as $key => $field ) {
			$defaults[ $key ] = $field['default'] ?? ( 'bool' === $field['type'] ? false : '' );
		}
		require_once $meta['file'];
		$class  = $meta['class'];
		$module = new $class( $meta, array_merge( $defaults, $settings ) );
		$module->boot();
		$this->booted[] = $module;
		return $module;
	}

	private function simple( string $price = '10', string $max = '' ): \WC_Product_Simple {
		$product = new \WC_Product_Simple();
		$product->set_name( 'Okq tea ' . wp_generate_password( 4, false ) );
		$product->set_regular_price( $price );
		if ( '' !== $max ) {
			$product->update_meta_data( '_optikit_max_quantity', $max );
		}
		$product->save();
		$this->created[] = array( 'product', $product->get_id() );
		return $product;
	}

	/**
	 * A variable product with two variations (red, blue).
	 *
	 * @return array{0: \WC_Product_Variable, 1: \WC_Product_Variation, 2: \WC_Product_Variation}
	 */
	private function variable(): array {
		$attribute = new \WC_Product_Attribute();
		$attribute->set_name( 'Colour' );
		$attribute->set_options( array( 'Red', 'Blue' ) );
		$attribute->set_visible( true );
		$attribute->set_variation( true );
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Okq shirt' );
		$parent->set_attributes( array( $attribute ) );
		$parent->save();
		$this->created[] = array( 'product', $parent->get_id() );
		$variations = array();
		foreach ( array( 'Red', 'Blue' ) as $colour ) {
			$variation = new \WC_Product_Variation();
			$variation->set_parent_id( $parent->get_id() );
			$variation->set_attributes( array( 'colour' => $colour ) );
			$variation->set_regular_price( '5' );
			$variation->save();
			$variations[] = $variation;
		}
		\WC_Product_Variable::sync( $parent->get_id() );
		return array( wc_get_product( $parent->get_id() ), $variations[0], $variations[1] );
	}

	private function store_api( string $method, string $route, array $params = array() ): \WP_REST_Response {
		$request = new \WP_REST_Request( $method, '/wc/store/v1/' . $route );
		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}
		$response = rest_do_request( $request );
		return $response instanceof \WP_REST_Response ? $response : rest_ensure_response( $response );
	}

	private function error_notices(): string {
		$notices = wc_get_notices( 'error' );
		wc_clear_notices();
		return implode( ' ', array_map( static function ( $n ) { return is_array( $n ) ? (string) $n['notice'] : (string) $n; }, $notices ) );
	}

	/*
	 * Price Label.
	 */

	public function test_price_label_default_text_escaping_empty_price_and_places(): void {
		$product = $this->simple( '12' );
		$module  = $this->boot( 'price-label' );
		$html    = $product->get_price_html();
		$this->assertStringStartsWith( '<span class="optikit-price-label">Price:</span> ', $html );
		$this->assertSame( 1, substr_count( $product->get_price_html(), 'optikit-price-label' ), 'added once' );

		$this->assertSame( '', $module->filter_price_html( '', $product ), 'empty price: no label' );
		$this->assertSame( '<span class="price"></span>', $module->filter_price_html( '<span class="price"></span>', $product ) );

		$custom = $this->boot( 'price-label', array( 'text' => '<b>Only</b> & now' ) );
		$this->assertStringStartsWith( '<span class="optikit-price-label">&lt;b&gt;Only&lt;/b&gt; &amp; now</span>', $custom->filter_price_html( '<bdi>1</bdi>', $product ) );

		// Outside a product page every price is a "list" price.
		$single = $this->boot( 'price-label', array( 'where' => 'single' ) );
		$this->assertSame( '<bdi>1</bdi>', $single->filter_price_html( '<bdi>1</bdi>', $product ) );
		$lists = $this->boot( 'price-label', array( 'where' => 'lists' ) );
		$this->assertStringContainsString( 'optikit-price-label', $lists->filter_price_html( '<bdi>1</bdi>', $product ) );

		// On the product's own page: single yes, lists no; a related product there is a list price.
		$other = $this->simple( '3' );
		$this->go_to_product( $product );
		$this->assertStringContainsString( 'optikit-price-label', $single->filter_price_html( '<bdi>1</bdi>', $product ) );
		$this->assertSame( '<bdi>1</bdi>', $lists->filter_price_html( '<bdi>1</bdi>', $product ) );
		$this->assertSame( '<bdi>1</bdi>', $single->filter_price_html( '<bdi>1</bdi>', $other ) );
		$this->assertStringContainsString( 'optikit-price-label', $lists->filter_price_html( '<bdi>1</bdi>', $other ) );
		$GLOBALS['wp_query'] = $GLOBALS['wp_the_query']; // phpcs:ignore
	}

	private function go_to_product( \WC_Product $product ): void {
		$query = new \WP_Query(
			array(
				'post_type' => 'product',
				'p'         => $product->get_id(),
			)
		);
		$query->is_singular    = true;
		$query->is_single      = true;
		$query->queried_object = get_post( $product->get_id() );
		$query->queried_object_id = $product->get_id();
		$GLOBALS['wp_query'] = $query; // phpcs:ignore
		$this->assertTrue( is_product() );
	}

	/*
	 * Show Empty Categories.
	 */

	public function test_show_empty_categories_filter(): void {
		$this->boot( 'show-empty-categories' );
		$this->assertFalse( (bool) apply_filters( 'woocommerce_product_subcategories_hide_empty', true ) );
		remove_filter( 'woocommerce_product_subcategories_hide_empty', '__return_false' );
	}

	/*
	 * Cart Quantity Limits.
	 */

	public function test_classic_add_update_and_input_limits(): void {
		$product = $this->simple();
		$module  = $this->boot( 'cart-quantity-limits', array( 'max_quantity' => 5 ) );

		$this->assertNotFalse( WC()->cart->add_to_cart( $product->get_id(), 3 ) );
		// Through the classic filter, as the add-to-cart form handler calls it.
		$this->assertFalse( apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), 3 ) );
		$this->assertStringContainsString( 'at most 5', $this->error_notices() );
		$this->assertTrue( apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), 2 ) );

		$key  = WC()->cart->find_product_in_cart( WC()->cart->generate_cart_id( $product->get_id() ) );
		$item = WC()->cart->get_cart_item( $key );
		$this->assertFalse( apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, 6 ) );
		$this->assertStringContainsString( 'at most 5', $this->error_notices() );
		$this->assertTrue( apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, 5 ) );

		$args = wc_get_quantity_input_args( array(), $product );
		$this->assertSame( 5, (int) $args['max_value'] );
		$args = wc_get_quantity_input_args( array( 'input_name' => 'cart[' . $key . '][qty]' ), $product );
		$this->assertSame( 5, (int) $args['max_value'], 'a cart row may use the whole limit' );

		// Final check: a cart that got above the limit some other way.
		WC()->cart->set_quantity( $key, 7, false );
		do_action( 'woocommerce_check_cart_items' );
		$this->assertStringContainsString( 'your cart has 7', $this->error_notices() );
		$this->assertInstanceOf( \Optikit\Modules\Cart_Quantity_Limits::class, $module );
	}

	public function test_per_product_override_empty_zero_and_number(): void {
		$module = $this->boot( 'cart-quantity-limits', array( 'max_quantity' => 4 ) );
		$this->assertSame( 4, $module->limit_for( $this->simple() ), 'no meta: store-wide' );
		$this->assertSame( 4, $module->limit_for( $this->simple( '10', '' ) ), 'empty: store-wide' );
		$this->assertSame( 0, $module->limit_for( $this->simple( '10', '0' ) ), '0: no limit' );
		$this->assertSame( 20, $module->limit_for( $this->simple( '10', '20' ) ), 'own limit' );
		$this->assertSame( 4, $module->limit_for( $this->simple( '10', 'abc' ) ), 'junk: store-wide' );

		$big = $this->simple( '10', '20' );
		$this->assertTrue( apply_filters( 'woocommerce_add_to_cart_validation', true, $big->get_id(), 15 ) );
		$free = $this->simple( '10', '0' );
		$this->assertTrue( apply_filters( 'woocommerce_add_to_cart_validation', true, $free->get_id(), 500 ) );

		$off = $this->boot( 'cart-quantity-limits', array( 'max_quantity' => 4, 'per_product' => false ) );
		$this->assertSame( 4, $off->limit_for( $big ), 'per-product off: meta ignored' );

		// Saving from the product editor: empty deletes, digits (also Persian) are kept, junk deletes.
		$product = $this->simple();
		foreach ( array( '7' => '7', '۹' => '9', '0' => '0', '' => '', 'x' => '' ) as $typed => $stored ) {
			$_POST['_optikit_max_quantity'] = (string) $typed;
			$module->save_product_field( $product );
			$product->save();
			$this->assertSame( $stored, \Optikit\Modules\Cart_Quantity_Limits::own_limit( wc_get_product( $product->get_id() ) ), 'typed ' . $typed );
		}
	}

	public function test_variations_counted_together_or_separately(): void {
		list( $parent, $red, $blue ) = $this->variable();
		$this->boot( 'cart-quantity-limits', array( 'max_quantity' => 5 ) );
		WC()->cart->add_to_cart( $parent->get_id(), 4, $red->get_id(), array( 'attribute_colour' => 'Red' ) );
		$this->assertFalse( apply_filters( 'woocommerce_add_to_cart_validation', true, $parent->get_id(), 2, $blue->get_id() ), 'together: 4 red + 2 blue > 5' );
		$this->assertStringContainsString( 'Okq shirt', $this->error_notices(), 'the message names the product' );
		$this->assertTrue( apply_filters( 'woocommerce_add_to_cart_validation', true, $parent->get_id(), 1, $blue->get_id() ) );

		foreach ( $this->booted as $module ) {
			remove_filter( 'woocommerce_add_to_cart_validation', array( $module, 'validate_add' ), 20 );
		}
		$this->boot( 'cart-quantity-limits', array( 'max_quantity' => 5, 'count_by' => 'variation' ) );
		$this->assertTrue( apply_filters( 'woocommerce_add_to_cart_validation', true, $parent->get_id(), 5, $blue->get_id() ), 'separately: 5 blue is fine' );
		$this->assertFalse( apply_filters( 'woocommerce_add_to_cart_validation', true, $parent->get_id(), 2, $red->get_id() ), 'separately: 4 + 2 red > 5' );
		wc_clear_notices();
	}

	public function test_store_api_add_update_and_checkout_are_limited(): void {
		$product = $this->simple();
		$this->boot( 'cart-quantity-limits', array( 'max_quantity' => 5 ) );

		$response = $this->store_api( 'POST', 'cart/add-item', array( 'id' => $product->get_id(), 'quantity' => 6 ) );
		$this->assertSame( 400, $response->get_status(), 'block add to cart above the limit' );
		$this->assertStringContainsString( 'at most 5', (string) $response->get_data()['message'] );

		$response = $this->store_api( 'POST', 'cart/add-item', array( 'id' => $product->get_id(), 'quantity' => 3 ) );
		$this->assertSame( 201, $response->get_status() );
		$item = $response->get_data()['items'][0];
		$this->assertSame( 5, (int) $item['quantity_limits']->maximum, 'Store API maximum of the cart item' );

		$response = $this->store_api( 'POST', 'cart/add-item', array( 'id' => $product->get_id(), 'quantity' => 3 ) );
		$this->assertSame( 400, $response->get_status(), '3 in the cart + 3 > 5' );

		$response = $this->store_api( 'POST', 'cart/update-item', array( 'key' => $item['key'], 'quantity' => 9 ) );
		$this->assertSame( 400, $response->get_status(), 'block cart quantity update above the limit' );
		$response = $this->store_api( 'POST', 'cart/update-item', array( 'key' => $item['key'], 'quantity' => 5 ) );
		$this->assertSame( 200, $response->get_status() );

		// Block checkout with a cart above the limit (changed behind the Store API's back).
		WC()->cart->set_quantity( $item['key'], 8, true );
		$this->enable_cod();
		// The Store API normalizes cart quantities to our maximum when it loads the cart, so the order gets 5.
		$response = $this->store_api( 'POST', 'checkout', $this->checkout_params() );
		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->created[] = array( 'order', (int) $response->get_data()['order_id'] );
		$order           = wc_get_order( (int) $response->get_data()['order_id'] );
		$this->assertSame( 5, (int) array_sum( array_map( static function ( $line ) { return $line->get_quantity(); }, $order->get_items() ) ), 'block checkout never orders more than the limit' );
	}

	public function test_store_api_cart_check_reports_a_cart_above_the_limit(): void {
		$product = $this->simple();
		$this->assertSame( 201, $this->store_api( 'POST', 'cart/add-item', array( 'id' => $product->get_id(), 'quantity' => 8 ) )->get_status() );
		$this->boot( 'cart-quantity-limits', array( 'max_quantity' => 5 ) );
		// Without normalization (as when another plugin raises the Store API maximum), the final check still refuses.
		add_filter( 'woocommerce_store_api_product_quantity_maximum', array( $this, 'no_maximum' ), 99 );
		try {
			$controller = new \Automattic\WooCommerce\StoreApi\Utilities\CartController();
			$controller->validate_cart();
			$this->fail( 'the cart above the limit was accepted' );
		} catch ( \Automattic\WooCommerce\StoreApi\Exceptions\InvalidCartException $e ) {
			$this->assertStringContainsString( 'your cart has 8', implode( ' ', $e->getError()->get_error_messages() ) );
		} finally {
			remove_filter( 'woocommerce_store_api_product_quantity_maximum', array( $this, 'no_maximum' ), 99 );
		}
	}

	/**
	 * Filter callback: no Store API maximum.
	 *
	 * @return int
	 */
	public function no_maximum(): int {
		return 9999;
	}

	public function test_store_api_per_product_override_and_variation_room(): void {
		$product = $this->simple( '10', '2' );
		list( $parent, $red, $blue ) = $this->variable();
		$this->boot( 'cart-quantity-limits', array( 'max_quantity' => 5 ) );

		$this->assertSame( 400, $this->store_api( 'POST', 'cart/add-item', array( 'id' => $product->get_id(), 'quantity' => 3 ) )->get_status(), 'own limit 2' );
		$this->assertSame( 201, $this->store_api( 'POST', 'cart/add-item', array( 'id' => $product->get_id(), 'quantity' => 2 ) )->get_status() );

		$response = $this->store_api(
			'POST',
			'cart/add-item',
			array(
				'id'        => $red->get_id(),
				'quantity'  => 4,
				'variation' => array( array( 'attribute' => 'Colour', 'value' => 'Red' ) ),
			)
		);
		$this->assertSame( 201, $response->get_status() );
		$response = $this->store_api(
			'POST',
			'cart/add-item',
			array(
				'id'        => $blue->get_id(),
				'quantity'  => 1,
				'variation' => array( array( 'attribute' => 'Colour', 'value' => 'Blue' ) ),
			)
		);
		$this->assertSame( 201, $response->get_status() );
		foreach ( $response->get_data()['items'] as $item ) {
			if ( (int) $item['id'] === $red->get_id() ) {
				$this->assertSame( 4, (int) $item['quantity_limits']->maximum, 'red may go up to 5 - 1 blue' );
			}
		}
	}

	private function enable_cod(): void {
		update_option( 'woocommerce_cod_settings', array( 'enabled' => 'yes' ) );
		WC()->payment_gateways()->init();
	}

	private function checkout_params( array $extra = array() ): array {
		return array_merge(
			array(
				'billing_address'  => array(
					'first_name' => 'Ada',
					'last_name'  => 'Lovelace',
					'address_1'  => '1 Market St',
					'city'       => 'San Francisco',
					'state'      => 'CA',
					'postcode'   => '94103',
					'country'    => 'US',
					'email'      => 'okq-checkout@example.com',
					'phone'      => '5555555555',
				),
				'shipping_address' => array(
					'first_name' => 'Ada',
					'last_name'  => 'Lovelace',
					'address_1'  => '1 Market St',
					'city'       => 'San Francisco',
					'state'      => 'CA',
					'postcode'   => '94103',
					'country'    => 'US',
				),
				'payment_method'   => 'cod',
			),
			$extra
		);
	}

	/*
	 * Paper invoice request (invoices module).
	 */

	private function new_order(): \WC_Order {
		$order = wc_create_order();
		$this->created[] = array( 'order', $order->get_id() );
		$order->set_billing_email( 'okq-paper@example.com' );
		$order->set_billing_country( 'IR' );
		$order->save();
		return $order;
	}

	public function test_classic_checkout_paper_invoice_save_and_buyer_fields_tied_to_it(): void {
		$paper  = new Paper_Invoice();
		$fields = new Buyer_Fields( false, true, true );
		$paper->register_checkout();
		$fields->register_checkout();
		$data = array(
			'billing_country' => 'IR',
			'billing_company' => '',
		);
		try {
			// Box not ticked: buyer fields are ignored (hidden), nothing stored.
			$_POST  = array( 'optikit_invoice_national_code' => '123' );
			$errors = new \WP_Error();
			do_action( 'woocommerce_after_checkout_validation', $data, $errors );
			$this->assertFalse( $errors->has_errors(), 'hidden fields are not validated' );
			$order = $this->new_order();
			do_action( 'woocommerce_checkout_create_order', $order, $data );
			$order->save();
			$this->assertFalse( Paper_Invoice::requested( $order ) );
			$this->assertSame( array(), Buyer_Fields::values( $order ) );

			// Ticked without a national code: required.
			$_POST  = array( 'optikit_paper_invoice' => '1' );
			$errors = new \WP_Error();
			do_action( 'woocommerce_after_checkout_validation', $data, $errors );
			$this->assertStringContainsString( 'national code', implode( ' ', $errors->get_error_messages() ) );

			// Ticked with an invalid code: checksum error.
			$_POST  = array(
				'optikit_paper_invoice'         => '1',
				'optikit_invoice_national_code' => '0499370898',
			);
			$errors = new \WP_Error();
			do_action( 'woocommerce_after_checkout_validation', $data, $errors );
			$this->assertStringContainsString( 'not valid', implode( ' ', $errors->get_error_messages() ) );

			// Company: the national ID is required instead.
			$errors = new \WP_Error();
			$_POST  = array( 'optikit_paper_invoice' => '1' );
			do_action( 'woocommerce_after_checkout_validation', array_merge( $data, array( 'billing_company' => 'Optic Co' ) ), $errors );
			$this->assertStringContainsString( 'national ID', implode( ' ', $errors->get_error_messages() ) );

			// Valid: stored on the order through the CRUD (HPOS table).
			$_POST  = array(
				'optikit_paper_invoice'         => '1',
				'optikit_invoice_national_code' => '۰۴۹۹۳۷۰۸۹۹',
			);
			$errors = new \WP_Error();
			do_action( 'woocommerce_after_checkout_validation', $data, $errors );
			$this->assertFalse( $errors->has_errors() );
			$order = $this->new_order();
			do_action( 'woocommerce_checkout_create_order', $order, $data );
			$order->save();
			$order = wc_get_order( $order->get_id() );
			$this->assertTrue( Paper_Invoice::requested( $order ) );
			$this->assertSame( array( 'national_code' => '0499370899' ), Buyer_Fields::values( $order ) );
		} finally {
			remove_action( 'woocommerce_after_checkout_billing_form', array( $paper, 'classic_field' ), 5 );
			remove_action( 'woocommerce_checkout_create_order', array( $paper, 'save_classic' ), 10 );
			remove_action( 'woocommerce_init', array( $paper, 'register_block_field' ), 5 );
			remove_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $paper, 'save_block' ), 5 );
			remove_action( 'woocommerce_after_checkout_billing_form', array( $fields, 'classic_fields' ) );
			remove_action( 'woocommerce_after_checkout_validation', array( $fields, 'validate_classic' ), 10 );
			remove_action( 'woocommerce_checkout_create_order', array( $fields, 'save_classic' ), 10 );
			remove_action( 'woocommerce_init', array( $fields, 'register_block_fields' ) );
			remove_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $fields, 'save_block' ), 10 );
		}
	}

	public function test_classic_checkbox_markup_and_buyer_fields_hidden_until_ticked(): void {
		$paper  = new Paper_Invoice();
		$fields = new Buyer_Fields( false, true, false );
		ob_start();
		$paper->classic_field();
		$fields->classic_fields();
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( 'name="optikit_paper_invoice"', $html );
		$this->assertStringContainsString( 'I would like a paper invoice', $html );
		$this->assertMatchesRegularExpression( '/id="optikit-invoice-buyer"[^>]* hidden data-paper-only="1"/', $html );
	}

	public function test_block_rules_hide_buyer_fields_until_paper_invoice_is_ticked(): void {
		if ( ! class_exists( '\\Automattic\\WooCommerce\\Blocks\\Domain\\Services\\CheckoutFieldsSchema\\Validation' ) ) {
			$this->markTestSkipped( 'This WooCommerce has no checkout field rules.' );
		}
		$fields = new Buyer_Fields( false, true, true );
		$check  = static function ( array $rule, string $country, string $company, $paper ): bool {
			$checkout = array( 'additional_fields' => null === $paper ? array() : array( Paper_Invoice::BLOCK_ID => $paper ) );
			$document = new \Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFieldsSchema\DocumentObject(
				array(
					'customer' => array(
						'billing_address' => array(
							'country' => $country,
							'company' => $company,
						),
					),
					'checkout' => $checkout,
				)
			);
			return true === \Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFieldsSchema\Validation::validate_document_object( $document, $rule );
		};
		$code = $fields->block_rules( 'national_code' );
		$id   = $fields->block_rules( 'national_id' );
		$this->assertTrue( $check( $code['hidden'], 'IR', '', null ), 'hidden: box missing' );
		$this->assertTrue( $check( $code['hidden'], 'IR', '', false ), 'hidden: box not ticked' );
		$this->assertTrue( $check( $code['hidden'], 'US', '', true ), 'hidden: not Iran' );
		$this->assertFalse( $check( $code['hidden'], 'IR', '', true ), 'shown: Iran and ticked' );
		$this->assertTrue( $check( $code['required'], 'IR', '', true ), 'national code required for a person' );
		$this->assertFalse( $check( $code['required'], 'IR', 'Optic Co', true ), 'not for a company' );
		$this->assertFalse( $check( $code['required'], 'IR', '', false ), 'not without the box' );
		$this->assertTrue( $check( $id['required'], 'IR', 'Optic Co', true ), 'national ID required for a company' );
		$this->assertFalse( $check( $id['required'], 'IR', '', true ) );
		$this->assertArrayNotHasKey( 'required', $fields->block_rules( 'economic_code' ) );
		$plain = ( new Buyer_Fields( false ) )->block_rules( 'national_code' );
		$this->assertFalse( $check( $plain['hidden'], 'IR', '', null ), 'without paper-only: shown for Iran' );
	}

	public function test_paper_invoice_admin_email_and_privacy(): void {
		$order = $this->new_order();
		Paper_Invoice::store( $order, true );
		$order->update_meta_data( Buyer_Fields::META['national_code'], '0499370899' );
		$order->save();
		$paper = new Paper_Invoice();

		ob_start();
		$paper->admin_display( $order );
		$this->assertStringContainsString( 'Requested by the customer', (string) ob_get_clean() );

		$fields = $paper->email_fields( array(), true, $order );
		$this->assertSame( 'Requested', $fields['optikit_paper_invoice']['value'] );
		$this->assertSame( '0499370899', $fields['optikit_national_code']['value'] );
		$this->assertSame( array(), $paper->email_fields( array(), true, $this->new_order() ), 'no request: nothing added' );

		$export = Buyer_Fields::export( 'okq-paper@example.com', 1 );
		$flat   = wp_json_encode( $export['data'] );
		$this->assertStringContainsString( 'Paper invoice', (string) $flat );
		$erase = Buyer_Fields::erase( 'okq-paper@example.com', 1 );
		$this->assertTrue( $erase['items_removed'] );
		$order = wc_get_order( $order->get_id() );
		$this->assertFalse( Paper_Invoice::requested( $order ) );
		$this->assertSame( array(), Buyer_Fields::values( $order ) );
	}

	public function test_block_checkout_saves_the_paper_invoice_request(): void {
		$product = $this->simple();
		$module  = $this->boot( 'invoices', array( 'paper_invoice' => true ) );
		// The module registers the block field on woocommerce_init, which already ran.
		foreach ( $GLOBALS['wp_filter']['woocommerce_init']->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof Paper_Invoice ) {
					call_user_func( $callback['function'] );
					$this->booted[] = $callback['function'][0];
				}
			}
		}
		$this->enable_cod();
		$this->assertSame( 201, $this->store_api( 'POST', 'cart/add-item', array( 'id' => $product->get_id(), 'quantity' => 1 ) )->get_status() );
		$response = $this->store_api( 'POST', 'checkout', $this->checkout_params( array( 'additional_fields' => array( Paper_Invoice::BLOCK_ID => true ) ) ) );
		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$order_id = (int) $response->get_data()['order_id'];
		$this->created[] = array( 'order', $order_id );
		$order = wc_get_order( $order_id );
		$this->assertTrue( Paper_Invoice::requested( $order ) );
		$this->assertSame( '', $order->get_meta( '_wc_other/' . Paper_Invoice::BLOCK_ID ), 'WooCommerce copy moved' );
		$this->assertNotNull( $module );
	}
}
