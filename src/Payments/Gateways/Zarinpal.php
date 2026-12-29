<?php
/**
 * Zarinpal (payment facilitator), REST API v4 (ADR-0042).
 *
 * Official docs: https://www.zarinpal.com/docs/paymentGateway/connectToGateway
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
 * Request: POST /pg/v4/payment/request.json → data.code 100 + data.authority,
 * payer goes to /pg/StartPay/{authority}. Callback: ?Authority=…&Status=OK|NOK.
 * Verify: POST /pg/v4/payment/verify.json with the stored authority and
 * amount → data.code 100 (verified now) or 101 (verified before), ref_id, card_pan.
 * Amounts are sent in rials (currency IRR).
 */
final class Zarinpal extends Gateway {

	const LIVE    = 'https://payment.zarinpal.com';
	const SANDBOX = 'https://sandbox.zarinpal.com';

	/**
	 * Gateway id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'zarinpal';
	}

	/**
	 * Gateway name.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Zarinpal', 'optikit' );
	}

	/**
	 * Description for the admin screen.
	 *
	 * @return string
	 */
	public function description(): string {
		return __( 'Payment facilitator (Shaparak). Needs the 36-character merchant code from your Zarinpal panel.', 'optikit' );
	}

	/**
	 * Settings fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function fields(): array {
		return array(
			'merchant_id' => array(
				'type'     => 'secret',
				'label'    => __( 'Merchant code', 'optikit' ),
				'help'     => __( '36 characters, e.g. xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx.', 'optikit' ),
				'required' => true,
				'pattern'  => '^[A-Za-z0-9-]{36}$',
			),
			'sandbox'     => array(
				'type'  => 'checkbox',
				'label' => __( 'Test mode (Zarinpal sandbox, no real money)', 'optikit' ),
			),
		);
	}

	/**
	 * Hosts this gateway talks to.
	 *
	 * @return array<int, string>
	 */
	public function endpoints(): array {
		return array( 'payment.zarinpal.com', 'sandbox.zarinpal.com' );
	}

	/**
	 * Whether the driver was tested against the gateway's sandbox.
	 *
	 * @return bool
	 */
	public function live_tested(): bool {
		return true;
	}

	/**
	 * Whether these settings use the test system (ADR-0052).
	 *
	 * @param array<string, mixed> $settings Gateway settings.
	 * @return bool
	 */
	public function is_test( array $settings ): bool {
		return ! empty( $settings['sandbox'] );
	}

	/**
	 * The settings in the mode a payment was created in (ADR-0052).
	 *
	 * @param array<string, mixed> $settings Gateway settings.
	 * @param bool                 $test     Mode stored on the payment.
	 * @return array<string, mixed>
	 */
	public function settings_for_mode( array $settings, bool $test ): array {
		$settings['sandbox'] = $test;
		return $settings;
	}

	/**
	 * Whether a required field may stay empty because test mode is on.
	 *
	 * @param string               $key      Field key.
	 * @param array<string, mixed> $settings Gateway settings.
	 * @return bool
	 */
	protected function optional_in_test( string $key, array $settings ): bool {
		return 'merchant_id' === $key && ! empty( $settings['sandbox'] );
	}

	/**
	 * API base URL.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	private static function base( array $settings ): string {
		return empty( $settings['sandbox'] ) ? self::LIVE : self::SANDBOX;
	}

	/**
	 * Merchant code; in test mode any 36 characters are accepted by the sandbox.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	private static function merchant( array $settings ): string {
		$merchant = self::setting( $settings, 'merchant_id' );
		if ( '' === $merchant && ! empty( $settings['sandbox'] ) ) {
			$merchant = '00000000-0000-0000-0000-000000000000';
		}
		return $merchant;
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
		$metadata = array( 'order_id' => $payment->public_id() );
		$mobile   = self::mobile( isset( $context['mobile'] ) ? $context['mobile'] : '' );
		if ( '' !== $mobile ) {
			$metadata['mobile'] = $mobile;
		}
		if ( ! empty( $context['email'] ) && is_email( $context['email'] ) ) {
			$metadata['email'] = $context['email'];
		}
		$base     = self::base( $settings );
		$response = Http::json(
			$base . '/pg/v4/payment/request.json',
			array(
				'merchant_id'  => self::merchant( $settings ),
				'amount'       => $payment->amount(),
				'currency'     => 'IRR',
				'description'  => '' !== $payment->description() ? $payment->description() : $payment->public_id(),
				'callback_url' => isset( $context['callback'] ) ? $context['callback'] : '',
				'metadata'     => $metadata,
			)
		);
		$data     = isset( $response['json']['data'] ) && is_array( $response['json']['data'] ) ? $response['json']['data'] : array();
		if ( isset( $data['code'] ) && 100 === (int) $data['code'] && ! empty( $data['authority'] ) && is_string( $data['authority'] ) && preg_match( '/^[A-Za-z0-9]{10,64}$/', $data['authority'] ) ) {
			return $this->redirect( $data['authority'], $base . '/pg/StartPay/' . rawurlencode( $data['authority'] ) );
		}
		list( $code, $message ) = self::error( $response );
		return $this->request_failed( $code, $message );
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
		// The callback's Authority is only a hint: the stored authority is verified.
		$response = Http::json(
			self::base( $settings ) . '/pg/v4/payment/verify.json',
			array(
				'merchant_id' => self::merchant( $settings ),
				'amount'      => $payment->amount(),
				'authority'   => $payment->authority(),
			)
		);
		if ( ! $response['ok'] ) {
			return $this->result( 'unknown', $response['error'] );
		}
		$data = isset( $response['json']['data'] ) && is_array( $response['json']['data'] ) ? $response['json']['data'] : array();
		$code = isset( $data['code'] ) ? (int) $data['code'] : 0;
		if ( 100 === $code || 101 === $code ) {
			return $this->result(
				'paid',
				(string) $code,
				100 === $code ? 'verified' : 'verified before',
				isset( $data['ref_id'] ) && is_scalar( $data['ref_id'] ) ? (string) $data['ref_id'] : '',
				isset( $data['card_pan'] ) && is_scalar( $data['card_pan'] ) ? (string) $data['card_pan'] : ''
			);
		}
		list( $code, $message ) = self::error( $response );
		if ( $response['status'] >= 500 || '' === $code ) {
			return $this->result( 'unknown', '' === $code ? 'no_code' : $code, $message );
		}
		// The payer came back with Status=NOK: cancelled on the payment page.
		$cancelled = 'NOK' === self::param( $params, 'Status' ) && '-51' === $code;
		return $this->result( $cancelled ? 'cancelled' : 'failed', $code, $message );
	}

	/**
	 * Error code and message of a v4 answer (errors.code / errors.message).
	 *
	 * @param array{ok: bool, status: int, json: array<string, mixed>, error: string} $response Response.
	 * @return array{0: string, 1: string}
	 */
	private static function error( array $response ): array {
		$errors = isset( $response['json']['errors'] ) && is_array( $response['json']['errors'] ) ? $response['json']['errors'] : array();
		if ( isset( $errors['code'] ) && is_scalar( $errors['code'] ) ) {
			return array( (string) $errors['code'], isset( $errors['message'] ) && is_scalar( $errors['message'] ) ? (string) $errors['message'] : '' );
		}
		$data = isset( $response['json']['data'] ) && is_array( $response['json']['data'] ) ? $response['json']['data'] : array();
		if ( isset( $data['code'] ) && is_scalar( $data['code'] ) ) {
			return array( (string) $data['code'], isset( $data['message'] ) && is_scalar( $data['message'] ) ? (string) $data['message'] : '' );
		}
		return array( '' !== $response['error'] ? $response['error'] : '', '' );
	}
}
