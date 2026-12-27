<?php
/**
 * `wp optikit font`.
 *
 * @package Optikit
 */

namespace Optikit\Cli;

use Optikit\Fonts\Library;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists, installs and deletes fonts of the font library (ADR-0034).
 *
 * ## EXAMPLES
 *
 *     wp optikit font list
 *     wp optikit font install sahel
 *     wp optikit font delete sahel
 */
final class Font_Command {

	/**
	 * Lists every catalogue font with its state, size and use.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : table, csv, json, yaml, ids or count.
	 * ---
	 * default: table
	 * ---
	 *
	 * @subcommand list
	 * @param array<int, string>    $args       Positional arguments.
	 * @param array<string, string> $assoc_args Options.
	 * @return void
	 */
	public function list_( array $args, array $assoc_args ): void {
		$rows = array();
		foreach ( Library::status( false ) as $font ) {
			$rows[] = array(
				'slug'    => $font['slug'],
				'name'    => $font['name'],
				'script'  => $font['script'],
				'state'   => $font['state'],
				'size'    => $font['sizeText'],
				'used_by' => implode( ', ', (array) $font['usedBy'] ),
			);
		}
		\WP_CLI\Utils\format_items( isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table', $rows, array( 'slug', 'name', 'script', 'state', 'size', 'used_by' ) );
	}

	/**
	 * Downloads, checks and installs a font (or repairs it).
	 *
	 * ## OPTIONS
	 *
	 * <slug>
	 * : Font slug (see `wp optikit font list`).
	 *
	 * @param array<int, string> $args Positional arguments.
	 * @return void
	 */
	public function install( array $args ): void {
		$result = Library::install( (string) $args[0] );
		if ( is_wp_error( $result ) ) {
			\WP_CLI::error( $result->get_error_message() );
		}
		\WP_CLI::success( sprintf( 'Font %s is installed.', $args[0] ) );
	}

	/**
	 * Deletes an installed font that no enabled module uses.
	 *
	 * ## OPTIONS
	 *
	 * <slug>
	 * : Font slug.
	 *
	 * @param array<int, string> $args Positional arguments.
	 * @return void
	 */
	public function delete( array $args ): void {
		$result = Library::delete( (string) $args[0] );
		if ( is_wp_error( $result ) ) {
			\WP_CLI::error( $result->get_error_message() );
		}
		\WP_CLI::success( sprintf( 'Font %s was deleted.', $args[0] ) );
	}
}
