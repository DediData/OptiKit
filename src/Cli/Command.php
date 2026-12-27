<?php
/**
 * WP-CLI registration.
 *
 * @package Optikit
 */

namespace Optikit\Cli;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers `wp optikit module|faults|settings|font` (ADR-0016). Loaded only when WP_CLI is defined.
 */
final class Command {

	/**
	 * Adds the commands.
	 *
	 * @return void
	 */
	public static function register(): void {
		if ( ! class_exists( '\WP_CLI' ) ) {
			return;
		}
		\WP_CLI::add_command( 'optikit module', Module_Command::class );
		\WP_CLI::add_command( 'optikit faults', array( Faults_Command::class, 'faults' ) );
		\WP_CLI::add_command( 'optikit settings', Settings_Command::class );
		\WP_CLI::add_command( 'optikit font', Font_Command::class );
	}
}
