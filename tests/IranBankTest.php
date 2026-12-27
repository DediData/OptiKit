<?php
/**
 * Sheba/card validation and masking (ADR-0037).
 *
 * Kept because these rules decide which bank account a refund is paid to: a
 * wrong mod-97 or Luhn check would accept a mistyped account, and a masking
 * mistake would leak full numbers into e-mails and customer pages.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\I18n\Iran_Bank;

final class IranBankTest extends Test_Case {

	public function test_sheba_normalizing_and_mod97(): void {
		$valid = 'IR062960000000100324200001';
		$this->assertSame( $valid, Iran_Bank::normalize_sheba( 'ir06-2960 0000 0010 0324 2000 01' ) );
		$this->assertSame( $valid, Iran_Bank::normalize_sheba( '۰۶۲۹۶۰۰۰۰۰۰۰۱۰۰۳۲۴۲۰۰۰۰۱' ), 'Persian digits without IR' );
		$this->assertSame( $valid, Iran_Bank::normalize_sheba( "IR٠٦\u{200C}2960000000100324200001" ), 'Arabic digits and ZWNJ' );
		$this->assertTrue( Iran_Bank::is_valid_sheba( $valid ) );
		$this->assertFalse( Iran_Bank::is_valid_sheba( 'IR062960000000100324200002' ), 'one digit changed' );
		$this->assertFalse( Iran_Bank::is_valid_sheba( 'DE89370400440532013000' ), 'other country' );
		$this->assertFalse( Iran_Bank::is_valid_sheba( 'IR06296000000010032420000' ), 'too short' );
	}

	public function test_card_luhn(): void {
		$this->assertSame( '6037991199500004', Iran_Bank::normalize_card( '۶۰۳۷-۹۹۱۱-۹۹۵۰-۰۰۰۴' ) );
		$this->assertTrue( Iran_Bank::is_valid_card( '6037991199500004' ) );
		$this->assertFalse( Iran_Bank::is_valid_card( '6037991199500000' ) );
		$this->assertFalse( Iran_Bank::is_valid_card( '603799119950000' ), '15 digits' );
	}

	public function test_holder(): void {
		$this->assertTrue( Iran_Bank::is_valid_holder( Iran_Bank::normalize_holder( "  محمد\u{200C}حسین   رضایی " ) ) );
		$this->assertFalse( Iran_Bank::is_valid_holder( 'A' ) );
		$this->assertFalse( Iran_Bank::is_valid_holder( 'Ali 123' ) );
	}

	public function test_masking_keeps_only_last_four_digits(): void {
		$this->assertSame( 'IR•• •••• •••• •••• •••• ••00 01', Iran_Bank::mask( 'IR062960000000100324200001' ) );
		$this->assertSame( '•••• •••• •••• 0004', Iran_Bank::mask( '6037991199500004' ) );
		$this->assertSame( 'IR06 2960 0000 0010 0324 2000 01', Iran_Bank::format( 'IR062960000000100324200001' ) );
	}
}
