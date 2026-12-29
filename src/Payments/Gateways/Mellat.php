<?php
/**
 * Bank Mellat (Behpardakht), SOAP web service (ADR-0042).
 *
 * Official guide: "شرح توابع و متدهای درگاه پرداخت اینترنتی بانک ملت" (Behpardakht, v1.29 / 1403),
 * WSDL https://bpm.shaparak.ir/pgwchannel/services/pgw?wsdl
 *
 * @package Optikit
 */

namespace Optikit\Payments\Gateways;

use Optikit\Payments\Gateway;
use Optikit\Payments\Http;
use Optikit\Payments\Payment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Behpardakht: bpPayRequest → "0,RefId"; the payer is POSTed to startpay.mellat with RefId.
 * The bank POSTs back RefId, ResCode, SaleOrderId, SaleReferenceId, CardHolderPan.
 * bpVerifyRequest (0, or 43 = verified before) then bpSettleRequest (0, or
 * 45 = settled before); a failed settle is reversed with bpReversalRequest.
 * SOAP envelopes are built by Http::soap() (no nusoap, no ext-soap needed).
 * Not live-tested: needs a terminal and an Iranian server IP.
 */
final class Mellat extends Gateway {

	const SERVICE   = 'https://bpm.shaparak.ir/pgwchannel/services/pgw';
	const START     = 'https://bpm.shaparak.ir/pgwchannel/startpay.mellat';
	const NAMESPACE = 'http://interfaces.core.sw.bps.com/';

	/**
	 * Gateway id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'mellat';
	}

	/**
	 * Gateway name.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Bank Mellat (Behpardakht)', 'optikit' );
	}

	/**
	 * Description for the admin screen.
	 *
	 * @return string
	 */
	public function description(): string {
		return __( 'Bank gateway. Needs a terminal, user name and password from Behpardakht, and your server IP registered with the bank.', 'optikit' );
	}

	/**
	 * Settings fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function fields(): array {
		return array(
			'terminal_id' => array(
				'type'     => 'digits',
				'label'    => __( 'Terminal ID', 'optikit' ),
				'required' => true,
				'pattern'  => '^\d{1,12}$',
			),
			'username'    => array(
				'type'     => 'text',
				'label'    => __( 'User name', 'optikit' ),
				'required' => true,
				'pattern'  => '^[^\s]{1,64}$',
			),
			'password'    => array(
				'type'     => 'secret',
				'label'    => __( 'Password', 'optikit' ),
				'required' => true,
			),
		);
	}

	/**
	 * Hosts this gateway talks to.
	 *
	 * @return array<int, string>
	 */
	public function endpoints(): array {
		return array( 'bpm.shaparak.ir' );
	}

	/**
	 * Credentials in the order every operation expects.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return array<string, string>
	 */
	private static function credentials( array $settings ): array {
		return array(
			'terminalId'   => self::setting( $settings, 'terminal_id' ),
			'userName'     => self::setting( $settings, 'username' ),
			'userPassword' => self::setting( $settings, 'password' ),
		);
	}

	/**
	 * A unique numeric order id (Mellat needs a long): UTC yymmddHHMMSS + 3 digits of the payment id.
	 *
	 * @param Payment $payment Payment.
	 * @return string
	 */
	public static function order_id( Payment $payment ): string {
		return gmdate( 'ymdHis' ) . str_pad( (string) ( $payment->id() % 1000 ), 3, '0', STR_PAD_LEFT );
	}

	/**
	 * Starts a payment (see Gateway::request()).
	 *
	 * @param Payment               $payment  Payment.
	 * @param array<string, mixed>  $settings Gateway settings.
	 * @param array<string, string> $context  callback, description, mobile, email.
	 * @return array{ok: bool, authority: string, gateway_order: string, redirect: array{url: string, method: string, fields: array<string, string>}, code: string, message: string}
	 */
	public function request( Payment $payment, array $settings, array $context ): array {
		$order    = self::order_id( $payment );
		$tehran   = new \DateTimeZone( 'Asia/Tehran' );
		$params   = self::credentials( $settings ) + array(
			'orderId'        => $order,
			'amount'         => (string) $payment->amount(),
			'localDate'      => (string) wp_date( 'Ymd', null, $tehran ),
			'localTime'      => (string) wp_date( 'His', null, $tehran ),
			'additionalData' => '',
			'callBackUrl'    => isset( $context['callback'] ) ? $context['callback'] : '',
			'payerId'        => '0',
		);
		$response = Http::soap( self::SERVICE, self::NAMESPACE, 'bpPayRequest', $params );
		if ( ! $response['ok'] ) {
			return $this->request_failed( $response['error'] );
		}
		$parts = array_map( 'trim', explode( ',', $response['value'] ) );
		if ( '0' === $parts[0] && isset( $parts[1] ) && preg_match( '/^[A-Za-z0-9]{6,64}$/', $parts[1] ) ) {
			$fields = array( 'RefId' => $parts[1] );
			$mobile = self::mobile( isset( $context['mobile'] ) ? $context['mobile'] : '' );
			if ( '' !== $mobile ) {
				// Optional: the payment page lists the payer's saved cards (guide v1.29).
				$fields['MobileNo'] = '98' . substr( $mobile, 1 );
			}
			return $this->redirect( $parts[1], self::START, 'POST', $fields, $order );
		}
		return $this->request_failed( $parts[0] );
	}

	/**
	 * Verifies a payment (see Gateway::verify()).
	 *
	 * @param Payment               $payment  Payment.
	 * @param array<string, string> $params   Callback parameters (untrusted).
	 * @param array<string, mixed>  $settings Gateway settings.
	 * @return array{status: string, reference: string, card: string, amount: int, code: string, message: string}
	 */
	public function verify( Payment $payment, array $params, array $settings ): array {
		$ref_id = self::param( $params, 'RefId' );
		$order  = self::param( $params, 'SaleOrderId' );
		if ( $ref_id !== $payment->authority() || ( '' !== $order && $order !== $payment->gateway_order() ) ) {
			// Not this payment's callback: change nothing (the bank reverses unverified sales itself).
			return $this->result( 'unknown', 'callback_mismatch' );
		}
		$res_code = self::param( $params, 'ResCode' );
		if ( '0' !== $res_code ) {
			// 17 = the payer cancelled on the payment page.
			return $this->result( '17' === $res_code ? 'cancelled' : 'failed', '' !== $res_code ? $res_code : 'no_code' );
		}
		$sale_reference = self::param( $params, 'SaleReferenceId' );
		if ( ! preg_match( '/^\d{1,20}$/', $sale_reference ) ) {
			return $this->result( 'failed', 'invalid_reference' );
		}
		$ids = self::credentials( $settings ) + array(
			'orderId'         => $payment->gateway_order(),
			'saleOrderId'     => $payment->gateway_order(),
			'saleReferenceId' => $sale_reference,
		);

		$verify = Http::soap( self::SERVICE, self::NAMESPACE, 'bpVerifyRequest', $ids );
		if ( ! $verify['ok'] ) {
			// No answer: ask for the state of the sale instead.
			$verify = Http::soap( self::SERVICE, self::NAMESPACE, 'bpInquiryRequest', $ids );
			if ( ! $verify['ok'] ) {
				return $this->result( 'unknown', $verify['error'] );
			}
		}
		if ( ! in_array( $verify['value'], array( '0', '43' ), true ) ) {
			return $this->result( 'failed', $verify['value'], 'verify' );
		}

		$settle = Http::soap( self::SERVICE, self::NAMESPACE, 'bpSettleRequest', $ids );
		if ( ! $settle['ok'] ) {
			// Verified but no settle answer: try again on the next callback or check (43 and 45 are accepted then).
			return $this->result( 'unknown', $settle['error'], 'settle' );
		}
		if ( in_array( $settle['value'], array( '0', '45' ), true ) ) {
			return $this->result( 'paid', $settle['value'], 'settled', $sale_reference, self::param( $params, 'CardHolderPan' ) );
		}
		Http::soap( self::SERVICE, self::NAMESPACE, 'bpReversalRequest', $ids );
		return $this->result( 'failed', $settle['value'], 'settle failed, reversed' );
	}
}
