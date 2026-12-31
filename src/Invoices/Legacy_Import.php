<?php
/**
 * TEMPORARY (R130, ADR-0057): one-time import from the standalone
 * "OptiKit WooCommerce Invoice" plugin.
 *
 * Remove this file, its two calls in modules/invoices/class-invoices.php
 * (Legacy_Import::register() and Legacy_Import::uninstall()) and the
 * docs mentions when the owner asks; nothing else depends on it.
 *
 * @package Optikit
 */

namespace Optikit\Invoices;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Copies the old plugin's invoice numbers (its table `{prefix}optikit_wc_invoices`
 * and the order meta `_optikit_invoice_number`), its prefix and start number,
 * its seller settings (only into empty settings) and its buyer meta keys,
 * so that the numbering continues. Runs from an admin notice button, in
 * batches, only while the old plugin is inactive. Never changes the old data.
 */
final class Legacy_Import {

	/**
	 * Option: import state.
	 */
	const STATE = 'optikit_invoices_legacy_import';

	/**
	 * Admin-post action.
	 */
	const ACTION = 'optikit_invoices_legacy_import';

	/**
	 * Source label of imported rows.
	 */
	const SOURCE = 'legacy';

	/**
	 * Old order meta holding the number.
	 */
	const OLD_NUMBER_META = '_optikit_invoice_number';

	/**
	 * Rows or orders per batch.
	 */
	const BATCH = 200;

	/**
	 * New buyer field => old meta keys, in the old plugin's order of precedence.
	 */
	const OLD_BUYER_META = array(
		'national_code' => array( '_billing_national_id', '_wc_other/optikit-invoice/national-id' ),
		'national_id'   => array( '_billing_company_national_id', '_wc_other/optikit-invoice/company-national-id' ),
		'economic_code' => array( '_billing_economic_id', '_billing_economic_code', '_wc_other/optikit-invoice/economic-id' ),
		'registration'  => array( '_billing_company_registration_number', '_wc_other/optikit-invoice/company-registration-number' ),
	);

	/**
	 * Old meta used by early versions for a national code (individuals) or
	 * a registration number (companies), depending on `_billing_customer_type`.
	 */
	const OLD_SHARED_META = '_billing_registration_number';

	/**
	 * Adds the admin hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'admin_notices', array( self::class, 'notice' ) );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle' ) );
	}

	/**
	 * Old table name.
	 *
	 * @return string
	 */
	public static function old_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'optikit_wc_invoices';
	}

	/**
	 * Whether the old plugin is active (its numbering would keep running).
	 *
	 * @return bool
	 */
	public static function old_plugin_active(): bool {
		return class_exists( 'OptiKit_WC_Invoice', false ) || function_exists( 'optikit_wc_invoice_init' );
	}

	/**
	 * Whether the old plugin left data on this site.
	 *
	 * @return bool
	 */
	public static function has_old_data(): bool {
		global $wpdb;
		if ( false !== get_option( 'optikit_wc_invoice_prefix', false ) || false !== get_option( 'optikit_wc_invoice_start_number', false ) ) {
			return true;
		}
		$table = self::old_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One schema check of the old plugin's table.
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}

	/**
	 * Import state.
	 *
	 * @return array{step: string, cursor: int, numbers: int, skipped: int, conflicts: int, buyers: int, done: bool}
	 */
	public static function state(): array {
		$state    = get_option( self::STATE, array() );
		$state    = is_array( $state ) ? $state : array();
		$defaults = array(
			'step'      => 'settings',
			'cursor'    => 0,
			'numbers'   => 0,
			'skipped'   => 0,
			'conflicts' => 0,
			'buyers'    => 0,
			'done'      => false,
		);
		$state    = array_merge( $defaults, array_intersect_key( $state, $defaults ) );
		return array(
			'step'      => (string) $state['step'],
			'cursor'    => (int) $state['cursor'],
			'numbers'   => (int) $state['numbers'],
			'skipped'   => (int) $state['skipped'],
			'conflicts' => (int) $state['conflicts'],
			'buyers'    => (int) $state['buyers'],
			'done'      => true === $state['done'],
		);
	}

	/**
	 * Runs one batch and saves the state.
	 *
	 * @return array{step: string, cursor: int, numbers: int, skipped: int, conflicts: int, buyers: int, done: bool}
	 */
	public static function step(): array {
		$state = self::state();
		if ( $state['done'] ) {
			return $state;
		}
		Numbering::install();
		switch ( $state['step'] ) {
			case 'settings':
				self::import_settings();
				$state['step']   = 'table';
				$state['cursor'] = 0;
				break;
			case 'table':
				$state = self::import_table( $state );
				break;
			case 'meta':
				$state = self::import_number_meta( $state );
				break;
			case 'buyers':
				$state = self::import_buyers( $state );
				break;
			default:
				$state['done'] = true;
		}
		update_option( self::STATE, $state, false );
		return $state;
	}

	/**
	 * Runs every batch (tests, small sites).
	 *
	 * @return array{step: string, cursor: int, numbers: int, skipped: int, conflicts: int, buyers: int, done: bool}
	 */
	public static function run(): array {
		$state = self::state();
		for ( $i = 0; $i < 100000 && ! $state['done']; $i++ ) {
			$state = self::step();
		}
		return $state;
	}

	/**
	 * Prefix, start number and seller settings. The prefix and start number
	 * always come from the old plugin; seller settings only fill empty ones.
	 *
	 * @return void
	 */
	private static function import_settings(): void {
		$registry = optikit()->registry();
		$meta     = $registry->get( 'invoices' );
		if ( null === $meta ) {
			return;
		}
		$schema  = (array) $meta['settings'];
		$current = optikit()->settings()->module_settings( 'invoices', $schema );
		$input   = array();
		$prefix  = get_option( 'optikit_wc_invoice_prefix', false );
		if ( is_string( $prefix ) ) {
			$input['prefix'] = $prefix;
		}
		$start = get_option( 'optikit_wc_invoice_start_number', false );
		if ( is_numeric( $start ) ) {
			$input['start_number'] = max( 1, (int) $start );
		}
		$map = array(
			'seller_phone'        => 'optikit_wc_invoice_seller_phone',
			'seller_email'        => 'optikit_wc_invoice_seller_email',
			'seller_tax_id'       => 'optikit_wc_invoice_seller_economic_id',
			'seller_registration' => 'optikit_wc_invoice_seller_company_no',
			'seller_national_id'  => 'optikit_wc_invoice_seller_national_id',
			'footer_note'         => 'optikit_wc_invoice_footer_text',
		);
		foreach ( $map as $key => $option ) {
			$value = get_option( $option, '' );
			if ( is_string( $value ) && '' !== trim( $value ) && '' === trim( (string) $current[ $key ] ) ) {
				$input[ $key ] = $value;
			}
		}
		$logo = (int) get_option( 'optikit_wc_invoice_logo_id', 0 );
		if ( $logo > 0 && '' === (string) $current['logo'] ) {
			$url = wp_get_attachment_url( $logo );
			if ( is_string( $url ) && '' !== $url ) {
				$input['logo'] = $url;
			}
		}
		$sku = get_option( 'optikit_wc_invoice_show_sku', false );
		if ( 'no' === $sku ) {
			$input['show_sku'] = false;
		}
		if ( array() !== $input ) {
			optikit()->settings()->update_module_settings( 'invoices', $schema, $input );
		}
	}

	/**
	 * The current prefix setting (what the old plugin printed before every number).
	 *
	 * @return string
	 */
	private static function prefix(): string {
		$prefix = get_option( 'optikit_wc_invoice_prefix', 'INV-' );
		return is_string( $prefix ) ? sanitize_text_field( $prefix ) : 'INV-';
	}

	/**
	 * Records one imported number in the counters.
	 *
	 * @param array{step: string, cursor: int, numbers: int, skipped: int, conflicts: int, buyers: int, done: bool} $state    State.
	 * @param int                                                                                                   $order_id Order id.
	 * @param int                                                                                                   $seq      Number.
	 * @param string                                                                                                $created  Issue time (UTC).
	 * @return array{step: string, cursor: int, numbers: int, skipped: int, conflicts: int, buyers: int, done: bool}
	 */
	private static function take( array $state, int $order_id, int $seq, string $created ): array {
		if ( null !== Numbering::find( $order_id ) ) {
			++$state['skipped'];
		} elseif ( Numbering::insert_existing( $order_id, $seq, self::prefix(), $created, self::SOURCE ) ) {
			++$state['numbers'];
		} else {
			// The number belongs to another order already (numbered by this module before the import).
			++$state['conflicts'];
		}
		return $state;
	}

	/**
	 * One batch of the old table.
	 *
	 * @param array{step: string, cursor: int, numbers: int, skipped: int, conflicts: int, buyers: int, done: bool} $state State.
	 * @return array{step: string, cursor: int, numbers: int, skipped: int, conflicts: int, buyers: int, done: bool}
	 */
	private static function import_table( array $state ): array {
		global $wpdb;
		$rows  = array();
		$table = self::old_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time import from the old plugin's table.
		if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- One-time import; the table name is ours.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT invoice_number, order_id, created_at FROM {$wpdb->prefix}optikit_wc_invoices WHERE invoice_number > %d ORDER BY invoice_number ASC LIMIT %d", $state['cursor'], self::BATCH ), ARRAY_A );
		}
		$rows = is_array( $rows ) ? $rows : array();
		foreach ( $rows as $row ) {
			$created = is_string( $row['created_at'] ) && '' !== $row['created_at'] ? $row['created_at'] : gmdate( 'Y-m-d H:i:s' );
			$state   = self::take( $state, (int) $row['order_id'], (int) $row['invoice_number'], $created );

			$state['cursor'] = (int) $row['invoice_number'];
		}
		if ( count( $rows ) < self::BATCH ) {
			$state['step']   = 'meta';
			$state['cursor'] = 0;
		}
		return $state;
	}

	/**
	 * Ids of orders having one of the meta keys, after an id (keyset pages).
	 * Read-only SQL on the authoritative order meta table (HPOS or posts):
	 * a WooCommerce meta query with many OR clauses joins once per key and
	 * gets very slow; the orders themselves are then read with the CRUD.
	 *
	 * @param array<int, string> $keys  Meta keys.
	 * @param int                $after Last order id of the previous page.
	 * @return array<int, int>
	 */
	private static function orders_with( array $keys, int $after ): array {
		global $wpdb;
		$hpos         = class_exists( '\\Automattic\\WooCommerce\\Utilities\\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		$placeholders = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
		$args         = array_merge( $keys, array( $after, self::BATCH ) );
		if ( $hpos ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- One-time import; placeholders from a fixed list.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT order_id FROM {$wpdb->prefix}wc_orders_meta WHERE meta_key IN ({$placeholders}) AND order_id > %d ORDER BY order_id ASC LIMIT %d", $args ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- One-time import; placeholders from a fixed list.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ({$placeholders}) AND post_id > %d ORDER BY post_id ASC LIMIT %d", $args ) );
		}
		return array_map( 'intval', is_array( $ids ) ? $ids : array() );
	}

	/**
	 * One batch of orders with the old number meta but no row in the old table.
	 *
	 * @param array{step: string, cursor: int, numbers: int, skipped: int, conflicts: int, buyers: int, done: bool} $state State.
	 * @return array{step: string, cursor: int, numbers: int, skipped: int, conflicts: int, buyers: int, done: bool}
	 */
	private static function import_number_meta( array $state ): array {
		$ids = self::orders_with( array( self::OLD_NUMBER_META ), $state['cursor'] );
		foreach ( $ids as $id ) {
			$order = wc_get_order( $id );
			if ( $order instanceof \WC_Order ) {
				$seq = (int) $order->get_meta( self::OLD_NUMBER_META );
				if ( $seq > 0 ) {
					$date    = $order->get_date_paid() ? $order->get_date_paid() : $order->get_date_created();
					$created = null === $date ? gmdate( 'Y-m-d H:i:s' ) : gmdate( 'Y-m-d H:i:s', $date->getTimestamp() );
					$state   = self::take( $state, $id, $seq, $created );
				}
			}
			$state['cursor'] = $id;
		}
		if ( count( $ids ) < self::BATCH ) {
			$state['step']   = 'buyers';
			$state['cursor'] = 0;
		}
		return $state;
	}

	/**
	 * The old buyer values of an order, mapped to the new fields.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<string, string>
	 */
	public static function old_buyer_values( \WC_Order $order ): array {
		$values = array();
		foreach ( self::OLD_BUYER_META as $field => $keys ) {
			foreach ( $keys as $key ) {
				$value = $order->get_meta( $key );
				if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
					$values[ $field ] = Buyer_Fields::normalize( $field, (string) $value );
					break;
				}
			}
		}
		$shared = $order->get_meta( self::OLD_SHARED_META );
		if ( is_scalar( $shared ) && '' !== trim( (string) $shared ) ) {
			$type = (string) $order->get_meta( '_billing_customer_type' );
			if ( '' === $type ) {
				$type = (string) $order->get_meta( '_wc_other/optikit-invoice/customer-type' );
			}
			$field = 'company' === $type ? 'registration' : 'national_code';
			if ( ! isset( $values[ $field ] ) && ( '' !== $type || ( ! isset( $values['national_code'] ) && ! isset( $values['registration'] ) ) ) ) {
				$values[ $field ] = Buyer_Fields::normalize( $field, (string) $shared );
			}
		}
		return array_filter( $values, array( Document::class, 'filled' ) );
	}

	/**
	 * One batch of orders with old buyer meta: fills the new fields that are empty.
	 *
	 * @param array{step: string, cursor: int, numbers: int, skipped: int, conflicts: int, buyers: int, done: bool} $state State.
	 * @return array{step: string, cursor: int, numbers: int, skipped: int, conflicts: int, buyers: int, done: bool}
	 */
	private static function import_buyers( array $state ): array {
		$keys = array( self::OLD_SHARED_META );
		foreach ( self::OLD_BUYER_META as $list ) {
			$keys = array_merge( $keys, $list );
		}
		$ids = self::orders_with( $keys, $state['cursor'] );
		foreach ( $ids as $id ) {
			$order = wc_get_order( $id );
			if ( $order instanceof \WC_Order ) {
				$current = Buyer_Fields::values( $order );
				$changed = false;
				foreach ( self::old_buyer_values( $order ) as $field => $value ) {
					if ( ! isset( $current[ $field ] ) ) {
						$order->update_meta_data( Buyer_Fields::META[ $field ], $value );
						$changed = true;
					}
				}
				if ( $changed ) {
					$order->save_meta_data();
					++$state['buyers'];
				}
			}
			$state['cursor'] = $id;
		}
		if ( count( $ids ) < self::BATCH ) {
			$state['step'] = 'finished';
			$state['done'] = true;
		}
		return $state;
	}

	/**
	 * Admin screens that show the notice.
	 *
	 * @return bool
	 */
	private static function on_notice_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return null !== $screen && in_array( $screen->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders', 'toplevel_page_optikit', 'dashboard' ), true );
	}

	/**
	 * The admin notice: offer the import, ask to deactivate the old plugin
	 * first, or report the result once.
	 *
	 * @return void
	 */
	public static function notice(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! self::on_notice_screen() ) {
			return;
		}
		$state = self::state();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag set by our own redirect after the import.
		if ( $state['done'] && isset( $_GET['optikit-invoices-imported'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>';
			echo esc_html(
				sprintf(
					/* translators: 1: imported invoice numbers, 2: orders that already had a number, 3: numbers already used by other orders, 4: orders with buyer details. */
					__( 'Invoices: imported %1$d invoice numbers from the old invoice plugin (%2$d orders already had a number, %3$d numbers were already used by other orders) and the buyer details of %4$d orders. New invoices continue the old numbering.', 'optikit' ),
					$state['numbers'],
					$state['skipped'],
					$state['conflicts'],
					$state['buyers']
				)
			);
			echo '</p></div>';
			return;
		}
		if ( $state['done'] || ! self::has_old_data() ) {
			return;
		}
		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Invoices: data of the old "OptiKit WooCommerce Invoice" plugin was found.', 'optikit' ) . '</strong></p>';
		if ( self::old_plugin_active() ) {
			echo '<p>' . esc_html__( 'Deactivate the old invoice plugin first, then come back here to import its invoice numbers, so that both do not number orders at the same time.', 'optikit' ) . '</p></div>';
			return;
		}
		echo '<p>' . esc_html__( 'Import its invoice numbers, prefix, start number, seller details and buyer details once, so that the numbering continues. The old data is not changed.', 'optikit' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		wp_nonce_field( self::ACTION );
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Import from the old invoice plugin', 'optikit' ) . '</button></p></form></div>';
	}

	/**
	 * Runs batches for up to 20 seconds, then continues in a new request
	 * until done.
	 *
	 * @return void
	 */
	public static function handle(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'optikit' ), 403 );
		}
		check_admin_referer( self::ACTION );
		if ( self::old_plugin_active() ) {
			wp_die( esc_html__( 'Deactivate the old invoice plugin first.', 'optikit' ), 409 );
		}
		$started = time();
		$state   = self::state();
		while ( ! $state['done'] && time() - $started < 20 ) {
			$state = self::step();
		}
		if ( ! $state['done'] ) {
			wp_safe_redirect( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION ), self::ACTION ) );
			exit;
		}
		$back = wp_get_referer();
		if ( ! is_string( $back ) || false !== strpos( $back, 'admin-post.php' ) ) {
			$back = class_exists( '\\Automattic\\WooCommerce\\Utilities\\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ? admin_url( 'admin.php?page=wc-orders' ) : admin_url( 'edit.php?post_type=shop_order' );
		}
		wp_safe_redirect( add_query_arg( 'optikit-invoices-imported', '1', $back ) );
		exit;
	}

	/**
	 * Uninstall: the import state.
	 *
	 * @return void
	 */
	public static function uninstall(): void {
		delete_option( self::STATE );
	}
}
