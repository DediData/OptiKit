<?php
/**
 * Payment Forms feature (ADR-0047).
 *
 * @package Optikit
 */

namespace Optikit\Features;

use Optikit\Core\Feature;
use Optikit\Payment_Forms\Admin;
use Optikit\Payment_Forms\Consumer;
use Optikit\Payment_Forms\Forms;
use Optikit\Payment_Forms\Front;
use Optikit\Payment_Forms\Rest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boots the forms: consumer of the payment layer, shortcode, block, REST.
 */
final class Payment_Forms extends Feature {

	/**
	 * Registers the consumer whenever Payment Gateways is enabled, so a form
	 * payment in flight is recorded even where either Feature is not
	 * available any more (ADR-0052).
	 *
	 * @return void
	 */
	public function boot_always(): void {
		if ( optikit()->features()->is_active( 'payments' ) ) {
			Consumer::register( optikit_payments_layer() );
		}
	}

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		$front = new Front();
		add_action( 'init', array( $front, 'register' ) );
		add_action( 'template_redirect', array( $front, 'no_cache_receipt' ) );
	}

	/**
	 * Screens of the Payment Forms page.
	 *
	 * @return array<string, array{label: string, capability: string, data: callable}>
	 */
	public function screens(): array {
		return array(
			'forms' => array(
				'label'      => __( 'Forms', 'optikit' ),
				'capability' => $this->cap( 'manage' ),
				'data'       => array( Admin::class, 'forms' ),
			),
			'edit'  => array(
				'label'      => __( 'Add or edit a form', 'optikit' ),
				'capability' => $this->cap( 'manage' ),
				'data'       => array( Admin::class, 'edit' ),
			),
		);
	}

	/**
	 * Registers the REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		( new Rest() )->register();
	}

	/**
	 * Creates or updates the table.
	 *
	 * @param int $from Stored schema version.
	 * @return void
	 */
	public function migrate( int $from ): void {
		Forms::install();
	}

	/**
	 * Drops the table and deletes the options.
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
		Forms::drop();
	}
}
