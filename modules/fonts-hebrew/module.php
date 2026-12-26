<?php
/**
 * Hebrew Fonts: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'fonts-hebrew',
	'class'     => 'Optikit\\Modules\\Fonts_Hebrew',
	'file'      => __DIR__ . '/class-fonts-hebrew.php',
	'category'  => 'appearance',
	'subgroup'  => 'fonts',
	'languages' => array( 'hebr' ),
	// Admin screens and editors (admin), the site (frontend).
	'contexts'  => array( 'admin', 'frontend' ),
	'docs_url'  => 'https://github.com/DediData/OptiKit/blob/main/docs/FONTS.md',
	'settings'  => array(
		'font'     => array(
			'type'    => 'select',
			'choices' => array( 'heebo', 'rubik', 'assistant', 'noto-sans-hebrew' ),
			'default' => 'heebo',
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
			'name'        => __( 'Hebrew Fonts', 'optikit' ),
			'description' => __( 'Choose a font for Hebrew and Yiddish text and use it in the admin screens, while writing in the block and classic editors and, if you like, on your site. Latin text keeps its own font. The fonts come with OptiKit and load from your own site, never from another server.', 'optikit' ),
			'settings'    => array(
				'font'     => __( 'Font', 'optikit' ),
				'admin'    => __( 'Use it in the admin screens', 'optikit' ),
				'editor'   => __( 'Use it for the content in the block editor and the classic editor', 'optikit' ),
				'frontend' => __( 'Use it for the text of your site (front end)', 'optikit' ),
			),
			'choices'     => array(
				'font' => array(
					'heebo'            => 'Heebo',
					'rubik'            => 'Rubik',
					'assistant'        => 'Assistant',
					'noto-sans-hebrew' => 'Noto Sans Hebrew',
				),
			),
			'help'        => array(
				'font'     => __( 'The fonts come with OptiKit (SIL Open Font License) and load from your own site; no other server is contacted.', 'optikit' ),
				'frontend' => __( 'Changes the text of your pages and form fields. Themes that set their own font for headings keep it. On block themes the font can also be chosen in Appearance › Editor › Styles › Typography.', 'optikit' ),
			),
		);
	},
);
