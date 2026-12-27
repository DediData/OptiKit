<?php
/**
 * Wide Editor: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'wide-editor',
	'class'    => 'Optikit\\Modules\\Wide_Editor',
	'file'     => __DIR__ . '/class-wide-editor.php',
	'category' => 'editor',
	// Editor screens only: the front end never loads this module (ADR-0032).
	'contexts' => array( 'admin' ),
	'settings' => array(
		'block_mode'    => array(
			'type'    => 'select',
			'choices' => array( 'custom', 'full', 'theme' ),
			'default' => 'custom',
			'section' => 'block',
		),
		'block_width'   => array(
			'type'       => 'string',
			'default'    => '1200px',
			'max_length' => 12,
			'dir'        => 'ltr',
			'section'    => 'block',
			'show_if'    => array( 'block_mode' => 'custom' ),
			'validate'   => static function ( $value ) {
				return '' !== \Optikit\Core\Css::length( $value ) ? true : __( 'Enter a number with px (320–3840), % (30–100) or rem (20–240), for example 1200px, 90% or 75rem.', 'optikit' );
			},
		),
		'classic_mode'  => array(
			'type'    => 'select',
			'choices' => array( 'theme', 'custom', 'full' ),
			'default' => 'theme',
			'section' => 'classic',
		),
		'classic_width' => array(
			'type'       => 'string',
			'default'    => '1200px',
			'max_length' => 12,
			'dir'        => 'ltr',
			'section'    => 'classic',
			'show_if'    => array( 'classic_mode' => 'custom' ),
			'validate'   => static function ( $value ) {
				return '' !== \Optikit\Core\Css::length( $value ) ? true : __( 'Enter a number with px (320–3840), % (30–100) or rem (20–240), for example 1200px, 90% or 75rem.', 'optikit' );
			},
		),
	),
	'labels'   => static function (): array {
		$modes = array(
			'theme'  => __( 'Theme default (no change)', 'optikit' ),
			'custom' => __( 'Custom width', 'optikit' ),
			'full'   => __( 'Full width', 'optikit' ),
		);
		return array(
			'name'         => __( 'Wide Editor', 'optikit' ),
			'description'  => __( 'Makes the writing area of the post editor wider: a custom width or the full width of the screen, instead of the narrow column of the theme. Only the editor changes; your site looks exactly the same. Wide and full-width blocks keep working.', 'optikit' ),
			'sections'     => array(
				'block'   => __( 'Block editor', 'optikit' ),
				'classic' => __( 'Classic editor', 'optikit' ),
			),
			'settings'     => array(
				'block_mode'    => __( 'Content width in the block editor', 'optikit' ),
				'block_width'   => __( 'Width', 'optikit' ),
				'classic_mode'  => __( 'Content width in the classic editor', 'optikit' ),
				'classic_width' => __( 'Width', 'optikit' ),
			),
			'choices'      => array(
				'block_mode'   => $modes,
				'classic_mode' => $modes,
			),
			'placeholders' => array(
				'block_width'   => '1200px',
				'classic_width' => '1200px',
			),
			'help'         => array(
				'block_mode'    => __( 'Applies to posts, pages and other content in the block editor; the Site Editor (templates) keeps the theme\'s widths so templates are shown as on the site.', 'optikit' ),
				'block_width'   => __( 'px (320–3840), % (30–100) or rem (20–240). Wide blocks get at least the theme\'s wide width.', 'optikit' ),
				'classic_width' => __( 'px (320–3840), % (30–100) or rem (20–240).', 'optikit' ),
			),
		);
	},
);
