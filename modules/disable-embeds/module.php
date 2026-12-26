<?php
/**
 * Disable Embeds: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'disable-embeds',
	'class'    => 'Optikit\\Modules\\Disable_Embeds',
	'file'     => __DIR__ . '/class-disable-embeds.php',
	'category' => 'performance',
	// Rewrite rules can be rebuilt on any request, so the rule filter must always be present.
	'contexts' => array( 'all' ),
	'settings' => array(
		'external'      => array(
			'type'    => 'bool',
			'default' => true,
		),
		'rest_endpoint' => array(
			'type'    => 'bool',
			'default' => false,
		),
	),
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Disable Embeds', 'optikit' ),
			'description' => __( 'Stops other sites from embedding your posts: removes the oEmbed discovery links, the wp-embed script, the /embed/ addresses and the embed button in the classic editor.', 'optikit' ),
			'settings'    => array(
				'external'      => __( 'Keep embedding content from other sites (YouTube, Vimeo, X and other providers)', 'optikit' ),
				'rest_endpoint' => __( 'Also remove the oEmbed REST API endpoint', 'optikit' ),
			),
			'help'        => array(
				'external'      => __( 'Turn off to also stop pasted links from turning into embedded videos and posts; they stay plain links.', 'optikit' ),
				'rest_endpoint' => __( 'The block editor uses this endpoint to preview embeds. Leave it off if you embed content from other sites.', 'optikit' ),
			),
		);
	},
);
