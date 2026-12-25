<?php
/**
 * Admin notices for modules that were turned off after an error.
 *
 * @package Optikit
 */

namespace Optikit\Admin;

use Optikit\Core\Fail_Safe;
use Optikit\Core\Module;
use Optikit\Core\Plugin;
use Optikit\Core\Registry;
use Optikit\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows one dismissible notice per faulty module to administrators.
 * Dismissal is stored through the REST API (assets/admin/js/notices.js).
 */
final class Notices {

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
	 * Creates the notices service.
	 *
	 * @param Settings $settings Settings service.
	 * @param Registry $registry Module registry.
	 */
	public function __construct( Settings $settings, Registry $registry ) {
		$this->settings = $settings;
		$this->registry = $registry;
	}

	/**
	 * Adds the hooks (admin requests only, and only when there is a fault).
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_notices', array( $this, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Loads the dismiss script when a notice will show.
	 *
	 * @return void
	 */
	public function enqueue(): void {
		if ( ! $this->should_show() ) {
			return;
		}
		self::enqueue_script();
	}

	/**
	 * Registers and enqueues the shared notice-dismiss script.
	 *
	 * @return void
	 */
	public static function enqueue_script(): void {
		wp_enqueue_script(
			'optikit-notices',
			Assets::url( 'assets/admin/js/notices', 'js' ),
			array( 'wp-api-fetch' ),
			OPTIKIT_VERSION,
			true
		);
	}

	/**
	 * Prints the notices.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( Fail_Safe::safe_mode() && current_user_can( Plugin::capability() ) ) {
			printf(
				'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p></div>',
				esc_html__( 'OptiKit safe mode is on.', 'optikit' ),
				esc_html__( 'No OptiKit module runs while OPTIKIT_SAFE_MODE is defined in wp-config.php. Remove it to turn the modules on again.', 'optikit' )
			);
		}
		if ( ! $this->should_show() ) {
			return;
		}
		$this->registry->load_catalogue();
		foreach ( $this->settings->disabled_faults() as $id => $fault ) {
			$meta  = $this->registry->get( $id );
			$name  = null !== $meta ? Module::labels( $meta )['name'] : $id;
			$where = '' !== $fault['file'] ? ' (' . $fault['file'] . ':' . $fault['line'] . ')' : '';
			printf(
				'<div class="notice notice-error is-dismissible" data-optikit-notice="%1$s"><p><strong>%2$s</strong> %3$s</p><p><code>%4$s</code></p></div>',
				esc_attr( 'fault-' . $id ),
				esc_html(
					sprintf(
						/* translators: %s: module name. */
						__( 'OptiKit turned off the "%s" module because it caused an error.', 'optikit' ),
						$name
					)
				),
				esc_html__( 'Your site keeps working; you can turn the module on again from the OptiKit screen.', 'optikit' ),
				esc_html( $fault['message'] . $where )
			);
		}
	}

	/**
	 * Whether the current user should see fault notices.
	 *
	 * @return bool
	 */
	private function should_show(): bool {
		return array() !== $this->settings->disabled_faults() && current_user_can( Plugin::capability() );
	}
}
