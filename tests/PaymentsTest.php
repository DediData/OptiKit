<?php
/**
 * Payment layer and gateway drivers with mocked HTTP (ADR-0041, ADR-0042).
 *
 * Kept because money depends on it: the bank gateways (Mellat, Saman,
 * Pasargad) cannot be tried without a terminal and an Iranian server IP, so
 * these tests (responses shaped like the examples in the official
 * documentation) are their only automated coverage. They also pin the
 * security rules: callback values are never trusted, a payment is verified
 * once, amounts and bank receipts are checked.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Payments\Gateway_Settings;
use Optikit\Payments\Gateways\Mellat;
use Optikit\Payments\Options;
use Optikit\Payments\Payment;
use Optikit\Payments\Payments;
use Optikit\Payments\Repository;
use Optikit\Payments\Secrets;

final class PaymentsTest extends Test_Case {

	/**
	 * Queued fake responses: URL fragment => list of bodies (string) in order.
	 *
	 * @var array<string, array<int, string>>
	 */
	private $responses = array();

	/**
	 * Requests made: list of [url, body].
	 *
	 * @var array<int, array{0: string, 1: string}>
	 */
	private $requests = array();

	/**
	 * Consumer calls: list of [callback, status].
	 *
	 * @var array<int, array{0: string, 1: string}>
	 */
	private $calls = array();

	/**
	 * Stored gateway settings before the test.
	 *
	 * @var mixed
	 */
	private $gateway_option;

	/**
	 * The layer under test.
	 *
	 * @var Payments
	 */
	private $payments;

	protected function setUp(): void {
		parent::setUp();
		$this->gateway_option = get_option( Gateway_Settings::OPTION, null );
		Repository::install();
		$this->payments = new Payments( new Repository() );
		$this->payments->register_consumer(
			'phpunit',
			array(
				'return_url' => static function ( Payment $payment, string $outcome ): string {
					return home_url( '/?done=' . $outcome );
				},
				'on_paid'    => function ( Payment $payment ): void {
					$this->calls[] = array( 'paid', $payment->status() );
				},
				'on_failed'  => function ( Payment $payment ): void {
					$this->calls[] = array( 'failed', $payment->status() );
				},
			)
		);
		update_option(
			Gateway_Settings::OPTION,
			array(
				'zarinpal' => array(
					'enabled'     => true,
					'merchant_id' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
				),
				'zibal'    => array(
					'enabled'  => true,
					'merchant' => 'zibal-merchant',
				),
				'mellat'   => array(
					'enabled'     => true,
					'terminal_id' => '1234',
					'username'    => 'user',
					'password'    => 'pass',
				),
				'saman'    => array(
					'enabled'     => true,
					'terminal_id' => '2015',
				),
				'pasargad' => array(
					'enabled'         => true,
					'base_url'        => 'https://pep.shaparak.ir/dorsa1',
					'terminal_number' => '12345678',
					'username'        => 'user',
					'password'        => 'pass',
				),
			),
			false
		);
		add_filter( 'pre_http_request', array( $this, 'fake_http' ), 10, 3 );
	}

	protected function tearDown(): void {
		global $wpdb;
		remove_filter( 'pre_http_request', array( $this, 'fake_http' ), 10 );
		$table = Repository::table();
		$logs  = Repository::log_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Test cleanup of our own tables.
		$wpdb->query( "DELETE FROM {$logs} WHERE payment_id IN (SELECT id FROM {$table} WHERE consumer = 'phpunit')" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Test cleanup of our own tables.
		$wpdb->query( 'DELETE FROM ' . Repository::receipts_table() . " WHERE payment_id IN (SELECT id FROM {$table} WHERE consumer = 'phpunit')" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Test cleanup of our own tables.
		$wpdb->query( "DELETE FROM {$table} WHERE consumer = 'phpunit'" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Test cleanup of our own tables.
		$wpdb->query( 'DELETE FROM ' . Repository::receipts_table() . " WHERE gateway LIKE 'phpunit%' OR reference LIKE 'phpunit-%'" );
		wp_set_current_user( 0 );
		Options::delete();
		Secrets::reset();
		if ( null === $this->gateway_option ) {
			delete_option( Gateway_Settings::OPTION );
		} else {
			update_option( Gateway_Settings::OPTION, $this->gateway_option, false );
		}
		parent::tearDown();
	}

	/**
	 * Filter pre_http_request: answers from the queue, records the request.
	 *
	 * @param mixed  $pre  Preempt value.
	 * @param array  $args Request arguments.
	 * @param string $url  URL.
	 * @return array<string, mixed>
	 */
	public function fake_http( $pre, $args, $url ) {
		$this->requests[] = array( $url, (string) $args['body'] );
		foreach ( $this->responses as $fragment => $bodies ) {
			if ( false !== strpos( $url . ' ' . $args['body'], $fragment ) && array() !== $bodies ) {
				$body = array_shift( $this->responses[ $fragment ] );
				return array(
					'headers'  => array(),
					'body'     => $body,
					'response' => array(
						'code'    => 200,
						'message' => 'OK',
					),
					'cookies'  => array(),
				);
			}
		}
		return new \WP_Error( 'http_request_failed', 'no fake response for ' . $url );
	}

	/**
	 * Queues a fake answer.
	 *
	 * @param string $fragment Part of the URL or body that selects it.
	 * @param mixed  $body     Array (JSON) or string.
	 */
	private function answer( string $fragment, $body ): void {
		$this->responses[ $fragment ][] = is_string( $body ) ? $body : (string) wp_json_encode( $body );
	}

	/**
	 * A SOAP answer of Behpardakht.
	 *
	 * @param string $operation Operation.
	 * @param string $value     Returned text.
	 * @return string
	 */
	private static function soap( string $operation, string $value ): string {
		return '<?xml version="1.0"?><soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body><ns2:' . $operation . 'Response xmlns:ns2="http://interfaces.core.sw.bps.com/"><return>' . $value . '</return></ns2:' . $operation . 'Response></soap:Body></soap:Envelope>';
	}

	/**
	 * Starts a payment of 15,000 toman (150,000 rials).
	 *
	 * @param string $gateway Gateway id.
	 * @return array{payment: Payment, redirect: string}
	 */
	private function start( string $gateway ): array {
		$result = $this->payments->create(
			array(
				'gateway'      => $gateway,
				'consumer'     => 'phpunit',
				'consumer_ref' => '42',
				'amount'       => 15000,
				'currency'     => 'IRT',
				'description'  => 'Test',
				'mobile'       => '+98 912 123 4567',
			)
		);
		$this->assertIsArray( $result );
		$this->assertSame( 150000, $result['payment']->amount() );
		$this->assertSame( Payment::REDIRECTED, $result['payment']->status() );
		return $result;
	}

	/**
	 * Fresh copy of a payment.
	 *
	 * @param Payment $payment Payment.
	 * @return Payment
	 */
	private function fresh( Payment $payment ): Payment {
		$fresh = $this->payments->repository()->find( $payment->id() );
		$this->assertNotNull( $fresh );
		return $fresh;
	}

	public function test_zarinpal_verifies_the_stored_authority_once(): void {
		$this->answer( 'request.json', array( 'data' => array( 'code' => 100, 'authority' => 'A0000000000000000000000000000000abcd' ) ) );
		$started = $this->start( 'zarinpal' );
		$this->assertSame( 'https://payment.zarinpal.com/pg/StartPay/A0000000000000000000000000000000abcd', $started['redirect'] );
		$this->assertStringContainsString( '"amount":150000', $this->requests[0][1] );
		$this->assertStringContainsString( '"mobile":"09121234567"', $this->requests[0][1] );

		$this->answer( 'verify.json', array( 'data' => array( 'code' => 100, 'ref_id' => 201, 'card_pan' => '502229******5995' ) ) );
		// A forged Authority in the callback is ignored: the stored one is verified.
		$outcome = $this->payments->process( $started['payment'], array( 'Authority' => 'FORGED', 'Status' => 'OK' ) );
		$this->assertSame( 'paid', $outcome );
		$this->assertStringContainsString( 'A0000000000000000000000000000000abcd', $this->requests[1][1] );
		$paid = $this->fresh( $started['payment'] );
		$this->assertSame( '201', $paid->reference() );
		$this->assertSame( array( array( 'paid', 'paid' ) ), $this->calls );

		// Double callback: no second call to the gateway, no second notification.
		$this->assertSame( 'paid', $this->payments->process( $paid, array() ) );
		$this->assertCount( 2, $this->requests );
		$this->assertCount( 1, $this->calls );
	}

	public function test_zarinpal_cancel_and_network_error(): void {
		$this->answer( 'request.json', array( 'data' => array( 'code' => 100, 'authority' => 'A0000000000000000000000000000000ffff' ) ) );
		$started = $this->start( 'zarinpal' );
		// No answer: the payment keeps waiting (can be checked again).
		$this->assertSame( 'pending', $this->payments->process( $started['payment'], array( 'Status' => 'NOK' ) ) );
		$this->assertSame( Payment::REDIRECTED, $this->fresh( $started['payment'] )->status() );
		$this->answer( 'verify.json', array( 'errors' => array( 'code' => -51, 'message' => 'Session is not valid' ) ) );
		$this->assertSame( 'cancelled', $this->payments->process( $this->fresh( $started['payment'] ), array( 'Status' => 'NOK' ) ) );
		$this->assertSame( array( array( 'failed', 'cancelled' ) ), $this->calls );
	}

	public function test_zibal_amount_mismatch_fails(): void {
		$this->answer( 'v1/request', array( 'result' => 100, 'trackId' => 3714061657 ) );
		$started = $this->start( 'zibal' );
		$this->assertSame( 'https://gateway.zibal.ir/start/3714061657', $started['redirect'] );
		$this->answer( 'v1/verify', array( 'result' => 100, 'amount' => 1000, 'refNumber' => 'R1', 'cardNumber' => '62741****44' ) );
		$this->assertSame( 'failed', $this->payments->process( $started['payment'], array( 'success' => '1' ) ) );
		$this->assertSame( 'amount_mismatch', $this->fresh( $started['payment'] )->error_code() );
	}

	public function test_mellat_soap_flow_and_callback_checks(): void {
		$this->answer( 'bpPayRequest', self::soap( 'bpPayRequest', '0,AF82041a2Bf6989c7fF9' ) );
		$started = $this->start( 'mellat' );
		$payment = $started['payment'];
		$this->assertStringContainsString( 'optikit_pay=' . $payment->public_id(), $started['redirect'] );
		$this->assertStringContainsString( '<amount>150000</amount>', $this->requests[0][1] );
		$this->assertMatchesRegularExpression( '/^\d{15}$/', $payment->gateway_order() );
		$meta = $payment->meta();
		$this->assertSame( 'POST', $meta['redirect']['method'] );
		$this->assertSame( 'AF82041a2Bf6989c7fF9', $meta['redirect']['fields']['RefId'] );

		// A callback for another sale changes nothing and calls nobody.
		$this->assertSame( 'pending', $this->payments->process( $payment, array( 'RefId' => 'OTHER', 'ResCode' => '0', 'SaleReferenceId' => '1' ) ) );
		$this->assertCount( 1, $this->requests );

		$this->answer( 'bpVerifyRequest', self::soap( 'bpVerifyRequest', '0' ) );
		$this->answer( 'bpSettleRequest', self::soap( 'bpSettleRequest', '0' ) );
		$outcome = $this->payments->process(
			$this->fresh( $payment ),
			array(
				'RefId'           => 'AF82041a2Bf6989c7fF9',
				'ResCode'         => '0',
				'SaleOrderId'     => $payment->gateway_order(),
				'SaleReferenceId' => '155589476789',
				'CardHolderPan'   => '610433******7004',
			)
		);
		$this->assertSame( 'paid', $outcome );
		$this->assertStringContainsString( '<saleReferenceId>155589476789</saleReferenceId>', $this->requests[1][1] );
		$this->assertSame( '155589476789', $this->fresh( $payment )->reference() );
	}

	public function test_mellat_failed_settle_is_reversed(): void {
		$this->answer( 'bpPayRequest', self::soap( 'bpPayRequest', '0,AF82041a2Bf6989c7fF8' ) );
		$payment = $this->start( 'mellat' )['payment'];
		$this->answer( 'bpVerifyRequest', self::soap( 'bpVerifyRequest', '0' ) );
		$this->answer( 'bpSettleRequest', self::soap( 'bpSettleRequest', '415' ) );
		$this->answer( 'bpReversalRequest', self::soap( 'bpReversalRequest', '0' ) );
		$outcome = $this->payments->process(
			$payment,
			array(
				'RefId'           => 'AF82041a2Bf6989c7fF8',
				'ResCode'         => '0',
				'SaleReferenceId' => '155589476790',
			)
		);
		$this->assertSame( 'failed', $outcome );
		$this->assertStringContainsString( 'bpReversalRequest', end( $this->requests )[1] );

		// A failed verify is reversed too (no settle).
		$this->answer( 'bpPayRequest', self::soap( 'bpPayRequest', '0,AF82041a2Bf6989c7fF7' ) );
		$second = $this->start( 'mellat' )['payment'];
		$this->answer( 'bpVerifyRequest', self::soap( 'bpVerifyRequest', '34' ) );
		$this->answer( 'bpReversalRequest', self::soap( 'bpReversalRequest', '0' ) );
		$outcome = $this->payments->process(
			$second,
			array(
				'RefId'           => 'AF82041a2Bf6989c7fF7',
				'ResCode'         => '0',
				'SaleReferenceId' => '155589476791',
			)
		);
		$this->assertSame( 'failed', $outcome );
		$this->assertStringContainsString( 'bpReversalRequest', end( $this->requests )[1] );
		$this->assertStringNotContainsString( 'bpSettleRequest', implode( ' ', array_column( array_slice( $this->requests, -2 ), 1 ) ) );
	}

	public function test_saman_receipt_is_used_once_and_amount_checked(): void {
		$verified = array(
			'TransactionDetail' => array(
				'RRN'            => '14226761817',
				'RefNum'         => 'jJnBmy/IojtTemplUH5ke9ULCGtDtb',
				'MaskedPan'      => '621986****8080',
				'TerminalNumber' => 2015,
				'OrginalAmount'  => 150000,
				'AffectiveAmount' => 150000,
			),
			'ResultCode'        => 0,
			'ResultDescription' => 'OK',
			'Success'           => true,
		);
		$this->answer( 'onlinepg/onlinepg', array( 'status' => 1, 'token' => '2c3c1fefac5a48eeb9f9be7e445dd9b2' ) );
		$first = $this->start( 'saman' )['payment'];
		$this->answer( 'VerifyTransaction', $verified );
		$callback = array(
			'State'  => 'OK',
			'Status' => '2',
			'RefNum' => 'jJnBmy/IojtTemplUH5ke9ULCGtDtb',
			'ResNum' => $first->public_id(),
		);
		$this->assertSame( 'paid', $this->payments->process( $first, $callback ) );

		// The same receipt presented for a second payment is refused (double spending).
		$this->answer( 'onlinepg/onlinepg', array( 'status' => 1, 'token' => '2c3c1fefac5a48eeb9f9be7e445dd9b3' ) );
		$second = $this->start( 'saman' )['payment'];
		$this->answer( 'VerifyTransaction', array_merge( $verified, array( 'ResultCode' => 2 ) ) );
		$callback['ResNum'] = $second->public_id();
		$this->assertSame( 'failed', $this->payments->process( $second, $callback ) );
		$this->assertSame( 'reference_reused', $this->fresh( $second )->error_code() );

		// A different amount at the bank: reversed and failed.
		$this->answer( 'onlinepg/onlinepg', array( 'status' => 1, 'token' => '2c3c1fefac5a48eeb9f9be7e445dd9b4' ) );
		$third                                         = $this->start( 'saman' )['payment'];
		$verified['TransactionDetail']['OrginalAmount'] = 1000;
		$verified['TransactionDetail']['RefNum']        = 'other';
		$this->answer( 'VerifyTransaction', $verified );
		$this->answer( 'ReverseTransaction', array( 'ResultCode' => 0 ) );
		$callback['ResNum'] = $third->public_id();
		$callback['RefNum'] = 'other';
		$this->assertSame( 'failed', $this->payments->process( $third, $callback ) );
		$this->assertStringContainsString( 'ReverseTransaction', end( $this->requests )[0] );

		// "Verified before" without details is never marked failed: the payment waits.
		$this->answer( 'onlinepg/onlinepg', array( 'status' => 1, 'token' => '2c3c1fefac5a48eeb9f9be7e445dd9b5' ) );
		$fourth = $this->start( 'saman' )['payment'];
		$this->answer( 'VerifyTransaction', array( 'ResultCode' => 2, 'ResultDescription' => 'repeated', 'Success' => true ) );
		$callback['ResNum'] = $fourth->public_id();
		$callback['RefNum'] = 'fourth';
		$this->assertSame( 'pending', $this->payments->process( $fourth, $callback ) );
	}

	public function test_pasargad_confirm_and_confirmed_before(): void {
		$token = array( 'resultCode' => 0, 'token' => 'eyJhbGciOiJIUzI1NiJ9.abc.def' );
		$this->answer( 'getToken', $token );
		$this->answer( 'payment/purchase', array( 'resultCode' => 0, 'data' => array( 'urlId' => '8dcc5cd0ef7348548f8dc2ab29ebe11a', 'url' => 'https://pep.shaparak.ir/dorsa1/8dcc5cd0ef7348548f8dc2ab29ebe11a' ) ) );
		$started = $this->start( 'pasargad' );
		$this->assertSame( 'https://pep.shaparak.ir/dorsa1/8dcc5cd0ef7348548f8dc2ab29ebe11a', $started['redirect'] );
		$this->answer( 'getToken', $token );
		$this->answer( 'confirm-transactions', array( 'resultCode' => 13029, 'resultMsg' => 'confirmed before' ) );
		$this->answer( 'getToken', $token );
		$this->answer( 'payment-inquiry', array( 'resultCode' => 0, 'data' => array( 'status' => 13029, 'amount' => 150000, 'referenceNumber' => '141010000008', 'cardNumber' => '603770******0340' ) ) );
		$outcome = $this->payments->process(
			$started['payment'],
			array(
				'invoiceId' => $started['payment']->gateway_order(),
				'status'    => 'success',
			)
		);
		$this->assertSame( 'paid', $outcome );
		$this->assertSame( '141010000008', $this->fresh( $started['payment'] )->reference() );

		// Undecided at the bank (inquiry status 2): the payment waits instead of failing.
		$this->answer( 'getToken', $token );
		$this->answer( 'payment/purchase', array( 'resultCode' => 0, 'data' => array( 'urlId' => '8dcc5cd0ef7348548f8dc2ab29ebe11b', 'url' => 'https://pep.shaparak.ir/dorsa1/8dcc5cd0ef7348548f8dc2ab29ebe11b' ) ) );
		$second = $this->start( 'pasargad' )['payment'];
		$this->answer( 'getToken', $token );
		$this->answer( 'confirm-transactions', array( 'resultCode' => 13029 ) );
		$this->answer( 'getToken', $token );
		$this->answer( 'payment-inquiry', array( 'resultCode' => 0, 'data' => array( 'status' => 2 ) ) );
		$this->assertSame( 'pending', $this->payments->process( $second, array( 'status' => 'unknown' ) ) );

		// Confirmed for another amount: reversed and failed.
		$this->answer( 'getToken', $token );
		$this->answer( 'confirm-transactions', array( 'resultCode' => 0, 'data' => array( 'amount' => 1000, 'referenceNumber' => '141010000009' ) ) );
		$this->answer( 'getToken', $token );
		$this->answer( 'reverse-transactions', array( 'resultCode' => 0 ) );
		$this->assertSame( 'failed', $this->payments->process( $this->fresh( $second ), array( 'status' => 'success' ) ) );
		$this->assertStringContainsString( 'reverse-transactions', end( $this->requests )[0] );
	}

	public function test_state_token_and_secret_masking(): void {
		$this->answer( 'v1/request', array( 'result' => 100, 'trackId' => 3714061658 ) );
		$payment = $this->start( 'zibal' )['payment'];
		$this->assertNull( $this->payments->authorize( $payment->public_id(), str_repeat( 'a', 32 ) ) );

		$gateway = $this->payments->gateway( 'mellat' );
		$this->assertNotNull( $gateway );
		$masked = Gateway_Settings::masked( $gateway );
		$this->assertStringNotContainsString( 'pass', (string) $masked['password'] );
		// An empty secret keeps the stored one.
		$this->assertSame( array(), Gateway_Settings::save( $gateway, array( 'password' => '' ) ) );
		$this->assertSame( 'pass', Gateway_Settings::get( $gateway )['password'] );
	}

	/**
	 * Moves a payment's last change back in time (background re-check, stale verification).
	 *
	 * @param Payment $payment Payment.
	 * @param int     $seconds Seconds.
	 */
	private function age( Payment $payment, int $seconds ): void {
		global $wpdb;
		$wpdb->update( Repository::table(), array( 'updated_at' => gmdate( 'Y-m-d H:i:s', time() - $seconds ) ), array( 'id' => $payment->id() ) );
	}

	public function test_receipt_claim_is_atomic_across_payments(): void {
		$repository = $this->payments->repository();
		// One receipt, one holder: the INSERT on the primary key decides, not a SELECT (H1, ADR-0052).
		$this->assertTrue( $repository->claim_reference( 'phpunit', 'phpunit-R1', 1001 ) );
		$this->assertFalse( $repository->claim_reference( 'phpunit', 'phpunit-R1', 1002 ) );
		$this->assertTrue( $repository->claim_reference( 'phpunit', 'phpunit-R1', 1001 ), 'the holder may claim again (re-check)' );
		$this->assertTrue( $repository->claim_reference( 'phpunit-other', 'phpunit-R1', 1002 ), 'receipts are per gateway' );

		// The race the SELECT check could not stop: payment A holds the receipt but is not marked paid yet.
		$this->answer( 'onlinepg/onlinepg', array( 'status' => 1, 'token' => '2c3c1fefac5a48eeb9f9be7e445dd9c1' ) );
		$second = $this->start( 'saman' )['payment'];
		$this->assertTrue( $repository->claim_reference( 'saman', 'phpunit-race', 999999 ) );
		$this->answer(
			'VerifyTransaction',
			array(
				'TransactionDetail' => array(
					'RefNum'         => 'phpunit-race',
					'TerminalNumber' => 2015,
					'OrginalAmount'  => 150000,
				),
				'ResultCode'        => 2,
			)
		);
		$outcome = $this->payments->process(
			$second,
			array(
				'State'  => 'OK',
				'Status' => '2',
				'RefNum' => 'phpunit-race',
				'ResNum' => $second->public_id(),
			)
		);
		$this->assertSame( 'failed', $outcome );
		$this->assertSame( 'reference_reused', $this->fresh( $second )->error_code() );
	}

	public function test_receipts_backfill_from_paid_payments(): void {
		global $wpdb;
		$this->answer( 'v1/request', array( 'result' => 100, 'trackId' => 3714061670 ) );
		$payment = $this->start( 'zibal' )['payment'];
		$wpdb->update(
			Repository::table(),
			array(
				'status'    => Payment::PAID,
				'reference' => 'phpunit-old-receipt',
			),
			array( 'id' => $payment->id() )
		);
		$this->assertGreaterThanOrEqual( 1, $this->payments->repository()->backfill_receipts() );
		$this->assertFalse( $this->payments->repository()->claim_reference( 'zibal', 'phpunit-old-receipt', $payment->id() + 1 ) );
		$this->assertTrue( $this->payments->repository()->claim_reference( 'zibal', 'phpunit-old-receipt', $payment->id() ) );
	}

	public function test_test_mode_is_stored_and_verified_in_its_mode(): void {
		wp_set_current_user( self::admin() );
		$all                        = get_option( Gateway_Settings::OPTION );
		$all['zarinpal']['sandbox'] = true;
		update_option( Gateway_Settings::OPTION, $all, false );
		$this->answer( 'request.json', array( 'data' => array( 'code' => 100, 'authority' => 'S0000000000000000000000000000000abcd' ) ) );
		$started = $this->start( 'zarinpal' );
		$this->assertTrue( $started['payment']->is_test() );
		$this->assertStringStartsWith( 'https://sandbox.zarinpal.com/', $started['redirect'] );
		// The owner turns test mode off before the payer comes back: verified on the sandbox anyway (H2, ADR-0052).
		$all['zarinpal']['sandbox'] = false;
		update_option( Gateway_Settings::OPTION, $all, false );
		$this->answer( 'verify.json', array( 'data' => array( 'code' => 100, 'ref_id' => 'phpunit-test-ref' ) ) );
		$this->assertSame( 'paid', $this->payments->process( $started['payment'], array( 'Status' => 'OK' ) ) );
		$this->assertStringStartsWith( 'https://sandbox.zarinpal.com/', end( $this->requests )[0] );
		// A live payment is verified live.
		$this->answer( 'request.json', array( 'data' => array( 'code' => 100, 'authority' => 'L0000000000000000000000000000000abcd' ) ) );
		$live = $this->start( 'zarinpal' )['payment'];
		$this->assertFalse( $live->is_test() );
	}

	public function test_test_mode_woocommerce_order_is_put_on_hold(): void {
		if ( ! function_exists( 'wc_create_order' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active on the test site.' );
		}
		( new \Optikit\Payments\WooCommerce\Integration( $this->payments ) )->register_consumer();
		$order = wc_create_order();
		$order->set_currency( 'IRT' );
		$order->set_total( 15000 );
		$order->save();
		$all                     = get_option( Gateway_Settings::OPTION );
		$all['zibal']['sandbox'] = true;
		update_option( Gateway_Settings::OPTION, $all, false );
		wp_set_current_user( self::admin() );
		try {
			$this->answer( 'v1/request', array( 'result' => 100, 'trackId' => 3714061671 ) );
			$result = $this->payments->create(
				array(
					'gateway'      => 'zibal',
					'consumer'     => 'woocommerce',
					'consumer_ref' => (string) $order->get_id(),
					'amount'       => 15000,
					'currency'     => 'IRT',
				)
			);
			$this->assertIsArray( $result );
			$this->answer( 'v1/verify', array( 'result' => 100, 'amount' => 150000, 'refNumber' => 'phpunit-wc-test' ) );
			$this->assertSame( 'paid', $this->payments->process( $result['payment'], array( 'success' => '1' ) ) );
			$order = wc_get_order( $order->get_id() );
			$this->assertInstanceOf( \WC_Order::class, $order );
			$this->assertSame( 'on-hold', $order->get_status(), 'a test payment never makes an order paid' );
			$this->assertFalse( $order->is_paid() );
		} finally {
			global $wpdb;
			$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Repository::table() . ' WHERE consumer = %s AND consumer_ref = %s', 'woocommerce', (string) $order->get_id() ) );
			$order->delete( true );
		}
	}

	public function test_redirect_page_has_its_own_key(): void {
		$this->answer( 'bpPayRequest', self::soap( 'bpPayRequest', '0,AF82041a2Bf6989c7fA1' ) );
		$started = $this->start( 'mellat' );
		$payment = $started['payment'];
		$query   = array();
		wp_parse_str( (string) wp_parse_url( $started['redirect'], PHP_URL_QUERY ), $query );
		$key = (string) $query['key'];
		$this->assertNotNull( $this->payments->authorize_redirect( $payment->public_id(), $key ) );
		// The redirect page's key is not the callback token (M1, ADR-0052).
		$this->assertNull( $this->payments->authorize( $payment->public_id(), $key ) );
		$this->assertNull( $this->payments->authorize_redirect( $payment->public_id(), str_repeat( 'b', 32 ) ) );
	}

	public function test_first_callback_is_kept_and_background_recheck_decides(): void {
		$this->answer( 'request.json', array( 'data' => array( 'code' => 100, 'authority' => 'A0000000000000000000000000000000cccc' ) ) );
		$payment = $this->start( 'zarinpal' )['payment'];
		// No answer from the gateway: undecided.
		$this->payments->complete( $payment, array( 'Authority' => 'A0000000000000000000000000000000cccc', 'Status' => 'OK' ) );
		$this->payments->complete( $this->fresh( $payment ), array( 'Authority' => 'FORGED', 'Status' => 'NOK' ) );
		$meta = $this->fresh( $payment )->meta();
		$this->assertSame( 'OK', $meta['callback']['Status'], 'the first callback is kept' );
		$this->assertSame( 'NOK', $meta['callbacks'][0]['Status'] );
		$this->assertSame( Payment::REDIRECTED, $this->fresh( $payment )->status() );
		$this->assertNotFalse( wp_next_scheduled( Payments::RECHECK_HOOK ), 'a background re-check is scheduled (M2)' );
		// The background re-check verifies it once the payment has been idle for two minutes.
		$this->age( $payment, 300 );
		$this->answer( 'verify.json', array( 'data' => array( 'code' => 100, 'ref_id' => 'phpunit-recheck' ) ) );
		$this->assertGreaterThanOrEqual( 1, $this->payments->recheck() );
		$this->assertSame( Payment::PAID, $this->fresh( $payment )->status() );

		// A verification that died midway (verifying for minutes) is released and decided.
		$this->answer( 'request.json', array( 'data' => array( 'code' => 100, 'authority' => 'A0000000000000000000000000000000dddd' ) ) );
		$stuck = $this->start( 'zarinpal' )['payment'];
		$this->payments->complete( $stuck, array() );
		$this->payments->repository()->update( $stuck->id(), array( 'meta' => (string) wp_json_encode( array_merge( $stuck->meta(), array( 'callback' => array( 'Status' => 'OK' ) ) ) ) ) );
		$this->assertTrue( $this->payments->repository()->transition( $stuck->id(), array( Payment::REDIRECTED ), Payment::VERIFYING ) );
		$this->age( $stuck, 600 );
		$this->answer( 'verify.json', array( 'data' => array( 'code' => 101, 'ref_id' => 'phpunit-stuck' ) ) );
		$this->payments->recheck();
		$this->assertSame( Payment::PAID, $this->fresh( $stuck )->status() );
		wp_clear_scheduled_hook( Payments::RECHECK_HOOK );
	}

	public function test_pasargad_address_must_be_a_pep_host(): void {
		$gateway = $this->payments->gateway( 'pasargad' );
		$this->assertNotNull( $gateway );
		$errors = Gateway_Settings::save( $gateway, array( 'base_url' => 'https://attacker.example/dorsa1', 'password' => 'x' ) );
		$this->assertArrayHasKey( 'base_url', $errors );
		// Another PEP host is allowed, but only with the password typed again (M3, ADR-0052).
		$errors = Gateway_Settings::save( $gateway, array( 'base_url' => 'https://pep.shaparak.ir/dorsa2' ) );
		$this->assertArrayHasKey( 'password', $errors );
		$this->assertSame( array(), Gateway_Settings::save( $gateway, array( 'base_url' => 'https://pep.shaparak.ir/dorsa2', 'password' => 'new-pass' ) ) );
		$this->assertSame( 'https://pep.shaparak.ir/dorsa2', Gateway_Settings::get( $gateway )['base_url'] );
	}

	public function test_maintenance_deletes_old_unpaid_payments_only(): void {
		global $wpdb;
		$this->answer( 'v1/request', array( 'result' => 100, 'trackId' => 3714061672 ) );
		$old = $this->start( 'zibal' )['payment'];
		$this->answer( 'v1/request', array( 'result' => 100, 'trackId' => 3714061673 ) );
		$paid = $this->start( 'zibal' )['payment'];
		$wpdb->update( Repository::table(), array( 'created_at' => gmdate( 'Y-m-d H:i:s', time() - 100 * DAY_IN_SECONDS ) ), array( 'id' => $old->id() ) );
		$wpdb->update(
			Repository::table(),
			array(
				'created_at' => gmdate( 'Y-m-d H:i:s', time() - 100 * DAY_IN_SECONDS ),
				'status'     => Payment::PAID,
			),
			array( 'id' => $paid->id() )
		);
		$this->payments->maintenance();
		$this->assertNull( $this->payments->repository()->find( $old->id() ) );
		$this->assertNotNull( $this->payments->repository()->find( $paid->id() ) );
	}

	public function test_privacy_export_and_erase_of_form_payers(): void {
		global $wpdb;
		$repository = $this->payments->repository();
		$payment    = $repository->insert(
			array(
				'public_id'    => bin2hex( random_bytes( 16 ) ),
				'gateway'      => 'zibal',
				'consumer'     => 'payment-forms',
				'consumer_ref' => '999999',
				'amount'       => 150000,
				'currency'     => 'IRT',
				'status'       => Payment::PAID,
				'reference'    => 'phpunit-privacy',
				'description'  => 'Donation - Ali Rezaei',
				'meta'         => (string) wp_json_encode( array( 'payment_form' => array( 'title' => 'Donation', 'name' => 'Ali Rezaei', 'mobile' => '09121234567', 'email' => 'Payer@Example.com', 'note' => 'hi', 'page' => '' ) ) ),
			)
		);
		$this->assertNotNull( $payment );
		try {
			$export = \Optikit\Payment_Forms\Privacy::export( $repository, $this->payments, 'payer@example.com', 1 );
			$this->assertCount( 1, $export['data'] );
			$this->assertContains( 'Ali Rezaei', array_column( $export['data'][0]['data'], 'value' ) );
			$this->assertSame( array(), \Optikit\Payment_Forms\Privacy::export( $repository, $this->payments, 'other@example.com', 1 )['data'] );
			$erase = \Optikit\Payment_Forms\Privacy::erase( $repository, 'payer@example.com', 1 );
			$this->assertTrue( $erase['items_removed'] );
			$erased = $this->fresh( $payment );
			$this->assertStringNotContainsString( 'Ali', (string) wp_json_encode( $erased->meta() ) . $erased->description() );
			$this->assertSame( 'phpunit-privacy', $erased->reference(), 'the accounting record stays' );
			$this->assertSame( array(), \Optikit\Payment_Forms\Privacy::export( $repository, $this->payments, 'payer@example.com', 1 )['data'] );
		} finally {
			$wpdb->delete( Repository::table(), array( 'id' => $payment->id() ) );
			$wpdb->delete( Repository::log_table(), array( 'payment_id' => $payment->id() ) );
		}
	}

	public function test_feature_capabilities_are_granted_without_role_writes(): void {
		$features = optikit()->features();
		$meta     = $features->get( 'payments' );
		$this->assertNotNull( $meta );
		$this->assertTrue( true === $features->set_enabled( 'payments', false ), 'turning off is never refused' );
		// English site without WooCommerce (ADR-0044): hidden, cannot be turned on.
		$this->assertFalse( $features->available( $meta ) );
		$this->assertTrue( is_wp_error( $features->set_enabled( 'payments', true ) ) );
		// A toman consumer (e.g. a form plugin) makes it available, whatever the store country (ADR-0046).
		$context   = static function ( array $context ): array {
			$context['countries']  = array( 'US' );
			$context['currencies'] = array( 'IRT' );
			return $context;
		};
		$consumers = static function ( array $list, string $id ): array {
			return 'payments' === $id ? array_merge( $list, array( 'phpunit-forms' ) ) : $list;
		};
		$dollar    = static function ( array $context ): array {
			$context['countries']  = array( 'IR' );
			$context['currencies'] = array( 'USD' );
			return $context;
		};
		add_filter( 'optikit_feature_consumers', $consumers, 10, 2 );
		add_filter( 'optikit_scope_context', $dollar );
		$this->assertFalse( $features->available( $meta ), 'a dollar store does not get the rial gateways, even in Iran' );
		remove_filter( 'optikit_scope_context', $dollar );
		add_filter( 'optikit_scope_context', $context );
		$this->assertTrue( $features->available( $meta ) );
		$this->assertTrue( true === $features->set_enabled( 'payments', true ) );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$manager    = wp_insert_user( array( 'user_login' => 'optikit_pm_' . wp_generate_password( 6, false ), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
		$subscriber = wp_insert_user( array( 'user_login' => 'optikit_sub_' . wp_generate_password( 6, false ), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
		$this->assertIsInt( $manager );
		$this->assertIsInt( $subscriber );
		( new \WP_User( $manager ) )->add_cap( 'manage_woocommerce' );
		try {
			// Store managers see transactions; only administrators manage gateways (ADR-0052).
			$this->assertFalse( user_can( $manager, 'optikit_payments_manage' ) );
			$this->assertTrue( user_can( $manager, 'optikit_payments_view' ) );
			( new \WP_User( $manager ) )->add_cap( 'manage_options' );
			$this->assertTrue( user_can( $manager, 'optikit_payments_manage' ) );
			$this->assertFalse( user_can( $subscriber, 'optikit_payments_view' ) );
			$this->assertFalse( user_can( $manager, 'optikit_payments_delete' ) );
			remove_filter( 'optikit_feature_consumers', $consumers, 10 );
			// WooCommerce may be active on the test site: take away every consumer.
			add_filter( 'optikit_feature_consumers', '__return_empty_array', 99 );
			$this->assertFalse( user_can( $manager, 'optikit_payments_view' ), 'no consumer: no capabilities' );
		} finally {
			remove_filter( 'optikit_feature_consumers', '__return_empty_array', 99 );
			remove_filter( 'optikit_scope_context', $context );
			remove_filter( 'optikit_feature_consumers', $consumers, 10 );
			$features->set_enabled( 'payments', false );
			wp_delete_user( $manager );
			wp_delete_user( $subscriber );
		}
	}

	/**
	 * An administrator's user id.
	 *
	 * @return int
	 */
	private static function admin(): int {
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		return (int) reset( $admins );
	}

	public function test_test_gateways_are_hidden_from_customers_by_default(): void {
		$all                     = get_option( Gateway_Settings::OPTION );
		$all['zibal']['sandbox'] = true;
		update_option( Gateway_Settings::OPTION, $all, false );
		$zibal = $this->payments->gateway( 'zibal' );
		$this->assertNotNull( $zibal );

		// A visitor is never offered a gateway in test mode, and cannot use it by posting its id (ADR-0054).
		$this->assertFalse( $this->payments->offered( $zibal ) );
		$this->assertArrayNotHasKey( 'zibal', $this->payments->available_gateways() );
		$this->assertArrayHasKey( 'zarinpal', $this->payments->available_gateways(), 'live gateways stay' );
		$this->assertTrue( $this->payments->has_hidden_test_gateways() );
		$refused = $this->payments->create(
			array(
				'gateway'  => 'zibal',
				'consumer' => 'phpunit',
				'amount'   => 15000,
				'currency' => 'IRT',
			)
		);
		$this->assertInstanceOf( \WP_Error::class, $refused );
		$this->assertSame( array(), $this->requests, 'nothing was sent to the gateway' );

		// The owner sees and can test it.
		wp_set_current_user( self::admin() );
		$this->assertTrue( $this->payments->offered( $zibal ) );
		$this->assertArrayHasKey( 'zibal', $this->payments->available_gateways() );

		// "Show to everyone": every visitor is offered it.
		wp_set_current_user( 0 );
		$this->assertSame( array(), Options::save( array( 'test_visibility' => 'everyone' ) ) );
		$this->assertTrue( $this->payments->offered( $zibal ) );
		$this->assertNotEmpty( Options::save( array( 'test_visibility' => 'nobody' ) ) );
	}

	public function test_mellat_order_prefix_keeps_shared_terminals_apart(): void {
		$all                           = get_option( Gateway_Settings::OPTION );
		$all['mellat']['order_prefix'] = '27';
		update_option( Gateway_Settings::OPTION, $all, false );
		$this->answer( 'bpPayRequest', self::soap( 'bpPayRequest', '0,AF82041a2Bf6989c7fB1' ) );
		$payment = $this->start( 'mellat' )['payment'];
		$this->assertMatchesRegularExpression( '/^27\d{15}$/', $payment->gateway_order() );
		$this->assertStringContainsString( '<orderId>' . $payment->gateway_order() . '</orderId>', $this->requests[0][1] );
		// The id always fits a signed 64-bit long; a leading zero (dropped by the bank) is never used.
		$this->assertLessThanOrEqual( 18, strlen( Mellat::order_id( $payment, '999' ) ) );
		$this->assertMatchesRegularExpression( '/^\d{15}$/', Mellat::order_id( $payment, '07' ) );
		$gateway = $this->payments->gateway( 'mellat' );
		$this->assertNotNull( $gateway );
		$this->assertArrayHasKey( 'order_prefix', Gateway_Settings::save( $gateway, array( 'order_prefix' => '0123' ) ) );
	}

	public function test_secrets_are_encrypted_at_rest_and_migrated(): void {
		if ( 'none' === Secrets::method() ) {
			$this->markTestSkipped( 'Neither sodium nor OpenSSL is available.' );
		}
		$mellat = $this->payments->gateway( 'mellat' );
		$this->assertNotNull( $mellat );
		// Plain values saved before 1.16.0 keep working, and the migration encrypts them in place (ADR-0054).
		$this->assertSame( 'pass', Gateway_Settings::get( $mellat )['password'] );
		$this->assertSame( 4, Gateway_Settings::encrypt_stored( array_values( $this->payments->gateways() ) ) );
		$this->assertSame( 0, Gateway_Settings::encrypt_stored( array_values( $this->payments->gateways() ) ), 'runs once' );
		$raw = get_option( Gateway_Settings::OPTION );
		$this->assertStringStartsWith( Secrets::PREFIX, $raw['mellat']['password'] );
		$this->assertStringNotContainsString( 'zibal-merchant', (string) wp_json_encode( $raw ) );
		$this->assertSame( '1234', $raw['mellat']['terminal_id'], 'only secrets are encrypted' );
		Secrets::reset();
		$this->assertSame( 'pass', Gateway_Settings::get( $mellat )['password'] );
		$this->assertSame( 'zibal-merchant', Gateway_Settings::get( $this->payments->gateway( 'zibal' ) )['merchant'] );
		// Saving keeps the secret encrypted.
		$this->assertSame( array(), Gateway_Settings::save( $mellat, array( 'username' => 'user2' ) ) );
		$raw = get_option( Gateway_Settings::OPTION );
		$this->assertStringStartsWith( Secrets::PREFIX, $raw['mellat']['password'] );
		$this->assertSame( 'pass', Gateway_Settings::get( $mellat )['password'] );

		// A payment in flight, then the site's keys change: nothing fatal, nothing decided with an empty password.
		$this->answer( 'bpPayRequest', self::soap( 'bpPayRequest', '0,AF82041a2Bf6989c7fC1' ) );
		$payment = $this->start( 'mellat' )['payment'];
		$salt    = static function ( $value ) {
			return 'phpunit-changed-' . $value;
		};
		add_filter( 'salt', $salt );
		Secrets::reset();
		try {
			$this->assertSame( array( 'password' ), Gateway_Settings::unreadable( $mellat ) );
			$this->assertSame( '', Gateway_Settings::get( $mellat )['password'] );
			$this->assertArrayNotHasKey( 'mellat', $this->payments->enabled_gateways() );
			$sent = count( $this->requests );
			$this->assertSame( 'pending', $this->payments->process( $payment, array( 'RefId' => 'AF82041a2Bf6989c7fC1', 'ResCode' => '0', 'SaleReferenceId' => '1' ) ) );
			$this->assertSame( 'settings_unreadable', $this->fresh( $payment )->error_code() );
			$this->assertCount( $sent, $this->requests, 'nothing was sent to the bank' );
			// Saving other fields keeps the unreadable ciphertext (it reads again if the old keys come back)...
			$this->assertArrayHasKey( '', Gateway_Settings::save( $mellat, array( 'username' => 'user3' ) ) );
			$this->assertSame( array(), Gateway_Settings::save( $mellat, array( 'enabled' => false, 'username' => 'user3' ) ) );
			$this->assertSame( array( 'password' ), Gateway_Settings::unreadable( $mellat ) );
			// ...and typing it again with the new keys fixes it.
			$this->assertSame( array(), Gateway_Settings::save( $mellat, array( 'enabled' => true, 'password' => 'new-pass' ) ) );
			$this->assertSame( array(), Gateway_Settings::unreadable( $mellat ) );
			$this->assertSame( 'new-pass', Gateway_Settings::get( $mellat )['password'] );
		} finally {
			remove_filter( 'salt', $salt );
			Secrets::reset();
		}
	}

	public function test_wp_config_constant_locks_a_field(): void {
		$saman = $this->payments->gateway( 'saman' );
		$this->assertNotNull( $saman );
		if ( ! defined( 'OPTIKIT_GATEWAY_SAMAN_TERMINAL_ID' ) ) {
			define( 'OPTIKIT_GATEWAY_SAMAN_TERMINAL_ID', '3016' );
		}
		$this->assertSame( array( 'terminal_id' => '3016' ), Gateway_Settings::locked( $saman ) );
		$this->assertSame( '3016', Gateway_Settings::get( $saman )['terminal_id'] );
		// The screen cannot change it and the constant is never written to the database.
		$this->assertSame( array(), Gateway_Settings::save( $saman, array( 'terminal_id' => '9999' ) ) );
		$this->assertSame( '3016', Gateway_Settings::get( $saman )['terminal_id'] );
		$this->assertSame( '2015', get_option( Gateway_Settings::OPTION )['saman']['terminal_id'] );
	}
}
