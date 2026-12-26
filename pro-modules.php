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
	'persian-date' => array(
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
);
