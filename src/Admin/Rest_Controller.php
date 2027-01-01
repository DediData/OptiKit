<?php
/**
 * REST endpoints used by the OptiKit admin screen.
 *
 * @package Optikit
 */

namespace Optikit\Admin;

use Optikit\Core\Fields;
use Optikit\Core\Plugin;
use Optikit\Core\Registry;
use Optikit\Core\Settings;
use Optikit\Core\Settings_Transfer;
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
 * - POST optikit/v1/notices/{notice}/dismiss  upsell | fault-{id} | spam-shield-overlap | editor-switcher-overlap | classic-widgets-overlap
 * - GET  optikit/v1/admin/tabs/{tab}           structured data of one screen tab (ADR-0007)
 * - GET  optikit/v1/settings/export            settings as a JSON document (ADR-0014)
 * - POST optikit/v1/settings/import            document (object), dry_run (bool)
 * - POST optikit/v1/settings/general           keep_data (bool) and/or show_all (bool; all_languages is the pre-1.13.0 alias)
 * - GET  optikit/v1/site-health/xmlrpc         async Site Health test (view_site_health_checks)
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
	 * Settings export/import.
	 *
	 * @var Settings_Transfer
	 */
	private $transfer;

	/**
	 * Creates the controller.
	 *
	 * @param Settings          $settings Settings service.
	 * @param Registry          $registry Module registry.
	 * @param Tab_Registry      $tabs     Tab registry.
	 * @param Settings_Transfer $transfer Settings export/import.
	 */
	public function __construct( Settings $settings, Registry $registry, Tab_Registry $tabs, Settings_Transfer $transfer ) {
		$this->settings = $settings;
		$this->registry = $registry;
		$this->tabs     = $tabs;
		$this->transfer = $transfer;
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
			'/settings/export',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'export_settings' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/settings/import',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'import_settings' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'document' => array(
						'type'     => 'object',
						'required' => true,
					),
					'dry_run'  => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/settings/general',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'update_general' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'keep_data'     => array(
						'type' => 'boolean',
					),
					'show_all'      => array(
						'type' => 'boolean',
					),
					// Name before 1.13.0 (ADR-0044).
					'all_languages' => array(
						'type' => 'boolean',
					),
				),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/site-health/xmlrpc',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'site_health_xmlrpc' ),
				'permission_callback' => static function (): bool {
					return current_user_can( 'view_site_health_checks' );
				},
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
			if ( isset( $this->registry->planned_modules()[ $id ] ) ) {
				// Planned free module: listed as "Coming soon", nothing to turn on yet (ADR-0050).
				return new WP_Error( 'optikit_module_planned', __( 'This module is not available yet.', 'optikit' ), array( 'status' => 403 ) );
			}
			$locked = $this->registry->locked_pro_modules();
			if ( isset( $locked[ $id ] ) && 'planned' === $locked[ $id ]['lock'] ) {
				return new WP_Error( 'optikit_pro_planned', __( 'This OptiKit Pro module is not available yet.', 'optikit' ), array( 'status' => 403 ) );
			}
			if ( isset( $locked[ $id ] ) && 'addon' === $locked[ $id ]['lock'] ) {
				return new WP_Error( 'optikit_pro_required', __( 'OptiKit Pro has not turned this module on. Check the OptiKit Pro license, or update OptiKit Pro.', 'optikit' ), array( 'status' => 403 ) );
			}
			if ( isset( $locked[ $id ] ) ) {
				return new WP_Error( 'optikit_pro_required', __( 'This module needs OptiKit Pro.', 'optikit' ), array( 'status' => 403 ) );
			}
			return new WP_Error( 'optikit_unknown_module', __( 'Unknown module.', 'optikit' ), array( 'status' => 404 ) );
		}

		$schema   = (array) $meta['settings'];
		$settings = $request->get_param( 'settings' );
		if ( is_array( $settings ) || true === $request->get_param( 'enabled' ) ) {
			// Module whose language or required plugin is not active here: hidden, cannot be turned on or configured (ADR-0021, ADR-0036).
			$language = $this->transfer->availability_error( $meta );
			if ( null !== $language ) {
				return $language;
			}
		}
		if ( is_array( $settings ) ) {
			// Validate callbacks run on the would-be values; nothing is saved while one fails (ADR-0018).
			$errors = Fields::errors( $schema, $this->settings->candidate_settings( $id, $schema, $settings ) );
			if ( array() !== $errors ) {
				return new WP_Error(
					'optikit_invalid_settings',
					__( 'Please correct the highlighted fields.', 'optikit' ),
					array(
						'status' => 400,
						'errors' => $errors,
					)
				);
			}
			$this->settings->update_module_settings( $id, $schema, $settings );
		}

		$enabled = $request->get_param( 'enabled' );
		if ( null !== $enabled ) {
			$result = $this->transfer->set_enabled( $id, (bool) $enabled );
			if ( $result instanceof WP_Error ) {
				return $result;
			}
		}

		$enabled = $this->settings->is_enabled( $id );
		$values  = $this->settings->module_settings( $id, $schema );
		$values  = Fields::mask_secrets( $schema, $values );
		/**
		 * Filters the notices shown after a module was turned on/off or its
		 * settings were saved on the OptiKit screen. Listeners may act on the
		 * change (the font library installs a newly selected font) and add
		 * array( 'type' => 'success'|'error'|'info', 'message' => plain text ).
		 *
		 * @param array<int, array{type: string, message: string}> $notices  Notices.
		 * @param string                                           $id       Module id.
		 * @param bool                                             $enabled  Whether the module is on now.
		 * @param array<string, mixed>                             $settings Saved settings.
		 */
		$notices = array();
		foreach ( (array) apply_filters( 'optikit_module_saved_notices', array(), $id, $enabled, $values ) as $notice ) {
			if ( is_array( $notice ) && isset( $notice['message'] ) && is_scalar( $notice['message'] ) ) {
				$notices[] = array(
					'type'    => isset( $notice['type'] ) && in_array( $notice['type'], array( 'success', 'error', 'info' ), true ) ? (string) $notice['type'] : 'info',
					'message' => wp_strip_all_tags( (string) $notice['message'] ),
				);
			}
		}

		return new WP_REST_Response(
			array(
				'id'       => $id,
				'enabled'  => $enabled,
				'settings' => $values,
				'notices'  => $notices,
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
	 * The settings as a JSON document (download on the Tools tab).
	 *
	 * @return WP_REST_Response
	 */
	public function export_settings(): WP_REST_Response {
		$response = new WP_REST_Response( $this->transfer->export() );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * Imports a settings document, validated through the module schemas.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function import_settings( WP_REST_Request $request ) {
		$report = $this->transfer->import( $request->get_param( 'document' ), (bool) $request->get_param( 'dry_run' ) );
		if ( $report instanceof WP_Error ) {
			return $report;
		}
		return new WP_REST_Response( array( 'report' => $report ) );
	}

	/**
	 * Saves plugin-wide options (keep data on uninstall, show all items).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_general( WP_REST_Request $request ) {
		$changed = false;
		foreach ( array_merge( Settings::GENERAL_KEYS, array_keys( Settings::GENERAL_ALIASES ) ) as $key ) {
			$value = $request->get_param( $key );
			if ( null === $value ) {
				continue;
			}
			$changed = true;
			if ( ! $this->settings->set_general( $key, (bool) $value ) ) {
				return new WP_Error( 'optikit_busy', __( 'The settings are being saved by another request. Please try again.', 'optikit' ), array( 'status' => 503 ) );
			}
		}
		if ( ! $changed ) {
			return new WP_Error( 'optikit_nothing_to_save', __( 'No option was given.', 'optikit' ), array( 'status' => 400 ) );
		}
		return new WP_REST_Response(
			array(
				'keep_data' => (bool) $this->settings->general( 'keep_data' ),
				'show_all'  => (bool) $this->settings->general( 'show_all' ),
			)
		);
	}

	/**
	 * Async Site Health test: is xmlrpc.php blocked?
	 *
	 * @return WP_REST_Response
	 */
	public function site_health_xmlrpc(): WP_REST_Response {
		$health = optikit()->get( 'site_health' );
		assert( $health instanceof Site_Health );
		return new WP_REST_Response( $health->test_xmlrpc() );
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
		if ( \Optikit\Spam_Shield\Overlap::NOTICE === $notice ) {
			// Spam Shield's note about other anti-spam plugins (R145): dismissed for good, per user.
			\Optikit\Spam_Shield\Overlap::dismiss();
			return new WP_REST_Response( array( 'dismissed' => $notice ) );
		}
		$editor_module = \Optikit\Editor\Overlap::module_for_notice( $notice );
		if ( '' !== $editor_module ) {
			// Editor Switcher / Classic Widgets note about plugins that do the same job (R147, R148): dismissed for good, per user.
			\Optikit\Editor\Overlap::dismiss( $editor_module );
			return new WP_REST_Response( array( 'dismissed' => $notice ) );
		}
		if ( 0 === strpos( $notice, 'fault-' ) ) {
			$this->settings->clear_fault( substr( $notice, 6 ) );
			return new WP_REST_Response( array( 'dismissed' => $notice ) );
		}
		return new WP_Error( 'optikit_unknown_notice', __( 'Unknown notice.', 'optikit' ), array( 'status' => 404 ) );
	}
}
