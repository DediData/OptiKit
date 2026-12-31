<?php
/**
 * Bank Pasargad (PEP), "Dorsa" REST IPG (ADR-0042).
 *
 * Official docs: https://github.com/pep-ipg/Dorsa-IPG-pasargad (docs/api-reference.md)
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
 * POST {base}/token/getToken {username, password} → token (Bearer, ~10 min).
 * POST {base}/api/payment/purchase {invoice, invoiceDate, amount, callbackApi,
 * mobileNumber, serviceCode 8, serviceType PURCHASE, terminalNumber} →
 * data.urlId + data.url; the payer goes to data.url.
 * Callback: ?invoiceId=…&status=success|failed|unknown|cancel|expire&referenceNumber=…&trackId=…
 * Confirm: POST {base}/api/payment/confirm-transactions {invoice, urlId} with
 * the stored values → data.amount/referenceNumber/maskedCardNumber; 13029 =
 * confirmed before, then payment-inquiry gives the same data (status 0 or
 * 13029 = paid; 2 or 13034 = not decided yet; others failed). A confirmed sale
 * whose amount differs from the stored one is reversed (reverse-transactions).
 * The base URL differs per terminal (PEP sends it with the terminal data).
 * Not live-tested: needs a terminal and an Iranian server IP.
 */
final class Pasargad extends Gateway {

	const DEFAULT_BASE = 'https://pep.shaparak.ir/dorsa1';

	/**
	 * Gateway id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'pasargad';
	}

	/**
	 * Gateway name.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Bank Pasargad (PEP)', 'optikit' );
	}

	/**
	 * Description for the admin screen.
	 *
	 * @return string
	 */
	public function description(): string {
		return __( 'Bank gateway of Pasargad Electronic Payment (new REST service). Needs the terminal number, user name, password and base address PEP gave you.', 'optikit' );
	}

	/**
	 * Settings fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function fields(): array {
		return array(
			'base_url'        => array(
				'type'     => 'url',
				'label'    => __( 'Service address', 'optikit' ),
				'help'     => __( 'Given by PEP with your terminal data.', 'optikit' ),
				'required' => true,
				'default'  => self::DEFAULT_BASE,
				'pattern'  => '^https://[A-Za-z0-9.-]+(/[A-Za-z0-9._/-]*)?$',
				// Only PEP's own hosts (ADR-0052): the user name and password are sent there.
				'hosts'    => self::hosts(),
				// Changing the address needs the password typed again (it would be sent to the new host).
				'protects' => array( 'password' ),
			),
			'terminal_number' => array(
				'type'     => 'digits',
				'label'    => __( 'Terminal number', 'optikit' ),
				'required' => true,
				'pattern'  => '^\d{1,12}$',
			),
			'username'        => array(
				'type'     => 'text',
				'label'    => __( 'User name', 'optikit' ),
				'required' => true,
				'pattern'  => '^[^\s]{1,64}$',
			),
			'password'        => array(
				'type'     => 'secret',
				'label'    => __( 'Password', 'optikit' ),
				'required' => true,
			),
			'order_prefix'    => Mellat::prefix_field(),
		);
	}

	/**
	 * Hosts this gateway talks to.
	 *
	 * @return array<int, string>
	 */
	public function endpoints(): array {
		return array( 'pep.shaparak.ir' );
	}

	/**
	 * Hosts the service address may use: PEP's own domains (filter
	 * `optikit_pasargad_hosts`). "*.x" allows x and its subdomains.
	 *
	 * @return array<int, string>
	 */
	public static function hosts(): array {
		/**
		 * Filters the hosts the Pasargad service address may point at.
		 *
		 * @param array<int, string> $hosts Host names; "*.example.com" allows example.com and its subdomains.
		 */
		return array_values( array_map( 'strval', (array) apply_filters( 'optikit_pasargad_hosts', array( 'pep.shaparak.ir', '*.shaparak.ir', '*.pep.co.ir' ) ) ) );
	}

	/**
	 * Base URL without a trailing slash: https on an allowed host, otherwise the default.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	private static function base( array $settings ): string {
		$base = self::setting( $settings, 'base_url' );
		return 0 === strpos( $base, 'https://' ) && \Optikit\Payments\Gateway_Settings::host_allowed( $base, self::hosts() ) ? untrailingslashit( $base ) : self::DEFAULT_BASE;
	}

	/**
	 * A Bearer token, or '' when the gateway refused.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	private static function token( array $settings ): string {
		$response = Http::json(
			self::base( $settings ) . '/token/getToken',
			array(
				'username' => self::setting( $settings, 'username' ),
				'password' => self::setting( $settings, 'password' ),
			)
		);
		$json     = $response['json'];
		return isset( $json['resultCode'] ) && 0 === (int) $json['resultCode'] && isset( $json['token'] ) && is_string( $json['token'] ) && preg_match( '/^[A-Za-z0-9._-]{10,4096}$/', $json['token'] ) ? $json['token'] : '';
	}

	/**
	 * Authenticated JSON call.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $path     Path below the base URL.
	 * @param array<string, mixed> $body     Body.
	 * @return array{ok: bool, status: int, json: array<string, mixed>, error: string}
	 */
	private static function call( array $settings, string $path, array $body ): array {
		$token = self::token( $settings );
		if ( '' === $token ) {
			return array(
				'ok'     => false,
				'status' => 0,
				'json'   => array(),
				'error'  => 'auth_failed',
			);
		}
		return Http::json( self::base( $settings ) . $path, $body, array( 'Authorization' => 'Bearer ' . $token ) );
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
		$invoice = Mellat::order_id( $payment, self::setting( $settings, 'order_prefix' ) );
		$body    = array(
			'invoice'        => $invoice,
			'invoiceDate'    => (string) wp_date( 'Y/m/d', null, new \DateTimeZone( 'Asia/Tehran' ) ),
			'amount'         => $payment->amount(),
			'callbackApi'    => isset( $context['callback'] ) ? $context['callback'] : '',
			'serviceCode'    => '8',
			'serviceType'    => 'PURCHASE',
			'terminalNumber' => (int) self::setting( $settings, 'terminal_number' ),
			'description'    => $payment->description(),
		);
		$mobile  = self::mobile( isset( $context['mobile'] ) ? $context['mobile'] : '' );
		if ( '' !== $mobile ) {
			$body['mobileNumber'] = $mobile;
		}
		if ( ! empty( $context['email'] ) && is_email( $context['email'] ) ) {
			$body['payerMail'] = $context['email'];
		}
		$response = self::call( $settings, '/api/payment/purchase', $body );
		$json     = $response['json'];
		$data     = isset( $json['data'] ) && is_array( $json['data'] ) ? $json['data'] : array();
		if ( isset( $json['resultCode'] ) && 0 === (int) $json['resultCode'] && isset( $data['urlId'], $data['url'] ) && is_string( $data['urlId'] ) && is_string( $data['url'] ) && preg_match( '/^[A-Za-z0-9]{8,128}$/', $data['urlId'] ) && 0 === strpos( $data['url'], 'https://' ) ) {
			return $this->redirect( $data['urlId'], $data['url'], 'GET', array(), $invoice );
		}
		return $this->request_failed( isset( $json['resultCode'] ) && is_scalar( $json['resultCode'] ) ? (string) $json['resultCode'] : $response['error'], isset( $json['resultMsg'] ) && is_scalar( $json['resultMsg'] ) ? (string) $json['resultMsg'] : '' );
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
		$invoice = self::param( $params, 'invoiceId' );
		if ( '' !== $invoice && $invoice !== $payment->gateway_order() ) {
			return $this->result( 'unknown', 'callback_mismatch' );
		}
		$status = self::param( $params, 'status' );
		if ( in_array( $status, array( 'cancel', 'expire', 'failed' ), true ) ) {
			return $this->result( 'cancel' === $status ? 'cancelled' : 'failed', $status );
		}
		$response = self::call(
			$settings,
			'/api/payment/confirm-transactions',
			array(
				'invoice' => $payment->gateway_order(),
				'urlId'   => $payment->authority(),
			)
		);
		if ( ! $response['ok'] ) {
			return $this->result( 'unknown', $response['error'] );
		}
		$json = $response['json'];
		$code = isset( $json['resultCode'] ) && is_scalar( $json['resultCode'] ) ? (int) $json['resultCode'] : -1;
		if ( 13029 === $code ) {
			// Confirmed before: read the sale's data.
			$response = self::call( $settings, '/api/payment/payment-inquiry', array( 'invoiceId' => $payment->gateway_order() ) );
			$json     = $response['json'];
			$data     = isset( $json['data'] ) && is_array( $json['data'] ) ? $json['data'] : array();
			$state    = isset( $data['status'] ) && is_numeric( $data['status'] ) ? (int) $data['status'] : -1;
			if ( ! $response['ok'] || ! isset( $json['resultCode'] ) || 0 !== (int) $json['resultCode'] || in_array( $state, array( -1, 2, 13034 ), true ) ) {
				// No answer, or the bank has not decided yet (2 = unknown, 13034 = verify received): try again later.
				return $this->result( 'unknown', -1 === $state ? 'inquiry' : (string) $state );
			}
			if ( ! in_array( $state, array( 0, 13029 ), true ) ) {
				// 13025 unsuccessful, 13033 reversed, 13016 not found.
				return $this->result( 'failed', (string) $state );
			}
			return $this->paid( $payment, $settings, $data, 'cardNumber', '13029' );
		}
		if ( 0 !== $code ) {
			return $this->result( -1 === $code ? 'unknown' : 'failed', (string) $code, isset( $json['resultMsg'] ) && is_scalar( $json['resultMsg'] ) ? (string) $json['resultMsg'] : '' );
		}
		return $this->paid( $payment, $settings, isset( $json['data'] ) && is_array( $json['data'] ) ? $json['data'] : array(), 'maskedCardNumber', '0' );
	}

	/**
	 * Paid result from a confirm or inquiry data object. A sale for another
	 * amount than the stored one is reversed and fails.
	 *
	 * @param Payment              $payment  Payment.
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $data     Data.
	 * @param string               $card_key Key of the masked card.
	 * @param string               $code     Code to record.
	 * @return array{status: string, reference: string, card: string, amount: int, code: string, message: string}
	 */
	private function paid( Payment $payment, array $settings, array $data, string $card_key, string $code ): array {
		$amount = isset( $data['amount'] ) && is_numeric( $data['amount'] ) ? (int) $data['amount'] : 0;
		if ( $amount > 0 && $amount !== $payment->amount() ) {
			$reverse = self::call(
				$settings,
				'/api/payment/reverse-transactions',
				array(
					'invoice' => $payment->gateway_order(),
					'urlId'   => $payment->authority(),
				)
			);
			$done    = isset( $reverse['json']['resultCode'] ) && 0 === (int) $reverse['json']['resultCode'];
			return $this->result( 'failed', 'amount_mismatch', $done ? 'reversed' : 'reversal failed' );
		}
		return $this->result(
			'paid',
			$code,
			'confirmed',
			isset( $data['referenceNumber'] ) && is_scalar( $data['referenceNumber'] ) ? (string) $data['referenceNumber'] : '',
			isset( $data[ $card_key ] ) && is_scalar( $data[ $card_key ] ) ? (string) $data[ $card_key ] : '',
			isset( $data['amount'] ) && is_numeric( $data['amount'] ) ? (int) $data['amount'] : 0
		);
	}
}
