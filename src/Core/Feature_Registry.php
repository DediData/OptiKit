<?php
/**
 * Feature registry: metadata, enabled state, capabilities, migrations and
 * boot of Features (ADR-0033, ADR-0040).
 *
 * @package Optikit
 */

namespace Optikit\Core;

use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Knows every Feature; builds and boots only the enabled ones.
 *
 * Free Features live in features/<id>/feature.php (listed in
 * features/manifest.php). Add-ons register theirs on the
 * `optikit_register_features` action with register().
 */
final class Feature_Registry {

	/**
	 * Option holding each Feature's data schema version (not autoloaded).
	 */
	const VERSIONS_OPTION = 'optikit_feature_versions';

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Directory holding the free Features.
	 *
	 * @var string
	 */
	private $dir;

	/**
	 * Metadata, keyed by id.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private $features = null;

	/**
	 * Built Feature objects, keyed by id.
	 *
	 * @var array<string, Feature>
	 */
	private $instances = array();

	/**
	 * Ids booted on this request.
	 *
	 * @var array<int, string>
	 */
	private $booted = array();

	/**
	 * Ids of the enabled Features whose boot_always() ran on this request (ADR-0052).
	 *
	 * @var array<int, string>
	 */
	private $always = array();

	/**
	 * Creates the registry.
	 *
	 * @param Settings $settings Settings service.
	 * @param string   $dir      Directory holding the free Features.
	 */
	public function __construct( Settings $settings, string $dir ) {
		$this->settings = $settings;
		$this->dir      = rtrim( $dir, '/\\' );
	}

	/**
	 * Metadata of every registered Feature.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function all(): array {
		if ( null === $this->features ) {
			$this->features = array();
			$manifest       = $this->dir . '/manifest.php';
			$ids            = is_readable( $manifest ) ? (array) require $manifest : array();
			foreach ( $ids as $id ) {
				$file = $this->dir . '/' . sanitize_key( (string) $id ) . '/feature.php';
				if ( is_readable( $file ) ) {
					$this->add( (array) require $file, 'core' );
				}
			}
			/**
			 * Fires when add-ons may register their Features.
			 *
			 * @param Feature_Registry $registry Call $registry->register( $meta ).
			 */
			do_action( 'optikit_register_features', $this );
		}
		return (array) $this->features;
	}

	/**
	 * Registers an add-on Feature from its metadata (see docs/FEATURE_API.md).
	 *
	 * @param array<string, mixed> $meta Metadata.
	 * @return bool Whether it was registered.
	 */
	public function register( array $meta ): bool {
		if ( null === $this->features ) {
			$this->all();
		}
		return $this->add( $meta, 'addon' );
	}

	/**
	 * Metadata of one Feature.
	 *
	 * @param string $id Feature id.
	 * @return array<string, mixed>|null
	 */
	public function get( string $id ): ?array {
		$all = $this->all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Validates and stores metadata.
	 *
	 * @param array<string, mixed> $meta   Raw metadata.
	 * @param string               $source core or addon.
	 * @return bool
	 */
	private function add( array $meta, string $source ): bool {
		$id = isset( $meta['id'] ) && is_string( $meta['id'] ) ? $meta['id'] : '';
		if ( ! preg_match( '/^[a-z0-9-]{2,40}$/', $id ) || isset( $this->features[ $id ] ) ) {
			return false;
		}
		if ( empty( $meta['class'] ) || ! is_string( $meta['class'] ) || ! isset( $meta['labels'] ) || ! is_callable( $meta['labels'] ) ) {
			return false;
		}
		$actions = array();
		foreach ( isset( $meta['capabilities'] ) ? (array) $meta['capabilities'] : array() as $action ) {
			if ( is_string( $action ) && preg_match( '/^[a-z_]{2,20}$/', $action ) ) {
				$actions[] = $action;
			}
		}
		// A list (any one grants every action) or a map action => list (ADR-0052).
		$base = array();
		foreach ( isset( $meta['base_capabilities'] ) ? (array) $meta['base_capabilities'] : array() as $key => $caps ) {
			if ( is_string( $key ) ) {
				if ( in_array( $key, $actions, true ) ) {
					$base[ $key ] = array_values( array_filter( array_map( 'strval', (array) $caps ) ) );
				}
			} elseif ( is_string( $caps ) && '' !== $caps ) {
				foreach ( $actions as $action ) {
					$base[ $action ][] = $caps;
				}
			}
		}
		foreach ( $actions as $action ) {
			if ( empty( $base[ $action ] ) ) {
				$base[ $action ] = array( Plugin::capability() );
			}
		}
		$scope                 = Scope::of( $meta );
		$this->features[ $id ] = array(
			'id'                => $id,
			'class'             => $meta['class'],
			'file'              => isset( $meta['file'] ) && is_string( $meta['file'] ) ? $meta['file'] : '',
			'version'           => isset( $meta['version'] ) ? max( 0, (int) $meta['version'] ) : 0,
			'requires'          => Dependencies::normalize_requires( isset( $meta['requires'] ) ? $meta['requires'] : array() ),
			'capabilities'      => $actions,
			'base_capabilities' => $base,
			'assets_url'        => isset( $meta['assets_url'] ) && is_string( $meta['assets_url'] ) ? trailingslashit( $meta['assets_url'] ) : trailingslashit( OPTIKIT_URL . 'features/' . $id . '/assets' ),
			'tier'              => 'addon' === $source ? 'pro' : 'free',
			'source'            => $source,
			'labels'            => $meta['labels'],
			'docs_url'          => isset( $meta['docs_url'] ) && is_string( $meta['docs_url'] ) ? $meta['docs_url'] : '',
			// Scope (ADR-0044): shown and booted only where these are active.
			'languages'         => $scope['languages'],
			'countries'         => $scope['countries'],
			'currencies'        => $scope['currencies'],
			// Callable returning the built-in consumers active now; when set, the Feature needs at least one (ADR-0044).
			'consumers'         => isset( $meta['consumers'] ) && is_callable( $meta['consumers'] ) ? $meta['consumers'] : null,
			// Callable run early on every request while the Feature is on, for filters such as optikit_feature_consumers (ADR-0047).
			'setup'             => isset( $meta['setup'] ) && is_callable( $meta['setup'] ) ? $meta['setup'] : null,
		);
		return true;
	}

	/**
	 * Translated labels: name, description, menu.
	 *
	 * @param array<string, mixed> $meta Metadata.
	 * @return array{name: string, description: string, menu: string}
	 */
	public static function labels( array $meta ): array {
		$labels = is_callable( $meta['labels'] ) ? (array) call_user_func( $meta['labels'] ) : array();
		$name   = isset( $labels['name'] ) ? (string) $labels['name'] : (string) $meta['id'];
		return array(
			'name'        => $name,
			'description' => isset( $labels['description'] ) ? (string) $labels['description'] : '',
			'menu'        => isset( $labels['menu'] ) ? (string) $labels['menu'] : $name,
		);
	}

	/**
	 * Unmet requirements (PHP, WordPress, extensions, plugins) as messages.
	 *
	 * @param array<string, mixed> $meta Metadata.
	 * @return array<int, string>
	 */
	public function problems( array $meta ): array {
		$problems = array();
		$requires = (array) $meta['requires'];
		if ( ! empty( $requires['php'] ) && version_compare( PHP_VERSION, (string) $requires['php'], '<' ) ) {
			/* translators: %s: PHP version. */
			$problems[] = sprintf( __( 'Needs PHP %s or newer.', 'optikit' ), (string) $requires['php'] );
		}
		if ( ! empty( $requires['wp'] ) && version_compare( (string) get_bloginfo( 'version' ), (string) $requires['wp'], '<' ) ) {
			/* translators: %s: WordPress version. */
			$problems[] = sprintf( __( 'Needs WordPress %s or newer.', 'optikit' ), (string) $requires['wp'] );
		}
		foreach ( isset( $requires['php_extensions'] ) ? (array) $requires['php_extensions'] : array() as $extension ) {
			if ( ! extension_loaded( (string) $extension ) ) {
				/* translators: %s: PHP extension name. */
				$problems[] = sprintf( __( 'Needs the PHP extension %s.', 'optikit' ), (string) $extension );
			}
		}
		if ( ! empty( $requires['plugins'] ) && ! Dependencies::plugins_active( $meta ) ) {
			/* translators: %s: plugin name. */
			$problems[] = sprintf( __( 'Needs the plugin %s.', 'optikit' ), Dependencies::plugin_name( Dependencies::inactive_plugin( $meta ) ) );
		}
		return $problems;
	}

	/**
	 * Ids of the consumers of a Feature that are active now: the built-in
	 * ones from its `consumers` callable plus those added by the
	 * `optikit_feature_consumers` filter (ADR-0044).
	 *
	 * @param string $id Feature id.
	 * @return array<int, string>
	 */
	public function consumers( string $id ): array {
		$meta = $this->get( $id );
		if ( null === $meta ) {
			return array();
		}
		$list = null === $meta['consumers'] ? array() : (array) call_user_func( $meta['consumers'] );
		/**
		 * Filters the active consumers of a Feature. A plugin that uses a
		 * Feature (for example a form plugin taking payments through Payment
		 * Gateways) adds its id here so the Feature appears and boots even
		 * when its built-in consumer (WooCommerce) is not active. Add the
		 * filter when your plugin file loads, before plugins_loaded.
		 *
		 * @param array<int, string> $list Consumer ids, e.g. array( 'woocommerce' ).
		 * @param string             $id   Feature id, e.g. payments.
		 */
		$list = (array) apply_filters( 'optikit_feature_consumers', $list, $id );
		return array_values( array_unique( array_filter( array_map( 'strval', $list ) ) ) );
	}

	/**
	 * Whether a Feature may be shown and booted here (ADR-0044): its scope
	 * (languages, countries, currencies) matches and, when it declares
	 * consumers, at least one consumer is active; or "Show all items" is on.
	 *
	 * @param array<string, mixed> $meta      Feature metadata.
	 * @param bool                 $with_user Also count the current user's admin language.
	 * @return bool
	 */
	public function available( array $meta, bool $with_user = true ): bool {
		if ( (bool) $this->settings->general( 'show_all' ) ) {
			return true;
		}
		if ( ! Scope::available( $meta, false, $with_user ) ) {
			return false;
		}
		return null === $meta['consumers'] || array() !== $this->consumers( (string) $meta['id'] );
	}

	/**
	 * Whether a Feature is enabled and can run here.
	 *
	 * @param string $id Feature id.
	 * @return bool
	 */
	public function is_active( string $id ): bool {
		$meta = $this->get( $id );
		return null !== $meta && $this->settings->feature_enabled( $id ) && array() === $this->problems( $meta );
	}

	/**
	 * The Feature object (built once).
	 *
	 * @param string $id Feature id.
	 * @return Feature|null Null when unknown or its class is invalid.
	 */
	public function instance( string $id ): ?Feature {
		if ( isset( $this->instances[ $id ] ) ) {
			return $this->instances[ $id ];
		}
		$meta = $this->get( $id );
		if ( null === $meta ) {
			return null;
		}
		if ( '' !== $meta['file'] && ! class_exists( (string) $meta['class'], false ) && is_readable( (string) $meta['file'] ) ) {
			require_once (string) $meta['file'];
		}
		$class = (string) $meta['class'];
		if ( ! class_exists( $class ) || ! is_subclass_of( $class, Feature::class ) ) {
			return null;
		}
		$feature                = new $class( $meta );
		$this->instances[ $id ] = $feature;
		return $feature;
	}

	/**
	 * Boots the enabled Features (plugins_loaded) and adds the shared hooks:
	 * capabilities, routes, migrations.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_filter( 'user_has_cap', array( $this, 'grant_capabilities' ), 10, 4 );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'admin_init', array( $this, 'maybe_migrate' ), 2 );
		if ( Fail_Safe::safe_mode() ) {
			return;
		}
		// Setup callables first: a Feature may be the consumer or the scope context of another one (ADR-0047).
		foreach ( $this->settings->enabled_features() as $id ) {
			$meta = $this->get( $id );
			if ( null === $meta || null === $meta['setup'] || ! $this->is_active( $id ) ) {
				continue;
			}
			try {
				call_user_func( $meta['setup'] );
			} catch ( \Throwable $error ) {
				self::debug_log( $id, $error );
			}
		}
		// In-flight work (payment callbacks…) of every enabled Feature, whatever its scope (ADR-0052).
		foreach ( $this->settings->enabled_features() as $id ) {
			$feature = $this->is_active( $id ) ? $this->instance( $id ) : null;
			if ( null === $feature ) {
				continue;
			}
			try {
				$feature->boot_always();
				$this->always[] = $id;
			} catch ( \Throwable $error ) {
				self::debug_log( $id, $error );
			}
		}
		$with_user = in_array( Plugin::request_context(), array( 'admin', 'ajax' ), true );
		foreach ( $this->settings->enabled_features() as $id ) {
			$meta = $this->get( $id );
			if ( null === $meta || ! $this->is_active( $id ) || ! $this->available( $meta, $with_user ) ) {
				// Not for this site's language, country or currency, or nothing uses it (ADR-0044).
				continue;
			}
			$feature = $this->instance( $id );
			if ( null === $feature ) {
				continue;
			}
			try {
				$feature->boot();
				$this->booted[] = $id;
			} catch ( \Throwable $error ) {
				self::debug_log( $id, $error );
			}
		}
	}

	/**
	 * Ids of the Features booted on this request.
	 *
	 * @return array<int, string>
	 */
	public function booted(): array {
		return $this->booted;
	}

	/**
	 * Full capability name.
	 *
	 * @param string $id     Feature id.
	 * @param string $action Action, e.g. view, manage.
	 * @return string
	 */
	public static function capability_name( string $id, string $action ): string {
		return 'optikit_' . str_replace( '-', '_', $id ) . '_' . $action;
	}

	/**
	 * Real URL of a Feature screen.
	 *
	 * @param string $id     Feature id.
	 * @param string $screen Screen id ('' for the first one).
	 * @return string
	 */
	public static function screen_url( string $id, string $screen = '' ): string {
		$args = array( 'page' => 'optikit-' . $id );
		if ( '' !== $screen ) {
			$args['tab'] = $screen;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Filter `user_has_cap`: grants the capabilities of each enabled and available Feature
	 * to users who hold one of its base capabilities. Nothing is written to
	 * roles, so nothing is left behind on uninstall (ADR-0033 §5).
	 *
	 * @param array<string, bool> $allcaps All capabilities of the user.
	 * @param array<int, string>  $caps    Required primitive capabilities.
	 * @param array<int, mixed>   $args    Arguments of the check.
	 * @param mixed               $user    The user.
	 * @return array<string, bool>
	 */
	public function grant_capabilities( $allcaps, $caps, $args, $user ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature of the user_has_cap filter.
		foreach ( $caps as $cap ) {
			if ( 0 !== strpos( $cap, 'optikit_' ) || ! empty( $allcaps[ $cap ] ) ) {
				continue;
			}
			foreach ( $this->settings->enabled_features() as $id ) {
				$meta = $this->get( $id );
				if ( null === $meta || ! $this->available( $meta ) ) {
					// Hidden here (ADR-0044): no capabilities either.
					continue;
				}
				foreach ( (array) $meta['capabilities'] as $action ) {
					if ( self::capability_name( $id, (string) $action ) !== $cap ) {
						continue;
					}
					/**
					 * Filters which capabilities grant a Feature capability.
					 *
					 * @param array<int, string> $base   Base capabilities (any one is enough).
					 * @param string             $cap    The Feature capability, e.g. optikit_payments_manage.
					 * @param string             $id     Feature id.
					 * @param string             $action Action, e.g. manage.
					 */
					$base = (array) apply_filters( 'optikit_feature_capabilities', (array) $meta['base_capabilities'][ (string) $action ], $cap, $id, (string) $action );
					foreach ( $base as $base_cap ) {
						if ( ! empty( $allcaps[ (string) $base_cap ] ) ) {
							$allcaps[ $cap ] = true;
							break 2;
						}
					}
				}
			}
		}
		return $allcaps;
	}

	/**
	 * Turns a Feature on or off: migrations and on_enable() run before the
	 * state is stored; disabling never deletes data.
	 *
	 * @param string $id      Feature id.
	 * @param bool   $enabled New state.
	 * @return true|WP_Error
	 */
	public function set_enabled( string $id, bool $enabled ) {
		$meta = $this->get( $id );
		if ( null === $meta ) {
			return new WP_Error( 'optikit_feature_unknown', __( 'Unknown feature.', 'optikit' ), array( 'status' => 404 ) );
		}
		if ( $enabled === $this->settings->feature_enabled( $id ) ) {
			return true;
		}
		$feature = $this->instance( $id );
		if ( null === $feature ) {
			return new WP_Error( 'optikit_feature_broken', __( 'This feature could not be loaded.', 'optikit' ), array( 'status' => 500 ) );
		}
		if ( $enabled ) {
			if ( ! $this->available( $meta ) ) {
				return new WP_Error( 'optikit_feature_unavailable', __( 'This feature is not for this site\'s language, country or currency, or nothing on this site uses it. Turn on "Show all items" on the Tools tab to use it anyway.', 'optikit' ), array( 'status' => 409 ) );
			}
			$problems = $this->problems( $meta );
			if ( array() !== $problems ) {
				return new WP_Error( 'optikit_feature_requirements', implode( ' ', $problems ), array( 'status' => 409 ) );
			}
			try {
				$this->migrate( $id );
				$feature->on_enable();
			} catch ( \Throwable $error ) {
				self::debug_log( $id, $error );
				return new WP_Error( 'optikit_feature_failed', __( 'This feature could not be turned on.', 'optikit' ), array( 'status' => 500 ) );
			}
		} else {
			try {
				$feature->on_disable();
			} catch ( \Throwable $error ) {
				self::debug_log( $id, $error );
			}
		}
		if ( ! $this->settings->set_feature_enabled( $id, $enabled ) ) {
			return new WP_Error( 'optikit_save_failed', __( 'Could not save. Please try again.', 'optikit' ), array( 'status' => 500 ) );
		}
		return true;
	}

	/**
	 * Stored schema versions.
	 *
	 * @return array<string, int>
	 */
	public static function versions(): array {
		$stored = get_option( self::VERSIONS_OPTION, array() );
		$out    = array();
		foreach ( is_array( $stored ) ? $stored : array() as $id => $version ) {
			if ( is_string( $id ) ) {
				$out[ $id ] = (int) $version;
			}
		}
		return $out;
	}

	/**
	 * Runs a Feature's migrate() when its schema version is newer than the
	 * stored one, under the settings lock window (one process at a time).
	 *
	 * @param string $id Feature id.
	 * @return void
	 * @throws \Throwable When the migration fails (the version is not stored).
	 */
	public function migrate( string $id ): void {
		$meta    = $this->get( $id );
		$feature = $this->instance( $id );
		if ( null === $meta || null === $feature ) {
			return;
		}
		$versions = self::versions();
		$from     = isset( $versions[ $id ] ) ? $versions[ $id ] : 0;
		$to       = (int) $meta['version'];
		if ( $from >= $to ) {
			return;
		}
		$lock = 'optikit_feature_migrating_' . $id;
		if ( get_transient( $lock ) ) {
			return;
		}
		set_transient( $lock, 1, 60 );
		try {
			$feature->migrate( $from );
			$versions        = self::versions();
			$versions[ $id ] = $to;
			// Autoloaded (small): maybe_migrate() reads it on every admin request.
			update_option( self::VERSIONS_OPTION, $versions, true );
		} finally {
			delete_transient( $lock );
		}
	}

	/**
	 * Admin requests: migrates enabled Features after a plugin update.
	 *
	 * @return void
	 */
	public function maybe_migrate(): void {
		$versions = self::versions();
		foreach ( $this->always as $id ) {
			$meta = $this->get( $id );
			if ( null === $meta || ( isset( $versions[ $id ] ) && $versions[ $id ] >= (int) $meta['version'] ) ) {
				continue;
			}
			try {
				$this->migrate( $id );
			} catch ( \Throwable $error ) {
				self::debug_log( $id, $error );
			}
		}
	}

	/**
	 * Calls on_uninstall() of every free Feature (uninstall.php).
	 *
	 * @return void
	 */
	public function uninstall(): void {
		foreach ( $this->all() as $id => $meta ) {
			if ( 'core' !== $meta['source'] ) {
				continue;
			}
			$feature = $this->instance( $id );
			if ( null === $feature ) {
				continue;
			}
			try {
				$feature->on_uninstall();
			} catch ( \Throwable $error ) {
				self::debug_log( $id, $error );
			}
		}
		delete_option( self::VERSIONS_OPTION );
	}

	/**
	 * REST routes shared by all Features:
	 * - POST optikit/v1/features/{id}             enabled (bool)
	 * - GET  optikit/v1/{id}/screens/{screen}     data of one screen of an enabled Feature
	 * plus each booted Feature's own routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			'optikit/v1',
			'/features/(?P<id>[a-z0-9-]+)',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'rest_toggle' ),
				'permission_callback' => static function (): bool {
					return current_user_can( Plugin::capability() );
				},
				'args'                => array(
					'enabled' => array(
						'type'     => 'boolean',
						'required' => true,
					),
				),
			)
		);
		foreach ( $this->always as $id ) {
			$feature = $this->instance( $id );
			if ( null === $feature ) {
				continue;
			}
			try {
				$feature->register_always_routes();
			} catch ( \Throwable $error ) {
				self::debug_log( $id, $error );
			}
		}
		foreach ( $this->booted as $id ) {
			$feature = $this->instance( $id );
			if ( null === $feature ) {
				continue;
			}
			register_rest_route(
				'optikit/v1',
				'/' . $id . '/screens/(?P<screen>[a-z0-9-]+)',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $request ) use ( $feature ) {
						return $this->rest_screen( $feature, (string) $request['screen'] );
					},
					'permission_callback' => static function ( WP_REST_Request $request ) use ( $feature ): bool {
						$screens = $feature->screens();
						$screen  = (string) $request['screen'];
						return isset( $screens[ $screen ] ) && current_user_can( $screens[ $screen ]['capability'] );
					},
				)
			);
			try {
				$feature->register_routes();
			} catch ( \Throwable $error ) {
				self::debug_log( $id, $error );
			}
		}
	}

	/**
	 * POST optikit/v1/features/{id}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function rest_toggle( WP_REST_Request $request ) {
		$id     = (string) $request['id'];
		$result = $this->set_enabled( $id, (bool) $request['enabled'] );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'id'      => $id,
			'enabled' => $this->settings->feature_enabled( $id ),
			'url'     => self::screen_url( $id ),
		);
	}

	/**
	 * Data of one screen.
	 *
	 * @param Feature $feature Feature.
	 * @param string  $screen  Screen id.
	 * @return array<string, mixed>|WP_Error
	 */
	private function rest_screen( Feature $feature, string $screen ) {
		$screens = $feature->screens();
		try {
			return array( 'data' => (array) call_user_func( $screens[ $screen ]['data'] ) );
		} catch ( \Throwable $error ) {
			self::debug_log( $feature->id(), $error );
			return new WP_Error( 'optikit_tab_failed', __( 'This tab could not be loaded.', 'optikit' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * Debug-only diagnostics.
	 *
	 * @param string     $id    Feature id.
	 * @param \Throwable $error Error.
	 * @return void
	 */
	private static function debug_log( string $id, \Throwable $error ): void {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only diagnostics.
			error_log( sprintf( 'OptiKit feature "%1$s": %2$s in %3$s:%4$d', $id, $error->getMessage(), $error->getFile(), $error->getLine() ) );
		}
	}
}
