<?php
/**
 * Jalali Archives: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'jalali-archives',
	'class'     => 'Optikit\\Modules\\Jalali_Archives',
	'file'      => __DIR__ . '/class-jalali-archives.php',
	'category'  => 'localization',
	'subgroup'  => 'dates',
	'languages' => array( 'fa' ),
	// The block is registered everywhere blocks are (editor, front end, the REST block renderer); the listing runs on the front end.
	'contexts'  => array( 'frontend', 'admin', 'rest' ),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Jalali Archives', 'optikit' ),
			'description' => __( 'Adds a "Jalali Archives" block and widget: a list of Jalali months that have posts (for example "دی ۱۴۰۵ (۱۲)"), each linking to the posts of that month.', 'optikit' ),
		);
	},
);
