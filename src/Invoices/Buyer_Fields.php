<?php
/**
 * Optional Iranian buyer identity fields of the invoices module (ADR-0057).
 *
 * @package Optikit
 */

namespace Optikit\Invoices;

use Optikit\I18n\Iran_Id;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * National code, national ID of a legal entity, economic code and
 * registration number: asked at the classic and block checkout while the
 * billing country is Iran, stored on the order (`_billing_optikit_*`, shown
 * and editable with the billing address on the order screen), included in
 * the privacy exporter and eraser.
 */
final class Buyer_Fields {

	/**
	 * Field => order meta key.
	 */
	const META = array(
		'national_code' => '_billing_optikit_national_code',
		'national_id'   => '_billing_optikit_national_id',
		'economic_code' => '_billing_optikit_economic_code',
		'registration'  => '_billing_optikit_registration_number',
	);

	/**
	 * Country the fields are asked for.
	 */
	const COUNTRY = 'IR';

	/**
	 * Whether the national ID is required when a company name is given.
	 *
	 * @var bool
	 */
	private $company_required;

	/**
	 * Values validated at the classic checkout, waiting for the order.
	 *
	 * @var array<string, string>|null
	 */
	private $pending = null;

	/**
	 * Creates the fields.
	 *
	 * @param bool $company_required Whether the national ID is required for companies.
	 */
	public function __construct( bool $company_required ) {
		$this->company_required = $company_required;
	}

	/**
	 * Adds the checkout hooks.
	 *
	 * @return void
	 */
	public function register_checkout(): void {
		add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'classic_fields' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_classic' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_classic' ), 10, 1 );
		add_action( 'woocommerce_init', array( $this, 'register_block_fields' ) );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'save_block' ), 10, 2 );
	}

	/**
	 * Translated label of a field.
	 *
	 * @param string $field Field.
	 * @return string
	 */
	public static function label( string $field ): string {
		switch ( $field ) {
			case 'national_code':
				return __( 'National code', 'optikit' );
			case 'national_id':
				return __( 'National ID (companies)', 'optikit' );
			case 'economic_code':
				return __( 'Economic code', 'optikit' );
			default:
				return __( 'Registration number', 'optikit' );
		}
	}

	/**
	 * Normalized value: Latin digits without spaces or dashes (registration
	 * numbers keep letters and slashes).
	 *
	 * @param string $field Field.
	 * @param mixed  $value Typed value.
	 * @return string
	 */
	public static function normalize( string $field, $value ): string {
		$value = is_scalar( $value ) ? trim( sanitize_text_field( (string) $value ) ) : '';
		if ( 'registration' === $field ) {
			return substr( \Optikit\I18n\Digits::to_latin( $value ), 0, 30 );
		}
		return substr( Iran_Id::compact( $value ), 0, 20 );
	}

	/**
	 * Error message for a normalized value ('' when valid or empty).
	 *
	 * @param string $field Field.
	 * @param string $value Normalized value.
	 * @return string
	 */
	public static function error( string $field, string $value ): string {
		if ( '' === $value ) {
			return '';
		}
		switch ( $field ) {
			case 'national_code':
				return Iran_Id::is_valid_national_code( $value ) ? '' : __( 'The national code is not valid. Enter the 10 digits of your national card.', 'optikit' );
			case 'national_id':
				return Iran_Id::is_valid_legal_id( $value ) ? '' : __( 'The national ID is not valid. Enter the 11-digit national ID of the company.', 'optikit' );
			case 'economic_code':
				return Iran_Id::is_valid_economic_code( $value ) ? '' : __( 'The economic code must have 10 to 14 digits.', 'optikit' );
			default:
				return 1 === preg_match( '/^[\p{L}\p{N} \/-]{1,30}$/u', $value ) ? '' : __( 'The registration number may contain letters, digits, spaces, dashes and slashes only.', 'optikit' );
		}
	}

	/**
	 * Validates a set of values for an order with this billing country and
	 * company.
	 *
	 * @param array<string, string> $values  Normalized values (field => value).
	 * @param string                $country Billing country.
	 * @param string                $company Billing company.
	 * @return array<string, string> Field => error message.
	 */
	public function errors( array $values, string $country, string $company ): array {
		$errors = array();
		if ( self::COUNTRY !== $country ) {
			return $errors;
		}
		foreach ( array_keys( self::META ) as $field ) {
			$message = self::error( $field, isset( $values[ $field ] ) ? $values[ $field ] : '' );
			if ( '' !== $message ) {
				$errors[ $field ] = $message;
			}
		}
		if ( $this->company_required && '' !== trim( $company ) && ! isset( $errors['national_id'] ) && '' === ( isset( $values['national_id'] ) ? $values['national_id'] : '' ) ) {
			$errors['national_id'] = __( 'Enter the national ID of the company.', 'optikit' );
		}
		return $errors;
	}

	/**
	 * Values stored on an order (field => value, empty values left out).
	 *
	 * @param \WC_Order $order Order.
	 * @return array<string, string>
	 */
	public static function values( \WC_Order $order ): array {
		$values = array();
		foreach ( self::META as $field => $key ) {
			$value = $order->get_meta( $key );
			if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
				$values[ $field ] = trim( (string) $value );
			}
		}
		return $values;
	}

	/**
	 * Stores values on an order (does not save it).
	 *
	 * @param \WC_Order             $order  Order.
	 * @param array<string, string> $values Values.
	 * @return void
	 */
	private static function store( \WC_Order $order, array $values ): void {
		foreach ( self::META as $field => $key ) {
			$value = isset( $values[ $field ] ) ? $values[ $field ] : '';
			if ( '' === $value ) {
				$order->delete_meta_data( $key );
			} else {
				$order->update_meta_data( $key, $value );
			}
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * Classic checkout
	 * ---------------------------------------------------------------------
	 */

	/**
	 * The fields after the billing form; hidden while another billing
	 * country is chosen.
	 *
	 * @return void
	 */
	public function classic_fields(): void {
		$country = '';
		$vars    = function_exists( 'WC' ) ? get_object_vars( WC() ) : array();
		if ( isset( $vars['customer'] ) && $vars['customer'] instanceof \WC_Customer ) {
			$country = (string) $vars['customer']->get_billing_country();
		}
		$hidden = '' !== $country && self::COUNTRY !== $country;
		echo '<div id="optikit-invoice-buyer" class="optikit-invoice-buyer"' . ( $hidden ? ' hidden' : '' ) . '>';
		echo '<h3>' . esc_html__( 'Invoice details', 'optikit' ) . '</h3>';
		foreach ( array_keys( self::META ) as $field ) {
			$latin = 'registration' !== $field;
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- woocommerce_form_field() escapes its output.
			echo woocommerce_form_field(
				'optikit_invoice_' . $field,
				array(
					'type'              => 'text',
					'label'             => self::label( $field ),
					'required'          => false,
					'class'             => array( 'form-row-wide' ),
					'custom_attributes' => array(
						'dir'       => 'ltr',
						'maxlength' => '30',
						'inputmode' => $latin ? 'numeric' : 'text',
					),
					'autocomplete'      => 'off',
					'return'            => true,
				),
				''
			);
		}
		echo '</div>';
		wp_register_script( 'optikit-invoices-checkout', false, array(), OPTIKIT_VERSION, true );
		wp_enqueue_script( 'optikit-invoices-checkout' );
		wp_add_inline_script(
			'optikit-invoices-checkout',
			"(function(){var w=document.getElementById('optikit-invoice-buyer'),s=document.getElementById('billing_country');if(!w||!s){return;}function t(){w.hidden=s.value!=='IR';}s.addEventListener('change',t);if(window.jQuery){window.jQuery(s).on('change',t);}t();})();"
		);
	}

	/**
	 * Values posted by the classic checkout (WooCommerce verified its nonce
	 * before the validation hook).
	 *
	 * @return array<string, string>
	 */
	private static function posted(): array {
		$values = array();
		foreach ( array_keys( self::META ) as $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified woocommerce-process-checkout-nonce in WC_Checkout::process_checkout().
			$raw              = isset( $_POST[ 'optikit_invoice_' . $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'optikit_invoice_' . $field ] ) ) : '';
			$values[ $field ] = self::normalize( $field, $raw );
		}
		return $values;
	}

	/**
	 * Classic checkout validation.
	 *
	 * @param mixed $data   Posted checkout data.
	 * @param mixed $errors Errors (WP_Error).
	 * @return void
	 */
	public function validate_classic( $data, $errors ): void {
		$this->pending = null;
		if ( ! $errors instanceof \WP_Error || ! is_array( $data ) ) {
			return;
		}
		$country = isset( $data['billing_country'] ) ? (string) $data['billing_country'] : '';
		if ( self::COUNTRY !== $country ) {
			return;
		}
		$values = self::posted();
		$found  = $this->errors( $values, $country, isset( $data['billing_company'] ) ? (string) $data['billing_company'] : '' );
		foreach ( $found as $field => $message ) {
			$errors->add( 'validation', $message, array( 'id' => 'optikit_invoice_' . $field ) );
		}
		if ( array() === $found ) {
			$this->pending = $values;
		}
	}

	/**
	 * Classic checkout: adds the validated values to the new order.
	 *
	 * @param mixed $order Order being created.
	 * @return void
	 */
	public function save_classic( $order ): void {
		if ( null !== $this->pending && $order instanceof \WC_Order ) {
			self::store( $order, $this->pending );
		}
		$this->pending = null;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Block checkout
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Block field id.
	 *
	 * @param string $field Field.
	 * @return string
	 */
	public static function block_id( string $field ): string {
		return 'optikit/invoice-' . str_replace( '_', '-', $field );
	}

	/**
	 * Whether this WooCommerce supports conditional additional fields.
	 *
	 * @return bool
	 */
	private static function rules_supported(): bool {
		// @phpstan-ignore function.alreadyNarrowedType (the stubs are newer than the oldest supported WooCommerce)
		return method_exists( 'Automattic\\WooCommerce\\Blocks\\Domain\\Services\\CheckoutFields', 'is_conditional_field' );
	}

	/**
	 * Registers the fields with the Additional Checkout Fields API (location
	 * "order"), hidden unless the billing country is Iran and, with "required
	 * for companies", the national ID required when a company is given.
	 *
	 * @return void
	 */
	public function register_block_fields(): void {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}
		$rules = self::rules_supported();
		foreach ( array_keys( self::META ) as $field ) {
			$label = self::label( $field );
			$args  = array(
				'id'                         => self::block_id( $field ),
				'label'                      => $label,
				/* translators: %s: field label. */
				'optionalLabel'              => sprintf( __( '%s (optional)', 'optikit' ), $label ),
				'location'                   => 'order',
				'type'                       => 'text',
				'required'                   => false,
				'attributes'                 => array(
					'autocomplete' => 'off',
					'maxLength'    => 30,
					'data-optikit' => 'invoice-' . $field,
				),
				'show_in_order_confirmation' => false,
				'sanitize_callback'          => static function ( $value ) use ( $field ) {
					return self::normalize( $field, $value );
				},
				'validate_callback'          => static function ( $value ) use ( $field ) {
					$message = self::error( $field, self::normalize( $field, $value ) );
					return '' === $message ? true : new \WP_Error( 'optikit_invoice_' . $field, $message );
				},
			);
			if ( $rules ) {
				$args['hidden'] = array(
					'customer' => array(
						'properties' => array(
							'billing_address' => array(
								'properties' => array(
									'country' => array( 'not' => array( 'const' => self::COUNTRY ) ),
								),
							),
						),
					),
				);
				if ( 'national_id' === $field && $this->company_required ) {
					$args['required'] = array(
						'customer' => array(
							'properties' => array(
								'billing_address' => array(
									'properties' => array(
										'country' => array( 'const' => self::COUNTRY ),
										'company' => array(
											'type'    => 'string',
											'pattern' => '\\S',
										),
									),
									'required'   => array( 'country', 'company' ),
								),
							),
						),
					);
				}
			}
			woocommerce_register_additional_checkout_field( $args );
		}
	}

	/**
	 * Block checkout, when the order is placed: moves WooCommerce's copies
	 * (`_wc_other/…`) to the order's buyer fields (only for Iran) and enforces
	 * "required for companies" on WooCommerce versions without field rules.
	 *
	 * @param mixed $order   Order.
	 * @param mixed $request REST request.
	 * @return void
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException When the national ID of a company is missing.
	 */
	public function save_block( $order, $request ): void {
		if ( ! $order instanceof \WC_Order || ! $request instanceof \WP_REST_Request || 'POST' !== $request->get_method() ) {
			return;
		}
		$values = array();
		foreach ( array_keys( self::META ) as $field ) {
			$key              = '_wc_other/' . self::block_id( $field );
			$values[ $field ] = self::normalize( $field, $order->get_meta( $key ) );
			$order->delete_meta_data( $key );
		}
		$country = (string) $order->get_billing_country();
		if ( self::COUNTRY !== $country ) {
			return;
		}
		$errors = $this->errors( $values, $country, (string) $order->get_billing_company() );
		if ( array() !== $errors ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'optikit_invoice_buyer_fields', esc_html( implode( ' ', $errors ) ), 400 );
		}
		self::store( $order, $values );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Admin order screen
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Adds the fields to the billing address of the order screen (shown when
	 * filled, editable). WooCommerce reads and saves `_billing_<key>` meta.
	 *
	 * @param mixed $fields Billing fields.
	 * @return mixed
	 */
	public static function admin_fields( $fields ) {
		if ( ! is_array( $fields ) ) {
			return $fields;
		}
		foreach ( array_keys( self::META ) as $field ) {
			$fields[ 'optikit_' . ( 'registration' === $field ? 'registration_number' : $field ) ] = array(
				'label' => self::label( $field ),
				'show'  => true,
				'class' => 'optikit-invoice-buyer-field',
			);
		}
		return $fields;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Privacy
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Orders of an e-mail address (billing e-mail or the account's orders), one page.
	 *
	 * @param string $email E-mail address.
	 * @param int    $page  Page (1-based).
	 * @return array<int, \WC_Order>
	 */
	private static function orders_of( string $email, int $page ): array {
		$args = array(
			'limit'    => 20,
			'page'     => max( 1, $page ),
			'orderby'  => 'ID',
			'order'    => 'ASC',
			'type'     => 'shop_order',
			'customer' => array( $email ),
		);
		$user = get_user_by( 'email', $email );
		if ( $user instanceof \WP_User ) {
			$args['customer'] = array( $email, (int) $user->ID );
		}
		/**
		 * Orders (refunds are not queried, but stay defensive).
		 *
		 * @var mixed $orders
		 */
		$orders = wc_get_orders( $args );
		$out    = array();
		foreach ( is_array( $orders ) ? $orders : array() as $order ) {
			if ( $order instanceof \WC_Order ) {
				$out[] = $order;
			}
		}
		return $out;
	}

	/**
	 * Registers the exporter.
	 *
	 * @param mixed $exporters Exporters.
	 * @return mixed
	 */
	public static function register_exporter( $exporters ) {
		if ( is_array( $exporters ) ) {
			$exporters['optikit-invoice-buyer'] = array(
				'exporter_friendly_name' => __( 'Invoice buyer details', 'optikit' ),
				'callback'               => array( self::class, 'export' ),
			);
		}
		return $exporters;
	}

	/**
	 * Registers the eraser.
	 *
	 * @param mixed $erasers Erasers.
	 * @return mixed
	 */
	public static function register_eraser( $erasers ) {
		if ( is_array( $erasers ) ) {
			$erasers['optikit-invoice-buyer'] = array(
				'eraser_friendly_name' => __( 'Invoice buyer details', 'optikit' ),
				'callback'             => array( self::class, 'erase' ),
			);
		}
		return $erasers;
	}

	/**
	 * Personal data exporter.
	 *
	 * @param mixed $email E-mail address.
	 * @param mixed $page  Page.
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	public static function export( $email, $page = 1 ): array {
		$orders = self::orders_of( (string) $email, (int) $page );
		$data   = array();
		foreach ( $orders as $order ) {
			$values = self::values( $order );
			if ( array() === $values ) {
				continue;
			}
			$items = array(
				array(
					'name'  => __( 'Order number', 'optikit' ),
					'value' => (string) $order->get_order_number(),
				),
			);
			foreach ( $values as $field => $value ) {
				$items[] = array(
					'name'  => self::label( $field ),
					'value' => $value,
				);
			}
			$data[] = array(
				'group_id'    => 'optikit-invoice-buyer',
				'group_label' => __( 'Invoice buyer details', 'optikit' ),
				'item_id'     => 'optikit-invoice-buyer-' . $order->get_id(),
				'data'        => $items,
			);
		}
		return array(
			'data' => $data,
			'done' => count( $orders ) < 20,
		);
	}

	/**
	 * Personal data eraser.
	 *
	 * @param mixed $email E-mail address.
	 * @param mixed $page  Page.
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public static function erase( $email, $page = 1 ): array {
		$orders  = self::orders_of( (string) $email, (int) $page );
		$removed = false;
		foreach ( $orders as $order ) {
			$removed = self::erase_order( $order ) || $removed;
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $orders ) < 20,
		);
	}

	/**
	 * Removes the buyer fields of an order (and saves them away).
	 *
	 * @param mixed $order Order.
	 * @return bool Whether something was removed.
	 */
	public static function erase_order( $order ): bool {
		if ( ! $order instanceof \WC_Order || array() === self::values( $order ) ) {
			return false;
		}
		foreach ( self::META as $key ) {
			$order->delete_meta_data( $key );
		}
		$order->save_meta_data();
		return true;
	}
}
