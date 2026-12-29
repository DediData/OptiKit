<?php
/**
 * REST routes: permissions, unknown ids, locked Pro modules.
 *
 * Kept because these routes are the only write path of the admin screen;
 * their permission answers are security relevant.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Admin\Rest_Controller;
use Optikit\Admin\Tab_Registry;
use Optikit\Core\Plugin;
use Optikit\Core\Registry;
use Optikit\Core\Settings_Transfer;

final class RestTest extends Test_Case {

	protected function setUp(): void {
		parent::setUp();
		// Services with a test Pro catalogue that has a module no add-on registers.
		$plugin = optikit();
		$plugin->set(
			'registry',
			static function ( Plugin $p ): Registry {
				return new Registry( $p->settings(), OPTIKIT_PATH . 'modules', __DIR__ . '/fixtures/pro-catalogue.php' );
			}
		);
		$plugin->set(
			'tabs',
			static function ( Plugin $p ): Tab_Registry {
				return new Tab_Registry( $p->settings(), $p->registry() );
			}
		);
		$plugin->set(
			'transfer',
			static function ( Plugin $p ): Settings_Transfer {
				return new Settings_Transfer( $p->settings(), $p->registry() );
			}
		);
		$plugin->set(
			'rest',
			static function ( Plugin $p ): Rest_Controller {
				return new Rest_Controller( $p->settings(), $p->registry(), $p->get( 'tabs' ), $p->get( 'transfer' ) );
			}
		);
		$GLOBALS['wp_rest_server'] = null;
		rest_get_server();
	}

	private function request( string $method, string $route, array $body = array() ): \WP_REST_Response {
		$request = new \WP_REST_Request( $method, '/optikit/v1' . $route );
		foreach ( $body as $key => $value ) {
			$request->set_param( $key, $value );
		}
		return rest_do_request( $request );
	}

	private function admin(): void {
		$ids = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		wp_set_current_user( (int) $ids[0] );
	}

	public function test_logged_out_and_subscriber_are_refused(): void {
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->request( 'POST', '/modules/disable-emojis', array( 'enabled' => true ) )->get_status() );
		$this->assertSame( 401, $this->request( 'GET', '/settings/export' )->get_status() );
		$user = wp_insert_user(
			array(
				'user_login' => 'optikit-test-' . wp_generate_password( 6, false ),
				'user_pass'  => wp_generate_password(),
				'role'       => 'subscriber',
			)
		);
		wp_set_current_user( (int) $user );
		$status = $this->request( 'GET', '/admin/tabs/modules' )->get_status();
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( (int) $user );
		$this->assertSame( 403, $status );
	}

	public function test_unknown_and_locked_modules(): void {
		$this->admin();
		$this->assertSame( 404, $this->request( 'POST', '/modules/no-such-module', array( 'enabled' => true ) )->get_status() );
		$locked = $this->request( 'POST', '/modules/test-locked', array( 'enabled' => true ) );
		$this->assertSame( 403, $locked->get_status() );
		$this->assertSame( 'optikit_pro_required', $locked->get_data()['code'] );
		// A planned Pro module is refused as not available yet, not as "needs OptiKit Pro" (ADR-0048).
		$planned = $this->request( 'POST', '/modules/test-planned', array( 'enabled' => true ) );
		$this->assertSame( 403, $planned->get_status() );
		$this->assertSame( 'optikit_pro_planned', $planned->get_data()['code'] );
		// A planned free module (planned-modules.php) is listed as "Coming soon" and cannot be turned on (ADR-0050).
		$soon = $this->request( 'POST', '/modules/persian-normalize-tool', array( 'enabled' => true ) );
		$this->assertSame( 403, $soon->get_status() );
		$this->assertSame( 'optikit_module_planned', $soon->get_data()['code'] );
		$this->assertSame( 404, $this->request( 'GET', '/admin/tabs/no-such-tab' )->get_status() );
	}

	public function test_admin_saves_validated_settings(): void {
		$this->admin();
		$response = $this->request(
			'POST',
			'/modules/disable-xmlrpc',
			array(
				'enabled'  => true,
				'settings' => array(
					'mode'  => 'not-a-choice',
					'extra' => 'dropped',
				),
			)
		);
		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( $response->get_data()['enabled'] );
		$this->assertSame( array( 'mode' => 'all' ), $response->get_data()['settings'] );
	}
}
