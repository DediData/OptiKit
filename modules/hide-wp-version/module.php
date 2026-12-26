<?php
/**
 * Hide WordPress Version: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'hide-wp-version',
	'class'    => 'Optikit\\Modules\\Hide_Wp_Version',
	'file'     => __DIR__ . '/class-hide-wp-version.php',
	'category' => 'security',
	// Public output only: pages, feeds and the login screen.
	'contexts' => array( 'frontend', 'login' ),
	'settings' => array(
		'asset_versions' => array(
			'type'    => 'bool',
			'default' => true,
		),
	),
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Hide WordPress Version', 'optikit' ),
			'description' => __( 'Removes the WordPress version from the page source: the generator meta tag and the generator line of RSS and Atom feeds.', 'optikit' ),
			'settings'    => array(
				'asset_versions' => __( 'Also remove ?ver= from styles and scripts when it equals the WordPress version', 'optikit' ),
			),
			'help'        => array(
				'asset_versions' => __( 'Version numbers of plugins and themes stay, so their files still refresh after an update. WordPress core files may come from the browser cache for a while after a WordPress update.', 'optikit' ),
			),
		);
	},
);
