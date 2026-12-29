<?php
/**
 * Bootstrap of the unit tests: pure classes, no WordPress and no database
 * (`composer test:unit`). The integration suite (`composer test`) runs the
 * same tests inside a real WordPress too.
 *
 * Only the few WordPress functions the tested classes call are stubbed here,
 * and only when WordPress is not loaded.
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', sys_get_temp_dir() . '/optikit-unit/' );
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}

spl_autoload_register(
	static function ( string $class ): void {
		if ( 0 !== strpos( $class, 'Optikit\\' ) ) {
			return;
		}
		$file = dirname( __DIR__, 2 ) . '/src/' . str_replace( '\\', '/', substr( $class, 8 ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

if ( ! function_exists( 'wp_salt' ) ) {
	function wp_salt( $scheme = 'auth' ) {
		return 'unit-test-salt-' . $scheme;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value, ...$args ) {
		return $value;
	}
}
if ( ! function_exists( 'untrailingslashit' ) ) {
	function untrailingslashit( $value ) {
		return rtrim( (string) $value, '/\\' );
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( (string) $url, $component );
	}
}
if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}
if ( ! function_exists( 'get_option' ) ) {
	$GLOBALS['optikit_unit_options'] = array();
	function get_option( $name, $default = false ) {
		return array_key_exists( $name, $GLOBALS['optikit_unit_options'] ) ? $GLOBALS['optikit_unit_options'][ $name ] : $default;
	}
}
