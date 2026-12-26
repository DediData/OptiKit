<?php
/**
 * Disable Self Pingbacks: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'disable-self-pingbacks',
	'class'    => 'Optikit\\Modules\\Disable_Self_Pingbacks',
	'file'     => __DIR__ . '/class-disable-self-pingbacks.php',
	'category' => 'cleanup',
	// Pings are sent by WP-Cron, which may run inside any request.
	'contexts' => array( 'all' ),
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Disable Self Pingbacks', 'optikit' ),
			'description' => __( 'Stops WordPress from sending a pingback to your own site when a post links to another of your posts, so no "pingback" comments from yourself appear.', 'optikit' ),
		);
	},
);
