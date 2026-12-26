<?php
/**
 * Jalali Admin Filters: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'jalali-admin-filters',
	'class'     => 'Optikit\\Modules\\Jalali_Admin_Filters',
	'file'      => __DIR__ . '/class-jalali-admin-filters.php',
	'category'  => 'localization',
	'subgroup'  => 'dates',
	'languages' => array( 'fa' ),
	// Post and media lists (admin) and the media grid (admin AJAX).
	'contexts'  => array( 'admin' ),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Jalali Month Filters', 'optikit' ),
			'description' => __( 'Replaces the "All dates" month filter of the post, page and media lists, and the months of the media library grid, with Jalali months: choosing "دی ۱۴۰۵" shows exactly the items of that Jalali month.', 'optikit' ),
		);
	},
);
