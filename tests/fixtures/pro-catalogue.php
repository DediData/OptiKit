<?php
/**
 * Test Pro catalogue: one module no add-on registers, and one planned module
 * no OptiKit Pro version ships yet (ADR-0048).
 *
 * @package Optikit
 */

return array(
	'test-locked' => array(
		'category' => 'utilities',
		'labels'   => static function (): array {
			return array( 'name' => 'Locked test module' );
		},
	),
	'test-planned' => array(
		'status'   => 'planned',
		'category' => 'utilities',
		'labels'   => static function (): array {
			return array( 'name' => 'Planned test module' );
		},
	),
);
