<?php
/**
 * Digit and letter conversion for Persian text, plain and in HTML (ADR-0023, ADR-0024).
 *
 * @package Optikit
 */

namespace Optikit\I18n;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Persian ۰-۹, Arabic-Indic ٠-٩ and Latin 0-9 digits, Arabic → Persian letters,
 * and a converter that touches only the text of an HTML fragment.
 */
final class Digits {

	/**
	 * Latin digits.
	 */
	const LATIN = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );

	/**
	 * Persian (Extended Arabic-Indic) digits U+06F0-U+06F9.
	 */
	const PERSIAN = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );

	/**
	 * Arabic-Indic digits U+0660-U+0669.
	 */
	const ARABIC = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );

	/**
	 * Elements whose content is never converted: code, scripts, styles, form
	 * fields and machine-readable data.
	 */
	const RAW_ELEMENTS = array( 'script', 'style', 'code', 'pre', 'kbd', 'samp', 'var', 'textarea', 'svg', 'math', 'template', 'noscript', 'iframe', 'object', 'select', 'option' );

	/**
	 * Latin and Arabic-Indic digits to Persian digits.
	 *
	 * @param string $text Text (not HTML: use html() for markup).
	 * @return string
	 */
	public static function to_persian( string $text ): string {
		return strtr( $text, array_combine( self::LATIN, self::PERSIAN ) + array_combine( self::ARABIC, self::PERSIAN ) );
	}

	/**
	 * Persian and Arabic-Indic digits to Latin digits.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function to_latin( string $text ): string {
		return strtr( $text, array_combine( self::PERSIAN, self::LATIN ) + array_combine( self::ARABIC, self::LATIN ) );
	}

	/**
	 * Persian digits with the Persian decimal separator (U+066B ٫) and
	 * thousands separator (U+066C ٬) in numbers like 1,234.5. Dotted
	 * sequences with more than one dot (versions, IP addresses) and decimals
	 * without a leading digit are left with their dots.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function to_persian_number( string $text ): string {
		$text = (string) preg_replace_callback(
			'/(?<![\d.,])\d{1,3}(?:,\d{3})+(?:\.\d+)?(?![\d.,]*\d)|(?<![\d.,])\d+\.\d+(?![.,]?\d)/',
			static function ( array $found ): string {
				return strtr(
					$found[0],
					array(
						',' => '٬',
						'.' => '٫',
					)
				);
			},
			$text
		);
		return self::to_persian( $text );
	}

	/**
	 * Arabic letters that Persian writes differently, to their Persian form:
	 * ي (U+064A) → ی (U+06CC), ك (U+0643) → ک (U+06A9). ة and other letters
	 * stay as they are.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function to_persian_letters( string $text ): string {
		return strtr(
			$text,
			array(
				'ي' => 'ی',
				'ك' => 'ک',
			)
		);
	}

	/**
	 * Persian letters to the Arabic forms (for search variants).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function to_arabic_letters( string $text ): string {
		return strtr(
			$text,
			array(
				'ی' => 'ي',
				'ک' => 'ك',
			)
		);
	}

	/**
	 * Tokens of an HTML fragment that are never converted: comments, CDATA,
	 * tags and entities. A tag starts with "<" and a letter, "/", "!" or "?"
	 * and its quoted attribute values may contain ">" (alt="a > b"); a lone
	 * "<" in text ("a < b") is text. A tag with an unbalanced quote falls
	 * back to ending at the first ">".
	 */
	const TOKENS = '/(<!--.*?-->|<!\[CDATA\[.*?\]\]>|<[a-zA-Z\/!?](?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>|<[a-zA-Z\/!?][^>]*>|&(?:#\d+|#x[0-9a-fA-F]+|[a-zA-Z][a-zA-Z0-9]*);)/s';

	/**
	 * Applies a text converter to the text of an HTML fragment only: tags,
	 * attributes, comments, entities' names and the content of RAW_ELEMENTS
	 * are kept byte for byte.
	 *
	 * @param string   $html    HTML fragment.
	 * @param callable $convert function ( string $text ): string.
	 * @return string
	 */
	public static function html( string $html, callable $convert ): string {
		if ( '' === $html ) {
			return $html;
		}
		if ( false === strpos( $html, '<' ) && false === strpos( $html, '&' ) ) {
			return self::outside_urls( $html, $convert );
		}
		$parts = preg_split( self::TOKENS, $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( false === $parts ) {
			return $html;
		}
		$out = '';
		$raw = '';
		foreach ( $parts as $index => $part ) {
			if ( 1 === $index % 2 ) {
				// A tag, comment, CDATA section or entity.
				if ( '' === $raw && 1 === preg_match( '/^<([a-zA-Z][a-zA-Z0-9-]*)[\s>\/]/', $part . ' ', $open ) && in_array( strtolower( $open[1] ), self::RAW_ELEMENTS, true ) && '/>' !== substr( $part, -2 ) ) {
					$raw = strtolower( $open[1] );
				} elseif ( '' !== $raw && 1 === preg_match( '/^<\/([a-zA-Z][a-zA-Z0-9-]*)\s*>$/', $part, $close ) && strtolower( $close[1] ) === $raw ) {
					$raw = '';
				}
				$out .= $part;
				continue;
			}
			$out .= '' === $raw ? self::outside_urls( $part, $convert ) : $part;
		}
		return $out;
	}

	/**
	 * Applies a converter to a text, leaving web addresses and e-mail
	 * addresses written in it as they are (they must stay copyable).
	 *
	 * @param string   $text    Text.
	 * @param callable $convert Converter.
	 * @return string
	 */
	public static function outside_urls( string $text, callable $convert ): string {
		if ( false === strpos( $text, '://' ) && false === strpos( $text, 'www.' ) && false === strpos( $text, '@' ) ) {
			return (string) $convert( $text );
		}
		$pieces = preg_split( '/((?:[a-z][a-z0-9+.-]*:\/\/|www\.)[^\s<>"\']+|[^\s<>"\'@]+@[^\s<>"\'@]+\.[a-z]{2,})/i', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( false === $pieces ) {
			return $text;
		}
		$out = '';
		foreach ( $pieces as $index => $piece ) {
			$out .= 1 === $index % 2 ? $piece : (string) $convert( $piece );
		}
		return $out;
	}
}
