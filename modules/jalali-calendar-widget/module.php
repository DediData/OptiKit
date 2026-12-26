<?php
/**
 * Jalali Calendar Widget: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'jalali-calendar-widget',
	'class'     => 'Optikit\\Modules\\Jalali_Calendar_Widget',
	'file'      => __DIR__ . '/class-jalali-calendar-widget.php',
	'category'  => 'localization',
	'subgroup'  => 'dates',
	'languages' => array( 'fa' ),
	// The block is registered everywhere blocks are (editor, front end, the REST block renderer).
	'contexts'  => array( 'frontend', 'admin', 'rest' ),
	'settings'  => array(
		'digits' => array(
			'type'    => 'select',
			'choices' => array( 'persian', 'latin' ),
			'default' => 'persian',
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Jalali Calendar Widget', 'optikit' ),
			'description' => __( 'Adds a "Jalali Calendar" block and widget: a Jalali month calendar (weeks start on Saturday) that links the days that have posts, with links to the previous and next months that have posts (pretty addresses when Jalali Archive Addresses is on).', 'optikit' ),
			'settings'    => array(
				'digits' => __( 'Digits', 'optikit' ),
			),
			'choices'     => array(
				'digits' => array(
					'persian' => __( 'Persian (۱۴۰۵)', 'optikit' ),
					'latin'   => __( 'Latin (1405)', 'optikit' ),
				),
			),
		);
	},
);
