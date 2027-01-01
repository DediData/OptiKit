<?php
/**
 * Spam Shield: writing systems of a text and of the site language (R140, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts the letters of a text per writing system (Unicode script) and tells
 * which share is written in scripts the site does not expect. Pure: no
 * WordPress, no database.
 */
final class Scripts {

	/**
	 * Supported scripts: setting value => PCRE script class(es).
	 */
	const PATTERNS = array(
		'latin'      => '\p{Latin}',
		'arabic'     => '\p{Arabic}',
		'cyrillic'   => '\p{Cyrillic}',
		'greek'      => '\p{Greek}',
		'hebrew'     => '\p{Hebrew}',
		'armenian'   => '\p{Armenian}',
		'georgian'   => '\p{Georgian}',
		'devanagari' => '\p{Devanagari}',
		'bengali'    => '\p{Bengali}',
		'tamil'      => '\p{Tamil}',
		'thai'       => '\p{Thai}',
		'han'        => '\p{Han}',
		'japanese'   => '\p{Hiragana}\p{Katakana}',
		'hangul'     => '\p{Hangul}',
		'ethiopic'   => '\p{Ethiopic}',
	);

	/**
	 * Scripts of a language beyond Latin (language code => scripts). Latin is
	 * always allowed (addresses, brand names, code).
	 */
	const LANGUAGES = array(
		'ar'  => array( 'arabic' ),
		'arq' => array( 'arabic' ),
		'ary' => array( 'arabic' ),
		'azb' => array( 'arabic' ),
		'ckb' => array( 'arabic' ),
		'fa'  => array( 'arabic' ),
		'haz' => array( 'arabic' ),
		'ps'  => array( 'arabic' ),
		'prs' => array( 'arabic' ),
		'sd'  => array( 'arabic' ),
		'skr' => array( 'arabic' ),
		'ug'  => array( 'arabic' ),
		'ur'  => array( 'arabic' ),
		'ru'  => array( 'cyrillic' ),
		'uk'  => array( 'cyrillic' ),
		'bg'  => array( 'cyrillic' ),
		'be'  => array( 'cyrillic' ),
		'sr'  => array( 'cyrillic' ),
		'mk'  => array( 'cyrillic' ),
		'kk'  => array( 'cyrillic' ),
		'ky'  => array( 'cyrillic' ),
		'mn'  => array( 'cyrillic' ),
		'tg'  => array( 'cyrillic' ),
		'tt'  => array( 'cyrillic' ),
		'el'  => array( 'greek' ),
		'he'  => array( 'hebrew' ),
		'yi'  => array( 'hebrew' ),
		'hy'  => array( 'armenian' ),
		'ka'  => array( 'georgian' ),
		'hi'  => array( 'devanagari' ),
		'mr'  => array( 'devanagari' ),
		'ne'  => array( 'devanagari' ),
		'bn'  => array( 'bengali' ),
		'ta'  => array( 'tamil' ),
		'th'  => array( 'thai' ),
		'zh'  => array( 'han' ),
		'ja'  => array( 'han', 'japanese' ),
		'ko'  => array( 'hangul', 'han' ),
		'am'  => array( 'ethiopic' ),
	);

	/**
	 * Letters per script; `other` counts letters of scripts not listed.
	 *
	 * @param string $text Text.
	 * @return array<string, int>
	 */
	public static function counts( string $text ): array {
		$counts = array();
		$total  = (int) preg_match_all( '/\p{L}/u', $text );
		$known  = 0;
		foreach ( self::PATTERNS as $script => $class ) {
			$found = (int) preg_match_all( '/[' . $class . ']/u', $text );
			if ( $found > 0 ) {
				$counts[ $script ] = $found;
				$known            += $found;
			}
		}
		if ( $total > $known ) {
			$counts['other'] = $total - $known;
		}
		return $counts;
	}

	/**
	 * Default allowed scripts for a locale: Latin plus the language's own.
	 *
	 * @param string $locale Locale such as fa_IR or en_US.
	 * @return array<int, string>
	 */
	public static function for_locale( string $locale ): array {
		$language = strtolower( (string) preg_replace( '/[_-].*$/', '', $locale ) );
		$scripts  = array( 'latin' );
		if ( isset( self::LANGUAGES[ $language ] ) ) {
			$scripts = array_merge( $scripts, self::LANGUAGES[ $language ] );
		}
		return array_values( array_unique( $scripts ) );
	}

	/**
	 * Share (0..1) of the letters written in scripts that are not allowed;
	 * 0 for texts with fewer than `$min_letters` letters (names, short words).
	 *
	 * @param string             $text        Text.
	 * @param array<int, string> $allowed     Allowed scripts.
	 * @param int                $min_letters Letters needed before the share counts.
	 * @return float
	 */
	public static function foreign_share( string $text, array $allowed, int $min_letters = 8 ): float {
		$counts = self::counts( $text );
		$total  = array_sum( $counts );
		if ( $total < max( 1, $min_letters ) ) {
			return 0.0;
		}
		$foreign = 0;
		foreach ( $counts as $script => $count ) {
			if ( ! in_array( $script, $allowed, true ) ) {
				$foreign += $count;
			}
		}
		return $foreign / $total;
	}
}
