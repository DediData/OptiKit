<?php
/**
 * Base test case: saves and restores OptiKit's options around each test.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use PHPUnit\Framework\TestCase;

abstract class Test_Case extends TestCase {

	/**
	 * Options saved before the test.
	 *
	 * @var array<string, mixed>
	 */
	private $saved = array();

	protected function setUp(): void {
		foreach ( array( 'optikit_settings', 'optikit_module_versions' ) as $option ) {
			$this->saved[ $option ] = get_option( $option, null );
		}
	}

	protected function tearDown(): void {
		foreach ( $this->saved as $option => $value ) {
			if ( null === $value ) {
				delete_option( $option );
			} else {
				update_option( $option, $value );
			}
		}
		wp_cache_delete( 'alloptions', 'options' );
		wp_set_current_user( 0 );
	}
}
