<?php
/**
 * Invoices module: printable invoices for WooCommerce orders (ADR-0057).
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Languages;
use Optikit\Core\Module;
use Optikit\I18n\Jalali;
use Optikit\Invoices\Access;
use Optikit\Invoices\Buyer_Fields;
use Optikit\Invoices\Numbering;
use Optikit\Invoices\Paper_Invoice;
use Optikit\Invoices\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires the invoice pieces into WooCommerce: numbers when an order is paid,
 * the printable page, customer and admin buttons, the optional buyer fields
 * and the privacy tools. The pieces live in `src/Invoices/`.
 */
final class Invoices extends Module {

	/**
	 * Option of the one-time import from the standalone plugin, removed in
	 * 1.18.0 (R132); only deleted, never written.
	 */
	const LEGACY_IMPORT_STATE = 'optikit_invoices_legacy_import';

	/**
	 * Orders whose customer button was printed in this request.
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
		add_action( 'woocommerce_order_status_changed', array( $this, 'status_changed' ), 10, 4 );
		add_action( 'template_redirect', array( $this, 'serve_page' ), 1 );
		// Customers: My Account orders list, view order, thank-you page (classic and block confirmation).
		add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'account_action' ), 10, 2 );
		add_action( 'woocommerce_order_details_before_order_table', array( $this, 'customer_button' ), 5 );
		add_action( 'woocommerce_thankyou', array( $this, 'customer_button' ), 5 );
		// Admin: order screen box, list action, bulk print.
		add_action( 'add_meta_boxes', array( $this, 'add_box' ), 30 );
		add_filter( 'woocommerce_admin_order_actions', array( $this, 'list_action' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'list_assets' ) );
		foreach ( array( 'edit-shop_order', 'woocommerce_page_wc-orders' ) as $screen ) {
			add_filter( 'bulk_actions-' . $screen, array( $this, 'bulk_actions' ) );
			add_filter( 'handle_bulk_actions-' . $screen, array( $this, 'handle_bulk' ), 10, 3 );
		}
		// Paper invoice request (any language); orders that have one keep showing it when the option is turned off.
		$paper         = true === $this->setting( 'paper_invoice' );
		$paper_invoice = new Paper_Invoice();
		$paper_invoice->register_display();
		if ( $paper ) {
			$paper_invoice->register_checkout();
		}
		// Buyer identity fields (Iran, Persian sites), optionally tied to the paper invoice request.
		add_filter( 'woocommerce_admin_billing_fields', array( $this, 'admin_billing_fields' ), 20, 2 );
		if ( $this->buyer_fields_active() ) {
			( new Buyer_Fields(
				true === $this->setting( 'buyer_company_required' ),
				$paper && true === $this->setting( 'buyer_paper_only' ),
				$paper && true === $this->setting( 'buyer_paper_required' )
			) )->register_checkout();
		}
		// Privacy.
		add_filter( 'wp_privacy_personal_data_exporters', array( Buyer_Fields::class, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( Buyer_Fields::class, 'register_eraser' ) );
		add_action( 'woocommerce_privacy_remove_order_personal_data', array( $this, 'anonymise_order' ) );
		add_action( 'admin_init', array( $this, 'privacy_policy' ) );
	}

	/**
	 * Turning the module on: create the numbers table.
	 *
	 * @return void
	 */
	public function on_enable(): void {
		Numbering::install();
	}

	/**
	 * Newer module version: bring the table up to date.
	 *
	 * @param string $from Stored module version.
	 * @return void
	 */
	public function migrate( string $from ): void {
		Numbering::install();
		// 1.0.1: the one-time import from the standalone plugin was removed (R132); drop its leftover state.
		delete_option( self::LEGACY_IMPORT_STATE );
	}

	/**
	 * Plugin deleted and data not kept: the numbers table, the buyer fields
	 * and paper invoice requests on orders and the leftover state of the
	 * removed import (R132).
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
		global $wpdb;
		Numbering::drop();
		delete_option( self::LEGACY_IMPORT_STATE );
		$keys   = array_values( Buyer_Fields::META );
		$keys[] = Paper_Invoice::META;
		$tables = array( $wpdb->postmeta, $wpdb->prefix . 'wc_orders_meta' );
		foreach ( $tables as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall: one-time cleanup of our own meta keys.
			if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
				continue;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Uninstall: one-time cleanup of our own meta keys; the table name comes from $wpdb.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE meta_key IN (%s, %s, %s, %s, %s)", $keys[0], $keys[1], $keys[2], $keys[3], $keys[4] ) );
		}
	}

	/**
	 * Whether the buyer fields are asked at checkout: the setting is on and
	 * the site is Persian.
	 *
	 * @return bool
	 */
	private function buyer_fields_active(): bool {
		return true === $this->setting( 'buyer_fields' ) && Languages::site_matches( array( 'fa' ) );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Numbers
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Assigns the invoice number of a paid order (once).
	 *
	 * @param \WC_Order $order Order.
	 * @return array{order_id: int, period: int, seq: int, prefix: string, source: string, created_at: string, number: string, issued: int}|null
	 */
	public function assign( \WC_Order $order ): ?array {
		$now    = time();
		$period = true === $this->setting( 'yearly_reset' ) ? (int) Jalali::format( 'Y', $now, wp_timezone() ) : 0;
		return Numbering::assign( (int) $order->get_id(), (string) $this->setting( 'prefix' ), (int) $this->setting( 'start_number' ), $period, $now );
	}

	/**
	 * An order reached a paid status (Processing, Completed, …): assign its number.
	 *
	 * @param mixed $order_id Order id.
	 * @param mixed $from     Old status.
	 * @param mixed $to       New status.
	 * @param mixed $order    Order.
	 * @return void
	 */
	public function status_changed( $order_id, $from, $to, $order = null ): void {
		if ( ! in_array( (string) $to, wc_get_is_paid_statuses(), true ) ) {
			return;
		}
		$order = $order instanceof \WC_Order ? $order : wc_get_order( is_numeric( $order_id ) ? (int) $order_id : 0 );
		if ( $order instanceof \WC_Order && 'shop_order' === $order->get_type() ) {
			$this->assign( $order );
		}
	}

	/**
	 * The printable page.
	 *
	 * @return void
	 */
	public function serve_page(): void {
		if ( array() === Page::requested_ids() ) {
			return;
		}
		( new Page( $this->settings, array( $this, 'assign' ), dirname( (string) $this->meta['file'] ) ) )->maybe_serve();
	}

	/*
	 * ---------------------------------------------------------------------
	 * Customer buttons
	 * ---------------------------------------------------------------------
	 */

	/**
	 * "Invoice" in the actions of the My Account orders list.
	 *
	 * @param mixed $actions Actions.
	 * @param mixed $order   Order.
	 * @return mixed
	 */
	public function account_action( $actions, $order ) {
		if ( is_array( $actions ) && $order instanceof \WC_Order && Access::invoiceable( $order ) ) {
			$actions['optikit-invoice'] = array(
				'url'  => Access::customer_url( $order ),
				'name' => __( 'Invoice', 'optikit' ),
			);
		}
		return $actions;
	}

	/**
	 * "Invoice" button on the view-order and thank-you pages, once per order.
	 *
	 * @param mixed $order Order or order id.
	 * @return void
	 */
	public function customer_button( $order ): void {
		$order = $order instanceof \WC_Order ? $order : wc_get_order( is_numeric( $order ) ? (int) $order : 0 );
		if ( ! $order instanceof \WC_Order || isset( $this->shown[ $order->get_id() ] ) || ! Access::invoiceable( $order ) ) {
			return;
		}
		$this->shown[ $order->get_id() ] = true;
		echo '<p class="optikit-invoice-link"><a class="button" href="' . esc_url( Access::customer_url( $order ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Invoice', 'optikit' ) . '</a></p>';
	}

	/*
	 * ---------------------------------------------------------------------
	 * Admin
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Order edit screens (HPOS and legacy).
	 *
	 * @return array<int, string>
	 */
	private static function order_screens(): array {
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}
		return array_values( array_unique( $screens ) );
	}

	/**
	 * Adds the Invoice box to the order screen.
	 *
	 * @return void
	 */
	public function add_box(): void {
		if ( ! current_user_can( Access::MANAGE ) ) {
			return;
		}
		foreach ( self::order_screens() as $screen ) {
			add_meta_box( 'optikit-invoice', __( 'Invoice', 'optikit' ), array( $this, 'render_box' ), $screen, 'side', 'default' );
		}
	}

	/**
	 * The Invoice box: number, date and the print button.
	 *
	 * @param mixed $post_or_order Post (legacy) or order (HPOS).
	 * @return void
	 */
	public function render_box( $post_or_order ): void {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order instanceof \WP_Post ? $post_or_order->ID : 0 );
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		$invoice = Numbering::find( (int) $order->get_id() );
		if ( null !== $invoice ) {
			/* translators: 1: invoice number, 2: date. */
			echo '<p>' . esc_html( sprintf( __( 'Invoice %1$s, issued %2$s', 'optikit' ), $invoice['number'], wp_date( (string) get_option( 'date_format', 'Y-m-d' ), $invoice['issued'] ) ) ) . '</p>';
		} elseif ( $order->is_paid() ) {
			echo '<p>' . esc_html__( 'The number is assigned when the invoice is opened.', 'optikit' ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'An invoice is issued once the order is paid (Processing or Completed).', 'optikit' ) . '</p>';
			return;
		}
		echo '<p><a class="button" href="' . esc_url( Access::admin_url( array( (int) $order->get_id() ) ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Print invoice', 'optikit' ) . '</a></p>';
	}

	/**
	 * "Invoice" in the actions column of the orders list.
	 *
	 * @param mixed $actions Actions.
	 * @param mixed $order   Order.
	 * @return mixed
	 */
	public function list_action( $actions, $order ) {
		if ( is_array( $actions ) && $order instanceof \WC_Order && current_user_can( Access::MANAGE ) && Access::invoiceable( $order ) ) {
			$actions['optikit-invoice'] = array(
				'url'    => Access::admin_url( array( (int) $order->get_id() ) ),
				'name'   => __( 'Print invoice', 'optikit' ),
				'action' => 'optikit-invoice',
			);
		}
		return $actions;
	}

	/**
	 * Icon of the list action and new-tab links (orders list only).
	 *
	 * @param mixed $hook Admin page hook.
	 * @return void
	 */
	public function list_assets( $hook ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || ! in_array( $screen->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
			return;
		}
		wp_register_style( 'optikit-invoices-admin', false, array(), OPTIKIT_VERSION );
		wp_enqueue_style( 'optikit-invoices-admin' );
		wp_add_inline_style( 'optikit-invoices-admin', '.wc-action-button-optikit-invoice::after{font-family:dashicons!important;content:"\f497"!important}' );
		wp_register_script( 'optikit-invoices-admin', false, array(), OPTIKIT_VERSION, true );
		wp_enqueue_script( 'optikit-invoices-admin' );
		wp_add_inline_script( 'optikit-invoices-admin', "document.querySelectorAll('.wc-action-button-optikit-invoice').forEach(function(a){a.target='_blank';a.rel='noopener';});" );
	}

	/**
	 * "Print invoices" bulk action.
	 *
	 * @param mixed $actions Bulk actions.
	 * @return mixed
	 */
	public function bulk_actions( $actions ) {
		if ( is_array( $actions ) && current_user_can( Access::MANAGE ) ) {
			$actions['optikit_print_invoices'] = __( 'Print invoices', 'optikit' );
		}
		return $actions;
	}

	/**
	 * Bulk action: opens the page with the chosen orders' invoices
	 * (orders without an invoice are skipped there).
	 *
	 * @param mixed $redirect Redirect URL.
	 * @param mixed $action   Action.
	 * @param mixed $ids      Order ids.
	 * @return mixed
	 */
	public function handle_bulk( $redirect, $action, $ids ) {
		if ( 'optikit_print_invoices' !== $action || ! is_array( $ids ) || ! current_user_can( Access::MANAGE ) ) {
			return $redirect;
		}
		$ids = array_slice( array_values( array_filter( array_map( 'absint', $ids ) ) ), 0, Page::MAX_ORDERS );
		return array() === $ids ? $redirect : Access::admin_url( $ids );
	}

	/**
	 * Buyer fields with the billing address of the order screen, when they
	 * are asked at checkout or the order has them.
	 *
	 * @param mixed $fields  Billing fields.
	 * @param mixed $order   Order (WooCommerce 8.6+).
	 * @param mixed $context view | edit.
	 * @return mixed
	 */
	public function admin_billing_fields( $fields, $order = null, $context = 'edit' ) {
		if ( $this->buyer_fields_active() || ( $order instanceof \WC_Order && array() !== Buyer_Fields::values( $order ) ) ) {
			return Buyer_Fields::admin_fields( $fields );
		}
		return $fields;
	}

	/**
	 * WooCommerce removes personal data from an order: the buyer fields too.
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public function anonymise_order( $order ): void {
		Buyer_Fields::erase_order( $order );
	}

	/**
	 * Suggested privacy policy text.
	 *
	 * @return void
	 */
	public function privacy_policy(): void {
		$buyer = $this->buyer_fields_active();
		$paper = true === $this->setting( 'paper_invoice' );
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) || ( ! $buyer && ! $paper ) ) {
			return;
		}
		$text = '';
		if ( $buyer ) {
			$text .= '<p>' . esc_html__( 'When you buy from Iran, you may give your national code, the national ID of your company, an economic code and a registration number at checkout. We print them on your invoice and keep them with your order. They are included when you ask for an export or erasure of your personal data.', 'optikit' ) . '</p>';
		}
		if ( $paper ) {
			$text .= '<p>' . esc_html__( 'When you ask for a paper invoice at checkout, we keep that request with your order. It is included when you ask for an export or erasure of your personal data.', 'optikit' ) . '</p>';
		}
		wp_add_privacy_policy_content( __( 'OptiKit Invoices', 'optikit' ), $text );
	}
}
