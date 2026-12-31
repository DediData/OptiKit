<?php
/**
 * Invoices module (ADR-0057): numbering, totals, access, buyer fields,
 * rendering and the legacy import.
 *
 * Kept because invoices are legal records: numbers must be unique and never
 * reused (also under parallel requests), the printed amounts must add up to
 * what the customer paid, one customer must never see another's invoice,
 * and the one-time import must continue the old sequence.
 *
 * Needs WooCommerce on the test site; the Persian rendering test also needs
 * the fa_IR core language (`wp language core install fa_IR`).
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Invoices\Access;
use Optikit\Invoices\Buyer_Fields;
use Optikit\Invoices\Document;
use Optikit\Invoices\Legacy_Import;
use Optikit\Invoices\Numbering;
use Optikit\Invoices\Page;

final class InvoicesTest extends Test_Case {

	/**
	 * Test periods (fake years) used by the numbering tests.
	 */
	const PERIODS = array( 9001, 9002, 9003 );

	/**
	 * Objects to delete after the test: list of [type, id].
	 *
	 * @var array<int, array{0: string, 1: int}>
	 */
	private $created = array();

	/**
	 * WooCommerce options a test changed, restored afterwards (the test site may have its own).
	 *
	 * @var array<string, mixed>
	 */
	private $wc_options = array();

	protected function setUp(): void {
		parent::setUp();
		if ( ! function_exists( 'wc_create_order' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active on the test site.' );
		}
		Numbering::install();
	}

	protected function tearDown(): void {
		global $wpdb;
		foreach ( $this->wc_options as $option => $value ) {
			update_option( $option, $value );
		}
		foreach ( array_reverse( $this->created ) as $item ) {
			list( $type, $id ) = $item;
			if ( 'order' === $type ) {
				$order = wc_get_order( $id );
				if ( $order ) {
					$order->delete( true );
				}
				$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Numbering::table() . ' WHERE order_id = %d', $id ) ); // phpcs:ignore
			} elseif ( 'product' === $type ) {
				$product = wc_get_product( $id );
				if ( $product ) {
					$product->delete( true );
				}
			} elseif ( 'user' === $type ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
				wp_delete_user( $id );
			} elseif ( 'rate' === $type ) {
				\WC_Tax::_delete_tax_rate( $id );
			}
		}
		$wpdb->query( 'DELETE FROM ' . Numbering::table() . ' WHERE period IN (' . implode( ',', self::PERIODS ) . ')' ); // phpcs:ignore
		parent::tearDown();
	}

	/*
	 * Helpers.
	 */

	private function product( string $name, string $price, string $sku ): \WC_Product_Simple {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_regular_price( $price );
		$product->set_sku( $sku . '-' . wp_generate_password( 6, false ) );
		$product->save();
		$this->created[] = array( 'product', $product->get_id() );
		return $product;
	}

	private function order( int $customer = 0 ): \WC_Order {
		$order = wc_create_order( array( 'customer_id' => $customer ) );
		$this->assertInstanceOf( \WC_Order::class, $order );
		$this->created[] = array( 'order', $order->get_id() );
		$order->set_billing_first_name( 'Ada' );
		$order->set_billing_last_name( 'Lovelace' );
		$order->set_billing_email( 'ada@example.com' );
		$order->set_billing_country( 'US' );
		$order->set_billing_state( 'CA' );
		$order->set_billing_city( 'San Francisco' );
		$order->set_billing_postcode( '94103' );
		$order->set_billing_address_1( '1 Market St' );
		$order->save();
		return $order;
	}

	private function user( string $role ): int {
		$id = wp_insert_user(
			array(
				'user_login' => 'okinv_' . $role . '_' . wp_generate_password( 6, false ),
				'user_pass'  => wp_generate_password(),
				'user_email' => wp_generate_password( 8, false ) . '@example.com',
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->created[] = array( 'user', $id );
		return $id;
	}

	/*
	 * Numbering.
	 */

	public function test_numbers_are_sequential_never_reused_and_keep_their_prefix(): void {
		$base  = 980000000;
		$first = Numbering::assign( $base + 1, 'A-', 1001, 9001 );
		$this->assertNotNull( $first );
		$this->assertSame( 1001, $first['seq'], 'start number' );
		$this->assertSame( 'A-9001-1001', $first['number'], 'yearly numbers include the year' );
		$again = Numbering::assign( $base + 1, 'B-', 5000, 9001 );
		$this->assertSame( $first, $again, 'an order keeps its number, prefix and date' );
		$second = Numbering::assign( $base + 2, 'B-', 1001, 9001 );
		$this->assertSame( 1002, $second['seq'] ?? 0 );
		$this->assertSame( 'B-9001-1002', $second['number'] ?? '', 'new prefix only for new numbers' );
		$this->assertSame( 'A-9001-1001', Numbering::find( $base + 1 )['number'] ?? '' );
		// A higher start number jumps ahead; a lower one never goes back.
		$this->assertSame( 2000, Numbering::assign( $base + 3, 'B-', 2000, 9001 )['seq'] ?? 0 );
		$this->assertSame( 2001, Numbering::assign( $base + 4, 'B-', 1, 9001 )['seq'] ?? 0 );
		// Another period (Jalali year reset) starts from the start number again.
		$this->assertSame( 1001, Numbering::assign( $base + 5, 'B-', 1001, 9003 )['seq'] ?? 0 );
		$this->assertSame( 'X-12', Numbering::format( 'X-', 0, 12 ) );
	}

	public function test_missing_table_is_recreated(): void {
		global $wpdb;
		$wpdb->query( 'DROP TABLE ' . Numbering::table() ); // phpcs:ignore
		$this->assertFalse( Numbering::exists() );
		$invoice = Numbering::assign( 980000100, 'H-', 1, 9001 );
		$this->assertNotNull( $invoice, 'self-healed' );
		$this->assertTrue( Numbering::exists() );
	}

	public function test_parallel_assignment_gives_unique_consecutive_numbers(): void {
		global $wpdb;
		$wp = getenv( 'OPTIKIT_WP_PATH' );
		if ( ! function_exists( 'proc_open' ) || ! is_string( $wp ) ) {
			$this->markTestSkipped( 'proc_open is not available.' );
		}
		$code      = '$_SERVER["HTTP_HOST"]="localhost";require getenv("OPTIKIT_WP_PATH")."/wp-load.php";$b=(int)$argv[1];for($i=0;$i<10;$i++){if(null===\\Optikit\\Invoices\\Numbering::assign($b+$i,"P-",1,9002)){exit(1);}}';
		$processes = array();
		for ( $p = 0; $p < 8; $p++ ) {
			$processes[] = proc_open( array( PHP_BINARY, '-r', $code, (string) ( 981000000 + $p * 100 ) ), array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
		}
		foreach ( $processes as $process ) {
			$this->assertSame( 0, proc_close( $process ), 'every process got its numbers' );
		}
		$seqs = array_map( 'intval', (array) $wpdb->get_col( 'SELECT seq FROM ' . Numbering::table() . ' WHERE period = 9002 ORDER BY seq' ) ); // phpcs:ignore
		$this->assertSame( range( 1, 80 ), $seqs, '80 orders, numbers 1-80, no duplicate, no gap' );
	}

	/*
	 * Totals.
	 */

	public function test_lines_and_totals_add_up_with_coupon_fee_shipping_taxes_and_refund(): void {
		foreach ( array( 'woocommerce_calc_taxes', 'woocommerce_prices_include_tax', 'woocommerce_tax_based_on', 'woocommerce_shipping_tax_class', 'woocommerce_price_num_decimals' ) as $option ) {
			$this->wc_options[ $option ] = get_option( $option );
		}
		update_option( 'woocommerce_price_num_decimals', 2 );
		update_option( 'woocommerce_calc_taxes', 'yes' );
		update_option( 'woocommerce_prices_include_tax', 'no' );
		update_option( 'woocommerce_tax_based_on', 'billing' );
		update_option( 'woocommerce_shipping_tax_class', 'inherit' );
		$vat  = \WC_Tax::_insert_tax_rate(
			array(
				'tax_rate_country'  => 'NZ',
				'tax_rate'          => '10.0000',
				'tax_rate_name'     => 'VAT',
				'tax_rate_priority' => 1,
				'tax_rate_shipping' => 1,
				'tax_rate_order'    => 1,
				'tax_rate_class'    => '',
			)
		);
		$city = \WC_Tax::_insert_tax_rate(
			array(
				'tax_rate_country'  => 'NZ',
				'tax_rate'          => '2.0000',
				'tax_rate_name'     => 'City tax',
				'tax_rate_priority' => 2,
				'tax_rate_shipping' => 1,
				'tax_rate_order'    => 2,
				'tax_rate_class'    => '',
			)
		);
		$this->created[] = array( 'rate', $vat );
		$this->created[] = array( 'rate', $city );

		$order = $this->order();
		$order->set_billing_country( 'NZ' );
		$order->set_billing_state( '' );
		$order->add_product( $this->product( 'Sunglasses', '85.00', 'SG' ), 2 );
		$order->add_product( $this->product( 'Lens cleaner', '9.99', 'LC' ), 3 );
		$fee = new \WC_Order_Item_Fee();
		$fee->set_name( 'Gateway fee' );
		$fee->set_amount( '3.00' );
		$fee->set_total( '3.00' );
		$fee->set_tax_status( 'taxable' );
		$order->add_item( $fee );
		$shipping = new \WC_Order_Item_Shipping();
		$shipping->set_method_title( 'Flat rate' );
		$shipping->set_method_id( 'flat_rate' );
		$shipping->set_total( '10.00' );
		$order->add_item( $shipping );
		$order->calculate_totals( true );
		$coupon = new \WC_Coupon();
		$coupon->set_code( 'okinv' . wp_generate_password( 6, false, false ) );
		$coupon->set_discount_type( 'percent' );
		$coupon->set_amount( 5 );
		$coupon->save();
		$this->assertTrue( $order->apply_coupon( $coupon ) );
		$order->set_status( 'processing' );
		$order->save();
		$coupon->delete( true );
		wc_create_refund(
			array(
				'order_id' => $order->get_id(),
				'amount'   => '20.00',
				'reason'   => 'Damaged box',
			)
		);
		$order = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( \WC_Order::class, $order );

		$doc   = new Document( array( 'show_sku' => true ), Document::STANDARD );
		$lines = $doc->lines( $order );
		$this->assertCount( 2, $lines );
		foreach ( $lines as $line ) {
			$this->assertEqualsWithDelta( $line['total'], $line['quantity'] * $line['unit'] - $line['discount'], 0.0001, 'qty × unit − discount = line total' );
			$this->assertGreaterThan( 0, $line['discount'], 'coupon discount shown per line' );
		}
		$this->assertEqualsWithDelta( 170.0 * 0.95, $lines[0]['total'], 0.011, 'WooCommerce rounds coupon shares per line' );
		$rows  = $doc->totals( $order, $lines );
		$kinds = array_column( $rows, 'kind' );
		$this->assertSame( array( 'subtotal', 'shipping', 'fee', 'tax', 'tax', 'total', 'refund', 'net' ), $kinds );
		$sum = 0.0;
		foreach ( $rows as $row ) {
			if ( in_array( $row['kind'], array( 'subtotal', 'shipping', 'fee', 'tax' ), true ) ) {
				$sum += $row['amount'];
			}
		}
		$by_kind = array_column( $rows, 'amount', 'kind' );
		$this->assertEqualsWithDelta( (float) $order->get_total(), $sum, 0.011, 'subtotal + shipping + fees + taxes = total' );
		$this->assertEqualsWithDelta( (float) $order->get_total(), $by_kind['total'], 0.0001 );
		$this->assertEqualsWithDelta( -20.0, $by_kind['refund'], 0.0001 );
		$this->assertEqualsWithDelta( (float) $order->get_total() - 20.0, $by_kind['net'], 0.0001 );
		$taxes = array_values( array_filter( $rows, static function ( $row ) {
			return 'tax' === $row['kind'];
		} ) );
		$this->assertStringContainsString( 'VAT', $taxes[0]['label'] );
		$this->assertStringContainsString( '10%', $taxes[0]['label'], 'tax by rate with its percentage' );
		$this->assertStringContainsString( 'City tax', $taxes[1]['label'] );
	}

	/*
	 * Access.
	 */

	public function test_access_rules(): void {
		$owner   = $this->user( 'customer' );
		$other   = $this->user( 'customer' );
		$manager = $this->user( 'shop_manager' );
		$mine    = $this->order( $owner );
		$guest   = $this->order( 0 );
		$key     = $guest->get_order_key();

		$this->assertTrue( Access::can_view( $mine, $owner, '', false ), 'owner' );
		$this->assertFalse( Access::can_view( $mine, $other, '', false ), 'another customer' );
		$this->assertFalse( Access::can_view( $mine, $other, $mine->get_order_key(), false ), 'another customer with the key' );
		$this->assertFalse( Access::can_view( $mine, 0, $mine->get_order_key(), false ), 'a registered customer\'s order never opens with the key alone' );
		$this->assertTrue( Access::can_view( $guest, 0, $key, false ), 'guest with the order key' );
		$this->assertFalse( Access::can_view( $guest, 0, $key . 'x', false ), 'wrong key' );
		$this->assertFalse( Access::can_view( $guest, 0, '', false ), 'no key' );
		$this->assertFalse( Access::can_view( $guest, $other, '', false ), 'logged-in stranger, guest order, no key' );
		$this->assertTrue( Access::can_view( $guest, $manager, '', true ), 'shop manager with nonce' );
		$this->assertTrue( Access::can_view( $mine, $manager, '', true ), 'shop manager with nonce, customer order' );
		$this->assertFalse( Access::can_view( $mine, $manager, '', false ), 'shop manager without nonce' );
		$this->assertFalse( Access::can_view( $mine, $other, '', true ), 'a nonce does not help a customer' );

		wp_set_current_user( $manager );
		$url = Access::admin_url( array( $mine->get_id(), $guest->get_id() ) );
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		$this->assertSame( $mine->get_id() . ',' . $guest->get_id(), $query[ Access::QUERY_VAR ] );
		$this->assertNotFalse( wp_verify_nonce( $query['_wpnonce'], Access::NONCE ) );
		$this->assertStringContainsString( 'key=', Access::customer_url( $guest ), 'guest links carry the key' );
		$this->assertStringNotContainsString( 'key=', Access::customer_url( $mine ), 'registered links do not' );
	}

	/*
	 * Buyer fields.
	 */

	public function test_buyer_field_validation_and_company_rule(): void {
		$fields = new Buyer_Fields( true );
		$this->assertSame( '0499370899', Buyer_Fields::normalize( 'national_code', '۰۴۹۹ ۳۷۰ ۸۹۹' ) );
		$this->assertSame( array(), $fields->errors( array( 'national_code' => '0499370899' ), 'IR', '' ) );
		$this->assertArrayHasKey( 'national_code', $fields->errors( array( 'national_code' => '0499370898' ), 'IR', '' ) );
		$this->assertArrayHasKey( 'national_id', $fields->errors( array(), 'IR', 'Optic Co' ), 'required for companies' );
		$this->assertSame( array(), $fields->errors( array( 'national_id' => '10380284790' ), 'IR', 'Optic Co' ) );
		$this->assertSame( array(), $fields->errors( array( 'national_code' => 'bad' ), 'DE', 'Optic Co' ), 'not checked outside Iran' );
		$this->assertSame( array(), ( new Buyer_Fields( false ) )->errors( array(), 'IR', 'Optic Co' ), 'option off' );
	}

	public function test_privacy_export_and_erase(): void {
		$order = $this->order();
		$order->set_billing_email( 'privacy-okinv@example.com' );
		$order->update_meta_data( Buyer_Fields::META['national_code'], '0499370899' );
		$order->save();
		$export = Buyer_Fields::export( 'privacy-okinv@example.com', 1 );
		$this->assertCount( 1, $export['data'] );
		$this->assertContains( '0499370899', array_column( $export['data'][0]['data'], 'value' ) );
		$erase = Buyer_Fields::erase( 'privacy-okinv@example.com', 1 );
		$this->assertTrue( $erase['items_removed'] );
		$this->assertSame( array(), Buyer_Fields::values( wc_get_order( $order->get_id() ) ) );
	}

	/*
	 * Rendering.
	 */

	public function test_standard_page_renders_once_with_latin_digits(): void {
		if ( Document::STANDARD !== Document::site_layout() ) {
			$this->markTestSkipped( 'The test site uses the Iran layout (Persian site language).' );
		}
		$order = $this->order();
		$order->add_product( $this->product( 'Frame', '120.00', 'FR' ), 1 );
		$order->calculate_totals( false );
		$order->set_status( 'processing' );
		$order->save();
		$page = new Page( array( 'prefix' => 'INV-', 'show_sku' => false, 'paper' => 'a5', 'footer_note' => 'Thanks!' ), array( $this, 'assign_for_test' ), OPTIKIT_PATH . 'modules/invoices' );
		$html = (string) $page->html( array( $order ) );
		$number = Numbering::find( $order->get_id() );
		$this->assertNotNull( $number );
		$this->assertSame( 1, substr_count( $html, '<article class="okinv' ), 'one invoice, printed once' );
		$this->assertStringContainsString( 'dir="ltr"', $html );
		$this->assertStringContainsString( esc_html( $number['number'] ), $html );
		$this->assertStringContainsString( 'size:A5', $html );
		$this->assertStringContainsString( 'Thanks!', $html );
		$this->assertStringContainsString( 'San Francisco, CA 94103', $html, 'address in the country\'s format' );
		$this->assertStringNotContainsString( 'SKU', $html, 'show_sku off' );
		$this->assertStringNotContainsString( 'Moadian', $html );
		$this->assertDoesNotMatchRegularExpression( '/[۰-۹]/u', $html, 'no Persian digits' );
		// Unpaid orders get no invoice.
		$unpaid = $this->order();
		$this->assertNull( $page->html( array( $unpaid ) ) );
		$this->assertNull( Numbering::find( $unpaid->get_id() ) );
	}

	public function test_persian_page_uses_iran_layout(): void {
		if ( ! in_array( 'fa_IR', get_available_languages(), true ) ) {
			$this->markTestSkipped( 'Install the fa_IR core language.' );
		}
		$order = $this->order();
		$order->set_currency( 'IRT' );
		$order->set_billing_country( 'IR' );
		$order->set_billing_state( 'THR' );
		$order->set_billing_city( 'شمیران' );
		$order->set_billing_postcode( '1435916471' );
		$order->add_product( $this->product( 'قاب عینک', '2400000', 'FR' ), 1 );
		$order->calculate_totals( false );
		$order->update_meta_data( Buyer_Fields::META['national_code'], '0499370899' );
		$order->set_status( 'completed' );
		$order->save();
		$page = new Page( array( 'prefix' => 'INV-', 'show_sku' => true, 'paper' => 'a4', 'moadian_note' => true ), array( $this, 'assign_for_test' ), OPTIKIT_PATH . 'modules/invoices' );
		// A Persian site: the switched locale is what get_locale() returns.
		switch_to_locale( 'fa_IR' );
		$html = (string) $page->html( array( $order ) );
		restore_current_locale();
		$this->assertStringContainsString( 'dir="rtl"', $html );
		$this->assertStringNotContainsString( 'THR', $html, 'state name, not the code' );
		$this->assertStringContainsString( '۱۴۳۵۹۱۶۴۷۱', $html, 'postcode as its own field' );
		$this->assertStringContainsString( 'okinv--iran', $html );
		$this->assertStringContainsString( 'شمیران، تهران', $html, 'city and province name in one line' );
		$this->assertStringContainsString( '۰۴۹۹۳۷۰۸۹۹', $html, 'national code in Persian digits' );
		$this->assertStringContainsString( 'دو میلیون و چهارصد هزار تومان', $html, 'amount in words' );
		$this->assertMatchesRegularExpression( '/۱۴[۰-۹]{2}\/[۰-۹]{2}\/[۰-۹]{2}/u', $html, 'Jalali date' );
		$this->assertStringContainsString( 'Moadian', $this->moadian_source(), 'note string exists' );
		$this->assertStringContainsString( 'okinv__legal', $html, 'Moadian note shown' );
		$this->assertStringContainsString( 'okinv__signatures', $html, 'signature boxes' );
	}

	/**
	 * The English source of the Moadian note (the page shows its translation).
	 *
	 * @return string
	 */
	private function moadian_source(): string {
		return (string) file_get_contents( OPTIKIT_PATH . 'modules/invoices/views/invoice.php' );
	}

	/**
	 * Assign callback for the page in tests (period 0, start 1).
	 *
	 * @param \WC_Order $order Order.
	 * @return array<string, mixed>|null
	 */
	public function assign_for_test( \WC_Order $order ): ?array {
		return Numbering::assign( (int) $order->get_id(), 'INV-', 1, 0 );
	}

	/*
	 * Legacy import (temporary, R130).
	 */

	public function test_legacy_import_continues_the_old_sequence(): void {
		global $wpdb;
		$old = Legacy_Import::old_table();
		$wpdb->query( "DROP TABLE IF EXISTS {$old}" ); // phpcs:ignore
		$wpdb->query( "CREATE TABLE {$old} (invoice_number bigint(20) unsigned NOT NULL AUTO_INCREMENT, order_id bigint(20) unsigned NOT NULL, created_at datetime NOT NULL, PRIMARY KEY (invoice_number), UNIQUE KEY order_id (order_id))" ); // phpcs:ignore
		$wpdb->query( 'DELETE FROM ' . Numbering::table() . ' WHERE period = 0' ); // phpcs:ignore
		delete_option( Legacy_Import::STATE );
		update_option( 'optikit_wc_invoice_prefix', 'OLD-' );
		update_option( 'optikit_wc_invoice_start_number', 1001 );
		update_option( 'optikit_wc_invoice_seller_economic_id', '411111111111' );
		// Settings already filled are kept by the import; start from empty ones.
		optikit()->settings()->update_module_settings( 'invoices', (array) optikit()->registry()->get( 'invoices' )['settings'], array( 'seller_tax_id' => '' ) );

		$a = $this->order();
		$b = $this->order();
		$c = $this->order();
		$d = $this->order();
		$wpdb->insert( $old, array( 'invoice_number' => 1042, 'order_id' => $a->get_id(), 'created_at' => '2026-12-01 08:00:00' ) );
		$wpdb->insert( $old, array( 'invoice_number' => 1043, 'order_id' => $b->get_id(), 'created_at' => '2026-12-02 08:00:00' ) );
		$c->update_meta_data( '_optikit_invoice_number', 1044 );
		$c->update_meta_data( '_billing_national_id', '0499370899' );
		$c->update_meta_data( '_wc_other/optikit-invoice/economic-id', '10380284790' );
		$c->save();
		$d->update_meta_data( '_billing_registration_number', '۱۲۳۴۵' );
		$d->update_meta_data( '_billing_customer_type', 'company' );
		$d->save();

		$state = Legacy_Import::run();
		$this->assertTrue( $state['done'] );
		$this->assertSame( 3, $state['numbers'] );
		$this->assertSame( 0, $state['conflicts'] );
		$this->assertSame( 'OLD-1042', Numbering::find( $a->get_id() )['number'] ?? '' );
		$this->assertSame( '2026-12-01 08:00:00', Numbering::find( $a->get_id() )['created_at'] ?? '', 'issue date kept' );
		$this->assertSame( 'OLD-1044', Numbering::find( $c->get_id() )['number'] ?? '' );
		$meta     = optikit()->registry()->get( 'invoices' );
		$settings = optikit()->settings()->module_settings( 'invoices', (array) $meta['settings'] );
		$this->assertSame( 'OLD-', $settings['prefix'] );
		$this->assertSame( 1001, $settings['start_number'] );
		$this->assertSame( '411111111111', $settings['seller_tax_id'] );
		$next = Numbering::assign( $d->get_id(), $settings['prefix'], $settings['start_number'], 0 );
		$this->assertSame( 'OLD-1045', $next['number'] ?? '', 'the sequence continues' );
		$this->assertSame( array( 'national_code' => '0499370899', 'economic_code' => '10380284790' ), Buyer_Fields::values( wc_get_order( $c->get_id() ) ) );
		$this->assertSame( array( 'registration' => '12345' ), Buyer_Fields::values( wc_get_order( $d->get_id() ) ), 'early shared key, company' );

		// Running it again changes nothing.
		delete_option( Legacy_Import::STATE );
		$again = Legacy_Import::run();
		$this->assertSame( 0, $again['numbers'] );
		$this->assertSame( 3, $again['skipped'] );

		$wpdb->query( "DROP TABLE IF EXISTS {$old}" ); // phpcs:ignore
		foreach ( array( Legacy_Import::STATE, 'optikit_wc_invoice_prefix', 'optikit_wc_invoice_start_number', 'optikit_wc_invoice_seller_economic_id' ) as $option ) {
			delete_option( $option );
		}
	}
}
