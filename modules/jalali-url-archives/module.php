<?php
/**
 * Jalali Archive Addresses: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'jalali-url-archives',
	'class'     => 'Optikit\\Modules\\Jalali_Url_Archives',
	'file'      => __DIR__ . '/class-jalali-url-archives.php',
	'category'  => 'localization',
	'subgroup'  => 'dates',
	'languages' => array( 'fa' ),
	'docs_url'  => 'https://github.com/DediData/OptiKit/blob/main/docs/DEVELOPER_API.md',
	// Rewrite rules are added on every request (WordPress rebuilds them from init); the archives are front-end pages.
	'contexts'  => array( 'all' ),
	'settings'  => array(
		'prefix'           => array(
			'type'       => 'string',
			'default'    => '',
			'max_length' => 40,
			'dir'        => 'ltr',
			'validate'   => static function ( $value ) {
				return 1 === preg_match( '/^(?:[a-z0-9-]+(?:\/[a-z0-9-]+)*)?$/', (string) $value ) ? true : __( 'Use lowercase Latin letters, digits, dashes and slashes only, for example archive or date.', 'optikit' );
			},
		),
		'digits'           => array(
			'type'    => 'select',
			'choices' => array( 'persian', 'latin' ),
			'default' => 'persian',
		),
		'redirect_listing' => array(
			'type'    => 'bool',
			'default' => true,
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'         => __( 'Jalali Archive Addresses', 'optikit' ),
			'description'  => __( 'Real Jalali archive pages with pretty addresses: /1405/ for a year, /1405/10/ for a month and /1405/10/04/ for a day, with Jalali titles. Each address shows exactly the posts of that Jalali period in your site\'s timezone. Needs pretty permalinks.', 'optikit' ),
			'settings'     => array(
				'prefix'           => __( 'Address prefix (optional)', 'optikit' ),
				'digits'           => __( 'Digits in archive titles', 'optikit' ),
				'redirect_listing' => __( 'Send the old Jalali month links (?optikit_jmonth=) to the new addresses', 'optikit' ),
			),
			'placeholders' => array(
				'prefix' => 'archive',
			),
			'choices'      => array(
				'digits' => array(
					'persian' => __( 'Persian (۱۴۰۵)', 'optikit' ),
					'latin'   => __( 'Latin (1405)', 'optikit' ),
				),
			),
			'help'         => array(
				'prefix' => __( 'Empty: /1405/10/. With "archive": /archive/1405/10/. Use a prefix if a page or category is named like a year. Gregorian date archives (/2026/12/) keep working.', 'optikit' ),
			),
		);
	},
);
