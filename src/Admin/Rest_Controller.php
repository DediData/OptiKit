<?php
/**
 * REST endpoints used by the OptiKit admin screen.
 *
 * @package Optikit
 */

namespace Optikit\Admin;

use Optikit\Core\Plugin;
use Optikit\Core\Registry;
use Optikit\Core\Settings;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Routes:
 * - POST optikit/v1/modules/{id}             enabled (bool) and/or settings (object)
 * - POST optikit/v1/notices/{notice}/dismiss  upsell | fault-{id}
 * - GET  optikit/v1/admin/tabs/{tab}           structured data of one screen tab (ADR-0007)
 *
 * Every route requires the OptiKit capability (manage_options, filter optikit_capability). Cookie-authenticated requests must send
 * the wp_rest nonce (wp.apiFetch does this), otherwise WordPress treats the
 * request as logged out and the permission check fails.
 */
final class Rest_Controller {

	const REST_NAMESPACE = 'optikit/v1';

	const UPSELL_META = 'optikit_dismissed_upsell';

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
	 * Tab registry.
	 *
	 * @var Tab_Registry
	 */
	private $tabs;

	/**
	 * Creates the controller.
	 *
	 * @param Settings     $settings Settings service.
	 * @param Registry     $registry Module registry.
	 * @param Tab_Registry $tabs     Tab registry.
	 */
	public function __construct( Settings $settings, Registry $registry, Tab_Registry $tabs ) {
		$this->settings = $settings;
		$this->registry = $registry;
		$this->tabs     = $tabs;
	}

	/**
	 * Registers the routes (on rest_api_init).
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/modules/(?P<id>[a-z0-9-]+)',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_module' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'id'       => array(
						'type'     => 'string',
						'pattern'  => '^[a-z0-9-]+$',
						'required' => true,
					),
					'enabled'  => array(
						'type' => 'boolean',
					),
					'settings' => array(
						'type' => 'object',
					),
				),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/notices/(?P<notice>[a-z0-9-]+)/dismiss',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'dismiss_notice' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'notice' => array(
						'type'     => 'string',
						'pattern'  => '^[a-z0-9-]+$',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/admin/tabs/(?P<tab>[a-z0-9-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_tab' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'tab' => array(
						'type'     => 'string',
						'pattern'  => '^[a-z0-9-]+$',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Permission check for every route.
	 *
	 * @return bool
	 */
	public function can_manage(): bool {
		return current_user_can( Plugin::capability() );
	}

	/**
	 * Turns a module on or off and/or saves its settings.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_module( WP_REST_Request $request ) {
		$this->registry->load_catalogue();
		$id   = (string) $request->get_param( 'id' );
		$meta = $this->registry->get( $id );

		if ( null === $meta ) {
			$locked = $this->registry->locked_pro_modules();
			if ( isset( $locked[ $id ] ) ) {
				return new WP_Error( 'optikit_pro_required', __( 'This module needs OptiKit Pro.', 'optikit' ), array( 'status' => 403 ) );
			}
			return new WP_Error( 'optikit_unknown_module', __( 'Unknown module.', 'optikit' ), array( 'status' => 404 ) );
		}

		$schema   = (array) $meta['settings'];
		$settings = $request->get_param( 'settings' );
		if ( is_array( $settings ) ) {
			$this->settings->update_module_settings( $id, $schema, $settings );
		}

		$enabled = $request->get_param( 'enabled' );
		if ( null !== $enabled ) {
			$enabled = (bool) $enabled;
			if ( $enabled !== $this->settings->is_enabled( $id ) ) {
				$ran = $this->registry->safely(
					$id,
					function () use ( $meta, $enabled ): void {
						$module = $this->registry->instance( $meta );
						if ( $enabled ) {
							$module->on_enable();
						} else {
							$module->on_disable();
						}
					}
				);
				if ( ! $ran ) {
					return new WP_Error( 'optikit_module_failed', __( 'The module reported an error and was turned off.', 'optikit' ), array( 'status' => 500 ) );
				}
				if ( ! $this->settings->set_enabled( $id, $enabled ) ) {
					return new WP_Error( 'optikit_busy', __( 'The settings are being saved by another request. Please try again.', 'optikit' ), array( 'status' => 503 ) );
				}
			}
		}

		return new WP_REST_Response(
			array(
				'id'       => $id,
				'enabled'  => $this->settings->is_enabled( $id ),
				'settings' => $this->settings->module_settings( $id, $schema ),
			)
		);
	}

	/**
	 * Structured data of one tab of the OptiKit screen. Plain data, never markup:
	 * the tab's script builds the DOM with safe APIs (ADR-0007).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_tab( WP_REST_Request $request ) {
		$tab  = (string) $request->get_param( 'tab' );
		$data = $this->tabs->data_or_error( $tab );
		if ( null === $data ) {
			return new WP_Error( 'optikit_unknown_tab', __( 'Unknown tab.', 'optikit' ), array( 'status' => 404 ) );
		}
		if ( $data instanceof WP_Error ) {
			return $data;
		}
		$response = new WP_REST_Response(
			array(
				'tab'  => $tab,
				'data' => $data,
			)
		);
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * Remembers that a notice was dismissed.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function dismiss_notice( WP_REST_Request $request ) {
		$notice = (string) $request->get_param( 'notice' );
		if ( 'upsell' === $notice ) {
			update_user_meta( get_current_user_id(), self::UPSELL_META, 1 );
			return new WP_REST_Response( array( 'dismissed' => $notice ) );
		}
		if ( 0 === strpos( $notice, 'fault-' ) ) {
			$this->settings->clear_fault( substr( $notice, 6 ) );
			return new WP_REST_Response( array( 'dismissed' => $notice ) );
		}
		return new WP_Error( 'optikit_unknown_notice', __( 'Unknown notice.', 'optikit' ), array( 'status' => 404 ) );
	}
}
