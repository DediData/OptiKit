<?php
/**
 * Invoices: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'invoices',
	'class'    => 'Optikit\\Modules\\Invoices',
	'file'     => __DIR__ . '/class-invoices.php',
	'category' => 'woocommerce',
	'subgroup' => 'store',
	// Universal (ADR-0056, ADR-0057): the layout follows the site language; Iranian settings carry their own `languages` (R131).
	'requires' => array(
		'plugins' => array( 'woocommerce' => '8.9' ),
	),
	// Order status changes (front end, admin, REST, cron, CLI), the printable page, checkout (wc-ajax, Store API), admin screens, privacy tools.
	'contexts' => array( 'all' ),
	'version'  => '1.1.0',
	'docs_url' => 'https://github.com/DediData/OptiKit/blob/main/docs/adr/0057-woocommerce-invoice-printing-module.md',
	'settings' => array(
		'seller_name'            => array(
			'type'       => 'string',
			'max_length' => 120,
			'section'    => 'seller',
		),
		'seller_address'         => array(
			'type'       => 'textarea',
			'max_length' => 500,
			'rows'       => 3,
			'section'    => 'seller',
		),
		'seller_phone'           => array(
			'type'       => 'string',
			'max_length' => 40,
			'dir'        => 'ltr',
			'section'    => 'seller',
		),
		'seller_email'           => array(
			'type'    => 'email',
			'section' => 'seller',
		),
		'seller_tax_id'          => array(
			'type'       => 'string',
			'max_length' => 40,
			'dir'        => 'ltr',
			'section'    => 'seller',
		),
		'seller_registration'    => array(
			'type'       => 'string',
			'max_length' => 40,
			'dir'        => 'ltr',
			'section'    => 'seller',
		),
		'seller_national_id'     => array(
			'type'       => 'string',
			'max_length' => 20,
			'dir'        => 'ltr',
			'section'    => 'seller',
			'languages'  => array( 'fa' ),
		),
		'logo'                   => array(
			'type'    => 'url',
			'section' => 'seller',
		),
		'stamp'                  => array(
			'type'    => 'url',
			'section' => 'seller',
		),
		'prefix'                 => array(
			'type'       => 'string',
			'default'    => 'INV-',
			'max_length' => 20,
			'dir'        => 'ltr',
			'section'    => 'numbering',
			'validate'   => static function ( $value ) {
				return 1 === preg_match( '/^[\p{L}\p{N} ._\/#-]*$/u', (string) $value ) ? true : __( 'Use letters, digits, spaces and . _ / # - only.', 'optikit' );
			},
		),
		'start_number'           => array(
			'type'    => 'int',
			'default' => 1,
			'min'     => 1,
			'max'     => 999999999,
			'section' => 'numbering',
		),
		'yearly_reset'           => array(
			'type'      => 'bool',
			'default'   => false,
			'section'   => 'numbering',
			'languages' => array( 'fa' ),
		),
		'show_sku'               => array(
			'type'    => 'bool',
			'default' => true,
			'section' => 'document',
		),
		'paper'                  => array(
			'type'    => 'select',
			'choices' => array( 'a4', 'a5', 'letter' ),
			'default' => 'a4',
			'section' => 'document',
		),
		'footer_note'            => array(
			'type'       => 'textarea',
			'max_length' => 1000,
			'rows'       => 3,
			'section'    => 'document',
		),
		'moadian_note'           => array(
			'type'      => 'bool',
			'default'   => true,
			'section'   => 'document',
			'languages' => array( 'fa' ),
		),
		'paper_invoice'          => array(
			'type'    => 'bool',
			'default' => false,
			'section' => 'paper',
		),
		'buyer_fields'           => array(
			'type'      => 'bool',
			'default'   => false,
			'section'   => 'buyer',
			'languages' => array( 'fa' ),
		),
		'buyer_company_required' => array(
			'type'      => 'bool',
			'default'   => false,
			'section'   => 'buyer',
			'show_if'   => array( 'buyer_fields' => true ),
			'languages' => array( 'fa' ),
		),
		'buyer_paper_only'       => array(
			'type'      => 'bool',
			'default'   => false,
			'section'   => 'buyer',
			'show_if'   => array(
				'buyer_fields'  => true,
				'paper_invoice' => true,
			),
			'languages' => array( 'fa' ),
		),
		'buyer_paper_required'   => array(
			'type'      => 'bool',
			'default'   => false,
			'section'   => 'buyer',
			'show_if'   => array(
				'buyer_fields'  => true,
				'paper_invoice' => true,
			),
			'languages' => array( 'fa' ),
		),
	),
	'labels'   => static function (): array {
		return array(
			'name'         => __( 'Invoices', 'optikit' ),
			'description'  => __( 'Printable invoices for paid WooCommerce orders. Customers get an "Invoice" button in My Account and on the thank-you page; shop managers print from the order screen or the orders list (several at once). Numbers are assigned automatically and never reused. Prints from the browser or saves as PDF, on A4, A5 or Letter. Persian sites get an Iranian layout with Jalali dates, Persian digits and the amount in words.', 'optikit' ),
			'sections'     => array(
				'seller'    => __( 'Seller', 'optikit' ),
				'numbering' => __( 'Numbering', 'optikit' ),
				'document'  => __( 'Document', 'optikit' ),
				'paper'     => __( 'Paper invoice request', 'optikit' ),
				'buyer'     => __( 'Buyer details at checkout', 'optikit' ),
			),
			'settings'     => array(
				'seller_name'            => __( 'Seller name', 'optikit' ),
				'seller_address'         => __( 'Address', 'optikit' ),
				'seller_phone'           => __( 'Phone', 'optikit' ),
				'seller_email'           => __( 'E-mail', 'optikit' ),
				'seller_tax_id'          => __( 'Tax ID / economic code', 'optikit' ),
				'seller_registration'    => __( 'Company registration number', 'optikit' ),
				'seller_national_id'     => __( 'National ID (شناسه ملی)', 'optikit' ),
				'logo'                   => __( 'Logo image URL', 'optikit' ),
				'stamp'                  => __( 'Stamp or signature image URL', 'optikit' ),
				'prefix'                 => __( 'Invoice number prefix', 'optikit' ),
				'start_number'           => __( 'Start number', 'optikit' ),
				'yearly_reset'           => __( 'Start again from the start number every Jalali year', 'optikit' ),
				'show_sku'               => __( 'Show the product SKU', 'optikit' ),
				'paper'                  => __( 'Paper size', 'optikit' ),
				'footer_note'            => __( 'Footer note', 'optikit' ),
				'moadian_note'           => __( 'Say that the invoice is not an official Moadian e-invoice', 'optikit' ),
				'paper_invoice'          => __( 'Add an "I would like a paper invoice" checkbox to the checkout', 'optikit' ),
				'buyer_paper_only'       => __( 'Show these fields only when a paper invoice is requested', 'optikit' ),
				'buyer_paper_required'   => __( 'Require the national code (for companies: the national ID) when a paper invoice is requested', 'optikit' ),
				'buyer_fields'           => __( 'Ask Iranian buyers for their national code, national ID, economic code and registration number (optional fields)', 'optikit' ),
				'buyer_company_required' => __( 'Require the national ID when a company name is given', 'optikit' ),
			),
			'choices'      => array(
				'paper' => array(
					'a4'     => __( 'A4', 'optikit' ),
					'a5'     => __( 'A5', 'optikit' ),
					'letter' => __( 'Letter', 'optikit' ),
				),
			),
			'placeholders' => array(
				'seller_name' => get_bloginfo( 'name' ),
				'prefix'      => 'INV-',
				'logo'        => 'https://',
				'stamp'       => 'https://',
			),
			'help'         => array(
				'seller_name'    => __( 'Leave empty to use the site title.', 'optikit' ),
				'seller_address' => __( 'Leave empty to use the store address from WooCommerce settings.', 'optikit' ),
				'seller_tax_id'  => __( 'Printed when filled, for example a VAT number or, in Iran, the economic code.', 'optikit' ),
				'logo'           => __( 'Copy the address of an image from the Media Library (Media › Library › the image › Copy URL).', 'optikit' ),
				'stamp'          => __( 'Optional. Printed in the seller signature box.', 'optikit' ),
				'prefix'         => __( 'Stored with each number: changing it later does not change invoices already issued.', 'optikit' ),
				'start_number'   => __( 'The next invoice gets this number, or the last number + 1 if that is higher. Numbers are never reused.', 'optikit' ),
				'yearly_reset'   => __( 'Numbers then include the Jalali year, for example INV-1405-1.', 'optikit' ),
				'paper'          => __( 'The browser\'s print dialog can still change it.', 'optikit' ),
				'footer_note'    => __( 'For example return policy, bank details or a thank-you line.', 'optikit' ),
				'moadian_note'   => __( 'A small line at the bottom of the invoice. Official e-invoices are issued in the tax authority\'s system, not by the store.', 'optikit' ),
				'paper_invoice'  => __( 'Classic and block checkout. The request is saved with the order and shown on the order screen and in order e-mails, so you know which orders need a printed invoice in the parcel.', 'optikit' ),
				'buyer_fields'   => __( 'Shown at checkout (classic and block) only while the billing country is Iran. The numbers are checked and printed on the invoice; included in personal data export and erasure.', 'optikit' ),
			),
		);
	},
);
