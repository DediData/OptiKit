<?php
/**
 * Stored settings of the payment gateways (one option, not autoloaded).
 *
 * @package Optikit
 */

namespace Optikit\Payments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Option `optikit_payments_gateways`: gateway id => enabled, title,
 * description and the driver's fields. It is never autoloaded, never part
 * of the settings export, and secrets never leave the server: the admin
 * screen and the REST API only learn whether a secret is set and its last
 * characters (masked()).
 */
final class Gateway_Settings {

	const OPTION = 'optikit_payments_gateways';

	/**
	 * Stored values of every gateway.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );
		$out    = array();
		foreach ( is_array( $stored ) ? $stored : array() as $id => $values ) {
			if ( is_string( $id ) && is_array( $values ) ) {
				$out[ $id ] = $values;
			}
		}
		return $out;
	}

	/**
	 * Values of one gateway, with defaults.
	 *
	 * @param Gateway $gateway Gateway.
	 * @return array<string, mixed>
	 */
	public static function get( Gateway $gateway ): array {
		$all    = self::all();
		$stored = isset( $all[ $gateway->id() ] ) ? $all[ $gateway->id() ] : array();
		$values = array(
			'enabled'     => ! empty( $stored['enabled'] ),
			'title'       => isset( $stored['title'] ) && is_string( $stored['title'] ) ? $stored['title'] : '',
			'description' => isset( $stored['description'] ) && is_string( $stored['description'] ) ? $stored['description'] : '',
		);
		foreach ( $gateway->fields() as $key => $field ) {
			$default        = isset( $field['default'] ) ? $field['default'] : ( 'checkbox' === $field['type'] ? false : '' );
			$values[ $key ] = array_key_exists( $key, $stored ) ? $stored[ $key ] : $default;
			if ( 'checkbox' === $field['type'] ) {
				$values[ $key ] = (bool) $values[ $key ];
			}
		}
		return $values;
	}

	/**
	 * Validates and saves a gateway's settings. Missing keys keep their
	 * value; an empty secret keeps the stored secret unless it is listed in
	 * $clear. Turning a gateway on needs every required field.
	 *
	 * @param Gateway              $gateway Gateway.
	 * @param array<string, mixed> $input   Raw input (enabled, title, description, fields).
	 * @param array<int, string>   $clear   Secret keys to empty.
	 * @return array<string, string> Errors by field ('' key for the whole form); empty when saved.
	 */
	public static function save( Gateway $gateway, array $input, array $clear = array() ): array {
		$values = self::get( $gateway );
		$errors = array();
		if ( array_key_exists( 'enabled', $input ) ) {
			$values['enabled'] = (bool) $input['enabled'];
		}
		$limits = array(
			'title'       => 80,
			'description' => 300,
		);
		foreach ( $limits as $key => $max ) {
			if ( array_key_exists( $key, $input ) && is_scalar( $input[ $key ] ) ) {
				$values[ $key ] = mb_substr( sanitize_text_field( (string) $input[ $key ] ), 0, $max );
			}
		}
		foreach ( $gateway->fields() as $key => $field ) {
			$type = (string) $field['type'];
			if ( 'secret' === $type && in_array( $key, $clear, true ) ) {
				$values[ $key ] = '';
				continue;
			}
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$raw = $input[ $key ];
			if ( 'checkbox' === $type ) {
				$values[ $key ] = (bool) $raw;
				continue;
			}
			if ( ! is_scalar( $raw ) ) {
				$errors[ $key ] = __( 'Invalid value.', 'optikit' );
				continue;
			}
			$value = trim( (string) $raw );
			if ( 'secret' === $type ) {
				if ( '' === $value ) {
					continue;
				}
				// Secrets are taken as typed (no HTML), only control characters are refused.
				if ( preg_match( '/[\x00-\x1F\x7F]/', $value ) || strlen( $value ) > 200 ) {
					$errors[ $key ] = __( 'Invalid value.', 'optikit' );
					continue;
				}
			} elseif ( 'url' === $type ) {
				$value = '' === $value ? '' : esc_url_raw( $value, array( 'https' ) );
			} else {
				$value = sanitize_text_field( $value );
			}
			if ( '' !== $value && ! empty( $field['pattern'] ) && ! preg_match( '#' . str_replace( '#', '\#', (string) $field['pattern'] ) . '#', $value ) ) {
				$errors[ $key ] = __( 'This value does not have the expected format.', 'optikit' );
				continue;
			}
			$values[ $key ] = $value;
		}
		if ( array() === $errors && $values['enabled'] && ! $gateway->is_configured( $values ) ) {
			$errors[''] = __( 'Fill in the required fields before turning this gateway on.', 'optikit' );
		}
		if ( array() !== $errors ) {
			return $errors;
		}
		$all                   = self::all();
		$all[ $gateway->id() ] = $values;
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, $all, '', false );
		} else {
			update_option( self::OPTION, $all, false );
		}
		return array();
	}

	/**
	 * Values for the admin screen and REST: secrets replaced by a mask.
	 *
	 * @param Gateway $gateway Gateway.
	 * @return array<string, mixed>
	 */
	public static function masked( Gateway $gateway ): array {
		$values = self::get( $gateway );
		foreach ( $gateway->fields() as $key => $field ) {
			if ( 'secret' === $field['type'] ) {
				$secret         = (string) $values[ $key ];
				$values[ $key ] = '' === $secret ? '' : str_repeat( '•', 6 ) . ( strlen( $secret ) >= 12 ? substr( $secret, -4 ) : '' );
			}
		}
		return $values;
	}

	/**
	 * Deletes the option (uninstall).
	 *
	 * @return void
	 */
	public static function delete(): void {
		delete_option( self::OPTION );
	}
}
