<?php
/**
 * `wp optikit settings`.
 *
 * @package Optikit
 */

namespace Optikit\Cli;

use Optikit\Core\Settings_Transfer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exports and imports OptiKit settings as JSON (same format as the Tools tab).
 *
 * ## EXAMPLES
 *
 *     wp optikit settings export > optikit.json
 *     wp optikit settings import optikit.json
 *     wp optikit settings import - --dry-run < optikit.json
 */
final class Settings_Command {

	/**
	 * Prints the settings as JSON, or writes them to a file.
	 *
	 * ## OPTIONS
	 *
	 * [<file>]
	 * : Write to this file instead of standard output.
	 *
	 * @param array<int, string>    $args       Optional file.
	 * @param array<string, string> $assoc_args Options.
	 * @return void
	 */
	public function export( array $args, array $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI command signature.
		$json = (string) wp_json_encode( $this->transfer()->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( isset( $args[0] ) && '-' !== $args[0] ) {
			if ( false === file_put_contents( $args[0], $json . "\n" ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- WP-CLI writes a local file the operator named.
				\WP_CLI::error( 'Could not write ' . $args[0] );
			}
			\WP_CLI::success( 'Exported to ' . $args[0] );
			return;
		}
		\WP_CLI::line( $json );
	}

	/**
	 * Imports settings from a JSON file (or "-" for standard input), validated
	 * through the module schemas.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : JSON file, or "-" to read standard input.
	 *
	 * [--dry-run]
	 * : Only validate and show what would change.
	 *
	 * @param array<int, string>         $args       File.
	 * @param array<string, string|bool> $assoc_args Options.
	 * @return void
	 */
	public function import( array $args, array $assoc_args ): void {
		$source = $args[0];
		$json   = '-' === $source ? stream_get_contents( STDIN ) : ( is_readable( $source ) ? file_get_contents( $source ) : false ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file named by the operator.
		if ( ! is_string( $json ) ) {
			\WP_CLI::error( 'Could not read ' . $source );
			return;
		}
		$document = json_decode( $json, true );
		if ( null === $document ) {
			\WP_CLI::error( 'Invalid JSON: ' . json_last_error_msg() );
		}
		$dry    = ! empty( $assoc_args['dry-run'] );
		$report = $this->transfer()->import( $document, $dry );
		if ( $report instanceof \WP_Error ) {
			\WP_CLI::error( $report->get_error_message() );
			return;
		}
		foreach ( $report as $what => $ids ) {
			if ( array() !== $ids ) {
				\WP_CLI::log( sprintf( '%1$s: %2$s', $what, implode( ', ', $ids ) ) );
			}
		}
		if ( array() !== $report['failed'] ) {
			\WP_CLI::error( 'Some modules failed.' );
		}
		\WP_CLI::success( $dry ? 'Dry run: nothing changed.' : 'Imported.' );
	}

	/**
	 * Shows or changes a plugin-wide option.
	 *
	 * ## OPTIONS
	 *
	 * [<key>]
	 * : keep_data (keep data on uninstall) or show_all (show all items whatever their language, country or currency; all_languages is the old name).
	 *
	 * [<value>]
	 * : on or off.
	 *
	 * ## EXAMPLES
	 *
	 *     wp optikit settings general
	 *     wp optikit settings general show_all on
	 *
	 * @param array<int, string>    $args       Key and value.
	 * @param array<string, string> $assoc_args Options.
	 * @return void
	 */
	public function general( array $args, array $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI command signature.
		$settings = optikit()->settings();
		if ( array() === $args ) {
			foreach ( \Optikit\Core\Settings::GENERAL_KEYS as $key ) {
				\WP_CLI::log( sprintf( '%1$s: %2$s', $key, $settings->general( $key ) ? 'on' : 'off' ) );
			}
			return;
		}
		$key = isset( \Optikit\Core\Settings::GENERAL_ALIASES[ $args[0] ] ) ? \Optikit\Core\Settings::GENERAL_ALIASES[ $args[0] ] : $args[0];
		if ( ! in_array( $key, \Optikit\Core\Settings::GENERAL_KEYS, true ) ) {
			\WP_CLI::error( sprintf( 'Unknown option "%1$s". Use one of: %2$s.', $key, implode( ', ', \Optikit\Core\Settings::GENERAL_KEYS ) ) );
		}
		if ( ! isset( $args[1] ) ) {
			\WP_CLI::log( $settings->general( $key ) ? 'on' : 'off' );
			return;
		}
		$value = filter_var( $args[1], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
		if ( null === $value ) {
			\WP_CLI::error( 'The value must be on or off.' );
		}
		if ( ! $settings->set_general( $key, (bool) $value ) ) {
			\WP_CLI::error( 'The settings are being saved by another request. Try again.' );
		}
		\WP_CLI::success( sprintf( '%1$s = %2$s', $key, $value ? 'on' : 'off' ) );
	}

	/**
	 * Transfer service.
	 *
	 * @return Settings_Transfer
	 */
	private function transfer(): Settings_Transfer {
		$transfer = optikit()->get( 'transfer' );
		assert( $transfer instanceof Settings_Transfer );
		return $transfer;
	}
}
