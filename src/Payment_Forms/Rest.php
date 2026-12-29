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
 *   GET  payment-forms/token          signed, time-stamped token (no-store)
 *   POST payment-forms/submit/{id}    token + honeypot + rate limit → payment → redirect URL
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
	 * A signed token: "<time>.<hmac>".
	 *
	 * @param int $time Unix time.
	 * @return string
	 */
	public static function make_token( int $time ): string {
		return $time . '.' . substr( hash_hmac( 'sha256', 'optikit-payment-form|' . $time, wp_salt( 'nonce' ) ), 0, 32 );
	}

	/**
	 * Whether a token is genuine and of an acceptable age.
	 *
	 * @param string $token Token.
	 * @param int    $now   Unix time.
	 * @return bool
	 */
	public static function token_ok( string $token, int $now ): bool {
		if ( ! preg_match( '/^(\d{10})\.[a-f0-9]{32}$/', $token, $found ) ) {
			return false;
		}
		$age = $now - (int) $found[1];
		return $age >= self::TOKEN_MIN_AGE && $age <= self::TOKEN_MAX_AGE && hash_equals( self::make_token( (int) $found[1] ), $token );
	}

	/**
	 * GET payment-forms/token.
	 *
	 * @return WP_REST_Response
	 */
	public function token(): WP_REST_Response {
		$response = new WP_REST_Response( array( 'token' => self::make_token( time() ) ) );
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
	 * Counts a payment attempt of an IP address; false when over the limit.
	 *
	 * @return bool
	 */
	private static function rate_ok(): bool {
		/**
		 * Filters how many payments one IP address may start in 10 minutes.
		 *
		 * @param int $limit Default 10.
		 */
		$limit = max( 1, (int) apply_filters( 'optikit_payment_forms_rate_limit', 10 ) );
		$key   = 'optikit_pf_rate_' . md5( self::client_ip() );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return false;
		}
		set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
		return true;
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
		if ( '' !== (string) $request['website'] || ! self::token_ok( (string) $request['token'], time() ) ) {
			// Honeypot filled in, or no genuine token: a bot or a page left open far too long.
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
		if ( ! self::rate_ok() ) {
			return new WP_Error( 'optikit_form_rate', __( 'Too many payment attempts. Please wait a few minutes and try again.', 'optikit' ), array( 'status' => 429 ) );
		}
		$values = $result[0];
		$page   = wp_validate_redirect( esc_url_raw( (string) $request['page'] ), '' );
		$page   = '' === $page ? '' : remove_query_arg( array( 'optikit_receipt', 'optikit_key' ), $page );
		$label  = '' !== $values['name'] ? $form['title'] . ' - ' . $values['name'] : (string) $form['title'];
		$start  = $payments->create(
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
			$start->add_data( array( 'status' => 400 ) );
			return $start;
		}
		$response = new WP_REST_Response( array( 'redirect' => $start['redirect'] ) );
		$response->header( 'Cache-Control', 'no-store, max-age=0' );
		return $response;
	}
}
