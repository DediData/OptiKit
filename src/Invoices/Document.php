<?php
/**
 * View model of one printed invoice (ADR-0057).
 *
 * @package Optikit
 */

namespace Optikit\Invoices;

use Optikit\I18n\Digits;
use Optikit\I18n\Jalali;
use Optikit\I18n\Persian_Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds everything the template prints, computed once: parties, lines,
 * totals and texts. The template contains no business logic.
 *
 * Amounts are WooCommerce's own, excluding tax: each line shows quantity,
 * unit price (line subtotal / quantity), the discount of the line and the
 * line total after discount; the totals add shipping, every fee and the tax
 * of each rate to reach the order total, then list refunds and the net total.
 */
final class Document {

	/**
	 * Iran layout (Persian sites).
	 */
	const IRAN = 'iran';

	/**
	 * Standard international layout.
	 */
	const STANDARD = 'standard';

	/**
	 * Module settings.
	 *
	 * @var array<string, mixed>
	 */
	private $settings;

	/**
	 * Layout.
	 *
	 * @var string
	 */
	private $layout;

	/**
	 * Currency of the order being built.
	 *
	 * @var string
	 */
	private $currency = '';

	/**
	 * Creates the builder.
	 *
	 * @param array<string, mixed> $settings Module settings.
	 * @param string               $layout   iran | standard.
	 */
	public function __construct( array $settings, string $layout ) {
		$this->settings = $settings;
		$this->layout   = self::IRAN === $layout ? self::IRAN : self::STANDARD;
	}

	/**
	 * Layout for the site language: Iran for Persian, Standard otherwise
	 * (filter `optikit_invoice_layout`).
	 *
	 * @return string
	 */
	public static function site_layout(): string {
		$layout = \Optikit\Core\Languages::site_matches( array( 'fa' ) ) ? self::IRAN : self::STANDARD;
		/**
		 * Filters the invoice layout.
		 *
		 * @param string $layout iran | standard.
		 */
		$filtered = apply_filters( 'optikit_invoice_layout', $layout );
		return self::IRAN === $filtered ? self::IRAN : self::STANDARD;
	}

	/**
	 * The layout of this builder.
	 *
	 * @return string
	 */
	public function layout(): string {
		return $this->layout;
	}

	/**
	 * One setting as a string.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private function text( string $key ): string {
		return isset( $this->settings[ $key ] ) && is_scalar( $this->settings[ $key ] ) ? trim( (string) $this->settings[ $key ] ) : '';
	}

	/**
	 * Digits for display: Persian digits on the Iran layout.
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	public function digits( string $text ): string {
		return self::IRAN === $this->layout ? Digits::to_persian( $text ) : $text;
	}

	/**
	 * Digits of a code (invoice number, SKU): a code with Latin letters keeps
	 * its Latin digits, so it reads the same as on labels and in other systems.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	public function code( string $code ): string {
		return 1 === preg_match( '/[A-Za-z]/', $code ) ? $code : $this->digits( $code );
	}

	/**
	 * A formatted amount (HTML from wc_price, digits localized).
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	public function money( float $amount ): string {
		$html = (string) wc_price( $amount, array( 'currency' => $this->currency ) );
		return self::IRAN === $this->layout ? Digits::html( $html, array( Digits::class, 'to_persian_number' ) ) : $html;
	}

	/**
	 * A date for display: Jalali with Persian digits on the Iran layout, the
	 * site's date format otherwise.
	 *
	 * @param int $time Unix time.
	 * @return string
	 */
	public function date( int $time ): string {
		if ( $time <= 0 ) {
			return '';
		}
		if ( self::IRAN === $this->layout ) {
			return Jalali::format( 'Y/m/d', $time, wp_timezone(), true );
		}
		return (string) wp_date( (string) get_option( 'date_format', 'Y-m-d' ), $time );
	}

	/**
	 * Builds the document of an order.
	 *
	 * @param \WC_Order                                                       $order   Order.
	 * @param array{number: string, issued: int, order_id: int, period?: int} $invoice Invoice row (Numbering::find()).
	 * @return array<string, mixed>
	 */
	public function build( \WC_Order $order, array $invoice ): array {
		$this->currency = (string) $order->get_currency();
		$iran           = self::IRAN === $this->layout;
		$lines          = $this->lines( $order );
		$has_discount   = false;
		foreach ( $lines as $line ) {
			if ( abs( $line['discount'] ) >= 0.005 ) {
				$has_discount = true;
			}
		}
		$created = $order->get_date_created();
		$doc     = array(
			'layout'       => $this->layout,
			'title'        => __( 'Invoice', 'optikit' ),
			'number'       => $this->code( (string) $invoice['number'] ),
			'date'         => $this->date( (int) $invoice['issued'] ),
			'order_number' => $this->digits( (string) $order->get_order_number() ),
			'order_date'   => null === $created ? '' : $this->date( $created->getTimestamp() ),
			'logo'         => $this->text( 'logo' ),
			'stamp'        => $this->text( 'stamp' ),
			'seller'       => $this->seller(),
			'buyer'        => $this->buyer( $order ),
			'lines'        => $lines,
			'show_sku'     => true === ( isset( $this->settings['show_sku'] ) ? $this->settings['show_sku'] : true ),
			'has_discount' => $has_discount,
			'totals'       => $this->totals( $order, $lines ),
			'payment'      => (string) $order->get_payment_method_title(),
			'note'         => (string) $order->get_customer_note(),
			'words'        => $iran ? $this->words( (float) $order->get_total() ) : '',
			'footer'       => $this->text( 'footer_note' ),
			'signatures'   => $iran,
			'moadian_note' => $iran && true === ( isset( $this->settings['moadian_note'] ) ? $this->settings['moadian_note'] : true ),
		);
		/**
		 * Filters the invoice document before it is printed.
		 *
		 * @param mixed     $doc   Document.
		 * @param \WC_Order $order Order.
		 */
		$filtered = apply_filters( 'optikit_invoice_document', $doc, $order );
		return is_array( $filtered ) ? $filtered : $doc;
	}

	/**
	 * Item lines.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<int, array{no: string, name: string, meta: string, sku: string, qty: string, quantity: float, unit: float, discount: float, total: float, unit_html: string, discount_html: string, total_html: string}>
	 */
	public function lines( \WC_Order $order ): array {
		$lines = array();
		$no    = 0;
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}
			++$no;
			$quantity = (float) $item->get_quantity();
			$subtotal = (float) $item->get_subtotal();
			$total    = (float) $item->get_total();
			$unit     = 0.0 !== $quantity ? $subtotal / $quantity : $subtotal;
			$discount = $subtotal - $total;
			$product  = $item->get_product();
			$sku      = $product instanceof \WC_Product ? (string) $product->get_sku() : '';
			$meta     = (string) wc_display_item_meta(
				$item,
				array(
					'before'       => '',
					'after'        => '',
					'separator'    => ' · ',
					'echo'         => false,
					'autop'        => false,
					'label_before' => '',
					'label_after'  => ': ',
				)
			);
			$lines[]  = array(
				'no'            => $this->digits( (string) $no ),
				'name'          => (string) $item->get_name(),
				'meta'          => self::IRAN === $this->layout ? Digits::html( $meta, array( Digits::class, 'to_persian' ) ) : $meta,
				'sku'           => $this->code( $sku ),
				'qty'           => $this->digits( (string) wc_stock_amount( $quantity ) ),
				'quantity'      => $quantity,
				'unit'          => $unit,
				'discount'      => $discount,
				'total'         => $total,
				'unit_html'     => $this->money( $unit ),
				'discount_html' => abs( $discount ) >= 0.005 ? $this->money( $discount ) : '',
				'total_html'    => $this->money( $total ),
			);
		}
		return $lines;
	}

	/**
	 * Totals rows: subtotal (after line discounts), shipping, fees, tax per
	 * rate, total, then refunds and the net total.
	 *
	 * @param \WC_Order                       $order Order.
	 * @param array<int, array{total: float}> $lines Lines.
	 * @return array<int, array{label: string, amount: float, html: string, kind: string}>
	 */
	public function totals( \WC_Order $order, array $lines ): array {
		$rows     = array();
		$subtotal = 0.0;
		foreach ( $lines as $line ) {
			$subtotal += $line['total'];
		}
		$rows[]         = $this->row( __( 'Subtotal', 'optikit' ), $subtotal, 'subtotal' );
		$shipping_items = $order->get_items( 'shipping' );
		if ( array() !== $shipping_items ) {
			$names = array();
			foreach ( $shipping_items as $shipping ) {
				$names[] = (string) $shipping->get_name();
			}
			/* translators: %s: shipping method names. */
			$rows[] = $this->row( sprintf( __( 'Shipping (%s)', 'optikit' ), implode( ', ', array_filter( $names ) ) ), (float) $order->get_shipping_total(), 'shipping' );
		}
		foreach ( $order->get_fees() as $fee ) {
			$rows[] = $this->row( (string) $fee->get_name(), (float) $fee->get_total(), 'fee' );
		}
		foreach ( $order->get_tax_totals() as $tax ) {
			$label   = isset( $tax->label ) ? (string) $tax->label : __( 'Tax', 'optikit' );
			$rate_id = isset( $tax->rate_id ) ? (int) $tax->rate_id : 0;
			$percent = $rate_id > 0 ? (string) \WC_Tax::get_rate_percent( $rate_id ) : '';
			if ( '' !== $percent && false === strpos( $label, $percent ) ) {
				$label .= ' (' . $percent . ')';
			}
			$label  = self::IRAN === $this->layout ? str_replace( '%', '٪', $this->digits( $label ) ) : $label;
			$rows[] = $this->row( $label, isset( $tax->amount ) ? (float) $tax->amount : 0.0, 'tax' );
		}
		$total   = (float) $order->get_total();
		$rows[]  = $this->row( __( 'Total', 'optikit' ), $total, 'total' );
		$refunds = $order->get_refunds();
		if ( array() !== $refunds ) {
			foreach ( $refunds as $refund ) {
				$date   = $refund->get_date_created();
				$reason = trim( (string) $refund->get_reason() );
				$label  = null === $date ? __( 'Refund', 'optikit' ) : sprintf(
					/* translators: %s: refund date. */
					__( 'Refund on %s', 'optikit' ),
					$this->date( $date->getTimestamp() )
				);
				if ( '' !== $reason ) {
					$label .= ': ' . $reason;
				}
				$rows[] = $this->row( $label, -abs( (float) $refund->get_amount() ), 'refund' );
			}
			$rows[] = $this->row( __( 'Net total', 'optikit' ), $total - (float) $order->get_total_refunded(), 'net' );
		}
		return $rows;
	}

	/**
	 * One totals row.
	 *
	 * @param string $label  Label.
	 * @param float  $amount Amount.
	 * @param string $kind   Row kind (CSS class).
	 * @return array{label: string, amount: float, html: string, kind: string}
	 */
	private function row( string $label, float $amount, string $kind ): array {
		return array(
			'label'  => $label,
			'amount' => $amount,
			'html'   => $this->money( $amount ),
			'kind'   => $kind,
		);
	}

	/**
	 * Amount in Persian words with the currency name ('' for fractions or
	 * amounts out of range).
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	public function words( float $amount ): string {
		$rounded = round( $amount );
		if ( abs( $amount - $rounded ) >= 0.005 || $rounded < 0 ) {
			return '';
		}
		$words = Persian_Words::number( (int) $rounded );
		if ( '' === $words ) {
			return '';
		}
		$names = array(
			'IRT'  => 'تومان',
			'IRR'  => 'ریال',
			'IRHT' => 'هزار تومان',
			'IRHR' => 'هزار ریال',
		);
		$name  = isset( $names[ $this->currency ] ) ? $names[ $this->currency ] : html_entity_decode( wp_strip_all_tags( get_woocommerce_currency_symbol( $this->currency ) ), ENT_QUOTES, 'UTF-8' );
		return trim( $words . ' ' . $name );
	}

	/**
	 * Seller fields.
	 *
	 * @return array{name: string, fields: array<int, array{label: string, value: string, ltr: bool, wide: bool}>}
	 */
	public function seller(): array {
		$iran     = self::IRAN === $this->layout;
		$name     = $this->text( 'seller_name' );
		$name     = '' !== $name ? $name : (string) get_bloginfo( 'name' );
		$address  = $this->text( 'seller_address' );
		$postcode = '';
		if ( '' === $address && function_exists( 'WC' ) ) {
			$countries = WC()->countries;
			$postcode  = (string) $countries->get_base_postcode();
			$address   = (string) $countries->get_formatted_address(
				array(
					'address_1' => $countries->get_base_address(),
					'address_2' => $countries->get_base_address_2(),
					'city'      => $countries->get_base_city(),
					'state'     => $countries->get_base_state(),
					'postcode'  => $iran ? '' : $postcode,
					'country'   => $countries->get_base_country(),
				),
				"\n"
			);
			$address   = html_entity_decode( wp_strip_all_tags( $address ), ENT_QUOTES, 'UTF-8' );
		}
		$fields = array();
		$this->add( $fields, $iran ? __( 'Economic code', 'optikit' ) : __( 'Tax ID', 'optikit' ), $this->text( 'seller_tax_id' ), true );
		$this->add( $fields, __( 'National ID', 'optikit' ), $this->text( 'seller_national_id' ), true );
		$this->add( $fields, __( 'Registration number', 'optikit' ), $this->text( 'seller_registration' ), true );
		$this->add( $fields, __( 'Address', 'optikit' ), $this->address_text( $address ), false, true );
		if ( $iran ) {
			$this->add( $fields, __( 'Postcode', 'optikit' ), $postcode, true );
		}
		$this->add( $fields, __( 'Phone', 'optikit' ), $this->text( 'seller_phone' ), true );
		$this->add( $fields, __( 'E-mail', 'optikit' ), $this->text( 'seller_email' ), true );
		return array(
			'name'   => $name,
			'fields' => $fields,
		);
	}

	/**
	 * Buyer fields.
	 *
	 * @param \WC_Order $order Order.
	 * @return array{name: string, fields: array<int, array{label: string, value: string, ltr: bool, wide: bool}>}
	 */
	public function buyer( \WC_Order $order ): array {
		$iran    = self::IRAN === $this->layout;
		$person  = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$company = trim( (string) $order->get_billing_company() );
		$name    = '' !== $company ? ( '' !== $person ? $company . ' (' . $person . ')' : $company ) : $person;
		$ids     = Buyer_Fields::values( $order );
		$fields  = array();
		$this->add( $fields, __( 'National code', 'optikit' ), isset( $ids['national_code'] ) ? $ids['national_code'] : '', true );
		$this->add( $fields, __( 'National ID', 'optikit' ), isset( $ids['national_id'] ) ? $ids['national_id'] : '', true );
		$this->add( $fields, __( 'Economic code', 'optikit' ), isset( $ids['economic_code'] ) ? $ids['economic_code'] : '', true );
		$this->add( $fields, __( 'Registration number', 'optikit' ), isset( $ids['registration'] ) ? $ids['registration'] : '', true );
		$billing = $this->order_address( $order, 'billing' );
		$this->add( $fields, __( 'Address', 'optikit' ), $billing, false, true );
		if ( $iran ) {
			$this->add( $fields, __( 'Postcode', 'optikit' ), (string) $order->get_billing_postcode(), true );
		}
		$this->add( $fields, __( 'Phone', 'optikit' ), (string) $order->get_billing_phone(), true );
		$this->add( $fields, __( 'E-mail', 'optikit' ), (string) $order->get_billing_email(), true );
		if ( $order->has_shipping_address() ) {
			$shipping = $this->order_address( $order, 'shipping' );
			if ( '' !== $shipping && $shipping !== $billing ) {
				$this->add( $fields, __( 'Shipping address', 'optikit' ), $shipping, false, true );
			}
		}
		return array(
			'name'   => $name,
			'fields' => $fields,
		);
	}

	/**
	 * An address of the order without name and company, formatted for the
	 * country by WooCommerce (state names, not codes). The Iran layout prints
	 * the postcode separately.
	 *
	 * @param \WC_Order $order Order.
	 * @param string    $type  billing | shipping.
	 * @return string
	 */
	private function order_address( \WC_Order $order, string $type ): string {
		$get  = static function ( string $prop ) use ( $order, $type ): string {
			$method = 'get_' . $type . '_' . $prop;
			return is_callable( array( $order, $method ) ) ? (string) $order->{$method}() : '';
		};
		$text = (string) WC()->countries->get_formatted_address(
			array(
				'address_1' => $get( 'address_1' ),
				'address_2' => $get( 'address_2' ),
				'city'      => $get( 'city' ),
				'state'     => $get( 'state' ),
				'postcode'  => self::IRAN === $this->layout ? '' : $get( 'postcode' ),
				'country'   => $get( 'country' ),
			),
			"\n"
		);
		return $this->address_text( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Address text: one line joined with «،» on the Iran layout, lines kept otherwise.
	 *
	 * @param string $address Address with line breaks.
	 * @return string
	 */
	private function address_text( string $address ): string {
		$split = preg_split( '/\R/u', $address );
		$lines = array_values( array_filter( array_map( 'trim', false === $split ? array() : $split ), array( self::class, 'filled' ) ) );
		return implode( self::IRAN === $this->layout ? '، ' : "\n", $lines );
	}

	/**
	 * Whether a string is not empty.
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function filled( string $text ): bool {
		return '' !== $text;
	}

	/**
	 * Adds a field when it has a value.
	 *
	 * @param array<int, array{label: string, value: string, ltr: bool, wide: bool}> $fields Fields.
	 * @param string                                                                 $label  Label.
	 * @param string                                                                 $value  Value.
	 * @param bool                                                                   $ltr    Latin value (left to right, digits localized).
	 * @param bool                                                                   $wide   Full width.
	 * @return void
	 */
	private function add( array &$fields, string $label, string $value, bool $ltr, bool $wide = false ): void {
		$value = trim( $value );
		if ( '' === $value ) {
			return;
		}
		$is_email = $ltr && false !== strpos( $value, '@' );
		$fields[] = array(
			'label' => $label,
			'value' => $is_email ? $value : $this->digits( $value ),
			'ltr'   => $ltr,
			'wide'  => $wide,
		);
	}
}
