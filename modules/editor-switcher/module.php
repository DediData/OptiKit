<?php
/**
 * Editor Switcher: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'editor-switcher',
	'class'    => 'Optikit\\Modules\\Editor_Switcher',
	'file'     => __DIR__ . '/class-editor-switcher.php',
	'category' => 'editor',
	// Edit screens, lists, profiles (admin) and Quick Edit rows (AJAX); nothing on the front end (ADR-0061).
	'contexts' => array( 'admin', 'ajax' ),
	'docs_url' => 'https://github.com/DediData/OptiKit/blob/main/docs/adr/0061-editor-modules.md',
	'settings' => array(
		'default_editor' => array(
			'type'    => 'select',
			'choices' => array( 'classic', 'block' ),
			'default' => 'classic',
		),
		'post_types'     => array(
			'type'    => 'map',
			'choices' => array( 'default', 'classic', 'block' ),
			'default' => array(),
			'keys'    => array( \Optikit\Editor\Native::class, 'block_post_types' ),
		),
		'allow_switch'   => array(
			'type'    => 'bool',
			'default' => true,
			'section' => 'users',
		),
		'remember'       => array(
			'type'    => 'bool',
			'default' => true,
			'section' => 'users',
			'show_if' => array( 'allow_switch' => true ),
		),
		'role_lock'      => array(
			'type'    => 'map',
			'choices' => array( 'none', 'classic', 'block' ),
			'default' => array(),
			'section' => 'roles',
			'keys'    => array( \Optikit\Editor\Native::class, 'roles' ),
		),
	),
	// Classic Editor or Disable Gutenberg active (R147): say so, also while the module is off.
	'card'     => static function ( bool $enabled = true ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Shown on and off.
		return \Optikit\Editor\Overlap::card( 'editor-switcher' );
	},
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Editor Switcher', 'optikit' ),
			'description' => __( 'Choose the classic or the block editor for the whole site, per post type and per role, and let users switch per post: "Edit (Classic)" and "Edit (Block)" links in the lists, a switch in both editors, a default in each user\'s profile and the last editor remembered per post. Posts that contain blocks open in the block editor and warn before the classic editor opens them.', 'optikit' ),
			'settings'    => array(
				'default_editor' => __( 'Default editor for the site', 'optikit' ),
				'post_types'     => __( 'Editor per post type', 'optikit' ),
				'allow_switch'   => __( 'Let users switch editors', 'optikit' ),
				'remember'       => __( 'Open each post in the editor it was last edited in', 'optikit' ),
				'role_lock'      => __( 'Lock the editor for roles', 'optikit' ),
			),
			'choices'     => array(
				'default_editor' => array(
					'classic' => __( 'Classic editor', 'optikit' ),
					'block'   => __( 'Block editor', 'optikit' ),
				),
				'post_types'     => array(
					'default' => __( 'Site default', 'optikit' ),
					'classic' => __( 'Classic editor', 'optikit' ),
					'block'   => __( 'Block editor', 'optikit' ),
				),
				'role_lock'      => array(
					'none'    => __( 'Not locked', 'optikit' ),
					'classic' => __( 'Always the classic editor', 'optikit' ),
					'block'   => __( 'Always the block editor', 'optikit' ),
				),
			),
			'help'        => array(
				'post_types'   => __( 'Only post types that support the block editor are listed (WooCommerce products only when the block editor is enabled for them).', 'optikit' ),
				'allow_switch' => __( 'Adds the switch links and a "Default editor" choice to each user\'s profile. Users who may switch can still open a post in the other editor. Existing posts that contain blocks open in the block editor unless the classic editor is chosen for them.', 'optikit' ),
				'role_lock'    => __( 'A locked role always gets that editor and sees no switch. When a user\'s roles disagree, the classic editor wins.', 'optikit' ),
			),
			'sections'    => array(
				'users' => __( 'Switching', 'optikit' ),
				'roles' => __( 'Roles', 'optikit' ),
			),
		);
	},
);
