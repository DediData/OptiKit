<?php
/**
 * Remove jQuery Migrate: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'remove-jquery-migrate',
	'class'    => 'Optikit\\Modules\\Remove_Jquery_Migrate',
	'file'     => __DIR__ . '/class-remove-jquery-migrate.php',
	'category' => 'performance',
	'contexts' => array( 'frontend', 'admin' ),
	'settings' => array(
		'admin' => array(
			'type'    => 'bool',
			'default' => false,
		),
	),
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Remove jQuery Migrate', 'optikit' ),
			'description' => __( 'Stops loading jQuery Migrate, a compatibility layer for old jQuery code, on the front end. jQuery itself still loads when a theme or plugin needs it.', 'optikit' ),
			'settings'    => array(
				'admin' => __( 'Also remove it in the WordPress admin', 'optikit' ),
			),
			'help'        => array(
				'admin' => __( 'Only if every plugin you use works without it; check the browser console for errors after turning this on.', 'optikit' ),
			),
		);
	},
);
