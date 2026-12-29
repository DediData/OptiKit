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
	// Sheba and Shetab are Iranian (ADR-0021, ADR-0044): Persian sites whose store country is Iran; hidden unless WooCommerce is active (ADR-0036).
	'languages' => array( 'fa' ),
	'countries' => array( 'IR' ),
	'requires'  => array(
		'plugins' => array( 'woocommerce' => '8.9' ),
	),
	// Checkout (front end, wc-ajax, Store API), My Account, admin order screen and user profile, refund AJAX, privacy tools (AJAX), WP-CLI.
	'contexts'  => array( 'all' ),
	'version'   => '2.0.0',
	'docs_url'  => 'https://github.com/DediData/OptiKit/blob/main/docs/adr/0039-refund-bank-details-on-the-account-and-refund-records.md',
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
		'checkout'     => array(
			'type'    => 'select',
			'choices' => array( 'required', 'optional', 'hidden' ),
			'default' => 'required',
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
		'records'      => array(
			'type'    => 'bool',
			'default' => true,
			'section' => 'display',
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
			'description'  => __( 'Customers save the bank account a refund is paid to (Sheba number and account holder, optionally a bank card number) in My Account or at checkout; guests give it with their order. Shop managers see the details on the order and record each refund transfer (amount, date, destination, bank reference, note). Checks the numbers, accepts Persian digits, shows customers and e-mails only the last 4 digits.', 'optikit' ),
			'sections'     => array(
				'fields'  => __( 'Fields', 'optikit' ),
				'labels'  => __( 'Field labels', 'optikit' ),
				'display' => __( 'Display', 'optikit' ),
			),
			'settings'     => array(
				'holder'       => __( 'Account holder name', 'optikit' ),
				'sheba'        => __( 'Sheba number (IBAN)', 'optikit' ),
				'card'         => __( 'Bank card number', 'optikit' ),
				'checkout'     => __( 'At checkout', 'optikit' ),
				'label_holder' => __( 'Label of the account holder field', 'optikit' ),
				'label_sheba'  => __( 'Label of the Sheba field', 'optikit' ),
				'label_card'   => __( 'Label of the card number field', 'optikit' ),
				'emails'       => __( 'In order e-mails', 'optikit' ),
				'records'      => __( 'Show refund transfers to the customer', 'optikit' ),
			),
			'choices'      => array(
				'holder'   => $modes,
				'sheba'    => $modes,
				'card'     => $modes,
				'emails'   => array(
					'masked' => __( 'Show them with only the last 4 digits', 'optikit' ),
					'hidden' => __( 'Do not show them', 'optikit' ),
				),
				'checkout' => array(
					'required' => __( 'Ask for the details; required fields are required', 'optikit' ),
					'optional' => __( 'Ask for the details; nothing is required', 'optikit' ),
					'hidden'   => __( 'Do not ask; customers use My Account', 'optikit' ),
				),
			),
			'placeholders' => array(
				'label_holder' => __( 'Account holder name', 'optikit' ),
				'label_sheba'  => __( 'Sheba number for refunds', 'optikit' ),
				'label_card'   => __( 'Bank card number for refunds', 'optikit' ),
			),
			'help'         => array(
				'sheba'       => __( 'IR followed by 24 digits; the check digits are verified.', 'optikit' ),
				'card'        => __( '16 digits, checked with the Luhn algorithm. A card number is more sensitive than a Sheba number; collect it only if you really refund to cards.', 'optikit' ),
				'label_sheba' => __( 'Leave empty to use the default label.', 'optikit' ),
				'emails'      => __( 'Customers on the order page see only the last 4 digits too. The full numbers are shown only in the admin (order screen and user profile), to users who manage WooCommerce.', 'optikit' ),
				'checkout'    => __( 'Registered customers keep the details on their account (My Account › Refund bank details) and enter them once; a customer with saved details sees them masked at checkout and can change them there. Guests enter them with each order. The details are never erased automatically: only by the customer, a shop manager or a personal data erasure request.', 'optikit' ),
				'records'     => __( 'On the order page and in order e-mails, one line per transfer you recorded, with only the last 4 digits of the destination.', 'optikit' ),
			),
		);
	},
);
