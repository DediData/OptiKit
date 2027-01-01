<?php
/**
 * Spam Shield: the bundled list of disposable e-mail domains (R140, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads `modules/spam-shield/data/disposable-domains.txt` (CC0, from the
 * disposable-email-domains project) once per request, only when an e-mail
 * address is checked. Never downloaded: updates come with plugin releases.
 */
final class Disposable {

	/**
	 * Domains of this request (domain => true), null until first use.
	 *
	 * @var array<string, bool>|null
	 */
	private static $domains = null;

	/**
	 * Path of the bundled list.
	 *
	 * @return string
	 */
	public static function file(): string {
		return OPTIKIT_PATH . 'modules/spam-shield/data/disposable-domains.txt';
	}

	/**
	 * The domains.
	 *
	 * @return array<string, bool>
	 */
	public static function domains(): array {
		if ( null === self::$domains ) {
			$lines   = is_readable( self::file() ) ? file( self::file(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) : array();
			$lines   = is_array( $lines ) ? $lines : array();
			$lines   = array_filter(
				array_map( 'trim', $lines ),
				static function ( string $line ): bool {
					return '' !== $line && '#' !== $line[0];
				}
			);
			$domains = array_fill_keys( array_map( 'strtolower', $lines ), true );
			/**
			 * Filters the disposable e-mail domains (domain => true). Add your
			 * own or remove a domain your customers really use.
			 *
			 * @param array<string, bool> $domains Bundled list.
			 */
			self::$domains = (array) apply_filters( 'optikit_spam_shield_disposable_domains', $domains );
		}
		return self::$domains;
	}

	/**
	 * Whether an e-mail address uses a disposable domain.
	 *
	 * @param string $email Address.
	 * @return bool
	 */
	public static function is_disposable( string $email ): bool {
		$domain = Content::email_domain( $email );
		return '' !== $domain && Content::is_listed( $domain, self::domains() );
	}
}
