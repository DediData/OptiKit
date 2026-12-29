<?php
/**
 * Scopes: languages, countries and currencies of modules and Features (ADR-0044).
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Owner rule (2026-12-29): anything tied to a specific language, country or
 * currency is shown and booted only when that language, country or currency
 * is active. A module or Feature declares its scope in its metadata:
 *
 *     'languages'  => array( 'fa' ),              // ADR-0021 codes and groups
 *     'countries'  => array( 'IR' ),              // ISO 3166-1 alpha-2
 *     'currencies' => array( 'IRR', 'IRT' ),      // ISO 4217 (+ IRHR, IRHT…)
 *
 * Combination: inside one dimension any listed value is enough (OR); every
 * declared dimension must match (AND); an undeclared dimension does not
 * restrict. A declared dimension whose context is unknown (empty) does not
 * match. The plugin-wide option `show_all` makes everything available.
 *
 * Context (one resolver, see context()):
 * - languages:  the site language; plus the current user's admin language on
 *               admin and AJAX requests and on screens/actions of that user;
 * - countries:  the WooCommerce store country when WooCommerce is active,
 *               otherwise the region of the site language (fa_IR → IR);
 * - currencies: the WooCommerce store currency when WooCommerce is active,
 *               otherwise the currencies of the site language's region
 *               (REGION_CURRENCIES: fa_IR → IRR, IRT; ADR-0047);
 * - filter `optikit_scope_context` adds values (e.g. a form plugin's currency).
 */
final class Scope {

	/**
	 * Scope dimensions, in display order.
	 */
	const DIMENSIONS = array( 'languages', 'countries', 'currencies' );

	/**
	 * Resolved contexts of this request, keyed by their inputs (ADR-0052).
	 *
	 * @var array<string, array{languages: array<int, string>, countries: array<int, string>, currencies: array<int, string>}>
	 */
	private static $cache = array();

	/**
	 * Forgets the resolved contexts (after a setting that feeds the
	 * optikit_scope_context filter changed in this request).
	 *
	 * @return void
	 */
	public static function flush(): void {
		self::$cache = array();
	}

	/**
	 * Currencies assumed for a site without WooCommerce, by the region of
	 * the site language (ADR-0047). Only regions OptiKit has items for.
	 */
	const REGION_CURRENCIES = array(
		'IR' => array( 'IRR', 'IRT' ),
	);

	/**
	 * The scope declared in metadata, normalized.
	 *
	 * @param array<string, mixed> $meta Module or Feature metadata.
	 * @return array{languages: array<int, string>, countries: array<int, string>, currencies: array<int, string>}
	 */
	public static function of( array $meta ): array {
		return array(
			'languages'  => Languages::normalize( isset( $meta['languages'] ) ? $meta['languages'] : array() ),
			'countries'  => self::codes( isset( $meta['countries'] ) ? $meta['countries'] : array(), '/^[A-Z]{2}$/' ),
			'currencies' => self::codes( isset( $meta['currencies'] ) ? $meta['currencies'] : array(), '/^[A-Z]{3,4}$/' ),
		);
	}

	/**
	 * Whether metadata declares any scope.
	 *
	 * @param array<string, mixed> $meta Module or Feature metadata.
	 * @return bool
	 */
	public static function is_scoped( array $meta ): bool {
		foreach ( self::of( $meta ) as $values ) {
			if ( array() !== $values ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether an item with this metadata is available here.
	 *
	 * @param array<string, mixed> $meta      Module or Feature metadata.
	 * @param bool                 $show_all  The "Show all items" option.
	 * @param bool                 $with_user Also count the current user's admin language.
	 * @return bool
	 */
	public static function available( array $meta, bool $show_all, bool $with_user ): bool {
		return $show_all || self::matches( self::of( $meta ), self::context( $with_user ) );
	}

	/**
	 * Whether a scope matches a context (AND across declared dimensions, OR inside one).
	 *
	 * @param array<string, array<int, string>> $scope   Normalized scope.
	 * @param array<string, array<int, string>> $context Context from context().
	 * @return bool
	 */
	public static function matches( array $scope, array $context ): bool {
		foreach ( self::DIMENSIONS as $dimension ) {
			$wanted = isset( $scope[ $dimension ] ) ? (array) $scope[ $dimension ] : array();
			if ( array() === $wanted ) {
				continue;
			}
			$active = isset( $context[ $dimension ] ) ? (array) $context[ $dimension ] : array();
			$found  = false;
			foreach ( $active as $value ) {
				if ( 'languages' === $dimension ? Languages::matches( $wanted, (string) $value ) : in_array( (string) $value, $wanted, true ) ) {
					$found = true;
					break;
				}
			}
			if ( ! $found ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * The active languages, countries and currencies.
	 *
	 * @param bool $with_user Also count the current user's admin language.
	 * @return array{languages: array<int, string>, countries: array<int, string>, currencies: array<int, string>}
	 */
	public static function context( bool $with_user ): array {
		$site      = Languages::site_locale();
		$languages = array( $site );
		if ( $with_user ) {
			$languages[] = Languages::user_locale();
		}
		$countries  = array();
		$currencies = array();
		$woo        = self::woocommerce_active();
		// The store's own currency option, not get_woocommerce_currency(): multi-currency plugins
		// filter that per visitor, and a payment in flight must not lose its gateway (ADR-0052).
		$store_currency = $woo ? strtoupper( (string) get_option( 'woocommerce_currency', '' ) ) : '';
		// Per-request cache (ADR-0052): the inputs and the callbacks of the filter make the key.
		$key = implode( '|', array( $with_user ? '1' : '0', implode( ',', $languages ), $woo ? (string) get_option( 'woocommerce_default_country', '' ) : '-', $store_currency, self::filter_signature() ) );
		if ( isset( self::$cache[ $key ] ) ) {
			return self::$cache[ $key ];
		}
		if ( $woo ) {
			$base = (string) get_option( 'woocommerce_default_country', '' );
			if ( '' !== $base ) {
				$countries[] = strtoupper( (string) strtok( $base, ':' ) );
			}
			if ( '' !== $store_currency ) {
				$currencies[] = $store_currency;
			}
		} else {
			$region = self::locale_region( $site );
			if ( '' !== $region ) {
				$countries[] = $region;
				if ( isset( self::REGION_CURRENCIES[ $region ] ) ) {
					$currencies = self::REGION_CURRENCIES[ $region ];
				}
			}
		}
		/**
		 * Filters the active languages (locales), countries and currencies
		 * used to decide which modules and Features are available (ADR-0044).
		 * A consumer that is not WooCommerce (e.g. a form plugin charging in
		 * tomans) adds its currency here.
		 *
		 * @param array<string, array<int, string>> $context   Context: languages (locales), countries, currencies.
		 * @param bool                               $with_user Whether the user's admin language counts.
		 */
		$context = (array) apply_filters(
			'optikit_scope_context',
			array(
				'languages'  => $languages,
				'countries'  => $countries,
				'currencies' => $currencies,
			),
			$with_user
		);
		$result  = array(
			'languages'  => array_values( array_unique( array_filter( array_map( 'strval', isset( $context['languages'] ) ? (array) $context['languages'] : array() ) ) ) ),
			'countries'  => self::codes( isset( $context['countries'] ) ? $context['countries'] : array(), '/^[A-Z]{2}$/' ),
			'currencies' => self::codes( isset( $context['currencies'] ) ? $context['currencies'] : array(), '/^[A-Z]{3,4}$/' ),
		);
		if ( count( self::$cache ) > 20 ) {
			self::$cache = array();
		}
		self::$cache[ $key ] = $result;
		return $result;
	}

	/**
	 * Identifies the callbacks currently hooked to optikit_scope_context, so
	 * the cache never outlives an added or removed filter.
	 *
	 * @return string
	 */
	private static function filter_signature(): string {
		global $wp_filter;
		if ( ! isset( $wp_filter['optikit_scope_context'] ) || ! $wp_filter['optikit_scope_context'] instanceof \WP_Hook ) {
			return '';
		}
		$ids = array();
		foreach ( $wp_filter['optikit_scope_context']->callbacks as $priority => $callbacks ) {
			$ids[] = $priority . ':' . implode( ',', array_keys( (array) $callbacks ) );
		}
		return md5( implode( ';', $ids ) );
	}

	/**
	 * Whether the scope matches the site alone (site language, store country
	 * and currency), without the user's admin language or "Show all items".
	 *
	 * @param array<string, mixed> $meta Module or Feature metadata.
	 * @return bool
	 */
	public static function site_matches( array $meta ): bool {
		return self::matches( self::of( $meta ), self::context( false ) );
	}

	/**
	 * Badge texts of a scope: one per language and country, one for the currencies.
	 *
	 * @param array<string, mixed> $meta Module or Feature metadata.
	 * @return array<int, string>
	 */
	public static function labels( array $meta ): array {
		$scope  = self::of( $meta );
		$labels = Languages::labels( $scope['languages'] );
		foreach ( $scope['countries'] as $country ) {
			$labels[] = self::country_label( $country );
		}
		if ( array() !== $scope['currencies'] ) {
			$labels[] = implode( ' · ', $scope['currencies'] );
		}
		return $labels;
	}

	/**
	 * Translated country name with its code, e.g. "Iran (IR)".
	 *
	 * @param string $code ISO 3166-1 alpha-2 code.
	 * @return string
	 */
	public static function country_label( string $code ): string {
		switch ( $code ) {
			case 'IR':
				$name = _x( 'Iran', 'country name', 'optikit' );
				break;
			case 'AF':
				$name = _x( 'Afghanistan', 'country name', 'optikit' );
				break;
			default:
				$name = '';
		}
		$label = '' === $name ? $code : $name . ' (' . $code . ')';
		/**
		 * Filters the badge text of a country in a scope.
		 *
		 * @param string $label Text, e.g. "Iran (IR)".
		 * @param string $code  Country code.
		 */
		return (string) apply_filters( 'optikit_country_label', $label, $code );
	}

	/**
	 * Whether WooCommerce is loaded.
	 *
	 * @return bool
	 */
	public static function woocommerce_active(): bool {
		return class_exists( 'WooCommerce', false );
	}

	/**
	 * Country part of a locale: fa_IR → IR, de_DE_formal → DE, fa → ''.
	 *
	 * @param string $locale Locale.
	 * @return string
	 */
	public static function locale_region( string $locale ): string {
		$parts = explode( '_', $locale );
		return isset( $parts[1] ) && 1 === preg_match( '/^[A-Z]{2}$/', $parts[1] ) ? $parts[1] : '';
	}

	/**
	 * Valid upper-case codes from raw metadata.
	 *
	 * @param mixed  $raw     Raw value (string or list).
	 * @param string $pattern Pattern a code must match.
	 * @return array<int, string>
	 */
	private static function codes( $raw, string $pattern ): array {
		$codes = array();
		foreach ( (array) $raw as $code ) {
			if ( is_string( $code ) ) {
				$code = strtoupper( trim( $code ) );
				if ( 1 === preg_match( $pattern, $code ) ) {
					$codes[] = $code;
				}
			}
		}
		return array_values( array_unique( $codes ) );
	}
}
