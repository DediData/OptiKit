<?php
/**
 * Language-scoped modules (ADR-0021).
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A module may declare `languages` (locale codes or prefixes, e.g. `fa` for
 * fa_IR and fa_AF; the pseudo-codes `rtl`, `arab` and `hebr` for language groups, see GROUPS). Such a module is available only when one of its languages
 * is active:
 *
 * - the site language (`get_locale()`, Settings > General, as filtered by
 *   multilingual plugins) counts everywhere;
 * - the current user's admin language (`get_user_locale()`) counts on screens
 *   and actions of that user (Modules tab, REST, WP-CLI with --user) and for
 *   booting on admin and AJAX requests only. Front-end, REST, cron, login and
 *   WP-CLI requests boot by the site language only, so every visitor and every
 *   cached page sees the same behaviour.
 *
 * The plugin-wide option `show_all` ("Show all items", `all_languages`
 * before 1.13.0) makes every language module available everywhere.
 * Since 1.13.0 the language is one dimension of a scope (languages,
 * countries, currencies), see Scope and ADR-0044.
 */
final class Languages {

	/**
	 * Native names of common languages (by language code), shown on badges.
	 */
	const NATIVE = array(
		'ar'  => 'العربية',
		'az'  => 'Azərbaycan dili',
		'ckb' => 'کوردی',
		'de'  => 'Deutsch',
		'en'  => 'English',
		'es'  => 'Español',
		'fa'  => 'فارسی',
		'fr'  => 'Français',
		'he'  => 'עברית',
		'it'  => 'Italiano',
		'ja'  => '日本語',
		'nl'  => 'Nederlands',
		'prs' => 'دری',
		'ps'  => 'پښتو',
		'pt'  => 'Português',
		'ru'  => 'Русский',
		'tr'  => 'Türkçe',
		'ur'  => 'اردو',
		'zh'  => '中文',
	);

	/**
	 * Language codes of right-to-left WordPress locales. The pseudo-code `rtl`
	 * in a module's `languages` matches any of them.
	 */
	const RTL = array( 'ar', 'arq', 'ary', 'azb', 'ckb', 'dv', 'fa', 'haz', 'he', 'ps', 'prs', 'sd', 'skr', 'ug', 'ur', 'yi' );

	/**
	 * Pseudo-codes for groups of languages (≥ 1.6.0): `rtl` (right-to-left),
	 * `arab` (written in the Arabic script) and `hebr` (Hebrew script), after
	 * the ISO 15924 script codes.
	 */
	const GROUPS = array(
		'rtl'  => self::RTL,
		'arab' => array( 'ar', 'arq', 'ary', 'azb', 'ckb', 'fa', 'haz', 'ps', 'prs', 'sd', 'skr', 'ug', 'ur' ),
		'hebr' => array( 'he', 'yi' ),
	);

	/**
	 * Valid language codes from raw metadata: `fa`, `ckb`, `fa_IR`, `de_DE_formal`.
	 *
	 * @param mixed $raw Raw value (string or list).
	 * @return array<int, string>
	 */
	public static function normalize( $raw ): array {
		$codes = array();
		foreach ( (array) $raw as $code ) {
			if ( is_string( $code ) && ( isset( self::GROUPS[ $code ] ) || 1 === preg_match( '/^[a-z]{2,3}(?:_[A-Za-z0-9]{2,12}){0,2}$/', $code ) ) ) {
				$codes[] = $code;
			}
		}
		return array_values( array_unique( $codes ) );
	}

	/**
	 * Whether a locale belongs to one of the codes: equal, or the code is a
	 * prefix followed by `_` (`fa` matches `fa_IR`; `fa_IR` matches only fa_IR
	 * and its variants).
	 *
	 * @param array<int, string> $codes  Language codes.
	 * @param string             $locale Locale, e.g. fa_IR.
	 * @return bool
	 */
	public static function matches( array $codes, string $locale ): bool {
		if ( '' === $locale ) {
			return false;
		}
		foreach ( $codes as $code ) {
			if ( isset( self::GROUPS[ $code ] ) ) {
				if ( self::matches( self::GROUPS[ $code ], $locale ) ) {
					return true;
				}
				continue;
			}
			if ( $locale === $code || 0 === strpos( $locale, $code . '_' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a module with these languages is available.
	 *
	 * @param array<int, string> $codes     The module's languages (empty: general module).
	 * @param bool               $show_all  The "Show all items" option.
	 * @param bool               $with_user Also count the current user's admin language.
	 * @return bool
	 */
	public static function available( array $codes, bool $show_all, bool $with_user ): bool {
		if ( array() === $codes || $show_all ) {
			return true;
		}
		if ( self::matches( $codes, self::site_locale() ) ) {
			return true;
		}
		return $with_user && self::matches( $codes, self::user_locale() );
	}

	/**
	 * Whether the site language is one of the codes.
	 *
	 * @param array<int, string> $codes Language codes.
	 * @return bool
	 */
	public static function site_matches( array $codes ): bool {
		return self::matches( $codes, self::site_locale() );
	}

	/**
	 * The site language.
	 *
	 * @return string
	 */
	public static function site_locale(): string {
		return function_exists( 'get_locale' ) ? (string) get_locale() : '';
	}

	/**
	 * The current user's admin language ('' when nobody is logged in).
	 *
	 * @return string
	 */
	public static function user_locale(): string {
		if ( ! function_exists( 'get_user_locale' ) || ! function_exists( 'wp_get_current_user' ) || ! is_user_logged_in() ) {
			return '';
		}
		return (string) get_user_locale();
	}

	/**
	 * Badge text for a language code, e.g. "فارسی / Persian". Translated
	 * English names that equal the native name are shown once.
	 *
	 * @param string $code Language code.
	 * @return string
	 */
	public static function label( string $code ): string {
		$base    = (string) strtok( $code, '_' );
		$native  = isset( self::NATIVE[ $base ] ) ? self::NATIVE[ $base ] : '';
		$english = self::english_name( $base );
		if ( '' === $native && '' === $english ) {
			$label = $code;
		} elseif ( '' === $native || $native === $english ) {
			$label = $english;
		} elseif ( '' === $english ) {
			$label = $native;
		} else {
			$label = $native . ' / ' . $english;
		}
		if ( $base !== $code ) {
			$label .= ' (' . $code . ')';
		}
		/**
		 * Filters the badge text of a module language.
		 *
		 * @param string $label Text, e.g. "فارسی / Persian".
		 * @param string $code  Language code from the module metadata.
		 */
		return (string) apply_filters( 'optikit_language_label', $label, $code );
	}

	/**
	 * Badge texts of a module's languages.
	 *
	 * @param array<int, string> $codes Language codes.
	 * @return array<int, string>
	 */
	public static function labels( array $codes ): array {
		return array_values( array_map( array( self::class, 'label' ), $codes ) );
	}

	/**
	 * Translatable English name of a language code ('' when unknown).
	 *
	 * @param string $base Language code without region.
	 * @return string
	 */
	private static function english_name( string $base ): string {
		switch ( $base ) {
			case 'ar':
				return _x( 'Arabic', 'language name', 'optikit' );
			case 'az':
				return _x( 'Azerbaijani', 'language name', 'optikit' );
			case 'ckb':
				return _x( 'Central Kurdish', 'language name', 'optikit' );
			case 'de':
				return _x( 'German', 'language name', 'optikit' );
			case 'en':
				return _x( 'English', 'language name', 'optikit' );
			case 'es':
				return _x( 'Spanish', 'language name', 'optikit' );
			case 'fa':
				return _x( 'Persian', 'language name', 'optikit' );
			case 'fr':
				return _x( 'French', 'language name', 'optikit' );
			case 'he':
				return _x( 'Hebrew', 'language name', 'optikit' );
			case 'it':
				return _x( 'Italian', 'language name', 'optikit' );
			case 'ja':
				return _x( 'Japanese', 'language name', 'optikit' );
			case 'nl':
				return _x( 'Dutch', 'language name', 'optikit' );
			case 'ps':
				return _x( 'Pashto', 'language name', 'optikit' );
			case 'pt':
				return _x( 'Portuguese', 'language name', 'optikit' );
			case 'rtl':
				return __( 'Right-to-left languages', 'optikit' );
			case 'arab':
				return __( 'Arabic-script languages', 'optikit' );
			case 'hebr':
				return __( 'Hebrew-script languages', 'optikit' );
			case 'prs':
				return _x( 'Dari', 'language name', 'optikit' );
			case 'ru':
				return _x( 'Russian', 'language name', 'optikit' );
			case 'tr':
				return _x( 'Turkish', 'language name', 'optikit' );
			case 'ur':
				return _x( 'Urdu', 'language name', 'optikit' );
			case 'zh':
				return _x( 'Chinese', 'language name', 'optikit' );
		}
		return '';
	}
}
