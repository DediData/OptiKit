<?php
/**
 * `wp optikit faults`.
 *
 * @package Optikit
 */

namespace Optikit\Cli;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fail-safe records.
 */
final class Faults_Command {

	/**
	 * Lists module errors recorded by the fail-safe, or clears them.
	 *
	 * ## OPTIONS
	 *
	 * [--clear]
	 * : Forget every recorded error (turned-off modules stay off).
	 *
	 * [--format=<format>]
	 * : table, csv, json or yaml.
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp optikit faults
	 *     wp optikit faults --clear
	 *
	 * @param array<int, string>         $args       Unused.
	 * @param array<string, string|bool> $assoc_args Options.
	 * @return void
	 */
	public static function faults( array $args, array $assoc_args ): void {
		$settings = optikit()->settings();
		if ( ! empty( $assoc_args['clear'] ) ) {
			$settings->clear_faults();
			\WP_CLI::success( 'Faults cleared.' );
			return;
		}
		$rows = array();
		foreach ( $settings->faults() as $id => $fault ) {
			$rows[] = array(
				'module'   => $id,
				'status'   => $fault['disabled'] ? 'turned off' : 'warning (' . $fault['count'] . ')',
				'message'  => $fault['message'],
				'location' => '' !== $fault['file'] ? $fault['file'] . ':' . $fault['line'] : '',
				'time'     => gmdate( 'Y-m-d H:i:s', $fault['time'] ) . ' UTC',
			);
		}
		if ( array() === $rows ) {
			\WP_CLI::log( 'No module errors recorded.' );
			return;
		}
		\WP_CLI\Utils\format_items( isset( $assoc_args['format'] ) ? (string) $assoc_args['format'] : 'table', $rows, array( 'module', 'status', 'message', 'location', 'time' ) );
	}
}
