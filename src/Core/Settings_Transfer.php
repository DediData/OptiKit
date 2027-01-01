<?php
/**
 * Settings export and import (JSON), shared by the Tools tab and WP-CLI.
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Export format (ADR-0014):
 * {
 *   "format": "optikit-settings", "format_version": 1, "plugin_version": "1.2.0",
 *   "exported_at": "2026-12-26T10:00:00+00:00",
 *   "enabled": [ "disable-emojis" ],
 *   "modules": { "disable-xmlrpc": { "mode": "all" } },
 *   "general": { "keep_data": false, "show_all": false }
 * }
 * Import validates everything through the module schemas: ids that are not
 * registered on this site are skipped (and reported), unknown setting keys are
 * dropped, values are sanitized. Modules turned on or off by an import run
 * on_enable()/on_disable() through the fail-safe, like a switch on the screen.
 * Modules whose language, country or currency is not active here (ADR-0021,
 * ADR-0044) are left untouched and reported under `language`; the document's
 * `show_all` value (`all_languages` in files from before 1.13.0) is applied
 * first, so a file that turns it on imports them too.
 */
final class Settings_Transfer {

	const FORMAT = 'optikit-settings';

	const FORMAT_VERSION = 1;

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
	 * Creates the transfer service.
	 *
	 * @param Settings $settings Settings service.
	 * @param Registry $registry Module registry.
	 */
	public function __construct( Settings $settings, Registry $registry ) {
		$this->settings = $settings;
		$this->registry = $registry;
	}

	/**
	 * The export document.
	 *
	 * @return array<string, mixed>
	 */
	public function export(): array {
		$this->registry->load_catalogue();
		$modules = array();
		foreach ( $this->registry->all() as $id => $meta ) {
			$schema = (array) $meta['settings'];
			if ( array() !== $schema ) {
				// Secret fields (R144) are not exported: their ciphertext only opens on this site.
				$modules[ $id ] = Fields::without_secrets( $schema, $this->settings->module_settings( (string) $id, $schema ) );
			}
		}
		// Keep values of modules that are not registered now (inactive add-on) as stored.
		foreach ( $this->settings->all_module_settings() as $id => $values ) {
			if ( ! isset( $modules[ $id ] ) ) {
				$modules[ $id ] = $values;
			}
		}
		ksort( $modules );
		return array(
			'format'         => self::FORMAT,
			'format_version' => self::FORMAT_VERSION,
			'plugin_version' => OPTIKIT_VERSION,
			'exported_at'    => gmdate( 'c' ),
			'enabled'        => $this->settings->enabled_ids(),
			'modules'        => (object) $modules,
			'general'        => array(
				'keep_data' => (bool) $this->settings->general( 'keep_data' ),
				'show_all'  => (bool) $this->settings->general( 'show_all' ),
			),
		);
	}

	/**
	 * Validates and applies an import document.
	 *
	 * @param mixed $document Decoded JSON.
	 * @param bool  $dry_run  Only validate and report.
	 * @return array{enabled: array<int, string>, disabled: array<int, string>, updated: array<int, string>, skipped: array<int, string>, failed: array<int, string>, invalid: array<int, string>, language: array<int, string>, plugin: array<int, string>}|\WP_Error
	 */
	public function import( $document, bool $dry_run = false ) {
		if ( ! is_array( $document ) || ! isset( $document['format'] ) || self::FORMAT !== $document['format'] ) {
			return new \WP_Error( 'optikit_import_format', __( 'This is not an OptiKit settings file.', 'optikit' ), array( 'status' => 400 ) );
		}
		if ( ! isset( $document['format_version'] ) || (int) $document['format_version'] > self::FORMAT_VERSION ) {
			return new \WP_Error( 'optikit_import_version', __( 'This settings file was made by a newer OptiKit. Update OptiKit first.', 'optikit' ), array( 'status' => 400 ) );
		}
		$this->registry->load_catalogue();
		$report  = array(
			'enabled'  => array(),
			'disabled' => array(),
			'updated'  => array(),
			'skipped'  => array(),
			'failed'   => array(),
			'invalid'  => array(),
			'language' => array(),
			'plugin'   => array(),
		);
		$general = array();
		if ( isset( $document['general'] ) && is_array( $document['general'] ) ) {
			foreach ( Settings::GENERAL_ALIASES as $old => $new ) {
				// Files exported before 1.13.0 (ADR-0044).
				if ( array_key_exists( $old, $document['general'] ) && ! array_key_exists( $new, $document['general'] ) ) {
					$general[ $new ] = (bool) $document['general'][ $old ];
				}
			}
			foreach ( Settings::GENERAL_KEYS as $key ) {
				if ( array_key_exists( $key, $document['general'] ) ) {
					$general[ $key ] = (bool) $document['general'][ $key ];
				}
			}
		}
		$show_all = array_key_exists( 'show_all', $general ) ? $general['show_all'] : (bool) $this->settings->general( 'show_all' );
		$wanted   = isset( $document['enabled'] ) && is_array( $document['enabled'] ) ? array_values( array_filter( $document['enabled'], 'is_string' ) ) : array();
		$modules  = isset( $document['modules'] ) && is_array( $document['modules'] ) ? $document['modules'] : array();
		$values   = array();
		foreach ( $modules as $id => $input ) {
			$id   = (string) $id;
			$meta = $this->registry->get( $id );
			if ( null === $meta || ! is_array( $input ) ) {
				$report['skipped'][] = $id;
				continue;
			}
			if ( ! $this->language_ok( $meta, $show_all ) ) {
				$report['language'][] = $id;
				continue;
			}
			if ( ! Dependencies::plugins_active( $meta ) ) {
				$report['plugin'][] = $id;
				continue;
			}
			$schema = (array) $meta['settings'];
			$clean  = $this->settings->candidate_settings( $id, $schema, $input );
			if ( array() !== Fields::errors( $schema, $clean ) ) {
				// A module's validate callbacks refused the values: keep its stored settings.
				$report['invalid'][] = $id;
				continue;
			}
			$values[ $id ]       = $clean;
			$report['updated'][] = $id;
		}
		$states = array();
		foreach ( $this->registry->all() as $id => $meta ) {
			$id = (string) $id;
			$on = in_array( $id, $wanted, true );
			if ( $on && ! $this->language_ok( $meta, $show_all ) ) {
				if ( ! in_array( $id, $report['language'], true ) ) {
					$report['language'][] = $id;
				}
				continue;
			}
			if ( $on && ! Dependencies::plugins_active( $meta ) ) {
				if ( ! in_array( $id, $report['plugin'], true ) ) {
					$report['plugin'][] = $id;
				}
				continue;
			}
			if ( $on !== $this->settings->is_enabled( $id ) ) {
				$states[ $id ] = $on;
			}
		}
		foreach ( $wanted as $id ) {
			if ( null === $this->registry->get( $id ) && ! in_array( $id, $report['skipped'], true ) ) {
				$report['skipped'][] = $id;
			}
		}
		if ( $dry_run ) {
			foreach ( $states as $id => $on ) {
				$report[ $on ? 'enabled' : 'disabled' ][] = $id;
			}
			return $report;
		}
		$this->settings->apply_import( array(), $values, $general );
		foreach ( $states as $id => $on ) {
			$result = $this->set_enabled( $id, $on );
			if ( true === $result ) {
				$report[ $on ? 'enabled' : 'disabled' ][] = $id;
			} else {
				$report['failed'][] = $id;
			}
		}
		return $report;
	}

	/**
	 * Turns a module on or off the way the screen does: migrate and
	 * on_enable()/on_disable() through the fail-safe, then store.
	 *
	 * @param string $id Module id.
	 * @param bool   $on New state.
	 * @return true|\WP_Error
	 */
	public function set_enabled( string $id, bool $on ) {
		$meta = $this->registry->get( $id );
		if ( null === $meta ) {
			return new \WP_Error( 'optikit_unknown_module', __( 'Unknown module.', 'optikit' ), array( 'status' => 404 ) );
		}
		if ( $on === $this->settings->is_enabled( $id ) ) {
			return true;
		}
		if ( $on ) {
			$unavailable = $this->availability_error( $meta );
			if ( null !== $unavailable ) {
				return $unavailable;
			}
		}
		// Requirements and conflicts (ADR-0019): refuse with messages that say what to do.
		$problems = $on
			? Dependencies::unmet( $meta, $this->registry, $this->settings, true )
			: array_map(
				static function ( string $other ): array {
					return Dependencies::problem( 'required_by', $other );
				},
				Dependencies::dependents( $id, $this->registry, $this->settings )
			);
		if ( array() !== $problems ) {
			$messages = Dependencies::messages( $problems, $this->registry );
			return new \WP_Error(
				$on ? 'optikit_requirements' : 'optikit_required_by',
				implode( ' ', $messages ),
				array(
					'status'   => 409,
					'problems' => $messages,
				)
			);
		}
		if ( $on ) {
			$migrations = optikit()->get( 'migrations' );
			if ( $migrations instanceof Migrations && ! $migrations->migrate_module( $meta ) ) {
				return new \WP_Error( 'optikit_module_failed', __( 'The module reported an error and was turned off.', 'optikit' ), array( 'status' => 500 ) );
			}
		}
		$ran = $this->registry->safely(
			$id,
			function () use ( $meta, $on ): void {
				$module = $this->registry->instance( $meta );
				if ( $on ) {
					$module->on_enable();
				} else {
					$module->on_disable();
				}
			},
			true
		);
		if ( ! $ran ) {
			return new \WP_Error( 'optikit_module_failed', __( 'The module reported an error and was turned off.', 'optikit' ), array( 'status' => 500 ) );
		}
		if ( ! $this->settings->set_enabled( $id, $on ) ) {
			return new \WP_Error( 'optikit_busy', __( 'The settings are being saved by another request. Please try again.', 'optikit' ), array( 'status' => 503 ) );
		}
		return true;
	}

	/**
	 * The error for a language module whose language is not active here
	 * (ADR-0021), or null when the module may be used. Turning a module off is
	 * never refused for this reason.
	 *
	 * @param array<string, mixed> $meta Module metadata.
	 * @return \WP_Error|null
	 */
	public function language_error( array $meta ): ?\WP_Error {
		if ( $this->registry->scope_available( $meta ) ) {
			return null;
		}
		$message = sprintf(
			/* translators: %s: languages, countries or currencies, e.g. "فارسی / Persian". */
			__( 'This module is only for sites with %s, and that is not active here. Turn on "Show all items" on the Tools tab to use it anyway.', 'optikit' ),
			implode( ', ', Scope::labels( $meta ) )
		);
		return new \WP_Error(
			'optikit_language_inactive',
			$message,
			array(
				'status'   => 409,
				'problems' => array( $message ),
			)
		);
	}

	/**
	 * The error for a module that is not available here: its language is not
	 * active (ADR-0021) or a plugin it needs is not active (ADR-0036); null
	 * when the module may be used. Turning a module off is never refused for
	 * these reasons.
	 *
	 * @param array<string, mixed> $meta Module metadata.
	 * @return \WP_Error|null
	 */
	public function availability_error( array $meta ): ?\WP_Error {
		$language = $this->language_error( $meta );
		if ( null !== $language ) {
			return $language;
		}
		$plugin = Dependencies::inactive_plugin( $meta );
		if ( '' === $plugin ) {
			return null;
		}
		$message = sprintf(
			/* translators: %s: plugin name, e.g. WooCommerce. */
			__( 'This module needs %s. Install and activate it first.', 'optikit' ),
			Dependencies::plugin_name( $plugin )
		);
		return new \WP_Error(
			'optikit_plugin_inactive',
			$message,
			array(
				'status'   => 409,
				'problems' => array( $message ),
			)
		);
	}

	/**
	 * Whether an import may touch a module, given the would-be "Show all items" value (ADR-0044).
	 *
	 * @param array<string, mixed> $meta     Module metadata.
	 * @param bool                 $show_all "Show all items" after the import.
	 * @return bool
	 */
	private function language_ok( array $meta, bool $show_all ): bool {
		return Scope::available( $meta, $show_all, true );
	}
}
