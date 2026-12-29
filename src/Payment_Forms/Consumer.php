<?php
/**
 * Payment Forms as a consumer of the payment layer (ADR-0047).
 *
 * @package Optikit
 */

namespace Optikit\Payment_Forms;

use Optikit\Core\Feature_Registry;
use Optikit\Payments\Payment;
use Optikit\Payments\Payments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Consumer id `payment-forms`; consumer_ref is the form id. The payer's
 * details and the page the form was on are stored with the payment
 * (meta key `payment_form`). on_paid runs once per payment (the layer's
 * claim), so the e-mails are sent once even on a double callback.
 */
final class Consumer {

	/**
	 * Consumer id.
	 */
	const ID = 'payment-forms';

	/**
	 * Registers the consumer.
	 *
	 * @param Payments $payments Payment layer.
	 * @return void
	 */
	public static function register( Payments $payments ): void {
		$payments->register_consumer(
			self::ID,
			array(
				'label'      => __( 'Payment form', 'optikit' ),
				'return_url' => array( self::class, 'return_url' ),
				'on_paid'    => array( self::class, 'on_paid' ),
				'edit_url'   => static function ( Payment $payment ): string {
					return add_query_arg( 'form', (int) $payment->consumer_ref(), Feature_Registry::screen_url( 'payment-forms', 'edit' ) );
				},
				'details'    => array( self::class, 'details' ),
				'sources'    => static function (): array {
					$out = array();
					foreach ( Forms::all() as $form ) {
						$out[ (string) $form['id'] ] = (string) $form['title'];
					}
					return $out;
				},
			)
		);
	}

	/**
	 * The stored submission of a payment.
	 *
	 * @param Payment $payment Payment.
	 * @return array<string, string>
	 */
	public static function submission( Payment $payment ): array {
		$meta = $payment->meta();
		$data = isset( $meta['payment_form'] ) && is_array( $meta['payment_form'] ) ? $meta['payment_form'] : array();
		if ( array() === $data && isset( $meta['payment_form_erased'] ) && is_array( $meta['payment_form_erased'] ) ) {
			// Payer details erased (privacy eraser or retention, ADR-0052): only the form title is left.
			$data = $meta['payment_form_erased'];
		}
		$out = array();
		foreach ( array( 'name', 'mobile', 'email', 'note', 'page', 'title' ) as $key ) {
			$out[ $key ] = isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? (string) $data[ $key ] : '';
		}
		return $out;
	}

	/**
	 * Keyed hash that lets the payer (and only someone with the link) see a receipt.
	 *
	 * @param string $public_id Payment public id.
	 * @return string 24 hex characters.
	 */
	public static function receipt_key( string $public_id ): string {
		return substr( hash_hmac( 'sha256', 'optikit-receipt|' . $public_id, wp_salt( 'auth' ) ), 0, 24 );
	}

	/**
	 * Back to the page the form was on, with the receipt parameters.
	 *
	 * @param Payment $payment Payment.
	 * @param string  $outcome paid, failed, cancelled or pending.
	 * @return string
	 */
	public static function return_url( Payment $payment, string $outcome ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature of the consumer callback; the receipt reads the stored status.
		$data = self::submission( $payment );
		$page = '' !== $data['page'] ? wp_validate_redirect( $data['page'], home_url( '/' ) ) : home_url( '/' );
		return add_query_arg(
			array(
				'optikit_receipt' => $payment->public_id(),
				'optikit_key'     => self::receipt_key( $payment->public_id() ),
			),
			$page
		);
	}

	/**
	 * Admin details of a payment (transactions screen).
	 *
	 * @param Payment $payment Payment.
	 * @return array<int, array{label: string, value: string}>
	 */
	public static function details( Payment $payment ): array {
		$data = self::submission( $payment );
		$form = Forms::find( (int) $payment->consumer_ref() );
		return array(
			array(
				'label' => __( 'Form', 'optikit' ),
				'value' => null !== $form ? (string) $form['title'] : $data['title'],
			),
			array(
				'label' => __( 'Full name', 'optikit' ),
				'value' => $data['name'],
			),
			array(
				'label' => __( 'Mobile', 'optikit' ),
				'value' => $data['mobile'],
			),
			array(
				'label' => __( 'E-mail', 'optikit' ),
				'value' => $data['email'],
			),
			array(
				'label' => __( 'Description', 'optikit' ),
				'value' => $data['note'],
			),
			array(
				'label' => __( 'Page', 'optikit' ),
				'value' => $data['page'],
			),
			array(
				'label' => __( 'Amount', 'optikit' ),
				'value' => self::amount_text( $payment ),
			),
		);
	}

	/**
	 * The amount of a payment in its own currency, e.g. "150,000 Tomans".
	 *
	 * @param Payment $payment Payment.
	 * @return string
	 */
	public static function amount_text( Payment $payment ): string {
		$currency = $payment->currency();
		$per      = isset( Payments::CURRENCIES[ $currency ] ) ? Payments::CURRENCIES[ $currency ] : 1;
		return Forms::money( (int) round( $payment->amount() / $per ), in_array( $currency, Forms::CURRENCIES, true ) ? $currency : 'IRR' );
	}

	/**
	 * Sends the e-mails of a verified payment.
	 *
	 * @param Payment $payment Payment.
	 * @return void
	 */
	public static function on_paid( Payment $payment ): void {
		$form = Forms::find( (int) $payment->consumer_ref() );
		if ( null === $form ) {
			return;
		}
		$data  = self::submission( $payment );
		$site  = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$lines = array(
			/* translators: %s: form title. */
			sprintf( __( 'Form: %s', 'optikit' ), (string) $form['title'] ),
			/* translators: %s: amount with currency. */
			sprintf( __( 'Amount: %s', 'optikit' ), self::amount_text( $payment ) ),
			/* translators: %s: bank reference (tracking code). */
			sprintf( __( 'Tracking code: %s', 'optikit' ), $payment->reference() ),
			/* translators: %d: payment number. */
			sprintf( __( 'Payment number: %d', 'optikit' ), $payment->id() ),
		);
		$test  = $payment->is_test();
		if ( $test ) {
			// Test mode (H2, ADR-0052): say so in every e-mail.
			array_unshift( $lines, __( 'TEST PAYMENT: made in the gateway\'s test mode, no money was received.', 'optikit' ), '' );
		}
		$prefix = $test ? __( '[TEST]', 'optikit' ) . ' ' : '';
		if ( ! empty( $form['notify_admin'] ) ) {
			$admin = '' !== (string) $form['admin_email'] ? (string) $form['admin_email'] : (string) get_option( 'admin_email' );
			$body  = $lines;
			foreach ( array(
				'name'   => __( 'Full name', 'optikit' ),
				'mobile' => __( 'Mobile', 'optikit' ),
				'email'  => __( 'E-mail', 'optikit' ),
				'note'   => __( 'Description', 'optikit' ),
			) as $key => $label ) {
				if ( '' !== $data[ $key ] ) {
					$body[] = $label . ': ' . $data[ $key ];
				}
			}
			$body[] = '';
			$body[] = add_query_arg( 'for', self::ID . ':' . (int) $form['id'], Feature_Registry::screen_url( 'payments', 'transactions' ) );
			if ( is_email( $admin ) ) {
				/* translators: 1: site name, 2: form title. */
				wp_mail( $admin, $prefix . sprintf( __( '[%1$s] Payment received: %2$s', 'optikit' ), $site, (string) $form['title'] ), implode( "\n", $body ) );
			}
		}
		if ( ! empty( $form['notify_payer'] ) && '' !== $data['email'] && is_email( $data['email'] ) ) {
			$body = array_merge(
				array( '' !== (string) $form['success'] ? (string) $form['success'] : __( 'Thank you. Your payment was successful.', 'optikit' ), '' ),
				$lines,
				array( '', $site, home_url( '/' ) )
			);
			/* translators: %s: site name. */
			wp_mail( $data['email'], $prefix . sprintf( __( 'Your payment receipt from %s', 'optikit' ), $site ), implode( "\n", $body ) );
		}
	}
}
