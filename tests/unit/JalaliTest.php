<?php
/**
 * Jalali engine over a wide range (ADR-0023).
 *
 * Kept because every Jalali date the plugin shows or parses goes through
 * these two functions; a round trip over four centuries catches any leap
 * year or break-table mistake.
 *
 * @package Optikit
 */

namespace Optikit\Tests\Unit;

use Optikit\I18n\Jalali;
use PHPUnit\Framework\TestCase;

final class JalaliTest extends TestCase {

	public function test_round_trip_and_continuity_1800_to_2200(): void {
		$day  = new \DateTimeImmutable( '1800-01-01', new \DateTimeZone( 'UTC' ) );
		$end  = new \DateTimeImmutable( '2200-12-31', new \DateTimeZone( 'UTC' ) );
		$prev = null;
		$bad  = 0;
		while ( $day <= $end ) {
			list( $gy, $gm, $gd ) = array_map( 'intval', explode( '-', $day->format( 'Y-n-j' ) ) );
			$j                    = Jalali::from_gregorian( $gy, $gm, $gd );
			if ( array( $gy, $gm, $gd ) !== Jalali::to_gregorian( $j[0], $j[1], $j[2] ) || ! Jalali::is_valid( $j[0], $j[1], $j[2] ) ) {
				++$bad;
			}
			if ( null !== $prev ) {
				$next = $prev[2] < Jalali::month_days( $prev[0], $prev[1] ) ? array( $prev[0], $prev[1], $prev[2] + 1 ) : ( $prev[1] < 12 ? array( $prev[0], $prev[1] + 1, 1 ) : array( $prev[0] + 1, 1, 1 ) );
				if ( $next !== $j ) {
					++$bad;
				}
			}
			$prev = $j;
			$day  = $day->modify( '+1 day' );
		}
		$this->assertSame( 0, $bad );
	}

	public function test_known_dates(): void {
		$this->assertSame( array( 1405, 1, 1 ), Jalali::from_gregorian( 2026, 3, 21 ) );
		$this->assertSame( array( 1403, 12, 30 ), Jalali::from_gregorian( 2025, 3, 20 ) );
		$this->assertTrue( Jalali::is_leap( 1403 ) );
		$this->assertTrue( Jalali::is_leap( 1408 ) );
		$this->assertFalse( Jalali::is_leap( 1404 ) );
	}
}
