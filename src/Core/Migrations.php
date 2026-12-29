<?php
/**
 * Database version and ordered upgrade steps.
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs upgrade steps when the stored database version differs from the code
 * (ADR-0012). The settings structure keeps its own `version` key inside
 * `optikit_settings`; the plugin's data version is the separate option
 * `optikit_db_version`, and module versions are in `optikit_module_versions`.
 */
final class Migrations {

	const DB_OPTION = 'optikit_db_version';

	const MODULES_OPTION = 'optikit_module_versions';

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Module registry.
	 *
	 * @var Registry
	 */
	private $registry;

	/**
	 * Creates the migrations service.
	 *
	 * @param Settings $settings Settings service.
	 * @param Registry $registry Module registry.
	 */
	public function __construct( Settings $settings, Registry $registry ) {
		$this->settings = $settings;
		$this->registry = $registry;
	}

	/**
	 * Ordered upgrade steps: version => callable. A step runs when the stored
	 * version is older than its key. Steps must be idempotent.
	 *
	 * @return array<string, callable>
	 */
	private function steps(): array {
		return array(
			// 1.0.x stored Bootstrap/Font Awesome flags in "optikit"; 1.1.0 replaced it with optikit_settings.
			'1.1.0'  => function (): void {
				delete_option( 'optikit' );
				if ( ! $this->settings->exists() ) {
					$this->settings->save();
				}
			},
			// 1.2.0: the version moved out of the settings option into optikit_db_version; nothing to convert.
			'1.2.0'  => static function (): void {
			},
			// 1.9.0: only Vazirmatn is bundled; other selected fonts are downloaded once (ADR-0034).
			// Until then their script's bundled font (or the system font) is used.
			'1.9.0'  => static function (): void {
				\Optikit\Fonts\Library::schedule_missing();
			},
			// 1.13.0: "Show modules for all languages" (general.all_languages) became "Show all items" (general.show_all), ADR-0044.
			'1.13.0' => static function (): void {
				$raw = get_option( Settings::OPTION, false );
				if ( ! is_array( $raw ) || ! isset( $raw['general'] ) || ! is_array( $raw['general'] ) || ! array_key_exists( 'all_languages', $raw['general'] ) ) {
					return;
				}
				if ( ! array_key_exists( 'show_all', $raw['general'] ) ) {
					$raw['general']['show_all'] = (bool) $raw['general']['all_languages'];
				}
				unset( $raw['general']['all_languages'] );
				update_option( Settings::OPTION, $raw, true );
			},
		);
	}

	/**
	 * The stored database version ("0" when never stored).
	 *
	 * @return string
	 */
	public static function stored_version(): string {
		$version = get_option( self::DB_OPTION, '0' );
		return is_string( $version ) && '' !== $version ? $version : '0';
	}

	/**
	 * Runs the pending core steps and module migrations when the stored
	 * version differs from OPTIKIT_VERSION. Cheap when nothing changed: one
	 * autoloaded option compared.
	 *
	 * @return void
	 */
	public function maybe_upgrade(): void {
		$stored = self::stored_version();
		if ( OPTIKIT_VERSION !== $stored ) {
			foreach ( $this->steps() as $version => $step ) {
				if ( version_compare( $stored, (string) $version, '<' ) ) {
					call_user_func( $step );
				}
			}
			update_option( self::DB_OPTION, OPTIKIT_VERSION, true );
		}
		$this->migrate_modules();
	}

	/**
	 * Calls migrate( $from ) on enabled modules whose metadata `version` is
	 * newer than the stored one, through the fail-safe; stores the new
	 * versions. Modules seen for the first time only get their version stored.
	 *
	 * @return void
	 */
	public function migrate_modules(): void {
		$stored = self::module_versions();
		foreach ( $this->registry->all() as $id => $meta ) {
			$version = isset( $meta['version'] ) ? (string) $meta['version'] : '';
			if ( '' === $version || ( isset( $stored[ $id ] ) && $stored[ $id ] === $version ) ) {
				continue;
			}
			// A module that is off is migrated when it is turned on again (migrate_module()).
			if ( isset( $stored[ $id ] ) && ! $this->settings->is_enabled( (string) $id ) ) {
				continue;
			}
			$this->migrate_module( $meta );
		}
	}

	/**
	 * Migrates one module (before it is turned on).
	 *
	 * @param array<string, mixed> $meta Module metadata.
	 * @return bool False when migrate() failed (the module was turned off).
	 */
	public function migrate_module( array $meta ): bool {
		$id      = (string) $meta['id'];
		$version = isset( $meta['version'] ) ? (string) $meta['version'] : '';
		$stored  = self::module_versions();
		if ( '' === $version || ( isset( $stored[ $id ] ) && $stored[ $id ] === $version ) ) {
			return true;
		}
		$from = isset( $stored[ $id ] ) ? $stored[ $id ] : '';
		if ( '' !== $from && version_compare( $from, $version, '<' ) ) {
			$ok = $this->registry->safely(
				$id,
				function () use ( $meta, $from ): void {
					$this->registry->instance( $meta )->migrate( $from );
				},
				true
			);
			if ( ! $ok ) {
				return false;
			}
		}
		$stored[ $id ] = $version;
		update_option( self::MODULES_OPTION, $stored, false );
		return true;
	}

	/**
	 * Stored module versions.
	 *
	 * @return array<string, string>
	 */
	public static function module_versions(): array {
		$stored = get_option( self::MODULES_OPTION, array() );
		$out    = array();
		foreach ( is_array( $stored ) ? $stored : array() as $id => $version ) {
			if ( is_string( $id ) && is_scalar( $version ) ) {
				$out[ $id ] = (string) $version;
			}
		}
		return $out;
	}
}
