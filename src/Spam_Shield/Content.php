<?php
/**
 * Spam Shield: content checks of comments, reviews and registrations (R140, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pure text checks: links, BBCode links, blocked words, a fingerprint for
 * duplicate detection and disposable e-mail domains. No WordPress, no
 * database, no network.
 */
final class Content {

	/**
	 * Number of links in a text (http(s):// addresses and www. names).
	 *
	 * @param string $text Text.
	 * @return int
	 */
	public static function link_count( string $text ): int {
		return (int) preg_match_all( '~(?:\bhttps?://|(?<![\p{L}\p{N}./@])www\.)~iu', $text );
	}

	/**
	 * Whether the text uses BBCode links or images ([url], [link], [img]),
	 * which no WordPress editor produces.
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function has_bbcode( string $text ): bool {
		return 1 === preg_match( '~\[(?:url|link|img)(?:=|\])~i', $text );
	}

	/**
	 * Blocked words or phrases from a setting: one per line, trimmed,
	 * lowercased, empty lines and duplicates dropped.
	 *
	 * @param string $setting Textarea value.
	 * @return array<int, string>
	 */
	public static function word_list( string $setting ): array {
		$words = array();
		$lines = preg_split( '/\R/u', $setting );
		foreach ( is_array( $lines ) ? $lines : array() as $line ) {
			$line = trim( (string) preg_replace( '/\s+/u', ' ', $line ) );
			if ( '' !== $line ) {
				$words[] = self::lower( $line );
			}
		}
		return array_values( array_unique( $words ) );
	}

	/**
	 * How many of the blocked words occur in the text, as whole words in
	 * any script (case-insensitive).
	 *
	 * @param string             $text  Text.
	 * @param array<int, string> $words Blocked words (from word_list()).
	 * @return int
	 */
	public static function blocked_words( string $text, array $words ): int {
		if ( array() === $words || '' === trim( $text ) ) {
			return 0;
		}
		$text  = self::lower( $text );
		$found = 0;
		foreach ( $words as $word ) {
			$pattern = '/(?<![\p{L}\p{N}])' . str_replace( ' ', '\s+', preg_quote( $word, '/' ) ) . '(?![\p{L}\p{N}])/u';
			if ( 1 === preg_match( $pattern, $text ) ) {
				++$found;
			}
		}
		return $found;
	}

	/**
	 * Fingerprint of a text for duplicate detection: lowercased, without
	 * punctuation and extra spaces. '' for texts too short to compare.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function fingerprint( string $text ): string {
		$plain = trim( (string) preg_replace( '/[^\p{L}\p{N}]+/u', ' ', self::lower( $text ) ) );
		if ( function_exists( 'mb_strlen' ) ? mb_strlen( $plain ) < 20 : strlen( $plain ) < 20 ) {
			return '';
		}
		return sha1( $plain );
	}

	/**
	 * The domain of an e-mail address, lowercased ('' when none).
	 *
	 * @param string $email Address.
	 * @return string
	 */
	public static function email_domain( string $email ): string {
		$at = strrpos( $email, '@' );
		return false === $at ? '' : strtolower( trim( substr( $email, $at + 1 ), " \t\n\r\0\x0B." ) );
	}

	/**
	 * Whether a domain or one of its parent domains is in the list.
	 *
	 * @param string              $domain  Domain.
	 * @param array<string, bool> $domains Domain => true.
	 * @return bool
	 */
	public static function is_listed( string $domain, array $domains ): bool {
		$parts = explode( '.', $domain );
		$total = count( $parts );
		for ( $i = 0; $i <= $total - 2; $i++ ) {
			if ( isset( $domains[ implode( '.', array_slice( $parts, $i ) ) ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Lowercase in any script.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function lower( string $text ): string {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}
}
