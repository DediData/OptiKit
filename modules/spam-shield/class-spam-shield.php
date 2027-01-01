<?php
/**
 * Spam Shield module: layered anti-spam without external services (ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\Spam_Shield\Cli;
use Optikit\Spam_Shield\Forms;
use Optikit\Spam_Shield\Guard;
use Optikit\Spam_Shield\Overlap;
use Optikit\Spam_Shield\Rest;
use Optikit\Spam_Shield\Store;
use Optikit\Spam_Shield\Turnstile;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires the pieces in `src/Spam_Shield/`: the challenge endpoint, the
 * protected forms, the daily cleanup and the WP-CLI commands. Adds hooks
 * only; nothing runs on pages without a protected form.
 */
final class Spam_Shield extends Module {

	/**
	 * Daily cleanup event.
	 */
	const CRON_HOOK = 'optikit_spam_shield_cleanup';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( defined( 'OPTIKIT_SPAM_SHIELD_DISABLE' ) && OPTIKIT_SPAM_SHIELD_DISABLE ) {
			// Escape hatch (readme FAQ): the module stays on but does nothing.
			return;
		}
		Store::maybe_install();
		$guard = new Guard( $this->settings );
		$rest  = new Rest( $guard );
		add_action( 'rest_api_init', array( $rest, 'register' ) );
		$secret = defined( 'OPTIKIT_SPAM_SHIELD_TURNSTILE_SECRET' ) ? (string) OPTIKIT_SPAM_SHIELD_TURNSTILE_SECRET : $this->secret( 'turnstile_secret_key' );
		$forms  = new Forms( $guard, new Turnstile( true === $this->setting( 'turnstile' ), (string) $this->setting( 'turnstile_site_key' ), $secret ), plugin_dir_url( __FILE__ ) );
		$forms->register();
		add_action( self::CRON_HOOK, array( Store::class, 'cleanup' ) );
		add_action( 'init', array( $this, 'schedule' ) );
		add_action( 'admin_init', array( $this, 'privacy_policy' ) );
		if ( is_admin() ) {
			// Other anti-spam plugins (R145): one dismissible notice on the Dashboard and Plugins screens.
			Overlap::register();
		}
		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( '\WP_CLI' ) ) {
			\WP_CLI::add_command( 'optikit spam-shield', Cli::class );
		}
	}

	/**
	 * Schedules the daily cleanup of expired counters.
	 *
	 * @return void
	 */
	public function schedule(): void {
		if ( false === wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Suggested privacy policy text.
	 *
	 * @return void
	 */
	public function privacy_policy(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'OptiKit Spam Shield', 'optikit' ),
			wp_kses_post( wpautop( __( 'To protect our forms from spam and abuse, a short-lived counter is kept for each visitor IP address, stored only as a salted one-way hash, never as the address itself, and deleted automatically within hours (at most a day). No cookies are set and no data is sent to third parties. If suspicious submissions are asked to pass a Cloudflare Turnstile challenge, the visitor\'s browser connects to Cloudflare for that challenge only.', 'optikit' ) ) )
		);
	}

	/**
	 * Turning the module on: create the counter table.
	 *
	 * @return void
	 */
	public function on_enable(): void {
		Store::install();
	}

	/**
	 * Turning the module off: stop the cleanup event (the counters stay and
	 * expire; they are deleted on uninstall).
	 *
	 * @return void
	 */
	public function on_disable(): void {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Newer module version: bring the table up to date.
	 *
	 * @param string $from Stored module version.
	 * @return void
	 */
	public function migrate( string $from ): void {
		Store::install();
	}

	/**
	 * Plugin deleted and data not kept: table, option and event.
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
		Store::drop();
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}
}
