<?php
/**
 * One payment attempt (a row of {prefix}optikit_payments).
 *
 * @package Optikit
 */

namespace Optikit\Payments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read-only view of a payment record. Amounts are always whole Iranian rials.
 */
final class Payment {

	const PENDING    = 'pending';
	const REDIRECTED = 'redirected';
	const VERIFYING  = 'verifying';
	const PAID       = 'paid';
	const FAILED     = 'failed';
	const CANCELLED  = 'cancelled';

	const STATUSES = array( self::PENDING, self::REDIRECTED, self::VERIFYING, self::PAID, self::FAILED, self::CANCELLED );

	/**
	 * Row values.
	 *
	 * @var array<string, mixed>
	 */
	private $row;

	/**
	 * Creates the view.
	 *
	 * @param array<string, mixed> $row Database row.
	 */
	public function __construct( array $row ) {
		$this->row = $row;
	}

	/**
	 * Numeric id.
	 *
	 * @return int
	 */
	public function id(): int {
		return (int) $this->row['id'];
	}

	/**
	 * Public id (32 hex characters) used in URLs and as the gateway's order number.
	 *
	 * @return string
	 */
	public function public_id(): string {
		return (string) $this->row['public_id'];
	}

	/**
	 * Gateway id.
	 *
	 * @return string
	 */
	public function gateway(): string {
		return (string) $this->row['gateway'];
	}

	/**
	 * Consumer id (e.g. woocommerce).
	 *
	 * @return string
	 */
	public function consumer(): string {
		return (string) $this->row['consumer'];
	}

	/**
	 * The consumer's own reference (e.g. the order id).
	 *
	 * @return string
	 */
	public function consumer_ref(): string {
		return (string) $this->row['consumer_ref'];
	}

	/**
	 * Amount in rials.
	 *
	 * @return int
	 */
	public function amount(): int {
		return (int) $this->row['amount'];
	}

	/**
	 * Currency the consumer priced in (IRR, IRT, IRHR, IRHT); display only.
	 *
	 * @return string
	 */
	public function currency(): string {
		return (string) $this->row['currency'];
	}

	/**
	 * Status (see STATUSES).
	 *
	 * @return string
	 */
	public function status(): string {
		return (string) $this->row['status'];
	}

	/**
	 * Gateway token of the payment (authority, trackId, RefId, token, urlId).
	 *
	 * @return string
	 */
	public function authority(): string {
		return (string) $this->row['authority'];
	}

	/**
	 * Order number sent to the gateway (numeric for gateways that need one).
	 *
	 * @return string
	 */
	public function gateway_order(): string {
		return (string) $this->row['gateway_order'];
	}

	/**
	 * Bank reference of a paid payment.
	 *
	 * @return string
	 */
	public function reference(): string {
		return (string) $this->row['reference'];
	}

	/**
	 * Masked card number of a paid payment.
	 *
	 * @return string
	 */
	public function card_mask(): string {
		return (string) $this->row['card_mask'];
	}

	/**
	 * Description sent to the gateway.
	 *
	 * @return string
	 */
	public function description(): string {
		return (string) $this->row['description'];
	}

	/**
	 * Last error code (gateway code or OptiKit code).
	 *
	 * @return string
	 */
	public function error_code(): string {
		return (string) $this->row['error_code'];
	}

	/**
	 * Extra data (customer mobile/email given by the consumer, gateway extras).
	 *
	 * @return array<string, mixed>
	 */
	public function meta(): array {
		$meta = isset( $this->row['meta'] ) && is_string( $this->row['meta'] ) ? json_decode( $this->row['meta'], true ) : null;
		return is_array( $meta ) ? $meta : array();
	}

	/**
	 * One meta value.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public function meta_value( string $key ): string {
		$meta = $this->meta();
		return isset( $meta[ $key ] ) && is_scalar( $meta[ $key ] ) ? (string) $meta[ $key ] : '';
	}

	/**
	 * Whether the payment was made on the gateway's test system (no real
	 * money); stored when it was created (ADR-0052).
	 *
	 * @return bool
	 */
	public function is_test(): bool {
		$meta = $this->meta();
		return ! empty( $meta['test'] );
	}

	/**
	 * Stored hash of the state token.
	 *
	 * @return string
	 */
	public function state_hash(): string {
		return (string) $this->row['state_hash'];
	}

	/**
	 * Created at (UTC, Y-m-d H:i:s).
	 *
	 * @return string
	 */
	public function created_at(): string {
		return (string) $this->row['created_at'];
	}

	/**
	 * Updated at (UTC).
	 *
	 * @return string
	 */
	public function updated_at(): string {
		return (string) $this->row['updated_at'];
	}

	/**
	 * Paid at (UTC) or ''.
	 *
	 * @return string
	 */
	public function paid_at(): string {
		return isset( $this->row['paid_at'] ) ? (string) $this->row['paid_at'] : '';
	}

	/**
	 * Whether the payment reached a final state.
	 *
	 * @return bool
	 */
	public function is_final(): bool {
		return in_array( $this->status(), array( self::PAID, self::FAILED, self::CANCELLED ), true );
	}
}
