<?php
/**
 * Jalali Date Picker: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$optikit_editors = array( 'block', 'classic', 'quick_edit' );

return array(
	'id'        => 'jalali-date-picker',
	'class'     => 'Optikit\\Modules\\Jalali_Date_Picker',
	'file'      => __DIR__ . '/class-jalali-date-picker.php',
	'category'  => 'localization',
	'subgroup'  => 'dates',
	'languages' => array( 'fa' ),
	'docs_url'  => 'https://github.com/DediData/OptiKit/blob/main/docs/DEVELOPER_API.md',
	// Post editing screens only (block editor, classic editor, post lists for Quick Edit).
	'contexts'  => array( 'admin' ),
	'requires'  => array(
		'wp' => '6.0',
	),
	'settings'  => array(
		'editors' => array(
			'type'    => 'multiselect',
			'choices' => $optikit_editors,
			'default' => $optikit_editors,
		),
		'digits'  => array(
			'type'    => 'select',
			'choices' => array( 'persian', 'latin' ),
			'default' => 'persian',
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Jalali Date Picker', 'optikit' ),
			'description' => __( 'Choose the publish date of posts and pages in the Jalali calendar: in the block editor, in the classic editor\'s publish box and in Quick Edit. WordPress still saves the same Gregorian date it always does.', 'optikit' ),
			'settings'    => array(
				'editors' => __( 'Show the Jalali picker in', 'optikit' ),
				'digits'  => __( 'Digits', 'optikit' ),
			),
			'choices'     => array(
				'editors' => array(
					'block'      => __( 'Block editor (Summary panel)', 'optikit' ),
					'classic'    => __( 'Classic editor (publish box)', 'optikit' ),
					'quick_edit' => __( 'Quick Edit in post and page lists', 'optikit' ),
				),
				'digits'  => array(
					'persian' => __( 'Persian (۱۴۰۵)', 'optikit' ),
					'latin'   => __( 'Latin (1405)', 'optikit' ),
				),
			),
			'help'        => array(
				'digits' => __( 'You can type Persian, Arabic or Latin digits in the fields.', 'optikit' ),
			),
		);
	},
);
