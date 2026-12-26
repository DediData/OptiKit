<?php
/**
 * Persian Letters: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'persian-letters',
	'class'     => 'Optikit\\Modules\\Persian_Letters',
	'file'      => __DIR__ . '/class-persian-letters.php',
	'category'  => 'localization',
	'subgroup'  => 'letters',
	'languages' => array( 'fa' ),
	// Display conversions and search run on the front end; search also on admin list screens.
	'contexts'  => array( 'frontend', 'admin' ),
	'settings'  => array(
		'display' => array(
			'type'    => 'bool',
			'default' => true,
		),
		'search'  => array(
			'type'    => 'bool',
			'default' => true,
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Persian Letters', 'optikit' ),
			'description' => __( 'Shows the Arabic letters ي and ك as the Persian ی and ک in visible text, and makes search find words written with either form. Your saved content is not changed.', 'optikit' ),
			'settings'    => array(
				'display' => __( 'Show ی and ک instead of ي and ك in posts, titles, excerpts, comments, categories and tags', 'optikit' ),
				'search'  => __( 'Search finds both forms (site search and admin lists)', 'optikit' ),
			),
			'help'        => array(
				'display' => __( 'Only the letters ي and ك are changed; ة and other letters stay. Links, attributes and code are left as they are.', 'optikit' ),
			),
		);
	},
);
