<?php
/**
 * Settings: schema sanitizing, delta writes, fail-safe threshold.
 *
 * Kept because these protect non-obvious behaviour: lost updates between
 * requests (ADR-0008) and the values that reach module code.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Core\Settings;

final class SettingsTest extends Test_Case {

	public function test_sanitize_value_by_type(): void {
		$this->assertTrue( Settings::sanitize_value( '1', array( 'type' => 'bool' ) ) );
		$this->assertFalse( Settings::sanitize_value( 'false', array( 'type' => 'bool' ) ) );
		$this->assertSame( 10, Settings::sanitize_value( '99', array( 'type' => 'int', 'min' => 1, 'max' => 10 ) ) );
		$this->assertSame( 1, Settings::sanitize_value( '-5', array( 'type' => 'int', 'min' => 1 ) ) );
		$this->assertSame( 7, Settings::sanitize_value( 'abc', array( 'type' => 'int', 'default' => 7 ) ) );
		$this->assertSame( 'b', Settings::sanitize_value( 'b', array( 'type' => 'enum', 'choices' => array( 'a', 'b' ) ) ) );
		$this->assertSame( 'a', Settings::sanitize_value( 'evil', array( 'type' => 'enum', 'choices' => array( 'a', 'b' ), 'default' => 'a' ) ) );
		$this->assertSame( 'abc', Settings::sanitize_value( '<b>abcdef</b>', array( 'type' => 'string', 'max_length' => 3 ) ) );
		$this->assertSame( '', Settings::sanitize_value( 'javascript:alert(1)', array( 'type' => 'string', 'format' => 'url' ) ) );
		$this->assertSame( 'https://example.org', Settings::sanitize_value( 'https://example.org', array( 'type' => 'string', 'format' => 'url' ) ) );
		$this->assertSame( 'a@example.org', Settings::sanitize_value( ' a@example.org ', array( 'type' => 'string', 'format' => 'email' ) ) );
		$this->assertSame( '', Settings::sanitize_value( array( 'x' ), array( 'type' => 'string' ) ) );
	}

	public function test_writes_from_stale_objects_keep_each_other(): void {
		update_option( Settings::OPTION, array( 'enabled' => array() ) );
		// Two "requests" that loaded the settings before either wrote.
		$first  = new Settings();
		$second = new Settings();
		$schema = array( 'mode' => array( 'type' => 'enum', 'choices' => array( 'all', 'pingbacks' ), 'default' => 'all' ) );

		$this->assertTrue( $first->set_enabled( 'disable-emojis', true ) );
		$this->assertTrue( $second->set_enabled( 'disable-xmlrpc', true ) );
		$second->update_module_settings( 'disable-xmlrpc', $schema, array( 'mode' => 'pingbacks' ) );
		$first->record_fault( 'some-module', 'boom' );

		$fresh = new Settings();
		$fresh->reload();
		$this->assertEqualsCanonicalizing( array( 'disable-emojis', 'disable-xmlrpc' ), $fresh->enabled_ids() );
		$this->assertSame( array( 'mode' => 'pingbacks' ), $fresh->module_settings( 'disable-xmlrpc', $schema ) );
		$this->assertArrayHasKey( 'some-module', $fresh->faults() );
		// The in-memory copy follows what was stored.
		$this->assertEqualsCanonicalizing( array( 'disable-emojis', 'disable-xmlrpc' ), $first->enabled_ids() );
	}

	public function test_failure_threshold_disables_on_second_error_in_window(): void {
		update_option( Settings::OPTION, array( 'enabled' => array( 'disable-emojis' ) ) );
		$settings = new Settings();
		$this->assertFalse( $settings->record_failure( 'disable-emojis', 'first', __FILE__, 10, 2, 600 ) );
		$this->assertTrue( $settings->is_enabled( 'disable-emojis' ) );
		$this->assertSame( array(), $settings->disabled_faults() );
		$this->assertTrue( $settings->record_failure( 'disable-emojis', 'second', __FILE__, 11, 2, 600 ) );
		$this->assertFalse( $settings->is_enabled( 'disable-emojis' ) );
		$fault = $settings->disabled_faults()['disable-emojis'];
		$this->assertSame( 2, $fault['count'] );
		$this->assertSame( 11, $fault['line'] );
		$this->assertStringEndsWith( 'SettingsTest.php', $fault['file'] );
	}

	public function test_forget_module_removes_only_that_module(): void {
		update_option(
			Settings::OPTION,
			array(
				'enabled' => array( 'a-mod', 'b-mod' ),
				'modules' => array(
					'a-mod' => array( 'x' => 1 ),
					'b-mod' => array( 'y' => 2 ),
				),
			)
		);
		$settings = new Settings();
		$settings->forget_module( 'a-mod' );
		$this->assertSame( array( 'b-mod' ), $settings->enabled_ids() );
		$this->assertSame( array( 'b-mod' => array( 'y' => 2 ) ), $settings->all_module_settings() );
	}
}
