<?php
/**
 * Price Label: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'price-label',
	'class'    => 'Optikit\\Modules\\Price_Label',
	'file'     => __DIR__ . '/class-price-label.php',
	'category' => 'woocommerce',
	'subgroup' => 'store',
	// Universal (ADR-0056, ADR-0059): the default text is translated, so a Persian site gets «قیمت:» without a setting.
	'requires' => array(
		'plugins' => array( 'woocommerce' => '8.9' ),
	),
	// Store pages, wc-ajax variation prices (front end), quick views over admin-ajax, Store API product responses.
	'contexts' => array( 'frontend', 'ajax', 'rest' ),
	'docs_url' => 'https://github.com/DediData/OptiKit/blob/main/docs/adr/0059-woocommerce-store-modules.md',
	'settings' => array(
		'text'  => array(
			'type'       => 'string',
			'default'    => '',
			'max_length' => 60,
		),
		'where' => array(
			'type'    => 'select',
			'choices' => array( 'both', 'single', 'lists' ),
			'default' => 'both',
		),
	),
	'labels'   => static function (): array {
		return array(
			'name'         => __( 'Price Label', 'optikit' ),
			'description'  => __( 'Shows a short label such as "Price:" before WooCommerce product prices, on the product page, in product lists or both. Products without a price get no label.', 'optikit' ),
			'settings'     => array(
				'text'  => __( 'Label text', 'optikit' ),
				'where' => __( 'Show it on', 'optikit' ),
			),
			'choices'      => array(
				'where' => array(
					'both'   => __( 'Product pages and product lists', 'optikit' ),
					'single' => __( 'Product pages only', 'optikit' ),
					'lists'  => __( 'Product lists only (shop, categories, related products, blocks)', 'optikit' ),
				),
			),
			'placeholders' => array(
				'text' => __( 'Price:', 'optikit' ),
			),
			'help'         => array(
				'text' => __( 'Leave empty to use "Price:" in the site language.', 'optikit' ),
			),
		);
	},
);
