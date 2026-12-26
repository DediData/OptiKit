<?php
/**
 * Dual Dates (Jalali + Gregorian): module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'jalali-dual-date',
	'class'     => 'Optikit\\Modules\\Jalali_Dual_Date',
	'file'      => __DIR__ . '/class-jalali-dual-date.php',
	'category'  => 'localization',
	'subgroup'  => 'dates',
	'languages' => array( 'fa' ),
	// Adds to what Jalali Dates shows, so it runs where Jalali Dates runs.
	'contexts'  => array( 'frontend', 'admin' ),
	'requires'  => array(
		'modules' => array( 'jalali-dates' ),
	),
	'settings'  => array(
		'order'            => array(
			'type'    => 'select',
			'choices' => array( 'jalali_first', 'gregorian_first' ),
			'default' => 'jalali_first',
		),
		'style'            => array(
			'type'    => 'select',
			'choices' => array( 'parentheses', 'slash', 'dash', 'pipe' ),
			'default' => 'parentheses',
		),
		'gregorian_format' => array(
			'type'       => 'string',
			'default'    => 'j F Y',
			'max_length' => 30,
			'dir'        => 'ltr',
			'validate'   => static function ( $value ) {
				// Same rule as Jalali_Dual_Date::is_valid_format() (the class is not loaded while the module is off).
				return 1 === preg_match( '/^[djDlNSwzFMmnYy ,.\/\-]{1,30}$/', (string) $value ) ? true : __( 'Use only the date letters d j D l N S w z F M m n Y y, spaces and , . / -', 'optikit' );
			},
		),
		'month_names'      => array(
			'type'    => 'select',
			'choices' => array( 'persian', 'english' ),
			'default' => 'persian',
		),
		'kinds'            => array(
			'type'    => 'multiselect',
			'choices' => array( 'date', 'modified', 'comment' ),
			'default' => array( 'date', 'modified', 'comment' ),
		),
		'admin'            => array(
			'type'    => 'bool',
			'default' => false,
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Dual Dates (Jalali + Gregorian)', 'optikit' ),
			'description' => __( 'Shows the Gregorian date next to the Jalali date wherever Jalali Dates shows one, for example "۴ دی ۱۴۰۵ (۲۵ دسامبر ۲۰۲۶)", with your choice of order and separator. Only what people see changes.', 'optikit' ),
			'settings'    => array(
				'order'            => __( 'Order', 'optikit' ),
				'style'            => __( 'How the two dates are joined', 'optikit' ),
				'gregorian_format' => __( 'Format of the Gregorian date (PHP date letters)', 'optikit' ),
				'month_names'      => __( 'Gregorian month names', 'optikit' ),
				'kinds'            => __( 'Show both dates for', 'optikit' ),
				'admin'            => __( 'Also on admin screens (post and comment lists)', 'optikit' ),
			),
			'choices'     => array(
				'order'       => array(
					'jalali_first'    => __( 'Jalali first: ۴ دی ۱۴۰۵ (۲۵ دسامبر ۲۰۲۶)', 'optikit' ),
					'gregorian_first' => __( 'Gregorian first: ۲۵ دسامبر ۲۰۲۶ (۴ دی ۱۴۰۵)', 'optikit' ),
				),
				'style'       => array(
					'parentheses' => __( 'Parentheses: A (B)', 'optikit' ),
					'slash'       => __( 'Slash: A / B', 'optikit' ),
					'dash'        => __( 'Dash: A – B', 'optikit' ),
					'pipe'        => __( 'Bar: A | B', 'optikit' ),
				),
				'month_names' => array(
					'persian' => __( 'Persian (دسامبر)', 'optikit' ),
					'english' => __( 'English (December)', 'optikit' ),
				),
				'kinds'       => array(
					'date'     => __( 'Publish dates', 'optikit' ),
					'modified' => __( 'Last modified dates', 'optikit' ),
					'comment'  => __( 'Comment dates', 'optikit' ),
				),
			),
			'help'        => array(
				'gregorian_format' => __( 'For example j F Y (25 December 2026) or Y/m/d (2026/12/25). Times are not repeated. The digits follow the Jalali Dates setting.', 'optikit' ),
			),
		);
	},
);
