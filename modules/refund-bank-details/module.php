<?php
/**
 * Refund Bank Details: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$optikit_modes = array( 'required', 'optional', 'off' );

return array(
	'id'        => 'refund-bank-details',
	'class'     => 'Optikit\\Modules\\Refund_Bank_Details',
	'file'      => __DIR__ . '/class-refund-bank-details.php',
	'category'  => 'woocommerce',
	'subgroup'  => 'store',
	// Sheba and Shetab are Iranian (ADR-0021); hidden unless WooCommerce is active (ADR-0036).
	'languages' => array( 'fa' ),
	'requires'  => array(
		'plugins' => array( 'woocommerce' => '8.9' ),
	),
	// Checkout (front end, wc-ajax, Store API), admin order screen, privacy tools (AJAX), erasure (cron), WP-CLI.
	'contexts'  => array( 'all' ),
	'version'   => '1.0.0',
	'docs_url'  => 'https://github.com/DediData/OptiKit/blob/main/docs/adr/0037-refund-bank-details-data-handling.md',
	'settings'  => array(
		'holder'       => array(
			'type'    => 'select',
			'choices' => $optikit_modes,
			'default' => 'required',
			'section' => 'fields',
		),
		'sheba'        => array(
			'type'     => 'select',
			'choices'  => $optikit_modes,
			'default'  => 'required',
			'section'  => 'fields',
			'validate' => static function ( $value, array $values ) {
				$card = isset( $values['card'] ) ? $values['card'] : 'off';
				return ( 'off' !== $value || 'off' !== $card ) ? true : __( 'Collect at least the Sheba number or the card number.', 'optikit' );
			},
		),
		'card'         => array(
			'type'    => 'select',
			'choices' => $optikit_modes,
			'default' => 'off',
			'section' => 'fields',
		),
		'label_holder' => array(
			'type'       => 'string',
			'default'    => '',
			'max_length' => 80,
			'section'    => 'labels',
			'show_if'    => array( 'holder' => array( 'required', 'optional' ) ),
		),
		'label_sheba'  => array(
			'type'       => 'string',
			'default'    => '',
			'max_length' => 80,
			'section'    => 'labels',
			'show_if'    => array( 'sheba' => array( 'required', 'optional' ) ),
		),
		'label_card'   => array(
			'type'       => 'string',
			'default'    => '',
			'max_length' => 80,
			'section'    => 'labels',
			'show_if'    => array( 'card' => array( 'required', 'optional' ) ),
		),
		'emails'       => array(
			'type'    => 'select',
			'choices' => array( 'masked', 'hidden' ),
			'default' => 'masked',
			'section' => 'display',
		),
		'account_edit' => array(
			'type'    => 'bool',
			'default' => false,
			'section' => 'display',
		),
		'erase'        => array(
			'type'    => 'select',
			'choices' => array( 'days', 'refunded', 'never' ),
			'default' => 'days',
			'section' => 'privacy',
		),
		'erase_days'   => array(
			'type'    => 'int',
			'default' => 90,
			'min'     => 1,
			'max'     => 3650,
			'section' => 'privacy',
			'show_if' => array( 'erase' => 'days' ),
		),
	),
	'labels'    => static function (): array {
		$modes = array(
			'required' => __( 'Required', 'optikit' ),
			'optional' => __( 'Optional', 'optikit' ),
			'off'      => __( 'Off', 'optikit' ),
		);
		return array(
			'name'         => __( 'Refund Bank Details', 'optikit' ),
			'description'  => __( 'Asks customers at checkout for the bank account a refund should be paid to: Sheba number and account holder, optionally a bank card number. Works on the classic and the block checkout, checks the numbers, accepts Persian digits, shows customers and e-mails only the last 4 digits, and erases the details automatically.', 'optikit' ),
			'sections'     => array(
				'fields'  => __( 'Fields at checkout', 'optikit' ),
				'labels'  => __( 'Field labels', 'optikit' ),
				'display' => __( 'Display', 'optikit' ),
				'privacy' => __( 'Privacy', 'optikit' ),
			),
			'settings'     => array(
				'holder'       => __( 'Account holder name', 'optikit' ),
				'sheba'        => __( 'Sheba number (IBAN)', 'optikit' ),
				'card'         => __( 'Bank card number', 'optikit' ),
				'label_holder' => __( 'Label of the account holder field', 'optikit' ),
				'label_sheba'  => __( 'Label of the Sheba field', 'optikit' ),
				'label_card'   => __( 'Label of the card number field', 'optikit' ),
				'emails'       => __( 'In order e-mails', 'optikit' ),
				'account_edit' => __( 'Customers can add or correct the details on My Account › Orders', 'optikit' ),
				'erase'        => __( 'Erase the details automatically', 'optikit' ),
				'erase_days'   => __( 'Days after the order is finished', 'optikit' ),
			),
			'choices'      => array(
				'holder' => $modes,
				'sheba'  => $modes,
				'card'   => $modes,
				'emails' => array(
					'masked' => __( 'Show them with only the last 4 digits', 'optikit' ),
					'hidden' => __( 'Do not show them', 'optikit' ),
				),
				'erase'  => array(
					'days'     => __( 'Some days after the order is finished', 'optikit' ),
					'refunded' => __( 'As soon as the order is refunded', 'optikit' ),
					'never'    => __( 'Never', 'optikit' ),
				),
			),
			'placeholders' => array(
				'label_holder' => __( 'Account holder name', 'optikit' ),
				'label_sheba'  => __( 'Sheba number for refunds', 'optikit' ),
				'label_card'   => __( 'Bank card number for refunds', 'optikit' ),
			),
			'help'         => array(
				'sheba'        => __( 'IR followed by 24 digits; the check digits are verified.', 'optikit' ),
				'card'         => __( '16 digits, checked with the Luhn algorithm. A card number is more sensitive than a Sheba number; collect it only if you really refund to cards.', 'optikit' ),
				'label_sheba'  => __( 'Leave empty to use the default label.', 'optikit' ),
				'emails'       => __( 'Customers on the order page see only the last 4 digits too. The full numbers are shown only on the order screen in the admin, to users who manage WooCommerce.', 'optikit' ),
				'account_edit' => __( 'Not for refunded orders. An order note records that the customer changed the details (without the numbers).', 'optikit' ),
				'erase_days'   => __( 'Finished means Completed, Refunded or Cancelled. Checked once a day.', 'optikit' ),
			),
		);
	},
);
