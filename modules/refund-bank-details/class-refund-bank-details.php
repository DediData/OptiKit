<?php
/**
 * Refund Bank Details module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\I18n\Digits;
use Optikit\I18n\Iran_Bank;
use Optikit\I18n\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The bank account a refund is paid to (account holder, Sheba, optionally a
 * card number) and the records of refund transfers (ADR-0039, supersedes
 * ADR-0037 in part).
 *
 * Registered customers keep the details on their account (user meta, My
 * Account › Refund bank details, checkout); guests give them with the order
 * (order meta through the WooCommerce CRUD). Shop managers see them in full
 * on the order screen and the user profile and record each transfer (order
 * meta). Customers and e-mails see masked numbers. Nothing is erased
 * automatically.
 */
final class Refund_Bank_Details extends Module {

	/**
	 * Fields in display order: field => meta key (user meta for customers,
	 * order meta for guests).
	 */
	const META = array(
		'holder' => '_optikit_refund_holder',
		'sheba'  => '_optikit_refund_sheba',
		'card'   => '_optikit_refund_card',
	);

	/**
	 * Order meta: list of refund transfer records.
	 */
	const TRANSFERS = '_optikit_refund_transfers';

	/**
	 * My Account endpoint (WooCommerce query var, slug changeable in WooCommerce settings).
	 */
	const ENDPOINT = 'refund-bank-details';

	/**
	 * Option: pending 1.10.0 → 2.0.0 migration (1, or the list of order ids left).
	 */
	const MIGRATION = 'optikit_refund_migration';

	/**
	 * Daily erasure event of 1.10.0 (removed in 2.0.0).
	 */
	const OLD_CRON = 'optikit_refund_bank_details_erase';

	/**
	 * Block checkout checkbox "change my saved details".
	 */
	const CHANGE_FIELD = 'optikit/refund-change';

	/**
	 * Option: Unix time of the last rewrite-rules rebuild asked by ensure_rewrite().
	 */
	const REWRITE_FLUSHED = 'optikit_refund_rewrite_flushed';

	/**
	 * Validated classic checkout values waiting for the order (null: nothing to save).
	 *
	 * @var array<string, string>|null
	 */
	private $pending = null;

	/**
	 * Validated profile values waiting for profile_update (null: nothing to save).
	 *
	 * @var array<string, string>|null
	 */
	private $profile_pending = null;

	/**
	 * Orders whose customer block was printed in this request.
	 *
	 * @var array<int, bool>
	 */
	private $shown = array();

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( false !== get_option( self::MIGRATION, false ) ) {
			add_action( 'init', array( $this, 'run_migration' ), 20 );
		}
		if ( array() === $this->fields() ) {
			return;
		}
		// My Account.
		add_filter( 'woocommerce_get_query_vars', array( $this, 'query_vars' ) );
		add_action( 'init', array( $this, 'ensure_rewrite' ), 99 );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'menu_items' ) );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT . '_title', array( $this, 'endpoint_title' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( $this, 'account_page' ) );
		add_action( 'template_redirect', array( $this, 'account_save' ) );
		// Checkout.
		if ( 'hidden' !== $this->setting( 'checkout' ) ) {
			add_action( 'woocommerce_init', array( $this, 'register_block_fields' ) );
			add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'save_block_fields' ), 10, 1 );
			add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'classic_fields' ) );
			add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_classic' ), 10, 2 );
			add_action( 'woocommerce_checkout_order_processed', array( $this, 'save_classic' ), 10, 3 );
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'front_style' ) );
		// Customer display.
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'customer_details' ), 20 );
		// The block order confirmation runs woocommerce_thankyou without the order details table.
		add_action( 'woocommerce_thankyou', array( $this, 'customer_details' ), 20 );
		add_action( 'woocommerce_email_order_meta', array( $this, 'email_details' ), 20, 3 );
		// Admin: order screen, refunds, user profile.
		add_action( 'add_meta_boxes', array( $this, 'add_box' ), 30 );
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'admin_save' ), 20, 1 );
		add_action( 'woocommerce_refund_created', array( $this, 'refund_created' ), 10, 2 );
		add_action( 'wp_ajax_optikit_refund_transfer', array( $this, 'ajax_record' ) );
		add_action( 'wp_ajax_optikit_refund_transfer_delete', array( $this, 'ajax_delete' ) );
		$this->enqueue_script(
			'admin',
			'assets/admin.js',
			array(
				'where'     => array( 'admin' ),
				'deps'      => array( 'jquery' ),
				'when'      => array( $this, 'is_order_screen' ),
				'data'      => array(
					'ajax' => admin_url( 'admin-ajax.php' ),
					'i18n' => array(
						'copied'      => __( 'Copied', 'optikit' ),
						'confirm'     => __( 'Delete this transfer record?', 'optikit' ),
						'failed'      => __( 'The request failed. Reload the page and try again.', 'optikit' ),
						'destination' => __( 'Enter a valid Sheba (IR + 24 digits) or a valid 16-digit card number as the destination.', 'optikit' ),
					),
				),
				'data_name' => 'optikitRefund',
			)
		);
		$this->enqueue_style(
			'admin',
			'assets/admin.css',
			array(
				'where' => array( 'admin' ),
				'when'  => array( $this, 'is_order_screen' ),
			)
		);
		add_action( 'show_user_profile', array( $this, 'profile_fields' ) );
		add_action( 'edit_user_profile', array( $this, 'profile_fields' ) );
		add_action( 'user_profile_update_errors', array( $this, 'profile_validate' ), 10, 3 );
		add_action( 'profile_update', array( $this, 'profile_save' ), 10, 1 );
		// Privacy.
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
		add_action( 'woocommerce_privacy_remove_order_personal_data', array( $this, 'anonymise_order' ) );
		add_action( 'delete_user', array( $this, 'user_deleted' ) );
		add_action( 'admin_init', array( $this, 'privacy_policy' ) );
	}

	/**
	 * Turning the module on: the My Account endpoint needs new rewrite rules
	 * (rebuilt on the next request).
	 *
	 * @return void
	 */
	public function on_enable(): void {
		delete_option( 'rewrite_rules' );
	}

	/**
	 * Turning the module off: rewrite rules without the endpoint. The stored
	 * details stay (they are removed with the plugin's data on uninstall).
	 *
	 * @return void
	 */
	public function on_disable(): void {
		delete_option( 'rewrite_rules' );
		wp_clear_scheduled_hook( self::OLD_CRON );
	}

	/**
	 * 1.10.0 (module 1.0.0) → 2.0.0: automatic erasure removed; registered
	 * customers' order copies move to their account (run_migration()).
	 *
	 * @param string $from Stored module version.
	 * @return void
	 */
	public function migrate( string $from ): void {
		if ( version_compare( $from, '2.0.0', '<' ) ) {
			wp_clear_scheduled_hook( self::OLD_CRON );
			update_option( self::MIGRATION, 1, false );
			delete_option( 'rewrite_rules' );
		}
	}

	/**
	 * Plugin deleted and data not kept: remove every stored detail and record.
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
		global $wpdb;
		wp_clear_scheduled_hook( self::OLD_CRON );
		delete_option( self::MIGRATION );
		delete_option( self::REWRITE_FLUSHED );
		foreach ( self::META as $key ) {
			delete_metadata( 'user', 0, $key, '', true );
		}
		$keys   = array_merge( array_values( self::META ), array( self::TRANSFERS ) );
		$tables = array( $wpdb->postmeta, $wpdb->prefix . 'wc_orders_meta' );
		foreach ( $tables as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall: one-time cleanup of our own meta keys.
			if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
				continue;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Uninstall: one-time cleanup of our own meta keys; the table name comes from $wpdb.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE meta_key IN (%s, %s, %s, %s)", $keys[0], $keys[1], $keys[2], $keys[3] ) );
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * Fields and values
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Fields that are collected: field => required (per-field mode).
	 *
	 * @return array<string, bool>
	 */
	public function fields(): array {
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
	 * Fields at checkout: field => required (nothing is required when the
	 * checkout setting is Optional).
	 *
	 * @return array<string, bool>
	 */
	private function checkout_fields(): array {
		$fields = $this->fields();
		if ( 'required' !== $this->setting( 'checkout' ) ) {
			$fields = array_fill_keys( array_keys( $fields ), false );
		}
		return $fields;
	}

	/**
	 * Label of a field (the owner's label, else the default).
	 *
	 * @param string $field Field.
	 * @return string
	 */
	public function label( string $field ): string {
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
	public static function title( string $field ): string {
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
	 * Checks typed values against saved ones. A non-empty typed value replaces
	 * the saved one; an empty one keeps it. Required fields are checked on the
	 * result.
	 *
	 * @param array<string, mixed>  $posted   Field => typed value.
	 * @param array<string, string> $saved    Saved details.
	 * @param array<string, bool>   $required Field => required.
	 * @return array{values: array<string, string>, errors: array<string, string>, changed: bool}
	 */
	private function resolve( array $posted, array $saved, array $required ): array {
		$values  = array();
		$errors  = array();
		$changed = false;
		foreach ( $required as $field => $is_required ) {
			$typed = self::normalize( $field, isset( $posted[ $field ] ) ? $posted[ $field ] : '' );
			if ( '' !== $typed ) {
				$message = self::error( $field, $typed, $this->label( $field ) );
				if ( '' !== $message ) {
					$errors[ $field ] = $message;
					continue;
				}
				$changed = $changed || ! isset( $saved[ $field ] ) || $saved[ $field ] !== $typed;
			}
			$value = '' !== $typed ? $typed : ( isset( $saved[ $field ] ) ? $saved[ $field ] : '' );
			if ( '' === $value && $is_required ) {
				/* translators: %s: field label. */
				$errors[ $field ] = sprintf( __( '%s is a required field.', 'optikit' ), $this->label( $field ) );
				continue;
			}
			if ( '' !== $value ) {
				$values[ $field ] = $value;
			}
		}
		return array(
			'values'  => $values,
			'errors'  => $errors,
			'changed' => $changed,
		);
	}

	/**
	 * Display value of a field: holder as is, numbers masked or in full.
	 *
	 * @param string $field Field.
	 * @param string $value Stored value.
	 * @param bool   $full  Full number (store managers in the admin).
	 * @return string
	 */
	public static function display( string $field, string $value, bool $full ): string {
		if ( 'holder' === $field ) {
			return $value;
		}
		return $full ? Iran_Bank::format( $value ) : Iran_Bank::mask( $value );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Storage
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Details saved on a customer's account: field => value.
	 *
	 * @param int $user_id User id.
	 * @return array<string, string>
	 */
	public static function account_details( int $user_id ): array {
		$details = array();
		if ( $user_id <= 0 ) {
			return $details;
		}
		foreach ( self::META as $field => $key ) {
			$value = get_user_meta( $user_id, $key, true );
			if ( is_string( $value ) && '' !== $value ) {
				$details[ $field ] = $value;
			}
		}
		return $details;
	}

	/**
	 * Saves a customer's details (fields not given are removed).
	 *
	 * @param int                   $user_id User id.
	 * @param array<string, string> $values  Field => normalized, valid value.
	 * @return void
	 */
	public static function save_account( int $user_id, array $values ): void {
		if ( $user_id < 1 ) {
			return;
		}
		foreach ( self::META as $field => $key ) {
			if ( isset( $values[ $field ] ) && '' !== $values[ $field ] ) {
				update_user_meta( $user_id, $key, $values[ $field ] );
			} else {
				delete_user_meta( $user_id, $key );
			}
		}
	}

	/**
	 * Details stored on an order (guest orders): field => value.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<string, string>
	 */
	public static function order_details( \WC_Order $order ): array {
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
	 * The details that apply to an order: the customer's account (registered)
	 * or the order (guest).
	 *
	 * @param \WC_Order $order Order.
	 * @return array{source: string, details: array<string, string>}
	 */
	public static function details_for( \WC_Order $order ): array {
		$customer = (int) $order->get_customer_id();
		if ( $customer > 0 ) {
			return array(
				'source'  => 'account',
				'details' => self::account_details( $customer ),
			);
		}
		return array(
			'source'  => 'order',
			'details' => self::order_details( $order ),
		);
	}

	/**
	 * Stores checkout values: on the customer's account, or on the order of a
	 * guest. Saves the order.
	 *
	 * @param \WC_Order             $order  Order.
	 * @param array<string, string> $values Normalized, valid values.
	 * @return void
	 */
	private static function store( \WC_Order $order, array $values ): void {
		$customer = (int) $order->get_customer_id();
		if ( $customer > 0 ) {
			self::save_account( $customer, $values );
			foreach ( self::META as $key ) {
				$order->delete_meta_data( $key );
			}
		} else {
			foreach ( self::META as $field => $key ) {
				if ( isset( $values[ $field ] ) ) {
					$order->update_meta_data( $key, $values[ $field ] );
				} else {
					$order->delete_meta_data( $key );
				}
			}
		}
		$order->save();
	}

	/**
	 * Removes the details stored on an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool Whether something was removed (meta saved).
	 */
	private static function erase_order_details( \WC_Order $order ): bool {
		if ( array() === self::order_details( $order ) ) {
			return false;
		}
		foreach ( self::META as $key ) {
			$order->delete_meta_data( $key );
		}
		$order->save_meta_data();
		return true;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Migration from 1.10.0
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Moves 1.10.0 order copies of registered customers to their account
	 * (newest order wins; never over details the customer already has), then
	 * deletes them from the orders. Guest orders keep their details. Up to
	 * 100 orders per request until done.
	 *
	 * @return void
	 */
	public function run_migration(): void {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return;
		}
		$left = get_option( self::MIGRATION, false );
		if ( ! is_array( $left ) ) {
			$ids = wc_get_orders(
				array(
					'limit'      => -1,
					'type'       => 'shop_order',
					'status'     => 'any',
					'return'     => 'ids',
					'orderby'    => 'date',
					'order'      => 'DESC',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One-time migration.
					'meta_query' => array(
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
			// 'return' => 'ids': integers, although the stubs declare orders.
			$left = is_array( $ids ) ? array_values( wp_parse_id_list( $ids ) ) : array();
		}
		$batch = array_splice( $left, 0, 100 );
		foreach ( $batch as $order_id ) {
			$order = wc_get_order( (int) $order_id );
			if ( ! $order instanceof \WC_Order || (int) $order->get_customer_id() <= 0 ) {
				continue;
			}
			$details = self::order_details( $order );
			$user    = (int) $order->get_customer_id();
			if ( array() !== $details && get_userdata( $user ) instanceof \WP_User && array() === self::account_details( $user ) ) {
				self::save_account( $user, $details );
			}
			self::erase_order_details( $order );
		}
		if ( array() === $left ) {
			delete_option( self::MIGRATION );
		} else {
			update_option( self::MIGRATION, $left, false );
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * My Account
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Registers the endpoint as a WooCommerce query var.
	 *
	 * @param mixed $vars Query vars.
	 * @return mixed
	 */
	public function query_vars( $vars ) {
		if ( is_array( $vars ) ) {
			$vars[ self::ENDPOINT ] = self::ENDPOINT;
		}
		return $vars;
	}

	/**
	 * Rebuilds the rewrite rules once when they lack the endpoint, e.g. after
	 * the module became visible through a language change or "show all
	 * languages" (no on_enable() then), so the My Account page is never a 404.
	 * WordPress regenerates the deleted option on the next request. Runs on
	 * front-end and admin page requests only, and rebuilds at most once an
	 * hour, so a slug that never shows up in the rules (another plugin
	 * removes the query var) cannot cause a rebuild on every request.
	 *
	 * @return void
	 */
	public function ensure_rewrite(): void {
		if ( ! in_array( \Optikit\Core\Plugin::request_context(), array( 'frontend', 'admin' ), true ) ) {
			return;
		}
		$rules = get_option( 'rewrite_rules' );
		if ( ! is_array( $rules ) || array() === $rules || '' === (string) get_option( 'permalink_structure' ) ) {
			return;
		}
		$vars = function_exists( 'WC' ) ? WC()->query->get_query_vars() : array();
		$slug = isset( $vars[ self::ENDPOINT ] ) ? (string) $vars[ self::ENDPOINT ] : self::ENDPOINT;
		foreach ( array_keys( $rules ) as $regex ) {
			if ( false !== strpos( (string) $regex, $slug ) ) {
				return;
			}
		}
		$last = (int) get_option( self::REWRITE_FLUSHED, 0 );
		if ( $last > time() - HOUR_IN_SECONDS ) {
			return;
		}
		update_option( self::REWRITE_FLUSHED, time(), true );
		delete_option( 'rewrite_rules' );
	}

	/**
	 * Menu item before "Log out".
	 *
	 * @param mixed $items Menu items.
	 * @return mixed
	 */
	public function menu_items( $items ) {
		if ( ! is_array( $items ) ) {
			return $items;
		}
		$out = array();
		foreach ( $items as $key => $label ) {
			if ( 'customer-logout' === $key ) {
				$out[ self::ENDPOINT ] = __( 'Refund bank details', 'optikit' );
			}
			$out[ $key ] = $label;
		}
		if ( ! isset( $out[ self::ENDPOINT ] ) ) {
			$out[ self::ENDPOINT ] = __( 'Refund bank details', 'optikit' );
		}
		return $out;
	}

	/**
	 * Page title of the endpoint.
	 *
	 * @return string
	 */
	public function endpoint_title(): string {
		return __( 'Refund bank details', 'optikit' );
	}

	/**
	 * URL of the endpoint.
	 *
	 * @return string
	 */
	public static function account_url(): string {
		return function_exists( 'wc_get_account_endpoint_url' ) ? (string) wc_get_account_endpoint_url( self::ENDPOINT ) : home_url( '/' );
	}

	/**
	 * The endpoint content (own file, loaded only here).
	 *
	 * @return void
	 */
	public function account_page(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}
		$module  = $this;
		$details = self::account_details( get_current_user_id() );
		$fields  = $this->fields();
		$typed   = array();
		foreach ( array_keys( self::META ) as $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Re-shows what the customer typed in a form that failed validation; nothing is saved here.
			$typed[ $field ] = isset( $_POST['optikit_refund_account'], $_POST[ 'optikit_refund_' . $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'optikit_refund_' . $field ] ) ) : null;
		}
		require __DIR__ . '/views/account.php';
	}

	/**
	 * Saves or removes the details from My Account (logged-in, uncached
	 * page: own nonce).
	 *
	 * @return void
	 */
	public function account_save(): void {
		if ( ! isset( $_POST['optikit_refund_account'], $_POST['optikit_refund_nonce'] ) || ! is_user_logged_in() ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['optikit_refund_nonce'] ) ), 'optikit_refund_account' ) ) {
			wc_add_notice( __( 'The form has expired. Please try again.', 'optikit' ), 'error' );
			return;
		}
		$user = get_current_user_id();
		if ( 'remove' === sanitize_key( wp_unslash( $_POST['optikit_refund_account'] ) ) ) {
			self::save_account( $user, array() );
			wc_add_notice( __( 'Your bank details were removed.', 'optikit' ) );
			wp_safe_redirect( self::account_url() );
			exit;
		}
		$posted = array();
		foreach ( array_keys( self::META ) as $field ) {
			$posted[ $field ] = isset( $_POST[ 'optikit_refund_' . $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'optikit_refund_' . $field ] ) ) : '';
		}
		$result = $this->resolve( $posted, self::account_details( $user ), $this->fields() );
		if ( array() !== $result['errors'] ) {
			foreach ( $result['errors'] as $message ) {
				wc_add_notice( $message, 'error' );
			}
			return;
		}
		self::save_account( $user, $result['values'] );
		wc_add_notice( __( 'Your bank details were saved.', 'optikit' ) );
		wp_safe_redirect( self::account_url() );
		exit;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Checkout
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Short masked summary of saved details ("Name, IR•• … 34").
	 *
	 * @param array<string, string> $details Details.
	 * @return string
	 */
	private static function summary( array $details ): string {
		$parts = array();
		foreach ( $details as $field => $value ) {
			$parts[] = self::display( $field, $value, false );
		}
		return implode( _x( ', ', 'list separator', 'optikit' ), $parts );
	}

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
	 * Whether this WooCommerce supports conditional (rule-based) additional
	 * checkout fields.
	 *
	 * @return bool
	 */
	private static function block_rules_supported(): bool {
		// @phpstan-ignore function.alreadyNarrowedType (the stubs are newer than the oldest supported WooCommerce)
		return method_exists( 'Automattic\\WooCommerce\\Blocks\\Domain\\Services\\CheckoutFields', 'is_conditional_field' );
	}

	/**
	 * JSON-schema rule: the "change" checkbox is ticked.
	 *
	 * @return array<string, mixed>
	 */
	private static function change_ticked(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'additional_fields' => array(
					'type'       => 'object',
					'properties' => array(
						self::CHANGE_FIELD => array( 'const' => true ),
					),
					'required'   => array( self::CHANGE_FIELD ),
				),
			),
			'required'   => array( 'additional_fields' ),
		);
	}

	/**
	 * Registers the fields with the Additional Checkout Fields API. A customer
	 * with saved details gets a "change" checkbox; the fields appear only when
	 * it is ticked (or, without rule support, are optional and empty keeps the
	 * saved details).
	 *
	 * @return void
	 */
	public function register_block_fields(): void {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}
		$saved = self::account_details( get_current_user_id() );
		$rules = array() !== $saved && self::block_rules_supported();
		if ( array() !== $saved ) {
			woocommerce_register_additional_checkout_field(
				array(
					'id'                         => self::CHANGE_FIELD,
					/* translators: %s: saved bank details, masked. */
					'label'                      => sprintf( __( 'Refunds go to your saved bank details (%s). Tick to change them.', 'optikit' ), self::summary( $saved ) ),
					'location'                   => 'order',
					'type'                       => 'checkbox',
					'show_in_order_confirmation' => false,
				)
			);
		}
		foreach ( $this->checkout_fields() as $field => $required ) {
			$label = $this->label( $field );
			if ( array() !== $saved && ! $rules ) {
				/* translators: %s: field label. */
				$label = sprintf( __( '%s (leave empty to keep the saved one)', 'optikit' ), $label );
			}
			$static_required = array() === $saved && $required;
			$args            = array(
				'id'                         => self::block_id( $field ),
				'label'                      => $label,
				/* translators: %s: field label. */
				'optionalLabel'              => sprintf( __( '%s (optional)', 'optikit' ), $label ),
				'location'                   => 'order',
				'type'                       => 'text',
				'required'                   => $static_required,
				'attributes'                 => array(
					'autocomplete'   => 'off',
					'maxLength'      => 'holder' === $field ? 100 : 40,
					'data-optikit'   => 'refund-' . $field,
					'autocapitalize' => 'holder' === $field ? 'words' : 'characters',
				),
				'show_in_order_confirmation' => false,
				'sanitize_callback'          => function ( $value ) use ( $field ) {
					return self::normalize( $field, $value );
				},
				'validate_callback'          => function ( $value ) use ( $field, $label ) {
					$message = self::error( $field, self::normalize( $field, $value ), $label );
					return '' === $message ? true : new \WP_Error( 'optikit_refund_' . $field, $message );
				},
			);
			if ( $rules ) {
				$args['hidden'] = array(
					'checkout' => array( 'not' => self::change_ticked() ),
				);
				if ( $required && ! isset( $saved[ $field ] ) ) {
					$args['required'] = array( 'checkout' => self::change_ticked() );
				}
			}
			woocommerce_register_additional_checkout_field( $args );
		}
	}

	/**
	 * Block checkout, after the customer (a new account too) is known: takes
	 * WooCommerce's validated copies, removes them (order and session
	 * customer) and stores the values on the account or the guest order.
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public function save_block_fields( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		$customer = self::session_customer();
		$posted   = array();
		$keys     = array( 'change' => '_wc_other/' . self::CHANGE_FIELD );
		foreach ( array_keys( self::META ) as $field ) {
			$keys[ $field ] = '_wc_other/' . self::block_id( $field );
		}
		foreach ( $keys as $field => $key ) {
			$posted[ $field ] = $order->get_meta( $key );
			$order->delete_meta_data( $key );
		}
		if ( null !== $customer ) {
			$dirty = false;
			foreach ( $keys as $key ) {
				if ( '' !== (string) $customer->get_meta( $key ) ) {
					$customer->delete_meta_data( $key );
					$dirty = true;
				}
			}
			if ( $dirty ) {
				$customer->save();
			}
		}
		$saved = self::account_details( (int) $order->get_customer_id() );
		$tick  = in_array( $posted['change'], array( true, 1, '1', 'true', 'yes', 'on' ), true );
		unset( $posted['change'] );
		if ( array() !== $saved && self::block_rules_supported() && ! $tick ) {
			$order->save_meta_data();
			return;
		}
		$result = $this->resolve( $posted, $saved, array_fill_keys( array_keys( $this->fields() ), false ) );
		if ( $result['changed'] && array() === $result['errors'] ) {
			self::store( $order, $result['values'] );
			return;
		}
		$order->save_meta_data();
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
	public function front_style(): void {
		if ( ! function_exists( 'is_checkout' ) || ! ( is_checkout() || is_account_page() ) ) {
			return;
		}
		$selectors = array();
		foreach ( array_keys( $this->fields() ) as $field ) {
			if ( 'holder' !== $field ) {
				$selectors[] = '[data-optikit="refund-' . $field . '"]';
			}
		}
		$css = '.optikit-refund-details bdi,.optikit-refund-details th{white-space:nowrap}.optikit-refund-details__summary{margin:0 0 1em}.optikit-refund-account__actions{display:flex;flex-wrap:wrap;gap:.75em}.optikit-refund-checkout details{margin:0 0 1em}.optikit-refund-checkout summary{cursor:pointer}';
		if ( array() !== $selectors ) {
			$css .= implode( ',', $selectors ) . '{direction:ltr;text-align:left;unicode-bidi:plaintext}';
		}
		wp_register_style( 'optikit-refund-bank-details', false, array(), OPTIKIT_VERSION );
		wp_enqueue_style( 'optikit-refund-bank-details' );
		wp_add_inline_style( 'optikit-refund-bank-details', $css );
	}

	/**
	 * Arguments of a front-end text input for woocommerce_form_field().
	 *
	 * @param string $field    Field.
	 * @param bool   $required Show as required.
	 * @param string $label    Label.
	 * @return array<string, mixed>
	 */
	public function input_args( string $field, bool $required, string $label ): array {
		$latin = 'holder' !== $field;
		return array(
			'type'              => 'text',
			'label'             => $label,
			'required'          => $required,
			'class'             => array( 'form-row-wide', 'optikit-refund-field' ),
			'placeholder'       => 'sheba' === $field ? 'IR00 0000 0000 0000 0000 0000 00' : ( 'card' === $field ? '0000 0000 0000 0000' : '' ),
			'custom_attributes' => $latin ? array(
				'dir'            => 'ltr',
				'maxlength'      => '40',
				'spellcheck'     => 'false',
				'autocapitalize' => 'characters',
				'data-optikit'   => 'refund-' . $field,
			) : array(
				'dir'       => 'auto',
				'maxlength' => '100',
			),
			'autocomplete'      => 'off',
			'return'            => true,
		);
	}

	/**
	 * Classic checkout: the fields after the billing form; a customer with
	 * saved details sees them masked and can change them in a disclosure.
	 *
	 * @return void
	 */
	public function classic_fields(): void {
		$saved  = self::account_details( get_current_user_id() );
		$fields = $this->checkout_fields();
		echo '<div class="optikit-refund-details optikit-refund-checkout">';
		echo '<h3>' . esc_html__( 'Bank details for refunds', 'optikit' ) . '</h3>';
		if ( array() !== $saved ) {
			echo '<p class="optikit-refund-details__summary">' . esc_html__( 'If a refund is needed, we transfer it to your saved bank details:', 'optikit' ) . ' <bdi dir="auto">' . esc_html( self::summary( $saved ) ) . '</bdi></p>';
			echo '<details class="optikit-refund-details__change"><summary>' . esc_html__( 'Change bank details', 'optikit' ) . '</summary>';
			echo '<p class="description">' . esc_html__( 'Fill in only what changes; empty fields keep the saved details.', 'optikit' ) . '</p>';
		} else {
			echo '<p class="optikit-refund-details__summary">' . esc_html__( 'If a refund is needed, we transfer it to this bank account.', 'optikit' ) . '</p>';
		}
		foreach ( $fields as $field => $required ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- woocommerce_form_field() escapes its output.
			echo woocommerce_form_field( 'optikit_refund_' . $field, $this->input_args( $field, array() === $saved && $required, $this->label( $field ) ), '' );
		}
		if ( array() !== $saved ) {
			echo '</details>';
		}
		echo '</div>';
	}

	/**
	 * Classic checkout values from the request (WooCommerce verified its
	 * checkout nonce before the validation hook).
	 *
	 * @return array<string, string>
	 */
	private static function posted_classic(): array {
		$posted = array();
		foreach ( array_keys( self::META ) as $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified woocommerce-process-checkout-nonce in WC_Checkout::process_checkout().
			$posted[ $field ] = isset( $_POST[ 'optikit_refund_' . $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'optikit_refund_' . $field ] ) ) : '';
		}
		return $posted;
	}

	/**
	 * Classic checkout validation.
	 *
	 * @param mixed $data   Posted data.
	 * @param mixed $errors Errors (WP_Error).
	 * @return void
	 */
	public function validate_classic( $data, $errors ): void {
		$this->pending = null;
		if ( ! $errors instanceof \WP_Error ) {
			return;
		}
		$saved    = self::account_details( get_current_user_id() );
		$required = $this->checkout_fields();
		$result   = $this->resolve( self::posted_classic(), $saved, $required );
		foreach ( $result['errors'] as $field => $message ) {
			$errors->add( 'validation', $message, array( 'id' => 'optikit_refund_' . $field ) );
		}
		if ( array() === $result['errors'] && $result['changed'] ) {
			$this->pending = $result['values'];
		}
	}

	/**
	 * Classic checkout: stores the validated values once the order (and a new
	 * account) exists.
	 *
	 * @param mixed $order_id Order id.
	 * @param mixed $posted   Posted data.
	 * @param mixed $order    Order.
	 * @return void
	 */
	public function save_classic( $order_id, $posted = array(), $order = null ): void {
		if ( null === $this->pending ) {
			return;
		}
		$order = $order instanceof \WC_Order ? $order : wc_get_order( is_numeric( $order_id ) ? (int) $order_id : 0 );
		if ( $order instanceof \WC_Order ) {
			self::store( $order, $this->pending );
		}
		$this->pending = null;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Refund transfer records
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Transfer records of an order, oldest first.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<int, array<string, mixed>>
	 */
	public static function transfers( \WC_Order $order ): array {
		$list = $order->get_meta( self::TRANSFERS );
		$out  = array();
		foreach ( is_array( $list ) ? $list : array() as $record ) {
			if ( is_array( $record ) && isset( $record['id'], $record['amount'], $record['date'] ) ) {
				$out[] = $record;
			}
		}
		return $out;
	}

	/**
	 * Destination choices for a new record: key => array(type, value, holder).
	 *
	 * @param array<string, string> $details Current details.
	 * @return array<string, array{type: string, value: string, holder: string}>
	 */
	public static function destinations( array $details ): array {
		$out    = array();
		$holder = isset( $details['holder'] ) ? $details['holder'] : '';
		foreach ( array( 'sheba', 'card' ) as $field ) {
			if ( isset( $details[ $field ] ) ) {
				$out[ $field ] = array(
					'type'   => $field,
					'value'  => $details[ $field ],
					'holder' => $holder,
				);
			}
		}
		return $out;
	}

	/**
	 * Whether the admin works in Persian (Jalali date fields).
	 *
	 * @return bool
	 */
	public static function jalali_input(): bool {
		return 0 === strpos( determine_locale(), 'fa' );
	}

	/**
	 * Builds a record from request values; a string is an error message.
	 *
	 * @param \WC_Order            $order  Order.
	 * @param array<string, mixed> $input  Raw values: amount, date | jy jm jd, dest, dest_other, ref, note.
	 * @param string               $amount Amount when it comes from a WooCommerce refund ('' to read it from $input).
	 * @param int                  $refund WooCommerce refund id or 0.
	 * @return array<string, mixed>|string
	 */
	private static function build_record( \WC_Order $order, array $input, string $amount, int $refund ) {
		$text = static function ( string $key ) use ( $input ): string {
			return isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? trim( Digits::to_latin( (string) $input[ $key ] ) ) : '';
		};
		if ( '' === $amount ) {
			$amount = str_replace( array( ',', '٬', '،', ' ' ), '', $text( 'amount' ) );
			$amount = str_replace( '٫', '.', $amount );
		}
		if ( 1 !== preg_match( '/^\d+(\.\d+)?$/', $amount ) || (float) $amount <= 0 ) {
			return __( 'Enter the amount that was transferred.', 'optikit' );
		}
		$date = $text( 'date' );
		if ( '' !== $text( 'jy' ) ) {
			$jy = (int) $text( 'jy' );
			$jm = (int) $text( 'jm' );
			$jd = (int) $text( 'jd' );
			if ( ! Jalali::is_valid( $jy, $jm, $jd ) ) {
				return __( 'Enter a valid transfer date.', 'optikit' );
			}
			$g    = Jalali::to_gregorian( $jy, $jm, $jd );
			$date = sprintf( '%04d-%02d-%02d', $g[0], $g[1], $g[2] );
		}
		if ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return __( 'Enter a valid transfer date.', 'optikit' );
		}
		$choices = self::destinations( self::details_for( $order )['details'] );
		$dest    = sanitize_key( $text( 'dest' ) );
		if ( isset( $choices[ $dest ] ) ) {
			$target = $choices[ $dest ];
		} else {
			$other = sanitize_text_field( $text( 'dest_other' ) );
			$sheba = Iran_Bank::normalize_sheba( $other );
			$card  = Iran_Bank::normalize_card( $other );
			if ( Iran_Bank::is_valid_sheba( $sheba ) ) {
				$target = array(
					'type'   => 'sheba',
					'value'  => $sheba,
					'holder' => '',
				);
			} elseif ( Iran_Bank::is_valid_card( $card ) ) {
				$target = array(
					'type'   => 'card',
					'value'  => $card,
					'holder' => '',
				);
			} else {
				return __( 'Enter a valid Sheba (IR + 24 digits) or a valid 16-digit card number as the destination.', 'optikit' );
			}
		}
		$ref  = sanitize_text_field( $text( 'ref' ) );
		$note = isset( $input['note'] ) && is_scalar( $input['note'] ) ? sanitize_textarea_field( (string) $input['note'] ) : '';
		return array(
			'id'       => substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 12 ),
			'refund'   => $refund,
			'amount'   => $amount,
			'currency' => $order->get_currency(),
			'date'     => $date,
			'type'     => $target['type'],
			'dest'     => $target['value'],
			'holder'   => $target['holder'],
			'ref'      => function_exists( 'mb_substr' ) ? mb_substr( $ref, 0, 64, 'UTF-8' ) : substr( $ref, 0, 64 ),
			'note'     => function_exists( 'mb_substr' ) ? mb_substr( $note, 0, 500, 'UTF-8' ) : substr( $note, 0, 500 ),
			'user'     => get_current_user_id(),
			'created'  => time(),
			'erased'   => false,
		);
	}

	/**
	 * Appends a record to an order with a private order note; saves the order.
	 *
	 * @param \WC_Order            $order  Order.
	 * @param array<string, mixed> $record Record.
	 * @return void
	 */
	private static function add_transfer( \WC_Order $order, array $record ): void {
		$list   = self::transfers( $order );
		$list[] = $record;
		$order->update_meta_data( self::TRANSFERS, $list );
		/* translators: 1: amount, 2: destination (masked), 3: date. */
		$note = sprintf( __( 'Bank refund transfer recorded: %1$s to %2$s on %3$s.', 'optikit' ), self::record_amount( $record, false ), self::record_destination( $record, false ), self::record_date( $record ) );
		if ( '' !== (string) $record['ref'] ) {
			/* translators: %s: bank reference number. */
			$note .= ' ' . sprintf( __( 'Reference: %s', 'optikit' ), (string) $record['ref'] );
		}
		$order->add_order_note( $note, 0, true );
		$order->save();
	}

	/**
	 * Amount of a record with its currency. In right-to-left languages the
	 * amount comes first and the currency after it ("120,000 تومان"), whatever
	 * the shop's currency position, so the pair reads correctly in RTL text.
	 *
	 * @param array<string, mixed> $record Record.
	 * @param bool                 $html   WooCommerce price HTML (else plain text).
	 * @return string
	 */
	public static function record_amount( array $record, bool $html ): string {
		$args = array( 'currency' => (string) $record['currency'] );
		if ( is_rtl() ) {
			$args['price_format'] = '%2$s&nbsp;%1$s';
		}
		$price = wc_price( (float) $record['amount'], $args );
		return $html ? $price : html_entity_decode( wp_strip_all_tags( $price ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Destination of a record for display.
	 *
	 * @param array<string, mixed> $record Record.
	 * @param bool                 $full   Full number.
	 * @return string
	 */
	public static function record_destination( array $record, bool $full ): string {
		$value = (string) $record['dest'];
		if ( ! empty( $record['erased'] ) ) {
			return $value;
		}
		if ( 'other' === $record['type'] ) {
			return $full ? $value : Iran_Bank::mask( $value );
		}
		return $full ? Iran_Bank::format( $value ) : Iran_Bank::mask( $value );
	}

	/**
	 * Transfer date of a record for display: site date format; Jalali with
	 * Persian digits when the current locale is Persian (fa*).
	 *
	 * @param array<string, mixed> $record Record.
	 * @return string
	 */
	public static function record_date( array $record ): string {
		$time = strtotime( (string) $record['date'] . ' 12:00:00 UTC' );
		if ( false === $time ) {
			return (string) $record['date'];
		}
		$format = (string) get_option( 'date_format', 'Y-m-d' );
		if ( self::jalali_input() ) {
			return Jalali::format( $format, $time, 'UTC', true );
		}
		return (string) wp_date( $format, $time, new \DateTimeZone( 'UTC' ) );
	}

	/**
	 * One customer-facing line of a record (masked destination).
	 *
	 * @param array<string, mixed> $record Record.
	 * @return string Plain text.
	 */
	public static function record_line( array $record ): string {
		$amount = self::record_amount( $record, false );
		$dest   = self::record_destination( $record, false );
		$date   = self::record_date( $record );
		if ( '' !== (string) $record['ref'] ) {
			/* translators: 1: amount, 2: destination (masked), 3: date, 4: bank reference number. */
			return sprintf( __( 'Refunded %1$s to %2$s on %3$s, reference %4$s.', 'optikit' ), $amount, $dest, $date, (string) $record['ref'] );
		}
		/* translators: 1: amount, 2: destination (masked), 3: date. */
		return sprintf( __( 'Refunded %1$s to %2$s on %3$s.', 'optikit' ), $amount, $dest, $date );
	}

	/**
	 * A WooCommerce refund made in the order screen's refund panel: saves the
	 * transfer fields our script added to WooCommerce's request.
	 *
	 * @param mixed $refund_id Refund id.
	 * @param mixed $args      Refund arguments.
	 * @return void
	 */
	public function refund_created( $refund_id, $args = array() ): void {
		if ( ! wp_doing_ajax() || ! isset( $_POST['optikit_transfer'], $_POST['optikit_nonce'], $_POST['order_id'] ) || '1' !== sanitize_key( wp_unslash( $_POST['optikit_transfer'] ) ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$order_id = absint( wp_unslash( $_POST['order_id'] ) );
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['optikit_nonce'] ) ), 'optikit_refund_transfer_' . $order_id ) ) {
			return;
		}
		$refund = wc_get_order( (int) $refund_id );
		$order  = wc_get_order( $order_id );
		if ( ! $refund instanceof \WC_Order_Refund || ! $order instanceof \WC_Order || (int) $refund->get_parent_id() !== $order_id ) {
			return;
		}
		$input = array();
		foreach ( array( 'date', 'jy', 'jm', 'jd', 'dest', 'dest_other', 'ref', 'note' ) as $key ) {
			$input[ $key ] = isset( $_POST[ 'optikit_' . $key ] ) ? ( 'note' === $key ? sanitize_textarea_field( wp_unslash( $_POST[ 'optikit_' . $key ] ) ) : sanitize_text_field( wp_unslash( $_POST[ 'optikit_' . $key ] ) ) ) : '';
		}
		$record = self::build_record( $order, $input, (string) wc_format_decimal( $refund->get_amount() ), (int) $refund_id );
		if ( is_string( $record ) ) {
			// The refund exists already: keep the transfer with today's date rather than lose it.
			$input['date'] = gmdate( 'Y-m-d' );
			$input['jy']   = '';
			$record        = self::build_record( $order, $input, (string) wc_format_decimal( $refund->get_amount() ), (int) $refund_id );
		}
		if ( is_array( $record ) ) {
			self::add_transfer( $order, $record );
			return;
		}
		/* translators: %s: reason. */
		$order->add_order_note( sprintf( __( 'The bank transfer of this refund was not recorded: %s', 'optikit' ), $record ), 0, true );
	}

	/**
	 * Checks the AJAX request of the box; the order or a JSON error.
	 *
	 * @return \WC_Order
	 */
	private static function ajax_order(): \WC_Order {
		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
		if ( ! current_user_can( 'manage_woocommerce' ) || ! check_ajax_referer( 'optikit_refund_transfer_' . $order_id, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'optikit' ) ), 403 );
		}
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order || 'shop_order' !== $order->get_type() ) {
			wp_send_json_error( array( 'message' => __( 'Order not found.', 'optikit' ) ), 404 );
		}
		return $order;
	}

	/**
	 * AJAX: "Record bank refund" (a transfer without a WooCommerce refund).
	 *
	 * @return void
	 */
	public function ajax_record(): void {
		$order = self::ajax_order();
		$input = array();
		// Nonce checked in ajax_order().
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		foreach ( array( 'amount', 'date', 'jy', 'jm', 'jd', 'dest', 'dest_other', 'ref', 'note' ) as $key ) {
			$input[ $key ] = isset( $_POST[ $key ] ) ? ( 'note' === $key ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : '';
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$record = self::build_record( $order, $input, '', 0 );
		if ( is_string( $record ) ) {
			wp_send_json_error( array( 'message' => $record ), 400 );
		}
		self::add_transfer( $order, $record );
		wp_send_json_success();
	}

	/**
	 * AJAX: deletes a record.
	 *
	 * @return void
	 */
	public function ajax_delete(): void {
		$order = self::ajax_order();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in ajax_order().
		$id   = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		$list = self::transfers( $order );
		$keep = array();
		$gone = null;
		foreach ( $list as $record ) {
			if ( (string) $record['id'] === $id ) {
				$gone = $record;
				continue;
			}
			$keep[] = $record;
		}
		if ( null === $gone ) {
			wp_send_json_error( array( 'message' => __( 'Record not found.', 'optikit' ) ), 404 );
		}
		$order->update_meta_data( self::TRANSFERS, $keep );
		/* translators: 1: amount, 2: date. */
		$order->add_order_note( sprintf( __( 'Bank refund transfer record deleted: %1$s on %2$s.', 'optikit' ), self::record_amount( $gone, false ), self::record_date( $gone ) ), 0, true );
		$order->save();
		wp_send_json_success();
	}

	/*
	 * ---------------------------------------------------------------------
	 * Customer display
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Thank-you page and My Account › View order: masked details and the
	 * transfer lines (once per order and request).
	 *
	 * @param mixed $order Order or order id (woocommerce_thankyou).
	 * @return void
	 */
	public function customer_details( $order ): void {
		if ( is_numeric( $order ) ) {
			$order = wc_get_order( (int) $order );
		}
		if ( ! $order instanceof \WC_Order || isset( $this->shown[ $order->get_id() ] ) ) {
			return;
		}
		$this->shown[ $order->get_id() ] = true;

		$found     = self::details_for( $order );
		$details   = $found['details'];
		$transfers = (bool) $this->setting( 'records' ) ? self::transfers( $order ) : array();
		$own       = 'account' === $found['source'] && get_current_user_id() === (int) $order->get_customer_id();
		if ( array() === $details && array() === $transfers && ! $own ) {
			return;
		}
		echo '<section class="woocommerce-refund-bank-details optikit-refund-details">';
		echo '<h2 class="woocommerce-column__title">' . esc_html__( 'Bank details for refunds', 'optikit' ) . '</h2>';
		if ( array() !== $details ) {
			echo '<table class="woocommerce-table shop_table optikit-refund-details__table"><tbody>';
			foreach ( $details as $field => $value ) {
				$dir = 'holder' === $field ? 'auto' : 'ltr';
				echo '<tr><th scope="row">' . esc_html( self::title( $field ) ) . '</th><td><bdi dir="' . esc_attr( $dir ) . '">' . esc_html( self::display( $field, $value, false ) ) . '</bdi></td></tr>';
			}
			echo '</tbody></table>';
		}
		if ( $own ) {
			echo '<p><a href="' . esc_url( self::account_url() ) . '">' . esc_html( array() === $details ? __( 'Add bank details for refunds', 'optikit' ) : __( 'Change bank details', 'optikit' ) ) . '</a></p>';
		}
		if ( array() !== $transfers ) {
			echo '<ul class="optikit-refund-details__transfers">';
			foreach ( $transfers as $record ) {
				echo '<li>' . esc_html( self::record_line( $record ) ) . '</li>';
			}
			echo '</ul>';
		}
		echo '</section>';
	}

	/**
	 * Order e-mails: masked details (or none) and the transfer lines.
	 *
	 * @param mixed $order         Order.
	 * @param mixed $sent_to_admin Whether the e-mail goes to the admin.
	 * @param mixed $plain_text    Plain-text e-mail.
	 * @return void
	 */
	public function email_details( $order, $sent_to_admin = false, $plain_text = false ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		$details   = 'hidden' === $this->setting( 'emails' ) ? array() : self::details_for( $order )['details'];
		$transfers = (bool) $this->setting( 'records' ) ? self::transfers( $order ) : array();
		if ( array() === $details && array() === $transfers ) {
			return;
		}
		if ( $plain_text ) {
			echo "\n" . esc_html( wc_strtoupper( __( 'Bank details for refunds', 'optikit' ) ) ) . "\n\n";
			foreach ( $details as $field => $value ) {
				echo esc_html( self::title( $field ) . ': ' . self::display( $field, $value, false ) ) . "\n";
			}
			foreach ( $transfers as $record ) {
				echo esc_html( self::record_line( $record ) ) . "\n";
			}
			return;
		}
		echo '<h2>' . esc_html__( 'Bank details for refunds', 'optikit' ) . '</h2><ul>';
		foreach ( $details as $field => $value ) {
			$dir = 'holder' === $field ? 'auto' : 'ltr';
			echo '<li><strong>' . esc_html( self::title( $field ) ) . ':</strong> <bdi dir="' . esc_attr( $dir ) . '" style="white-space:nowrap">' . esc_html( self::display( $field, $value, false ) ) . '</bdi></li>';
		}
		foreach ( $transfers as $record ) {
			echo '<li>' . esc_html( self::record_line( $record ) ) . '</li>';
		}
		echo '</ul>';
	}

	/*
	 * ---------------------------------------------------------------------
	 * Admin: order screen
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Order edit screen ids (HPOS and legacy).
	 *
	 * @return array<int, string>
	 */
	private static function order_screens(): array {
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = (string) wc_get_page_screen_id( 'shop-order' );
		}
		return array_values( array_unique( $screens ) );
	}

	/**
	 * Whether the current admin screen edits an order (asset loading).
	 *
	 * @return bool
	 */
	public function is_order_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return null !== $screen && in_array( $screen->id, self::order_screens(), true );
	}

	/**
	 * Adds the meta box on both order screens.
	 *
	 * @return void
	 */
	public function add_box(): void {
		foreach ( self::order_screens() as $screen ) {
			add_meta_box( 'optikit-refund-bank-details', __( 'Refund bank details', 'optikit' ), array( $this, 'render_box' ), $screen, 'normal', 'default' );
		}
	}

	/**
	 * The meta box (own file, loaded only here).
	 *
	 * @param mixed $post_or_order WP_Post (legacy screen) or WC_Order (HPOS).
	 * @return void
	 */
	public function render_box( $post_or_order ): void {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order instanceof \WP_Post ? $post_or_order->ID : 0 );
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		$module    = $this;
		$full      = current_user_can( 'manage_woocommerce' );
		$found     = self::details_for( $order );
		$transfers = self::transfers( $order );
		require __DIR__ . '/views/admin-box.php';
	}

	/**
	 * Saves a guest order's details edited in the box (WooCommerce checked
	 * its order nonce and the edit capability before this action).
	 *
	 * @param mixed $order_id Order id.
	 * @return void
	 */
	public function admin_save( $order_id ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified the woocommerce_meta_nonce before woocommerce_process_shop_order_meta.
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST['optikit_refund_guest'] ) ) {
			return;
		}
		$posted = array();
		foreach ( array_keys( self::META ) as $field ) {
			$posted[ $field ] = isset( $_POST[ 'optikit_refund_' . $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'optikit_refund_' . $field ] ) ) : '';
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$order = wc_get_order( (int) $order_id );
		if ( ! $order instanceof \WC_Order || (int) $order->get_customer_id() > 0 ) {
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
	 * Admin: user profile
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Whether the current user may see and edit a user's details.
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	private static function can_manage_user( int $user_id ): bool {
		return current_user_can( 'manage_woocommerce' ) && current_user_can( 'edit_user', $user_id );
	}

	/**
	 * Profile fields (store managers only; own file).
	 *
	 * @param mixed $user User being edited.
	 * @return void
	 */
	public function profile_fields( $user ): void {
		if ( ! $user instanceof \WP_User || ! self::can_manage_user( (int) $user->ID ) ) {
			return;
		}
		$module  = $this;
		$details = self::account_details( (int) $user->ID );
		require __DIR__ . '/views/profile.php';
	}

	/**
	 * Validates the profile fields (core verified the update-user nonce).
	 *
	 * @param mixed $errors Errors.
	 * @param mixed $update Whether an existing user is updated.
	 * @param mixed $user   User data (stdClass with ID).
	 * @return void
	 */
	public function profile_validate( $errors, $update = false, $user = null ): void {
		$this->profile_pending = null;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core verified the update-user_{id} nonce on the profile screen.
		if ( ! $errors instanceof \WP_Error || ! $update || ! is_object( $user ) || ! isset( $user->ID, $_POST['optikit_refund_profile'] ) || ! self::can_manage_user( (int) $user->ID ) ) {
			return;
		}
		$values = array();
		foreach ( array_keys( self::META ) as $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- See above.
			$value = isset( $_POST[ 'optikit_refund_' . $field ] ) ? self::normalize( $field, sanitize_text_field( wp_unslash( $_POST[ 'optikit_refund_' . $field ] ) ) ) : '';
			if ( '' === $value ) {
				continue;
			}
			$message = self::error( $field, $value, self::title( $field ) );
			if ( '' !== $message ) {
				$errors->add( 'optikit_refund_' . $field, $message, array( 'form-field' => 'optikit_refund_' . $field ) );
				continue;
			}
			$values[ $field ] = $value;
		}
		if ( ! $errors->has_errors() ) {
			$this->profile_pending = $values;
		}
	}

	/**
	 * Saves the validated profile fields.
	 *
	 * @param mixed $user_id User id.
	 * @return void
	 */
	public function profile_save( $user_id ): void {
		if ( null === $this->profile_pending || ! self::can_manage_user( (int) $user_id ) ) {
			return;
		}
		self::save_account( (int) $user_id, $this->profile_pending );
		$this->profile_pending = null;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Privacy
	 * ---------------------------------------------------------------------
	 */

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
	 * Export items of details.
	 *
	 * @param array<string, string> $details Details.
	 * @return array<int, array{name: string, value: string}>
	 */
	private static function export_items( array $details ): array {
		$items = array();
		foreach ( $details as $field => $value ) {
			$items[] = array(
				'name'  => self::title( $field ),
				'value' => self::display( $field, $value, true ),
			);
		}
		return $items;
	}

	/**
	 * Personal data exporter: account details, guest order details and
	 * transfer records, in full (the data subject gets their own data).
	 *
	 * @param string $email E-mail address.
	 * @param int    $page  Page.
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	public function export( $email, $page = 1 ): array {
		$email = (string) $email;
		$data  = array();
		$user  = get_user_by( 'email', $email );
		if ( 1 === (int) $page && $user instanceof \WP_User ) {
			$details = self::account_details( (int) $user->ID );
			if ( array() !== $details ) {
				$data[] = array(
					'group_id'    => 'optikit-refund-bank-details',
					'group_label' => __( 'Bank details for refunds', 'optikit' ),
					'item_id'     => 'account',
					'data'        => array_merge(
						array(
							array(
								'name'  => __( 'Saved on', 'optikit' ),
								'value' => __( 'Your account', 'optikit' ),
							),
						),
						self::export_items( $details )
					),
				);
			}
		}
		$orders = self::orders_of( $email, (int) $page );
		foreach ( $orders as $order ) {
			$items = self::export_items( self::order_details( $order ) );
			foreach ( self::transfers( $order ) as $record ) {
				$items[] = array(
					'name'  => __( 'Refund transfer', 'optikit' ),
					'value' => self::record_line( $record ) . ( ! empty( $record['erased'] ) ? '' : ' (' . self::record_destination( $record, true ) . ')' ),
				);
			}
			if ( array() === $items ) {
				continue;
			}
			array_unshift(
				$items,
				array(
					'name'  => __( 'Order number', 'optikit' ),
					'value' => $order->get_order_number(),
				)
			);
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
	 * Masks the destination snapshots of an order's records (amount, date,
	 * reference and note stay as accounting records). Saves the meta.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool Whether something changed.
	 */
	private static function mask_transfers( \WC_Order $order ): bool {
		$list    = self::transfers( $order );
		$changed = false;
		foreach ( $list as $i => $record ) {
			if ( ! empty( $record['erased'] ) ) {
				continue;
			}
			$list[ $i ]['dest']   = Iran_Bank::mask( (string) $record['dest'] );
			$list[ $i ]['holder'] = '';
			$list[ $i ]['erased'] = true;
			$changed              = true;
		}
		if ( $changed ) {
			$order->update_meta_data( self::TRANSFERS, $list );
			$order->save_meta_data();
		}
		return $changed;
	}

	/**
	 * Personal data eraser (an admin processes an erasure request): removes
	 * the account and guest order details, masks the records' destinations.
	 *
	 * @param string $email E-mail address.
	 * @param int    $page  Page.
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public function erase( $email, $page = 1 ): array {
		$email    = (string) $email;
		$removed  = false;
		$retained = false;
		$user     = get_user_by( 'email', $email );
		if ( 1 === (int) $page && $user instanceof \WP_User && array() !== self::account_details( (int) $user->ID ) ) {
			self::save_account( (int) $user->ID, array() );
			$removed = true;
		}
		$orders = self::orders_of( $email, (int) $page );
		foreach ( $orders as $order ) {
			$removed = self::erase_order_details( $order ) || $removed;
			if ( self::mask_transfers( $order ) ) {
				$removed  = true;
				$retained = true;
			}
		}
		$messages = array();
		if ( $retained ) {
			$messages[] = __( 'Refund transfer records were kept as accounting records; their bank numbers were masked and the account holder removed.', 'optikit' );
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => $retained,
			'messages'       => $messages,
			'done'           => count( $orders ) < 10,
		);
	}

	/**
	 * WooCommerce order anonymisation: guest details removed, records masked.
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public function anonymise_order( $order ): void {
		if ( $order instanceof \WC_Order ) {
			self::erase_order_details( $order );
			self::mask_transfers( $order );
		}
	}

	/**
	 * A user is deleted: WordPress removes the user meta; the records on the
	 * user's orders are masked.
	 *
	 * @param mixed $user_id User id.
	 * @return void
	 */
	public function user_deleted( $user_id ): void {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return;
		}
		for ( $page = 1; $page <= 100; $page++ ) {
			$orders = wc_get_orders(
				array(
					'limit'       => 50,
					'page'        => $page,
					'customer_id' => (int) $user_id,
					'type'        => 'shop_order',
				)
			);
			$orders = is_array( $orders ) ? $orders : array();
			foreach ( $orders as $order ) {
				self::mask_transfers( $order );
			}
			if ( count( $orders ) < 50 ) {
				return;
			}
		}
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
				'<p>' . esc_html__( 'We ask for the bank account a refund would be paid to (account holder name and Sheba number, possibly a bank card number). If you have an account, these details are saved on your account, where you can change or remove them at any time; if you order as a guest, they are saved with that order. We use them only to pay refunds. They are shown in full only to our store managers. When we refund money by bank transfer we keep a record of the amount, date, destination account and bank reference with the order. The details are not erased automatically; you can ask us to erase your personal data at any time, in which case the bank details are removed and the account numbers in refund records are masked.', 'optikit' ) . '</p>'
			);
		}
	}
}
