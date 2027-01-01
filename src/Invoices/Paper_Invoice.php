<?php
/**
 * "Paper invoice request" checkbox of the invoices module (ADR-0059).
 *
 * @package Optikit
 */

namespace Optikit\Invoices;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A checkbox "I would like a paper invoice" at the classic and block
 * checkout. The request is stored on the order (`_optikit_paper_invoice` =
 * `yes`, through the order CRUD, HPOS-safe), shown on the admin order screen
 * and in order e-mails (with the buyer's national code or national ID when
 * the order has one) and included in the privacy exporter and eraser of the
 * buyer fields. The optional Iranian buyer fields can be tied to it
 * (`Buyer_Fields` "paper only" mode).
 */
final class Paper_Invoice {

	/**
	 * Order meta key.
	 */
	const META = '_optikit_paper_invoice';

	/**
	 * Field name of the classic checkout and id of the block checkout field.
	 */
	const FIELD = 'optikit_paper_invoice';

	/**
	 * Id of the block checkout field (Additional Checkout Fields API).
	 */
	const BLOCK_ID = 'optikit/paper-invoice';

	/**
	 * Translated checkbox label.
	 *
	 * @return string
	 */
	public static function label(): string {
		return __( 'I would like a paper invoice', 'optikit' );
	}

	/**
	 * Whether an order has a paper invoice request.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public static function requested( \WC_Order $order ): bool {
		return 'yes' === $order->get_meta( self::META );
	}

	/**
	 * Stores the request on an order (does not save it).
	 *
	 * @param \WC_Order $order     Order.
	 * @param bool      $requested Whether it is requested.
	 * @return void
	 */
	public static function store( \WC_Order $order, bool $requested ): void {
		if ( $requested ) {
			$order->update_meta_data( self::META, 'yes' );
		} else {
			$order->delete_meta_data( self::META );
		}
	}

	/**
	 * Whether the classic checkout posted the box ticked (WooCommerce
	 * verified its nonce before the validation and order hooks).
	 *
	 * @return bool
	 */
	public static function posted(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified woocommerce-process-checkout-nonce in WC_Checkout::process_checkout().
		return isset( $_POST[ self::FIELD ] ) && '' !== sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) );
	}

	/**
	 * Adds the checkout hooks.
	 *
	 * @return void
	 */
	public function register_checkout(): void {
		// Before the buyer fields (priority 10), which may depend on it.
		add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'classic_field' ), 5 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_classic' ), 10, 1 );
		add_action( 'woocommerce_init', array( $this, 'register_block_field' ), 5 );
		// Before the buyer fields (priority 10), which read the stored request.
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'save_block' ), 5, 2 );
	}

	/**
	 * Adds the display hooks (admin order screen, e-mails).
	 *
	 * @return void
	 */
	public function register_display(): void {
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'admin_display' ), 20, 1 );
		add_filter( 'woocommerce_email_order_meta_fields', array( $this, 'email_fields' ), 20, 3 );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Classic checkout
	 * ---------------------------------------------------------------------
	 */

	/**
	 * The checkbox after the billing form.
	 *
	 * @return void
	 */
	public function classic_field(): void {
		$checked = false;
		$vars    = function_exists( 'WC' ) ? get_object_vars( WC() ) : array();
		if ( isset( $vars['checkout'] ) && $vars['checkout'] instanceof \WC_Checkout ) {
			$checked = (bool) $vars['checkout']->get_value( self::FIELD );
		}
		// WooCommerce's checkbox markup without the "(optional)" suffix woocommerce_form_field() adds: a checkbox is optional by nature.
		echo '<div class="optikit-paper-invoice"><p class="form-row form-row-wide" id="' . esc_attr( self::FIELD ) . '_field"><span class="woocommerce-input-wrapper">';
		echo '<label class="checkbox"><input type="checkbox" class="input-checkbox" name="' . esc_attr( self::FIELD ) . '" id="' . esc_attr( self::FIELD ) . '" value="1"' . checked( $checked, true, false ) . '> ' . esc_html( self::label() ) . '</label>';
		echo '</span></p>';
		echo '</div>';
	}

	/**
	 * Classic checkout: stores the request on the new order.
	 *
	 * @param mixed $order Order being created.
	 * @return void
	 */
	public function save_classic( $order ): void {
		if ( $order instanceof \WC_Order ) {
			self::store( $order, self::posted() );
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * Block checkout
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Registers the checkbox with the Additional Checkout Fields API
	 * (location "order", shown under "Additional order information").
	 *
	 * @return void
	 */
	public function register_block_field(): void {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}
		woocommerce_register_additional_checkout_field(
			array(
				'id'                         => self::BLOCK_ID,
				'label'                      => self::label(),
				// A checkbox is optional by nature: no "(optional)" suffix.
				'optionalLabel'              => self::label(),
				'location'                   => 'order',
				'type'                       => 'checkbox',
				'required'                   => false,
				'show_in_order_confirmation' => false,
			)
		);
	}

	/**
	 * Block checkout, when the order is placed: moves WooCommerce's copy
	 * (`_wc_other/optikit/paper-invoice`) to the order's request.
	 *
	 * @param mixed $order   Order.
	 * @param mixed $request REST request.
	 * @return void
	 */
	public function save_block( $order, $request ): void {
		if ( ! $order instanceof \WC_Order || ! $request instanceof \WP_REST_Request || 'POST' !== $request->get_method() ) {
			return;
		}
		$key = '_wc_other/' . self::BLOCK_ID;
		if ( ! $order->meta_exists( $key ) ) {
			// Already moved (or the field was not sent): keep what is stored.
			return;
		}
		$value = $order->get_meta( $key );
		$order->delete_meta_data( $key );
		self::store( $order, true === $value || ( is_scalar( $value ) && wc_string_to_bool( (string) $value ) ) );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Display
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Admin order screen, under the billing address.
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public function admin_display( $order ): void {
		if ( ! $order instanceof \WC_Order || ! self::requested( $order ) ) {
			return;
		}
		echo '<p class="optikit-paper-invoice-request"><strong>' . esc_html__( 'Paper invoice:', 'optikit' ) . '</strong> ' . esc_html__( 'Requested by the customer', 'optikit' ) . '</p>';
	}

	/**
	 * Order e-mails: the request and, when given, the buyer's national code
	 * and the national ID of the company.
	 *
	 * @param mixed $fields        Fields (key => label/value).
	 * @param mixed $sent_to_admin Whether the e-mail goes to the store.
	 * @param mixed $order         Order.
	 * @return mixed
	 */
	public function email_fields( $fields, $sent_to_admin = false, $order = null ) {
		if ( ! is_array( $fields ) || ! $order instanceof \WC_Order || ! self::requested( $order ) ) {
			return $fields;
		}
		$fields['optikit_paper_invoice'] = array(
			'label' => __( 'Paper invoice', 'optikit' ),
			'value' => __( 'Requested', 'optikit' ),
		);
		$values                          = Buyer_Fields::values( $order );
		foreach ( array( 'national_code', 'national_id' ) as $field ) {
			if ( isset( $values[ $field ] ) ) {
				$fields[ 'optikit_' . $field ] = array(
					'label' => Buyer_Fields::label( $field ),
					'value' => $values[ $field ],
				);
			}
		}
		return $fields;
	}
}
