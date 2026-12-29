<?php
/**
 * Payment Forms: Feature metadata (read without loading the Feature class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'                => 'payment-forms',
	'class'             => 'Optikit\\Features\\Payment_Forms',
	'file'              => __DIR__ . '/class-payment-forms.php',
	// Data schema version: table optikit_payment_forms (ADR-0047).
	'version'           => 1,
	'requires'          => array(
		'php_extensions' => array( 'json' ),
	),
	// optikit_payment_forms_manage: create, edit and delete forms.
	'capabilities'      => array( 'manage' ),
	'base_capabilities' => array( 'manage_options' ),
	'docs_url'          => 'https://github.com/DediData/OptiKit/blob/main/docs/PAYMENT_FORMS.md',
	// Scope (ADR-0047): forms charge in rials or tomans through the Iranian gateways.
	'currencies'        => array( 'IRR', 'IRT', 'IRHR', 'IRHT' ),
	// Runs early on every request while the Feature is on (ADR-0047): Payment Forms is a
	// consumer of Payment Gateways, and the currencies of its forms count as scope context.
	'setup'             => static function (): void {
		add_filter(
			'optikit_feature_consumers',
			static function ( $consumers, $feature ) {
				$consumers = (array) $consumers;
				if ( 'payments' === $feature ) {
					$consumers[] = 'payment-forms';
				}
				return $consumers;
			},
			10,
			2
		);
		add_filter(
			'optikit_scope_context',
			static function ( $context ) {
				$context = (array) $context;
				$stored  = get_option( 'optikit_payment_forms_currencies', array() );
				foreach ( is_array( $stored ) ? $stored : array() as $currency ) {
					$context['currencies'][] = (string) $currency;
				}
				return $context;
			}
		);
	},
	'labels'            => static function (): array {
		return array(
			'name'        => __( 'Payment Forms', 'optikit' ),
			'menu'        => __( 'Payment Forms', 'optikit' ),
			'description' => __( 'Simple online payment forms: the visitor enters their details and the amount (fixed, free or chosen from preset amounts) and pays through the Payment Gateways. Block and shortcode, receipt with tracking code, e-mails, anti-spam.', 'optikit' ),
		);
	},
);
