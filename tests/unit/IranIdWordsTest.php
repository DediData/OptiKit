<?php
/**
 * Iranian national code / national ID checksums and amounts in Persian words (ADR-0057).
 *
 * Kept because these rules decide what a buyer can submit at checkout and
 * what is printed as the legal amount of an invoice: a wrong checksum would
 * refuse real customers or accept mistyped identifiers, and a wrong word
 * would misstate the amount.
 *
 * @package Optikit
 */

namespace Optikit\Tests\Unit;

use Optikit\I18n\Iran_Id;
use Optikit\I18n\Persian_Words;
use PHPUnit\Framework\TestCase;

final class IranIdWordsTest extends TestCase {

	public function test_national_code(): void {
		foreach ( array( '0499370899', '0084575948', '0013542419' ) as $code ) {
			$this->assertTrue( Iran_Id::is_valid_national_code( $code ), $code );
		}
		$this->assertTrue( Iran_Id::is_valid_national_code( Iran_Id::compact( '۰۴۹۹-۳۷۰ ۸۹۹' ) ), 'Persian digits, dash and space' );
		$this->assertFalse( Iran_Id::is_valid_national_code( '0499370898' ), 'wrong check digit' );
		$this->assertFalse( Iran_Id::is_valid_national_code( '1111111111' ), 'identical digits' );
		$this->assertFalse( Iran_Id::is_valid_national_code( '049937089' ), 'too short' );
		$this->assertFalse( Iran_Id::is_valid_national_code( '04993708a9' ), 'letter' );
	}

	public function test_legal_national_id(): void {
		foreach ( array( '10380284790', '14007650912', '10320894878' ) as $id ) {
			$this->assertTrue( Iran_Id::is_valid_legal_id( $id ), $id );
		}
		$this->assertFalse( Iran_Id::is_valid_legal_id( '10380284791' ), 'wrong check digit' );
		$this->assertFalse( Iran_Id::is_valid_legal_id( '10300000000' ), 'middle digits zero' );
		$this->assertFalse( Iran_Id::is_valid_legal_id( '1038028479' ), 'too short' );
	}

	public function test_economic_code_shape(): void {
		$this->assertTrue( Iran_Id::is_valid_economic_code( '411111111111' ) );
		$this->assertTrue( Iran_Id::is_valid_economic_code( '10380284790' ) );
		$this->assertFalse( Iran_Id::is_valid_economic_code( '123' ) );
	}

	public function test_persian_words(): void {
		$this->assertSame( 'صفر', Persian_Words::number( 0 ) );
		$this->assertSame( 'سیزده', Persian_Words::number( 13 ) );
		$this->assertSame( 'صد و بیست', Persian_Words::number( 120 ) );
		$this->assertSame( 'یک هزار و یک', Persian_Words::number( 1001 ) );
		$this->assertSame( 'شش میلیون و نهصد و ده هزار', Persian_Words::number( 6910000 ) );
		$this->assertSame( 'یک میلیارد و دویست و پنجاه میلیون', Persian_Words::number( 1250000000 ) );
		$this->assertSame( 'منفی پنج', Persian_Words::number( -5 ) );
		$this->assertSame( '', Persian_Words::number( 1000000000000000 ) );
	}
}
