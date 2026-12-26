<?php
/**
 * Persian Digits in Formatted Numbers: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'persian-number-format',
	'class'     => 'Optikit\\Modules\\Persian_Number_Format',
	'file'      => __DIR__ . '/class-persian-number-format.php',
	'category'  => 'localization',
	'subgroup'  => 'digits',
	'languages' => array( 'fa' ),
	// Front-end page views only (ADR-0024); the admin is an explicit, documented opt-in.
	'contexts'  => array( 'frontend', 'admin' ),
	'settings'  => array(
		'separators' => array(
			'type'    => 'bool',
			'default' => true,
		),
		'admin'      => array(
			'type'    => 'bool',
			'default' => false,
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Persian Digits in Formatted Numbers', 'optikit' ),
			'description' => __( 'Persian digits in numbers that WordPress, themes and plugins format with number_format_i18n(), such as comment and post counts, on your site\'s pages. Never in the REST API, feeds, AJAX answers or admin screens unless you turn the admin option on.', 'optikit' ),
			'settings'    => array(
				'separators' => __( 'Use the Persian thousands (٬) and decimal (٫) separators', 'optikit' ),
				'admin'      => __( 'Also on admin screens (not recommended)', 'optikit' ),
			),
			'help'        => array(
				'admin' => __( 'Some plugins put formatted numbers into form fields, links or attributes, or read them back as numbers; Persian digits there can break them. Turn this on only if every screen still works.', 'optikit' ),
			),
		);
	},
);
