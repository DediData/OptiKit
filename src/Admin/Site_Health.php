<?php
/**
 * Site Health tests and debug information.
 *
 * @package Optikit
 */

namespace Optikit\Admin;

use Optikit\Core\Fail_Safe;
use Optikit\Core\Migrations;
use Optikit\Core\Module;
use Optikit\Core\Registry;
use Optikit\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds to Tools › Site Health (ADR-0015):
 * - test "OptiKit modules": modules the fail-safe turned off, safe mode;
 * - test "XML-RPC is blocked" (only while Disable XML-RPC runs in "all" mode):
 *   a loopback POST to xmlrpc.php must answer 403 (async, REST route
 *   optikit/v1/site-health/xmlrpc);
 * - debug information section "OptiKit": versions, safe mode, enabled modules.
 */
final class Site_Health {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Module registry.
	 *
	 * @var Registry
	 */
	private $registry;

	/**
	 * Creates the Site Health integration.
	 *
	 * @param Settings $settings Settings service.
	 * @param Registry $registry Module registry.
	 */
	public function __construct( Settings $settings, Registry $registry ) {
		$this->settings = $settings;
		$this->registry = $registry;
	}

	/**
	 * Adds the filters (admin requests).
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'site_status_tests', array( $this, 'tests' ) );
		add_filter( 'debug_information', array( $this, 'debug_information' ) );
	}

	/**
	 * Registers the tests.
	 *
	 * @param mixed $tests Site Health tests.
	 * @return mixed
	 */
	public function tests( $tests ) {
		if ( ! is_array( $tests ) ) {
			return $tests;
		}
		$tests['direct']['optikit_modules'] = array(
			'label' => __( 'OptiKit modules', 'optikit' ),
			'test'  => array( $this, 'test_modules' ),
		);
		if ( $this->xmlrpc_all_mode() ) {
			$tests['async']['optikit_xmlrpc'] = array(
				'label'             => __( 'XML-RPC is blocked', 'optikit' ),
				'test'              => rest_url( Rest_Controller::REST_NAMESPACE . '/site-health/xmlrpc' ),
				'has_rest'          => true,
				'async_direct_test' => array( $this, 'test_xmlrpc' ),
			);
		}
		return $tests;
	}

	/**
	 * Test: no module turned off by the fail-safe, no safe mode.
	 *
	 * @return array<string, mixed>
	 */
	public function test_modules(): array {
		$result = array(
			'label'       => __( 'OptiKit modules run without errors', 'optikit' ),
			'status'      => 'good',
			'badge'       => self::badge(),
			'description' => '<p>' . esc_html__( 'No OptiKit module was turned off after an error.', 'optikit' ) . '</p>',
			'actions'     => '',
			'test'        => 'optikit_modules',
		);
		$faults = $this->settings->disabled_faults();
		if ( array() !== $faults ) {
			$this->registry->load_catalogue();
			$items = '';
			foreach ( $faults as $id => $fault ) {
				$meta   = $this->registry->get( $id );
				$name   = null !== $meta ? Module::labels( $meta )['name'] : $id;
				$items .= '<li><strong>' . esc_html( $name ) . '</strong>: ' . esc_html( $fault['message'] ) . '</li>';
			}
			$result['label']       = __( 'OptiKit turned off modules after errors', 'optikit' );
			$result['status']      = 'recommended';
			$result['description'] = '<p>' . esc_html__( 'These modules caused errors and were turned off. Your site keeps working without them.', 'optikit' ) . '</p><ul>' . $items . '</ul>';
			$result['actions']     = '<a href="' . esc_url( Tab_Registry::url( 'modules' ) ) . '">' . esc_html__( 'Open OptiKit', 'optikit' ) . '</a>';
		}
		if ( Fail_Safe::safe_mode() ) {
			$result['label']        = __( 'OptiKit safe mode is on', 'optikit' );
			$result['status']       = 'recommended';
			$result['description'] .= '<p>' . esc_html__( 'OPTIKIT_SAFE_MODE is defined, so no OptiKit module runs. Remove it from wp-config.php when you are done.', 'optikit' ) . '</p>';
		}
		return $result;
	}

	/**
	 * Test: xmlrpc.php answers 403 while Disable XML-RPC is in "all" mode
	 * (a server rule or another plugin may answer first). Loopback request to
	 * this site only.
	 *
	 * @return array<string, mixed>
	 */
	public function test_xmlrpc(): array {
		$result   = array(
			'label'       => __( 'XML-RPC is blocked', 'optikit' ),
			'status'      => 'good',
			'badge'       => self::badge(),
			'description' => '<p>' . esc_html__( 'Requests to xmlrpc.php are refused (HTTP 403).', 'optikit' ) . '</p>',
			'actions'     => '',
			'test'        => 'optikit_xmlrpc',
		);
		$response = wp_remote_post(
			site_url( 'xmlrpc.php' ),
			array(
				'timeout'   => 10,
				'sslverify' => (bool) apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
				'body'      => '<?xml version="1.0"?><methodCall><methodName>system.listMethods</methodName></methodCall>',
				'headers'   => array( 'Content-Type' => 'text/xml' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			$result['label']       = __( 'OptiKit could not check whether XML-RPC is blocked', 'optikit' );
			$result['status']      = 'recommended';
			$result['description'] = '<p>' . esc_html( sprintf( /* translators: %s: error message. */ __( 'The loopback request to xmlrpc.php failed: %s', 'optikit' ), $response->get_error_message() ) ) . '</p>';
			return $result;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 403 !== $code ) {
			$result['label']       = __( 'XML-RPC still answers requests', 'optikit' );
			$result['status']      = 'critical';
			$result['description'] = '<p>' . esc_html( sprintf( /* translators: %d: HTTP status code. */ __( 'Disable XML-RPC is on ("whole API"), but xmlrpc.php answered with HTTP %d instead of 403. A cache, a server rule or another plugin may answer before OptiKit.', 'optikit' ), $code ) ) . '</p>';
		}
		return $result;
	}

	/**
	 * Debug information section "OptiKit".
	 *
	 * @param mixed $info Debug information.
	 * @return mixed
	 */
	public function debug_information( $info ) {
		if ( ! is_array( $info ) ) {
			return $info;
		}
		$this->registry->load_catalogue();
		$versions = Migrations::module_versions();
		$enabled  = array();
		foreach ( $this->settings->enabled_ids() as $id ) {
			$meta      = $this->registry->get( $id );
			$version   = null !== $meta && '' !== $meta['version'] ? (string) $meta['version'] : ( isset( $versions[ $id ] ) ? $versions[ $id ] : '' );
			$enabled[] = $id . ( '' !== $version ? ' ' . $version : '' ) . ( null === $meta ? ' (' . __( 'not registered', 'optikit' ) . ')' : '' );
		}
		$fields          = array(
			'version'    => array(
				'label' => __( 'Version', 'optikit' ),
				'value' => OPTIKIT_VERSION,
			),
			'db_version' => array(
				'label' => __( 'Data version', 'optikit' ),
				'value' => Migrations::stored_version(),
			),
			'pro'        => array(
				'label' => __( 'OptiKit Pro', 'optikit' ),
				'value' => defined( 'OPTIKIT_PRO_VERSION' ) ? (string) constant( 'OPTIKIT_PRO_VERSION' ) : __( 'Not active', 'optikit' ),
				'debug' => defined( 'OPTIKIT_PRO_VERSION' ) ? (string) constant( 'OPTIKIT_PRO_VERSION' ) : 'inactive',
			),
			'safe_mode'  => array(
				'label' => __( 'Safe mode', 'optikit' ),
				'value' => Fail_Safe::safe_mode() ? __( 'On', 'optikit' ) : __( 'Off', 'optikit' ),
				'debug' => Fail_Safe::safe_mode() ? 'on' : 'off',
			),
			'enabled'    => array(
				'label' => __( 'Enabled modules', 'optikit' ),
				'value' => array() !== $enabled ? implode( ', ', $enabled ) : __( 'None', 'optikit' ),
				'debug' => implode( ', ', $enabled ),
			),
			'faults'     => array(
				'label' => __( 'Modules turned off after errors', 'optikit' ),
				'value' => (string) count( $this->settings->disabled_faults() ),
			),
		);
		$info['optikit'] = array(
			'label'  => __( 'OptiKit', 'optikit' ),
			'fields' => $fields,
		);
		return $info;
	}

	/**
	 * Whether Disable XML-RPC is on in "all" mode.
	 *
	 * @return bool
	 */
	public function xmlrpc_all_mode(): bool {
		if ( ! $this->settings->is_enabled( 'disable-xmlrpc' ) || Fail_Safe::safe_mode() ) {
			return false;
		}
		$this->registry->load_catalogue();
		$meta = $this->registry->get( 'disable-xmlrpc' );
		if ( null === $meta ) {
			return false;
		}
		$values = $this->settings->module_settings( 'disable-xmlrpc', (array) $meta['settings'] );
		return isset( $values['mode'] ) && 'all' === $values['mode'];
	}

	/**
	 * Badge of the OptiKit tests.
	 *
	 * @return array<string, string>
	 */
	private static function badge(): array {
		return array(
			'label' => __( 'OptiKit', 'optikit' ),
			'color' => 'blue',
		);
	}
}
