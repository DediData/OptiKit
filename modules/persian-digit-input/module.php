<?php
/**
 * Latin Digits in Forms: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$optikit_forms = array( 'login', 'search', 'woocommerce' );

return array(
	'id'        => 'persian-digit-input',
	'class'     => 'Optikit\\Modules\\Persian_Digit_Input',
	'file'      => __DIR__ . '/class-persian-digit-input.php',
	'category'  => 'localization',
	'subgroup'  => 'forms',
	'languages' => array( 'fa' ),
	// Login (wp-login.php, REST/XML-RPC auth runs through the same filter), search (front end, admin lists), checkout (AJAX).
	'contexts'  => array( 'all' ),
	'settings'  => array(
		'forms' => array(
			'type'    => 'multiselect',
			'choices' => $optikit_forms,
			'default' => $optikit_forms,
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Latin Digits in Forms', 'optikit' ),
			'description' => __( 'Visitors often type numbers with a Persian keyboard (۰۹۱۲…). This module turns Persian and Arabic digits into Latin digits in the chosen forms before WordPress checks them, so logins, searches and checkout phone numbers and postcodes just work.', 'optikit' ),
			'settings'    => array(
				'forms' => __( 'Forms', 'optikit' ),
			),
			'choices'     => array(
				'forms' => array(
					'login'       => __( 'Login and registration user names', 'optikit' ),
					'search'      => __( 'Search (site and admin lists)', 'optikit' ),
					'woocommerce' => __( 'WooCommerce checkout phone numbers and postcodes', 'optikit' ),
				),
			),
			'help'        => array(
				'forms' => __( 'Passwords are never changed. Comment forms are not included: WordPress checks the comment e-mail before any filter can run.', 'optikit' ),
			),
		);
	},
);
