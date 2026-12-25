<?php
/**
 * Test Pro catalogue: one module no add-on registers.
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
);
