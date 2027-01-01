<?php
/**
 * Cart Quantity Limits: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'cart-quantity-limits',
	'class'    => 'Optikit\\Modules\\Cart_Quantity_Limits',
	'file'     => __DIR__ . '/class-cart-quantity-limits.php',
	'category' => 'woocommerce',
	'subgroup' => 'store',
	'requires' => array(
		'plugins' => array( 'woocommerce' => '8.9' ),
	),
	// Classic cart and checkout (front end, wc-ajax), admin-ajax add to cart, Store API (block cart and checkout), product edit screen, orders created over REST/CLI go through the cart checks only when they use the cart.
	'contexts' => array( 'all' ),
	'version'  => '1.0.0',
	'docs_url' => 'https://github.com/DediData/OptiKit/blob/main/docs/adr/0059-woocommerce-store-modules.md',
	'settings' => array(
		'max_quantity' => array(
			'type'    => 'int',
			'default' => 12,
			'min'     => 1,
			'max'     => 9999,
		),
		'count_by'     => array(
			'type'    => 'select',
			'choices' => array( 'product', 'variation' ),
			'default' => 'product',
		),
		'per_product'  => array(
			'type'    => 'bool',
			'default' => true,
		),
	),
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Cart Quantity Limits', 'optikit' ),
			'description' => __( 'Limits how many of each product a customer can buy in one order (12 by default). Checked when adding to the cart, when changing quantities and again at checkout, on the classic and the block cart and checkout. Products can have their own limit.', 'optikit' ),
			'settings'    => array(
				'max_quantity' => __( 'Maximum quantity of each product per order', 'optikit' ),
				'count_by'     => __( 'Variations of a variable product', 'optikit' ),
				'per_product'  => __( 'Allow a different limit on each product', 'optikit' ),
			),
			'choices'     => array(
				'count_by' => array(
					'product'   => __( 'Count all variations of a product together', 'optikit' ),
					'variation' => __( 'Count each variation separately', 'optikit' ),
				),
			),
			'help'        => array(
				'count_by'    => __( 'Together: a limit of 12 allows, for example, 8 red and 4 blue shirts. Separately: 12 red and 12 blue.', 'optikit' ),
				'per_product' => __( 'Adds a "Maximum quantity per order" field to the Inventory tab of the product editor. Empty uses the limit above; 0 means no limit for that product.', 'optikit' ),
			),
		);
	},
);
