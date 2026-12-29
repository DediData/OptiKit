<?php
/**
 * Jalali Dates: which formats stay Gregorian (review L2, ADR-0051).
 *
 * Kept because a Jalali value in a `datetime` attribute or schema is an
 * invalid machine date (year 1405) that search engines read silently.
 *
 * @package Optikit
 */

namespace Optikit\Tests\Unit;

use Optikit\Modules\Jalali_Dates;
use PHPUnit\Framework\TestCase;

final class JalaliMachineFormatTest extends TestCase {

	public static function setUpBeforeClass(): void {
		if ( ! class_exists( Jalali_Dates::class, false ) ) {
			require_once dirname( __DIR__, 2 ) . '/modules/jalali-dates/class-jalali-dates.php';
		}
	}

	public function test_site_format_is_display_only_when_not_named(): void {
		if ( function_exists( 'update_option' ) ) {
			$this->markTestSkipped( 'Runs in the unit suite (stubbed get_option).' );
		}
		$GLOBALS['optikit_unit_options']['date_format'] = 'Y-m-d';
		$GLOBALS['optikit_unit_options']['time_format'] = 'H:i';
		$this->assertFalse( Jalali_Dates::is_machine_format( 'Y-m-d' ), 'site default: display' );
		$this->assertTrue( Jalali_Dates::is_machine_format( 'Y-m-d', true ), 'named by the theme: machine' );
		$this->assertTrue( Jalali_Dates::is_machine_format( 'c' ) );
		$this->assertFalse( Jalali_Dates::is_machine_format( 'j F Y', true ) );
		$this->assertFalse( Jalali_Dates::is_machine_format( '' ) );
	}
}
