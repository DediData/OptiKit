<?php
/**
 * REST routes of Payment Forms (optikit/v1/payment-forms/…).
 *
 * @package Optikit
 */

namespace Optikit\Payment_Forms;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin (capability optikit_payment_forms_manage):
 *   GET|POST payment-forms/forms, GET|POST|DELETE payment-forms/forms/{id}.
 * Public (visitors, page-cache friendly: nothing user-specific is baked into the page):
 *   GET  payment-forms/token?form=ID  signed, time-stamped token for one form (no-store)
 *   POST payment-forms/submit/{id}    token (single use) + honeypot + rate limits + optional
 *                                     check (filter optikit_payment_forms_verify_submission) → payment → redirect URL
 */
final class Rest {

	/**
	 * Youngest token accepted (seconds): a human needs longer to fill in the form.
	 */
	const TOKEN_MIN_AGE = 2;

	/**
	 * Oldest token accepted (seconds).
	 */
	const TOKEN_MAX_AGE = 43200;

	/**
	 * Registers the routes.
	 *
	 * @return void
	 */
	public function register(): void {
		$ns = 'optikit/v1';
		register_rest_route(
			$ns,
			'/payment-forms/forms',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_forms' ),
					'permission_callback' => array( self::class, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_form' ),
					'permission_callback' => array( self::class, 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/payment-forms/forms/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_form' ),
					'permission_callback' => array( self::class, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'save_form' ),
					'permission_callback' => array( self::class, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_form' ),
					'permission_callback' => array( self::class, 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/payment-forms/token',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'token' ),
				// Public by design: visitors (logged out) pay through the form.
				'permission_callback' => '__return_true',
				'args'                => array(
					'form' => array(
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/payment-forms/submit/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'submit' ),
				// Public by design; protected by the signed token, the honeypot and the rate limit.
				'permission_callback' => '__return_true',
				'args'                => array(
					'token'   => array(
						'type'      => 'string',
						'maxLength' => 80,
					),
					'amount'  => array(
						'type'      => 'string',
						'maxLength' => 40,
					),
					'name'    => array(
						'type'      => 'string',
						'maxLength' => 200,
					),
					'mobile'  => array(
						'type'      => 'string',
						'maxLength' => 40,
					),
					'email'   => array(
						'type'      => 'string',
						'maxLength' => 200,
					),
					'note'    => array(
						'type'      => 'string',
						'maxLength' => 1000,
					),
					'gateway' => array(
						'type'    => 'string',
						'pattern' => '^[a-z0-9_]{0,30}$',
					),
					'website' => array(
						'type'      => 'string',
						'maxLength' => 200,
					),
					'page'    => array(
						'type'      => 'string',
						'maxLength' => 2000,
					),
				),
			)
		);
	}

	/**
	 * Permission: manage forms.
	 *
	 * @return bool
	 */
	public static function can_manage(): bool {
		return current_user_can( 'optikit_payment_forms_manage' );
	}

	/**
	 * GET payment-forms/forms.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function list_forms(): array {
		return Admin::rows();
	}

	/**
	 * GET payment-forms/forms/{id}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_form( WP_REST_Request $request ) {
		$form = Forms::find( (int) $request['id'] );
		if ( null === $form ) {
			return new WP_Error( 'optikit_form_not_found', __( 'Form not found.', 'optikit' ), array( 'status' => 404 ) );
		}
		return Admin::form_data( $form );
	}

	/**
	 * POST payment-forms/forms(/{id}).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function save_form( WP_REST_Request $request ) {
		$id = isset( $request['id'] ) ? (int) $request['id'] : 0;
		if ( $id > 0 && null === Forms::find( $id ) ) {
			return new WP_Error( 'optikit_form_not_found', __( 'Form not found.', 'optikit' ), array( 'status' => 404 ) );
		}
		$raw    = $request->get_json_params();
		$result = Forms::sanitize( is_array( $raw ) ? $raw : array(), array_keys( Admin::gateway_labels( false ) ) );
		if ( array() !== $result[1] ) {
			return new WP_Error(
				'optikit_form_invalid',
				__( 'Please correct the highlighted fields.', 'optikit' ),
				array(
					'status' => 400,
					'fields' => $result[1],
				)
			);
		}
		$saved = Forms::save( $id, $result[0] );
		$form  = null === $saved ? null : Forms::find( $saved );
		if ( null === $form ) {
			return new WP_Error( 'optikit_save_failed', __( 'Could not save. Please try again.', 'optikit' ), array( 'status' => 500 ) );
		}
		return Admin::form_data( $form );
	}

	/**
	 * DELETE payment-forms/forms/{id}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function delete_form( WP_REST_Request $request ) {
		if ( ! Forms::delete( (int) $request['id'] ) ) {
			return new WP_Error( 'optikit_form_not_found', __( 'Form not found.', 'optikit' ), array( 'status' => 404 ) );
		}
		return array( 'deleted' => true );
	}

	/**
	 * A signed token for one form: "<time>.<form>.<nonce>.<hmac>" (M4, ADR-0052).
	 * The random nonce makes each token single use (see used()).
	 *
	 * @param int    $time  Unix time.
	 * @param int    $form  Form id.
	 * @param string $nonce 16 hex characters ('' for a new random one).
	 * @return string
	 */
	public static function make_token( int $time, int $form, string $nonce = '' ): string {
		$nonce = '' === $nonce ? bin2hex( random_bytes( 8 ) ) : $nonce;
		return $time . '.' . $form . '.' . $nonce . '.' . substr( hash_hmac( 'sha256', 'optikit-payment-form|' . $time . '|' . $form . '|' . $nonce, wp_salt( 'nonce' ) ), 0, 32 );
	}

	/**
	 * The parts of a genuine token of an acceptable age for this form.
	 *
	 * @param string $token Token.
	 * @param int    $now   Unix time.
	 * @param int    $form  Form id the token must be for.
	 * @return string|null The token's nonce, or null when the token is not valid.
	 */
	public static function token_nonce( string $token, int $now, int $form ): ?string {
		if ( ! preg_match( '/^(\d{10})\.(\d{1,10})\.([a-f0-9]{16})\.[a-f0-9]{32}$/', $token, $found ) || (int) $found[2] !== $form ) {
			return null;
		}
		$age = $now - (int) $found[1];
		if ( $age < self::TOKEN_MIN_AGE || $age > self::TOKEN_MAX_AGE || ! hash_equals( self::make_token( (int) $found[1], $form, $found[3] ), $token ) ) {
			return null;
		}
		return $found[3];
	}

	/**
	 * Whether a token is genuine, of an acceptable age and for this form.
	 *
	 * @param string $token Token.
	 * @param int    $now   Unix time.
	 * @param int    $form  Form id.
	 * @return bool
	 */
	public static function token_ok( string $token, int $now, int $form ): bool {
		return null !== self::token_nonce( $token, $now, $form );
	}

	/**
	 * Transient that marks a token as used.
	 *
	 * @param string $nonce Token nonce.
	 * @return string
	 */
	private static function used_key( string $nonce ): string {
		return 'optikit_pf_used_' . $nonce;
	}

	/**
	 * GET payment-forms/token.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function token( WP_REST_Request $request ): WP_REST_Response {
		$response = new WP_REST_Response( array( 'token' => self::make_token( time(), max( 0, (int) $request['form'] ) ) ) );
		$response->header( 'Cache-Control', 'no-store, max-age=0' );
		return $response;
	}

	/**
	 * The visitor's IP address for the rate limit (REMOTE_ADDR only: forwarded
	 * headers can be forged; sites behind a proxy use the filter).
	 *
	 * @return string
	 */
	private static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		/**
		 * Filters the visitor IP used by the payment form rate limit.
		 *
		 * @param string $ip REMOTE_ADDR.
		 */
		return (string) apply_filters( 'optikit_payment_forms_client_ip', $ip );
	}

	/**
	 * The rate-limit key of an IP address: IPv4 as is, IPv6 by its /64
	 * network (one subscriber usually holds a whole /64, ADR-0052).
	 *
	 * @param string $ip IP address.
	 * @return string
	 */
	public static function rate_subject( string $ip ): string {
		if ( false !== strpos( $ip, ':' ) ) {
			$packed = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input only returns false.
			if ( is_string( $packed ) && 16 === strlen( $packed ) ) {
				return bin2hex( substr( $packed, 0, 8 ) ) . '::/64';
			}
		}
		return $ip;
	}

	/**
	 * Counts one attempt in a window; false when the limit was already reached.
	 *
	 * @param string $key    Transient name.
	 * @param int    $limit  Most attempts in the window.
	 * @param int    $window Window in seconds.
	 * @return bool
	 */
	private static function count_attempt( string $key, int $limit, int $window ): bool {
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return false;
		}
		set_transient( $key, $count + 1, $window );
		return true;
	}

	/**
	 * Counts a payment attempt of an IP address (or IPv6 /64) and of the
	 * form; false when over either limit.
	 *
	 * @param int $form Form id.
	 * @return bool
	 */
	private static function rate_ok( int $form ): bool {
		/**
		 * Filters how many payments one IP address (IPv6: one /64 network) may start in 10 minutes.
		 *
		 * @param int $limit Default 10.
		 */
		$limit = max( 1, (int) apply_filters( 'optikit_payment_forms_rate_limit', 10 ) );
		/**
		 * Filters how many payments one form may start per minute, from all visitors together.
		 *
		 * @param int $limit Default 30.
		 * @param int $form  Form id.
		 */
		$form_limit = max( 1, (int) apply_filters( 'optikit_payment_forms_form_rate_limit', 30, $form ) );
		if ( (int) get_transient( 'optikit_pf_form_rate_' . $form ) >= $form_limit ) {
			return false;
		}
		if ( ! self::count_attempt( 'optikit_pf_rate_' . md5( self::rate_subject( self::client_ip() ) ), $limit, 10 * MINUTE_IN_SECONDS ) ) {
			return false;
		}
		return self::count_attempt( 'optikit_pf_form_rate_' . $form, $form_limit, MINUTE_IN_SECONDS );
	}

	/**
	 * POST payment-forms/submit/{id}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function submit( WP_REST_Request $request ) {
		$form = Forms::find( (int) $request['id'] );
		if ( null === $form || empty( $form['active'] ) ) {
			return new WP_Error( 'optikit_form_not_found', __( 'This form is not available.', 'optikit' ), array( 'status' => 404 ) );
		}
		$nonce = self::token_nonce( (string) $request['token'], time(), (int) $form['id'] );
		if ( '' !== (string) $request['website'] || null === $nonce || false !== get_transient( self::used_key( $nonce ) ) ) {
			// Honeypot filled in, no genuine token for this form, or a token already used: a bot, a replay or a page left open far too long.
			return new WP_Error( 'optikit_form_token', __( 'The form could not be sent. Please reload the page and try again.', 'optikit' ), array( 'status' => 400 ) );
		}
		$payments = optikit_payments();
		$offered  = Forms::offered_gateways( $form, Admin::gateway_labels( true ) );
		if ( null === $payments || array() === $offered ) {
			return new WP_Error( 'optikit_form_unavailable', __( 'Online payment is not available at the moment.', 'optikit' ), array( 'status' => 503 ) );
		}
		$result = Forms::validate_submission( $form, $request->get_params(), $offered );
		if ( array() !== $result[1] ) {
			return new WP_Error(
				'optikit_form_invalid',
				__( 'Please correct the highlighted fields.', 'optikit' ),
				array(
					'status' => 400,
					'fields' => $result[1],
				)
			);
		}
		/**
		 * Filters whether a payment form submission may start a payment: a CAPTCHA plugin
		 * (Turnstile, hCaptcha…) checks its own field here and returns a WP_Error to refuse.
		 *
		 * @param bool|\WP_Error       $verdict True to accept.
		 * @param array<string, mixed> $form    The form.
		 * @param WP_REST_Request      $request The submission.
		 */
		$verdict = apply_filters( 'optikit_payment_forms_verify_submission', true, $form, $request );
		if ( is_wp_error( $verdict ) ) {
			$verdict->add_data( array( 'status' => 400 ) );
			return $verdict;
		}
		if ( true !== $verdict ) {
			return new WP_Error( 'optikit_form_token', __( 'The form could not be sent. Please reload the page and try again.', 'optikit' ), array( 'status' => 400 ) );
		}
		if ( ! self::rate_ok( (int) $form['id'] ) ) {
			return new WP_Error( 'optikit_form_rate', __( 'Too many payment attempts. Please wait a few minutes and try again.', 'optikit' ), array( 'status' => 429 ) );
		}
		$values = $result[0];
		$page   = wp_validate_redirect( esc_url_raw( (string) $request['page'] ), '' );
		$page   = '' === $page ? '' : remove_query_arg( array( 'optikit_receipt', 'optikit_key' ), $page );
		/**
		 * Filters whether the payer's name is added to the payment description sent to the gateway
		 * (it shows in the gateway's panel). Off by default: the gateway gets the form title only (M5, ADR-0052).
		 *
		 * @param bool                 $with_name Default false.
		 * @param array<string, mixed> $form      The form.
		 */
		$with_name = (bool) apply_filters( 'optikit_payment_forms_description_with_name', false, $form );
		$label     = $with_name && '' !== $values['name'] ? $form['title'] . ' - ' . $values['name'] : (string) $form['title'];
		$start     = $payments->create(
			array(
				'gateway'      => $values['gateway'],
				'consumer'     => Consumer::ID,
				'consumer_ref' => (string) $form['id'],
				'amount'       => $values['amount'],
				'currency'     => $form['currency'],
				'description'  => $label,
				'mobile'       => $values['mobile'],
				'email'        => $values['email'],
				'meta'         => array(
					'payment_form' => array(
						'title'  => (string) $form['title'],
						'name'   => $values['name'],
						'mobile' => $values['mobile'],
						'email'  => $values['email'],
						'note'   => $values['note'],
						'page'   => $page,
					),
				),
			)
		);
		if ( is_wp_error( $start ) ) {
			// The gateway's own code stays in the payment log, not in the public answer.
			$start->add_data( array( 'status' => 400 ) );
			return $start;
		}
		// Single use: the token cannot start a second payment (M4, ADR-0052).
		set_transient( self::used_key( $nonce ), 1, self::TOKEN_MAX_AGE );
		$response = new WP_REST_Response( array( 'redirect' => $start['redirect'] ) );
		$response->header( 'Cache-Control', 'no-store, max-age=0' );
		return $response;
	}
}
