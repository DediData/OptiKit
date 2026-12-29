<?php
/**
 * Zibal (payment facilitator), IPG API v1 (ADR-0042).
 *
 * Official docs: https://help.zibal.ir/IPG/API/ (OpenAPI: https://api.zibal.ir/static/helpdocs/ipg.json)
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
 * Request: POST /v1/request → result 100 + trackId; payer goes to /start/{trackId}.
 * Callback: ?success=1|0&trackId=…&orderId=…&status=…
 * Verify: POST /v1/verify with the stored trackId → result 100 (verified now)
 * or 201 (verified before), amount, refNumber, cardNumber. 202 = not paid.
 * The documented test merchant "zibal" works without an account.
 */
final class Zibal extends Gateway {

	const BASE = 'https://gateway.zibal.ir';

	/**
	 * Gateway id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'zibal';
	}

	/**
	 * Gateway name.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Zibal', 'optikit' );
	}

	/**
	 * Description for the admin screen.
	 *
	 * @return string
	 */
	public function description(): string {
		return __( 'Payment facilitator (Shaparak). Needs the merchant code from your Zibal panel.', 'optikit' );
	}

	/**
	 * Settings fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function fields(): array {
		return array(
			'merchant' => array(
				'type'     => 'secret',
				'label'    => __( 'Merchant code', 'optikit' ),
				'required' => true,
				'pattern'  => '^[A-Za-z0-9-]{3,64}$',
			),
			'sandbox'  => array(
				'type'  => 'checkbox',
				'label' => __( 'Test mode (Zibal test merchant, no real money)', 'optikit' ),
			),
		);
	}

	/**
	 * Hosts this gateway talks to.
	 *
	 * @return array<int, string>
	 */
	public function endpoints(): array {
		return array( 'gateway.zibal.ir' );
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
		return 'merchant' === $key && ! empty( $settings['sandbox'] );
	}

	/**
	 * Merchant code; "zibal" in test mode.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	private static function merchant( array $settings ): string {
		return ! empty( $settings['sandbox'] ) ? 'zibal' : self::setting( $settings, 'merchant' );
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
		$body   = array(
			'merchant'    => self::merchant( $settings ),
			'amount'      => $payment->amount(),
			'callbackUrl' => isset( $context['callback'] ) ? $context['callback'] : '',
			'orderId'     => $payment->public_id(),
			'description' => $payment->description(),
		);
		$mobile = self::mobile( isset( $context['mobile'] ) ? $context['mobile'] : '' );
		if ( '' !== $mobile ) {
			$body['mobile'] = $mobile;
		}
		$response = Http::json( self::BASE . '/v1/request', $body );
		$json     = $response['json'];
		if ( isset( $json['result'] ) && 100 === (int) $json['result'] && isset( $json['trackId'] ) && is_scalar( $json['trackId'] ) && preg_match( '/^\d{1,20}$/', (string) $json['trackId'] ) ) {
			$track = (string) $json['trackId'];
			return $this->redirect( $track, self::BASE . '/start/' . $track );
		}
		return $this->request_failed( isset( $json['result'] ) && is_scalar( $json['result'] ) ? (string) $json['result'] : $response['error'], isset( $json['message'] ) && is_scalar( $json['message'] ) ? (string) $json['message'] : '' );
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
		$response = Http::json(
			self::BASE . '/v1/verify',
			array(
				'merchant' => self::merchant( $settings ),
				'trackId'  => (int) $payment->authority(),
			)
		);
		if ( ! $response['ok'] ) {
			return $this->result( 'unknown', $response['error'] );
		}
		$json    = $response['json'];
		$code    = isset( $json['result'] ) && is_scalar( $json['result'] ) ? (int) $json['result'] : 0;
		$message = isset( $json['message'] ) && is_scalar( $json['message'] ) ? (string) $json['message'] : '';
		if ( 100 === $code || 201 === $code ) {
			return $this->result(
				'paid',
				(string) $code,
				$message,
				isset( $json['refNumber'] ) && is_scalar( $json['refNumber'] ) ? (string) $json['refNumber'] : '',
				isset( $json['cardNumber'] ) && is_scalar( $json['cardNumber'] ) ? (string) $json['cardNumber'] : '',
				isset( $json['amount'] ) && is_numeric( $json['amount'] ) ? (int) $json['amount'] : 0
			);
		}
		if ( 0 === $code ) {
			return $this->result( 'unknown', 'no_code', $message );
		}
		// success=0 with status -1/-2/3 (cancelled by the payer on the payment page) is a cancel.
		$cancelled = 202 === $code && '0' === self::param( $params, 'success' ) && in_array( self::param( $params, 'status' ), array( '3', '-1', '-2' ), true );
		return $this->result( $cancelled ? 'cancelled' : 'failed', (string) $code, $message );
	}
}
