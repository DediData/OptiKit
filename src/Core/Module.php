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
	 * Name of the add-on that registered the module ('' for free modules of the core).
	 *
	 * @return string
	 */
	public function addon(): string {
		return isset( $this->meta['addon'] ) ? (string) $this->meta['addon'] : '';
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
	 * The plain value of a `secret` setting (R144): decrypted, '' when empty
	 * or unreadable (the site's keys changed; the owner types it again).
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	protected function secret( string $key ): string {
		$stored = $this->setting( $key );
		if ( ! is_string( $stored ) || '' === $stored ) {
			return '';
		}
		$plain = \Optikit\Payments\Secrets::decrypt( $stored );
		return null === $plain ? '' : $plain;
	}

	/**
	 * Enqueues a stylesheet of this module (ADR-0019). Call it from boot(): the
	 * module only boots when it is on and its context matches, so the file is
	 * only loaded then, and only on the screens in `where`.
	 *
	 * @param string               $handle Handle suffix; the WordPress handle is `optikit-<module id>-<handle>`.
	 * @param string               $path   Path relative to the module directory, e.g. `assets/style.css`; the `.min.css` next to it is used unless SCRIPT_DEBUG.
	 * @param array<string, mixed> $args   where (list of frontend|admin|login, default frontend), deps, when (callable returning bool; receives the admin page hook on admin screens), media.
	 * @return void
	 */
	protected function enqueue_style( string $handle, string $path, array $args = array() ): void {
		$this->enqueue_asset( 'style', $handle, $path, $args );
	}

	/**
	 * Enqueues a script of this module (ADR-0019); see enqueue_style().
	 *
	 * @param string               $handle Handle suffix.
	 * @param string               $path   Path relative to the module directory, e.g. `assets/app.js`.
	 * @param array<string, mixed> $args   where, deps, when, in_footer (default true), strategy (defer|async), data (array exposed as window[ data_name ]), data_name.
	 * @return void
	 */
	protected function enqueue_script( string $handle, string $path, array $args = array() ): void {
		$this->enqueue_asset( 'script', $handle, $path, $args );
	}

	/**
	 * Registers the enqueue callback on the hooks of the requested screens.
	 *
	 * @param string               $kind   style | script.
	 * @param string               $handle Handle suffix.
	 * @param string               $path   Relative path.
	 * @param array<string, mixed> $args   Options.
	 * @return void
	 */
	private function enqueue_asset( string $kind, string $handle, string $path, array $args ): void {
		$path = ltrim( wp_normalize_path( $path ), '/' );
		if ( 1 !== preg_match( '/^[a-z0-9_-]+$/', $handle ) || '' === $path || false !== strpos( $path, '..' ) || 1 !== preg_match( '/\.(css|js)$/', $path ) ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'OptiKit module "%1$s": invalid asset handle or path "%2$s".', $this->id(), $path ) ), '1.3.0' );
			return;
		}
		$hooks = array(
			'frontend' => 'wp_enqueue_scripts',
			'admin'    => 'admin_enqueue_scripts',
			'login'    => 'login_enqueue_scripts',
		);
		$where = isset( $args['where'] ) ? (array) $args['where'] : array( 'frontend' );
		foreach ( array_intersect_key( $hooks, array_flip( $where ) ) as $hook ) {
			add_action(
				$hook,
				function ( $hook_suffix = '' ) use ( $kind, $handle, $path, $args ): void {
					if ( isset( $args['when'] ) && is_callable( $args['when'] ) && ! call_user_func( $args['when'], is_string( $hook_suffix ) ? $hook_suffix : '' ) ) {
						return;
					}
					$this->do_enqueue( $kind, $handle, $path, $args );
				}
			);
		}
	}

	/**
	 * Enqueues the file now.
	 *
	 * @param string               $kind   style | script.
	 * @param string               $handle Handle suffix.
	 * @param string               $path   Relative path.
	 * @param array<string, mixed> $args   Options.
	 * @return void
	 */
	private function do_enqueue( string $kind, string $handle, string $path, array $args ): void {
		$dir       = trailingslashit( dirname( (string) $this->meta['file'] ) );
		$extension = 'style' === $kind ? 'css' : 'js';
		$minified  = preg_replace( '/\.' . $extension . '$/', '.min.' . $extension, $path );
		if ( ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) && is_string( $minified ) && is_readable( $dir . $minified ) ) {
			$path = $minified;
		}
		$url  = plugins_url( $path, $dir . 'module.php' );
		$name = 'optikit-' . $this->id() . '-' . $handle;
		$deps = array();
		foreach ( isset( $args['deps'] ) ? (array) $args['deps'] : array() as $dep ) {
			if ( is_string( $dep ) && '' !== $dep ) {
				$deps[] = $dep;
			}
		}
		$version = '' !== (string) $this->meta['version'] ? (string) $this->meta['version'] : OPTIKIT_VERSION;
		if ( 'style' === $kind ) {
			wp_enqueue_style( $name, $url, $deps, $version, isset( $args['media'] ) ? (string) $args['media'] : 'all' );
			return;
		}
		$options = array( 'in_footer' => ! isset( $args['in_footer'] ) || (bool) $args['in_footer'] );
		if ( isset( $args['strategy'] ) && in_array( $args['strategy'], array( 'defer', 'async' ), true ) ) {
			$options['strategy'] = $args['strategy'];
		}
		wp_enqueue_script( $name, $url, $deps, $version, $options );
		$data_name = isset( $args['data_name'] ) ? (string) $args['data_name'] : '';
		if ( isset( $args['data'] ) && is_array( $args['data'] ) && 1 === preg_match( '/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $data_name ) ) {
			wp_add_inline_script( $name, 'window.' . $data_name . ' = ' . wp_json_encode( $args['data'] ) . ';', 'before' );
		}
	}

	/**
	 * Translated labels from metadata. Labels are a callable so that metadata
	 * can be read on plugins_loaded without loading translations early.
	 *
	 * Keys (Module API v2, ADR-0018): name, description, settings (field key
	 * => label; `list.sub` for a row field of a list), choices (field key =>
	 * value => label), help (field key => help text), placeholders (field key
	 * => placeholder), sections (section id => title).
	 *
	 * @param array<string, mixed> $meta Module metadata.
	 * @return array{name: string, description: string, settings: array<string, string>, choices: array<string, array<string, string>>, help: array<string, string>, placeholders: array<string, string>, sections: array<string, string>}
	 */
	public static function labels( array $meta ): array {
		$labels = array();
		if ( isset( $meta['labels'] ) && is_callable( $meta['labels'] ) ) {
			$labels = (array) call_user_func( $meta['labels'] );
		}
		$id = isset( $meta['id'] ) ? (string) $meta['id'] : '';
		return array(
			'name'         => isset( $labels['name'] ) ? (string) $labels['name'] : $id,
			'description'  => isset( $labels['description'] ) ? (string) $labels['description'] : '',
			'settings'     => self::strings( isset( $labels['settings'] ) ? $labels['settings'] : array() ),
			'choices'      => isset( $labels['choices'] ) && is_array( $labels['choices'] ) ? $labels['choices'] : array(),
			'help'         => self::strings( isset( $labels['help'] ) ? $labels['help'] : array() ),
			'placeholders' => self::strings( isset( $labels['placeholders'] ) ? $labels['placeholders'] : array() ),
			'sections'     => self::strings( isset( $labels['sections'] ) ? $labels['sections'] : array() ),
		);
	}

	/**
	 * String values of a map with string keys.
	 *
	 * @param mixed $raw Raw map.
	 * @return array<string, string>
	 */
	private static function strings( $raw ): array {
		$out = array();
		foreach ( is_array( $raw ) ? $raw : array() as $key => $value ) {
			if ( is_string( $key ) && is_scalar( $value ) ) {
				$out[ $key ] = (string) $value;
			}
		}
		return $out;
	}
}
