<?php
/**
 * Block Editor Cleanup: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'block-editor-cleanup',
	'class'    => 'Optikit\\Modules\\Block_Editor_Cleanup',
	'file'     => __DIR__ . '/class-block-editor-cleanup.php',
	'category' => 'editor',
	// Editor screens (admin) and the pattern routes the editor calls (REST) (ADR-0061).
	'contexts' => array( 'admin', 'rest' ),
	'docs_url' => 'https://github.com/DediData/OptiKit/blob/main/docs/adr/0061-editor-modules.md',
	'settings' => array(
		'no_fullscreen'      => array(
			'type'    => 'bool',
			'default' => true,
		),
		'no_block_directory' => array(
			'type'    => 'bool',
			'default' => true,
		),
		'no_remote_patterns' => array(
			'type'    => 'bool',
			'default' => true,
		),
		'no_openverse'       => array(
			'type'    => 'bool',
			'default' => true,
		),
		'code_editor_admins' => array(
			'type'    => 'bool',
			'default' => false,
		),
	),
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Block Editor Cleanup', 'optikit' ),
			'description' => __( 'Small, safe tweaks for the block editor, each with its own switch: open it without fullscreen mode and the welcome guide, hide the Block Directory, skip the patterns loaded from WordPress.org, remove the Openverse media tab and keep the Code editor for administrators.', 'optikit' ),
			'settings'    => array(
				'no_fullscreen'      => __( 'Open the editor without fullscreen mode and the welcome guide', 'optikit' ),
				'no_block_directory' => __( 'Hide the Block Directory (installing blocks from the inserter)', 'optikit' ),
				'no_remote_patterns' => __( 'Do not load patterns from the WordPress.org Pattern Directory', 'optikit' ),
				'no_openverse'       => __( 'Remove the Openverse tab from the media inserter', 'optikit' ),
				'code_editor_admins' => __( 'Only administrators can use the Code editor', 'optikit' ),
			),
			'help'        => array(
				'no_fullscreen'      => __( 'Only the default changes: each user can still turn fullscreen mode on, and WordPress remembers it.', 'optikit' ),
				'no_block_directory' => __( 'The inserter stops searching WordPress.org for blocks to install: fewer outbound requests and no plugin installs from the editor. Installed blocks are not affected.', 'optikit' ),
				'no_remote_patterns' => __( 'Fewer outbound requests when the inserter opens: faster, more private and quieter on networks that restrict outside connections. Patterns of your theme and plugins and the ones bundled with WordPress stay.', 'optikit' ),
				'no_openverse'       => __( 'Openverse searches an external image service from the editor. Removing the tab means fewer outbound requests (privacy, speed, restricted networks); your own Media Library stays.', 'optikit' ),
				'code_editor_admins' => __( 'Other users edit in the visual editor only; the Code editor and its keyboard shortcut are hidden for them. Users who can manage options keep it.', 'optikit' ),
			),
		);
	},
);
