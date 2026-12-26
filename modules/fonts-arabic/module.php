<?php
/**
 * Arabic-Script Fonts: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'fonts-arabic',
	'class'     => 'Optikit\\Modules\\Fonts_Arabic',
	'file'      => __DIR__ . '/class-fonts-arabic.php',
	'category'  => 'appearance',
	'subgroup'  => 'fonts',
	// Every language written in the Arabic script (Optikit\Core\Languages::GROUPS).
	'languages' => array( 'arab' ),
	// Admin screens and editors (admin), the site (frontend).
	'contexts'  => array( 'admin', 'frontend' ),
	'docs_url'  => 'https://github.com/DediData/OptiKit/blob/main/docs/FONTS.md',
	'settings'  => array(
		'font'     => array(
			'type'    => 'select',
			'choices' => array( 'vazirmatn', 'noto-sans-arabic', 'noto-naskh-arabic', 'noto-kufi-arabic' ),
			'default' => 'vazirmatn',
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
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Arabic-Script Fonts', 'optikit' ),
			'description' => __( 'Choose a font for Persian, Arabic, Urdu and other Arabic-script text and use it in the admin screens, while writing in the block and classic editors and, if you like, on your site. Latin text keeps its own font. The fonts come with OptiKit and load from your own site, never from another server.', 'optikit' ),
			'settings'    => array(
				'font'     => __( 'Font', 'optikit' ),
				'admin'    => __( 'Use it in the admin screens', 'optikit' ),
				'editor'   => __( 'Use it for the content in the block editor and the classic editor', 'optikit' ),
				'frontend' => __( 'Use it for the text of your site (front end)', 'optikit' ),
			),
			'choices'     => array(
				'font' => array(
					'vazirmatn'         => 'Vazirmatn',
					'noto-sans-arabic'  => 'Noto Sans Arabic',
					'noto-naskh-arabic' => 'Noto Naskh Arabic',
					'noto-kufi-arabic'  => 'Noto Kufi Arabic',
				),
			),
			'help'        => array(
				'font'     => __( 'The fonts come with OptiKit (SIL Open Font License) and load from your own site; no other server is contacted.', 'optikit' ),
				'frontend' => __( 'Changes the text of your pages and form fields. Themes that set their own font for headings keep it. On block themes the font can also be chosen in Appearance › Editor › Styles › Typography.', 'optikit' ),
			),
		);
	},
);
