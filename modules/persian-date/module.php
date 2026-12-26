<?php
/**
 * Persian Date (Jalali) shortcode: module metadata (read without loading the module class).
 *
 * Moved from OptiKit Pro to the free core in 1.7.0 (ADR-0029). The id stays
 * `persian-date`, so the on/off state and the settings saved while it was a
 * Pro module are used as they are.
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'persian-date',
	'class'     => 'Optikit\\Modules\\Persian_Date',
	'file'      => __DIR__ . '/class-persian-date.php',
	'category'  => 'localization',
	'subgroup'  => 'dates',
	'languages' => array( 'fa' ),
	'docs_url'  => 'https://github.com/DediData/OptiKit/blob/main/docs/DEVELOPER_API.md',
	// Shortcodes can render anywhere (front end, REST previews, admin-ajax, cron e-mails, WP-CLI); boot only adds the shortcode.
	'contexts'  => array( 'all' ),
	'settings'  => array(
		'digits'  => array(
			'type'    => 'select',
			'choices' => array( 'persian', 'latin' ),
			'default' => 'persian',
		),
		'pattern' => array(
			'type'       => 'string',
			'default'    => 'd MMMM y',
			'max_length' => 40,
			'dir'        => 'ltr',
			'validate'   => static function ( $value ) {
				// Same rule as Persian_Date::is_valid_pattern() (the class is not loaded while the module is off).
				return 1 === preg_match( '/^[A-Za-z \/\-.,:]{1,40}$/', (string) $value ) ? true : __( 'Use only ICU date letters (y M d E H h m s a), spaces and / - . , :', 'optikit' );
			},
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Persian Date (Jalali) Shortcode', 'optikit' ),
			'description' => __( 'Adds the [optikit_jalali_date] shortcode that shows a date in the Persian (Jalali / Solar Hijri) calendar anywhere shortcodes work: today, the post date, the modified date or a given date.', 'optikit' ),
			'settings'    => array(
				'digits'  => __( 'Digits', 'optikit' ),
				'pattern' => __( 'Default format (ICU pattern, for example d MMMM y)', 'optikit' ),
			),
			'choices'     => array(
				'digits' => array(
					'persian' => __( 'Persian (۱۴۰۵)', 'optikit' ),
					'latin'   => __( 'Latin (1405)', 'optikit' ),
				),
			),
			'help'        => array(
				'pattern' => __( 'y = year, M = month number, MM = two-digit month, MMMM = month name, d = day, dd = two-digit day, EEEE = weekday, HH:mm = time, a = before/after noon. Examples: [optikit_jalali_date], [optikit_jalali_date date="post" pattern="EEEE d MMMM y"], [optikit_jalali_date date="2026-12-25" digits="latin"].', 'optikit' ),
			),
		);
	},
);
