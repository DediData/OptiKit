<?php
/**
 * Payment Forms: server-side amount and the signed form token (ADR-0047).
 *
 * Kept because money depends on it: the amount sent to the gateway is decided
 * here, never by the browser, and the token is the only thing between a
 * public endpoint and a bot.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Payment_Forms\Forms;
use Optikit\Payment_Forms\Rest;

final class PaymentFormsTest extends Test_Case {

	/**
	 * A form with the defaults and the given settings.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return array<string, mixed>
	 */
	private function form( array $settings ): array {
		return array_merge( Forms::defaults(), array( 'id' => 1 ), $settings );
	}

	public function test_parse_amount_accepts_persian_digits_and_separators(): void {
		$this->assertSame( 150000, Forms::parse_amount( '۱۵۰٬۰۰۰' ) );
		$this->assertSame( 2500000, Forms::parse_amount( '2,500,000' ) );
		$this->assertSame( 70000, Forms::parse_amount( '٧٠٠٠٠' ) );
		$this->assertNull( Forms::parse_amount( '-5' ) );
		$this->assertNull( Forms::parse_amount( '12.5' ) );
		$this->assertNull( Forms::parse_amount( '1e5' ) );
		$this->assertNull( Forms::parse_amount( array( 1 ) ) );
	}

	public function test_fixed_amount_ignores_the_submitted_amount(): void {
		$form   = $this->form( array( 'mode' => 'fixed', 'amount' => 250000 ) );
		$result = Forms::validate_submission( $form, array( 'amount' => '1', 'name' => 'A', 'gateway' => 'zarinpal' ), array( 'zarinpal' => 'Zarinpal' ) );
		$this->assertSame( array(), $result[1] );
		$this->assertSame( 250000, $result[0]['amount'] );
	}

	public function test_free_amount_limits(): void {
		$form    = $this->form( array( 'mode' => 'free', 'min' => 10000, 'max' => 5000000 ) );
		$offered = array( 'zibal' => 'Zibal' );
		$this->assertArrayHasKey( 'amount', Forms::validate_submission( $form, array( 'amount' => '9999', 'name' => 'A' ), $offered )[1] );
		$this->assertArrayHasKey( 'amount', Forms::validate_submission( $form, array( 'amount' => '5000001', 'name' => 'A' ), $offered )[1] );
		$this->assertArrayHasKey( 'amount', Forms::validate_submission( $form, array( 'amount' => '', 'name' => 'A' ), $offered )[1] );
		$ok = Forms::validate_submission( $form, array( 'amount' => '۲۰٬۰۰۰', 'name' => 'A' ), $offered );
		$this->assertSame( array(), $ok[1] );
		$this->assertSame( 20000, $ok[0]['amount'] );
		$this->assertSame( 'zibal', $ok[0]['gateway'] );
	}

	public function test_presets_without_custom_accept_only_presets(): void {
		$form    = $this->form( array( 'mode' => 'presets', 'presets' => array( 500000, 1000000 ), 'custom' => false ) );
		$offered = array( 'zibal' => 'Zibal' );
		$this->assertSame( array(), Forms::validate_submission( $form, array( 'amount' => '1000000', 'name' => 'A' ), $offered )[1] );
		$this->assertArrayHasKey( 'amount', Forms::validate_submission( $form, array( 'amount' => '1', 'name' => 'A' ), $offered )[1] );
	}

	public function test_gateway_must_be_offered(): void {
		$form   = $this->form( array( 'mode' => 'fixed', 'amount' => 1000 ) );
		$result = Forms::validate_submission( $form, array( 'name' => 'A', 'gateway' => 'mellat' ), array( 'zarinpal' => 'Zarinpal', 'zibal' => 'Zibal' ) );
		$this->assertArrayHasKey( 'gateway', $result[1] );
	}

	public function test_token_age_signature_and_form(): void {
		$now   = time();
		$token = Rest::make_token( $now - 10, 7 );
		$this->assertTrue( Rest::token_ok( $token, $now, 7 ) );
		$this->assertFalse( Rest::token_ok( $token, $now, 8 ), 'a token is for one form only (ADR-0052)' );
		$this->assertFalse( Rest::token_ok( Rest::make_token( $now, 7 ), $now, 7 ), 'too young' );
		$this->assertFalse( Rest::token_ok( Rest::make_token( $now - Rest::TOKEN_MAX_AGE - 1, 7 ), $now, 7 ), 'too old' );
		$forged = substr( $token, 0, -1 ) . ( '0' === substr( $token, -1 ) ? '1' : '0' );
		$this->assertFalse( Rest::token_ok( $forged, $now, 7 ), 'forged signature' );
		$this->assertFalse( Rest::token_ok( ( $now - 10 ) . '.zz', $now, 7 ), 'malformed' );
		$this->assertNotSame( Rest::make_token( $now - 10, 7 ), Rest::make_token( $now - 10, 7 ), 'random nonce: every token differs' );
	}
}
