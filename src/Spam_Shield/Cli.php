<?php
/**
 * Spam Shield: WP-CLI commands (R141, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lifts login pauses and shows the blocked count.
 */
final class Cli {

	/**
	 * Lifts login and lost password pauses.
	 *
	 * ## OPTIONS
	 *
	 * [--all]
	 * : Also clear every rate-limit and failed-order counter.
	 *
	 * ## EXAMPLES
	 *
	 *     wp optikit spam-shield unlock
	 *
	 * @param array<int, string>    $args       Not used.
	 * @param array<string, string> $assoc_args Options.
	 * @return void
	 */
	public function unlock( array $args, array $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- WP-CLI signature.
		$types = array( 'lock:', 'iplock:', 'fail:', 'ipfail:', 'lpuser:' );
		if ( isset( $assoc_args['all'] ) ) {
			$types = array_merge( $types, array( 'rate:', 'cfail:', 'catt:' ) );
		}
		$deleted = Store::forget_types( $types );
		\WP_CLI::success( sprintf( 'Cleared %d counter(s).', $deleted ) );
	}

	/**
	 * Shows how many submissions were blocked in the last 30 days.
	 *
	 * @return void
	 */
	public function stats(): void {
		\WP_CLI::line( sprintf( 'Blocked in the last 30 days: %d', Store::blocked( 30 ) ) );
	}
}
