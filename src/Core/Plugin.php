<?php
/**
 * Plugin bootstrap and small service container.
 *
 * @package Optikit
 */

namespace Optikit\Core;

use Optikit\Admin\Dashboard;
use Optikit\Admin\Notices;
use Optikit\Admin\Rest_Controller;
use Optikit\Admin\Tab_Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boots OptiKit and holds its shared services.
 *
 * Services are created lazily on first get(), so a front-end request never
 * builds the admin objects.
 */
final class Plugin {

	/**
	 * The single plugin object.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Service factories, keyed by service id.
	 *
	 * @var array<string, callable>
	 */
	private $factories = array();

	/**
	 * Built services, keyed by service id.
	 *
	 * @var array<string, object>
	 */
	private $services = array();

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Returns the plugin object.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->register_services();
		}
		return self::$instance;
	}

	/**
	 * Registers a service factory. Add-ons may add their own services.
	 *
	 * @param string   $id      Service id.
	 * @param callable $factory Receives the plugin and returns the service object.
	 * @return void
	 */
	public function set( string $id, callable $factory ): void {
		$this->factories[ $id ] = $factory;
		unset( $this->services[ $id ] );
	}

	/**
	 * Whether a service is registered.
	 *
	 * @param string $id Service id.
	 * @return bool
	 */
	public function has( string $id ): bool {
		return isset( $this->factories[ $id ] );
	}

	/**
	 * Returns a service, building it on first use.
	 *
	 * @param string $id Service id.
	 * @return object
	 * @throws \InvalidArgumentException When the service is unknown.
	 */
	public function get( string $id ) {
		if ( ! isset( $this->services[ $id ] ) ) {
			if ( ! isset( $this->factories[ $id ] ) ) {
				throw new \InvalidArgumentException( 'Unknown OptiKit service: ' . esc_html( $id ) );
			}
			$this->services[ $id ] = call_user_func( $this->factories[ $id ], $this );
		}
		return $this->services[ $id ];
	}

	/**
	 * Settings service.
	 *
	 * @return Settings
	 */
	public function settings(): Settings {
		$settings = $this->get( 'settings' );
		assert( $settings instanceof Settings );
		return $settings;
	}

	/**
	 * Module registry service.
	 *
	 * @return Registry
	 */
	public function registry(): Registry {
		$registry = $this->get( 'registry' );
		assert( $registry instanceof Registry );
		return $registry;
	}

	/**
	 * Boots the plugin on plugins_loaded.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		if ( is_admin() && ! $this->settings()->exists() ) {
			self::upgrade_from_legacy();
		}

		$registry = $this->registry();
		$registry->load_enabled();
		$registry->boot_enabled( self::current_context() );

		add_action(
			'rest_api_init',
			function (): void {
				$controller = $this->get( 'rest' );
				assert( $controller instanceof Rest_Controller );
				$controller->register_routes();
			}
		);

		if ( is_admin() ) {
			$dashboard = $this->get( 'dashboard' );
			assert( $dashboard instanceof Dashboard );
			$dashboard->register();

			$notices = $this->get( 'notices' );
			assert( $notices instanceof Notices );
			$notices->register();
		}

		/**
		 * Fires after OptiKit booted its enabled modules.
		 *
		 * @param Plugin $plugin The OptiKit plugin.
		 */
		do_action( 'optikit_loaded', $this );
	}

	/**
	 * The kind of request being served: admin, frontend, rest or cron.
	 *
	 * XML-RPC and other non-admin requests count as frontend.
	 *
	 * @return string
	 */
	public static function current_context(): string {
		if ( wp_doing_cron() ) {
			return 'cron';
		}
		if ( self::is_rest_request() ) {
			return 'rest';
		}
		if ( is_admin() ) {
			return 'admin';
		}
		return 'frontend';
	}

	/**
	 * Detects a REST request early (REST_REQUEST is only defined at parse_request).
	 *
	 * @return bool
	 */
	private static function is_rest_request(): bool {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check, no action taken.
		if ( isset( $_GET['rest_route'] ) ) {
			return true;
		}
		if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return false;
		}
		$uri    = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$prefix = '/' . trim( rest_get_url_prefix(), '/' ) . '/';
		return false !== strpos( $uri, $prefix );
	}

	/**
	 * Activation: create the settings option (autoloaded) when missing.
	 *
	 * @return void
	 */
	public static function activate(): void {
		self::upgrade_from_legacy();
	}

	/**
	 * Removes the 1.0.x option (placeholder Bootstrap/Font Awesome settings) and
	 * stores the current settings structure.
	 *
	 * @return void
	 */
	private static function upgrade_from_legacy(): void {
		delete_option( 'optikit' );
		$settings = new Settings();
		if ( ! $settings->exists() ) {
			$settings->save();
		}
	}

	/**
	 * Registers the core services.
	 *
	 * @return void
	 */
	private function register_services(): void {
		$this->set(
			'settings',
			static function (): Settings {
				return new Settings();
			}
		);
		$this->set(
			'registry',
			static function ( Plugin $plugin ): Registry {
				return new Registry( $plugin->settings(), OPTIKIT_PATH . 'modules', OPTIKIT_PATH . 'pro-modules.php' );
			}
		);
		$this->set(
			'rest',
			static function ( Plugin $plugin ): Rest_Controller {
				$tabs = $plugin->get( 'tabs' );
				assert( $tabs instanceof Tab_Registry );
				return new Rest_Controller( $plugin->settings(), $plugin->registry(), $tabs );
			}
		);
		$this->set(
			'tabs',
			static function ( Plugin $plugin ): Tab_Registry {
				return new Tab_Registry( $plugin->settings(), $plugin->registry() );
			}
		);
		$this->set(
			'dashboard',
			static function ( Plugin $plugin ): Dashboard {
				$tabs = $plugin->get( 'tabs' );
				assert( $tabs instanceof Tab_Registry );
				return new Dashboard( $plugin->registry(), $tabs );
			}
		);
		$this->set(
			'notices',
			static function ( Plugin $plugin ): Notices {
				return new Notices( $plugin->settings(), $plugin->registry() );
			}
		);
	}
}
