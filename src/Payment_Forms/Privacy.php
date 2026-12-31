<?php
/**
 * Personal data of payment form payers: WordPress privacy exporter and
 * eraser, retention and the privacy policy text (review M5, ADR-0052).
 *
 * @package Optikit
 */

namespace Optikit\Payment_Forms;

use Optikit\Payments\Options;
use Optikit\Payments\Payment;
use Optikit\Payments\Payments;
use Optikit\Payments\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A form payment stores the payer's name, mobile, e-mail and description in
 * the payment's meta (`payment_form`). The exporter finds them by e-mail;
 * the eraser removes them and keeps the payment itself (amount, status, bank
 * reference) as an accounting record. Erased payments keep only the form
 * title (`payment_form_erased`).
 */
final class Privacy {

	/**
	 * Rows per exporter/eraser page.
	 */
	const PER_PAGE = 50;

	/**
	 * Adds the hooks (runs whenever Payment Gateways is enabled).
	 *
	 * @param Payments $payments Payment layer.
	 * @return void
	 */
	public static function register( Payments $payments ): void {
		$repository = $payments->repository();
		add_filter(
			'wp_privacy_personal_data_exporters',
			static function ( $exporters ) use ( $repository, $payments ) {
				$exporters                          = (array) $exporters;
				$exporters['optikit-payment-forms'] = array(
					'exporter_friendly_name' => __( 'OptiKit payment form payments', 'optikit' ),
					'callback'               => static function ( $email, $page = 1 ) use ( $repository, $payments ): array {
						return self::export( $repository, $payments, (string) $email, (int) $page );
					},
				);
				return $exporters;
			}
		);
		add_filter(
			'wp_privacy_personal_data_erasers',
			static function ( $erasers ) use ( $repository ) {
				$erasers                          = (array) $erasers;
				$erasers['optikit-payment-forms'] = array(
					'eraser_friendly_name' => __( 'OptiKit payment form payments', 'optikit' ),
					'callback'             => static function ( $email, $page = 1 ) use ( $repository ): array {
						return self::erase( $repository, (string) $email, (int) $page );
					},
				);
				return $erasers;
			}
		);
		add_action( 'admin_init', array( self::class, 'policy_text' ) );
		add_action(
			'optikit_payments_cleanup',
			static function () use ( $repository ): void {
				self::apply_retention( $repository );
			}
		);
	}

	/**
	 * The JSON fragment an e-mail address takes in the stored meta.
	 *
	 * @param string $email E-mail address.
	 * @return string
	 */
	private static function fragment( string $email ): string {
		return '"email":' . (string) wp_json_encode( $email );
	}

	/**
	 * Form payments of an e-mail address (exact match after decoding).
	 *
	 * @param Repository $repository Storage.
	 * @param string     $email      E-mail address.
	 * @param int        $page       Page (1-based).
	 * @return array{0: array<int, Payment>, 1: bool} Payments and whether this was the last page.
	 */
	private static function payments_of( Repository $repository, string $email, int $page ): array {
		$email = strtolower( trim( $email ) );
		if ( '' === $email ) {
			return array( array(), true );
		}
		$rows = $repository->find_by_meta( Consumer::ID, self::fragment( $email ), max( 1, $page ), self::PER_PAGE );
		$out  = array();
		foreach ( $rows as $payment ) {
			if ( strtolower( Consumer::submission( $payment )['email'] ) === $email ) {
				$out[] = $payment;
			}
		}
		return array( $out, count( $rows ) < self::PER_PAGE );
	}

	/**
	 * Exporter callback.
	 *
	 * @param Repository $repository Storage.
	 * @param Payments   $payments   Payment layer.
	 * @param string     $email      E-mail address.
	 * @param int        $page       Page.
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	public static function export( Repository $repository, Payments $payments, string $email, int $page ): array {
		list( $list, $done ) = self::payments_of( $repository, $email, $page );
		$data                = array();
		foreach ( $list as $payment ) {
			$fields  = array();
			$gateway = $payments->gateway( $payment->gateway() );
			$values  = array(
				__( 'Payment number', 'optikit' ) => (string) $payment->id(),
				__( 'Date', 'optikit' )           => $payment->created_at() . ' UTC',
				__( 'Amount', 'optikit' )         => Consumer::amount_text( $payment ),
				__( 'Status', 'optikit' )         => $payment->status(),
				__( 'Payment method', 'optikit' ) => null !== $gateway ? $gateway->label() : $payment->gateway(),
				__( 'Tracking code', 'optikit' )  => $payment->reference(),
			);
			foreach ( Consumer::details( $payment ) as $pair ) {
				$values[ $pair['label'] ] = $pair['value'];
			}
			foreach ( $values as $name => $value ) {
				if ( '' !== (string) $value ) {
					$fields[] = array(
						'name'  => (string) $name,
						'value' => (string) $value,
					);
				}
			}
			$data[] = array(
				'group_id'    => 'optikit-payment-forms',
				'group_label' => __( 'Payment form payments', 'optikit' ),
				'item_id'     => 'optikit-payment-' . $payment->id(),
				'data'        => $fields,
			);
		}
		return array(
			'data' => $data,
			'done' => $done,
		);
	}

	/**
	 * Eraser callback: removes the payer's details, keeps the payment.
	 *
	 * @param Repository $repository Storage.
	 * @param string     $email      E-mail address.
	 * @param int        $page       Page (erased rows no longer match, so always page 1).
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public static function erase( Repository $repository, string $email, int $page ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature of the eraser callback.
		// Erased payments drop out of the search, so the first page is read every time.
		list( $list, $done ) = self::payments_of( $repository, $email, 1 );
		foreach ( $list as $payment ) {
			self::erase_payment( $repository, $payment );
		}
		return array(
			'items_removed'  => array() !== $list,
			'items_retained' => array() !== $list,
			'messages'       => array() !== $list ? array( __( 'Payment form payments: the payer\'s details were removed; amounts, dates and bank references were kept as accounting records.', 'optikit' ) ) : array(),
			'done'           => $done,
		);
	}

	/**
	 * Removes the payer's details from one payment (name, mobile, e-mail,
	 * description, page) and the name from the description sent to the gateway.
	 *
	 * @param Repository $repository Storage.
	 * @param Payment    $payment    Payment.
	 * @return void
	 */
	public static function erase_payment( Repository $repository, Payment $payment ): void {
		$meta  = $payment->meta();
		$title = Consumer::submission( $payment )['title'];
		unset( $meta['payment_form'] );
		$meta['payment_form_erased'] = array( 'title' => $title );
		$repository->update(
			$payment->id(),
			array(
				'meta'        => (string) wp_json_encode( $meta ),
				'description' => mb_substr( sanitize_text_field( $title ), 0, 250 ),
			)
		);
		$repository->log( $payment->id(), 'info', 'privacy', 'Payer details erased.' );
	}

	/**
	 * Erases payer details of form payments older than the retention period:
	 * the "erase payer details after" setting (default 11 years, ADR-0054),
	 * then the filter `optikit_payment_forms_payer_retention_days`.
	 *
	 * @param Repository $repository Storage.
	 * @return int Payments erased.
	 */
	public static function apply_retention( Repository $repository ): int {
		/**
		 * Filters after how many days the payer details of payment form payments are erased; 0 keeps them.
		 *
		 * @param int $days Default: the setting on Payment Gateways → Gateways, in days (366 per year; 0 = keep).
		 */
		$days = max( 0, (int) apply_filters( 'optikit_payment_forms_payer_retention_days', Options::payer_retention_days() ) );
		if ( 0 === $days ) {
			return 0;
		}
		$list = $repository->older_with_meta( Consumer::ID, $days, 200 );
		foreach ( $list as $payment ) {
			self::erase_payment( $repository, $payment );
		}
		return count( $list );
	}

	/**
	 * Suggested text for the site's privacy policy.
	 *
	 * @return void
	 */
	public static function policy_text(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$years = Options::all()['payer_retention_years'];
		$text  = '<p>' . esc_html__( 'When you pay through a payment form, we store the details you enter (name, mobile number, e-mail address and description, as the form asks), the amount and the result of the payment, with the bank\'s tracking code. The payment is processed by the payment gateway you choose, which receives the amount, an order number, the address to return to and, when you enter them, your mobile number and e-mail address.', 'optikit' ) . '</p>';
		$text .= '<p>' . esc_html(
			$years > 0
				/* translators: %d: number of years. */
				? sprintf( _n( 'Payment records (amount, date, status and the bank\'s tracking code) are kept as accounting records. Your name, mobile number, e-mail address and description are erased from them %d year after the payment.', 'Payment records (amount, date, status and the bank\'s tracking code) are kept as accounting records. Your name, mobile number, e-mail address and description are erased from them %d years after the payment.', $years, 'optikit' ), $years )
				: __( 'Payment records, with the details you entered, are kept as accounting records.', 'optikit' )
		) . ' ' . esc_html__( 'You can ask us to export or erase your details at any time; amounts, dates and tracking codes are kept as accounting records.', 'optikit' ) . '</p>';
		wp_add_privacy_policy_content( 'OptiKit', wp_kses_post( $text ) );
	}
}
