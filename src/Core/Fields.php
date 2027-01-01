<?php
/**
 * Module settings fields (Module API v2, ADR-0018): schema normalizing,
 * sanitizing, defaults, conditional visibility and validation.
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pure functions over a module's settings schema.
 *
 * A field is an array with `type` and type-specific keys, plus the optional
 * common keys `section` (section id), `show_if` (field key => expected value
 * or list of values; all must match) and `validate` (callable
 * `( $value, array $values ): true|string|\WP_Error`). Translated texts
 * (labels, help, placeholders, section titles) come from the module's
 * `labels` callable, never from the schema.
 */
final class Fields {

	/**
	 * Every field type.
	 */
	const TYPES = array( 'bool', 'int', 'string', 'enum', 'select', 'textarea', 'multiselect', 'list', 'color', 'url', 'email', 'secret', 'map' );

	/**
	 * Most entries of a `map` field (ADR-0061).
	 */
	const MAX_MAP = 200;

	/**
	 * Types allowed inside a `list` row.
	 */
	const SIMPLE_TYPES = array( 'bool', 'int', 'string', 'enum', 'select', 'textarea', 'color', 'url', 'email' );

	/**
	 * Default maximum rows of a `list` field.
	 */
	const MAX_ITEMS = 50;

	/**
	 * Keeps the valid fields of a raw schema and normalizes them.
	 *
	 * @param mixed $raw    Raw schema (key => field).
	 * @param bool  $nested Whether this is the row schema of a `list` field (simple types only, no sections or conditions).
	 * @return array<string, array<string, mixed>>
	 */
	public static function normalize_schema( $raw, bool $nested = false ): array {
		$schema = array();
		foreach ( is_array( $raw ) ? $raw : array() as $key => $field ) {
			if ( ! is_string( $key ) || sanitize_key( $key ) !== $key || ! is_array( $field ) ) {
				continue;
			}
			$type = isset( $field['type'] ) && is_string( $field['type'] ) ? $field['type'] : 'string';
			if ( ! in_array( $type, $nested ? self::SIMPLE_TYPES : self::TYPES, true ) ) {
				continue;
			}
			$field['type'] = $type;
			if ( 'list' === $type ) {
				$field['fields'] = self::normalize_schema( isset( $field['fields'] ) ? $field['fields'] : array(), true );
				if ( array() === $field['fields'] ) {
					continue;
				}
				$field['max_items'] = isset( $field['max_items'] ) ? max( 1, (int) $field['max_items'] ) : self::MAX_ITEMS;
			}
			if ( 'map' === $type && isset( $field['keys'] ) && ! is_callable( $field['keys'] ) ) {
				unset( $field['keys'] );
			}
			if ( isset( $field['validate'] ) && ! is_callable( $field['validate'] ) ) {
				unset( $field['validate'] );
			}
			if ( $nested ) {
				unset( $field['section'], $field['show_if'] );
			} else {
				$field['section'] = isset( $field['section'] ) && is_string( $field['section'] ) ? sanitize_key( $field['section'] ) : '';
				$field['show_if'] = self::normalize_condition( isset( $field['show_if'] ) ? $field['show_if'] : null );
			}
			$schema[ $key ] = $field;
		}
		if ( ! $nested ) {
			// A condition may only refer to other fields of the same schema.
			foreach ( $schema as $key => $field ) {
				$schema[ $key ]['show_if'] = array_intersect_key( (array) $field['show_if'], array_diff_key( $schema, array( $key => true ) ) );
			}
		}
		return $schema;
	}

	/**
	 * Keys of the `secret` fields of a schema (R144).
	 *
	 * @param array<string, array<string, mixed>> $schema Schema.
	 * @return array<int, string>
	 */
	public static function secret_keys( array $schema ): array {
		$keys = array();
		foreach ( $schema as $key => $field ) {
			if ( isset( $field['type'] ) && 'secret' === $field['type'] ) {
				$keys[] = (string) $key;
			}
		}
		return $keys;
	}

	/**
	 * Values safe to show outside the server: every `secret` field reads ''
	 * (REST answers, WP-CLI output). Export drops them with
	 * without_secrets().
	 *
	 * @param array<string, array<string, mixed>> $schema Schema.
	 * @param array<string, mixed>                $values Values.
	 * @return array<string, mixed>
	 */
	public static function mask_secrets( array $schema, array $values ): array {
		foreach ( self::secret_keys( $schema ) as $key ) {
			if ( array_key_exists( $key, $values ) ) {
				$values[ $key ] = '';
			}
		}
		return $values;
	}

	/**
	 * Values without their `secret` fields (settings export: a ciphertext is
	 * bound to the site's keys and useless elsewhere).
	 *
	 * @param array<string, array<string, mixed>> $schema Schema.
	 * @param array<string, mixed>                $values Values.
	 * @return array<string, mixed>
	 */
	public static function without_secrets( array $schema, array $values ): array {
		return array_diff_key( $values, array_flip( self::secret_keys( $schema ) ) );
	}

	/**
	 * Validates one value against a field.
	 *
	 * @param mixed                $value Raw value.
	 * @param array<string, mixed> $field Field.
	 * @return mixed
	 */
	public static function sanitize( $value, array $field ) {
		$type = isset( $field['type'] ) ? (string) $field['type'] : 'string';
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
			case 'select':
				$value = is_scalar( $value ) ? (string) $value : '';
				return in_array( $value, self::choices( $field ), true ) ? $value : self::default_value( $field );
			case 'multiselect':
				if ( ! is_array( $value ) ) {
					return self::default_value( $field );
				}
				$given = array_map( 'strval', array_filter( $value, 'is_scalar' ) );
				// Keep the order of the choices, drop unknown and duplicate values.
				return array_values( array_intersect( self::choices( $field ), $given ) );
			case 'list':
				return self::sanitize_list( $value, $field );
			case 'map':
				return self::sanitize_map( $value, $field );
			case 'color':
				$color = is_string( $value ) ? sanitize_hex_color( strtolower( trim( $value ) ) ) : '';
				return is_string( $color ) && '' !== $color ? $color : ( '' === trim( is_scalar( $value ) ? (string) $value : '' ) ? '' : self::default_value( $field ) );
			case 'url':
				return esc_url_raw( is_scalar( $value ) ? trim( (string) $value ) : '', array( 'http', 'https' ) );
			case 'email':
				return sanitize_email( is_scalar( $value ) ? trim( (string) $value ) : '' );
			case 'secret':
				// Stored form: a ciphertext of Payments\Secrets (or the plain value without a cipher); see Settings::store_secret().
				return self::trim_text( sanitize_text_field( is_scalar( $value ) ? trim( (string) $value ) : '' ), 1000 );
			case 'textarea':
				$text = sanitize_textarea_field( is_scalar( $value ) ? (string) $value : '' );
				return self::trim_text( $text, isset( $field['max_length'] ) ? (int) $field['max_length'] : 2000 );
			default:
				$format = isset( $field['format'] ) ? (string) $field['format'] : '';
				$value  = is_scalar( $value ) ? trim( (string) $value ) : '';
				if ( 'email' === $format ) {
					return sanitize_email( $value );
				}
				if ( 'url' === $format ) {
					return esc_url_raw( $value, array( 'http', 'https' ) );
				}
				return self::trim_text( sanitize_text_field( $value ), isset( $field['max_length'] ) ? (int) $field['max_length'] : 200 );
		}
	}

	/**
	 * A field's default value.
	 *
	 * @param array<string, mixed> $field Field.
	 * @return mixed
	 */
	public static function default_value( array $field ) {
		$type = isset( $field['type'] ) ? (string) $field['type'] : 'string';
		if ( array_key_exists( 'default', $field ) ) {
			// A list/multiselect default must be an array; anything else falls back to empty.
			if ( in_array( $type, array( 'multiselect', 'list', 'map' ), true ) && ! is_array( $field['default'] ) ) {
				return array();
			}
			return $field['default'];
		}
		switch ( $type ) {
			case 'bool':
				return false;
			case 'int':
				return isset( $field['min'] ) ? (int) $field['min'] : 0;
			case 'enum':
			case 'select':
				$choices = self::choices( $field );
				return isset( $choices[0] ) ? $choices[0] : '';
			case 'multiselect':
			case 'list':
			case 'map':
				return array();
			default:
				return '';
		}
	}

	/**
	 * Whether a field is shown for the given values (its `show_if` holds).
	 *
	 * @param array<string, mixed> $field  Field.
	 * @param array<string, mixed> $values Current values of the module.
	 * @return bool
	 */
	public static function is_visible( array $field, array $values ): bool {
		foreach ( isset( $field['show_if'] ) ? (array) $field['show_if'] : array() as $key => $expected ) {
			$actual   = array_key_exists( $key, $values ) ? $values[ $key ] : null;
			$actual   = is_array( $actual ) ? array_map( array( self::class, 'scalar_key' ), $actual ) : array( self::scalar_key( $actual ) );
			$expected = array_map( array( self::class, 'scalar_key' ), (array) $expected );
			if ( array() === array_intersect( $actual, $expected ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Runs the `validate` callbacks of the visible fields.
	 *
	 * @param array<string, array<string, mixed>> $schema Schema.
	 * @param array<string, mixed>                $values Sanitized values to check.
	 * @return array<string, string> Field key => error message (empty when valid).
	 */
	public static function errors( array $schema, array $values ): array {
		$errors = array();
		foreach ( $schema as $key => $field ) {
			if ( ! isset( $field['validate'] ) || ! is_callable( $field['validate'] ) || ! self::is_visible( $field, $values ) ) {
				continue;
			}
			try {
				$result = call_user_func( $field['validate'], array_key_exists( $key, $values ) ? $values[ $key ] : null, $values );
			} catch ( \Throwable $error ) {
				$result = false;
			}
			if ( $result instanceof \WP_Error ) {
				$result = $result->get_error_message();
			}
			if ( false === $result ) {
				$result = __( 'This value is not valid.', 'optikit' );
			}
			if ( is_string( $result ) && '' !== $result ) {
				$errors[ (string) $key ] = sanitize_text_field( $result );
			}
		}
		return $errors;
	}

	/**
	 * Choices of an enum/select/multiselect field, as strings.
	 *
	 * @param array<string, mixed> $field Field.
	 * @return array<int, string>
	 */
	public static function choices( array $field ): array {
		return isset( $field['choices'] ) && is_array( $field['choices'] ) ? array_values( array_map( 'strval', array_filter( $field['choices'], 'is_scalar' ) ) ) : array();
	}

	/**
	 * Keys of a `map` field with their translated labels, from its `keys`
	 * callable (ADR-0061). Called only to show the form, never while
	 * sanitizing: the keys (post types, roles) may not be registered yet when
	 * settings are read.
	 *
	 * @param array<string, mixed> $field Field.
	 * @return array<string, string> Key => label.
	 */
	public static function map_keys( array $field ): array {
		if ( ! isset( $field['keys'] ) || ! is_callable( $field['keys'] ) ) {
			return array();
		}
		$keys = array();
		foreach ( (array) call_user_func( $field['keys'] ) as $key => $label ) {
			$key = (string) $key;
			if ( '' !== $key && sanitize_key( $key ) === $key && is_scalar( $label ) ) {
				$keys[ $key ] = (string) $label;
			}
		}
		return $keys;
	}

	/**
	 * Entries of a `map` field: key (a `sanitize_key()` string of at most
	 * 64 characters) => one of the choices; at most MAX_MAP entries. Keys are
	 * checked for shape only (see map_keys()).
	 *
	 * @param mixed                $value Raw value.
	 * @param array<string, mixed> $field Field.
	 * @return array<string, string>
	 */
	private static function sanitize_map( $value, array $field ): array {
		if ( ! is_array( $value ) ) {
			$value = self::default_value( $field );
		}
		$choices = self::choices( $field );
		$map     = array();
		foreach ( (array) $value as $key => $choice ) {
			$key = (string) $key;
			if ( '' === $key || strlen( $key ) > 64 || sanitize_key( $key ) !== $key || ! is_scalar( $choice ) || ! in_array( (string) $choice, $choices, true ) ) {
				continue;
			}
			$map[ $key ] = (string) $choice;
			if ( count( $map ) >= self::MAX_MAP ) {
				break;
			}
		}
		return $map;
	}

	/**
	 * Rows of a `list` field: arrays only, each sanitized by the row schema, at most `max_items`.
	 *
	 * @param mixed                $value Raw value.
	 * @param array<string, mixed> $field Field.
	 * @return array<int, array<string, mixed>>
	 */
	private static function sanitize_list( $value, array $field ): array {
		$row_schema = isset( $field['fields'] ) && is_array( $field['fields'] ) ? $field['fields'] : array();
		$max        = isset( $field['max_items'] ) ? max( 1, (int) $field['max_items'] ) : self::MAX_ITEMS;
		$rows       = array();
		foreach ( is_array( $value ) ? $value : array() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$clean = array();
			foreach ( $row_schema as $key => $sub ) {
				$clean[ $key ] = array_key_exists( $key, $row ) ? self::sanitize( $row[ $key ], (array) $sub ) : self::default_value( (array) $sub );
			}
			$rows[] = $clean;
			if ( count( $rows ) >= $max ) {
				break;
			}
		}
		return $rows;
	}

	/**
	 * A condition: field key => list of expected scalar values.
	 *
	 * @param mixed $raw Raw `show_if`.
	 * @return array<string, array<int, mixed>>
	 */
	private static function normalize_condition( $raw ): array {
		$condition = array();
		foreach ( is_array( $raw ) ? $raw : array() as $key => $expected ) {
			if ( is_string( $key ) && sanitize_key( $key ) === $key ) {
				$condition[ $key ] = array_values( array_filter( (array) $expected, 'is_scalar' ) );
			}
		}
		return $condition;
	}

	/**
	 * Comparable form of a scalar (true and "1" match, false and "" match).
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function scalar_key( $value ): string {
		if ( is_bool( $value ) ) {
			return $value ? '1' : '';
		}
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Cuts text to a maximum length (multibyte safe when mbstring exists).
	 *
	 * @param string $text Text.
	 * @param int    $max  Maximum characters.
	 * @return string
	 */
	private static function trim_text( string $text, int $max ): string {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}
}
