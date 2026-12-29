<?php
/**
 * Catalogue of OptiKit Pro modules: metadata only, no Pro code.
 *
 * Shown on the OptiKit screen as locked cards while the OptiKit Pro add-on is
 * not active (WordPress.org guideline 5: no locked code in the free plugin).
 * When the add-on registers a module with the same id, the card unlocks.
 * Entries may declare `languages` like modules do (ADR-0021).
 *
 * `status` (ADR-0048): 'planned' while no released OptiKit Pro version ships
 * the module (the card says "Coming soon" and never offers an upgrade for it);
 * remove the key (or set 'available') in the core release that follows the
 * OptiKit Pro release shipping the module. Planned entries stay listed (with
 * a "Coming soon" badge) also while OptiKit Pro is active (ADR-0050).
 * Planned FREE modules are not listed here but in planned-modules.php.
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'jalali-regional-months' => array(
		'status'    => 'planned',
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
	'iran-holidays-calendar' => array(
		'status'    => 'planned',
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
	'edd-toman'              => array(
		'status'    => 'planned',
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
	'jalali-form-fields'     => array(
		'status'    => 'planned',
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
