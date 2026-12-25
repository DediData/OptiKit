<?php
/**
 * Disable Emojis: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'disable-emojis',
	'class'    => 'Optikit\\Modules\\Disable_Emojis',
	'file'     => __DIR__ . '/class-disable-emojis.php',
	'category' => 'performance',
	'contexts' => array( 'all' ),
	'settings' => array(
		'remove_dns_prefetch' => array(
			'type'    => 'bool',
			'default' => true,
		),
	),
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Disable Emojis', 'optikit' ),
			'description' => __( 'Removes the WordPress emoji detection script and styles from every page, feed and email. Browsers still show emojis natively.', 'optikit' ),
			'settings'    => array(
				'remove_dns_prefetch' => __( 'Also remove the emoji CDN DNS prefetch hint (added by older WordPress versions)', 'optikit' ),
			),
		);
	},
);
