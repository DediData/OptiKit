<?php
/**
 * Module API v2: field sanitizing, show_if, validate, requirements, contexts.
 *
 * Kept because these rules are the contract every module (and add-on author)
 * relies on: values reaching module code must have the declared shape, a
 * failed requirement must block turning a module on, and modules written for
 * 1.2 must keep booting in the same requests (ADR-0018 to ADR-0020); a module
 * whose required plugin is missing must stay hidden and off (ADR-0036).
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Core\Dependencies;
use Optikit\Core\Fields;
use Optikit\Core\Registry;
use Optikit\Core\Settings;

final class ModuleApiTest extends Test_Case {

	public function test_sanitize_v2_types(): void {
		$this->assertSame( "a\nb", Fields::sanitize( "a\nb<script>", array( 'type' => 'textarea' ) ) );
		$this->assertSame( 'y', Fields::sanitize( 'evil', array( 'type' => 'select', 'choices' => array( 'x', 'y' ), 'default' => 'y' ) ) );
		$this->assertSame( array( 'a', 'c' ), Fields::sanitize( array( 'c', 'evil', 'a', 'a' ), array( 'type' => 'multiselect', 'choices' => array( 'a', 'b', 'c' ) ) ) );
		$this->assertSame( array(), Fields::sanitize( 'a', array( 'type' => 'multiselect', 'choices' => array( 'a' ) ) ) );
		$this->assertSame( '#abcdef', Fields::sanitize( '#ABCDEF', array( 'type' => 'color' ) ) );
		$this->assertSame( '#111111', Fields::sanitize( 'red;', array( 'type' => 'color', 'default' => '#111111' ) ) );
		$this->assertSame( '', Fields::sanitize( 'javascript:alert(1)', array( 'type' => 'url' ) ) );
		$this->assertSame( 'a@example.org', Fields::sanitize( ' a@example.org ', array( 'type' => 'email' ) ) );
		$list = array(
			'type'      => 'list',
			'max_items' => 2,
			'fields'    => Fields::normalize_schema(
				array(
					'path' => array( 'type' => 'string' ),
					'code' => array( 'type' => 'select', 'choices' => array( '301', '302' ) ),
				),
				true
			),
		);
		$this->assertSame(
			array(
				array( 'path' => '/a', 'code' => '301' ),
				array( 'path' => '', 'code' => '302' ),
			),
			Fields::sanitize( array( array( 'path' => '/a', 'code' => '999', 'extra' => 1 ), 'not-a-row', array( 'code' => '302' ), array( 'path' => '/c' ) ), $list )
		);
	}

	public function test_schema_show_if_and_validate(): void {
		$schema = Fields::normalize_schema(
			array(
				'on'    => array( 'type' => 'bool' ),
				'email' => array(
					'type'     => 'email',
					'show_if'  => array( 'on' => true, 'missing' => 'x' ),
					'validate' => static function ( $value ) {
						return '' !== $value ? true : 'Required.';
					},
				),
				'list'  => array( 'type' => 'list' ),
				'bad'   => array( 'type' => 'nope' ),
			)
		);
		$this->assertSame( array( 'on', 'email' ), array_keys( $schema ), 'unknown types and lists without row fields are dropped' );
		$this->assertSame( array( 'on' => array( true ) ), $schema['email']['show_if'], 'conditions on unknown fields are dropped' );
		$this->assertSame( array(), Fields::errors( $schema, array( 'on' => false, 'email' => '' ) ), 'hidden fields are not validated' );
		$this->assertSame( array( 'email' => 'Required.' ), Fields::errors( $schema, array( 'on' => true, 'email' => '' ) ) );
	}

	public function test_requirements_block_and_dependents(): void {
		$registry = new Registry( new Settings(), OPTIKIT_PATH . 'modules', OPTIKIT_PATH . 'pro-modules.php' );
		$file     = OPTIKIT_PATH . 'modules/disable-emojis/class-disable-emojis.php';
		$labels   = static function (): array {
			return array( 'name' => 'Needs' );
		};
		$registry->register(
			array(
				'id'        => 'needs-things',
				'class'     => 'X',
				'file'      => $file,
				'labels'    => $labels,
				'requires'  => array( 'modules' => array( 'disable-emojis', 'not-installed' ), 'php_extensions' => array( 'no_such_ext' ), 'wp' => '99.0' ),
				'conflicts' => array( 'plugins' => array( 'optikit/optikit.php' ) ),
			)
		);
		$settings = new Settings();
		$settings->set_enabled( 'disable-emojis', false );
		$registry->load_catalogue();
		$types = array_column( Dependencies::unmet( (array) $registry->get( 'needs-things' ), $registry, $settings, true ), 'type' );
		$this->assertSame( array( 'php_extension', 'wp', 'module_off', 'module_missing', 'conflict_plugin' ), $types );
		$this->assertSame( 'free', $registry->get( 'needs-things' )['tier'], 'a hook module outside the Pro catalogue is not Pro' );
	}

	public function test_required_plugins_hide_or_block(): void {
		$meta    = array(
			'id'       => 'shop-thing',
			'requires' => Dependencies::normalize_requires( array( 'plugins' => array( 'some-shop' => '8.9', 'Bad Slug' => '1' ) ) ),
		);
		$version = null;
		$filter  = static function ( $detected, $slug ) use ( &$version ) {
			return 'some-shop' === $slug ? $version : $detected;
		};
		add_filter( 'optikit_plugin_version', $filter, 10, 2 );
		$this->assertSame( array( 'some-shop' => '8.9' ), $meta['requires']['plugins'] );

		Dependencies::reset_plugin_cache();
		$this->assertFalse( Dependencies::plugins_active( $meta ), 'not active: hidden' );
		$this->assertSame( 'some-shop', Dependencies::inactive_plugin( $meta ) );

		$version = '8.5.0';
		Dependencies::reset_plugin_cache();
		$this->assertTrue( Dependencies::plugins_active( $meta ) );
		$problems = Dependencies::unmet( $meta, optikit()->registry(), optikit()->settings(), true );
		$this->assertSame( 'plugin_version', $problems[0]['type'], 'too old: cannot be turned on' );

		$version = '9.0';
		Dependencies::reset_plugin_cache();
		$this->assertSame( array(), Dependencies::unmet( $meta, optikit()->registry(), optikit()->settings(), true ) );

		remove_filter( 'optikit_plugin_version', $filter, 10 );
		Dependencies::reset_plugin_cache();
	}

	public function test_contexts_keep_12_behaviour(): void {
		$this->assertTrue( Registry::context_matches( array( 'admin' ), 'ajax' ), '1.2 modules for admin still run in admin-ajax' );
		$this->assertTrue( Registry::context_matches( array( 'frontend' ), 'login' ) );
		$this->assertTrue( Registry::context_matches( array( 'frontend' ), 'cli' ) );
		$this->assertFalse( Registry::context_matches( array( 'frontend', 'login' ), 'cli' ), 'a module using the new contexts matches exactly' );
		$this->assertFalse( Registry::context_matches( array( 'ajax' ), 'admin' ) );
		$this->assertTrue( Registry::context_matches( array( 'all' ), 'login' ) );
	}
}
