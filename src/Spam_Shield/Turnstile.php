<?php
/**
 * Spam Shield: optional Cloudflare Turnstile for suspicious submissions (R143, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Off by default. When the owner turns it on and gives both keys, a
 * submission that would be held (score between the hold and reject
 * thresholds) on a form posted as a normal page (comments, reviews,
 * registration, lost password) gets a page with the Turnstile widget that
 * sends the same form again. Nothing is loaded from or sent to Cloudflare
 * for other visitors, and the visitor's IP address is not sent.
 */
final class Turnstile {

	/**
	 * Cloudflare's verification endpoint.
	 */
	const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify'; // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Cloudflare Turnstile's verification API (a service, not offloaded assets), used only when the owner configures it; disclosed in readme.txt External services.

	/**
	 * Cloudflare's widget script.
	 */
	const SCRIPT_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js'; // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Cloudflare requires its widget to be loaded from its own host (it cannot be bundled); only on the challenge page, only when the owner configures Turnstile; disclosed in readme.txt External services.

	/**
	 * Field the widget adds to the form.
	 */
	const RESPONSE_FIELD = 'cf-turnstile-response';

	/**
	 * Site key.
	 *
	 * @var string
	 */
	private $site_key;

	/**
	 * Secret key.
	 *
	 * @var string
	 */
	private $secret_key;

	/**
	 * Result of this request's verification (null until verified).
	 *
	 * @var string|null
	 */
	private $result = null;

	/**
	 * Creates the helper.
	 *
	 * @param bool   $on         The setting.
	 * @param string $site_key   Site key.
	 * @param string $secret_key Secret key (decrypted, or from the wp-config.php constant).
	 */
	public function __construct( bool $on, string $site_key, string $secret_key ) {
		$this->site_key   = $on ? trim( $site_key ) : '';
		$this->secret_key = $on ? trim( $secret_key ) : '';
	}

	/**
	 * Whether Turnstile is on and configured.
	 *
	 * @return bool
	 */
	public function enabled(): bool {
		return '' !== $this->site_key && '' !== $this->secret_key;
	}

	/**
	 * Whether the current request answers a challenge.
	 *
	 * @return bool
	 */
	public static function answered(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public anti-spam check; the value is verified with Cloudflare.
		return isset( $_POST[ self::RESPONSE_FIELD ] ) && '' !== $_POST[ self::RESPONSE_FIELD ];
	}

	/**
	 * Verifies the answer of this request once: pass, fail, or error (no
	 * answer from Cloudflare; callers fail open to "hold").
	 *
	 * @return string pass | fail | error | none
	 */
	public function verify(): string {
		if ( null !== $this->result ) {
			return $this->result;
		}
		if ( ! $this->enabled() || ! self::answered() ) {
			$this->result = 'none';
			return $this->result;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public anti-spam check; the value is verified with Cloudflare.
		$token    = isset( $_POST[ self::RESPONSE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::RESPONSE_FIELD ] ) ) : '';
		$response = wp_remote_post(
			self::VERIFY_URL,
			array(
				'timeout' => 8,
				'body'    => array(
					'secret'   => $this->secret_key,
					'response' => substr( $token, 0, 2048 ),
				),
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			$this->result = 'error';
			return $this->result;
		}
		$body         = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$this->result = is_array( $body ) && ! empty( $body['success'] ) ? 'pass' : 'fail';
		return $this->result;
	}

	/**
	 * Sends the challenge page and stops: the Turnstile widget and the
	 * posted fields again as hidden inputs, sent back to the same address.
	 * Never cached.
	 *
	 * @return void
	 */
	public function challenge(): void {
		nocache_headers();
		$fields = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The visitor's own submission is sent back unchanged; every value is escaped.
		foreach ( self::flatten( wp_unslash( $_POST ) ) as $name => $value ) {
			if ( self::RESPONSE_FIELD === $name ) {
				continue;
			}
			$fields .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		$html  = '<h1>' . esc_html__( 'One more step', 'optikit' ) . '</h1>';
		$html .= '<p>' . esc_html__( 'Please confirm that you are a person to send your submission.', 'optikit' ) . '</p>';
		$html .= '<form method="post">' . $fields;
		$html .= '<div class="cf-turnstile" data-sitekey="' . esc_attr( $this->site_key ) . '" data-language="' . esc_attr( strtolower( str_replace( '_', '-', get_locale() ) ) ) . '"></div>';
		$html .= '<p><button type="submit" class="button button-primary">' . esc_html__( 'Send', 'optikit' ) . '</button></p></form>';
		$html .= wp_get_script_tag(
			array(
				'src'   => self::SCRIPT_URL,
				'async' => true,
				'defer' => true,
			)
		);
		wp_die( $html, esc_html__( 'One more step', 'optikit' ), array( 'response' => 200 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
	}

	/**
	 * Flattens posted data to field names and string values (`a[b][]`).
	 *
	 * @param mixed  $data   Data.
	 * @param string $prefix Name prefix.
	 * @return array<string, string>
	 */
	public static function flatten( $data, string $prefix = '' ): array {
		$out = array();
		if ( ! is_array( $data ) ) {
			return $out;
		}
		foreach ( $data as $key => $value ) {
			$name = '' === $prefix ? (string) $key : $prefix . '[' . $key . ']';
			if ( is_array( $value ) ) {
				$out += self::flatten( $value, $name );
			} elseif ( is_scalar( $value ) ) {
				$out[ $name ] = (string) $value;
			}
		}
		return $out;
	}
}
