<?php
/**
 * Storage of payments and their log (two custom tables, ADR-0041).
 *
 * @package Optikit
 */

namespace Optikit\Payments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every query goes through $wpdb->prepare(). Status changes that matter for
 * money (claiming a payment for verification) are single conditional UPDATEs,
 * so two callbacks for the same payment can never both verify it.
 */
final class Repository {

	/**
	 * Payments table name.
	 *
	 * @return string
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'optikit_payments';
	}

	/**
	 * Log table name.
	 *
	 * @return string
	 */
	public static function log_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'optikit_payment_logs';
	}

	/**
	 * Receipts table name: one row per bank receipt that paid a payment (ADR-0052).
	 *
	 * @return string
	 */
	public static function receipts_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'optikit_payment_receipts';
	}

	/**
	 * Creates or updates the tables (schema version 2: receipts table).
	 *
	 * @return void
	 */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset  = $wpdb->get_charset_collate();
		$payments = self::table();
		$logs     = self::log_table();
		$receipts = self::receipts_table();
		// The key is a hash of gateway + reference: short (fits every MySQL index limit) and unique.
		dbDelta(
			"CREATE TABLE {$receipts} (
receipt char(64) NOT NULL,
gateway varchar(40) NOT NULL,
reference varchar(191) NOT NULL DEFAULT '',
payment_id bigint(20) unsigned NOT NULL DEFAULT 0,
created_at datetime NOT NULL,
PRIMARY KEY  (receipt),
KEY payment_id (payment_id)
) {$charset};"
		);
		dbDelta(
			"CREATE TABLE {$payments} (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
public_id char(32) NOT NULL,
gateway varchar(40) NOT NULL,
consumer varchar(40) NOT NULL,
consumer_ref varchar(64) NOT NULL DEFAULT '',
amount bigint(20) unsigned NOT NULL DEFAULT 0,
currency varchar(8) NOT NULL DEFAULT 'IRR',
status varchar(20) NOT NULL DEFAULT 'pending',
state_hash char(64) NOT NULL DEFAULT '',
authority varchar(191) NOT NULL DEFAULT '',
gateway_order varchar(64) NOT NULL DEFAULT '',
reference varchar(191) NOT NULL DEFAULT '',
card_mask varchar(40) NOT NULL DEFAULT '',
description varchar(255) NOT NULL DEFAULT '',
error_code varchar(40) NOT NULL DEFAULT '',
meta longtext NULL,
created_at datetime NOT NULL,
updated_at datetime NOT NULL,
paid_at datetime NULL,
PRIMARY KEY  (id),
UNIQUE KEY public_id (public_id),
KEY consumer (consumer,consumer_ref),
KEY status (status),
KEY gateway_reference (gateway,reference)
) {$charset};"
		);
		dbDelta(
			"CREATE TABLE {$logs} (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
payment_id bigint(20) unsigned NOT NULL DEFAULT 0,
level varchar(10) NOT NULL DEFAULT 'info',
event varchar(40) NOT NULL DEFAULT '',
message text NULL,
context longtext NULL,
created_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY payment_id (payment_id)
) {$charset};"
		);
	}

	/**
	 * Drops both tables (uninstall).
	 *
	 * @return void
	 */
	public static function drop(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Uninstall of our own tables; names are not user input.
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'optikit_payments, ' . $wpdb->prefix . 'optikit_payment_logs, ' . $wpdb->prefix . 'optikit_payment_receipts' );
	}

	/**
	 * A bank reference as stored on a payment (sanitized, at most 191 characters).
	 *
	 * @param string $reference Reference from the gateway.
	 * @return string
	 */
	public static function normalize_reference( string $reference ): string {
		return substr( sanitize_text_field( $reference ), 0, 191 );
	}

	/**
	 * Claims a bank receipt for a payment, atomically: the primary key of the
	 * receipts table lets only one payment hold a (gateway, reference) pair,
	 * whatever runs at the same time (double spending, review H1, ADR-0052).
	 *
	 * @param string $gateway    Gateway id.
	 * @param string $reference  Normalized bank reference (not empty).
	 * @param int    $payment_id Payment id.
	 * @return bool|null True when this payment holds the receipt (now or before), false when
	 *                   another payment holds it, null when the database could not answer.
	 */
	public function claim_reference( string $gateway, string $reference, int $payment_id ): ?bool {
		global $wpdb;
		$receipt = hash( 'sha256', $gateway . "\n" . $reference );
		$table   = self::receipts_table();
		for ( $attempt = 0; $attempt < 2; $attempt++ ) {
			$errors = $wpdb->suppress_errors( true );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; the INSERT is the lock.
			$rows = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (receipt, gateway, reference, payment_id, created_at) VALUES (%s, %s, %s, %d, %s)", $receipt, $gateway, $reference, $payment_id, current_time( 'mysql', true ) ) );
			$wpdb->suppress_errors( $errors );
			if ( false === $rows ) {
				// The table is missing (update not migrated yet): create it and try once more.
				self::install();
				continue;
			}
			if ( 1 === (int) $rows ) {
				return true;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, never cached.
			$holder = $wpdb->get_var( $wpdb->prepare( "SELECT payment_id FROM {$table} WHERE receipt = %s", $receipt ) );
			return null === $holder ? null : (int) $holder === $payment_id;
		}
		return null;
	}

	/**
	 * Fills the receipts table from payments paid before it existed
	 * (migration to schema 2). Idempotent; the first payment wins a duplicate.
	 *
	 * @return int Rows read.
	 */
	public function backfill_receipts(): int {
		global $wpdb;
		$last  = 0;
		$count = 0;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, one-time migration.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, gateway, reference FROM {$wpdb->prefix}optikit_payments WHERE status = %s AND reference <> '' AND id > %d ORDER BY id ASC LIMIT 500", Payment::PAID, $last ), ARRAY_A );
			$rows = is_array( $rows ) ? $rows : array();
			$read = count( $rows );
			foreach ( $rows as $row ) {
				$row  = (array) $row;
				$last = (int) $row['id'];
				$this->claim_reference( (string) $row['gateway'], self::normalize_reference( (string) $row['reference'] ), $last );
				++$count;
			}
		} while ( 500 === $read );
		return $count;
	}

	/**
	 * Payments waiting for a decision that a background check may verify
	 * again: back from the gateway (a callback is stored) but undecided, made
	 * within $window seconds, untouched for at least $idle seconds.
	 *
	 * @param int $window Oldest creation age in seconds.
	 * @param int $idle   Least time since the last change, in seconds.
	 * @param int $limit  Most rows.
	 * @return array<int, Payment>
	 */
	public function undecided( int $window, int $idle, int $limit ): array {
		global $wpdb;
		$now = time();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, money state is never cached.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}optikit_payments WHERE status IN (%s, %s) AND created_at >= %s AND updated_at <= %s AND meta LIKE %s ORDER BY id ASC LIMIT %d", Payment::REDIRECTED, Payment::VERIFYING, gmdate( 'Y-m-d H:i:s', $now - $window ), gmdate( 'Y-m-d H:i:s', $now - $idle ), '%' . $wpdb->esc_like( '"callback":' ) . '%', max( 1, $limit ) ), ARRAY_A );
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$out[] = new Payment( (array) $row );
		}
		return $out;
	}

	/**
	 * Deletes old unfinished, failed and cancelled payments and their log
	 * lines (paid payments are accounting records and stay).
	 *
	 * @param int $days  Age in days (created_at).
	 * @param int $limit Most payments per call.
	 * @return int Payments deleted.
	 */
	public function delete_unpaid_older_than( int $days, int $limit = 500 ): int {
		global $wpdb;
		if ( $days < 1 ) {
			return 0;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, maintenance.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}optikit_payments WHERE status IN (%s, %s, %s, %s) AND created_at < %s ORDER BY id ASC LIMIT %d", Payment::PENDING, Payment::REDIRECTED, Payment::FAILED, Payment::CANCELLED, gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ), max( 1, $limit ) ) );
		$ids = array_map( 'intval', is_array( $ids ) ? $ids : array() );
		if ( array() === $ids ) {
			return 0;
		}
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own tables; placeholders built from integer ids.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}optikit_payment_logs WHERE payment_id IN ({$placeholders})", $ids ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}optikit_payments WHERE id IN ({$placeholders})", $ids ) );
		// phpcs:enable
		return count( $ids );
	}

	/**
	 * Payments of a consumer whose meta contains a JSON fragment (privacy
	 * tools: the payer's e-mail inside a form submission).
	 *
	 * @param string $consumer Consumer id.
	 * @param string $fragment Exact JSON fragment, e.g. "email":"a@b.c".
	 * @param int    $page     Page (1-based).
	 * @param int    $per      Rows per page.
	 * @return array<int, Payment>
	 */
	public function find_by_meta( string $consumer, string $fragment, int $page, int $per ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}optikit_payments WHERE consumer = %s AND meta LIKE %s ORDER BY id ASC LIMIT %d OFFSET %d", $consumer, '%' . $wpdb->esc_like( $fragment ) . '%', max( 1, $per ), max( 0, $page - 1 ) * max( 1, $per ) ), ARRAY_A );
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$out[] = new Payment( (array) $row );
		}
		return $out;
	}

	/**
	 * Paid payments of a consumer older than a date, with meta (payer data retention).
	 *
	 * @param string $consumer Consumer id.
	 * @param int    $days     Age in days (created_at).
	 * @param int    $limit    Most rows.
	 * @return array<int, Payment>
	 */
	public function older_with_meta( string $consumer, int $days, int $limit ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, maintenance.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}optikit_payments WHERE consumer = %s AND created_at < %s AND meta LIKE %s ORDER BY id ASC LIMIT %d", $consumer, gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ), '%' . $wpdb->esc_like( '"payment_form":{' ) . '%', max( 1, $limit ) ), ARRAY_A );
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$out[] = new Payment( (array) $row );
		}
		return $out;
	}

	/**
	 * Inserts a payment.
	 *
	 * @param array<string, mixed> $values Column values (id and dates are set here).
	 * @return Payment|null
	 */
	public function insert( array $values ): ?Payment {
		global $wpdb;
		$now                  = current_time( 'mysql', true );
		$values['created_at'] = $now;
		$values['updated_at'] = $now;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
		$ok = $wpdb->insert( self::table(), $values );
		if ( false === $ok ) {
			return null;
		}
		return $this->find( (int) $wpdb->insert_id );
	}

	/**
	 * Updates columns of a payment.
	 *
	 * @param int                  $id     Payment id.
	 * @param array<string, mixed> $values Column values.
	 * @return bool
	 */
	public function update( int $id, array $values ): bool {
		global $wpdb;
		$values['updated_at'] = current_time( 'mysql', true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, never cached.
		return false !== $wpdb->update( self::table(), $values, array( 'id' => $id ) );
	}

	/**
	 * Atomically moves a payment from one of $from to $to.
	 *
	 * @param int                $id   Payment id.
	 * @param array<int, string> $from Allowed current statuses.
	 * @param string             $to   New status.
	 * @return bool Whether this process made the change.
	 */
	public function transition( int $id, array $from, string $to ): bool {
		global $wpdb;
		$from = array_values( array_intersect( $from, Payment::STATUSES ) );
		if ( array() === $from || ! in_array( $to, Payment::STATUSES, true ) ) {
			return false;
		}
		$placeholders = implode( ',', array_fill( 0, count( $from ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table; placeholders built from a fixed list.
		$rows = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}optikit_payments SET status = %s, updated_at = %s WHERE id = %d AND status IN ({$placeholders})", array_merge( array( $to, current_time( 'mysql', true ), $id ), $from ) ) );
		return 1 === (int) $rows;
	}

	/**
	 * A payment by id.
	 *
	 * @param int $id Payment id.
	 * @return Payment|null
	 */
	public function find( int $id ): ?Payment {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, money state is never cached.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}optikit_payments WHERE id = %d", $id ), ARRAY_A );
		return is_array( $row ) ? new Payment( $row ) : null;
	}

	/**
	 * A payment by public id.
	 *
	 * @param string $public_id 32 hex characters.
	 * @return Payment|null
	 */
	public function find_public( string $public_id ): ?Payment {
		global $wpdb;
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $public_id ) ) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}optikit_payments WHERE public_id = %s", $public_id ), ARRAY_A );
		return is_array( $row ) ? new Payment( $row ) : null;
	}

	/**
	 * Whether another paid payment of the gateway already used this bank reference
	 * (a receipt must never pay two orders: double spending, SEP manual §5).
	 *
	 * @param string $gateway   Gateway id.
	 * @param string $reference Bank reference.
	 * @param int    $except    Payment id to ignore.
	 * @return bool
	 */
	public function reference_used( string $gateway, string $reference, int $except ): bool {
		global $wpdb;
		if ( '' === $reference ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$found = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}optikit_payments WHERE gateway = %s AND reference = %s AND status = %s AND id <> %d LIMIT 1", $gateway, $reference, Payment::PAID, $except ) );
		return null !== $found;
	}

	/**
	 * A page of payments, newest first.
	 *
	 * @param array<string, string> $filters status, gateway, consumer, ref (exact consumer_ref), search.
	 * @param int                   $page    Page (1-based).
	 * @param int                   $per     Rows per page.
	 * @return array{items: array<int, Payment>, total: int}
	 */
	public function query( array $filters, int $page, int $per ): array {
		global $wpdb;
		$status   = isset( $filters['status'] ) ? (string) $filters['status'] : '';
		$gateway  = isset( $filters['gateway'] ) ? (string) $filters['gateway'] : '';
		$consumer = isset( $filters['consumer'] ) ? (string) $filters['consumer'] : '';
		$ref      = isset( $filters['ref'] ) ? (string) $filters['ref'] : '';
		$search   = isset( $filters['search'] ) ? (string) $filters['search'] : '';
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$per      = max( 1, min( 100, $per ) );
		$page     = max( 1, $page );
		// One static statement: an empty filter value disables its condition.
		$where = array( $status, $status, $gateway, $gateway, $consumer, $consumer, $ref, $ref, $search, $search, $like, $like, $search, (int) $search );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table, money state is never cached; replacements passed as one array.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}optikit_payments WHERE (%s = '' OR status = %s) AND (%s = '' OR gateway = %s) AND (%s = '' OR consumer = %s) AND (%s = '' OR consumer_ref = %s) AND (%s = '' OR consumer_ref = %s OR reference LIKE %s OR authority LIKE %s OR public_id = %s OR id = %d)", $where ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}optikit_payments WHERE (%s = '' OR status = %s) AND (%s = '' OR gateway = %s) AND (%s = '' OR consumer = %s) AND (%s = '' OR consumer_ref = %s) AND (%s = '' OR consumer_ref = %s OR reference LIKE %s OR authority LIKE %s OR public_id = %s OR id = %d) ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( $where, array( $per, ( $page - 1 ) * $per ) ) ), ARRAY_A );
		// phpcs:enable
		$items = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$items[] = new Payment( (array) $row );
		}
		return array(
			'items' => $items,
			'total' => $total,
		);
	}

	/**
	 * Adds a log line. The context must already be free of secrets.
	 *
	 * @param int                  $payment_id Payment id (0 for general lines).
	 * @param string               $level      info, warning or error.
	 * @param string               $event      Short event key, e.g. request, verify, callback.
	 * @param string               $message    Message (plain text).
	 * @param array<string, mixed> $context    Extra values.
	 * @return void
	 */
	public function log( int $payment_id, string $level, string $event, string $message, array $context = array() ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
		$wpdb->insert(
			self::log_table(),
			array(
				'payment_id' => $payment_id,
				'level'      => in_array( $level, array( 'info', 'warning', 'error' ), true ) ? $level : 'info',
				'event'      => substr( sanitize_key( $event ), 0, 40 ),
				'message'    => substr( $message, 0, 1000 ),
				'context'    => array() === $context ? null : (string) wp_json_encode( $context ),
				'created_at' => current_time( 'mysql', true ),
			)
		);
	}

	/**
	 * Log lines of a payment, oldest first.
	 *
	 * @param int $payment_id Payment id.
	 * @return array<int, array<string, mixed>>
	 */
	public function logs( int $payment_id ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT level, event, message, context, created_at FROM {$wpdb->prefix}optikit_payment_logs WHERE payment_id = %d ORDER BY id ASC LIMIT 200", $payment_id ), ARRAY_A );
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$row     = (array) $row;
			$context = isset( $row['context'] ) && is_string( $row['context'] ) ? json_decode( $row['context'], true ) : null;
			$out[]   = array(
				'level'   => (string) $row['level'],
				'event'   => (string) $row['event'],
				'message' => (string) $row['message'],
				'context' => is_array( $context ) ? $context : array(),
				'time'    => (string) $row['created_at'],
			);
		}
		return $out;
	}
}
