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
		if ( 'all' === $this->setting( 'mode' ) && defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			$this->deny_request();
		}
		add_filter( 'xmlrpc_methods', array( $this, 'filter_methods' ) );
		add_filter( 'wp_headers', array( $this, 'remove_pingback_header' ) );
		add_filter( 'pings_open', '__return_false', 9999 );

		if ( 'all' === $this->setting( 'mode' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			remove_action( 'wp_head', 'rsd_link' );
		}
	}

	/**
	 * "all" mode, request to xmlrpc.php: answer 403 at once, before WordPress
	 * builds the XML-RPC server (cheaper under brute-force traffic). The text is
	 * not translated: this runs on plugins_loaded, before translations load.
	 *
	 * @return void
	 */
	private function deny_request(): void {
		if ( ! headers_sent() ) {
			status_header( 403 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			nocache_headers();
		}
		echo 'XML-RPC services are disabled on this site.';
		exit;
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
