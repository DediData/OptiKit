<?php
/**
 * Loads a real WordPress install with OptiKit active (ADR-0017).
 *
 * OPTIKIT_WP_PATH must point at a disposable development site: the tests
 * change OptiKit's options and restore them afterwards.
 *
 * @package Optikit
 */

$optikit_wp = getenv( 'OPTIKIT_WP_PATH' );
if ( ! is_string( $optikit_wp ) || ! is_readable( rtrim( $optikit_wp, '/' ) . '/wp-load.php' ) ) {
	fwrite( STDERR, "Set OPTIKIT_WP_PATH to a WordPress install with OptiKit active.\n" );
	exit( 1 );
}
$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
require rtrim( $optikit_wp, '/' ) . '/wp-load.php';
if ( ! function_exists( 'optikit' ) ) {
	fwrite( STDERR, "OptiKit is not active on that site.\n" );
	exit( 1 );
}
require __DIR__ . '/Test_Case.php';
