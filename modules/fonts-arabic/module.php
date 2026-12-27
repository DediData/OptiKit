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
		'font'           => array(
			'type'    => 'select',
			'choices' => \Optikit\Fonts\Files::slugs( 'arabic' ),
			'default' => 'vazirmatn',
		),
		'admin'          => array(
			'type'    => 'bool',
			'default' => true,
		),
		'editor'         => array(
			'type'    => 'bool',
			'default' => true,
		),
		'frontend'       => array(
			'type'    => 'bool',
			'default' => false,
		),
		// ADR-0035: letter-spacing separates the joined letters of the Arabic script.
		'letter_spacing' => array(
			'type'    => 'bool',
			'default' => true,
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Arabic-Script Fonts', 'optikit' ),
			'description' => __( 'Choose a font for Persian, Arabic, Urdu and other Arabic-script text and use it in the admin screens, while writing in the block and classic editors and, if you like, on your site. Latin text keeps its own font. The fonts are served from your own site, never from another server.', 'optikit' ),
			'settings'    => array(
				'font'           => __( 'Font', 'optikit' ),
				'admin'          => __( 'Use it in the admin screens', 'optikit' ),
				'editor'         => __( 'Use it for the content in the block editor and the classic editor', 'optikit' ),
				'frontend'       => __( 'Use it for the text of your site (front end)', 'optikit' ),
				'letter_spacing' => __( 'Reset letter-spacing for Persian/Arabic text', 'optikit' ),
			),
			'choices'     => array(
				'font' => \Optikit\Fonts\Library::choice_labels( 'arabic' ),
			),
			'help'        => array(
				'font'           => __( 'Open-source fonts (SIL Open Font License). A font that is not on your site yet is downloaded once when you save with the module on (or from the Fonts tab), checked, and then served from your own site; visitors never load fonts from another server.', 'optikit' ),
				'frontend'       => __( 'Changes the text of your pages and form fields. Themes that set their own font for headings keep it. On block themes the font can also be chosen in Appearance › Editor › Styles › Typography.', 'optikit' ),
				'letter_spacing' => __( 'Extra space between letters breaks the joined letters of Persian and Arabic words. In the areas chosen above, text in an Arabic-script language (by the page or element language) gets normal letter spacing; Latin text with its own language keeps the theme’s spacing.', 'optikit' ),
			),
		);
	},
);
