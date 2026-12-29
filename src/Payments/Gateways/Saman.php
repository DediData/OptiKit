<?php
/**
 * Saman Electronic Payment (SEP), token-based REST IPG (ADR-0042).
 *
 * Official guide: "راهنمای استفاده از درگاه پرداخت اینترنتی" SEP OnlinePG merchant document v3.1 (1402).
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
 * Token: POST /onlinepg/onlinepg {action: token, TerminalId, Amount, ResNum,
 * RedirectUrl, CellNumber} → {status: 1, token}; the payer is POSTed to
 * /OnlinePG/OnlinePG with Token. SEP POSTs back State, Status, RefNum,
 * ResNum, TerminalId, Amount, SecurePan… (Status 2 = OK, 1 = cancelled).
 * Verify: POST /verifyTxnRandomSessionkey/ipg/VerifyTransaction {RefNum,
 * TerminalNumber} → ResultCode 0 (or 2 = repeated request) and
 * TransactionDetail.OrginalAmount, which must equal the stored amount,
 * otherwise the sale is reversed (ReverseTransaction). A RefNum is accepted
 * for one payment only (double spending, manual §5; checked by Payments).
 * Not live-tested: needs a terminal and an Iranian server IP.
 */
final class Saman extends Gateway {

	const BASE = 'https://sep.shaparak.ir';

	/**
	 * Gateway id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'saman';
	}

	/**
	 * Gateway name.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Saman (SEP)', 'optikit' );
	}

	/**
	 * Description for the admin screen.
	 *
	 * @return string
	 */
	public function description(): string {
		return __( 'Bank gateway of Saman Electronic Payment. Needs a terminal ID and your server IP registered with SEP.', 'optikit' );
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
		);
	}

	/**
	 * Hosts this gateway talks to.
	 *
	 * @return array<int, string>
	 */
	public function endpoints(): array {
		return array( 'sep.shaparak.ir' );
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
			'action'      => 'token',
			'TerminalId'  => self::setting( $settings, 'terminal_id' ),
			'Amount'      => $payment->amount(),
			'ResNum'      => $payment->public_id(),
			'RedirectUrl' => isset( $context['callback'] ) ? $context['callback'] : '',
		);
		$mobile = self::mobile( isset( $context['mobile'] ) ? $context['mobile'] : '' );
		if ( '' !== $mobile ) {
			$body['CellNumber'] = $mobile;
		}
		$response = Http::json( self::BASE . '/onlinepg/onlinepg', $body );
		$json     = $response['json'];
		if ( isset( $json['status'] ) && 1 === (int) $json['status'] && isset( $json['token'] ) && is_string( $json['token'] ) && preg_match( '/^[A-Za-z0-9]{8,128}$/', $json['token'] ) ) {
			return $this->redirect(
				$json['token'],
				self::BASE . '/OnlinePG/OnlinePG',
				'POST',
				array(
					'Token'     => $json['token'],
					'GetMethod' => '',
				)
			);
		}
		return $this->request_failed( isset( $json['errorCode'] ) && is_scalar( $json['errorCode'] ) ? (string) $json['errorCode'] : $response['error'], isset( $json['errorDesc'] ) && is_scalar( $json['errorDesc'] ) ? (string) $json['errorDesc'] : '' );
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
		if ( self::param( $params, 'ResNum' ) !== $payment->public_id() ) {
			return $this->result( 'unknown', 'callback_mismatch' );
		}
		$status = self::param( $params, 'Status' );
		$state  = self::param( $params, 'State' );
		if ( '2' !== $status && 'OK' !== $state ) {
			return $this->result( '1' === $status || 'CanceledByUser' === $state ? 'cancelled' : 'failed', '' !== $status ? $status : 'no_status', $state );
		}
		$ref_num = self::param( $params, 'RefNum' );
		if ( ! preg_match( '/^[A-Za-z0-9+\/=_-]{1,100}$/', $ref_num ) ) {
			return $this->result( 'failed', 'invalid_reference' );
		}
		$terminal = self::setting( $settings, 'terminal_id' );
		$body     = array(
			'RefNum'         => $ref_num,
			'TerminalNumber' => (int) $terminal,
		);
		$response = Http::json( self::BASE . '/verifyTxnRandomSessionkey/ipg/VerifyTransaction', $body );
		if ( ! $response['ok'] ) {
			return $this->result( 'unknown', $response['error'] );
		}
		$json   = $response['json'];
		$code   = isset( $json['ResultCode'] ) && is_scalar( $json['ResultCode'] ) ? (int) $json['ResultCode'] : -999;
		$detail = isset( $json['TransactionDetail'] ) && is_array( $json['TransactionDetail'] ) ? $json['TransactionDetail'] : array();
		$text   = isset( $json['ResultDescription'] ) && is_scalar( $json['ResultDescription'] ) ? (string) $json['ResultDescription'] : '';
		if ( 2 === $code && array() === $detail ) {
			// Verified before but without details: the sale may be ours and paid (an earlier answer was lost), never mark it failed.
			return $this->result( 'unknown', '2', $text );
		}
		if ( ( 0 !== $code && 2 !== $code ) || array() === $detail ) {
			return $this->result( -999 === $code ? 'unknown' : 'failed', (string) $code, $text );
		}
		$detail_ref = isset( $detail['RefNum'] ) && is_scalar( $detail['RefNum'] ) ? (string) $detail['RefNum'] : '';
		if ( '' !== $detail_ref && $detail_ref !== $ref_num ) {
			// An answer about another sale: change nothing.
			return $this->result( 'unknown', 'reference_mismatch' );
		}
		$amount       = isset( $detail['OrginalAmount'] ) && is_numeric( $detail['OrginalAmount'] ) ? (int) $detail['OrginalAmount'] : 0;
		$detail_term  = isset( $detail['TerminalNumber'] ) && is_scalar( $detail['TerminalNumber'] ) ? (string) $detail['TerminalNumber'] : '';
		$wrong_amount = $amount !== $payment->amount();
		if ( $wrong_amount || ( '' !== $detail_term && ltrim( $detail_term, '0' ) !== ltrim( $terminal, '0' ) ) ) {
			// The manual: when the amounts differ, the whole sale must be returned to the payer.
			Http::json( self::BASE . '/verifyTxnRandomSessionkey/ipg/ReverseTransaction', $body );
			return $this->result( 'failed', $wrong_amount ? 'amount_mismatch' : 'terminal_mismatch', 'reversed' );
		}
		return $this->result(
			'paid',
			(string) $code,
			0 === $code ? 'verified' : 'verified before',
			$ref_num,
			isset( $detail['MaskedPan'] ) && is_scalar( $detail['MaskedPan'] ) ? (string) $detail['MaskedPan'] : '',
			$amount
		);
	}
}
