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
 * bpVerifyRequest (0, or 43 = verified before; no answer → bpInquiryRequest)
 * then bpSettleRequest (0, or 45 = settled before). A sale whose verify or
 * settle fails is reversed with bpReversalRequest (guide: "in case of an
 * unsuccessful Verify or Settle, call Reversal"), so the payer gets the
 * money back at once instead of after the bank's automatic reversal.
 * SOAP envelopes are built by Http::soap() (no nusoap, no ext-soap needed).
 * Live-tested: verified by the owner with a real terminal on 2027-01-01 (R134).
 */
final class Mellat extends Gateway {

	const SERVICE   = 'https://bpm.shaparak.ir/pgwchannel/services/pgw';
	const START     = 'https://bpm.shaparak.ir/pgwchannel/startpay.mellat';
	const NAMESPACE = 'http://interfaces.core.sw.bps.com/';

	/**
	 * Verified live by the owner with a real terminal on 2027-01-01 (R134).
	 *
	 * @return bool
	 */
	public function live_tested(): bool {
		return true;
	}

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
			'terminal_id'  => array(
				'type'     => 'digits',
				'label'    => __( 'Terminal ID', 'optikit' ),
				'required' => true,
				'pattern'  => '^\d{1,12}$',
			),
			'username'     => array(
				'type'     => 'text',
				'label'    => __( 'User name', 'optikit' ),
				'required' => true,
				'pattern'  => '^[^\s]{1,64}$',
			),
			'password'     => array(
				'type'     => 'secret',
				'label'    => __( 'Password', 'optikit' ),
				'required' => true,
			),
			'order_prefix' => self::prefix_field(),
		);
	}

	/**
	 * The optional order number prefix field, shared with Pasargad (ADR-0054).
	 *
	 * @return array<string, mixed>
	 */
	public static function prefix_field(): array {
		return array(
			'type'    => 'digits',
			'label'   => __( 'Order number prefix (optional)', 'optikit' ),
			'help'    => __( 'Only when this terminal is shared by more than one site: give each site a different prefix of 1 to 3 digits (not starting with 0), so their order numbers can never be the same at the bank. Leave empty on a terminal used by this site only.', 'optikit' ),
			'pattern' => '^[1-9]\d{0,2}$',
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
	 * A unique numeric order id (Mellat needs a long): the site's optional
	 * prefix, then UTC yymmddHHMMSS + 3 digits of the payment id.
	 *
	 * The part after the prefix always has 15 digits, so two sites sharing a
	 * terminal with different prefixes (one of them may have none) can never
	 * produce the same number; with the 3-digit maximum the id has at most 18
	 * digits and stays within a signed 64-bit long. The prefix never starts
	 * with 0, which the bank would drop when it parses the number (ADR-0054).
	 *
	 * @param Payment $payment Payment.
	 * @param string  $prefix  Order number prefix ('' = none).
	 * @return string
	 */
	public static function order_id( Payment $payment, string $prefix = '' ): string {
		$prefix = preg_match( '/^[1-9]\d{0,2}$/', $prefix ) ? $prefix : '';
		return $prefix . gmdate( 'ymdHis' ) . str_pad( (string) ( $payment->id() % 1000 ), 3, '0', STR_PAD_LEFT );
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
		$order    = self::order_id( $payment, self::setting( $settings, 'order_prefix' ) );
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
		return $this->request_failed( $parts[0], self::message( $parts[0] ) );
	}

	/**
	 * Meaning of a Behpardakht result code, for the transaction log (guide, "جدول کدهای پاسخ").
	 *
	 * @param string $code Result code.
	 * @return string
	 */
	public static function message( string $code ): string {
		switch ( $code ) {
			case '0':
				return __( 'Successful', 'optikit' );
			case '11':
				return __( 'Invalid card number', 'optikit' );
			case '12':
				return __( 'Insufficient balance', 'optikit' );
			case '13':
				return __( 'Wrong PIN', 'optikit' );
			case '14':
				return __( 'Too many PIN attempts', 'optikit' );
			case '15':
				return __( 'Invalid card', 'optikit' );
			case '17':
				return __( 'The payer cancelled the payment', 'optikit' );
			case '18':
				return __( 'The card has expired', 'optikit' );
			case '21':
				return __( 'Invalid merchant', 'optikit' );
			case '23':
				return __( 'Security error', 'optikit' );
			case '24':
				return __( 'Invalid merchant credentials (terminal, user name or password)', 'optikit' );
			case '25':
				return __( 'Invalid amount', 'optikit' );
			case '31':
			case '32':
				return __( 'Invalid request data', 'optikit' );
			case '34':
				return __( 'System error at the bank', 'optikit' );
			case '35':
				return __( 'Invalid date', 'optikit' );
			case '41':
				return __( 'Duplicate order number', 'optikit' );
			case '42':
				return __( 'Sale transaction not found', 'optikit' );
			case '43':
				return __( 'Already verified', 'optikit' );
			case '44':
				return __( 'Verify request not found', 'optikit' );
			case '45':
				return __( 'Already settled', 'optikit' );
			case '46':
				return __( 'Not settled', 'optikit' );
			case '47':
				return __( 'Settle transaction not found', 'optikit' );
			case '48':
				return __( 'Transaction reversed', 'optikit' );
			case '51':
				return __( 'Duplicate transaction', 'optikit' );
			case '54':
				return __( 'Reference transaction not found', 'optikit' );
			case '55':
				return __( 'Invalid transaction', 'optikit' );
			case '61':
				return __( 'Settlement to the merchant failed', 'optikit' );
			case '62':
				return __( 'The callback address is not on the domain registered with the bank', 'optikit' );
			case '111':
			case '112':
			case '113':
			case '114':
				return __( 'Card issuer error or not allowed for this card', 'optikit' );
			case '415':
				return __( 'The payment session expired', 'optikit' );
			case '421':
				return __( 'Invalid IP: register this server\'s IP address with the bank', 'optikit' );
		}
		return '';
	}

	/**
	 * Asks the bank to return the money of a sale (best effort; the bank also
	 * reverses unverified sales by itself).
	 *
	 * @param array<string, string> $ids Credentials and order ids.
	 * @return string The answer code ('' without answer).
	 */
	private static function reverse( array $ids ): string {
		$reversal = Http::soap( self::SERVICE, self::NAMESPACE, 'bpReversalRequest', $ids );
		return $reversal['ok'] ? $reversal['value'] : '';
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
			return $this->result( '17' === $res_code ? 'cancelled' : 'failed', '' !== $res_code ? $res_code : 'no_code', self::message( $res_code ) );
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
			// No answer: ask for the state of the sale instead (0 = verified).
			$verify = Http::soap( self::SERVICE, self::NAMESPACE, 'bpInquiryRequest', $ids );
			if ( ! $verify['ok'] ) {
				return $this->result( 'unknown', $verify['error'] );
			}
		}
		if ( ! in_array( $verify['value'], array( '0', '43' ), true ) ) {
			// Verify failed: return the money to the payer now.
			$reversed = self::reverse( $ids );
			return $this->result( 'failed', $verify['value'], trim( 'verify: ' . self::message( $verify['value'] ) . ( '' !== $reversed ? '; reversal ' . $reversed : '' ) ) );
		}

		$settle = Http::soap( self::SERVICE, self::NAMESPACE, 'bpSettleRequest', $ids );
		if ( ! $settle['ok'] ) {
			// Verified but no settle answer: try again on the next callback or check (43 and 45 are accepted then).
			return $this->result( 'unknown', $settle['error'], 'settle' );
		}
		if ( in_array( $settle['value'], array( '0', '45' ), true ) ) {
			return $this->result( 'paid', $settle['value'], 'settled', $sale_reference, self::param( $params, 'CardHolderPan' ) );
		}
		$reversed = self::reverse( $ids );
		return $this->result( 'failed', $settle['value'], trim( 'settle: ' . self::message( $settle['value'] ) . ( '' !== $reversed ? '; reversal ' . $reversed : '' ) ) );
	}
}
