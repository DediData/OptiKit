<?php
/**
 * Disable XML-RPC module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Disables the XML-RPC API, or only its pingback methods.
 */
final class Disable_Xmlrpc extends Module {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_filter( 'xmlrpc_methods', array( $this, 'filter_methods' ) );
		add_filter( 'wp_headers', array( $this, 'remove_pingback_header' ) );
		add_filter( 'pings_open', '__return_false', 9999 );

		if ( 'all' === $this->setting( 'mode' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			remove_action( 'wp_head', 'rsd_link' );
		}
	}

	/**
	 * Removes XML-RPC methods: all of them, or the pingback ones.
	 *
	 * @param mixed $methods Method name => callback.
	 * @return mixed
	 */
	public function filter_methods( $methods ) {
		if ( 'all' === $this->setting( 'mode' ) ) {
			return array();
		}
		if ( is_array( $methods ) ) {
			unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
		}
		return $methods;
	}

	/**
	 * Removes the X-Pingback response header.
	 *
	 * @param mixed $headers Response headers.
	 * @return mixed
	 */
	public function remove_pingback_header( $headers ) {
		if ( is_array( $headers ) ) {
			unset( $headers['X-Pingback'] );
		}
		return $headers;
	}
}
