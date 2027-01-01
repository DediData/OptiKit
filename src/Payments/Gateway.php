<?php
/**
 * Base class of a payment gateway driver.
 *
 * @package Optikit
 */

namespace Optikit\Payments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A driver knows one gateway's API and nothing about WooCommerce or forms.
 *
 * - request() asks the gateway for a payment token and says where to send
 *   the payer (GET URL, or a POST form).
 * - verify() confirms the payment with the gateway, server to server, using
 *   the values stored on the payment; values from the callback are only hints
 *   that must match what is stored (never trusted on their own).
 *
 * The payment layer (Payments) stores the results, guards against double
 * verification and tells the consumer. See docs/PAYMENTS.md.
 */
abstract class Gateway {

	/**
	 * Gateway id (lowercase, e.g. zarinpal).
	 *
	 * @return string
	 */
	abstract public function id(): string;

	/**
	 * Name of the gateway (translated).
	 *
	 * @return string
	 */
	abstract public function label(): string;

	/**
	 * One-line description for the admin screen (translated).
	 *
	 * @return string
	 */
	abstract public function description(): string;

	/**
	 * Settings fields: key => type (text, secret, digits, url, checkbox), label,
	 * help, required, default, pattern (for text/digits).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	abstract public function fields(): array;

	/**
	 * Starts a payment.
	 *
	 * @param Payment               $payment  The stored payment (status pending).
	 * @param array<string, mixed>  $settings Gateway settings.
	 * @param array<string, string> $context callback (URL), description, mobile, email.
	 * @return array{ok: bool, authority: string, gateway_order: string, redirect: array{url: string, method: string, fields: array<string, string>}, code: string, message: string}
	 */
	abstract public function request( Payment $payment, array $settings, array $context ): array;

	/**
	 * Verifies (and, where the gateway needs it, settles) a payment.
	 *
	 * @param Payment               $payment  The stored payment (status verifying).
	 * @param array<string, string> $params  Callback parameters (untrusted).
	 * @param array<string, mixed>  $settings Gateway settings.
	 * @return array{status: string, reference: string, card: string, amount: int, code: string, message: string}
	 */
	abstract public function verify( Payment $payment, array $params, array $settings ): array;

	/**
	 * Hosts this gateway talks to, for the readme and the admin screen
	 * (External services disclosure).
	 *
	 * @return array<int, string>
	 */
	abstract public function endpoints(): array;

	/**
	 * Whether the driver was tested against the live gateway or its sandbox.
	 * Bank gateways need a terminal and an Iranian server IP; until a real
	 * terminal confirms them they are covered by tests with responses from
	 * the official documentation only (Mellat: verified 2027-01-01).
	 *
	 * @return bool
	 */
	public function live_tested(): bool {
		return false;
	}

	/**
	 * Whether these settings send payments to the gateway's test system (no
	 * real money). Stored on each payment when it is created (ADR-0052).
	 *
	 * @param array<string, mixed> $settings Gateway settings.
	 * @return bool
	 */
	public function is_test( array $settings ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Drivers with a test mode override it.
		return false;
	}

	/**
	 * The settings with the test/live mode a payment was created in, so a
	 * payment is always verified where it was started, even when the owner
	 * switched test mode since (ADR-0052).
	 *
	 * @param array<string, mixed> $settings Gateway settings.
	 * @param bool                 $test     Mode stored on the payment.
	 * @return array<string, mixed>
	 */
	public function settings_for_mode( array $settings, bool $test ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Drivers with a test mode override it.
		return $settings;
	}

	/**
	 * Smallest amount the gateway accepts, in rials.
	 *
	 * @return int
	 */
	public function min_amount(): int {
		return 1000;
	}

	/**
	 * Whether every required setting has a value.
	 *
	 * @param array<string, mixed> $settings Gateway settings.
	 * @return bool
	 */
	public function is_configured( array $settings ): bool {
		foreach ( $this->fields() as $key => $field ) {
			if ( ! empty( $field['required'] ) && ( ! isset( $settings[ $key ] ) || '' === (string) $settings[ $key ] ) && ! $this->optional_in_test( $key, $settings ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether a required field may stay empty because test mode is on.
	 *
	 * @param string               $key      Field key.
	 * @param array<string, mixed> $settings Gateway settings.
	 * @return bool
	 */
	protected function optional_in_test( string $key, array $settings ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Drivers override it.
		return false;
	}

	/**
	 * A successful request() result.
	 *
	 * @param string                $authority     Gateway token.
	 * @param string                $url           Where to send the payer.
	 * @param string                $method        GET or POST.
	 * @param array<string, string> $fields        POST fields.
	 * @param string                $gateway_order Order number sent to the gateway.
	 * @return array{ok: bool, authority: string, gateway_order: string, redirect: array{url: string, method: string, fields: array<string, string>}, code: string, message: string}
	 */
	protected function redirect( string $authority, string $url, string $method = 'GET', array $fields = array(), string $gateway_order = '' ): array {
		return array(
			'ok'            => true,
			'authority'     => $authority,
			'gateway_order' => $gateway_order,
			'redirect'      => array(
				'url'    => $url,
				'method' => 'POST' === $method ? 'POST' : 'GET',
				'fields' => $fields,
			),
			'code'          => '',
			'message'       => '',
		);
	}

	/**
	 * A failed request() result.
	 *
	 * @param string $code    Gateway code or OptiKit code.
	 * @param string $message Plain-text message for the log (never shown raw to payers).
	 * @return array{ok: bool, authority: string, gateway_order: string, redirect: array{url: string, method: string, fields: array<string, string>}, code: string, message: string}
	 */
	protected function request_failed( string $code, string $message = '' ): array {
		return array(
			'ok'            => false,
			'authority'     => '',
			'gateway_order' => '',
			'redirect'      => array(
				'url'    => '',
				'method' => 'GET',
				'fields' => array(),
			),
			'code'          => $code,
			'message'       => $message,
		);
	}

	/**
	 * A verify() result.
	 *
	 * @param string $status    paid, failed, cancelled or unknown (try again later).
	 * @param string $code      Gateway code.
	 * @param string $message   Message for the log.
	 * @param string $reference Bank reference (paid only).
	 * @param string $card      Masked card (paid only).
	 * @param int    $amount    Amount the gateway confirmed, in rials (0 = not returned: then the driver
	 *                          must have bound the amount itself, e.g. Zarinpal sends the stored amount
	 *                          in its verify request and Mellat's order id is tied to the amount).
	 * @return array{status: string, reference: string, card: string, amount: int, code: string, message: string}
	 */
	protected function result( string $status, string $code, string $message = '', string $reference = '', string $card = '', int $amount = 0 ): array {
		return array(
			'status'    => in_array( $status, array( 'paid', 'failed', 'cancelled', 'unknown' ), true ) ? $status : 'unknown',
			'reference' => substr( $reference, 0, 191 ),
			'card'      => substr( $card, 0, 40 ),
			'amount'    => max( 0, $amount ),
			'code'      => substr( $code, 0, 40 ),
			'message'   => $message,
		);
	}

	/**
	 * A setting as a string.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $key      Key.
	 * @return string
	 */
	protected static function setting( array $settings, string $key ): string {
		return isset( $settings[ $key ] ) && is_scalar( $settings[ $key ] ) ? trim( (string) $settings[ $key ] ) : '';
	}

	/**
	 * A callback parameter as a string ('' when missing).
	 *
	 * @param array<string, string> $params Parameters.
	 * @param string                $key    Key.
	 * @return string
	 */
	protected static function param( array $params, string $key ): string {
		return isset( $params[ $key ] ) ? (string) $params[ $key ] : '';
	}

	/**
	 * An Iranian mobile number as 09xxxxxxxxx, or '' when it is not one.
	 *
	 * @param string $mobile Raw number (Latin, Persian or Arabic digits; +98, 0098 or 0).
	 * @return string
	 */
	public static function mobile( string $mobile ): string {
		$digits = preg_replace( '/\D+/', '', strtr( $mobile, array_combine( array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ), array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ) ) ) );
		$digits = (string) $digits;
		if ( 0 === strpos( $digits, '0098' ) ) {
			$digits = '0' . substr( $digits, 4 );
		} elseif ( 0 === strpos( $digits, '98' ) && 12 === strlen( $digits ) ) {
			$digits = '0' . substr( $digits, 2 );
		} elseif ( 10 === strlen( $digits ) && '9' === $digits[0] ) {
			$digits = '0' . $digits;
		}
		return preg_match( '/^09\d{9}$/', $digits ) ? $digits : '';
	}
}
