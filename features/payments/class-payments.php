<?php
/**
 * Payment Gateways feature (ADR-0041).
 *
 * @package Optikit
 */

namespace Optikit\Features;

use Optikit\Core\Feature;
use Optikit\Payments\Admin\Screens;
use Optikit\Payments\Gateway_Settings;
use Optikit\Payments\Repository;
use Optikit\Payments\Rest;
use Optikit\Payments\WooCommerce\Integration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boots the payment layer (src/Payments), its REST routes, the redirect
 * page and, when WooCommerce is active, the WooCommerce integration.
 */
final class Payments extends Feature {

	/**
	 * Adds the hooks of the payment layer.
	 *
	 * @return void
	 */
	public function boot(): void {
		$layer = optikit_payments_layer();
		add_action( 'init', array( $layer, 'maybe_render_redirect' ), 20 );
		if ( class_exists( 'WooCommerce' ) ) {
			( new Integration( $layer ) )->register();
		}
		/**
		 * Fires when the payment layer is ready: register consumers here.
		 *
		 * @param \Optikit\Payments\Payments $layer The payment layer.
		 */
		do_action( 'optikit_payments_ready', $layer );
	}

	/**
	 * Screens of the Payment Gateways page.
	 *
	 * @return array<string, array{label: string, capability: string, data: callable}>
	 */
	public function screens(): array {
		$screens = new Screens( optikit_payments_layer() );
		return array(
			'gateways'     => array(
				'label'      => __( 'Gateways', 'optikit' ),
				'capability' => $this->cap( 'manage' ),
				'data'       => array( $screens, 'gateways' ),
			),
			'transactions' => array(
				'label'      => __( 'Transactions', 'optikit' ),
				'capability' => $this->cap( 'view' ),
				'data'       => array( $screens, 'transactions' ),
			),
		);
	}

	/**
	 * Registers the REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		( new Rest( optikit_payments_layer() ) )->register();
	}

	/**
	 * Creates or updates the tables.
	 *
	 * @param int $from Stored schema version.
	 * @return void
	 */
	public function migrate( int $from ): void {
		// Schema 1: payments and log tables (dbDelta is idempotent).
		Repository::install();
	}

	/**
	 * Drops the tables and deletes the gateway settings.
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
		Repository::drop();
		Gateway_Settings::delete();
	}
}
