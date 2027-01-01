<?php
/**
 * Spam Shield: other active anti-spam plugins (R145, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds other anti-spam / CAPTCHA plugins that are active, so the owner can
 * decide to keep only one layer (less overhead, no double checks, no two
 * CAPTCHAs on one form). Informational only (WordPress.org guideline 11):
 * shown on the Spam Shield card on the OptiKit Modules screen and, while the
 * module is on, as one notice on the Dashboard and Plugins screens that each
 * administrator can dismiss for good. Never deactivates anything.
 */
final class Overlap {

	/**
	 * User meta of a dismissed notice.
	 */
	const DISMISSED_META = 'optikit_dismissed_spam_overlap';

	/**
	 * Notice id (REST dismiss route).
	 */
	const NOTICE = 'spam-shield-overlap';

	/**
	 * Known plugins: folder slug (or `folder/file.php` basename) => name.
	 */
	const PLUGINS = array(
		'akismet'                              => 'Akismet',
		'antispam-bee'                         => 'Antispam Bee',
		'cleantalk-spam-protect'               => 'CleanTalk Anti-Spam',
		'honeypot'                             => 'WP Armour – Honeypot Anti Spam',
		'contact-form-7-honeypot'              => 'Honeypot for Contact Form 7',
		'anti-spam'                            => 'Titan Anti-spam & Security',
		'hcaptcha-for-forms-and-more'          => 'hCaptcha for WordPress',
		'advanced-nocaptcha-recaptcha'         => 'CAPTCHA 4WP',
		'google-captcha'                       => 'reCaptcha by BestWebSoft',
		'login-recaptcha'                      => 'Login No Captcha reCAPTCHA',
		'invisible-recaptcha'                  => 'Invisible reCaptcha',
		'recaptcha-woo'                        => 'reCAPTCHA for WooCommerce',
		'simple-cloudflare-turnstile'          => 'Simple Cloudflare Turnstile',
		'wp-cloudflare-turnstile'              => 'Cloudflare Turnstile',
		'wordfence-login-security'             => 'Wordfence Login Security',
		'stop-spammer-registrations-plugin'    => 'Stop Spammers',
		'zero-spam'                            => 'Zero Spam for WordPress',
		'forms-ajax-captcha'                   => 'Forms Ajax Captcha',
		'really-simple-captcha'                => 'Really Simple CAPTCHA',
		'captcha-code-authentication'          => 'Captcha Code',
		'wpforms-recaptcha'                    => 'WPForms reCAPTCHA',
		'no-captcha-recaptcha-for-woocommerce' => 'No CAPTCHA reCAPTCHA for WooCommerce',
		'limit-login-attempts-reloaded'        => 'Limit Login Attempts Reloaded',
		'wp-limit-login-attempts'              => 'WP Limit Login Attempts',
	);

	/**
	 * Names of the active overlapping plugins (slug => name), also
	 * network-activated ones.
	 *
	 * @param array<int, string>|null $active Active plugin basenames (null: read from the site).
	 * @return array<string, string>
	 */
	public static function active( ?array $active = null ): array {
		if ( null === $active ) {
			$active = (array) get_option( 'active_plugins', array() );
			if ( is_multisite() ) {
				$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
			}
		}
		/**
		 * Filters the anti-spam plugins Spam Shield mentions when they are active.
		 *
		 * @param array<string, string> $plugins Folder slug or plugin basename => name.
		 */
		$known = (array) apply_filters( 'optikit_spam_shield_overlapping_plugins', self::PLUGINS );
		$found = array();
		foreach ( $active as $basename ) {
			$basename = (string) $basename;
			$slug     = false === strpos( $basename, '/' ) ? preg_replace( '/\.php$/', '', $basename ) : dirname( $basename );
			foreach ( array( $basename, (string) $slug ) as $key ) {
				if ( isset( $known[ $key ] ) ) {
					$found[ (string) $slug ] = (string) $known[ $key ];
					break;
				}
			}
		}
		return $found;
	}

	/**
	 * The message: how many, which, the advantages, the suggestion.
	 *
	 * @param array<string, string> $found Active overlapping plugins.
	 * @return string Plain text ('' when none).
	 */
	public static function message( array $found ): string {
		if ( array() === $found ) {
			return '';
		}
		$count = count( $found );
		return sprintf(
			/* translators: 1: number of plugins, 2: comma-separated plugin names. */
			_n( '%1$d other anti-spam plugin is active: %2$s.', '%1$d other anti-spam plugins are active: %2$s.', $count, 'optikit' ),
			$count,
			implode( wp_get_list_item_separator(), array_values( $found ) )
		) . ' ' . __( 'Spam Shield needs no CAPTCHA, uses no external service (better privacy), works with page caching, also protects the WooCommerce checkout and stays lightweight. Consider using Spam Shield alone to avoid double checks, conflicts and extra load.', 'optikit' );
	}

	/**
	 * Whether the current user dismissed the notice.
	 *
	 * @return bool
	 */
	public static function dismissed(): bool {
		return (bool) get_user_meta( get_current_user_id(), self::DISMISSED_META, true );
	}

	/**
	 * Remembers the dismissal for the current user.
	 *
	 * @return void
	 */
	public static function dismiss(): void {
		update_user_meta( get_current_user_id(), self::DISMISSED_META, 1 );
	}

	/**
	 * Adds the notice (admin requests, module on).
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'admin_notices', array( self::class, 'notice' ) );
	}

	/**
	 * Whether the notice shows on this screen for this user: administrators
	 * only, Dashboard and Plugins screens only, not dismissed, something found.
	 *
	 * @return bool
	 */
	public static function should_show(): bool {
		if ( ! current_user_can( 'activate_plugins' ) || self::dismissed() ) {
			return false;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'dashboard-network', 'plugins-network' ), true ) ) {
			return false;
		}
		return array() !== self::active();
	}

	/**
	 * Prints the dismissible notice.
	 *
	 * @return void
	 */
	public static function notice(): void {
		if ( ! self::should_show() ) {
			return;
		}
		\Optikit\Admin\Notices::enqueue_script();
		$screen = get_current_screen();
		$link   = null !== $screen && 'plugins' === $screen->id ? '' : ' <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">' . esc_html__( 'Review plugins', 'optikit' ) . '</a>';
		printf(
			'<div class="notice notice-info is-dismissible" data-optikit-notice="%1$s"><p><strong>%2$s</strong> %3$s%4$s</p></div>',
			esc_attr( self::NOTICE ),
			esc_html__( 'OptiKit Spam Shield:', 'optikit' ),
			esc_html( self::message( self::active() ) ),
			$link // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
		);
	}
}
