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
 * characters (masked()). Secrets are encrypted at rest (Secrets), and any
 * field can be set by a wp-config.php constant instead (locked(); ADR-0054).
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
	 * Name of the wp-config.php constant that sets a field
	 * (OPTIKIT_GATEWAY_<GATEWAY>_<FIELD>, e.g. OPTIKIT_GATEWAY_MELLAT_PASSWORD).
	 *
	 * @param Gateway $gateway Gateway.
	 * @param string  $key     Field key.
	 * @return string
	 */
	public static function constant_name( Gateway $gateway, string $key ): string {
		return strtoupper( 'OPTIKIT_GATEWAY_' . $gateway->id() . '_' . $key );
	}

	/**
	 * Fields set by a constant in wp-config.php: key => value. They take
	 * precedence over the stored value and cannot be changed on the screen
	 * (ADR-0054). Check boxes are not read from constants.
	 *
	 * @param Gateway $gateway Gateway.
	 * @return array<string, string>
	 */
	public static function locked( Gateway $gateway ): array {
		$out = array();
		foreach ( $gateway->fields() as $key => $field ) {
			$name = self::constant_name( $gateway, (string) $key );
			if ( 'checkbox' !== $field['type'] && defined( $name ) && is_scalar( constant( $name ) ) ) {
				$out[ (string) $key ] = trim( (string) constant( $name ) );
			}
		}
		return $out;
	}

	/**
	 * Secret fields whose stored value cannot be decrypted (the site's keys
	 * changed): the owner must type them again; they read as empty meanwhile.
	 *
	 * @param Gateway $gateway Gateway.
	 * @return array<int, string>
	 */
	public static function unreadable( Gateway $gateway ): array {
		$all    = self::all();
		$stored = isset( $all[ $gateway->id() ] ) ? $all[ $gateway->id() ] : array();
		$locked = self::locked( $gateway );
		$out    = array();
		foreach ( $gateway->fields() as $key => $field ) {
			if ( 'secret' === $field['type'] && ! isset( $locked[ $key ] ) && isset( $stored[ $key ] ) && is_string( $stored[ $key ] ) && null === Secrets::decrypt( $stored[ $key ] ) ) {
				$out[] = (string) $key;
			}
		}
		return $out;
	}

	/**
	 * Values of one gateway as stored (secrets decrypted), with defaults;
	 * constants are not applied.
	 *
	 * @param Gateway $gateway Gateway.
	 * @return array<string, mixed>
	 */
	private static function stored( Gateway $gateway ): array {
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
			} elseif ( 'secret' === $field['type'] && is_string( $values[ $key ] ) ) {
				// An unreadable secret reads as empty: the gateway is "not configured" until it is typed again.
				$plain          = Secrets::decrypt( $values[ $key ] );
				$values[ $key ] = null === $plain ? '' : $plain;
			}
		}
		return $values;
	}

	/**
	 * Values of one gateway, with defaults, secrets decrypted and the
	 * wp-config.php constants applied.
	 *
	 * @param Gateway $gateway Gateway.
	 * @return array<string, mixed>
	 */
	public static function get( Gateway $gateway ): array {
		return array_merge( self::stored( $gateway ), self::locked( $gateway ) );
	}

	/**
	 * Encrypts every secret still stored as typed (saved before 1.16.0).
	 * Values are only rewritten when they read back to the same secret, so a
	 * failed encryption never loses a working value. Unknown gateways and keys
	 * are kept as they are.
	 *
	 * @param array<int, Gateway> $gateways Every known gateway.
	 * @return int Secrets encrypted.
	 */
	public static function encrypt_stored( array $gateways ): int {
		if ( 'none' === Secrets::method() ) {
			return 0;
		}
		$all   = self::all();
		$count = 0;
		foreach ( $gateways as $gateway ) {
			$id = $gateway->id();
			if ( ! isset( $all[ $id ] ) ) {
				continue;
			}
			foreach ( $gateway->fields() as $key => $field ) {
				if ( 'secret' !== $field['type'] || ! isset( $all[ $id ][ $key ] ) || ! is_string( $all[ $id ][ $key ] ) ) {
					continue;
				}
				$plain = $all[ $id ][ $key ];
				if ( '' === $plain || Secrets::is_encrypted( $plain ) ) {
					continue;
				}
				$sealed = Secrets::encrypt( $plain );
				if ( Secrets::is_encrypted( $sealed ) && Secrets::decrypt( $sealed ) === $plain ) {
					$all[ $id ][ $key ] = $sealed;
					++$count;
				}
			}
		}
		if ( $count > 0 ) {
			update_option( self::OPTION, $all, false );
		}
		return $count;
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
		$locked     = self::locked( $gateway );
		$unreadable = self::unreadable( $gateway );
		$values     = self::stored( $gateway );
		$stored     = self::get( $gateway );
		$errors     = array();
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
			if ( isset( $locked[ $key ] ) ) {
				// Set in wp-config.php: the screen cannot change it (ADR-0054).
				continue;
			}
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
			if ( '' !== $value && isset( $field['hosts'] ) && ! self::host_allowed( $value, (array) $field['hosts'] ) ) {
				/* translators: %s: allowed host names, e.g. pep.shaparak.ir, *.shaparak.ir. */
				$errors[ $key ] = sprintf( __( 'This address must be on one of these hosts: %s', 'optikit' ), implode( ', ', array_map( 'strval', (array) $field['hosts'] ) ) );
				continue;
			}
			$values[ $key ] = $value;
		}
		// A field that "protects" secrets (e.g. the service address the password is sent to) can only
		// change together with those secrets typed again (ADR-0052).
		foreach ( $gateway->fields() as $key => $field ) {
			if ( empty( $field['protects'] ) || isset( $errors[ $key ] ) || isset( $locked[ $key ] ) || (string) $values[ $key ] === (string) $stored[ $key ] ) {
				continue;
			}
			foreach ( (array) $field['protects'] as $secret ) {
				$secret = (string) $secret;
				if ( isset( $locked[ $secret ] ) ) {
					continue;
				}
				$typed = isset( $input[ $secret ] ) && is_scalar( $input[ $secret ] ) && '' !== trim( (string) $input[ $secret ] );
				if ( isset( $stored[ $secret ] ) && '' !== (string) $stored[ $secret ] && ! $typed ) {
					$errors[ $secret ] = __( 'Type this secret again when you change the service address.', 'optikit' );
				}
			}
		}
		if ( array() === $errors && $values['enabled'] && ! $gateway->is_configured( array_merge( $values, $locked ) ) ) {
			$errors[''] = __( 'Fill in the required fields before turning this gateway on.', 'optikit' );
		}
		if ( array() !== $errors ) {
			return $errors;
		}
		$all = self::all();
		$raw = isset( $all[ $gateway->id() ] ) ? $all[ $gateway->id() ] : array();
		foreach ( $gateway->fields() as $key => $field ) {
			if ( isset( $locked[ $key ] ) ) {
				// The stored value (if any) stays as it was; the constant is never stored.
				if ( array_key_exists( $key, $raw ) ) {
					$values[ $key ] = $raw[ $key ];
				} else {
					unset( $values[ $key ] );
				}
				continue;
			}
			if ( 'secret' !== $field['type'] ) {
				continue;
			}
			if ( '' === (string) $values[ $key ] && in_array( $key, $unreadable, true ) && ! in_array( $key, $clear, true ) ) {
				// Not typed again yet: keep the old ciphertext (it reads again if the old keys come back).
				$values[ $key ] = $raw[ $key ];
				continue;
			}
			$values[ $key ] = Secrets::encrypt( (string) $values[ $key ] );
		}
		$all[ $gateway->id() ] = $values;
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, $all, '', false );
		} else {
			update_option( self::OPTION, $all, false );
		}
		return array();
	}

	/**
	 * Whether a URL's host is one of the allowed hosts ("*.example.com" allows
	 * example.com and every subdomain).
	 *
	 * @param string             $url   URL.
	 * @param array<int, string> $hosts Allowed hosts.
	 * @return bool
	 */
	public static function host_allowed( string $url, array $hosts ): bool {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return false;
		}
		$host = strtolower( $host );
		foreach ( $hosts as $allowed ) {
			$allowed = strtolower( (string) $allowed );
			if ( 0 === strpos( $allowed, '*.' ) ) {
				$domain = substr( $allowed, 2 );
				if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
					return true;
				}
			} elseif ( $host === $allowed ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Keys whose value differs between two value sets (secrets by key only).
	 *
	 * @param array<string, mixed> $before Values before.
	 * @param array<string, mixed> $after  Values after.
	 * @return array<int, string>
	 */
	public static function changed( array $before, array $after ): array {
		$out = array();
		foreach ( $after as $key => $value ) {
			if ( ! array_key_exists( $key, $before ) || $before[ $key ] !== $value ) {
				$out[] = (string) $key;
			}
		}
		return $out;
	}

	/**
	 * Values for the admin screen and REST: secrets replaced by a mask.
	 *
	 * @param Gateway $gateway Gateway.
	 * @return array<string, mixed>
	 */
	public static function masked( Gateway $gateway ): array {
		$values = self::get( $gateway ); // Constants applied: a secret from wp-config.php shows the same mask.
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
