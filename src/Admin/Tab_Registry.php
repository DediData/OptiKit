<?php
/**
 * The tabs of the OptiKit screen (ADR-0007).
 *
 * @package Optikit
 */

namespace Optikit\Admin;

use Optikit\Admin\Tabs\About_Tab;
use Optikit\Admin\Tabs\Modules_Tab;
use Optikit\Admin\Tabs\Pro_Tab;
use Optikit\Admin\Tabs\Settings_Tab;
use Optikit\Core\Registry;
use Optikit\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Knows every tab: label, script URL and data callback.
 *
 * Add-ons add a tab with the `optikit_admin_tabs` filter:
 * `$tabs['license'] = array( 'label' => '…', 'script' => 'https://…/license.min.js', 'data' => callable );`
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
	 * @var array<string, array{label: string, script: string, data: callable}>|null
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
	 * @return array<string, array{label: string, script: string, data: callable}>
	 */
	public function all(): array {
		if ( null !== $this->tabs ) {
			return $this->tabs;
		}
		$tabs = array();
		foreach ( array( Modules_Tab::class, Settings_Tab::class, Pro_Tab::class, About_Tab::class ) as $class ) {
			$tab                = new $class( $this->settings, $this->registry );
			$tabs[ $tab->id() ] = array(
				'label'  => $tab->label(),
				'script' => Assets::url( 'assets/admin/js/tabs/' . $tab->id(), 'js' ),
				'data'   => array( $tab, 'data' ),
			);
		}
		/**
		 * Filters the tabs of the OptiKit screen.
		 *
		 * @param array<mixed> $tabs Tab id => array( label, script URL, data callable ). Invalid entries are dropped.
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
			$this->tabs[ $id ] = array(
				'label'  => (string) $tab['label'],
				'script' => $script,
				'data'   => $tab['data'],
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
	 */
	public function data( string $id ): ?array {
		$tabs = $this->all();
		if ( ! isset( $tabs[ $id ] ) ) {
			return null;
		}
		return (array) call_user_func( $tabs[ $id ]['data'] );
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
