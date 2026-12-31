<?php
/**
 * Payment Gateways feature (ADR-0041).
 *
 * @package Optikit
 */

namespace Optikit\Features;

use Optikit\Core\Feature;
use Optikit\Payment_Forms\Privacy;
use Optikit\Payments\Admin\Screens;
use Optikit\Payments\Gateway_Settings;
use Optikit\Payments\Options;
use Optikit\Payments\Payments as Layer;
use Optikit\Payments\Repository;
use Optikit\Payments\Rest;
use Optikit\Payments\WooCommerce\Integration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boots the payment layer (src/Payments), its REST routes, the redirect
 * page and, when WooCommerce is active, the WooCommerce integration.
 *
 * What a payment in flight needs (the callback route, the redirect page,
 * the consumers that record results, the background re-check) runs whenever
 * the Feature is enabled, whatever the scope (boot_always, ADR-0052); the
 * checkout methods and admin routes only where the Feature is available.
 */
final class Payments extends Feature {

	/**
	 * Hooks for payments in flight, privacy tools and maintenance.
	 *
	 * @return void
	 */
	public function boot_always(): void {
		$layer = optikit_payments_layer();
		add_action( 'init', array( $layer, 'maybe_render_redirect' ), 20 );
		if ( class_exists( 'WooCommerce' ) ) {
			( new Integration( $layer ) )->register_consumer();
		}
		add_action(
			Layer::RECHECK_HOOK,
			static function () use ( $layer ): void {
				$layer->recheck();
			}
		);
		add_action( Layer::MAINTENANCE_HOOK, array( $layer, 'maintenance' ) );
		add_action( 'admin_init', array( self::class, 'schedule_maintenance' ) );
		add_action( 'admin_notices', array( $this, 'test_mode_notice' ) );
		add_action( 'admin_notices', array( $this, 'unreadable_secrets_notice' ) );
		Privacy::register( $layer );
	}

	/**
	 * Adds the checkout methods and fires optikit_payments_ready.
	 *
	 * @return void
	 */
	public function boot(): void {
		$layer = optikit_payments_layer();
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
	 * Daily maintenance event (deleting old unpaid payments, payer data retention).
	 *
	 * @return void
	 */
	public static function schedule_maintenance(): void {
		if ( false === wp_next_scheduled( Layer::MAINTENANCE_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', Layer::MAINTENANCE_HOOK );
		}
	}

	/**
	 * Admin notice while a gateway is in test mode (H2, ADR-0052): payments
	 * made now are not real money.
	 *
	 * @return void
	 */
	public function test_mode_notice(): void {
		if ( ! current_user_can( $this->cap( 'view' ) ) ) {
			return;
		}
		$names = array();
		$layer = optikit_payments_layer();
		foreach ( $layer->enabled_gateways() as $gateway ) {
			if ( $gateway->is_test( Gateway_Settings::get( $gateway ) ) ) {
				$names[] = $gateway->label();
			}
		}
		if ( array() === $names ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__( 'OptiKit Payment Gateways:', 'optikit' ),
			esc_html(
				Options::test_for_everyone()
					/* translators: %s: gateway names, e.g. Zarinpal, Zibal. */
					? sprintf( __( 'test mode is on for %s and these gateways are shown to every visitor. Payments made now are not real money; WooCommerce orders paid this way are put on hold and marked as test payments.', 'optikit' ), implode( ', ', $names ) )
					/* translators: %s: gateway names, e.g. Zarinpal, Zibal. */
					: sprintf( __( 'test mode is on for %s. Only administrators and shop managers see these gateways at checkout and on payment forms; customers do not. Test payments are not real money.', 'optikit' ), implode( ', ', $names ) )
			),
			esc_url( $this->url( 'gateways' ) ),
			esc_html__( 'Gateway settings', 'optikit' )
		);
	}

	/**
	 * Admin notice when a saved secret can no longer be decrypted (the site's
	 * security keys changed, ADR-0054): the gateway is off at checkout until
	 * the secret is typed again.
	 *
	 * @return void
	 */
	public function unreadable_secrets_notice(): void {
		if ( ! current_user_can( $this->cap( 'manage' ) ) ) {
			return;
		}
		$names = array();
		foreach ( optikit_payments_layer()->gateways() as $gateway ) {
			if ( Gateway_Settings::get( $gateway )['enabled'] && array() !== Gateway_Settings::unreadable( $gateway ) ) {
				$names[] = $gateway->label();
			}
		}
		if ( array() === $names ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__( 'OptiKit Payment Gateways:', 'optikit' ),
			/* translators: %s: gateway names, e.g. Bank Mellat, Zibal. */
			esc_html( sprintf( __( 'the saved password or merchant code of %s can no longer be read, because the site\'s security keys (wp-config.php salts) changed. These gateways are not offered until you type the value again.', 'optikit' ), implode( ', ', $names ) ) ),
			esc_url( $this->url( 'gateways' ) ),
			esc_html__( 'Gateway settings', 'optikit' )
		);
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
	 * Registers the admin REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		( new Rest( optikit_payments_layer() ) )->register();
	}

	/**
	 * Registers the public callback route (whenever the Feature is enabled).
	 *
	 * @return void
	 */
	public function register_always_routes(): void {
		( new Rest( optikit_payments_layer() ) )->register_public();
	}

	/**
	 * Creates or updates the tables.
	 *
	 * @param int $from Stored schema version.
	 * @return void
	 */
	public function migrate( int $from ): void {
		// Schema 1: payments and log tables; schema 2: receipts table (dbDelta is idempotent).
		Repository::install();
		if ( $from < 2 ) {
			// Receipts of payments paid before 1.15.0 (ADR-0052).
			( new Repository() )->backfill_receipts();
		}
		if ( $from < 3 ) {
			// Schema 3: gateway secrets encrypted at rest (ADR-0054). A value is only replaced by
			// a ciphertext that reads back to it; values that cannot be encrypted stay as they are.
			Gateway_Settings::encrypt_stored( array_values( optikit_payments_layer()->gateways() ) );
		}
	}

	/**
	 * Stops the background events (data is kept).
	 *
	 * @return void
	 */
	public function on_disable(): void {
		wp_clear_scheduled_hook( Layer::RECHECK_HOOK );
		wp_clear_scheduled_hook( Layer::MAINTENANCE_HOOK );
	}

	/**
	 * Drops the tables, deletes the gateway settings and the events.
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
		$this->on_disable();
		Repository::drop();
		Gateway_Settings::delete();
		Options::delete();
	}
}
