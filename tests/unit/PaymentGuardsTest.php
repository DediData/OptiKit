<?php
/**
 * Pure guards of the payment layer (ADR-0052): the hosts a gateway secret
 * may be sent to, and the rate-limit key of an IPv6 visitor.
 *
 * Kept because both stop money or credential abuse and are easy to break
 * with a small change (a suffix match without the dot, a /128 key).
 *
 * @package Optikit
 */

namespace Optikit\Tests\Unit;

use Optikit\Payment_Forms\Rest;
use Optikit\Payments\Gateway_Settings;
use PHPUnit\Framework\TestCase;

final class PaymentGuardsTest extends TestCase {

	public function test_host_allowlist(): void {
		$hosts = array( 'pep.shaparak.ir', '*.shaparak.ir', '*.pep.co.ir' );
		$this->assertTrue( Gateway_Settings::host_allowed( 'https://pep.shaparak.ir/dorsa1', $hosts ) );
		$this->assertTrue( Gateway_Settings::host_allowed( 'https://ipg2.shaparak.ir/x', $hosts ) );
		$this->assertTrue( Gateway_Settings::host_allowed( 'https://PEP.CO.IR/', $hosts ) );
		$this->assertFalse( Gateway_Settings::host_allowed( 'https://evilshaparak.ir/', $hosts ), 'suffix without the dot' );
		$this->assertFalse( Gateway_Settings::host_allowed( 'https://shaparak.ir.attacker.example/', $hosts ) );
		$this->assertFalse( Gateway_Settings::host_allowed( 'not a url', $hosts ) );
	}

	public function test_ipv6_rate_limit_uses_the_64_network(): void {
		$this->assertSame( Rest::rate_subject( '2001:db8:1:2::1' ), Rest::rate_subject( '2001:db8:1:2:ffff:ffff:ffff:fffe' ) );
		$this->assertNotSame( Rest::rate_subject( '2001:db8:1:2::1' ), Rest::rate_subject( '2001:db8:1:3::1' ) );
		$this->assertSame( '203.0.113.7', Rest::rate_subject( '203.0.113.7' ) );
	}
}
