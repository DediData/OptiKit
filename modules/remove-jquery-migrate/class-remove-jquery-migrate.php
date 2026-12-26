<?php
/**
 * Remove jQuery Migrate module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes jquery-migrate from the dependencies of the `jquery` handle; the
 * `jquery-core` script is untouched.
 */
final class Remove_Jquery_Migrate extends Module {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( is_admin() && ! $this->setting( 'admin' ) ) {
			return;
		}
		add_action( 'wp_default_scripts', array( $this, 'remove_migrate' ), 100 );
	}

	/**
	 * Drops jquery-migrate from the `jquery` dependencies.
	 *
	 * @param mixed $scripts Script registry.
	 * @return void
	 */
	public function remove_migrate( $scripts ): void {
		if ( ! $scripts instanceof \WP_Scripts || ! isset( $scripts->registered['jquery'] ) ) {
			return;
		}
		$jquery       = $scripts->registered['jquery'];
		$jquery->deps = array_values( array_diff( (array) $jquery->deps, array( 'jquery-migrate' ) ) );
	}
}
