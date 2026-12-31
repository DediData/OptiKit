<?php
/**
 * Payment Gateways: Feature metadata (read without loading the Feature class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'                => 'payments',
	'class'             => 'Optikit\\Features\\Payments',
	'file'              => __DIR__ . '/class-payments.php',
	// Data schema version: tables optikit_payments and optikit_payment_logs (1, ADR-0041), optikit_payment_receipts (2, ADR-0052),
	// gateway secrets encrypted at rest (3, ADR-0054).
	'version'           => 3,
	'requires'          => array(
		'php_extensions' => array( 'json' ),
	),
	// optikit_payments_view (transactions), optikit_payments_manage (gateways).
	'capabilities'      => array( 'view', 'manage' ),
	// Granted dynamically (ADR-0033 §5). Store managers see and re-check transactions; only site
	// administrators change gateways (merchant codes, terminals, service addresses), ADR-0052.
	'base_capabilities' => array(
		'view'   => array( 'manage_woocommerce', 'manage_options' ),
		'manage' => array( 'manage_options' ),
	),
	'docs_url'          => 'https://github.com/DediData/OptiKit/blob/main/docs/PAYMENTS.md',
	// Scope (ADR-0044, ADR-0046): Iranian (Shaparak) gateways, shown only where the store charges in rials or tomans, whatever the store country.
	'currencies'        => array( 'IRR', 'IRT', 'IRHR', 'IRHT' ),
	// Built-in consumers active now; forms add theirs with the optikit_feature_consumers filter (ADR-0044).
	'consumers'         => static function (): array {
		return class_exists( 'WooCommerce', false ) ? array( 'woocommerce' ) : array();
	},
	'labels'            => static function (): array {
		return array(
			'name'        => __( 'Payment Gateways', 'optikit' ),
			'menu'        => __( 'Payment Gateways', 'optikit' ),
			'description' => __( 'Iranian online payment gateways (Zarinpal, Zibal, Bank Mellat, Saman, Pasargad) for WooCommerce, with a transaction log. One payment layer that other forms can use later.', 'optikit' ),
		);
	},
);
