<?php
/**
 * Disable XML-RPC: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'disable-xmlrpc',
	'class'    => 'Optikit\\Modules\\Disable_Xmlrpc',
	'file'     => __DIR__ . '/class-disable-xmlrpc.php',
	'category' => 'security',
	// XML-RPC requests are not admin requests, so they count as frontend; "all" also hides the discovery links everywhere.
	'contexts' => array( 'all' ),
	'settings' => array(
		'mode' => array(
			'type'    => 'enum',
			'choices' => array( 'all', 'pingbacks' ),
			'default' => 'all',
		),
	),
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Disable XML-RPC', 'optikit' ),
			'description' => __( 'Turns off the legacy XML-RPC API (xmlrpc.php), a common target for brute-force and pingback attacks. Keep it on only if an app such as Jetpack or the old mobile apps needs it.', 'optikit' ),
			'settings'    => array(
				'mode' => __( 'What to disable', 'optikit' ),
			),
			'choices'     => array(
				'mode' => array(
					'all'       => __( 'The whole XML-RPC API', 'optikit' ),
					'pingbacks' => __( 'Pingbacks only', 'optikit' ),
				),
			),
		);
	},
);
