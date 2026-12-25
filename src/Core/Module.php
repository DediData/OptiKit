<?php
/**
 * Base class for every OptiKit module (free or Pro).
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A module is one small tool the site owner can turn on or off.
 *
 * Its metadata (id, category, tier, contexts, settings schema, labels) lives in
 * modules/<id>/module.php so the registry can list it without loading this
 * class. The class itself is only loaded when the module is enabled and the
 * request context matches.
 */
abstract class Module {

	/**
	 * Validated module metadata (see Registry::register()).
	 *
	 * @var array<string, mixed>
	 */
	protected $meta;

	/**
	 * Current settings, validated against the schema.
	 *
	 * @var array<string, mixed>
	 */
	protected $settings;

	/**
	 * Creates the module.
	 *
	 * @param array<string, mixed> $meta     Validated metadata.
	 * @param array<string, mixed> $settings Validated settings.
	 */
	final public function __construct( array $meta, array $settings ) {
		$this->meta     = $meta;
		$this->settings = $settings;
	}

	/**
	 * Adds the module's hooks. Runs on plugins_loaded, so do not translate
	 * strings here; translate inside hooks that run on init or later.
	 *
	 * @return void
	 */
	abstract public function boot(): void;

	/**
	 * Runs once when the admin turns the module on (in the REST request).
	 *
	 * @return void
	 */
	public function on_enable(): void {
	}

	/**
	 * Runs once when the admin turns the module off (in the REST request).
	 *
	 * @return void
	 */
	public function on_disable(): void {
	}

	/**
	 * Runs once when the stored version of this module (option
	 * `optikit_module_versions`) is older than the `version` in its metadata,
	 * before the module boots (ADR-0012). Not called on a fresh install.
	 *
	 * @param string $from Version stored before the update.
	 * @return void
	 */
	public function migrate( string $from ): void {
	}

	/**
	 * Runs when OptiKit (for free modules) or the plugin that ships the module
	 * is deleted and the site does not keep data (ADR-0014). Remove the
	 * module's own options, tables, files and cron events here; its entry in
	 * `optikit_settings` is removed by OptiKit.
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
	}

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id(): string {
		return (string) $this->meta['id'];
	}

	/**
	 * Translated module name.
	 *
	 * @return string
	 */
	public function name(): string {
		return self::labels( $this->meta )['name'];
	}

	/**
	 * Translated module description.
	 *
	 * @return string
	 */
	public function description(): string {
		return self::labels( $this->meta )['description'];
	}

	/**
	 * Category id.
	 *
	 * @return string
	 */
	public function category(): string {
		return (string) $this->meta['category'];
	}

	/**
	 * Tier: free or pro.
	 *
	 * @return string
	 */
	public function tier(): string {
		return (string) $this->meta['tier'];
	}

	/**
	 * Request contexts the module boots in.
	 *
	 * @return array<int, string>
	 */
	public function contexts(): array {
		return (array) $this->meta['contexts'];
	}

	/**
	 * Settings schema.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function settings_schema(): array {
		return (array) $this->meta['settings'];
	}

	/**
	 * One setting value.
	 *
	 * @param string $key Setting key.
	 * @return mixed Null when the key is not in the schema.
	 */
	protected function setting( string $key ) {
		return array_key_exists( $key, $this->settings ) ? $this->settings[ $key ] : null;
	}

	/**
	 * Translated labels from metadata. Labels are a callable so that metadata
	 * can be read on plugins_loaded without loading translations early.
	 *
	 * @param array<string, mixed> $meta Module metadata.
	 * @return array{name: string, description: string, settings: array<string, string>, choices: array<string, array<string, string>>}
	 */
	public static function labels( array $meta ): array {
		$labels = array();
		if ( isset( $meta['labels'] ) && is_callable( $meta['labels'] ) ) {
			$labels = (array) call_user_func( $meta['labels'] );
		}
		$id = isset( $meta['id'] ) ? (string) $meta['id'] : '';
		return array(
			'name'        => isset( $labels['name'] ) ? (string) $labels['name'] : $id,
			'description' => isset( $labels['description'] ) ? (string) $labels['description'] : '',
			'settings'    => isset( $labels['settings'] ) && is_array( $labels['settings'] ) ? array_map( 'strval', $labels['settings'] ) : array(),
			'choices'     => isset( $labels['choices'] ) && is_array( $labels['choices'] ) ? $labels['choices'] : array(),
		);
	}
}
