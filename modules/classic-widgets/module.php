<?php
/**
 * Classic Widgets: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'classic-widgets',
	'class'    => 'Optikit\\Modules\\Classic_Widgets',
	'file'     => __DIR__ . '/class-classic-widgets.php',
	'category' => 'editor',
	// Widgets screen and Customizer (admin), the Customizer preview (front end) and the widget REST routes: one cheap filter everywhere (ADR-0061).
	'contexts' => array( 'all' ),
	'docs_url' => 'https://github.com/DediData/OptiKit/blob/main/docs/adr/0061-editor-modules.md',
	// Classic Widgets or Disable Gutenberg active (R148): say so, also while the module is off.
	'card'     => static function ( bool $enabled = true ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Shown on and off.
		return \Optikit\Editor\Overlap::card( 'classic-widgets' );
	},
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Classic Widgets', 'optikit' ),
			'description' => __( 'Brings back the classic Widgets screen (Appearance > Widgets) and the classic widget panel in the Customizer instead of the block-based widget editor. Existing widgets stay as they are. Block themes without widget areas are not affected.', 'optikit' ),
		);
	},
);
