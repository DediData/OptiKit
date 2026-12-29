<?php
/**
 * Language-scoped modules (ADR-0021) and scopes of languages, countries and
 * currencies (ADR-0044).
 *
 * Kept because a wrong match would show Persian modules on English sites (or
 * rial gateways in a dollar store), and booting by a visitor-independent rule
 * is what keeps cached front-end pages consistent.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Core\Languages;
use Optikit\Core\Scope;
use Optikit\Core\Settings;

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

	public function test_scope_combines_dimensions_with_and_values_with_or(): void {
		$rial = array(
			'countries'  => array( 'ir' ),
			'currencies' => array( 'IRR', 'IRT' ),
		);
		$this->assertSame( array( 'IR' ), Scope::of( $rial )['countries'] );
		$iran = array(
			'languages'  => array( 'en_US' ),
			'countries'  => array( 'IR' ),
			'currencies' => array( 'IRT' ),
		);
		$this->assertTrue( Scope::matches( Scope::of( $rial ), $iran ) );
		$this->assertFalse( Scope::matches( Scope::of( $rial ), array_merge( $iran, array( 'currencies' => array( 'USD' ) ) ) ), 'a dollar store does not get rial items' );
		$this->assertFalse( Scope::matches( Scope::of( $rial ), array_merge( $iran, array( 'currencies' => array() ) ) ), 'an unknown currency does not match' );
		$this->assertFalse( Scope::matches( Scope::of( array( 'languages' => array( 'fa' ) ) + $rial ), $iran ), 'every declared dimension must match' );
		$this->assertTrue( Scope::matches( Scope::of( array() ), array() ), 'no scope: always' );
		$this->assertSame( 'IR', Scope::locale_region( 'fa_IR' ) );
		$this->assertSame( '', Scope::locale_region( 'fa' ) );
	}

	public function test_show_all_replaces_all_languages(): void {
		$stored = get_option( Settings::OPTION, false );
		update_option( Settings::OPTION, array( 'general' => array( 'all_languages' => true ) ) );
		$settings = new Settings();
		$this->assertTrue( $settings->general( 'show_all' ), 'the pre-1.13.0 value is kept' );
		$this->assertTrue( $settings->general( 'all_languages' ), 'the old name still reads' );
		if ( false === $stored ) {
			delete_option( Settings::OPTION );
		} else {
			update_option( Settings::OPTION, $stored );
		}
	}
}
