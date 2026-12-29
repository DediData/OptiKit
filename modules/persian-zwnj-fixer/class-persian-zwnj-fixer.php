<?php
/**
 * Persian Half-Space (ZWNJ) Fixer module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\I18n\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replaces a space with a ZERO WIDTH NON-JOINER (U+200C) in common Persian
 * patterns, in the display layer only (ADR-0024): text nodes of whitelisted
 * front-end hooks (Display), never attributes, URLs, code or stored data.
 *
 * The rules are deliberately conservative (ADR-0031): each needs Persian
 * letters on both sides and a word boundary after the suffix, so Latin text,
 * digits and words that merely start with the same letters are untouched.
 */
final class Persian_Zwnj_Fixer extends Module {

	const ZWNJ = "\u{200C}";

	/**
	 * A Persian/Arabic-script letter (not a digit or punctuation).
	 */
	const LETTER = '(?:(?=\p{Arabic})\p{L})';

	/**
	 * End of a word: not followed by another letter or mark.
	 */
	const END = '(?![\p{L}\p{M}\x{200C}])';

	/**
	 * Start of a word: not preceded by a letter, mark or ZWNJ.
	 */
	const START = '(?<![\p{L}\p{M}\x{200C}])';

	/**
	 * Adjectives after "می" that show it is the noun "wine" (جام می ناب), not
	 * the verb prefix. Compounds such as می‌خانه are written with a half-space
	 * anyway, so they are not listed.
	 */
	const NOT_VERBS = '(?:ناب|گلگون|کهنه|لعل|ارغوانی|سرخ|صاف)';

	/**
	 * Adds the converter to the chosen display areas.
	 *
	 * @return void
	 */
	public function boot(): void {
		$rules = array_map( 'strval', (array) $this->setting( 'rules' ) );
		if ( array() === $rules ) {
			return;
		}
		Display::add(
			'persian-zwnj-fixer',
			array_map( 'strval', (array) $this->setting( 'areas' ) ),
			static function ( string $text ) use ( $rules ): string {
				return self::fix( $text, $rules );
			}
		);
	}

	/**
	 * Fixes half-spaces in plain text.
	 *
	 * @param string             $text  Text (not HTML; Display passes text nodes).
	 * @param array<int, string> $rules Rule ids: prefixes, plurals, comparatives, endings, cleanup.
	 * @return string
	 */
	public static function fix( string $text, array $rules ): string {
		// Fast exit: nothing to do without Arabic-script letters and a space or ZWNJ.
		if ( '' === $text || 1 !== preg_match( '/[\x{0600}-\x{06FF}]/u', $text ) ) {
			return $text;
		}
		$z        = self::ZWNJ;
		$patterns = array();
		if ( in_array( 'cleanup', $rules, true ) ) {
			// Spaces around a ZWNJ, and repeated ZWNJs, between Persian letters.
			$patterns[ '/(' . self::LETTER . ')[ \x{00A0}]*\x{200C}[\x{200C} \x{00A0}]*(?=' . self::LETTER . ')/u' ] = '$1' . $z;
		}
		if ( in_array( 'prefixes', $rules, true ) ) {
			// می / نمی (also with the Arabic ي) + space + a verb of at least two letters: می شود, نمی توان.
			// Not before words that follow می meaning "wine" (جام می ناب).
			$patterns[ '/' . self::START . '(ن?م[یي]) +(?!' . self::NOT_VERBS . self::END . ')(?=' . self::LETTER . '{2})/u' ] = '$1' . $z;
		}
		if ( in_array( 'plurals', $rules, true ) ) {
			// Word of at least two letters + ها / های / هایی / هایم … at the end of a word.
			$patterns[ '/(' . self::LETTER . '{2}) +(ها(?:ی(?:ی|م|ت|ش|مان|تان|شان)?)?)' . self::END . '/u' ] = '$1' . $z . '$2';
		}
		if ( in_array( 'comparatives', $rules, true ) ) {
			// Adjective of at least two letters + تر / ترین. Off by default (ADR-0051): تر alone also means "wet" (دستمال تر).
			$patterns[ '/(' . self::LETTER . '{2}) +(تر(?:ین)?)' . self::END . '/u' ] = '$1' . $z . '$2';
		}
		if ( in_array( 'endings', $rules, true ) ) {
			// A word of at least three letters ending in ه (not هه) + ام / ای / ایم / اید / اند: رفته ام, خانه ای.
			$patterns[ '/(' . self::LETTER . '{2}(?<!ه)ه) +(ام|ای|ایم|اید|اند)' . self::END . '/u' ] = '$1' . $z . '$2';
		}
		if ( array() === $patterns ) {
			return $text;
		}
		$out = preg_replace( array_keys( $patterns ), array_values( $patterns ), $text );
		return is_string( $out ) ? $out : $text;
	}
}
