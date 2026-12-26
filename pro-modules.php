<?php
/**
 * Catalogue of OptiKit Pro modules: metadata only, no Pro code.
 *
 * Shown on the OptiKit screen as locked cards while the OptiKit Pro add-on is
 * not active (WordPress.org guideline 5: no locked code in the free plugin).
 * When the add-on registers a module with the same id, the card unlocks.
 * Entries may declare `languages` like modules do (ADR-0021).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'persian-date'               => array(
		'category'  => 'localization',
		// Language module (ADR-0021): only shown when Persian is active on the site.
		'languages' => array( 'fa' ),
		'subgroup'  => 'dates',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Persian Date (Jalali)', 'optikit' ),
				'description' => __( 'Shows dates in the Persian (Jalali / Solar Hijri) calendar with a shortcode, with Persian or Latin digits.', 'optikit' ),
			);
		},
	),
	'jalali-dual-date'           => array(
		'category'  => 'localization',
		'languages' => array( 'fa' ),
		'subgroup'  => 'dates',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Dual Dates (Jalali + Gregorian)', 'optikit' ),
				'description' => __( 'Shows the Jalali date together with the Gregorian date, for example "۴ دی ۱۴۰۵ (25 December 2026)", with your choice of order and separator.', 'optikit' ),
			);
		},
	),
	'jalali-url-archives'        => array(
		'category'  => 'localization',
		'languages' => array( 'fa' ),
		'subgroup'  => 'dates',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Jalali Archive Addresses', 'optikit' ),
				'description' => __( 'Pretty Jalali archive addresses such as /1405/10/ for years, months and days, with correct titles and canonical links.', 'optikit' ),
			);
		},
	),
	'jalali-calendar-widget'     => array(
		'category'  => 'localization',
		'languages' => array( 'fa' ),
		'subgroup'  => 'dates',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Jalali Calendar Widget', 'optikit' ),
				'description' => __( 'A Jalali month calendar block and widget that links the days that have posts.', 'optikit' ),
			);
		},
	),
	'jalali-regional-months'     => array(
		'category'  => 'localization',
		'languages' => array( 'prs', 'fa_AF', 'ckb', 'ps' ),
		'subgroup'  => 'dates',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Regional Month Names (Dari, Kurdish, Pashto)', 'optikit' ),
				'description' => __( 'Uses the month names of Afghanistan (Dari and Pashto) or Kurdish for Jalali dates.', 'optikit' ),
			);
		},
	),
	'iran-holidays-calendar'     => array(
		'category'  => 'localization',
		'languages' => array( 'fa' ),
		'subgroup'  => 'dates',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Iran Official Holidays', 'optikit' ),
				'description' => __( 'Marks the official holidays of Iran in the Jalali calendar widget and the date pickers, with a list for developers.', 'optikit' ),
			);
		},
	),
	'persian-number-format'      => array(
		'category'  => 'localization',
		'languages' => array( 'fa' ),
		'subgroup'  => 'digits',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Persian Digits in Formatted Numbers', 'optikit' ),
				'description' => __( 'Persian digits and separators in numbers that WordPress and plugins format with number_format_i18n(), such as counts and prices.', 'optikit' ),
			);
		},
	),
	'persian-zwnj-fixer'         => array(
		'category'  => 'localization',
		'languages' => array( 'fa' ),
		'subgroup'  => 'letters',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Persian Half-Space (ZWNJ) Fixer', 'optikit' ),
				'description' => __( 'Fixes half-spaces in Persian text (می‌شود, کتاب‌ها) when you save, with a preview of every change.', 'optikit' ),
			);
		},
	),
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
	'edd-toman'                  => array(
		'category'  => 'woocommerce',
		'languages' => array( 'fa' ),
		'subgroup'  => 'store',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Easy Digital Downloads Toman', 'optikit' ),
				'description' => __( 'Adds the Toman and Rial currencies to Easy Digital Downloads.', 'optikit' ),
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
	'jalali-form-fields'         => array(
		'category'  => 'localization',
		'languages' => array( 'fa' ),
		'subgroup'  => 'dates',
		'labels'    => static function (): array {
			return array(
				'name'        => __( 'Jalali Date Fields for Form and Field Plugins', 'optikit' ),
				'description' => __( 'Jalali date fields for ACF, Elementor Forms, JetEngine and Dokan, saving the same Gregorian values these plugins expect.', 'optikit' ),
			);
		},
	),
);
