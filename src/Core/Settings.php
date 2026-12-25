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
		$raw          = get_option( self::OPTION, false );
		$this->exists = false !== $raw;
		$this->data   = self::normalize( $raw );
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
	 * Turns a module on or off and saves.
	 *
	 * @param string $id      Module id.
	 * @param bool   $enabled New state.
	 * @return bool Whether the stored state now matches.
	 */
	public function set_enabled( string $id, bool $enabled ): bool {
		$id      = sanitize_key( $id );
		$current = $this->data['enabled'];
		if ( $enabled ) {
			$current[] = $id;
			unset( $this->data['faults'][ $id ] );
		} else {
			$current = array_diff( $current, array( $id ) );
		}
		$this->data['enabled'] = array_values( array_unique( $current ) );
		return $this->save();
	}

	/**
	 * A module's settings: stored values validated against its schema, defaults for the rest.
	 *
	 * @param string                              $id     Module id.
	 * @param array<string, array<string, mixed>> $schema Module settings schema.
	 * @return array<string, mixed>
	 */
	public function module_settings( string $id, array $schema ): array {
		$stored = isset( $this->data['modules'][ $id ] ) ? $this->data['modules'][ $id ] : array();
		$values = array();
		foreach ( $schema as $key => $field ) {
			$values[ $key ] = array_key_exists( $key, $stored )
				? self::sanitize_value( $stored[ $key ], $field )
				: self::default_value( $field );
		}
		return $values;
	}

	/**
	 * Validates and saves a module's settings. Unknown keys are dropped; keys
	 * missing from the input keep their stored value.
	 *
	 * @param string                              $id     Module id.
	 * @param array<string, array<string, mixed>> $schema Module settings schema.
	 * @param array<string, mixed>                $input  Raw input.
	 * @return array<string, mixed> The saved settings.
	 */
	public function update_module_settings( string $id, array $schema, array $input ): array {
		$values = $this->module_settings( $id, $schema );
		foreach ( $schema as $key => $field ) {
			if ( array_key_exists( $key, $input ) ) {
				$values[ $key ] = self::sanitize_value( $input[ $key ], $field );
			}
		}
		$this->data['modules'][ sanitize_key( $id ) ] = $values;
		$this->save();
		return $values;
	}

	/**
	 * Records an error in a module and disables it.
	 *
	 * @param string $id      Module id.
	 * @param string $message Error message (stored as plain text, trimmed).
	 * @return void
	 */
	public function record_fault( string $id, string $message ): void {
		$id                          = sanitize_key( $id );
		$this->data['enabled']       = array_values( array_diff( $this->data['enabled'], array( $id ) ) );
		$this->data['faults'][ $id ] = array(
			'message' => self::trim_text( sanitize_text_field( $message ), 300 ),
			'time'    => time(),
		);
		$this->save();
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
		if ( ! isset( $this->data['faults'][ $id ] ) ) {
			return true;
		}
		unset( $this->data['faults'][ $id ] );
		return $this->save();
	}

	/**
	 * Saves the option (autoloaded: it is read on every request).
	 *
	 * @return bool Whether the stored value matches the current settings.
	 */
	public function save(): bool {
		if ( ! $this->exists ) {
			$this->exists = add_option( self::OPTION, $this->data, '', true );
			return $this->exists;
		}
		if ( get_option( self::OPTION ) === $this->data ) {
			return true;
		}
		return update_option( self::OPTION, $this->data, true );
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
