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
 * - faults:  array<string, array{message: string, time: int}>, modules auto-disabled after an error.
 */
final class Settings {

	const OPTION = 'optikit_settings';

	const VERSION = 1;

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
	 * Field types a module settings schema may use.
	 */
	const FIELD_TYPES = array( 'bool', 'int', 'string', 'enum' );

	/**
	 * Current settings.
	 *
	 * @var array{version: int, enabled: array<int, string>, modules: array<string, array<string, mixed>>, faults: array<string, array{message: string, time: int}>}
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
						$values[ $key ] = self::sanitize_value( $input[ $key ], $field );
					}
				}
				$data['modules'][ $id ] = $values;
				return $data;
			}
		);
		return $this->module_settings( $id, $schema );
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
	 * Records an error in a module and disables it.
	 *
	 * @param string $id      Module id.
	 * @param string $message Error message (stored as plain text, trimmed).
	 * @return void
	 */
	public function record_fault( string $id, string $message ): void {
		$id    = sanitize_key( $id );
		$fault = array(
			'message' => self::trim_text( sanitize_text_field( $message ), 300 ),
			'time'    => time(),
		);
		$this->mutate(
			static function ( array $data ) use ( $id, $fault ): array {
				$data['enabled']       = array_values( array_diff( $data['enabled'], array( $id ) ) );
				$data['faults'][ $id ] = $fault;
				return $data;
			}
		);
	}

	/**
	 * Modules auto-disabled after an error.
	 *
	 * @return array<string, array{message: string, time: int}>
	 */
	public function faults(): array {
		return $this->data['faults'];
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
	 * Validates one value against a schema field.
	 *
	 * @param mixed                $value Raw value.
	 * @param array<string, mixed> $field Schema field.
	 * @return mixed
	 */
	public static function sanitize_value( $value, array $field ) {
		$type = isset( $field['type'] ) ? $field['type'] : 'string';
		switch ( $type ) {
			case 'bool':
				return is_bool( $value ) ? $value : rest_sanitize_boolean( is_scalar( $value ) ? (string) $value : '' );
			case 'int':
				$number = is_numeric( $value ) ? (int) $value : (int) self::default_value( $field );
				if ( isset( $field['min'] ) ) {
					$number = max( (int) $field['min'], $number );
				}
				if ( isset( $field['max'] ) ) {
					$number = min( (int) $field['max'], $number );
				}
				return $number;
			case 'enum':
				$choices = isset( $field['choices'] ) && is_array( $field['choices'] ) ? array_map( 'strval', $field['choices'] ) : array();
				$value   = is_scalar( $value ) ? (string) $value : '';
				return in_array( $value, $choices, true ) ? $value : self::default_value( $field );
			default:
				$format = isset( $field['format'] ) ? (string) $field['format'] : '';
				$value  = is_scalar( $value ) ? trim( (string) $value ) : '';
				if ( 'email' === $format ) {
					return sanitize_email( $value );
				}
				if ( 'url' === $format ) {
					return esc_url_raw( $value, array( 'http', 'https' ) );
				}
				$max = isset( $field['max_length'] ) ? (int) $field['max_length'] : 200;
				return self::trim_text( sanitize_text_field( $value ), $max );
		}
	}

	/**
	 * A schema field's default value.
	 *
	 * @param array<string, mixed> $field Schema field.
	 * @return mixed
	 */
	public static function default_value( array $field ) {
		if ( array_key_exists( 'default', $field ) ) {
			return $field['default'];
		}
		$type = isset( $field['type'] ) ? $field['type'] : 'string';
		switch ( $type ) {
			case 'bool':
				return false;
			case 'int':
				return isset( $field['min'] ) ? (int) $field['min'] : 0;
			case 'enum':
				return isset( $field['choices'][0] ) ? (string) $field['choices'][0] : '';
			default:
				return '';
		}
	}

	/**
	 * Brings a stored value into the expected structure.
	 *
	 * @param mixed $raw Stored option value.
	 * @return array{version: int, enabled: array<int, string>, modules: array<string, array<string, mixed>>, faults: array<string, array{message: string, time: int}>}
	 */
	private static function normalize( $raw ): array {
		$raw  = is_array( $raw ) ? $raw : array();
		$data = array(
			'version' => self::VERSION,
			'enabled' => array(),
			'modules' => array(),
			'faults'  => array(),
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
					$data['faults'][ $id ] = array(
						'message' => isset( $fault['message'] ) ? (string) $fault['message'] : '',
						'time'    => isset( $fault['time'] ) ? (int) $fault['time'] : 0,
					);
				}
			}
		}
		return $data;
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
