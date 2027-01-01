<?php
/**
 * `wp optikit module`.
 *
 * @package Optikit
 */

namespace Optikit\Cli;

use Optikit\Core\Module;
use Optikit\Core\Settings;
use Optikit\Core\Settings_Transfer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists, turns on/off and configures OptiKit modules.
 *
 * ## EXAMPLES
 *
 *     wp optikit module list
 *     wp optikit module enable disable-emojis
 *     wp optikit module set disable-xmlrpc mode pingbacks
 *     wp optikit module get disable-xmlrpc --format=json
 */
final class Module_Command {

	/**
	 * Lists every module. Language modules whose language is not active on
	 * this site are hidden unless --all is given (ADR-0021).
	 *
	 * ## OPTIONS
	 *
	 * [--all]
	 * : Also list hidden language modules (status "hidden").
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
		$registry = optikit()->registry();
		$settings = optikit()->settings();
		$registry->load_catalogue();
		$all  = isset( $assoc_args['all'] );
		$rows = array();
		foreach ( $registry->all() as $id => $meta ) {
			$shown = $registry->available( $meta );
			if ( ! $shown && ! $all ) {
				continue;
			}
			$status = $settings->is_enabled( (string) $id ) ? 'on' : 'off';
			$rows[] = array(
				'id'       => $id,
				'name'     => Module::labels( $meta )['name'],
				'category' => $meta['category'],
				'tier'     => $meta['tier'],
				'version'  => $meta['version'],
				'scope'    => self::scope( $meta ),
				'status'   => $shown ? $status : 'hidden (' . $status . ')',
			);
		}
		foreach ( $registry->planned_modules() + $registry->locked_pro_modules() as $id => $meta ) {
			$shown = $registry->available( $meta );
			if ( ! $shown && ! $all ) {
				continue;
			}
			// planned = not built yet, free or Pro (ADR-0048, ADR-0050).
			$lock   = 'planned' === $meta['lock'] ? 'planned' : 'locked';
			$rows[] = array(
				'id'       => $id,
				'name'     => Module::labels( $meta )['name'],
				'category' => isset( $meta['category'] ) ? (string) $meta['category'] : '',
				'tier'     => (string) $meta['tier'],
				'version'  => '',
				'scope'    => self::scope( $meta ),
				'status'   => $shown ? $lock : 'hidden (' . $lock . ')',
			);
		}
		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
		if ( 'ids' === $format ) {
			\WP_CLI::line( implode( ' ', wp_list_pluck( $rows, 'id' ) ) );
			return;
		}
		\WP_CLI\Utils\format_items( $format, $rows, array( 'id', 'name', 'category', 'tier', 'version', 'scope', 'status' ) );
	}

	/**
	 * Scope codes of a module, e.g. "fa,IR" (ADR-0044).
	 *
	 * @param array<string, mixed> $meta Module metadata.
	 * @return string
	 */
	private static function scope( array $meta ): string {
		return implode( ',', array_merge( ...array_values( \Optikit\Core\Scope::of( $meta ) ) ) );
	}

	/**
	 * Turns modules on (runs migrate() and on_enable() like the screen).
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : Module ids.
	 *
	 * @param array<int, string>    $args       Module ids.
	 * @param array<string, string> $assoc_args Options.
	 * @return void
	 */
	public function enable( array $args, array $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI command signature.
		$this->toggle( $args, true );
	}

	/**
	 * Turns modules off (runs on_disable()).
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : Module ids.
	 *
	 * @param array<int, string>    $args       Module ids.
	 * @param array<string, string> $assoc_args Options.
	 * @return void
	 */
	public function disable( array $args, array $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI command signature.
		$this->toggle( $args, false );
	}

	/**
	 * Shows a module's settings (or one value).
	 *
	 * ## OPTIONS
	 *
	 * <id>
	 * : Module id.
	 *
	 * [<key>]
	 * : One setting.
	 *
	 * [--format=<format>]
	 * : table, json or yaml.
	 * ---
	 * default: table
	 * ---
	 *
	 * @param array<int, string>    $args       Id and optional key.
	 * @param array<string, string> $assoc_args Options.
	 * @return void
	 */
	public function get( array $args, array $assoc_args ): void {
		$meta   = $this->meta( $args[0] );
		$values = \Optikit\Core\Fields::mask_secrets( (array) $meta['settings'], optikit()->settings()->module_settings( $args[0], (array) $meta['settings'] ) );
		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
		if ( isset( $args[1] ) ) {
			if ( ! array_key_exists( $args[1], $values ) ) {
				\WP_CLI::error( sprintf( 'Module "%1$s" has no setting "%2$s".', $args[0], $args[1] ) );
			}
			\WP_CLI::print_value( $values[ $args[1] ], array( 'format' => 'table' === $format ? 'plaintext' : $format ) );
			return;
		}
		if ( 'table' !== $format ) {
			\WP_CLI::print_value( $values, array( 'format' => $format ) );
			return;
		}
		$rows = array();
		foreach ( $values as $key => $value ) {
			$rows[] = array(
				'key'   => $key,
				'type'  => isset( $meta['settings'][ $key ]['type'] ) ? $meta['settings'][ $key ]['type'] : '',
				'value' => is_scalar( $value ) ? var_export( $value, true ) : wp_json_encode( $value ), // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- CLI display.
			);
		}
		\WP_CLI\Utils\format_items( 'table', $rows, array( 'key', 'type', 'value' ) );
	}

	/**
	 * Changes one setting (validated against the module schema).
	 *
	 * ## OPTIONS
	 *
	 * <id>
	 * : Module id.
	 *
	 * <key>
	 * : Setting.
	 *
	 * <value>
	 * : New value (true/false for switches; JSON array for lists).
	 *
	 * @param array<int, string>    $args       Id, key, value.
	 * @param array<string, string> $assoc_args Options.
	 * @return void
	 */
	public function set( array $args, array $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI command signature.
		list( $id, $key, $raw ) = $args;
		$meta                   = $this->meta( $id );
		$schema                 = (array) $meta['settings'];
		$transfer               = optikit()->get( 'transfer' );
		assert( $transfer instanceof Settings_Transfer );
		$language = $transfer->availability_error( $meta );
		if ( null !== $language ) {
			\WP_CLI::error( $language->get_error_message() );
		}
		if ( ! isset( $schema[ $key ] ) ) {
			\WP_CLI::error( sprintf( 'Module "%1$s" has no setting "%2$s".', $id, $key ) );
		}
		$value = $raw;
		if ( '[' === substr( $raw, 0, 1 ) || '{' === substr( $raw, 0, 1 ) ) {
			$decoded = json_decode( $raw, true );
			$value   = null === $decoded ? $raw : $decoded;
		}
		$errors = \Optikit\Core\Fields::errors( $schema, optikit()->settings()->candidate_settings( $id, $schema, array( $key => $value ) ) );
		if ( array() !== $errors ) {
			\WP_CLI::error(
				implode(
					' ',
					array_map(
						static function ( string $field, string $message ): string {
							return $field . ': ' . $message;
						},
						array_keys( $errors ),
						$errors
					)
				)
			);
		}
		$saved = optikit()->settings()->update_module_settings( $id, $schema, array( $key => $value ) );
		if ( isset( $schema[ $key ]['type'] ) && 'secret' === $schema[ $key ]['type'] ) {
			// Secret fields (R144) are stored encrypted and never printed.
			\WP_CLI::success( sprintf( '%1$s.%2$s saved (secret, not shown).', $id, $key ) );
			return;
		}
		$shown = $saved[ $key ];
		if ( wp_json_encode( $shown ) !== wp_json_encode( Settings::sanitize_value( $shown, (array) $schema[ $key ] ) ) || ( is_scalar( $value ) && is_scalar( $shown ) && ! is_bool( $shown ) && (string) $value !== (string) $shown ) ) {
			\WP_CLI::warning( sprintf( 'The value was not accepted as given; stored %s.', is_scalar( $shown ) ? var_export( $shown, true ) : (string) wp_json_encode( $shown ) ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- CLI display.
		}
		\WP_CLI::success( sprintf( '%1$s.%2$s = %3$s', $id, $key, is_scalar( $shown ) ? var_export( $shown, true ) : (string) wp_json_encode( $shown ) ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- CLI display.
	}

	/**
	 * Turns modules on or off.
	 *
	 * @param array<int, string> $ids Module ids.
	 * @param bool               $on  New state.
	 * @return void
	 */
	private function toggle( array $ids, bool $on ): void {
		$transfer = optikit()->get( 'transfer' );
		assert( $transfer instanceof Settings_Transfer );
		$errors = 0;
		foreach ( $ids as $id ) {
			$this->meta( $id );
			$result = $transfer->set_enabled( $id, $on );
			if ( $result instanceof \WP_Error ) {
				\WP_CLI::warning( $id . ': ' . $result->get_error_message() );
				++$errors;
				continue;
			}
			\WP_CLI::log( sprintf( '%1$s: %2$s', $id, $on ? 'on' : 'off' ) );
		}
		if ( $errors > 0 ) {
			\WP_CLI::error( sprintf( '%d module(s) failed.', $errors ) );
		}
		\WP_CLI::success( $on ? 'Enabled.' : 'Disabled.' );
	}

	/**
	 * Metadata of a registered module, or a CLI error.
	 *
	 * @param string $id Module id.
	 * @return array<string, mixed>
	 */
	private function meta( string $id ): array {
		$registry = optikit()->registry();
		$registry->load_catalogue();
		$meta = $registry->get( $id );
		if ( null === $meta ) {
			if ( isset( $registry->planned_modules()[ $id ] ) ) {
				\WP_CLI::error( sprintf( 'Module "%s" is a planned module (coming soon); no OptiKit version includes it yet.', $id ) );
			}
			$locked = $registry->locked_pro_modules();
			if ( isset( $locked[ $id ] ) && 'planned' === $locked[ $id ]['lock'] ) {
				\WP_CLI::error( sprintf( 'Module "%s" is a planned OptiKit Pro module; no OptiKit Pro version includes it yet.', $id ) );
			}
			if ( isset( $locked[ $id ] ) && 'addon' === $locked[ $id ]['lock'] ) {
				\WP_CLI::error( sprintf( 'OptiKit Pro has not turned module "%s" on. Check the OptiKit Pro license, or update OptiKit Pro.', $id ) );
			}
			\WP_CLI::error( isset( $locked[ $id ] ) ? sprintf( 'Module "%s" needs OptiKit Pro.', $id ) : sprintf( 'Unknown module "%s".', $id ) );
			exit( 1 ); // WP_CLI::error() exits; this keeps static analysis aware of it.
		}
		return $meta;
	}
}
