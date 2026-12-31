<?php
/**
 * Who may open an invoice (ADR-0057).
 *
 * @package Optikit
 */

namespace Optikit\Invoices;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Access rules of the printable invoice page and its links.
 */
final class Access {

	/**
	 * Query variable of the printable page.
	 */
	const QUERY_VAR = 'optikit-invoice';

	/**
	 * Nonce action of the links for shop managers.
	 */
	const NONCE = 'optikit-invoice-print';

	/**
	 * Capability of shop managers and administrators.
	 */
	const MANAGE = 'edit_shop_orders';

	/**
	 * Whether a user may see the invoice of an order:
	 * - a shop manager (`edit_shop_orders`) with a valid nonce;
	 * - the logged-in customer who owns the order;
	 * - for a guest order only, anyone with the order key.
	 * A registered customer's order never opens with the key alone.
	 *
	 * @param \WC_Order $order    Order.
	 * @param int       $user_id  Current user (0 = visitor).
	 * @param string    $key      Order key from the request ('' when none).
	 * @param bool      $nonce_ok Whether the request carries a valid nonce for this user.
	 * @return bool
	 */
	public static function can_view( \WC_Order $order, int $user_id, string $key, bool $nonce_ok ): bool {
		if ( $user_id > 0 && $nonce_ok && user_can( $user_id, self::MANAGE ) ) {
			return true;
		}
		$customer = (int) $order->get_customer_id();
		if ( $customer > 0 ) {
			return $user_id === $customer;
		}
		$order_key = (string) $order->get_order_key();
		return '' !== $key && '' !== $order_key && hash_equals( $order_key, $key );
	}

	/**
	 * Whether the order has, or may get, an invoice: it has a number, or it
	 * is paid (Processing, Completed or another paid status).
	 *
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public static function invoiceable( \WC_Order $order ): bool {
		return null !== Numbering::find( (int) $order->get_id() ) || $order->is_paid();
	}

	/**
	 * Link for the customer (the order key is added for guest orders).
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function customer_url( \WC_Order $order ): string {
		$args = array( self::QUERY_VAR => (string) $order->get_id() );
		if ( 0 === (int) $order->get_customer_id() ) {
			$args['key'] = (string) $order->get_order_key();
		}
		return add_query_arg( $args, home_url( '/' ) );
	}

	/**
	 * Link for shop managers (with a nonce), for one or several orders.
	 *
	 * @param array<int, int> $order_ids Order ids.
	 * @return string
	 */
	public static function admin_url( array $order_ids ): string {
		$ids = implode( ',', array_map( 'absint', $order_ids ) );
		return add_query_arg(
			array(
				self::QUERY_VAR => $ids,
				'_wpnonce'      => wp_create_nonce( self::NONCE ),
			),
			home_url( '/' )
		);
	}
}
