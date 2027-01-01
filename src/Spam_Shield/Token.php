<?php
/**
 * Spam Shield: signed challenge token, time trap and proof-of-work (R139, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A challenge is `<time>.<form>.<nonce>.<bits>.<signature>`; the browser
 * answers `<challenge>~<counter>` where SHA-256 of `<challenge>:<counter>`
 * starts with `<bits>` zero bits. The signature (HMAC-SHA256, site key)
 * proves the server issued it and when, so the time trap cannot be faked;
 * the nonce lets the server notice a reused answer. Pure: the key and the
 * clock are passed in.
 */
final class Token {

	/**
	 * Form ids a challenge may be issued for.
	 */
	const FORMS = array( 'comment', 'review', 'register', 'wc_register', 'login', 'lostpassword', 'checkout' );

	/**
	 * Issues a challenge.
	 *
	 * @param string $key   Secret key.
	 * @param string $form  Form id.
	 * @param int    $time  Unix time.
	 * @param int    $bits  Difficulty.
	 * @param string $nonce 16 hex characters ('' for a new random one).
	 * @return string
	 */
	public static function issue( string $key, string $form, int $time, int $bits, string $nonce = '' ): string {
		$nonce = '' === $nonce ? bin2hex( random_bytes( 8 ) ) : $nonce;
		$body  = $time . '.' . $form . '.' . $nonce . '.' . $bits;
		return $body . '.' . self::sign( $key, $body );
	}

	/**
	 * Signature of a challenge body.
	 *
	 * @param string $key  Secret key.
	 * @param string $body Challenge without its signature.
	 * @return string
	 */
	private static function sign( string $key, string $body ): string {
		return substr( hash_hmac( 'sha256', 'optikit-spam-shield|' . $body, $key ), 0, 32 );
	}

	/**
	 * Leading zero bits of a binary string.
	 *
	 * @param string $binary Raw hash.
	 * @return int
	 */
	public static function zero_bits( string $binary ): int {
		$bits   = 0;
		$length = strlen( $binary );
		for ( $i = 0; $i < $length; $i++ ) {
			$byte = ord( $binary[ $i ] );
			if ( 0 === $byte ) {
				$bits += 8;
				continue;
			}
			for ( $mask = 0x80; $mask > 0 && 0 === ( $byte & $mask ); $mask >>= 1 ) {
				++$bits;
			}
			break;
		}
		return $bits;
	}

	/**
	 * Solves a challenge (tests and tools; browsers solve it in spam-shield.js).
	 *
	 * @param string $challenge Challenge.
	 * @param int    $limit     Most counters to try.
	 * @return string The answer, or '' when none was found within the limit.
	 */
	public static function solve( string $challenge, int $limit = 5000000 ): string {
		$parts = explode( '.', $challenge );
		$bits  = isset( $parts[3] ) ? (int) $parts[3] : 0;
		for ( $counter = 0; $counter < $limit; $counter++ ) {
			if ( self::zero_bits( hash( 'sha256', $challenge . ':' . $counter, true ) ) >= $bits ) {
				return $challenge . '~' . $counter;
			}
		}
		return '';
	}

	/**
	 * Checks an answer.
	 *
	 * Reasons: `no_token` (empty), `bad_token` (malformed, forged, other form,
	 * issued in the future), `expired_token` (older than `$max_age`),
	 * `bad_pow` (the counter does not solve it), `too_fast` (younger than
	 * `$min_age`; the token is otherwise fine). `nonce` is set when the
	 * signature is genuine, so the caller can detect reuse.
	 *
	 * @param string $answer   Answer sent by the browser.
	 * @param string $key      Secret key.
	 * @param string $form     Form id the answer must be for.
	 * @param int    $now      Unix time.
	 * @param int    $min_age  Minimum seconds since issue.
	 * @param int    $max_age  Maximum seconds since issue.
	 * @param int    $min_bits Lowest difficulty accepted.
	 * @return array{reasons: array<int, string>, nonce: string, age: int}
	 */
	public static function verify( string $answer, string $key, string $form, int $now, int $min_age, int $max_age, int $min_bits ): array {
		$result = array(
			'reasons' => array(),
			'nonce'   => '',
			'age'     => 0,
		);
		$answer = trim( $answer );
		if ( '' === $answer ) {
			$result['reasons'][] = 'no_token';
			return $result;
		}
		if ( ! preg_match( '/^((\d{10})\.([a-z_]{1,20})\.([a-f0-9]{16})\.(\d{1,2}))\.([a-f0-9]{32})~(\d{1,12})$/', $answer, $found ) ) {
			$result['reasons'][] = 'bad_token';
			return $result;
		}
		list( , $body, $time, $token_form, $nonce, $bits, $signature, $counter ) = $found;
		if ( ! hash_equals( self::sign( $key, $body ), $signature ) || $token_form !== $form || (int) $bits < $min_bits || (int) $time > $now + 60 ) {
			$result['reasons'][] = 'bad_token';
			return $result;
		}
		$result['nonce'] = $nonce;
		$result['age']   = $now - (int) $time;
		if ( $result['age'] > $max_age ) {
			$result['reasons'][] = 'expired_token';
			return $result;
		}
		if ( self::zero_bits( hash( 'sha256', $body . '.' . $signature . ':' . $counter, true ) ) < (int) $bits ) {
			$result['reasons'][] = 'bad_pow';
			return $result;
		}
		if ( $result['age'] < $min_age ) {
			$result['reasons'][] = 'too_fast';
		}
		return $result;
	}
}
