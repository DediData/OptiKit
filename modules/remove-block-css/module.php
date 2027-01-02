<?php
/**
 * Remove Block CSS on Classic Pages: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'remove-block-css',
	'class'    => 'Optikit\\Modules\\Remove_Block_Css',
	'file'     => __DIR__ . '/class-remove-block-css.php',
	'category' => 'performance',
	'contexts' => array( 'frontend' ),
	'docs_url' => 'https://github.com/DediData/OptiKit/blob/main/docs/DEVELOPER_API.md',
	// Block theme active: the module does nothing (R150); say so, also while it is off.
	'card'     => static function ( bool $enabled = true ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Shown on and off.
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			return array( 'note' => __( 'Your theme is a block theme, which needs the block styles: this module does nothing on this site.', 'optikit' ) );
		}
		return array();
	},
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Remove Block CSS on Classic Pages', 'optikit' ),
			'description' => __( 'With a classic (non-block) theme, stops loading the block editor\'s stylesheets (block library, global styles, classic theme styles) on single posts and pages that contain no blocks, such as content written in the classic editor. Pages with blocks or block widgets keep them. Does nothing with block themes.', 'optikit' ),
		);
	},
);
