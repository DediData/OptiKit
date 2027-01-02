<?php
/**
 * Module registry: metadata discovery, lazy loading and fail-safe boot.
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Knows every module, loads module code only when it must run.
 */
final class Registry {

	/**
	 * Free modules shipped in modules/<id>/.
	 *
	 * @deprecated 1.3.0 Use core_ids(): the list now comes from the generated
	 *             modules/manifest.php (tools/build-manifest.php, ADR-0020).
	 *             Kept for code that read it; build-manifest.php checks it matches.
	 */
	const CORE_MODULES = array( 'block-editor-cleanup', 'cart-quantity-limits', 'classic-editor-toolbar', 'classic-widgets', 'clean-head', 'disable-embeds', 'disable-emojis', 'disable-self-pingbacks', 'disable-xmlrpc', 'editor-switcher', 'fonts', 'fonts-arabic', 'fonts-hebrew', 'heartbeat-control', 'hide-wp-version', 'invoices', 'jalali-admin-filters', 'jalali-archives', 'jalali-calendar-widget', 'jalali-date-picker', 'jalali-dates', 'jalali-dual-date', 'jalali-url-archives', 'persian-date', 'persian-digit-input', 'persian-digits', 'persian-letters', 'persian-number-format', 'persian-zwnj-fixer', 'price-label', 'refund-bank-details', 'remove-block-css', 'remove-jquery-migrate', 'rtl-editor-text', 'show-empty-categories', 'spam-shield', 'wide-editor' );

	/**
	 * Modules that were (or were announced as) OptiKit Pro modules and are free
	 * since 1.7.0 / 1.8.0 (ADR-0029), or planned as free modules since 1.13.3
	 * (ADR-0050). An add-on that still registers one of
	 * these ids is ignored without a developer notice; the free module, with the
	 * same id and settings, is used.
	 */
	const FORMER_PRO_MODULES = array( 'persian-date', 'jalali-dual-date', 'jalali-url-archives', 'jalali-calendar-widget', 'persian-number-format', 'persian-zwnj-fixer', 'woocommerce-persian-prices', 'woocommerce-jalali-pickers', 'iran-checkout-validation', 'iran-provinces-cities', 'persian-normalize-tool', 'rank-math-irt' );

	/**
	 * Request contexts a module may declare (ADR-0020).
	 */
	const CONTEXTS = array( 'admin', 'frontend', 'rest', 'cron', 'ajax', 'cli', 'login', 'all' );

	/**
	 * Contexts added in 1.3.0 and the 1.2 context the same request had. A module
	 * that declares none of the new contexts keeps the 1.2 behaviour: an AJAX
	 * request matches `admin`, a login screen or WP-CLI request matches `frontend`.
	 */
	const LEGACY_CONTEXTS = array(
		'ajax'  => 'admin',
		'login' => 'frontend',
		'cli'   => 'frontend',
	);

	/**
	 * Ids of the free modules (manifest, else directory scan).
	 *
	 * @var array<int, string>|null
	 */
	private $core_ids = null;

	/**
	 * Ids in the Pro catalogue.
	 *
	 * @var array<int, string>|null
	 */
	private $catalogue_ids = null;

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Directory holding the free modules.
	 *
	 * @var string
	 */
	private $modules_dir;

	/**
	 * File returning the Pro module catalogue (metadata only).
	 *
	 * @var string
	 */
	private $pro_catalogue_file;

	/**
	 * File returning the catalogue of planned free modules (metadata only, ADR-0050).
	 *
	 * @var string
	 */
	private $planned_file;

	/**
	 * Registered module metadata, keyed by id.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private $modules = array();

	/**
	 * Built module objects, keyed by id.
	 *
	 * @var array<string, Module>
	 */
	private $instances = array();

	/**
	 * Whether add-ons were asked to register their modules.
	 *
	 * @var bool
	 */
	private $addons_registered = false;

	/**
	 * Whether every free module's metadata is loaded.
	 *
	 * @var bool
	 */
	private $catalogue_loaded = false;

	/**
	 * Creates the registry.
	 *
	 * @param Settings $settings           Settings service.
	 * @param string   $modules_dir        Directory holding the free modules.
	 * @param string   $pro_catalogue_file File returning the Pro module catalogue.
	 * @param string   $planned_file       File returning the planned free modules (ADR-0050);
	 *                                     default: planned-modules.php next to the modules directory.
	 */
	public function __construct( Settings $settings, string $modules_dir, string $pro_catalogue_file, string $planned_file = '' ) {
		$this->settings           = $settings;
		$this->modules_dir        = rtrim( $modules_dir, '/\\' );
		$this->pro_catalogue_file = $pro_catalogue_file;
		$this->planned_file       = '' !== $planned_file ? $planned_file : dirname( $this->modules_dir ) . '/planned-modules.php';
	}

	/**
	 * Loads metadata of enabled free modules only, then lets add-ons register.
	 * This is all a normal request needs.
	 *
	 * @return void
	 */
	public function load_enabled(): void {
		foreach ( array_intersect( $this->core_ids(), $this->settings->enabled_ids() ) as $id ) {
			$this->load_core_meta( $id );
		}
		$this->register_addons();
	}

	/**
	 * Loads metadata of every free module (dashboard and REST only).
	 *
	 * @return void
	 */
	public function load_catalogue(): void {
		if ( $this->catalogue_loaded ) {
			return;
		}
		$this->catalogue_loaded = true;
		foreach ( $this->core_ids() as $id ) {
			$this->load_core_meta( $id );
		}
		$this->register_addons();
	}

	/**
	 * Registers a module from its metadata. Add-ons call this from the
	 * `optikit_register_modules` action.
	 *
	 * Required keys: id, class, file, category, labels (callable returning
	 * name, description, settings labels). Optional: contexts (default all),
	 * settings (schema).
	 *
	 * @param array<string, mixed> $meta Module metadata.
	 * @return bool Whether the module was registered.
	 */
	public function register( array $meta ): bool {
		return $this->add( $meta, false );
	}

	/**
	 * Metadata of one registered module.
	 *
	 * @param string $id Module id.
	 * @return array<string, mixed>|null
	 */
	public function get( string $id ): ?array {
		return isset( $this->modules[ $id ] ) ? $this->modules[ $id ] : null;
	}

	/**
	 * Metadata of every registered module.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function all(): array {
		return $this->modules;
	}

	/**
	 * Pro modules that are not registered (the Pro add-on is missing or
	 * inactive, its license is not active, or no OptiKit Pro version ships the
	 * module yet: catalogue status "planned", ADR-0048). Metadata only, shown
	 * as locked cards; there is no Pro code in the free plugin.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function locked_pro_modules(): array {
		if ( ! is_readable( $this->pro_catalogue_file ) ) {
			return array();
		}
		$catalogue = require $this->pro_catalogue_file;
		$locked    = array();
		foreach ( (array) $catalogue as $id => $meta ) {
			if ( ! is_string( $id ) || ! is_array( $meta ) || isset( $this->modules[ $id ] ) ) {
				continue;
			}
			$meta['id']         = $id;
			$meta['tier']       = 'pro';
			$scope              = Scope::of( $meta );
			$meta['languages']  = $scope['languages'];
			$meta['countries']  = $scope['countries'];
			$meta['currencies'] = $scope['currencies'];
			$meta['category']   = self::category_id( $meta );
			$meta['subgroup']   = isset( $meta['subgroup'] ) && is_string( $meta['subgroup'] ) ? sanitize_key( $meta['subgroup'] ) : '';
			// Why the card is locked (ADR-0048): planned (no OptiKit Pro version ships it yet),
			// addon (OptiKit Pro is active but did not register it: license not active or Pro too old)
			// or pro (OptiKit Pro is not active).
			$meta['status'] = isset( $meta['status'] ) && 'planned' === $meta['status'] ? 'planned' : 'available';
			$meta['lock']   = self::lock_reason( $meta );
			$locked[ $id ]  = $meta;
		}
		return $locked;
	}

	/**
	 * Planned free modules (ADR-0050): free modules the core will ship but does
	 * not yet. Metadata only (planned-modules.php), shown as "Coming soon"
	 * cards that cannot be turned on; an id that is registered (the module was
	 * built) is left out.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function planned_modules(): array {
		if ( ! is_readable( $this->planned_file ) ) {
			return array();
		}
		$catalogue = require $this->planned_file;
		$planned   = array();
		foreach ( (array) $catalogue as $id => $meta ) {
			if ( ! is_string( $id ) || ! is_array( $meta ) || isset( $this->modules[ $id ] ) ) {
				continue;
			}
			$meta['id']         = $id;
			$meta['tier']       = 'free';
			$scope              = Scope::of( $meta );
			$meta['languages']  = $scope['languages'];
			$meta['countries']  = $scope['countries'];
			$meta['currencies'] = $scope['currencies'];
			$meta['category']   = self::category_id( $meta );
			$meta['subgroup']   = isset( $meta['subgroup'] ) && is_string( $meta['subgroup'] ) ? sanitize_key( $meta['subgroup'] ) : '';
			$meta['status']     = 'planned';
			$meta['lock']       = 'planned';
			$planned[ $id ]     = $meta;
		}
		return $planned;
	}

	/**
	 * Why a Pro catalogue entry is locked (ADR-0048).
	 *
	 * @param array<string, mixed> $meta Catalogue entry.
	 * @return string planned, addon or pro.
	 */
	public static function lock_reason( array $meta ): string {
		if ( isset( $meta['status'] ) && 'planned' === $meta['status'] ) {
			return 'planned';
		}
		return Plugin::pro_active() ? 'addon' : 'pro';
	}

	/**
	 * Boots every enabled module whose contexts match the request.
	 *
	 * @param string $context Current request context.
	 * @return void
	 */
	public function boot_enabled( string $context ): void {
		if ( Fail_Safe::safe_mode() ) {
			// OPTIKIT_SAFE_MODE: no module code runs; the admin sees a notice (ADR-0013).
			return;
		}
		foreach ( $this->settings->enabled_ids() as $id ) {
			$meta = $this->get( $id );
			if ( null === $meta || ! self::context_matches( (array) $meta['contexts'], $context ) ) {
				continue;
			}
			if ( Scope::is_scoped( $meta ) && ! $this->scope_available( $meta, in_array( $context, array( 'admin', 'ajax' ), true ) ) ) {
				// Module whose language, country or currency is not active here (ADR-0021, ADR-0044).
				continue;
			}
			if ( array() !== $meta['requires']['plugins'] && ! Dependencies::plugins_active( $meta ) ) {
				// A plugin the module needs is not active (ADR-0036).
				continue;
			}
			if ( ( array() !== $meta['requires']['modules'] || array() !== $meta['requires']['php_extensions'] || '' !== $meta['requires']['wp'] || '' !== $meta['requires']['php'] || array() !== $meta['requires']['plugins'] )
				&& array() !== Dependencies::unmet( $meta, $this, $this->settings, false ) ) {
				// Requirements no longer met (extension removed, required module off): do not run (ADR-0019).
				continue;
			}
			$this->safely(
				$id,
				function () use ( $meta ): void {
					$this->instance( $meta )->boot();
				}
			);
		}
	}

	/**
	 * The documentation link of raw metadata (`docs_url`, ADR-0023): an
	 * https URL, or '' when missing or not https.
	 *
	 * @param array<string, mixed> $meta Raw metadata.
	 * @return string
	 */
	public static function docs_url( array $meta ): string {
		$url = isset( $meta['docs_url'] ) && is_string( $meta['docs_url'] ) ? esc_url_raw( $meta['docs_url'], array( 'https' ) ) : '';
		return 0 === strpos( $url, 'https://' ) ? $url : '';
	}

	/**
	 * The category id of raw metadata (ADR-0022): `sanitize_key()` of
	 * `category`, `utilities` when missing or empty.
	 *
	 * @param array<string, mixed> $meta Raw metadata.
	 * @return string
	 */
	public static function category_id( array $meta ): string {
		$category = isset( $meta['category'] ) && is_string( $meta['category'] ) ? sanitize_key( $meta['category'] ) : '';
		return '' === $category ? 'utilities' : $category;
	}

	/**
	 * Whether a module's scope allows it here (ADR-0021, ADR-0044): a module
	 * without scope always; otherwise when its languages, countries and
	 * currencies match the active ones (see Scope; with `$with_user` the
	 * current user's admin language counts too), or when the "Show all items"
	 * option is on.
	 *
	 * @param array<string, mixed> $meta      Module metadata (registered or catalogue).
	 * @param bool                 $with_user Also count the current user's admin language.
	 * @return bool
	 */
	public function scope_available( array $meta, bool $with_user = true ): bool {
		return Scope::available( $meta, (bool) $this->settings->general( 'show_all' ), $with_user );
	}

	/**
	 * Former name of scope_available() (before 1.13.0 only languages were scoped).
	 *
	 * @param array<string, mixed> $meta      Module metadata (registered or catalogue).
	 * @param bool                 $with_user Also count the current user's admin language.
	 * @return bool
	 */
	public function language_available( array $meta, bool $with_user = true ): bool {
		return $this->scope_available( $meta, $with_user );
	}

	/**
	 * Whether a module may be shown and used here: its language is active
	 * (ADR-0021) and every plugin it requires is active (ADR-0036). Modules
	 * that are not available are hidden everywhere and never boot.
	 *
	 * @param array<string, mixed> $meta      Module metadata (registered or catalogue).
	 * @param bool                 $with_user Also count the current user's admin language.
	 * @return bool
	 */
	public function available( array $meta, bool $with_user = true ): bool {
		return $this->scope_available( $meta, $with_user ) && Dependencies::plugins_active( $meta );
	}

	/**
	 * Runs code for a module; on any error the error is recorded and, once the
	 * fail-safe threshold is reached (or at once when `$immediate`), the module
	 * is disabled, its on_disable() runs and the admin is told (ADR-0013).
	 *
	 * @param string   $id        Module id.
	 * @param callable $callback  Code to run.
	 * @param bool     $immediate Disable at the first error (admin actions: on_enable, on_disable, migrate).
	 * @return bool Whether it ran without error.
	 */
	public function safely( string $id, callable $callback, bool $immediate = false ): bool {
		try {
			call_user_func( $callback );
			return true;
		} catch ( \Throwable $error ) {
			$this->fail( $id, $error->getMessage(), $error->getFile(), $error->getLine(), $immediate, $error );
			return false;
		}
	}

	/**
	 * Records a module error (Throwable or fatal error) and disables the module
	 * when the threshold is reached.
	 *
	 * @param string          $id        Module id.
	 * @param string          $message   Error message.
	 * @param string          $file      File.
	 * @param int             $line      Line.
	 * @param bool            $immediate Disable at the first error.
	 * @param \Throwable|null $error     The error, when it is a Throwable.
	 * @return bool Whether the module is now disabled.
	 */
	public function fail( string $id, string $message, string $file, int $line, bool $immediate, ?\Throwable $error = null ): bool {
		$meta      = $this->get( $id );
		$immediate = $immediate || ( null !== $meta && 'immediate' === $meta['failsafe'] );
		$disabled  = $this->settings->record_failure( $id, $message, $file, $line, $immediate ? 1 : Fail_Safe::threshold(), Fail_Safe::window() );
		Fail_Safe::log( $id, $message, $file, $line, $error );
		if ( $disabled ) {
			$instance = isset( $this->instances[ $id ] ) ? $this->instances[ $id ] : null;
			unset( $this->instances[ $id ] );
			if ( null !== $instance && null !== $error ) {
				// Let the module clean up (e.g. scheduled events); its own errors are ignored here.
				try {
					$instance->on_disable();
				} catch ( \Throwable $ignored ) {
					Fail_Safe::log( $id, 'on_disable() failed: ' . $ignored->getMessage(), $ignored->getFile(), $ignored->getLine(), $ignored );
				}
			}
			if ( null !== $error ) {
				/**
				 * Fires when a module failed and was disabled.
				 *
				 * @param string     $id    Module id.
				 * @param \Throwable $error The error.
				 */
				do_action( 'optikit_module_failed', $id, $error );
			}
		}
		return $disabled;
	}

	/**
	 * The registered module whose directory contains a file: free modules by
	 * modules/<id>/, add-on modules by the directory of their class file.
	 *
	 * @param string $file File path (from an error).
	 * @return string|null Module id.
	 */
	public function module_for_file( string $file ): ?string {
		$file = wp_normalize_path( $file );
		if ( '' === $file ) {
			return null;
		}
		$real  = realpath( $file );
		$paths = array_unique( array( $file, false === $real ? $file : wp_normalize_path( $real ) ) );
		$core  = trailingslashit( wp_normalize_path( $this->modules_dir ) );
		$rcore = realpath( $this->modules_dir );
		$cores = array_unique( array( $core, false === $rcore ? $core : trailingslashit( wp_normalize_path( $rcore ) ) ) );
		foreach ( $paths as $path ) {
			foreach ( $cores as $dir ) {
				if ( 0 === strpos( $path, $dir ) ) {
					$id = strtok( substr( $path, strlen( $dir ) ), '/' );
					if ( is_string( $id ) && in_array( $id, $this->core_ids(), true ) ) {
						return $id;
					}
				}
			}
		}
		foreach ( $this->modules as $id => $meta ) {
			if ( 'core' === $meta['source'] ) {
				continue;
			}
			$dir  = trailingslashit( dirname( (string) $meta['file'] ) );
			$rdir = realpath( $dir );
			$dirs = array_unique( array( $dir, false === $rdir ? $dir : trailingslashit( wp_normalize_path( $rdir ) ) ) );
			foreach ( $paths as $path ) {
				foreach ( $dirs as $candidate ) {
					if ( 0 === strpos( $path, $candidate ) ) {
						return (string) $id;
					}
				}
			}
		}
		return null;
	}

	/**
	 * Returns the module object, loading its class file on first use.
	 *
	 * @param array<string, mixed> $meta Module metadata.
	 * @return Module
	 * @throws \RuntimeException When the class is missing or not a Module.
	 */
	public function instance( array $meta ): Module {
		$id = (string) $meta['id'];
		if ( isset( $this->instances[ $id ] ) ) {
			return $this->instances[ $id ];
		}
		$class = (string) $meta['class'];
		if ( ! class_exists( $class, false ) ) {
			require_once (string) $meta['file'];
		}
		if ( ! class_exists( $class, false ) || ! is_subclass_of( $class, Module::class ) ) {
			throw new \RuntimeException( sprintf( 'Module class %s is missing or does not extend Optikit\Core\Module.', esc_html( $class ) ) );
		}
		$instance               = new $class( $meta, $this->settings->module_settings( $id, (array) $meta['settings'] ) );
		$this->instances[ $id ] = $instance;
		return $instance;
	}

	/**
	 * Whether a module declared for $contexts runs in $context (ADR-0020).
	 *
	 * @param array<int, string> $contexts Declared contexts.
	 * @param string             $context  Current context (Plugin::request_context()).
	 * @return bool
	 */
	public static function context_matches( array $contexts, string $context ): bool {
		if ( in_array( 'all', $contexts, true ) || in_array( $context, $contexts, true ) ) {
			return true;
		}
		if ( isset( self::LEGACY_CONTEXTS[ $context ] ) && array() === array_intersect( $contexts, array_keys( self::LEGACY_CONTEXTS ) ) ) {
			return in_array( self::LEGACY_CONTEXTS[ $context ], $contexts, true );
		}
		return false;
	}

	/**
	 * Ids of the free modules shipped in modules/: read from the generated
	 * modules/manifest.php; when it is missing or broken, from a scan of
	 * modules/<id>/module.php (ADR-0020).
	 *
	 * @return array<int, string>
	 */
	public function core_ids(): array {
		if ( null !== $this->core_ids ) {
			return $this->core_ids;
		}
		$ids      = array();
		$manifest = $this->modules_dir . '/manifest.php';
		$data     = is_readable( $manifest ) ? include $manifest : null;
		if ( is_array( $data ) && isset( $data['modules'] ) && is_array( $data['modules'] ) ) {
			$ids = array_map( 'strval', array_keys( $data['modules'] ) );
		} else {
			foreach ( (array) glob( $this->modules_dir . '/*/module.php' ) as $file ) {
				$ids[] = basename( dirname( (string) $file ) );
			}
		}
		$valid = array();
		foreach ( $ids as $id ) {
			if ( 1 === preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $id ) && is_readable( $this->modules_dir . '/' . $id . '/module.php' ) ) {
				$valid[] = $id;
			}
		}
		sort( $valid );
		$this->core_ids = $valid;
		return $valid;
	}

	/**
	 * Ids listed in the Pro catalogue (pro-modules.php).
	 *
	 * @return array<int, string>
	 */
	private function catalogue_ids(): array {
		if ( null === $this->catalogue_ids ) {
			$catalogue           = is_readable( $this->pro_catalogue_file ) ? require $this->pro_catalogue_file : array();
			$this->catalogue_ids = array_values( array_filter( array_keys( (array) $catalogue ), 'is_string' ) );
		}
		return $this->catalogue_ids;
	}

	/**
	 * Fires the add-on registration hook once.
	 *
	 * @return void
	 */
	private function register_addons(): void {
		if ( $this->addons_registered ) {
			return;
		}
		$this->addons_registered = true;
		/**
		 * Add-ons (OptiKit Pro) register their modules here with
		 * $registry->register( $meta ).
		 *
		 * @param Registry $registry The module registry.
		 */
		do_action( 'optikit_register_modules', $this );
	}

	/**
	 * Reads modules/<id>/module.php for a whitelisted free module.
	 *
	 * @param string $id Module id.
	 * @return void
	 */
	private function load_core_meta( string $id ): void {
		if ( isset( $this->modules[ $id ] ) || ! in_array( $id, $this->core_ids(), true ) ) {
			return;
		}
		$file = $this->modules_dir . '/' . $id . '/module.php';
		if ( ! is_readable( $file ) ) {
			return;
		}
		$meta = require $file;
		if ( ! is_array( $meta ) ) {
			return;
		}
		$this->add( $meta, true );
	}

	/**
	 * Validates and stores module metadata.
	 *
	 * @param array<string, mixed> $meta    Raw metadata.
	 * @param bool                 $is_core Whether it is a free module shipped in this plugin.
	 * @return bool
	 */
	private function add( array $meta, bool $is_core ): bool {
		$meta = $this->validate( $meta, $is_core );
		if ( null === $meta ) {
			return false;
		}
		$this->modules[ $meta['id'] ] = $meta;
		return true;
	}

	/**
	 * Validates module metadata.
	 *
	 * @param array<string, mixed> $meta    Raw metadata.
	 * @param bool                 $is_core Whether it is a free module shipped in this plugin.
	 * @return array<string, mixed>|null Normalized metadata, or null when invalid.
	 */
	private function validate( array $meta, bool $is_core ): ?array {
		$id = isset( $meta['id'] ) && is_string( $meta['id'] ) ? $meta['id'] : '';
		if ( 1 !== preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $id ) || strlen( $id ) > 64 ) {
			return $this->invalid( $id, 'id must be lowercase letters, digits and dashes' );
		}
		if ( ! $is_core && in_array( $id, self::FORMER_PRO_MODULES, true ) && in_array( $id, $this->core_ids(), true ) ) {
			// An older OptiKit Pro still registers a module that is free now (ADR-0029): the free one is used, silently.
			return null;
		}
		if ( isset( $this->modules[ $id ] ) ) {
			return $this->invalid( $id, 'id is already registered' );
		}
		if ( ! $is_core && in_array( $id, $this->core_ids(), true ) ) {
			return $this->invalid( $id, 'id belongs to a free module' );
		}
		if ( empty( $meta['class'] ) || ! is_string( $meta['class'] ) ) {
			return $this->invalid( $id, 'class is required' );
		}
		$file = isset( $meta['file'] ) && is_string( $meta['file'] ) ? wp_normalize_path( $meta['file'] ) : '';
		if ( ! $this->is_allowed_file( $file, $is_core ) ) {
			return $this->invalid( $id, 'file must be a readable PHP file inside the plugins directory' );
		}
		if ( ! isset( $meta['labels'] ) || ! is_callable( $meta['labels'] ) ) {
			return $this->invalid( $id, 'labels must be callable' );
		}
		$contexts = isset( $meta['contexts'] ) ? array_values( array_intersect( (array) $meta['contexts'], self::CONTEXTS ) ) : array( 'all' );
		if ( array() === $contexts ) {
			return $this->invalid( $id, 'contexts must use ' . implode( ', ', self::CONTEXTS ) );
		}
		$schema = Fields::normalize_schema( isset( $meta['settings'] ) ? $meta['settings'] : array() );
		$tier   = 'free';
		if ( ! $is_core ) {
			// Add-ons may say which tier a module is; without it, only ids of the Pro catalogue are Pro (ADR-0019).
			$declared = isset( $meta['tier'] ) && in_array( $meta['tier'], array( 'free', 'pro' ), true ) ? (string) $meta['tier'] : '';
			$tier     = '' !== $declared ? $declared : ( in_array( $id, $this->catalogue_ids(), true ) ? 'pro' : 'free' );
		}
		$addon = '';
		if ( ! $is_core && isset( $meta['addon'] ) && is_string( $meta['addon'] ) ) {
			$addon = substr( sanitize_text_field( $meta['addon'] ), 0, 60 );
		}
		$version = isset( $meta['version'] ) && is_scalar( $meta['version'] ) ? (string) $meta['version'] : '';
		if ( '' !== $version && 1 !== preg_match( '/^\d+(?:\.\d+){0,3}(?:-[0-9A-Za-z.-]+)?$/', $version ) ) {
			return $this->invalid( $id, 'version must look like 1.2.3' );
		}
		$scope = Scope::of( $meta );
		return array(
			'id'         => $id,
			'class'      => ltrim( $meta['class'], '\\' ),
			'file'       => $file,
			'category'   => self::category_id( $meta ),
			'subgroup'   => isset( $meta['subgroup'] ) && is_string( $meta['subgroup'] ) ? sanitize_key( $meta['subgroup'] ) : '',
			'tier'       => $tier,
			'source'     => $is_core ? 'core' : 'addon',
			'addon'      => $addon,
			'requires'   => Dependencies::normalize_requires( isset( $meta['requires'] ) ? $meta['requires'] : array() ),
			'conflicts'  => Dependencies::normalize_conflicts( isset( $meta['conflicts'] ) ? $meta['conflicts'] : array() ),
			'contexts'   => $contexts,
			'languages'  => $scope['languages'],
			'countries'  => $scope['countries'],
			'currencies' => $scope['currencies'],
			'docs_url'   => self::docs_url( $meta ),
			'settings'   => $schema,
			'labels'     => $meta['labels'],
			// Optional status line and admin links on the module card (R144), called only on the Modules tab while the module is on.
			'card'       => isset( $meta['card'] ) && is_callable( $meta['card'] ) ? $meta['card'] : null,
			'version'    => $version,
			'failsafe'   => isset( $meta['failsafe'] ) && 'immediate' === $meta['failsafe'] ? 'immediate' : 'threshold',
		);
	}

	/**
	 * Whether a module file is acceptable: a readable .php file without "..",
	 * and, for add-on modules, inside the plugins or must-use plugins directory.
	 *
	 * Symlinked add-ons are accepted: a plugin folder that is a symlink makes
	 * PHP's __DIR__ (and so the module file path) point at the link target,
	 * outside WP_PLUGIN_DIR. The file is therefore also compared by its real
	 * path against the real paths of the allowed directories, and against the
	 * targets of symlinked plugin folders WordPress registered in
	 * $GLOBALS['wp_plugin_paths'] (wp_register_plugin_realpath()).
	 *
	 * @param string $file    Normalized path.
	 * @param bool   $is_core Whether it is a free module shipped in this plugin.
	 * @return bool
	 */
	private function is_allowed_file( string $file, bool $is_core ): bool {
		if ( '' === $file || '.php' !== substr( $file, -4 ) || false !== strpos( $file, '/../' ) ) {
			return false;
		}
		if ( ! is_file( $file ) || ! is_readable( $file ) ) {
			return false;
		}
		if ( $is_core ) {
			return self::is_inside( $file, array( $this->modules_dir ) );
		}
		/**
		 * Filters the directories add-on module files may live in.
		 *
		 * @param array<int, string> $dirs Absolute directories.
		 */
		$dirs = array_map( 'strval', (array) apply_filters( 'optikit_module_dirs', array( WP_PLUGIN_DIR, WPMU_PLUGIN_DIR ) ) );
		if ( self::is_inside( $file, $dirs ) ) {
			return true;
		}
		// Targets of symlinked plugin folders that live in an allowed directory.
		$links = isset( $GLOBALS['wp_plugin_paths'] ) && is_array( $GLOBALS['wp_plugin_paths'] ) ? $GLOBALS['wp_plugin_paths'] : array();
		foreach ( $links as $link => $target ) {
			if ( is_string( $link ) && is_string( $target ) && self::is_inside( $link . '/', $dirs ) && self::is_inside( $file, array( $target ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a file lies inside one of the directories, by path or by real path.
	 *
	 * @param string             $file File path.
	 * @param array<int, string> $dirs Directories.
	 * @return bool
	 */
	private static function is_inside( string $file, array $dirs ): bool {
		$file = wp_normalize_path( $file );
		$real = realpath( $file );
		$real = false === $real ? '' : wp_normalize_path( $real );
		foreach ( $dirs as $dir ) {
			if ( '' === $dir ) {
				continue;
			}
			$paths    = array( trailingslashit( wp_normalize_path( $dir ) ) );
			$dir_real = realpath( $dir );
			if ( false !== $dir_real ) {
				$paths[] = trailingslashit( wp_normalize_path( $dir_real ) );
			}
			foreach ( $paths as $path ) {
				if ( 0 === strpos( $file, $path ) || ( '' !== $real && 0 === strpos( $real, $path ) ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Reports invalid metadata to developers.
	 *
	 * @param string $id     Module id (may be empty).
	 * @param string $reason Why it is invalid.
	 * @return null
	 */
	private function invalid( string $id, string $reason ) {
		_doing_it_wrong(
			__CLASS__ . '::register',
			esc_html( sprintf( 'OptiKit module "%1$s" not registered: %2$s.', $id, $reason ) ),
			'1.1.0'
		);
		return null;
	}
}
