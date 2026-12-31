<?php
/**
 * Encryption at rest of the gateway secrets (ADR-0054).
 *
 * @package Optikit
 */

namespace Optikit\Payments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Secrets (merchant codes, passwords) are stored as
 * `okenc:1<cipher>:<key id>:<base64 of nonce + ciphertext>`:
 *
 * - cipher `s`: libsodium secretbox (XSalsa20-Poly1305), always present in
 *   WordPress (PHP's sodium extension or the bundled sodium_compat);
 * - cipher `o`: OpenSSL AES-256-GCM, used only when sodium is missing;
 * - neither: the value stays as typed (Gateway_Settings reports it).
 *
 * The key is derived from the constant `OPTIKIT_SECRETS_KEY` when wp-config.php
 * defines it, otherwise from the site's `SECURE_AUTH` key and salt
 * (wp_salt( 'secure_auth' )). The key id (8 hex characters of a keyed hash of
 * the key) tells a changed key from a damaged value: a secret written with
 * another key cannot be read and is reported as "type it again", never
 * guessed and never fatal. A value without the prefix is a plain value saved
 * before 1.16.0 and is returned as it is (the migration encrypts it).
 *
 * This protects the secrets in a database dump, a backup or a read-only SQL
 * injection; it does not protect against code running on the site, which can
 * read wp-config.php. Secrets set as constants in wp-config.php are never
 * stored (Gateway_Settings).
 */
final class Secrets {

	const PREFIX = 'okenc:1';

	/**
	 * Decrypted values of this request, by stored value.
	 *
	 * @var array<string, string>
	 */
	private static $cache = array();

	/**
	 * Key used for this request (null until first use).
	 *
	 * @var string|null
	 */
	private static $key = null;

	/**
	 * The cipher available here: sodium, openssl or none.
	 *
	 * @return string
	 */
	public static function method(): string {
		if ( function_exists( 'sodium_crypto_secretbox' ) && function_exists( 'sodium_crypto_secretbox_open' ) ) {
			return 'sodium';
		}
		if ( function_exists( 'openssl_encrypt' ) && in_array( 'aes-256-gcm', (array) openssl_get_cipher_methods(), true ) ) {
			return 'openssl';
		}
		return 'none';
	}

	/**
	 * Whether the key comes from the OPTIKIT_SECRETS_KEY constant.
	 *
	 * @return bool
	 */
	public static function own_key(): bool {
		return defined( 'OPTIKIT_SECRETS_KEY' ) && is_string( constant( 'OPTIKIT_SECRETS_KEY' ) ) && strlen( (string) constant( 'OPTIKIT_SECRETS_KEY' ) ) >= 16;
	}

	/**
	 * The 32-byte key ('' when no key material is available yet).
	 *
	 * @return string
	 */
	private static function key(): string {
		if ( null !== self::$key ) {
			return self::$key;
		}
		if ( self::own_key() ) {
			$material = (string) constant( 'OPTIKIT_SECRETS_KEY' );
		} elseif ( function_exists( 'wp_salt' ) ) {
			$material = wp_salt( 'secure_auth' );
		} else {
			return '';
		}
		self::$key = hash_hmac( 'sha256', 'optikit-payments-secrets-v1', $material, true );
		return self::$key;
	}

	/**
	 * Key id written with each value.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function key_id( string $key ): string {
		return substr( hash_hmac( 'sha256', 'optikit-key-id', $key ), 0, 8 );
	}

	/**
	 * Forgets the key and the cache (tests, key changes within a request).
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$key   = null;
		self::$cache = array();
	}

	/**
	 * Whether a stored value is encrypted.
	 *
	 * @param string $stored Stored value.
	 * @return bool
	 */
	public static function is_encrypted( string $stored ): bool {
		return 0 === strpos( $stored, self::PREFIX );
	}

	/**
	 * Encrypts a secret for storage. '' stays ''; without a cipher or a key the
	 * value is returned as it is.
	 *
	 * @param string $plain Secret.
	 * @return string
	 */
	public static function encrypt( string $plain ): string {
		$key    = self::key();
		$method = self::method();
		if ( '' === $plain || '' === $key || 'none' === $method ) {
			return $plain;
		}
		try {
			if ( 'sodium' === $method ) {
				$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
				$cipher = $nonce . sodium_crypto_secretbox( $plain, $nonce, $key );
				$tag    = 's';
			} else {
				$nonce  = random_bytes( 12 );
				$auth   = '';
				$sealed = openssl_encrypt( $plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $auth, self::PREFIX, 16 );
				if ( false === $sealed ) {
					return $plain;
				}
				$cipher = $nonce . $auth . $sealed;
				$tag    = 'o';
			}
		} catch ( \Throwable $error ) {
			return $plain;
		}
		$stored                 = self::PREFIX . $tag . ':' . self::key_id( $key ) . ':' . base64_encode( $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Binary ciphertext in a text option, not obfuscation.
		self::$cache[ $stored ] = $plain;
		return $stored;
	}

	/**
	 * Decrypts a stored value. A value without the prefix (saved before
	 * encryption) is returned as it is; null when it cannot be read (another
	 * key, damaged, cipher missing).
	 *
	 * @param string $stored Stored value.
	 * @return string|null
	 */
	public static function decrypt( string $stored ): ?string {
		if ( ! self::is_encrypted( $stored ) ) {
			return $stored;
		}
		if ( isset( self::$cache[ $stored ] ) ) {
			return self::$cache[ $stored ];
		}
		$parts = explode( ':', $stored, 4 );
		$key   = self::key();
		if ( 4 !== count( $parts ) || 'okenc' !== $parts[0] || '' === $key || ! hash_equals( self::key_id( $key ), $parts[2] ) ) {
			return null;
		}
		$cipher = base64_decode( $parts[3], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- See encrypt().
		if ( false === $cipher ) {
			return null;
		}
		$plain = false;
		try {
			// $parts: 'okenc', version + cipher ('1s' or '1o'), key id, payload.
			if ( '1s' === $parts[1] ) {
				if ( ! function_exists( 'sodium_crypto_secretbox_open' ) || strlen( $cipher ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
					return null;
				}
				$plain = sodium_crypto_secretbox_open( substr( $cipher, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $cipher, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), $key );
			} elseif ( '1o' === $parts[1] ) {
				if ( ! function_exists( 'openssl_decrypt' ) || strlen( $cipher ) <= 28 ) {
					return null;
				}
				$plain = openssl_decrypt( substr( $cipher, 28 ), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr( $cipher, 0, 12 ), substr( $cipher, 12, 16 ), self::PREFIX );
			}
		} catch ( \Throwable $error ) {
			return null;
		}
		if ( ! is_string( $plain ) ) {
			return null;
		}
		self::$cache[ $stored ] = $plain;
		return $plain;
	}
}
