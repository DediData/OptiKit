<?php
/**
 * Invoice numbers of the invoices module (ADR-0057).
 *
 * @package Optikit
 */

namespace Optikit\Invoices;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row per invoiced order in `{prefix}optikit_invoices`: the order, the
 * numbering period (0, or the Jalali year with the yearly reset), the
 * sequence number, the prefix at the time of issue and the issue time (UTC).
 *
 * A number is taken with one `INSERT … SELECT MAX(seq) + 1` statement. The
 * unique keys on `order_id` and on `(period, seq)` make it atomic: when two
 * requests race, one insert fails on a duplicate key (or a deadlock) and is
 * retried with the next number. No DDL runs at request time; a missing table
 * is created once and the insert retried. Rows are never deleted while the
 * module is installed, so numbers are never reused.
 */
final class Numbering {

	/**
	 * Attempts before giving up under heavy contention.
	 */
	const ATTEMPTS = 25;

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'optikit_invoices';
	}

	/**
	 * Creates or updates the table.
	 *
	 * @return void
	 */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
order_id bigint(20) unsigned NOT NULL,
period int(10) unsigned NOT NULL DEFAULT 0,
seq bigint(20) unsigned NOT NULL,
prefix varchar(40) NOT NULL DEFAULT '',
source varchar(20) NOT NULL DEFAULT '',
created_at datetime NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY order_id (order_id),
UNIQUE KEY period_seq (period,seq)
) {$charset};"
		);
	}

	/**
	 * Whether the table exists.
	 *
	 * @return bool
	 */
	public static function exists(): bool {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema check of our own table.
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}

	/**
	 * Drops the table (uninstall).
	 *
	 * @return void
	 */
	public static function drop(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Uninstall of our own table; the name is not user input.
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}optikit_invoices" );
	}

	/**
	 * The invoice of an order, or null.
	 *
	 * @param int $order_id Order id.
	 * @return array{order_id: int, period: int, seq: int, prefix: string, source: string, created_at: string, number: string, issued: int}|null
	 */
	public static function find( int $order_id ): ?array {
		global $wpdb;
		if ( $order_id <= 0 ) {
			return null;
		}
		$errors = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; numbers are never cached.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT order_id, period, seq, prefix, source, created_at FROM {$wpdb->prefix}optikit_invoices WHERE order_id = %d", $order_id ), ARRAY_A );
		$wpdb->suppress_errors( $errors );
		return is_array( $row ) ? self::row( $row ) : null;
	}

	/**
	 * Assigns the next number to an order, once. Returns the existing
	 * invoice when the order has one.
	 *
	 * @param int      $order_id Order id.
	 * @param string   $prefix   Prefix stored with the number.
	 * @param int      $start    Start number (the first number of a period; a higher last number wins).
	 * @param int      $period   Numbering period: 0, or the Jalali year with the yearly reset.
	 * @param int|null $time     Issue time (Unix), null for now.
	 * @return array{order_id: int, period: int, seq: int, prefix: string, source: string, created_at: string, number: string, issued: int}|null Null when the database refused.
	 */
	public static function assign( int $order_id, string $prefix, int $start, int $period = 0, ?int $time = null ): ?array {
		global $wpdb;
		if ( $order_id <= 0 ) {
			return null;
		}
		$existing = self::find( $order_id );
		if ( null !== $existing ) {
			return $existing;
		}
		$start   = max( 1, $start );
		$period  = max( 0, $period );
		$created = gmdate( 'Y-m-d H:i:s', null === $time ? time() : $time );
		$prefix  = substr( $prefix, 0, 40 );
		for ( $attempt = 0; $attempt < self::ATTEMPTS; $attempt++ ) {
			$errors = $wpdb->suppress_errors( true );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; the unique keys make this statement the lock.
			$rows = $wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->prefix}optikit_invoices (order_id, period, seq, prefix, source, created_at) SELECT %d, %d, CASE WHEN COALESCE(MAX(seq), 0) + 1 < %d THEN %d ELSE COALESCE(MAX(seq), 0) + 1 END, %s, '', %s FROM {$wpdb->prefix}optikit_invoices WHERE period = %d", $order_id, $period, $start, $start, $prefix, $created, $period ) );
			$wpdb->suppress_errors( $errors );
			if ( 1 === $rows ) {
				return self::find( $order_id );
			}
			// Another request numbered this order, or took this number: read again, then retry.
			$existing = self::find( $order_id );
			if ( null !== $existing ) {
				return $existing;
			}
			if ( 0 === $attempt && ! self::exists() ) {
				// Restored database, network activation or files replaced without turning the module on.
				self::install();
				continue;
			}
			usleep( wp_rand( 1000, 20000 ) );
		}
		return null;
	}

	/**
	 * Inserts a number taken over from elsewhere (the legacy import). Never
	 * replaces a row.
	 *
	 * @param int    $order_id Order id.
	 * @param int    $seq      Sequence number.
	 * @param string $prefix   Prefix.
	 * @param string $created  Issue time, `Y-m-d H:i:s` UTC.
	 * @param string $source   Source label.
	 * @return bool Whether the row was added.
	 */
	public static function insert_existing( int $order_id, int $seq, string $prefix, string $created, string $source ): bool {
		global $wpdb;
		if ( $order_id <= 0 || $seq <= 0 ) {
			return false;
		}
		$errors = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
		$rows = $wpdb->insert(
			self::table(),
			array(
				'order_id'   => $order_id,
				'period'     => 0,
				'seq'        => $seq,
				'prefix'     => substr( $prefix, 0, 40 ),
				'source'     => substr( $source, 0, 20 ),
				'created_at' => $created,
			),
			array( '%d', '%d', '%d', '%s', '%s', '%s' )
		);
		$wpdb->suppress_errors( $errors );
		return 1 === $rows;
	}

	/**
	 * Highest sequence number of a period (0 when none).
	 *
	 * @param int $period Period.
	 * @return int
	 */
	public static function last( int $period = 0 ): int {
		global $wpdb;
		$errors = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$last = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(seq) FROM {$wpdb->prefix}optikit_invoices WHERE period = %d", $period ) );
		$wpdb->suppress_errors( $errors );
		return (int) $last;
	}

	/**
	 * Display form of a number: prefix, the year with the yearly reset, the
	 * sequence number.
	 *
	 * @param string $prefix Prefix.
	 * @param int    $period Period.
	 * @param int    $seq    Sequence number.
	 * @return string
	 */
	public static function format( string $prefix, int $period, int $seq ): string {
		return $prefix . ( $period > 0 ? $period . '-' : '' ) . $seq;
	}

	/**
	 * Typed row.
	 *
	 * @param array<string, mixed> $row Database row.
	 * @return array{order_id: int, period: int, seq: int, prefix: string, source: string, created_at: string, number: string, issued: int}
	 */
	private static function row( array $row ): array {
		$period  = (int) $row['period'];
		$seq     = (int) $row['seq'];
		$prefix  = (string) $row['prefix'];
		$created = (string) $row['created_at'];
		$issued  = strtotime( $created . ' UTC' );
		return array(
			'order_id'   => (int) $row['order_id'],
			'period'     => $period,
			'seq'        => $seq,
			'prefix'     => $prefix,
			'source'     => (string) $row['source'],
			'created_at' => $created,
			'number'     => self::format( $prefix, $period, $seq ),
			'issued'     => false === $issued ? 0 : $issued,
		);
	}
}
