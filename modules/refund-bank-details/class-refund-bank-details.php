<?php
/**
 * Refund Bank Details module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\I18n\Iran_Bank;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collects the bank details a refund is paid to (account holder, Sheba,
 * optionally a card number) on the classic and the block checkout, stores
 * them as order meta through the WooCommerce CRUD, shows them masked to
 * customers and in e-mails, in full only to store managers, and erases
 * them on request, on anonymisation and automatically (ADR-0037).
 */
final class Refund_Bank_Details extends Module {

	/**
	 * Fields in display order: field => order meta key.
	 */
	const META = array(
		'holder' => '_optikit_refund_holder',
		'sheba'  => '_optikit_refund_sheba',
		'card'   => '_optikit_refund_card',
	);

	/**
	 * Daily erasure event.
	 */
	const CRON = 'optikit_refund_bank_details_erase';

	/**
	 * Orders per erasure batch, batches per run.
	 */
	const BATCH   = 50;
	const BATCHES = 10;

	/**
	 * Order statuses after which "N days after the order is finished" counts.
	 */
	const FINISHED = array( 'completed', 'refunded', 'cancelled' );

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( array() === $this->fields() ) {
			return;
		}
		// Block checkout (WooCommerce Additional Checkout Fields API, WooCommerce ≥ 8.9).
		add_action( 'woocommerce_init', array( $this, 'register_block_fields' ) );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'save_block_fields' ), 10, 1 );
		// Classic checkout.
		add_filter( 'woocommerce_checkout_fields', array( $this, 'classic_fields' ) );
		foreach ( array_keys( self::META ) as $field ) {
			add_filter( 'woocommerce_process_checkout_field_optikit_refund_' . $field, array( $this, 'normalize_' . $field ) );
		}
		add_filter( 'woocommerce_checkout_required_field_notice', array( $this, 'required_notice' ), 10, 3 );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_classic' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_classic' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'checkout_style' ) );
		// Display.
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'customer_details' ), 20 );
		add_action( 'woocommerce_email_order_meta', array( $this, 'email_details' ), 20, 3 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'admin_details' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'admin_save' ), 20, 1 );
		if ( (bool) $this->setting( 'account_edit' ) ) {
			add_action( 'template_redirect', array( $this, 'account_save' ) );
		}
		// Privacy.
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
		add_action( 'woocommerce_privacy_remove_order_personal_data', array( $this, 'erase_order_action' ) );
		add_action( 'admin_init', array( $this, 'privacy_policy' ) );
		if ( 'refunded' === $this->setting( 'erase' ) ) {
			add_action( 'woocommerce_order_status_refunded', array( $this, 'erase_order_action' ) );
		}
		add_action( self::CRON, array( $this, 'erase_finished' ) );
		if ( is_admin() || wp_doing_cron() ) {
			add_action( 'init', array( $this, 'schedule' ) );
		}
	}

	/**
	 * Turning the module off removes the erasure event; the stored details stay
	 * (they are erased with the plugin's data on uninstall).
	 *
	 * @return void
	 */
	public function on_disable(): void {
		wp_clear_scheduled_hook( self::CRON );
	}

	/**
	 * Plugin deleted and data not kept: remove every stored detail.
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
		global $wpdb;
		wp_clear_scheduled_hook( self::CRON );
		$keys   = array_values( self::META );
		$tables = array( $wpdb->postmeta, $wpdb->prefix . 'wc_orders_meta' );
		foreach ( $tables as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall: one-time cleanup of our own meta keys.
			if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
				continue;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Uninstall: one-time cleanup of our own meta keys; the table name comes from $wpdb.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE meta_key IN (%s, %s, %s)", $keys[0], $keys[1], $keys[2] ) );
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * Fields
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Fields that are collected: field => required.
	 *
	 * @return array<string, bool>
	 */
	private function fields(): array {
		$fields = array();
		foreach ( array_keys( self::META ) as $field ) {
			$mode = (string) $this->setting( $field );
			if ( 'off' !== $mode ) {
				$fields[ $field ] = 'required' === $mode;
			}
		}
		return $fields;
	}

	/**
	 * Label of a field (the owner's label, else the default).
	 *
	 * @param string $field Field.
	 * @return string
	 */
	private function label( string $field ): string {
		$custom = trim( (string) $this->setting( 'label_' . $field ) );
		if ( '' !== $custom ) {
			return $custom;
		}
		switch ( $field ) {
			case 'holder':
				return __( 'Account holder name', 'optikit' );
			case 'sheba':
				return __( 'Sheba number for refunds', 'optikit' );
			default:
				return __( 'Bank card number for refunds', 'optikit' );
		}
	}

	/**
	 * Short name of a field for displays.
	 *
	 * @param string $field Field.
	 * @return string
	 */
	private static function title( string $field ): string {
		switch ( $field ) {
			case 'holder':
				return __( 'Account holder', 'optikit' );
			case 'sheba':
				return __( 'Sheba', 'optikit' );
			default:
				return __( 'Card number', 'optikit' );
		}
	}

	/**
	 * Normalized value of a field.
	 *
	 * @param string $field Field.
	 * @param mixed  $value Typed value.
	 * @return string
	 */
	private static function normalize( string $field, $value ): string {
		$value = is_scalar( $value ) ? (string) $value : '';
		switch ( $field ) {
			case 'holder':
				return Iran_Bank::normalize_holder( $value );
			case 'sheba':
				return Iran_Bank::normalize_sheba( $value );
			default:
				return Iran_Bank::normalize_card( $value );
		}
	}

	/**
	 * Filter callbacks of the classic checkout (`woocommerce_process_checkout_field_*`).
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public function normalize_holder( $value ): string {
		return self::normalize( 'holder', $value );
	}

	/**
	 * See normalize_holder().
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public function normalize_sheba( $value ): string {
		return self::normalize( 'sheba', $value );
	}

	/**
	 * See normalize_holder().
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public function normalize_card( $value ): string {
		return self::normalize( 'card', $value );
	}

	/**
	 * Why a normalized, non-empty value is invalid, or ''.
	 *
	 * @param string $field Field.
	 * @param string $value Normalized value.
	 * @param string $label Field label for the message.
	 * @return string
	 */
	private static function error( string $field, string $value, string $label ): string {
		if ( '' === $value ) {
			return '';
		}
		switch ( $field ) {
			case 'holder':
				/* translators: %s: field label. */
				return Iran_Bank::is_valid_holder( $value ) ? '' : sprintf( __( '%s: enter the name as it is registered at the bank (letters only).', 'optikit' ), $label );
			case 'sheba':
				/* translators: %s: field label. */
				return Iran_Bank::is_valid_sheba( $value ) ? '' : sprintf( __( '%s is not a valid Sheba number. It is IR followed by 24 digits, for example IR12 3456 7890 1234 5678 9012 34.', 'optikit' ), $label );
			default:
				/* translators: %s: field label. */
				return Iran_Bank::is_valid_card( $value ) ? '' : sprintf( __( '%s is not a valid bank card number (16 digits).', 'optikit' ), $label );
		}
	}

	/**
	 * Validates every given field; field => message.
	 *
	 * @param array<string, mixed> $values   Field => typed value.
	 * @param bool                 $required Enforce required fields.
	 * @return array{values: array<string, string>, errors: array<string, string>}
	 */
	private function check( array $values, bool $required ): array {
		$clean  = array();
		$errors = array();
		foreach ( $this->fields() as $field => $is_required ) {
			$value           = self::normalize( $field, isset( $values[ $field ] ) ? $values[ $field ] : '' );
			$clean[ $field ] = $value;
			if ( '' === $value && $required && $is_required ) {
				/* translators: %s: field label. */
				$errors[ $field ] = sprintf( __( '%s is a required field.', 'optikit' ), $this->label( $field ) );
				continue;
			}
			$message = self::error( $field, $value, $this->label( $field ) );
			if ( '' !== $message ) {
				$errors[ $field ] = $message;
			}
		}
		return array(
			'values' => $clean,
			'errors' => $errors,
		);
	}

	/*
	 * ---------------------------------------------------------------------
	 * Block checkout
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Block field id of a field.
	 *
	 * @param string $field Field.
	 * @return string
	 */
	private static function block_id( string $field ): string {
		return 'optikit/refund-' . $field;
	}

	/**
	 * Registers the fields with the Additional Checkout Fields API.
	 *
	 * @return void
	 */
	public function register_block_fields(): void {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}
		foreach ( $this->fields() as $field => $required ) {
			$label      = $this->label( $field );
			$attributes = array(
				'autocomplete'   => 'off',
				'maxLength'      => 'holder' === $field ? 100 : 40,
				'data-optikit'   => 'refund-' . $field,
				'autocapitalize' => 'holder' === $field ? 'words' : 'characters',
			);
			woocommerce_register_additional_checkout_field(
				array(
					'id'                         => self::block_id( $field ),
					'label'                      => $label,
					/* translators: %s: field label. */
					'optionalLabel'              => sprintf( __( '%s (optional)', 'optikit' ), $label ),
					'location'                   => 'order',
					'type'                       => 'text',
					'required'                   => $required,
					'attributes'                 => $attributes,
					'show_in_order_confirmation' => false,
					'sanitize_callback'          => function ( $value ) use ( $field ) {
						return self::normalize( $field, $value );
					},
					'validate_callback'          => function ( $value ) use ( $field, $required, $label ) {
						$value = self::normalize( $field, $value );
						if ( '' === $value ) {
							/* translators: %s: field label. */
							return $required ? new \WP_Error( 'optikit_refund_' . $field, sprintf( __( '%s is a required field.', 'optikit' ), $label ) ) : true;
						}
						$message = self::error( $field, $value, $label );
						return '' === $message ? true : new \WP_Error( 'optikit_refund_' . $field, $message );
					},
				)
			);
		}
	}

	/**
	 * At order placement on the block checkout: copy WooCommerce's validated
	 * values into our meta and remove WooCommerce's copies (order and customer
	 * session), so they are not shown unmasked elsewhere (ADR-0037).
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public function save_block_fields( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		$customer = self::session_customer();
		$changed  = false;
		foreach ( array_keys( self::META ) as $field ) {
			$key   = '_wc_other/' . self::block_id( $field );
			$value = self::normalize( $field, $order->get_meta( $key ) );
			$order->delete_meta_data( $key );
			if ( null !== $customer && '' !== (string) $customer->get_meta( $key ) ) {
				$customer->delete_meta_data( $key );
				$changed = $customer;
			}
			if ( isset( $this->fields()[ $field ] ) && '' !== $value && '' === self::error( $field, $value, '' ) ) {
				$order->update_meta_data( self::META[ $field ], $value );
			}
		}
		if ( false !== $changed ) {
			$changed->save();
		}
	}

	/**
	 * The customer of the store session, or null outside a store request
	 * (WC()->customer is not set there).
	 *
	 * @return \WC_Customer|null
	 */
	private static function session_customer(): ?\WC_Customer {
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}
		$vars = get_object_vars( WC() );
		return isset( $vars['customer'] ) && $vars['customer'] instanceof \WC_Customer ? $vars['customer'] : null;
	}

	/**
	 * Latin inputs are left-to-right also on RTL pages (owner rule): the
	 * block checkout gives no way to set `dir`, so a tiny rule does it.
	 *
	 * @return void
	 */
	public function checkout_style(): void {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		$selectors = array();
		foreach ( array_keys( $this->fields() ) as $field ) {
			if ( 'holder' !== $field ) {
				$selectors[] = '[data-optikit="refund-' . $field . '"]';
				$selectors[] = '#optikit_refund_' . $field;
			}
		}
		if ( array() === $selectors ) {
			return;
		}
		wp_register_style( 'optikit-refund-bank-details', false, array(), OPTIKIT_VERSION );
		wp_enqueue_style( 'optikit-refund-bank-details' );
		wp_add_inline_style( 'optikit-refund-bank-details', implode( ',', $selectors ) . '{direction:ltr;text-align:left;unicode-bidi:plaintext}' );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Classic checkout
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Adds the fields at the end of the billing fields (shown even when the
	 * order notes section is disabled).
	 *
	 * @param mixed $fields Checkout fields.
	 * @return mixed
	 */
	public function classic_fields( $fields ) {
		if ( ! is_array( $fields ) ) {
			return $fields;
		}
		$priority = 300;
		foreach ( $this->fields() as $field => $required ) {
			$latin = 'holder' !== $field;
			$attrs = array(
				'autocomplete' => 'off',
				'maxlength'    => $latin ? '40' : '100',
			);
			if ( $latin ) {
				$attrs['dir']            = 'ltr';
				$attrs['autocapitalize'] = 'characters';
				$attrs['spellcheck']     = 'false';
			}
			$fields['billing'][ 'optikit_refund_' . $field ] = array(
				'type'              => 'text',
				'label'             => $this->label( $field ),
				'required'          => $required,
				'class'             => array( 'form-row-wide', 'optikit-refund-field' ),
				'priority'          => $priority,
				'placeholder'       => 'sheba' === $field ? 'IR00 0000 0000 0000 0000 0000 00' : ( 'card' === $field ? '0000 0000 0000 0000' : '' ),
				'custom_attributes' => $attrs,
				'autocomplete'      => 'off',
			);
			$priority                                       += 10;
		}
		return $fields;
	}

	/**
	 * Required-field notice of the classic checkout without WooCommerce's
	 * "Billing" prefix (our fields sit in the billing group only so they are
	 * always shown).
	 *
	 * @param mixed $notice Notice (HTML).
	 * @param mixed $label  Field label as WooCommerce prefixed it.
	 * @param mixed $key    Field key.
	 * @return mixed
	 */
	public function required_notice( $notice, $label = '', $key = '' ) {
		if ( ! is_string( $key ) || 0 !== strpos( $key, 'optikit_refund_' ) ) {
			return $notice;
		}
		$field = substr( $key, strlen( 'optikit_refund_' ) );
		if ( ! isset( self::META[ $field ] ) ) {
			return $notice;
		}
		/* translators: %s: field label. */
		return sprintf( __( '%s is a required field.', 'optikit' ), '<strong>' . esc_html( $this->label( $field ) ) . '</strong>' );
	}

	/**
	 * Format checks of the classic checkout (WooCommerce already checked
	 * required fields).
	 *
	 * @param mixed $data   Posted data (normalized by our field filters).
	 * @param mixed $errors Errors (WP_Error).
	 * @return void
	 */
	public function validate_classic( $data, $errors ): void {
		if ( ! is_array( $data ) || ! $errors instanceof \WP_Error ) {
			return;
		}
		foreach ( array_keys( $this->fields() ) as $field ) {
			$key = 'optikit_refund_' . $field;
			if ( ! isset( $data[ $key ] ) || ! is_string( $data[ $key ] ) ) {
				continue;
			}
			$message = self::error( $field, self::normalize( $field, $data[ $key ] ), $this->label( $field ) );
			if ( '' !== $message ) {
				$errors->add( 'validation', $message, array( 'id' => $key ) );
			}
		}
	}

	/**
	 * Saves the classic checkout values on the new order.
	 *
	 * @param mixed $order Order.
	 * @param mixed $data  Posted data.
	 * @return void
	 */
	public function save_classic( $order, $data ): void {
		if ( ! $order instanceof \WC_Order || ! is_array( $data ) ) {
			return;
		}
		foreach ( array_keys( $this->fields() ) as $field ) {
			$key   = 'optikit_refund_' . $field;
			$value = isset( $data[ $key ] ) ? self::normalize( $field, $data[ $key ] ) : '';
			if ( '' !== $value && '' === self::error( $field, $value, '' ) ) {
				$order->update_meta_data( self::META[ $field ], $value );
			}
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * Display
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Stored details of an order: field => value.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<string, string>
	 */
	public static function details( \WC_Order $order ): array {
		$details = array();
		foreach ( self::META as $field => $key ) {
			$value = $order->get_meta( $key );
			if ( is_string( $value ) && '' !== $value ) {
				$details[ $field ] = $value;
			}
		}
		return $details;
	}

	/**
	 * Display value of a field: holder as is, numbers masked or in full.
	 *
	 * @param string $field Field.
	 * @param string $value Stored value.
	 * @param bool   $full  Full number (store managers on the admin screen).
	 * @return string
	 */
	private static function display( string $field, string $value, bool $full ): string {
		if ( 'holder' === $field ) {
			return $value;
		}
		return $full ? Iran_Bank::format( $value ) : Iran_Bank::mask( $value );
	}

	/**
	 * Masked details on the thank-you page and My Account › View order, and
	 * the edit form when customers may edit.
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public function customer_details( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		$details  = self::details( $order );
		$can_edit = $this->customer_can_edit( $order ) && function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'view-order' );
		if ( array() === $details && ! $can_edit ) {
			return;
		}
		echo '<section class="woocommerce-refund-bank-details optikit-refund-details">';
		echo '<h2 class="woocommerce-column__title">' . esc_html__( 'Bank details for refunds', 'optikit' ) . '</h2>';
		if ( array() !== $details ) {
			echo '<table class="woocommerce-table shop_table optikit-refund-details__table"><tbody>';
			foreach ( $details as $field => $value ) {
				$dir = 'holder' === $field ? 'auto' : 'ltr';
				echo '<tr><th scope="row" style="white-space:nowrap">' . esc_html( self::title( $field ) ) . '</th><td><bdi dir="' . esc_attr( $dir ) . '" style="white-space:nowrap">' . esc_html( self::display( $field, $value, false ) ) . '</bdi></td></tr>';
			}
			echo '</tbody></table>';
		}
		if ( $can_edit ) {
			$this->account_form( $order, $details );
		}
		echo '</section>';
	}

	/**
	 * Masked details in order e-mails (or nothing when hidden).
	 *
	 * @param mixed $order         Order.
	 * @param mixed $sent_to_admin Whether the e-mail goes to the admin.
	 * @param mixed $plain_text    Plain-text e-mail.
	 * @return void
	 */
	public function email_details( $order, $sent_to_admin = false, $plain_text = false ): void {
		if ( ! $order instanceof \WC_Order || 'hidden' === $this->setting( 'emails' ) ) {
			return;
		}
		$details = self::details( $order );
		if ( array() === $details ) {
			return;
		}
		if ( $plain_text ) {
			echo "\n" . esc_html( wc_strtoupper( __( 'Bank details for refunds', 'optikit' ) ) ) . "\n\n";
			foreach ( $details as $field => $value ) {
				echo esc_html( self::title( $field ) . ': ' . self::display( $field, $value, false ) ) . "\n";
			}
			return;
		}
		echo '<h2>' . esc_html__( 'Bank details for refunds', 'optikit' ) . '</h2><ul>';
		foreach ( $details as $field => $value ) {
			$dir = 'holder' === $field ? 'auto' : 'ltr';
			echo '<li><strong>' . esc_html( self::title( $field ) ) . ':</strong> <bdi dir="' . esc_attr( $dir ) . '" style="white-space:nowrap">' . esc_html( self::display( $field, $value, false ) ) . '</bdi></li>';
		}
		echo '</ul>';
	}

	/**
	 * Admin order screen: full values and edit fields for store managers,
	 * masked values for anyone else who can open the order.
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public function admin_details( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		$full    = current_user_can( 'manage_woocommerce' );
		$details = self::details( $order );
		echo '<div class="optikit-refund-details" style="clear:both;padding-top:1em">';
		echo '<h3>' . esc_html__( 'Bank details for refunds', 'optikit' ) . '</h3>';
		if ( array() === $details ) {
			echo '<p>' . esc_html__( 'None given.', 'optikit' ) . '</p>';
		}
		foreach ( $details as $field => $value ) {
			$dir = 'holder' === $field ? 'auto' : 'ltr';
			echo '<p><strong>' . esc_html( self::title( $field ) ) . ':</strong> <bdi dir="' . esc_attr( $dir ) . '" style="user-select:all">' . esc_html( self::display( $field, $value, $full ) ) . '</bdi></p>';
		}
		if ( ! $full ) {
			return;
		}
		echo '<details><summary>' . esc_html__( 'Edit bank details', 'optikit' ) . '</summary>';
		foreach ( array_keys( self::META ) as $field ) {
			$id    = 'optikit_refund_' . $field;
			$value = isset( $details[ $field ] ) ? self::display( $field, $details[ $field ], true ) : '';
			echo '<p class="form-field form-field-wide"><label for="' . esc_attr( $id ) . '">' . esc_html( self::title( $field ) ) . '</label>';
			echo '<input type="text" class="widefat" id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '" value="' . esc_attr( $value ) . '" autocomplete="off"' . ( 'holder' === $field ? ' dir="auto"' : ' dir="ltr" spellcheck="false"' ) . '></p>';
		}
		echo '<p class="description">' . esc_html__( 'Empty a field to remove it. Saved with the order.', 'optikit' ) . '</p></details>';
		echo '</div>';
	}

	/**
	 * Saves the admin edits (WooCommerce checked its order nonce and the
	 * edit capability before this action).
	 *
	 * @param mixed $order_id Order id.
	 * @return void
	 */
	public function admin_save( $order_id ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified the woocommerce_meta_nonce before woocommerce_process_shop_order_meta.
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST['optikit_refund_sheba'], $_POST['optikit_refund_card'], $_POST['optikit_refund_holder'] ) ) {
			return;
		}
		$posted = array();
		foreach ( array_keys( self::META ) as $field ) {
			$posted[ $field ] = isset( $_POST[ 'optikit_refund_' . $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'optikit_refund_' . $field ] ) ) : '';
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$order = wc_get_order( (int) $order_id );
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		$changed = false;
		foreach ( self::META as $field => $key ) {
			$value = self::normalize( $field, $posted[ $field ] );
			if ( (string) $order->get_meta( $key ) === $value ) {
				continue;
			}
			if ( '' === $value ) {
				$order->delete_meta_data( $key );
				$changed = true;
				continue;
			}
			$message = self::error( $field, $value, self::title( $field ) );
			if ( '' !== $message ) {
				if ( class_exists( 'WC_Admin_Meta_Boxes' ) ) {
					\WC_Admin_Meta_Boxes::add_error( $message );
				}
				continue;
			}
			$order->update_meta_data( $key, $value );
			$changed = true;
		}
		if ( $changed ) {
			$order->save();
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * My Account editing
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Whether the current user may edit the details of an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	private function customer_can_edit( \WC_Order $order ): bool {
		return (bool) $this->setting( 'account_edit' )
			&& is_user_logged_in()
			&& get_current_user_id() === (int) $order->get_customer_id()
			&& ! $order->has_status( array( 'refunded', 'checkout-draft', 'trash' ) );
	}

	/**
	 * The edit form on My Account › View order.
	 *
	 * @param \WC_Order             $order   Order.
	 * @param array<string, string> $details Stored details.
	 * @return void
	 */
	private function account_form( \WC_Order $order, array $details ): void {
		echo '<details class="optikit-refund-details__edit"' . ( array() === $details ? ' open' : '' ) . '><summary>' . esc_html( array() === $details ? __( 'Add bank details for refunds', 'optikit' ) : __( 'Change bank details', 'optikit' ) ) . '</summary>';
		echo '<form method="post" class="woocommerce-form optikit-refund-details__form">';
		foreach ( $this->fields() as $field => $required ) {
			$latin = 'holder' !== $field;
			woocommerce_form_field(
				'optikit_refund_' . $field,
				array(
					'type'              => 'text',
					'label'             => $this->label( $field ),
					'required'          => $required,
					'class'             => array( 'form-row-wide' ),
					'custom_attributes' => $latin ? array(
						'dir'        => 'ltr',
						'maxlength'  => '40',
						'spellcheck' => 'false',
					) : array(
						'dir'       => 'auto',
						'maxlength' => '100',
					),
					'autocomplete'      => 'off',
				),
				// Numbers are entered again rather than shown in full.
				'holder' === $field && isset( $details['holder'] ) ? $details['holder'] : ''
			);
		}
		wp_nonce_field( 'optikit_refund_details_' . $order->get_id(), 'optikit_refund_nonce' );
		echo '<input type="hidden" name="optikit_refund_order" value="' . esc_attr( (string) $order->get_id() ) . '">';
		echo '<p><button type="submit" class="button' . esc_attr( function_exists( 'wc_wp_theme_get_element_class_name' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ) . '">' . esc_html__( 'Save bank details', 'optikit' ) . '</button></p>';
		echo '</form></details>';
	}

	/**
	 * Saves the My Account form (logged-in, uncached page: own nonce).
	 *
	 * @return void
	 */
	public function account_save(): void {
		if ( ! isset( $_POST['optikit_refund_order'], $_POST['optikit_refund_nonce'] ) || ! is_user_logged_in() ) {
			return;
		}
		$order_id = absint( wp_unslash( $_POST['optikit_refund_order'] ) );
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['optikit_refund_nonce'] ) ), 'optikit_refund_details_' . $order_id ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order || ! $this->customer_can_edit( $order ) ) {
			return;
		}
		$posted = array();
		foreach ( array_keys( self::META ) as $field ) {
			$posted[ $field ] = isset( $_POST[ 'optikit_refund_' . $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'optikit_refund_' . $field ] ) ) : '';
		}
		$result = $this->check( $posted, true );
		if ( array() !== $result['errors'] ) {
			foreach ( $result['errors'] as $message ) {
				wc_add_notice( $message, 'error' );
			}
			return;
		}
		foreach ( $result['values'] as $field => $value ) {
			if ( '' === $value ) {
				$order->delete_meta_data( self::META[ $field ] );
			} else {
				$order->update_meta_data( self::META[ $field ], $value );
			}
		}
		$order->add_order_note( __( 'The customer changed the bank details for refunds.', 'optikit' ), 0, true );
		$order->save();
		wc_add_notice( __( 'Your bank details were saved.', 'optikit' ) );
		wp_safe_redirect( $order->get_view_order_url() );
		exit;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Privacy and erasure
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Action callback (anonymisation, refunded status): erase_order().
	 *
	 * @param mixed $order Order or order id.
	 * @return void
	 */
	public function erase_order_action( $order ): void {
		$this->erase_order( $order );
	}

	/**
	 * Removes the details from one order (eraser, anonymisation, refund, cron).
	 *
	 * @param mixed $order Order or order id.
	 * @return bool Whether something was removed.
	 */
	public function erase_order( $order ): bool {
		$order = $order instanceof \WC_Order ? $order : wc_get_order( is_numeric( $order ) ? (int) $order : 0 );
		if ( ! $order instanceof \WC_Order || array() === self::details( $order ) ) {
			return false;
		}
		foreach ( self::META as $key ) {
			$order->delete_meta_data( $key );
		}
		$order->save_meta_data();
		return true;
	}

	/**
	 * Registers the personal data exporter.
	 *
	 * @param mixed $exporters Exporters.
	 * @return mixed
	 */
	public function register_exporter( $exporters ) {
		if ( is_array( $exporters ) ) {
			$exporters['optikit-refund-bank-details'] = array(
				'exporter_friendly_name' => __( 'Bank details for refunds (OptiKit)', 'optikit' ),
				'callback'               => array( $this, 'export' ),
			);
		}
		return $exporters;
	}

	/**
	 * Registers the personal data eraser.
	 *
	 * @param mixed $erasers Erasers.
	 * @return mixed
	 */
	public function register_eraser( $erasers ) {
		if ( is_array( $erasers ) ) {
			$erasers['optikit-refund-bank-details'] = array(
				'eraser_friendly_name' => __( 'Bank details for refunds (OptiKit)', 'optikit' ),
				'callback'             => array( $this, 'erase' ),
			);
		}
		return $erasers;
	}

	/**
	 * Orders of a person (by billing e-mail and, for a user, by customer id),
	 * 10 per page.
	 *
	 * @param string $email E-mail address.
	 * @param int    $page  Page, from 1.
	 * @return array<int, \WC_Order>
	 */
	private static function orders_of( string $email, int $page ): array {
		$customer = array( $email );
		$user     = get_user_by( 'email', $email );
		if ( $user instanceof \WP_User ) {
			$customer[] = (int) $user->ID;
		}
		$orders = wc_get_orders(
			array(
				'limit'    => 10,
				'page'     => max( 1, $page ),
				'customer' => $customer,
				'type'     => 'shop_order',
				'orderby'  => 'ID',
				'order'    => 'ASC',
			)
		);
		return is_array( $orders ) ? array_values( $orders ) : array();
	}

	/**
	 * Personal data exporter: the full details (the data subject gets their own data).
	 *
	 * @param string $email E-mail address.
	 * @param int    $page  Page.
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	public function export( $email, $page = 1 ): array {
		$orders = self::orders_of( (string) $email, (int) $page );
		$data   = array();
		foreach ( $orders as $order ) {
			$details = self::details( $order );
			if ( array() === $details ) {
				continue;
			}
			$items = array(
				array(
					'name'  => __( 'Order number', 'optikit' ),
					'value' => $order->get_order_number(),
				),
			);
			foreach ( $details as $field => $value ) {
				$items[] = array(
					'name'  => self::title( $field ),
					'value' => self::display( $field, $value, true ),
				);
			}
			$data[] = array(
				'group_id'    => 'optikit-refund-bank-details',
				'group_label' => __( 'Bank details for refunds', 'optikit' ),
				'item_id'     => 'order-' . $order->get_id(),
				'data'        => $items,
			);
		}
		return array(
			'data' => $data,
			'done' => count( $orders ) < 10,
		);
	}

	/**
	 * Personal data eraser: the details only exist to pay refunds, so they are
	 * always removed.
	 *
	 * @param string $email E-mail address.
	 * @param int    $page  Page.
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public function erase( $email, $page = 1 ): array {
		$orders  = self::orders_of( (string) $email, (int) $page );
		$removed = false;
		foreach ( $orders as $order ) {
			$removed = $this->erase_order( $order ) || $removed;
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => $removed ? array( __( 'Bank details for refunds were removed from the orders.', 'optikit' ) ) : array(),
			'done'           => count( $orders ) < 10,
		);
	}

	/**
	 * Suggested privacy-policy text.
	 *
	 * @return void
	 */
	public function privacy_policy(): void {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				'OptiKit — ' . __( 'Refund Bank Details', 'optikit' ),
				'<p>' . esc_html__( 'When you place an order we ask for the bank account a refund would be paid to (account holder name and Sheba number, possibly a bank card number). We use these details only to pay refunds for that order. They are stored with the order, shown in full only to our store managers, and erased automatically after the order is finished or when you ask us to erase your data.', 'optikit' ) . '</p>'
			);
		}
	}

	/**
	 * Keeps the daily erasure event in line with the setting.
	 *
	 * @return void
	 */
	public function schedule(): void {
		$next = wp_next_scheduled( self::CRON );
		if ( 'days' === $this->setting( 'erase' ) ) {
			if ( false === $next ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
			}
		} elseif ( false !== $next ) {
			wp_clear_scheduled_hook( self::CRON );
		}
	}

	/**
	 * Cron: erases the details of orders finished more than N days ago, in
	 * batches; schedules a follow-up run when more are left.
	 *
	 * @return void
	 */
	public function erase_finished(): void {
		if ( 'days' !== $this->setting( 'erase' ) || ! function_exists( 'wc_get_orders' ) ) {
			return;
		}
		$before = time() - DAY_IN_SECONDS * max( 1, (int) $this->setting( 'erase_days' ) );
		for ( $batch = 0; $batch < self::BATCHES; $batch++ ) {
			$orders = wc_get_orders(
				array(
					'limit'         => self::BATCH,
					'type'          => 'shop_order',
					'status'        => array_map(
						static function ( string $status ): string {
							return 'wc-' . $status;
						},
						self::FINISHED
					),
					'date_modified' => '<' . $before,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Batched daily cron, indexed meta_key.
					'meta_query'    => array(
						'relation' => 'OR',
						array(
							'key'     => self::META['holder'],
							'compare' => 'EXISTS',
						),
						array(
							'key'     => self::META['sheba'],
							'compare' => 'EXISTS',
						),
						array(
							'key'     => self::META['card'],
							'compare' => 'EXISTS',
						),
					),
				)
			);
			$orders = is_array( $orders ) ? $orders : array();
			foreach ( $orders as $order ) {
				$this->erase_order( $order );
			}
			if ( count( $orders ) < self::BATCH ) {
				return;
			}
		}
		// More left: continue in a few minutes instead of running long (WordPress drops a duplicate within 10 minutes).
		wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, self::CRON );
	}
}
