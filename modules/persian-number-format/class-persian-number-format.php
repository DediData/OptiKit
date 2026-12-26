<?php
/**
 * Persian Digits in Formatted Numbers module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\I18n\Digits;
use Optikit\I18n\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Filters number_format_i18n() (display layer, ADR-0024): Persian digits and,
 * optionally, the Persian separators, only on requests that show pages to
 * people (Display::is_display_request(): no REST/JSON, AJAX, feeds, cron,
 * WP-CLI, sitemaps) and, only when the admin option is on, on admin screens
 * (never in admin AJAX). Risk (documented in FEATURES.md): a plugin that
 * prints a formatted number into an attribute or a form value, or parses it
 * back, sees Persian digits on the pages where this runs.
 */
final class Persian_Number_Format extends Module {

	/**
	 * Adds the filter.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( is_admin() && ! $this->setting( 'admin' ) ) {
			return;
		}
		add_filter( 'number_format_i18n', array( $this, 'format' ), 20, 3 );
	}

	/**
	 * Filter of number_format_i18n().
	 *
	 * With the separators option the number is formatted again from the
	 * original value with ٬ and ٫ (some locales use the same character for
	 * both, so the formatted string cannot be mapped back reliably).
	 *
	 * @param mixed $formatted Formatted number.
	 * @param mixed $number    The number.
	 * @param mixed $decimals  Decimals.
	 * @return mixed
	 */
	public function format( $formatted, $number = null, $decimals = 0 ) {
		if ( ! is_string( $formatted ) || '' === $formatted || ! $this->runs_here() ) {
			return $formatted;
		}
		if ( $this->setting( 'separators' ) && is_numeric( $number ) ) {
			$formatted = number_format( (float) $number, max( 0, absint( $decimals ) ), '٫', '٬' );
		}
		return Digits::to_persian( $formatted );
	}

	/**
	 * Whether this request shows pages to people (the admin only with its option, never AJAX).
	 *
	 * @return bool
	 */
	private function runs_here(): bool {
		if ( is_admin() ) {
			return ! wp_doing_ajax() && ! ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) && (bool) $this->setting( 'admin' );
		}
		return Display::is_display_request();
	}
}
