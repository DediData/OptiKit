<?php
/**
 * Spam Shield: the counter table (R143, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One small table, created when the module is turned on and dropped on
 * uninstall: `{prefix}optikit_spam_counters` holds expiring counters (rate
 * limits, failed logins, lockouts, used challenge nonces, recent content
 * fingerprints, the daily blocked counts shown on the module card), keyed by
 * a type prefix and a salted hash. No content, names, e-mail addresses or IP
 * addresses are stored. There is no log in the free plugin (owner decision
 * 2027-01-01): every decision fires `optikit_spam_shield_verdict`, so an
 * add-on can keep one.
 *
 * Every method fails open: without the table a counter reads 0, so a
 * database problem never blocks a visitor.
 */
final class Store {

	/**
	 * Schema version, stored in the option below (self-healing install).
	 */
	const VERSION = '1';

	/**
	 * Option holding the installed schema version.
	 */
	const VERSION_OPTION = 'optikit_spam_shield_db';

	/**
	 * Actions counted as blocked on the module card.
	 */
	const BLOCKED = array( 'rejected', 'spam', 'locked' );

	/**
	 * Counter table name.
	 *
	 * @return string
	 */
	public static function counter_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'optikit_spam_counters';
	}

	/**
	 * Creates or updates the table.
	 *
	 * @return void
	 */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$counter = self::counter_table();
		dbDelta(
			"CREATE TABLE {$counter} (
ckey varchar(64) NOT NULL,
hits int(10) unsigned NOT NULL DEFAULT 0,
expires_at int(10) unsigned NOT NULL DEFAULT 0,
PRIMARY KEY  (ckey),
KEY expires_at (expires_at)
) {$charset};"
		);
		update_option( self::VERSION_OPTION, self::VERSION, true );
	}

	/**
	 * Installs the table when the stored schema version differs (a module
	 * turned on by an import, a restored database).
	 *
	 * @return void
	 */
	public static function maybe_install(): void {
		if ( self::VERSION !== get_option( self::VERSION_OPTION ) ) {
			self::install();
		}
	}

	/**
	 * Drops the table and the version option (uninstall).
	 *
	 * @return void
	 */
	public static function drop(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall of our own table; the names are not user input.
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}optikit_spam_counters" );
		delete_option( self::VERSION_OPTION );
	}

	/**
	 * Adds one hit to a counter in a fixed window and returns the new count
	 * (0 when the table is missing). The window starts with the first hit.
	 *
	 * @param string $key    Counter key (type prefix + hash, at most 64 characters).
	 * @param int    $window Window in seconds.
	 * @return int
	 */
	public static function hit( string $key, int $window ): int {
		global $wpdb;
		$now     = time();
		$expires = $now + max( 1, $window );
		$errors  = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic counter in our own table; never cached.
		$done = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$wpdb->prefix}optikit_spam_counters (ckey, hits, expires_at) VALUES (%s, 1, %d)
				ON DUPLICATE KEY UPDATE hits = IF(expires_at < %d, 1, hits + 1), expires_at = IF(expires_at < %d, %d, expires_at)",
				$key,
				$expires,
				$now,
				$now,
				$expires
			)
		);
		$wpdb->suppress_errors( $errors );
		return false === $done ? 0 : self::count( $key );
	}

	/**
	 * Current value of a counter (0 when missing or expired).
	 *
	 * @param string $key Counter key.
	 * @return int
	 */
	public static function count( string $key ): int {
		global $wpdb;
		$errors = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Counter in our own table; never cached.
		$hits = $wpdb->get_var( $wpdb->prepare( "SELECT hits FROM {$wpdb->prefix}optikit_spam_counters WHERE ckey = %s AND expires_at >= %d", $key, time() ) );
		$wpdb->suppress_errors( $errors );
		return null === $hits ? 0 : (int) $hits;
	}

	/**
	 * Seconds until a counter expires (0 when missing or expired).
	 *
	 * @param string $key Counter key.
	 * @return int
	 */
	public static function remaining( string $key ): int {
		global $wpdb;
		$errors = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Counter in our own table; never cached.
		$expires = $wpdb->get_var( $wpdb->prepare( "SELECT expires_at FROM {$wpdb->prefix}optikit_spam_counters WHERE ckey = %s", $key ) );
		$wpdb->suppress_errors( $errors );
		return null === $expires ? 0 : max( 0, (int) $expires - time() );
	}

	/**
	 * Sets a counter to a value for a time (lockouts, used nonces).
	 *
	 * @param string $key   Counter key.
	 * @param int    $value Value.
	 * @param int    $ttl   Seconds.
	 * @return void
	 */
	public static function set( string $key, int $value, int $ttl ): void {
		global $wpdb;
		$errors = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own table; never cached.
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->prefix}optikit_spam_counters (ckey, hits, expires_at) VALUES (%s, %d, %d) ON DUPLICATE KEY UPDATE hits = VALUES(hits), expires_at = VALUES(expires_at)", $key, max( 0, $value ), time() + max( 1, $ttl ) ) );
		$wpdb->suppress_errors( $errors );
	}

	/**
	 * Deletes a counter.
	 *
	 * @param string $key Counter key.
	 * @return void
	 */
	public static function forget( string $key ): void {
		global $wpdb;
		$errors = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own table.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}optikit_spam_counters WHERE ckey = %s", $key ) );
		$wpdb->suppress_errors( $errors );
	}

	/**
	 * Deletes every counter of some types (e.g. all login lockouts).
	 *
	 * @param array<int, string> $prefixes Key prefixes such as `lock:`.
	 * @return int Rows deleted.
	 */
	public static function forget_types( array $prefixes ): int {
		global $wpdb;
		$deleted = 0;
		$errors  = $wpdb->suppress_errors( true );
		foreach ( $prefixes as $prefix ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own table.
			$deleted += (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}optikit_spam_counters WHERE ckey LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );
		}
		$wpdb->suppress_errors( $errors );
		return $deleted;
	}

	/**
	 * Adds one to today's blocked count (kept 31 days).
	 *
	 * @return void
	 */
	public static function count_blocked(): void {
		self::hit( 'stat:' . gmdate( 'Ymd' ), 31 * DAY_IN_SECONDS );
	}

	/**
	 * Blocked submissions of the last days (module card).
	 *
	 * @param int $days Days, today included.
	 * @return int
	 */
	public static function blocked( int $days = 30 ): int {
		global $wpdb;
		$keys = array();
		$days = max( 1, $days );
		for ( $i = 0; $i < $days; $i++ ) {
			$keys[] = 'stat:' . gmdate( 'Ymd', time() - $i * DAY_IN_SECONDS );
		}
		$errors = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table; placeholders built from the key count.
		$sum = $wpdb->get_var( $wpdb->prepare( "SELECT SUM(hits) FROM {$wpdb->prefix}optikit_spam_counters WHERE ckey IN (" . implode( ',', array_fill( 0, count( $keys ), '%s' ) ) . ')', $keys ) );
		$wpdb->suppress_errors( $errors );
		return (int) $sum;
	}

	/**
	 * Deletes expired counters (daily cron).
	 *
	 * @return void
	 */
	public static function cleanup(): void {
		global $wpdb;
		$errors = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Expired counters of our own table.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}optikit_spam_counters WHERE expires_at < %d", time() ) );
		$wpdb->suppress_errors( $errors );
	}
}
