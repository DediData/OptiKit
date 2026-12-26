<?php
/**
 * Clean Head: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'clean-head',
	'class'    => 'Optikit\\Modules\\Clean_Head',
	'file'     => __DIR__ . '/class-clean-head.php',
	'category' => 'cleanup',
	'contexts' => array( 'frontend' ),
	'settings' => array(
		'rest_link' => array(
			'type'    => 'bool',
			'default' => false,
		),
	),
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Clean Head', 'optikit' ),
			'description' => __( 'Removes rarely used links from the <head> of every page: Really Simple Discovery (RSD), Windows Live Writer manifest, shortlink (tag and HTTP header) and previous/next post links.', 'optikit' ),
			'settings'    => array(
				'rest_link' => __( 'Also remove the REST API discovery link (tag and HTTP header)', 'optikit' ),
			),
			'help'        => array(
				'rest_link' => __( 'The REST API keeps working; only the link that announces its address is removed.', 'optikit' ),
			),
		);
	},
);
