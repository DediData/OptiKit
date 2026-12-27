<?php
/**
 * Fonts: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'fonts',
	'class'    => 'Optikit\\Modules\\Fonts',
	'file'     => __DIR__ . '/class-fonts.php',
	'category' => 'appearance',
	'subgroup' => 'fonts',
	// Admin screens and editors (admin), the site (frontend).
	'contexts' => array( 'admin', 'frontend' ),
	'docs_url' => 'https://github.com/DediData/OptiKit/blob/main/docs/FONTS.md',
	'settings' => array(
		'font'     => array(
			'type'    => 'select',
			'choices' => \Optikit\Fonts\Files::slugs( 'latin' ),
			'default' => 'inter',
		),
		'admin'    => array(
			'type'    => 'bool',
			'default' => true,
		),
		'editor'   => array(
			'type'    => 'bool',
			'default' => true,
		),
		'frontend' => array(
			'type'    => 'bool',
			'default' => false,
		),
	),
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Fonts', 'optikit' ),
			'description' => __( 'Choose a modern font for Latin, Greek and Cyrillic text and use it in the admin screens, while writing in the block and classic editors and, if you like, on your site. The fonts are served from your own site, never from another server.', 'optikit' ),
			'settings'    => array(
				'font'     => __( 'Font', 'optikit' ),
				'admin'    => __( 'Use it in the admin screens', 'optikit' ),
				'editor'   => __( 'Use it for the content in the block editor and the classic editor', 'optikit' ),
				'frontend' => __( 'Use it for the text of your site (front end)', 'optikit' ),
			),
			'choices'     => array(
				'font' => \Optikit\Fonts\Library::choice_labels( 'latin' ),
			),
			'help'        => array(
				'font'     => __( 'Open-source fonts (SIL Open Font License). A font that is not on your site yet is downloaded once when you save with the module on (or from the Fonts tab), checked, and then served from your own site; visitors never load fonts from another server.', 'optikit' ),
				'frontend' => __( 'Changes the text of your pages and form fields. Themes that set their own font for headings keep it. On block themes the font can also be chosen in Appearance › Editor › Styles › Typography.', 'optikit' ),
			),
		);
	},
);
