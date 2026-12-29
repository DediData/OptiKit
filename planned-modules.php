<?php
/**
 * Catalogue of planned FREE modules (ADR-0050): metadata only, no code.
 *
 * Free modules the core will ship in a later release. Each is listed on the
 * Modules tab as a card with a "Coming soon" badge: it cannot be turned on,
 * has no settings and carries no Pro or upgrade wording. Entries use the
 * same keys as pro-modules.php (category, subgroup, languages, countries,
 * currencies, labels, optional docs_url) and follow the same scope rules
 * (ADR-0021, ADR-0044, ADR-0046): a card is shown only where its language,
 * country or currency is active, unless "Show all items" is on.
 *
 * When a module is built, add modules/<id>/ with the same id and remove its
 * entry here in the same release (a registered id is never listed as planned).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'persian-normalize-tool'     => array(
		'category'  => 'localization',
		'languages' => array( 'fa' ),
		'subgroup'  => 'letters',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Normalize Existing Content', 'optikit' ),
				'description' => __( 'A tool that turns Arabic ي/ك into Persian ی/ک and fixes digits in existing posts, with a preview of every change before anything is saved.', 'optikit' ),
			);
		},
	),
	'woocommerce-persian-prices' => array(
		'category'  => 'woocommerce',
		'languages' => array( 'fa' ),
		'subgroup'  => 'store',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'WooCommerce Persian Prices and E-mails', 'optikit' ),
				'description' => __( 'Persian digits and Toman/Rial labels in WooCommerce prices, the cart, invoices and customer e-mails.', 'optikit' ),
			);
		},
	),
	'woocommerce-jalali-pickers' => array(
		'category'  => 'woocommerce',
		'languages' => array( 'fa' ),
		'subgroup'  => 'store',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'WooCommerce Jalali Date Pickers', 'optikit' ),
				'description' => __( 'Jalali date pickers for sale dates, coupons and order dates in WooCommerce, saving the same Gregorian dates.', 'optikit' ),
			);
		},
	),
	'iran-checkout-validation'   => array(
		'category'  => 'woocommerce',
		'languages' => array( 'fa' ),
		'subgroup'  => 'store',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Iran Mobile and Postcode Validation', 'optikit' ),
				'description' => __( 'Checks Iranian mobile numbers and 10-digit postcodes at checkout, accepting Persian digits.', 'optikit' ),
			);
		},
	),
	'iran-provinces-cities'      => array(
		'category'  => 'woocommerce',
		'languages' => array( 'fa' ),
		'subgroup'  => 'store',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Iran Provinces and Cities', 'optikit' ),
				'description' => __( 'Lists the provinces of Iran and their cities as drop-downs at checkout and in addresses.', 'optikit' ),
			);
		},
	),
	'rank-math-irt'              => array(
		'category'  => 'localization',
		'languages' => array( 'fa' ),
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Rank Math Toman Schema Fix', 'optikit' ),
				'description' => __( 'Turns the unofficial IRT (Toman) currency into IRR in Rank Math product schema, so search engines accept it.', 'optikit' ),
			);
		},
	),
);
