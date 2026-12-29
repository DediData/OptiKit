<?php
/**
 * The tabs of the OptiKit screen (ADR-0007).
 *
 * @package Optikit
 */

namespace Optikit\Admin;

use Optikit\Admin\Tabs\About_Tab;
use Optikit\Admin\Tabs\Features_Tab;
use Optikit\Admin\Tabs\Fonts_Tab;
use Optikit\Admin\Tabs\Modules_Tab;
use Optikit\Admin\Tabs\Pro_Tab;
use Optikit\Admin\Tabs\Settings_Tab;
use Optikit\Admin\Tabs\Tools_Tab;
use Optikit\Core\Registry;
use Optikit\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Knows every tab: label, script URL and data callback.
 *
 * Add-ons add a tab with the `optikit_admin_tabs` filter:
 * `$tabs['license'] = array( 'label' => '…', 'script' => 'https://…/license.min.js', 'data' => callable, 'version' => '1.2.0' );`
 * Every script URL gets `?ver=<version>` (the tab's `version`, else OPTIKIT_VERSION)
 * so browsers fetch the new file after an update. On HTTPS admin screens a
 * script URL must be https.
 * The callback returns plain structured data (no markup); the script builds
 * the DOM with safe APIs and calls `window.optikitAdmin.registerTab( 'license', { mount } )`.
 */
final class Tab_Registry {

	const DEFAULT_TAB = 'modules';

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
	 * Resolved tabs, keyed by id.
	 *
	 * @var array<string, array{label: string, script: string, data: callable, version: string}>|null
	 */
	private $tabs = null;

	/**
	 * Creates the tab registry.
	 *
	 * @param Settings $settings Settings service.
	 * @param Registry $registry Module registry.
	 */
	public function __construct( Settings $settings, Registry $registry ) {
		$this->settings = $settings;
		$this->registry = $registry;
	}

	/**
	 * Every tab, in display order.
	 *
	 * @return array<string, array{label: string, script: string, data: callable, version: string}>
	 */
	public function all(): array {
		if ( null !== $this->tabs ) {
			return $this->tabs;
		}
		$tabs = array();
		foreach ( array( Modules_Tab::class, Features_Tab::class, Settings_Tab::class, Fonts_Tab::class, Tools_Tab::class, Pro_Tab::class, About_Tab::class ) as $class ) {
			if ( Features_Tab::class === $class && ! Features_Tab::has_any() ) {
				// No Feature is meant for this site (ADR-0044): no empty tab.
				continue;
			}
			$tab                = new $class( $this->settings, $this->registry );
			$tabs[ $tab->id() ] = array(
				'label'   => $tab->label(),
				'script'  => Assets::url( 'assets/admin/js/tabs/' . $tab->id(), 'js' ),
				'data'    => array( $tab, 'data' ),
				'version' => OPTIKIT_VERSION,
			);
		}
		/**
		 * Filters the tabs of the OptiKit screen.
		 *
		 * @param array<mixed> $tabs Tab id => array( label, script URL, data callable, optional version ). Invalid entries are dropped.
		 */
		$filtered   = (array) apply_filters( 'optikit_admin_tabs', $tabs );
		$this->tabs = array();
		foreach ( $filtered as $id => $tab ) {
			if ( ! is_string( $id ) || ! preg_match( '/^[a-z0-9-]+$/', $id ) || ! is_array( $tab ) ) {
				continue;
			}
			if ( ! isset( $tab['label'], $tab['script'], $tab['data'] ) || ! is_callable( $tab['data'] ) ) {
				continue;
			}
			$script = esc_url_raw( (string) $tab['script'], array( 'http', 'https' ) );
			if ( '' === $script ) {
				continue;
			}
			if ( is_ssl() && 0 !== strpos( $script, 'https://' ) ) {
				_doing_it_wrong( 'optikit_admin_tabs', esc_html( sprintf( 'OptiKit tab "%s" dropped: its script URL must use https on an https admin screen.', $id ) ), '1.1.2' );
				continue;
			}
			$version           = isset( $tab['version'] ) && is_scalar( $tab['version'] ) && '' !== (string) $tab['version'] ? (string) $tab['version'] : OPTIKIT_VERSION;
			$this->tabs[ $id ] = array(
				'label'   => (string) $tab['label'],
				'script'  => add_query_arg( 'ver', rawurlencode( $version ), $script ),
				'data'    => $tab['data'],
				'version' => $version,
			);
		}
		return $this->tabs;
	}

	/**
	 * Whether a tab exists.
	 *
	 * @param string $id Tab id.
	 * @return bool
	 */
	public function has( string $id ): bool {
		return isset( $this->all()[ $id ] );
	}

	/**
	 * Data of one tab, or null when the tab does not exist.
	 *
	 * @param string $id Tab id.
	 * @return array<string, mixed>|null
	 * @throws \Throwable When the tab's data callback fails (see data_or_error()).
	 */
	public function data( string $id ): ?array {
		$tabs = $this->all();
		if ( ! isset( $tabs[ $id ] ) ) {
			return null;
		}
		return (array) call_user_func( $tabs[ $id ]['data'] );
	}

	/**
	 * Data of one tab; a failing data callback (core or add-on) becomes a
	 * WP_Error instead of breaking the screen or the REST response.
	 *
	 * @param string $id Tab id.
	 * @return array<string, mixed>|\WP_Error|null Null when the tab does not exist.
	 */
	public function data_or_error( string $id ) {
		try {
			return $this->data( $id );
		} catch ( \Throwable $error ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only diagnostics.
				error_log( sprintf( 'OptiKit: data of tab "%1$s" failed: %2$s in %3$s:%4$d', $id, $error->getMessage(), $error->getFile(), $error->getLine() ) );
			}
			return new \WP_Error( 'optikit_tab_failed', __( 'This tab could not be loaded.', 'optikit' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * The tab requested in the URL, or the default tab.
	 *
	 * @return string
	 */
	public function current(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection, validated against the registered tabs.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		return '' !== $tab && $this->has( $tab ) ? $tab : self::DEFAULT_TAB;
	}

	/**
	 * Real URL of a tab (deep link).
	 *
	 * @param string $id Tab id.
	 * @return string
	 */
	public static function url( string $id ): string {
		return add_query_arg(
			array(
				'page' => Dashboard::SLUG,
				'tab'  => $id,
			),
			admin_url( 'admin.php' )
		);
	}
}
