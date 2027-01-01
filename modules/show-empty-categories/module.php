<?php
/**
 * Show Empty Categories: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'show-empty-categories',
	'class'    => 'Optikit\\Modules\\Show_Empty_Categories',
	'file'     => __DIR__ . '/class-show-empty-categories.php',
	'category' => 'woocommerce',
	'subgroup' => 'store',
	'requires' => array(
		'plugins' => array( 'woocommerce' => '8.9' ),
	),
	// Category listings of the shop and category pages (also reloaded over AJAX by some themes).
	'contexts' => array( 'frontend', 'ajax' ),
	'docs_url' => 'https://github.com/DediData/OptiKit/blob/main/docs/adr/0059-woocommerce-store-modules.md',
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Show Empty Categories', 'optikit' ),
			'description' => __( 'Shows product categories that have no products yet on the shop and category pages, when they are set to display categories. WooCommerce hides them by default.', 'optikit' ),
		);
	},
);
