<?php
/**
 * REST routes of the Payment Gateways feature (optikit/v1/payments/…).
 *
 * @package Optikit
 */

namespace Optikit\Payments;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Routes:
 * - GET|POST optikit/v1/payments/callback/{payment}/{key}   PUBLIC: the payer's return from the gateway (302)
 * - GET      optikit/v1/payments/gateways                    optikit_payments_manage
 * - POST     optikit/v1/payments/gateways/{id}               optikit_payments_manage: enabled, title, description, settings, clear
 * - GET      optikit/v1/payments/transactions                optikit_payments_view: page, per_page, status, gateway, search
 * - GET      optikit/v1/payments/transactions/{id}           optikit_payments_view: one payment and its log
 * - POST     optikit/v1/payments/transactions/{id}/check     optikit_payments_view: verify again a payment still waiting
 */
final class Rest {

	/**
	 * Payment layer.
	 *
	 * @var Payments
	 */
	private $payments;

	/**
	 * Creates the controller.
	 *
	 * @param Payments $payments Payment layer.
	 */
	public function __construct( Payments $payments ) {
		$this->payments = $payments;
	}

	/**
	 * Registers the public callback route. It exists whenever the Feature is
	 * enabled, whatever the scope (M7, ADR-0052): a payment in flight must
	 * find its way back even if the store currency changed meanwhile.
	 *
	 * @return void
	 */
	public function register_public(): void {
		register_rest_route(
			'optikit/v1',
			'/payments/callback/(?P<payment>[a-f0-9]{32})/(?P<key>[a-f0-9]{32})',
			array(
				'methods'             => array( 'GET', 'POST' ),
				'callback'            => array( $this, 'callback' ),
				// Public by design: the payer (often logged out) returns here from the bank. Authorized by the keyed state token.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Registers the admin routes (while the Feature is available).
	 *
	 * @return void
	 */
	public function register(): void {
		$ns = 'optikit/v1';
		register_rest_route(
			$ns,
			'/payments/gateways',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_gateways' ),
				'permission_callback' => array( self::class, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/payments/gateways/(?P<id>[a-z0-9_]+)',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'save_gateway' ),
				'permission_callback' => array( self::class, 'can_manage' ),
				'args'                => array(
					'enabled'     => array( 'type' => 'boolean' ),
					'title'       => array(
						'type'      => 'string',
						'maxLength' => 80,
					),
					'description' => array(
						'type'      => 'string',
						'maxLength' => 300,
					),
					'settings'    => array( 'type' => 'object' ),
					'clear'       => array(
						'type'  => 'array',
						'items' => array(
							'type'    => 'string',
							'pattern' => '^[a-z_]+$',
						),
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/payments/options',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'save_options' ),
				'permission_callback' => array( self::class, 'can_manage' ),
				'args'                => array(
					'test_visibility'       => array(
						'type' => 'string',
						'enum' => array( 'admins', 'everyone' ),
					),
					'payer_retention_years' => array(
						'type'    => 'integer',
						'minimum' => 0,
						'maximum' => Options::MAX_RETENTION_YEARS,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/payments/transactions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_transactions' ),
				'permission_callback' => array( self::class, 'can_view' ),
				'args'                => array(
					'page'     => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
					'per_page' => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100,
						'default' => 20,
					),
					'status'   => array(
						'type' => 'string',
						'enum' => array_merge( array( '' ), Payment::STATUSES ),
					),
					'gateway'  => array(
						'type'    => 'string',
						'pattern' => '^[a-z0-9_]*$',
					),
					'search'   => array(
						'type'      => 'string',
						'maxLength' => 100,
					),
					'consumer' => array(
						'type'    => 'string',
						'pattern' => '^[a-z0-9-]*$',
					),
					'ref'      => array(
						'type'    => 'string',
						'pattern' => '^[A-Za-z0-9_-]{0,64}$',
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/payments/transactions/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_transaction' ),
				'permission_callback' => array( self::class, 'can_view' ),
			)
		);
		register_rest_route(
			$ns,
			'/payments/transactions/(?P<id>\d+)/check',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'check_transaction' ),
				// Verifying again only asks the gateway; whoever sees the transactions may do it.
				'permission_callback' => array( self::class, 'can_view' ),
			)
		);
	}

	/**
	 * Permission: manage gateways.
	 *
	 * @return bool
	 */
	public static function can_manage(): bool {
		return current_user_can( 'optikit_payments_manage' );
	}

	/**
	 * Permission: view transactions.
	 *
	 * @return bool
	 */
	public static function can_view(): bool {
		return current_user_can( 'optikit_payments_view' );
	}

	/**
	 * Callback parameters: scalar values with simple names only, trimmed.
	 *
	 * @param array<mixed> $raw Raw parameters.
	 * @return array<string, string>
	 */
	public static function clean_params( array $raw ): array {
		$out = array();
		foreach ( $raw as $key => $value ) {
			if ( count( $out ) >= 40 || ! is_string( $key ) || ! preg_match( '/^[A-Za-z][A-Za-z0-9_]{0,39}$/', $key ) || in_array( $key, array( 'payment', 'key', 'rest_route' ), true ) || ! is_scalar( $value ) ) {
				continue;
			}
			$out[ $key ] = substr( sanitize_text_field( (string) $value ), 0, 200 );
		}
		return $out;
	}

	/**
	 * GET|POST payments/callback/{payment}/{key}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function callback( WP_REST_Request $request ) {
		$payment = $this->payments->authorize( (string) $request['payment'], (string) $request['key'] );
		if ( null === $payment ) {
			// Same answer for an unknown payment and a wrong key; nothing is changed or verified.
			return new WP_Error( 'optikit_payment_not_found', __( 'Payment not found.', 'optikit' ), array( 'status' => 404 ) );
		}
		$params   = self::clean_params( array_merge( $request->get_query_params(), $request->get_body_params() ) );
		$url      = $this->payments->complete( $payment, $params );
		$response = new WP_REST_Response( null, 302 );
		$response->header( 'Location', $url );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * One gateway for the admin screen (secrets masked).
	 *
	 * @param Gateway $gateway Gateway.
	 * @return array<string, mixed>
	 */
	public function gateway_data( Gateway $gateway ): array {
		$values     = Gateway_Settings::masked( $gateway );
		$raw        = Gateway_Settings::get( $gateway );
		$locked     = Gateway_Settings::locked( $gateway );
		$unreadable = Gateway_Settings::unreadable( $gateway );
		$fields     = array();
		foreach ( $gateway->fields() as $key => $field ) {
			$is_secret = 'secret' === $field['type'];
			$fields[]  = array(
				'key'        => $key,
				'type'       => (string) $field['type'],
				'label'      => isset( $field['label'] ) ? (string) $field['label'] : $key,
				'help'       => isset( $field['help'] ) ? (string) $field['help'] : '',
				'required'   => ! empty( $field['required'] ),
				'pattern'    => isset( $field['pattern'] ) ? (string) $field['pattern'] : '',
				'value'      => $is_secret ? '' : $values[ $key ],
				'mask'       => $is_secret ? (string) $values[ $key ] : '',
				'hasValue'   => $is_secret && '' !== (string) $raw[ $key ],
				// Set in wp-config.php (ADR-0054): shown read-only with the constant's name.
				'constant'   => isset( $locked[ $key ] ) ? Gateway_Settings::constant_name( $gateway, (string) $key ) : '',
				// The saved secret cannot be decrypted any more (the site's keys changed): type it again.
				'unreadable' => in_array( $key, $unreadable, true ),
			);
		}
		return array(
			'id'          => $gateway->id(),
			'label'       => $gateway->label(),
			'description' => $gateway->description(),
			'enabled'     => (bool) $values['enabled'],
			'configured'  => $gateway->is_configured( $raw ),
			'title'       => (string) $values['title'],
			'checkout'    => (string) $values['description'],
			'liveTested'  => $gateway->live_tested(),
			'endpoints'   => $gateway->endpoints(),
			'fields'      => $fields,
			'test'        => $gateway->is_test( $raw ),
		);
	}

	/**
	 * GET payments/gateways.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function list_gateways(): array {
		$out = array();
		foreach ( $this->payments->gateways() as $gateway ) {
			$out[] = $this->gateway_data( $gateway );
		}
		return $out;
	}

	/**
	 * POST payments/gateways/{id}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function save_gateway( WP_REST_Request $request ) {
		$gateway = $this->payments->gateway( (string) $request['id'] );
		if ( null === $gateway ) {
			return new WP_Error( 'optikit_gateway_unknown', __( 'Unknown gateway.', 'optikit' ), array( 'status' => 404 ) );
		}
		$input = is_array( $request['settings'] ) ? $request['settings'] : array();
		foreach ( array( 'enabled', 'title', 'description' ) as $key ) {
			if ( null !== $request[ $key ] ) {
				$input[ $key ] = $request[ $key ];
			}
		}
		$before = Gateway_Settings::get( $gateway );
		$errors = Gateway_Settings::save( $gateway, $input, is_array( $request['clear'] ) ? array_map( 'strval', $request['clear'] ) : array() );
		if ( array() !== $errors ) {
			return new WP_Error(
				'optikit_gateway_invalid',
				isset( $errors[''] ) ? $errors[''] : __( 'Some values are not valid.', 'optikit' ),
				array(
					'status' => 400,
					'fields' => $errors,
				)
			);
		}
		$changed = Gateway_Settings::changed( $before, Gateway_Settings::get( $gateway ) );
		if ( array() !== $changed ) {
			// Who changed which setting (never the values: secrets stay out of the log), M3 (ADR-0052).
			$this->payments->repository()->log( 0, 'info', 'settings', sprintf( '%s settings changed by user #%d', $gateway->id(), get_current_user_id() ), array( 'fields' => $changed ) );
		}
		return $this->gateway_data( $gateway );
	}

	/**
	 * POST payments/options: general settings (ADR-0054).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function save_options( WP_REST_Request $request ) {
		$input = array();
		foreach ( array( 'test_visibility', 'payer_retention_years' ) as $key ) {
			if ( null !== $request[ $key ] ) {
				$input[ $key ] = $request[ $key ];
			}
		}
		$before = Options::all();
		$errors = Options::save( $input );
		if ( array() !== $errors ) {
			return new WP_Error(
				'optikit_payments_options_invalid',
				__( 'Some values are not valid.', 'optikit' ),
				array(
					'status' => 400,
					'fields' => $errors,
				)
			);
		}
		$after   = Options::all();
		$changed = array_keys( array_diff_assoc( array_map( 'strval', $after ), array_map( 'strval', $before ) ) );
		if ( array() !== $changed ) {
			$this->payments->repository()->log( 0, 'info', 'settings', sprintf( 'Payment options changed by user #%d', get_current_user_id() ), array( 'fields' => $changed ) );
		}
		return $after;
	}

	/**
	 * A payment for the admin screen.
	 *
	 * @param Payment $payment Payment.
	 * @return array<string, mixed>
	 */
	public function payment_data( Payment $payment ): array {
		$gateway  = $this->payments->gateway( $payment->gateway() );
		$consumer = $this->payments->consumer( $payment->consumer() );
		$edit     = '';
		if ( null !== $consumer && isset( $consumer['edit_url'] ) && is_callable( $consumer['edit_url'] ) ) {
			$edit = esc_url_raw( (string) call_user_func( $consumer['edit_url'], $payment ) );
		}
		return array(
			'id'          => $payment->id(),
			'date'        => $payment->created_at(),
			'dateLocal'   => (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) strtotime( $payment->created_at() . ' UTC' ) ),
			'gateway'     => $payment->gateway(),
			'gatewayName' => null !== $gateway ? $gateway->label() : $payment->gateway(),
			'consumer'    => null !== $consumer && isset( $consumer['label'] ) ? (string) $consumer['label'] : $payment->consumer(),
			'ref'         => $payment->consumer_ref(),
			'editUrl'     => $edit,
			'amount'      => $payment->amount(),
			'amountText'  => number_format_i18n( $payment->amount() ),
			'status'      => $payment->status(),
			'reference'   => $payment->reference(),
			'card'        => $payment->card_mask(),
			'error'       => $payment->error_code(),
			'authority'   => $payment->authority(),
			'canCheck'    => Payment::REDIRECTED === $payment->status() || Payment::VERIFYING === $payment->status(),
			'test'        => $payment->is_test(),
		);
	}

	/**
	 * GET payments/transactions.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>
	 */
	public function list_transactions( WP_REST_Request $request ): array {
		$filters = array(
			'status'   => (string) $request['status'],
			'gateway'  => (string) $request['gateway'],
			'consumer' => (string) $request['consumer'],
			'ref'      => '' === (string) $request['consumer'] ? '' : (string) $request['ref'],
			'search'   => sanitize_text_field( (string) $request['search'] ),
		);
		return $this->transactions( $filters, (int) $request['page'], (int) $request['per_page'] );
	}

	/**
	 * A page of transactions.
	 *
	 * @param array<string, string> $filters Filters.
	 * @param int                   $page    Page.
	 * @param int                   $per     Per page.
	 * @return array<string, mixed>
	 */
	public function transactions( array $filters, int $page, int $per ): array {
		$result = $this->payments->repository()->query( $filters, $page, $per );
		$items  = array();
		foreach ( $result['items'] as $payment ) {
			$items[] = $this->payment_data( $payment );
		}
		return array(
			'items' => $items,
			'total' => $result['total'],
			'page'  => max( 1, $page ),
			'pages' => max( 1, (int) ceil( $result['total'] / max( 1, $per ) ) ),
		);
	}

	/**
	 * GET payments/transactions/{id}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_transaction( WP_REST_Request $request ) {
		$payment = $this->payments->repository()->find( (int) $request['id'] );
		if ( null === $payment ) {
			return new WP_Error( 'optikit_payment_not_found', __( 'Payment not found.', 'optikit' ), array( 'status' => 404 ) );
		}
		$data            = $this->payment_data( $payment );
		$data['details'] = $this->details( $payment );
		$data['logs']    = $this->payments->repository()->logs( $payment->id() );
		return $data;
	}

	/**
	 * Consumer-supplied details of a payment (e.g. the payer of a payment form), plain text pairs.
	 *
	 * @param Payment $payment Payment.
	 * @return array<int, array{label: string, value: string}>
	 */
	public function details( Payment $payment ): array {
		$consumer = $this->payments->consumer( $payment->consumer() );
		if ( null === $consumer || ! isset( $consumer['details'] ) || ! is_callable( $consumer['details'] ) ) {
			return array();
		}
		try {
			$pairs = (array) call_user_func( $consumer['details'], $payment );
		} catch ( \Throwable $error ) {
			return array();
		}
		$out = array();
		foreach ( $pairs as $pair ) {
			if ( is_array( $pair ) && isset( $pair['label'], $pair['value'] ) && '' !== (string) $pair['value'] ) {
				$out[] = array(
					'label' => sanitize_text_field( (string) $pair['label'] ),
					'value' => sanitize_textarea_field( (string) $pair['value'] ),
				);
			}
		}
		return $out;
	}

	/**
	 * POST payments/transactions/{id}/check: verify again with the stored
	 * callback values (a payment left waiting after a timeout).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function check_transaction( WP_REST_Request $request ) {
		$repository = $this->payments->repository();
		$payment    = $repository->find( (int) $request['id'] );
		if ( null === $payment ) {
			return new WP_Error( 'optikit_payment_not_found', __( 'Payment not found.', 'optikit' ), array( 'status' => 404 ) );
		}
		// A verification that died midway (fatal error, timeout) leaves "verifying": release it after two minutes.
		if ( Payment::VERIFYING === $payment->status() && $this->payments->release_stale( $payment ) ) {
			$payment = $repository->find( $payment->id() );
		}
		if ( null === $payment || Payment::REDIRECTED !== $payment->status() ) {
			return new WP_Error( 'optikit_payment_not_waiting', __( 'This payment is not waiting for verification.', 'optikit' ), array( 'status' => 409 ) );
		}
		$meta   = $payment->meta();
		$params = isset( $meta['callback'] ) && is_array( $meta['callback'] ) ? self::clean_params( $meta['callback'] ) : array();
		$repository->log( $payment->id(), 'info', 'check', 'checked again by user #' . get_current_user_id() );
		$this->payments->process( $payment, $params );
		$fresh = $repository->find( $payment->id() );
		if ( null === $fresh ) {
			return new WP_Error( 'optikit_payment_not_found', __( 'Payment not found.', 'optikit' ), array( 'status' => 404 ) );
		}
		$data            = $this->payment_data( $fresh );
		$data['details'] = $this->details( $fresh );
		$data['logs']    = $repository->logs( $fresh->id() );
		return $data;
	}
}
