<?php
/**
 * Module requirements and conflicts (Module API v2, ADR-0019).
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Metadata keys:
 * - `requires`:  array{ modules?: list<id>, php_extensions?: list<string>, wp?: '6.4', php?: '8.0', plugins?: array<slug, version|''> }
 * - `conflicts`: array{ modules?: list<id>, plugins?: list<'dir/file.php'> }
 *
 * A module whose requirements or conflicts are not met cannot be turned on;
 * an enabled module whose requirements stop being met (extension removed,
 * required module turned off) does not boot. Conflicts are checked when the
 * module is turned on and shown on the Modules tab, not on every request.
 * A required plugin that is not active hides the module (ADR-0036); one that
 * is active but too old is an unmet requirement.
 */
final class Dependencies {

	/**
	 * Versions of plugins detected in this request (slug => version, '' = active
	 * with unknown version, null = not active).
	 *
	 * @var array<string, string|null>
	 */
	private static $plugin_versions = array();

	/**
	 * Normalized `requires` metadata.
	 *
	 * @param mixed $raw Raw value.
	 * @return array{modules: array<int, string>, php_extensions: array<int, string>, wp: string, php: string, plugins: array<string, string>}
	 */
	public static function normalize_requires( $raw ): array {
		$raw     = is_array( $raw ) ? $raw : array();
		$plugins = array();
		foreach ( ( isset( $raw['plugins'] ) && is_array( $raw['plugins'] ) ? $raw['plugins'] : array() ) as $slug => $version ) {
			if ( is_string( $slug ) && 1 === preg_match( '/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/', $slug ) ) {
				$plugins[ $slug ] = self::version( $version );
			}
		}
		return array(
			'modules'        => self::ids( isset( $raw['modules'] ) ? $raw['modules'] : array() ),
			'php_extensions' => self::names( isset( $raw['php_extensions'] ) ? $raw['php_extensions'] : array(), '/^[A-Za-z0-9_]{1,40}$/' ),
			'wp'             => self::version( isset( $raw['wp'] ) ? $raw['wp'] : '' ),
			'php'            => self::version( isset( $raw['php'] ) ? $raw['php'] : '' ),
			'plugins'        => $plugins,
		);
	}

	/**
	 * Whether every plugin a module requires is active (ADR-0036). A module
	 * whose plugin is not active is hidden like a language module whose
	 * language is not active.
	 *
	 * @param array<string, mixed> $meta Module metadata.
	 * @return bool
	 */
	public static function plugins_active( array $meta ): bool {
		foreach ( self::required_plugins( $meta ) as $slug => $minimum ) {
			if ( null === self::plugin_version( (string) $slug, '' !== $minimum ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * The first required plugin that is not active, or ''.
	 *
	 * @param array<string, mixed> $meta Module metadata.
	 * @return string
	 */
	public static function inactive_plugin( array $meta ): string {
		foreach ( self::required_plugins( $meta ) as $slug => $minimum ) {
			if ( null === self::plugin_version( (string) $slug, '' !== $minimum ) ) {
				return (string) $slug;
			}
		}
		return '';
	}

	/**
	 * Version of an active plugin: a version string, '' when active but the
	 * version is unknown (only looked up when `$need_version`), or null when
	 * not active. Filter `optikit_plugin_version` adds detection for other
	 * plugins.
	 *
	 * @param string $slug         Plugin slug (directory name).
	 * @param bool   $need_version Read the version from the plugin header when no faster source exists.
	 * @return string|null
	 */
	public static function plugin_version( string $slug, bool $need_version = false ): ?string {
		$key = $slug . ( $need_version ? ':v' : '' );
		if ( array_key_exists( $key, self::$plugin_versions ) ) {
			return self::$plugin_versions[ $key ];
		}
		$version = null;
		if ( 'woocommerce' === $slug ) {
			// Defined as soon as WooCommerce is loaded (also network-activated or in a renamed folder).
			$version = defined( 'WC_VERSION' ) ? (string) constant( 'WC_VERSION' ) : null;
		} else {
			foreach ( self::active_plugins() as $basename ) {
				if ( 0 === strpos( $basename, $slug . '/' ) ) {
					$version = '';
					if ( $need_version && defined( 'WP_PLUGIN_DIR' ) && is_readable( WP_PLUGIN_DIR . '/' . $basename ) ) {
						$header  = get_file_data( WP_PLUGIN_DIR . '/' . $basename, array( 'version' => 'Version' ) );
						$version = (string) $header['version'];
					}
					break;
				}
			}
		}
		/**
		 * Filters the detected version of a plugin a module requires (ADR-0036).
		 *
		 * @param string|null $version Version, '' when active with unknown version, null when not active.
		 * @param string      $slug    Plugin slug.
		 */
		$version = apply_filters( 'optikit_plugin_version', $version, $slug );
		$version = is_string( $version ) ? $version : null;

		self::$plugin_versions[ $key ] = $version;
		return $version;
	}

	/**
	 * Forgets detected plugin versions (tests, plugins activated in this request).
	 *
	 * @return void
	 */
	public static function reset_plugin_cache(): void {
		self::$plugin_versions = array();
	}

	/**
	 * A plugin's display name for messages.
	 *
	 * @param string $slug Plugin slug.
	 * @return string
	 */
	public static function plugin_name( string $slug ): string {
		$names = array( 'woocommerce' => 'WooCommerce' );
		return isset( $names[ $slug ] ) ? $names[ $slug ] : $slug;
	}

	/**
	 * Required plugins of metadata (slug => minimum version or '').
	 *
	 * @param array<string, mixed> $meta Module metadata.
	 * @return array<string, string>
	 */
	private static function required_plugins( array $meta ): array {
		$plugins = isset( $meta['requires']['plugins'] ) && is_array( $meta['requires']['plugins'] ) ? $meta['requires']['plugins'] : array();
		$out     = array();
		foreach ( $plugins as $slug => $minimum ) {
			$out[ (string) $slug ] = is_string( $minimum ) ? $minimum : '';
		}
		return $out;
	}

	/**
	 * Normalized `conflicts` metadata.
	 *
	 * @param mixed $raw Raw value.
	 * @return array{modules: array<int, string>, plugins: array<int, string>}
	 */
	public static function normalize_conflicts( $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		return array(
			'modules' => self::ids( isset( $raw['modules'] ) ? $raw['modules'] : array() ),
			'plugins' => self::names( isset( $raw['plugins'] ) ? $raw['plugins'] : array(), '#^[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)?\.php$#' ),
		);
	}

	/**
	 * What stands in the way of a module, as plain codes (nothing translated,
	 * safe on plugins_loaded).
	 *
	 * @param array<string, mixed> $meta           Module metadata.
	 * @param Registry             $registry       Registry.
	 * @param Settings             $settings       Settings.
	 * @param bool                 $with_conflicts Also check conflicts (turning on, screens).
	 * @return array<int, array{type: string, value: string}>
	 */
	public static function unmet( array $meta, Registry $registry, Settings $settings, bool $with_conflicts ): array {
		$problems = array();
		$requires = isset( $meta['requires'] ) && is_array( $meta['requires'] ) ? $meta['requires'] : self::normalize_requires( array() );
		foreach ( (array) $requires['php_extensions'] as $extension ) {
			if ( ! extension_loaded( (string) $extension ) ) {
				$problems[] = self::problem( 'php_extension', (string) $extension );
			}
		}
		if ( '' !== $requires['php'] && version_compare( PHP_VERSION, (string) $requires['php'], '<' ) ) {
			$problems[] = self::problem( 'php', (string) $requires['php'] );
		}
		if ( '' !== $requires['wp'] && version_compare( self::wp_version(), (string) $requires['wp'], '<' ) ) {
			$problems[] = self::problem( 'wp', (string) $requires['wp'] );
		}
		foreach ( self::required_plugins( $meta ) as $slug => $minimum ) {
			$version = self::plugin_version( $slug, '' !== $minimum );
			if ( null !== $version && '' !== $minimum && '' !== $version && version_compare( $version, $minimum, '<' ) ) {
				$problems[] = self::problem( 'plugin_version', $slug . '|' . $minimum . '|' . $version );
			}
		}
		foreach ( (array) $requires['modules'] as $other ) {
			$other = (string) $other;
			if ( null === $registry->get( $other ) ) {
				$problems[] = self::problem( 'module_missing', $other );
			} elseif ( ! $settings->is_enabled( $other ) ) {
				$problems[] = self::problem( 'module_off', $other );
			}
		}
		if ( ! $with_conflicts ) {
			return $problems;
		}
		$conflicts = isset( $meta['conflicts'] ) && is_array( $meta['conflicts'] ) ? $meta['conflicts'] : self::normalize_conflicts( array() );
		foreach ( (array) $conflicts['modules'] as $other ) {
			if ( $settings->is_enabled( (string) $other ) ) {
				$problems[] = self::problem( 'conflict_module', (string) $other );
			}
		}
		// Conflicts declared the other way round: an enabled module that conflicts with this one.
		foreach ( $registry->all() as $other_id => $other_meta ) {
			if ( $other_id === $meta['id'] || ! $settings->is_enabled( (string) $other_id ) || ! isset( $other_meta['conflicts']['modules'] ) ) {
				continue;
			}
			if ( in_array( $meta['id'], (array) $other_meta['conflicts']['modules'], true ) && ! in_array( (string) $other_id, (array) $conflicts['modules'], true ) ) {
				$problems[] = self::problem( 'conflict_module', (string) $other_id );
			}
		}
		$active = self::active_plugins();
		foreach ( (array) $conflicts['plugins'] as $plugin ) {
			if ( in_array( (string) $plugin, $active, true ) ) {
				$problems[] = self::problem( 'conflict_plugin', (string) $plugin );
			}
		}
		return $problems;
	}

	/**
	 * Enabled modules that require a module (it cannot be turned off while they are on).
	 *
	 * @param string   $id       Module id.
	 * @param Registry $registry Registry.
	 * @param Settings $settings Settings.
	 * @return array<int, string>
	 */
	public static function dependents( string $id, Registry $registry, Settings $settings ): array {
		$ids = array();
		foreach ( $registry->all() as $other_id => $meta ) {
			if ( $other_id !== $id && $settings->is_enabled( (string) $other_id ) && isset( $meta['requires']['modules'] ) && in_array( $id, (array) $meta['requires']['modules'], true ) ) {
				$ids[] = (string) $other_id;
			}
		}
		return $ids;
	}

	/**
	 * Translated, user-facing messages for problems (admin, REST and WP-CLI only).
	 *
	 * @param array<int, array{type: string, value: string}> $problems Problems from unmet().
	 * @param Registry                                       $registry Registry (module names).
	 * @return array<int, string>
	 */
	public static function messages( array $problems, Registry $registry ): array {
		$messages = array();
		foreach ( $problems as $problem ) {
			$value = $problem['value'];
			switch ( $problem['type'] ) {
				case 'php_extension':
					/* translators: %s: PHP extension name, e.g. intl. */
					$messages[] = sprintf( __( 'Needs the PHP extension "%s". Ask your host to enable it.', 'optikit' ), $value );
					break;
				case 'php':
					/* translators: 1: required PHP version, 2: current PHP version. */
					$messages[] = sprintf( __( 'Needs PHP %1$s or newer (this site runs %2$s).', 'optikit' ), $value, PHP_VERSION );
					break;
				case 'wp':
					/* translators: 1: required WordPress version, 2: current WordPress version. */
					$messages[] = sprintf( __( 'Needs WordPress %1$s or newer (this site runs %2$s).', 'optikit' ), $value, self::wp_version() );
					break;
				case 'plugin_version':
					$parts = explode( '|', $value ) + array( '', '', '' );
					/* translators: 1: plugin name, e.g. WooCommerce, 2: required version, 3: installed version. */
					$messages[] = sprintf( __( 'Needs %1$s %2$s or newer (this site runs %3$s).', 'optikit' ), self::plugin_name( $parts[0] ), $parts[1], $parts[2] );
					break;
				case 'module_missing':
					/* translators: %s: module id. */
					$messages[] = sprintf( __( 'Needs the module "%s", which is not installed.', 'optikit' ), $value );
					break;
				case 'module_off':
					/* translators: %s: module name. */
					$messages[] = sprintf( __( 'Turn on "%s" first.', 'optikit' ), self::module_name( $value, $registry ) );
					break;
				case 'conflict_module':
					/* translators: %s: module name. */
					$messages[] = sprintf( __( 'Cannot run together with "%s". Turn that module off first.', 'optikit' ), self::module_name( $value, $registry ) );
					break;
				case 'conflict_plugin':
					/* translators: %s: plugin file, e.g. some-plugin/some-plugin.php. */
					$messages[] = sprintf( __( 'Cannot run together with the active plugin "%s". Deactivate it first.', 'optikit' ), $value );
					break;
				case 'required_by':
					/* translators: %s: module name. */
					$messages[] = sprintf( __( '"%s" needs this module. Turn it off first.', 'optikit' ), self::module_name( $value, $registry ) );
					break;
			}
		}
		return $messages;
	}

	/**
	 * Basenames of active plugins (site and network).
	 *
	 * @return array<int, string>
	 */
	public static function active_plugins(): array {
		$active = array_filter( (array) get_option( 'active_plugins', array() ), 'is_string' );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		return array_values( array_map( 'strval', $active ) );
	}

	/**
	 * One problem.
	 *
	 * @param string $type  Type.
	 * @param string $value Value.
	 * @return array{type: string, value: string}
	 */
	public static function problem( string $type, string $value ): array {
		return array(
			'type'  => $type,
			'value' => $value,
		);
	}

	/**
	 * A module's display name, or its id.
	 *
	 * @param string   $id       Module id.
	 * @param Registry $registry Registry.
	 * @return string
	 */
	private static function module_name( string $id, Registry $registry ): string {
		$meta = $registry->get( $id );
		return null === $meta ? $id : Module::labels( $meta )['name'];
	}

	/**
	 * Running WordPress version.
	 *
	 * @return string
	 */
	private static function wp_version(): string {
		return isset( $GLOBALS['wp_version'] ) && is_string( $GLOBALS['wp_version'] ) ? $GLOBALS['wp_version'] : '0';
	}

	/**
	 * Valid module ids from a raw list.
	 *
	 * @param mixed $raw Raw list.
	 * @return array<int, string>
	 */
	private static function ids( $raw ): array {
		return self::names( $raw, '/^[a-z0-9]+(?:-[a-z0-9]+)*$/' );
	}

	/**
	 * Strings of a raw list matching a pattern.
	 *
	 * @param mixed  $raw     Raw list.
	 * @param string $pattern Regular expression.
	 * @return array<int, string>
	 */
	private static function names( $raw, string $pattern ): array {
		$out = array();
		foreach ( (array) $raw as $name ) {
			if ( is_string( $name ) && 1 === preg_match( $pattern, $name ) ) {
				$out[] = $name;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * A version like 6.4 or 8.0.2, or ''.
	 *
	 * @param mixed $raw Raw version.
	 * @return string
	 */
	private static function version( $raw ): string {
		$raw = is_scalar( $raw ) ? (string) $raw : '';
		return 1 === preg_match( '/^\d+(?:\.\d+){0,2}$/', $raw ) ? $raw : '';
	}
}
