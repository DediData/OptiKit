<?php
/**
 * Jalali Dates: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'jalali-dates',
	'class'     => 'Optikit\\Modules\\Jalali_Dates',
	'file'      => __DIR__ . '/class-jalali-dates.php',
	'category'  => 'localization',
	'subgroup'  => 'dates',
	'languages' => array( 'fa' ),
	'docs_url'  => 'https://github.com/DediData/OptiKit/blob/main/docs/DEVELOPER_API.md',
	// Dates are shown on the front end and on admin screens (lists, admin bar); admin AJAX re-renders list rows.
	'contexts'  => array( 'frontend', 'admin' ),
	'settings'  => array(
		'digits'         => array(
			'type'    => 'select',
			'choices' => array( 'persian', 'latin' ),
			'default' => 'persian',
		),
		'admin'          => array(
			'type'    => 'bool',
			'default' => true,
		),
		'archive_titles' => array(
			'type'    => 'bool',
			'default' => true,
		),
		'admin_bar'      => array(
			'type'    => 'bool',
			'default' => true,
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Jalali Dates', 'optikit' ),
			'description' => __( 'Shows the dates of posts, pages and comments in the Persian (Jalali / Solar Hijri) calendar, with Persian month names. Only what visitors and editors see changes: saved dates, feeds, the REST API and machine-readable dates stay Gregorian.', 'optikit' ),
			'settings'    => array(
				'digits'         => __( 'Digits in dates', 'optikit' ),
				'admin'          => __( 'Also in the admin (post and comment lists)', 'optikit' ),
				'archive_titles' => __( 'Date archive titles in Persian (for example the "December 2026" archive)', 'optikit' ),
				'admin_bar'      => __( "Show today's Jalali date in the admin bar", 'optikit' ),
			),
			'choices'     => array(
				'digits' => array(
					'persian' => __( 'Persian (۱۴۰۵)', 'optikit' ),
					'latin'   => __( 'Latin (1405)', 'optikit' ),
				),
			),
			'help'        => array(
				'archive_titles' => __( 'Date archives cover Gregorian days, months and years, so their titles show the Gregorian period in Persian with its Jalali dates, for example "دسامبر ۲۰۲۶ (۱۰ آذر – ۱۰ دی ۱۴۰۵)".', 'optikit' ),
			),
		);
	},
);
