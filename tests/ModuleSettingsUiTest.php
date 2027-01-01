<?php
/**
 * Inline module settings on the Modules tab (R133, ADR-0058): the tab data
 * carries each module's settings form, old Settings tab links are
 * redirected, and the save path of the inline form (POST
 * optikit/v1/modules/{id}) refuses users without the capability and
 * cookie-authenticated requests without the wp_rest nonce.
 *
 * Kept because the inline form is a write path of the admin screen: its
 * capability and nonce answers are security relevant, and old bookmarked
 * links must keep reaching the settings.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Admin\Dashboard;
use Optikit\Admin\Tab_Registry;

final class ModuleSettingsUiTest extends Test_Case {

	/**
	 * Module with settings used by the tests.
	 */
	const MODULE = 'disable-xmlrpc';

	protected function setUp(): void {
		parent::setUp();
		$GLOBALS['wp_rest_server'] = null;
		rest_get_server();
	}

	protected function tearDown(): void {
		unset( $_SERVER['HTTP_X_WP_NONCE'], $_REQUEST['_wpnonce'], $GLOBALS['wp_rest_auth_cookie'] );
		parent::tearDown();
	}

	private function tabs(): Tab_Registry {
		return new Tab_Registry( optikit()->settings(), optikit()->registry() );
	}

	private function admin(): int {
		$ids = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		wp_set_current_user( (int) $ids[0] );
		return (int) $ids[0];
	}

	private function save( string $mode ): \WP_REST_Response {
		$request = new \WP_REST_Request( 'POST', '/optikit/v1/modules/' . self::MODULE );
		$request->set_param( 'settings', array( 'mode' => $mode ) );
		return rest_do_request( $request );
	}

	private function stored_mode(): string {
		wp_cache_delete( 'alloptions', 'options' );
		$meta = optikit()->registry()->get( self::MODULE );
		return (string) optikit()->settings()->module_settings( self::MODULE, (array) $meta['settings'] )['mode'];
	}

	/**
	 * Entry of one module in the Modules tab data.
	 *
	 * @param array<string, mixed> $data Tab data.
	 * @param string               $id   Module id.
	 * @return array<string, mixed>|null
	 */
	private static function entry( array $data, string $id ): ?array {
		foreach ( $data['categories'] as $category ) {
			foreach ( $category['groups'] as $group ) {
				foreach ( $group['modules'] as $module ) {
					if ( $id === $module['id'] ) {
						return $module;
					}
				}
			}
		}
		return null;
	}

	public function test_modules_tab_carries_the_settings_forms(): void {
		$tabs = $this->tabs();
		$this->assertFalse( $tabs->has( 'settings' ), 'the Settings tab is retired' );
		$data = (array) $tabs->data( 'modules' );

		$with = self::entry( $data, self::MODULE );
		$this->assertNotNull( $with );
		$this->assertTrue( $with['hasSettings'] );
		$keys = array();
		foreach ( $with['sections'] as $section ) {
			foreach ( $section['fields'] as $field ) {
				$keys[] = $field['key'];
			}
		}
		$this->assertContains( 'mode', $keys );

		$without = self::entry( $data, 'disable-self-pingbacks' );
		$this->assertNotNull( $without );
		$this->assertFalse( $without['hasSettings'] );
		$this->assertSame( array(), $without['sections'] );
		$this->assertArrayHasKey( 'settingsOf', $data['i18n'] );
	}

	public function test_old_settings_tab_links_are_redirected(): void {
		$tabs      = $this->tabs();
		$dashboard = new Dashboard( optikit()->registry(), $tabs );
		$modules   = Tab_Registry::url( 'modules' );
		$this->assertSame( $modules, $dashboard->settings_tab_redirect( array( 'page' => 'optikit', 'tab' => 'settings' ) ) );
		$this->assertSame( $modules . '#optikit-settings-fonts', $dashboard->settings_tab_redirect( array( 'page' => 'optikit', 'tab' => 'settings', 'module' => 'fonts' ) ) );
		$this->assertSame( $modules . '#optikit-settings-xxmlrpc', $dashboard->settings_tab_redirect( array( 'tab' => 'settings', 'module' => '"><x>xmlrpc' ) ), 'module id is sanitized' );
		$this->assertNull( $dashboard->settings_tab_redirect( array( 'page' => 'optikit', 'tab' => 'modules' ) ) );
		$this->assertNull( $dashboard->settings_tab_redirect( array( 'page' => 'optikit' ) ) );
		$this->assertNull( $dashboard->settings_tab_redirect( array( 'tab' => array( 'settings' ) ) ) );

		// An add-on that registers its own "settings" tab keeps it.
		$filter = static function ( array $list ): array {
			$list['settings'] = array(
				'label'  => 'Add-on settings',
				'script' => 'https://example.com/settings.js',
				'data'   => '__return_empty_array',
			);
			return $list;
		};
		add_filter( 'optikit_admin_tabs', $filter );
		$addon = new Dashboard( optikit()->registry(), $this->tabs() );
		$this->assertNull( $addon->settings_tab_redirect( array( 'tab' => 'settings' ) ) );
		remove_filter( 'optikit_admin_tabs', $filter );
	}

	public function test_inline_save_needs_the_capability(): void {
		$this->admin();
		$this->assertSame( 200, $this->save( 'all' )->get_status() );

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->save( 'pingbacks' )->get_status() );

		$user = wp_insert_user(
			array(
				'user_login' => 'optikit-test-' . wp_generate_password( 6, false ),
				'user_pass'  => wp_generate_password(),
				'role'       => 'editor',
			)
		);
		wp_set_current_user( (int) $user );
		$status = $this->save( 'pingbacks' )->get_status();
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( (int) $user );
		$this->assertSame( 403, $status );
		$this->assertSame( 'all', $this->stored_mode(), 'refused requests change nothing' );
	}

	public function test_inline_save_needs_the_rest_nonce_with_cookie_auth(): void {
		// Cookie-authenticated request without a nonce: WordPress treats it as logged out.
		$this->admin();
		$this->assertSame( 200, $this->save( 'all' )->get_status() );
		$GLOBALS['wp_rest_auth_cookie'] = true;
		unset( $_SERVER['HTTP_X_WP_NONCE'], $_REQUEST['_wpnonce'] );
		$this->assertTrue( rest_cookie_check_errors( null ) );
		$this->assertSame( 0, get_current_user_id() );
		$this->assertSame( 401, $this->save( 'pingbacks' )->get_status() );
		$this->assertSame( 'all', $this->stored_mode() );

		// A wrong nonce is refused outright.
		$this->admin();
		$GLOBALS['wp_rest_auth_cookie'] = true;
		$_SERVER['HTTP_X_WP_NONCE']     = 'not-a-nonce';
		$result                         = rest_cookie_check_errors( null );
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'rest_cookie_invalid_nonce', $result->get_error_code() );

		// The nonce the screen sends (wp.apiFetch): saved.
		$this->admin();
		$GLOBALS['wp_rest_auth_cookie'] = true;
		$_SERVER['HTTP_X_WP_NONCE']     = wp_create_nonce( 'wp_rest' );
		// @: on success WordPress sends a fresh X-WP-Nonce header, impossible after PHPUnit's output.
		$this->assertTrue( @rest_cookie_check_errors( null ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		$this->assertGreaterThan( 0, get_current_user_id() );
		$response = $this->save( 'pingbacks' );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'pingbacks', $response->get_data()['settings']['mode'] );
		$this->assertSame( 'pingbacks', $this->stored_mode() );
	}
}
