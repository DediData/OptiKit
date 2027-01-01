<?php
/**
 * Settings storage: one autoloaded option for the whole plugin.
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes the `optikit_settings` option.
 *
 * Structure:
 * - version: int, settings structure version.
 * - enabled: list<string>, enabled module ids.
 * - modules: array<string, array<string, mixed>>, per-module settings.
 * - faults:  array<string, array{message, time, file, line, first, count, disabled}>, module errors;
 *            `disabled` true once the fail-safe turned the module off (ADR-0013).
 * - general: array{keep_data: bool, show_all: bool}, plugin-wide options (keep data on
 *            uninstall, ADR-0014; show all items whatever their language, country or
 *            currency, ADR-0044; stored as `all_languages` before 1.13.0, ADR-0021).
 */
final class Settings {

	const OPTION = 'optikit_settings';

	const VERSION = 1;

	/**
	 * Plugin-wide boolean options (`general`), all default false.
	 */
	const GENERAL_KEYS = array( 'keep_data', 'show_all' );

	/**
	 * Former names of plugin-wide options (ADR-0044): read and written as the new key.
	 */
	const GENERAL_ALIASES = array( 'all_languages' => 'show_all' );

	/**
	 * Option holding the short write lock (not autoloaded).
	 */
	const LOCK_OPTION = 'optikit_lock';

	/**
	 * Seconds after which a held lock counts as stale and is taken over.
	 */
	const LOCK_TTL = 15;

	/**
	 * Seconds a write waits for the lock before it gives up.
	 */
	const LOCK_WAIT = 5;

	/**
	 * Field types a module settings schema may use (see Fields, ADR-0018).
	 */
	const FIELD_TYPES = Fields::TYPES;

	/**
	 * Current settings.
	 *
	 * @var array{version: int, enabled: array<int, string>, modules: array<string, array<string, mixed>>, faults: array<string, array{message: string, time: int, file: string, line: int, first: int, count: int, disabled: bool}>, general: array{keep_data: bool, show_all: bool}, features: array<string, bool>}
	 */
	private $data;

	/**
	 * Whether the option exists in the database.
	 *
	 * @var bool
	 */
	private $exists;

	/**
	 * Loads the option.
	 */
	public function __construct() {
		$this->load( false );
	}

	/**
	 * Re-reads the option from the database (bypassing the object cache), for
	 * example after another code path created or changed it in this request.
	 *
	 * @return void
	 */
	public function reload(): void {
		$this->load( true );
	}

	/**
	 * Whether the option is stored yet.
	 *
	 * @return bool
	 */
	public function exists(): bool {
		return $this->exists;
	}

	/**
	 * Enabled module ids.
	 *
	 * @return array<int, string>
	 */
	public function enabled_ids(): array {
		return $this->data['enabled'];
	}

	/**
	 * Whether a module is enabled.
	 *
	 * @param string $id Module id.
	 * @return bool
	 */
	public function is_enabled( string $id ): bool {
		return in_array( $id, $this->data['enabled'], true );
	}

	/**
	 * Whether a Feature is enabled (ADR-0033, ADR-0040).
	 *
	 * @param string $id Feature id.
	 * @return bool
	 */
	public function feature_enabled( string $id ): bool {
		return ! empty( $this->data['features'][ $id ] );
	}

	/**
	 * Enabled Feature ids.
	 *
	 * @return array<int, string>
	 */
	public function enabled_features(): array {
		return array_keys( $this->data['features'] );
	}

	/**
	 * Turns one Feature on or off (only this id changes in the stored option).
	 *
	 * @param string $id      Feature id.
	 * @param bool   $enabled New state.
	 * @return bool Whether the stored state now matches.
	 */
	public function set_feature_enabled( string $id, bool $enabled ): bool {
		$id = sanitize_key( $id );
		return $this->mutate(
			static function ( array $data ) use ( $id, $enabled ): array {
				if ( $enabled ) {
					$data['features'][ $id ] = true;
				} else {
					unset( $data['features'][ $id ] );
				}
				return $data;
			}
		);
	}

	/**
	 * Turns one module on or off. Only this id changes in the stored option,
	 * so concurrent changes to other modules are kept (see mutate()).
	 *
	 * @param string $id      Module id.
	 * @param bool   $enabled New state.
	 * @return bool Whether the stored state now matches.
	 */
	public function set_enabled( string $id, bool $enabled ): bool {
		$id = sanitize_key( $id );
		return $this->mutate(
			static function ( array $data ) use ( $id, $enabled ): array {
				if ( $enabled ) {
					$data['enabled'][] = $id;
					unset( $data['faults'][ $id ] );
				} else {
					$data['enabled'] = array_diff( $data['enabled'], array( $id ) );
				}
				$data['enabled'] = array_values( array_unique( $data['enabled'] ) );
				return $data;
			}
		);
	}

	/**
	 * A module's settings: stored values validated against its schema, defaults for the rest.
	 *
	 * @param string                              $id     Module id.
	 * @param array<string, array<string, mixed>> $schema Module settings schema.
	 * @return array<string, mixed>
	 */
	public function module_settings( string $id, array $schema ): array {
		return self::values_for( isset( $this->data['modules'][ $id ] ) ? $this->data['modules'][ $id ] : array(), $schema );
	}

	/**
	 * Validates and saves a module's settings. Unknown keys are dropped; keys
	 * missing from the input keep their stored value. Only this module's
	 * entry changes in the stored option.
	 *
	 * @param string                              $id     Module id.
	 * @param array<string, array<string, mixed>> $schema Module settings schema.
	 * @param array<string, mixed>                $input  Raw input.
	 * @return array<string, mixed> The saved settings.
	 */
	public function update_module_settings( string $id, array $schema, array $input ): array {
		$id = sanitize_key( $id );
		$this->mutate(
			static function ( array $data ) use ( $id, $schema, $input ): array {
				$values = self::values_for( isset( $data['modules'][ $id ] ) ? $data['modules'][ $id ] : array(), $schema );
				foreach ( $schema as $key => $field ) {
					if ( array_key_exists( $key, $input ) ) {
						$values[ $key ] = self::input_value( $input[ $key ], $field, $values[ $key ] );
					}
				}
				$data['modules'][ $id ] = $values;
				return $data;
			}
		);
		return $this->module_settings( $id, $schema );
	}

	/**
	 * The settings a module would have after applying `$input` to its stored
	 * values (sanitized, nothing saved), for validation before a save.
	 *
	 * @param string                              $id     Module id.
	 * @param array<string, array<string, mixed>> $schema Module settings schema.
	 * @param array<string, mixed>                $input  Raw input.
	 * @return array<string, mixed>
	 */
	public function candidate_settings( string $id, array $schema, array $input ): array {
		$values = $this->module_settings( $id, $schema );
		foreach ( $schema as $key => $field ) {
			if ( array_key_exists( $key, $input ) ) {
				$values[ $key ] = self::input_value( $input[ $key ], $field, $values[ $key ] );
			}
		}
		return $values;
	}

	/**
	 * The value to store for one field from raw input. A `secret` field
	 * (R144) keeps its stored value when the input is empty (the form never
	 * receives it back), is cleared by `false`, and stores anything else
	 * encrypted (Payments\Secrets, ADR-0054).
	 *
	 * @param mixed                $input  Raw input.
	 * @param array<string, mixed> $field  Schema field.
	 * @param mixed                $stored Stored value.
	 * @return mixed
	 */
	private static function input_value( $input, array $field, $stored ) {
		if ( ! isset( $field['type'] ) || 'secret' !== $field['type'] ) {
			return self::sanitize_value( $input, $field );
		}
		if ( false === $input ) {
			return '';
		}
		$plain = self::sanitize_value( $input, $field );
		if ( '' === $plain ) {
			return $stored;
		}
		return \Optikit\Payments\Secrets::is_encrypted( (string) $plain ) ? $stored : \Optikit\Payments\Secrets::encrypt( (string) $plain );
	}

	/**
	 * Forgets everything stored for a module (enabled state, settings, fault).
	 * For the uninstall routine of the plugin that ships the module; settings
	 * of modules whose add-on is only inactive must be kept.
	 *
	 * @param string $id Module id.
	 * @return bool
	 */
	public function forget_module( string $id ): bool {
		$id = sanitize_key( $id );
		return $this->mutate(
			static function ( array $data ) use ( $id ): array {
				$data['enabled'] = array_values( array_diff( $data['enabled'], array( $id ) ) );
				unset( $data['modules'][ $id ], $data['faults'][ $id ] );
				return $data;
			}
		);
	}

	/**
	 * Records an error in a module and disables it at once.
	 *
	 * @param string $id      Module id.
	 * @param string $message Error message (stored as plain text, trimmed).
	 * @return void
	 */
	public function record_fault( string $id, string $message ): void {
		$this->record_failure( $id, $message, '', 0, 1, 0 );
	}

	/**
	 * Records an error in a module; disables the module once `$threshold`
	 * errors happened within `$window` seconds (ADR-0013).
	 *
	 * @param string $id        Module id.
	 * @param string $message   Error message (plain text, trimmed).
	 * @param string $file      File the error happened in (stored relative to wp-content when possible).
	 * @param int    $line      Line.
	 * @param int    $threshold Errors needed to disable (1 = at once).
	 * @param int    $window    Seconds in which the errors must happen.
	 * @return bool Whether the module is now disabled.
	 */
	public function record_failure( string $id, string $message, string $file, int $line, int $threshold, int $window ): bool {
		$id       = sanitize_key( $id );
		$now      = time();
		$disabled = false;
		$this->mutate(
			static function ( array $data ) use ( $id, $message, $file, $line, $threshold, $window, $now, &$disabled ): array {
				$previous = isset( $data['faults'][ $id ] ) ? $data['faults'][ $id ] : null;
				$count    = 1;
				$first    = $now;
				if ( null !== $previous && ! $previous['disabled'] && $now - $previous['first'] <= $window ) {
					$count = $previous['count'] + 1;
					$first = $previous['first'];
				}
				$disabled = $count >= max( 1, $threshold );
				if ( $disabled ) {
					$data['enabled'] = array_values( array_diff( $data['enabled'], array( $id ) ) );
				}
				$data['faults'][ $id ] = array(
					'message'  => self::trim_text( sanitize_text_field( $message ), 300 ),
					'time'     => $now,
					'file'     => self::trim_text( self::short_path( $file ), 300 ),
					'line'     => max( 0, $line ),
					'first'    => $first,
					'count'    => $count,
					'disabled' => $disabled,
				);
				return $data;
			}
		);
		return $disabled;
	}

	/**
	 * Modules the fail-safe turned off (faults with `disabled` true).
	 *
	 * @return array<string, array{message: string, time: int, file: string, line: int, first: int, count: int, disabled: bool}>
	 */
	public function disabled_faults(): array {
		return array_filter(
			$this->data['faults'],
			static function ( array $fault ): bool {
				return $fault['disabled'];
			}
		);
	}

	/**
	 * Every recorded module error, also first strikes that did not disable the module yet.
	 *
	 * @return array<string, array{message: string, time: int, file: string, line: int, first: int, count: int, disabled: bool}>
	 */
	public function faults(): array {
		return $this->data['faults'];
	}

	/**
	 * Forgets every fault.
	 *
	 * @return bool
	 */
	public function clear_faults(): bool {
		return $this->mutate(
			static function ( array $data ): array {
				$data['faults'] = array();
				return $data;
			}
		);
	}

	/**
	 * A plugin-wide option.
	 *
	 * @param string $key Option key (keep_data, show_all; all_languages is an alias of show_all).
	 * @return mixed Null when unknown.
	 */
	public function general( string $key ) {
		$key = isset( self::GENERAL_ALIASES[ $key ] ) ? self::GENERAL_ALIASES[ $key ] : $key;
		return array_key_exists( $key, $this->data['general'] ) ? $this->data['general'][ $key ] : null;
	}

	/**
	 * Changes a plugin-wide option.
	 *
	 * @param string $key   Option key (keep_data, show_all; all_languages is an alias of show_all).
	 * @param mixed  $value New value.
	 * @return bool
	 */
	public function set_general( string $key, $value ): bool {
		$key = isset( self::GENERAL_ALIASES[ $key ] ) ? self::GENERAL_ALIASES[ $key ] : $key;
		if ( ! in_array( $key, self::GENERAL_KEYS, true ) ) {
			return false;
		}
		$value = (bool) $value;
		return $this->mutate(
			static function ( array $data ) use ( $key, $value ): array {
				$data['general'][ $key ] = $value;
				return $data;
			}
		);
	}

	/**
	 * Raw stored settings of every module (also of modules not registered now), for export.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function all_module_settings(): array {
		return $this->data['modules'];
	}

	/**
	 * Applies an import: enabled states and settings of the given modules only
	 * (validated by the caller). Other modules are left untouched.
	 *
	 * @param array<string, bool>                 $states  Module id => enabled.
	 * @param array<string, array<string, mixed>> $modules Module id => validated settings.
	 * @param array<string, mixed>                $general Plugin-wide options (keep_data, show_all).
	 * @return bool
	 */
	public function apply_import( array $states, array $modules, array $general ): bool {
		return $this->mutate(
			static function ( array $data ) use ( $states, $modules, $general ): array {
				foreach ( $states as $id => $enabled ) {
					$data['enabled'] = array_diff( $data['enabled'], array( $id ) );
					if ( $enabled ) {
						$data['enabled'][] = $id;
						unset( $data['faults'][ $id ] );
					}
				}
				$data['enabled'] = array_values( array_unique( $data['enabled'] ) );
				foreach ( $modules as $id => $values ) {
					$data['modules'][ $id ] = $values;
				}
				foreach ( self::GENERAL_KEYS as $key ) {
					if ( array_key_exists( $key, $general ) ) {
						$data['general'][ $key ] = (bool) $general[ $key ];
					}
				}
				return $data;
			}
		);
	}

	/**
	 * Forgets a fault (the admin dismissed its notice).
	 *
	 * @param string $id Module id.
	 * @return bool
	 */
	public function clear_fault( string $id ): bool {
		return $this->mutate(
			static function ( array $data ) use ( $id ): array {
				unset( $data['faults'][ $id ] );
				return $data;
			}
		);
	}

	/**
	 * Stores the current in-memory settings as a whole. Creates the option when
	 * it is missing (activation). Changes of single values must use the delta
	 * methods above, which never overwrite concurrent changes.
	 *
	 * @return bool Whether the stored value matches the current settings.
	 */
	public function save(): bool {
		$data = $this->data;
		return $this->mutate(
			static function () use ( $data ): array {
				return $data;
			}
		);
	}

	/**
	 * The single write path (ADR-0008): under a short lock, re-reads the
	 * option from the database, applies one change (a delta) to that fresh
	 * copy and stores it. Two requests that change different modules at the
	 * same time therefore both keep their change. The in-memory copy follows
	 * what was stored.
	 *
	 * @param callable $change Receives the fresh normalized settings and returns the changed settings.
	 * @return bool Whether the stored value matches the changed settings.
	 */
	private function mutate( callable $change ): bool {
		$token = self::lock();
		if ( null === $token ) {
			return false;
		}
		try {
			self::flush_cache();
			$raw     = get_option( self::OPTION, false );
			$exists  = false !== $raw;
			$current = self::normalize( $raw );
			$changed = self::normalize( call_user_func( $change, $current ) );
			if ( $exists && $changed === $current ) {
				$stored = true;
			} elseif ( ! $exists ) {
				$stored = add_option( self::OPTION, $changed, '', true );
			} else {
				$stored = update_option( self::OPTION, $changed, true );
			}
			if ( ! $stored ) {
				// update_option() also returns false when the value did not change.
				self::flush_cache();
				$stored = get_option( self::OPTION, false ) === $changed;
			}
			$this->data   = $stored ? $changed : $current;
			$this->exists = $stored || $exists;
			return $stored;
		} finally {
			self::unlock( $token );
		}
	}

	/**
	 * Takes the settings write lock: an `optikit_lock` row inserted with
	 * INSERT IGNORE (atomic; add_option() is not, it updates an existing row).
	 * A lock older than LOCK_TTL seconds is stale and taken over.
	 *
	 * @return string|null Lock token, or null when the lock could not be taken in time.
	 */
	private static function lock(): ?string {
		global $wpdb;
		$token    = time() . ':' . bin2hex( random_bytes( 8 ) );
		$deadline = microtime( true ) + self::LOCK_WAIT;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic lock row; must not be cached.
			$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", self::LOCK_OPTION, $token ) );
			if ( 1 === $inserted ) {
				return $token;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Lock row; must not be cached.
			$held = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::LOCK_OPTION ) );
			if ( is_string( $held ) && (int) $held < time() - self::LOCK_TTL ) {
				// Stale lock (a request died while holding it): take it over.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Lock row; must not be cached.
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::LOCK_OPTION, $held ) );
				continue;
			}
			usleep( 25000 );
		} while ( microtime( true ) < $deadline );
		return null;
	}

	/**
	 * Releases the lock if this request still holds it.
	 *
	 * @param string $token Lock token from lock().
	 * @return void
	 */
	private static function unlock( string $token ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Lock row; must not be cached.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::LOCK_OPTION, $token ) );
	}

	/**
	 * Drops cached copies of the option so the next get_option() reads the database.
	 *
	 * @return void
	 */
	private static function flush_cache(): void {
		wp_cache_delete( self::OPTION, 'options' );
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}

	/**
	 * Reads the option into memory.
	 *
	 * @param bool $fresh Bypass the object cache.
	 * @return void
	 */
	private function load( bool $fresh ): void {
		if ( $fresh ) {
			self::flush_cache();
		}
		$raw          = get_option( self::OPTION, false );
		$this->exists = false !== $raw;
		$this->data   = self::normalize( $raw );
	}

	/**
	 * Stored values validated against a schema, defaults for missing keys.
	 *
	 * @param array<string, mixed>                $stored Stored values.
	 * @param array<string, array<string, mixed>> $schema Schema.
	 * @return array<string, mixed>
	 */
	private static function values_for( array $stored, array $schema ): array {
		$values = array();
		foreach ( $schema as $key => $field ) {
			$values[ $key ] = array_key_exists( $key, $stored )
				? self::sanitize_value( $stored[ $key ], $field )
				: self::default_value( $field );
		}
		return $values;
	}

	/**
	 * Validates one value against a schema field (Fields::sanitize()).
	 *
	 * @param mixed                $value Raw value.
	 * @param array<string, mixed> $field Schema field.
	 * @return mixed
	 */
	public static function sanitize_value( $value, array $field ) {
		return Fields::sanitize( $value, $field );
	}

	/**
	 * A schema field's default value (Fields::default_value()).
	 *
	 * @param array<string, mixed> $field Schema field.
	 * @return mixed
	 */
	public static function default_value( array $field ) {
		return Fields::default_value( $field );
	}

	/**
	 * Brings a stored value into the expected structure.
	 *
	 * @param mixed $raw Stored option value.
	 * @return array{version: int, enabled: array<int, string>, modules: array<string, array<string, mixed>>, faults: array<string, array{message: string, time: int, file: string, line: int, first: int, count: int, disabled: bool}>, general: array{keep_data: bool, show_all: bool}, features: array<string, bool>}
	 */
	private static function normalize( $raw ): array {
		$raw  = is_array( $raw ) ? $raw : array();
		$data = array(
			'version'  => self::VERSION,
			'enabled'  => array(),
			'modules'  => array(),
			'faults'   => array(),
			'general'  => array(
				'keep_data' => false,
				'show_all'  => false,
			),
			'features' => array(),
		);
		if ( isset( $raw['enabled'] ) && is_array( $raw['enabled'] ) ) {
			foreach ( $raw['enabled'] as $id ) {
				if ( is_string( $id ) && '' !== $id ) {
					$data['enabled'][] = sanitize_key( $id );
				}
			}
			$data['enabled'] = array_values( array_unique( $data['enabled'] ) );
		}
		if ( isset( $raw['modules'] ) && is_array( $raw['modules'] ) ) {
			foreach ( $raw['modules'] as $id => $values ) {
				if ( is_string( $id ) && is_array( $values ) ) {
					$data['modules'][ $id ] = $values;
				}
			}
		}
		if ( isset( $raw['faults'] ) && is_array( $raw['faults'] ) ) {
			foreach ( $raw['faults'] as $id => $fault ) {
				if ( is_string( $id ) && is_array( $fault ) ) {
					$time                  = isset( $fault['time'] ) ? (int) $fault['time'] : 0;
					$data['faults'][ $id ] = array(
						'message'  => isset( $fault['message'] ) ? (string) $fault['message'] : '',
						'time'     => $time,
						'file'     => isset( $fault['file'] ) ? (string) $fault['file'] : '',
						'line'     => isset( $fault['line'] ) ? (int) $fault['line'] : 0,
						'first'    => isset( $fault['first'] ) ? (int) $fault['first'] : $time,
						'count'    => isset( $fault['count'] ) ? max( 1, (int) $fault['count'] ) : 1,
						// Faults stored before 1.2.0 always meant "turned off".
						'disabled' => isset( $fault['disabled'] ) ? (bool) $fault['disabled'] : true,
					);
				}
			}
		}
		if ( isset( $raw['features'] ) && is_array( $raw['features'] ) ) {
			foreach ( $raw['features'] as $id => $on ) {
				if ( is_string( $id ) && '' !== $id && true === (bool) $on ) {
					$data['features'][ sanitize_key( $id ) ] = true;
				}
			}
		}
		if ( isset( $raw['general'] ) && is_array( $raw['general'] ) ) {
			foreach ( self::GENERAL_ALIASES as $old => $new ) {
				// Stored before 1.13.0 (ADR-0044): the old value moves to the new key.
				if ( isset( $raw['general'][ $old ] ) && ! isset( $raw['general'][ $new ] ) ) {
					$raw['general'][ $new ] = $raw['general'][ $old ];
				}
			}
			foreach ( self::GENERAL_KEYS as $key ) {
				if ( isset( $raw['general'][ $key ] ) ) {
					$data['general'][ $key ] = (bool) $raw['general'][ $key ];
				}
			}
		}
		return $data;
	}

	/**
	 * A file path relative to wp-content (or ABSPATH) for display; full path otherwise.
	 *
	 * @param string $file Path.
	 * @return string
	 */
	private static function short_path( string $file ): string {
		$file = wp_normalize_path( $file );
		foreach ( array( WP_CONTENT_DIR, ABSPATH ) as $base ) {
			$base = trailingslashit( wp_normalize_path( $base ) );
			if ( '' !== $file && 0 === strpos( $file, $base ) ) {
				return substr( $file, strlen( $base ) );
			}
		}
		return $file;
	}

	/**
	 * Cuts text to a maximum length (multibyte safe when mbstring exists).
	 *
	 * @param string $text Text.
	 * @param int    $max  Maximum characters.
	 * @return string
	 */
	private static function trim_text( string $text, int $max ): string {
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, $max );
		}
		return substr( $text, 0, $max );
	}
}
