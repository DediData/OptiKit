<?php
/**
 * Show Empty Categories module (ADR-0059).
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists product subcategories without products in the shop's category
 * display (woocommerce_product_subcategories_hide_empty).
 */
final class Show_Empty_Categories extends Module {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_filter( 'woocommerce_product_subcategories_hide_empty', '__return_false' );
	}
}
