<?php
/**
 * Plugin bootstrap and small service container.
 *
 * @package Optikit
 */

namespace Optikit\Core;

use Optikit\Admin\Dashboard;
use Optikit\Admin\Feature_Screen;
use Optikit\Admin\Notices;
use Optikit\Admin\Rest_Controller;
use Optikit\Admin\Site_Health;
use Optikit\Admin\Tab_Registry;
use Optikit\Cli\Command;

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
	 * Feature registry service.
	 *
	 * @return Feature_Registry
	 */
	public function features(): Feature_Registry {
		$features = $this->get( 'features' );
		assert( $features instanceof Feature_Registry );
		return $features;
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

		$registry = $this->registry();
		// Before any module code runs, so a fatal error in a module is attributed to it (ADR-0013).
		$failsafe = $this->get( 'failsafe' );
		assert( $failsafe instanceof Fail_Safe );
		$failsafe->register();

		$registry->load_enabled();
		$registry->boot_enabled( self::request_context() );

		// Features: components with their own screens, capabilities and data (ADR-0033, ADR-0040).
		$this->features()->boot();

		// Data upgrades (ADR-0012): admin requests and WP-CLI only, never on page views.
		$upgrade = function (): void {
			$migrations = $this->get( 'migrations' );
			assert( $migrations instanceof Migrations );
			$migrations->maybe_upgrade();
		};
		add_action( 'admin_init', $upgrade, 1 );
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			add_action( 'init', $upgrade, 1 );
			Command::register();
		}

		// Font library: on-demand installs, its REST routes and notices (ADR-0034).
		\Optikit\Fonts\Library::register();

		// OptiKit touches orders only through the WooCommerce CRUD (ADR-0036).
		add_action( 'before_woocommerce_init', array( self::class, 'declare_woocommerce_compatibility' ) );

		// Bundled translations as a fallback for WordPress.org language packs (ADR-0038).
		add_filter( 'lang_dir_for_domain', array( self::class, 'bundled_language_dir' ), 10, 3 );
		if ( version_compare( (string) get_bloginfo( 'version' ), '6.6', '<' ) ) {
			add_action( 'init', array( self::class, 'load_bundled_translation' ), 0 );
		}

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

			$health = $this->get( 'site_health' );
			assert( $health instanceof Site_Health );
			$health->register();

			( new Feature_Screen( $this->features() ) )->register();
		}

		/**
		 * Fires after OptiKit booted its enabled modules.
		 *
		 * @param Plugin $plugin The OptiKit plugin.
		 */
		do_action( 'optikit_loaded', $this );
	}

	/**
	 * Declares compatibility with WooCommerce's High-Performance Order Storage
	 * and the Cart/Checkout blocks (ADR-0036).
	 *
	 * @return void
	 */
	public static function declare_woocommerce_compatibility(): void {
		$util = 'Automattic\\WooCommerce\\Utilities\\FeaturesUtil';
		if ( class_exists( $util ) ) {
			call_user_func( array( $util, 'declare_compatibility' ), 'custom_order_tables', OPTIKIT_FILE, true );
			call_user_func( array( $util, 'declare_compatibility' ), 'cart_checkout_blocks', OPTIKIT_FILE, true );
		}
	}

	/**
	 * Filter `lang_dir_for_domain` (WordPress ≥ 6.6): when WordPress found no
	 * translation of OptiKit in wp-content/languages/plugins/ for the locale,
	 * use the one bundled in languages/ (ADR-0038). Language packs win.
	 *
	 * @param string|false $path   Directory WordPress found, or false.
	 * @param mixed        $domain Text domain.
	 * @param mixed        $locale Locale.
	 * @return string|false
	 */
	public static function bundled_language_dir( $path, $domain, $locale ) {
		if ( false !== $path || 'optikit' !== $domain || ! is_string( $locale ) ) {
			return $path;
		}
		$dir = OPTIKIT_PATH . 'languages/';
		return is_readable( $dir . 'optikit-' . $locale . '.mo' ) ? $dir : $path;
	}

	/**
	 * WordPress 6.0–6.5: load the bundled translation when there is no
	 * language pack (ADR-0038).
	 *
	 * @return void
	 */
	public static function load_bundled_translation(): void {
		$locale = determine_locale();
		if ( defined( 'WP_LANG_DIR' ) && is_readable( WP_LANG_DIR . '/plugins/optikit-' . $locale . '.mo' ) ) {
			return;
		}
		$file = OPTIKIT_PATH . 'languages/optikit-' . $locale . '.mo';
		if ( is_readable( $file ) ) {
			load_textdomain( 'optikit', $file, $locale );
		}
	}

	/**
	 * The kind of request being served, with the contexts of Module API v2
	 * (ADR-0020): cron, cli, rest, ajax, admin, login or frontend.
	 * Module matching maps ajax/login/cli back to admin/frontend for modules
	 * that do not declare the new contexts (Registry::context_matches()).
	 *
	 * @return string
	 */
	public static function request_context(): string {
		if ( wp_doing_cron() ) {
			return 'cron';
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return 'cli';
		}
		if ( self::is_rest_request() ) {
			return 'rest';
		}
		if ( wp_doing_ajax() ) {
			return 'ajax';
		}
		if ( is_admin() ) {
			return 'admin';
		}
		if ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) {
			return 'login';
		}
		return 'frontend';
	}

	/**
	 * The kind of request in the 1.2 terms: admin, frontend, rest or cron.
	 *
	 * XML-RPC, login and WP-CLI requests count as frontend, AJAX as admin.
	 * Kept for backward compatibility; use request_context().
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
	 * Whether the OptiKit Pro add-on is active (ADR-0049): it defines
	 * OPTIKIT_PRO_VERSION when its main file loads.
	 *
	 * @return bool
	 */
	public static function pro_active(): bool {
		/**
		 * Filters whether OptiKit Pro counts as active (branding, Pro cards, notices).
		 *
		 * @param bool $active Default: OPTIKIT_PRO_VERSION is defined.
		 */
		return (bool) apply_filters( 'optikit_pro_active', defined( 'OPTIKIT_PRO_VERSION' ) );
	}

	/**
	 * Product name shown in the admin menu and screen titles (ADR-0049):
	 * "OptiKit Pro" while the add-on is active, otherwise "OptiKit".
	 * A brand name, not translated.
	 *
	 * @return string
	 */
	public static function brand_name(): string {
		return self::pro_active() ? 'OptiKit Pro' : 'OptiKit';
	}

	/**
	 * Capability needed to use the OptiKit screen and its REST routes.
	 *
	 * @return string
	 */
	public static function capability(): string {
		/**
		 * Filters the capability that manages OptiKit (screen, REST routes, notices).
		 *
		 * @param string $capability Default manage_options.
		 */
		$capability = (string) apply_filters( 'optikit_capability', 'manage_options' );
		return '' !== $capability ? $capability : 'manage_options';
	}

	/**
	 * Detects a REST request early (REST_REQUEST is only defined at parse_request).
	 *
	 * Pretty-permalink requests are recognised by the start of the URL path
	 * only: <home path>/<REST prefix>/, so "/blog/wp-json/" in a query string or
	 * deeper in a path does not count.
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
		$path = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
		if ( ! is_string( $path ) || '' === $path ) {
			return false;
		}
		$home   = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$prefix = trailingslashit( is_string( $home ) ? $home : '/' ) . trim( rest_get_url_prefix(), '/' );
		return $path === $prefix || 0 === strpos( $path, $prefix . '/' );
	}

	/**
	 * Activation: create the settings option (autoloaded) when missing.
	 *
	 * @return void
	 */
	public static function activate(): void {
		$migrations = self::instance()->get( 'migrations' );
		assert( $migrations instanceof Migrations );
		$migrations->maybe_upgrade();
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
				return new Registry( $plugin->settings(), OPTIKIT_PATH . 'modules', OPTIKIT_PATH . 'pro-modules.php', OPTIKIT_PATH . 'planned-modules.php' );
			}
		);
		$this->set(
			'features',
			static function ( Plugin $plugin ): Feature_Registry {
				return new Feature_Registry( $plugin->settings(), OPTIKIT_PATH . 'features' );
			}
		);
		$this->set(
			'payments',
			static function (): \Optikit\Payments\Payments {
				return new \Optikit\Payments\Payments( new \Optikit\Payments\Repository() );
			}
		);
		$this->set(
			'failsafe',
			static function ( Plugin $plugin ): Fail_Safe {
				return new Fail_Safe( $plugin->registry() );
			}
		);
		$this->set(
			'migrations',
			static function ( Plugin $plugin ): Migrations {
				return new Migrations( $plugin->settings(), $plugin->registry() );
			}
		);
		$this->set(
			'transfer',
			static function ( Plugin $plugin ): Settings_Transfer {
				return new Settings_Transfer( $plugin->settings(), $plugin->registry() );
			}
		);
		$this->set(
			'site_health',
			static function ( Plugin $plugin ): Site_Health {
				return new Site_Health( $plugin->settings(), $plugin->registry() );
			}
		);
		$this->set(
			'rest',
			static function ( Plugin $plugin ): Rest_Controller {
				$tabs = $plugin->get( 'tabs' );
				assert( $tabs instanceof Tab_Registry );
				$transfer = $plugin->get( 'transfer' );
				assert( $transfer instanceof Settings_Transfer );
				return new Rest_Controller( $plugin->settings(), $plugin->registry(), $tabs, $transfer );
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
