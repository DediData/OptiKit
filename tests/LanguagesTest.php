<?php
/**
 * Language-scoped modules (ADR-0021).
 *
 * Kept because a wrong match would show Persian modules on English sites (or
 * hide them on Persian ones), and booting by a visitor-independent rule is
 * what keeps cached front-end pages consistent.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Core\Languages;

final class LanguagesTest extends Test_Case {

	public function test_codes_match_locales_by_prefix_or_exactly(): void {
		$this->assertTrue( Languages::matches( array( 'fa' ), 'fa_IR' ) );
		$this->assertTrue( Languages::matches( array( 'fa' ), 'fa' ) );
		$this->assertFalse( Languages::matches( array( 'fa' ), 'fab_XX' ) );
		$this->assertFalse( Languages::matches( array( 'fa' ), 'en_US' ) );
		$this->assertTrue( Languages::matches( array( 'fa_IR' ), 'fa_IR' ) );
		$this->assertFalse( Languages::matches( array( 'fa_IR' ), 'fa_AF' ) );
		$this->assertSame( array( 'fa', 'de_DE_formal' ), Languages::normalize( array( 'fa', 'FA', 'x', 'de_DE_formal', 3, 'fa' ) ) );
	}

	public function test_availability_rule(): void {
		switch_to_locale( 'en_US' );
		$this->assertTrue( Languages::available( array(), false, false ), 'general modules are always available' );
		$this->assertTrue( Languages::available( array( 'fa' ), true, false ), 'the all-languages option shows every language module' );
		$this->assertFalse( Languages::available( array( 'fa' ), false, true ), 'English site, logged-out: hidden' );
		restore_previous_locale();
	}
}
