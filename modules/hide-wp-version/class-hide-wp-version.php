<?php
/**
 * Hide WordPress Version module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes the WordPress version from public output.
 */
final class Hide_Wp_Version extends Module {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		remove_action( 'wp_head', 'wp_generator' );
		// Every generator output (meta tag, RSS, Atom, RDF, comment feeds, OPML) goes through the_generator.
		add_filter( 'the_generator', '__return_empty_string', 100 );
		if ( $this->setting( 'asset_versions' ) ) {
			add_filter( 'style_loader_src', array( $this, 'strip_version' ), 100 );
			add_filter( 'script_loader_src', array( $this, 'strip_version' ), 100 );
		}
	}

	/**
	 * Removes `ver=` from an asset URL when it is exactly the WordPress version.
	 *
	 * @param mixed $src Asset URL.
	 * @return mixed
	 */
	public function strip_version( $src ) {
		if ( ! is_string( $src ) || false === strpos( $src, 'ver=' ) ) {
			return $src;
		}
		$version = isset( $GLOBALS['wp_version'] ) && is_string( $GLOBALS['wp_version'] ) ? $GLOBALS['wp_version'] : '';
		$query   = wp_parse_url( $src, PHP_URL_QUERY );
		if ( '' === $version || ! is_string( $query ) ) {
			return $src;
		}
		parse_str( $query, $args );
		if ( isset( $args['ver'] ) && $version === $args['ver'] ) {
			return remove_query_arg( 'ver', $src );
		}
		return $src;
	}
}
