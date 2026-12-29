<?php
/**
 * The payment layer: gateways, consumers and the request → redirect →
 * callback → verify flow (ADR-0041). It does not depend on WooCommerce.
 *
 * @package Optikit
 */

namespace Optikit\Payments;

use Optikit\Payments\Gateways\Mellat;
use Optikit\Payments\Gateways\Pasargad;
use Optikit\Payments\Gateways\Saman;
use Optikit\Payments\Gateways\Zarinpal;
use Optikit\Payments\Gateways\Zibal;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Consumer API (docs/PAYMENTS.md, docs/FEATURE_API.md):
 *
 *     $payments = optikit_payments(); // null while the Payment Gateways feature is off
 *     $payments->register_consumer( 'my-form', array(
 *         'label'      => 'My form',
 *         'return_url' => function ( Payment $payment, string $outcome ) { return …; },
 *         'on_paid'    => function ( Payment $payment ) { … },
 *         'on_failed'  => function ( Payment $payment ) { … },
 *         'edit_url'   => function ( Payment $payment ) { return …; }, // optional, admin link
 *         'details'    => function ( Payment $payment ) { return array( array( 'label' => …, 'value' => … ) ); }, // optional, admin details
 *         'sources'    => function () { return array( '3' => 'Donation form' ); }, // optional, consumer_ref => label for the transactions filter
 *     ) );
 *     $result = $payments->create( array( 'gateway' => 'zarinpal', 'consumer' => 'my-form',
 *         'consumer_ref' => '42', 'amount' => 150000, 'currency' => 'IRT', 'description' => '…',
 *         'mobile' => '0912…', 'email' => '…', 'meta' => array( 'payer' => … ) ) ); // meta: optional, stored with the payment
 *     // WP_Error, or array( 'payment' => Payment, 'redirect' => URL to send the payer to ).
 */
final class Payments {

	/**
	 * Rials per unit of each supported currency code.
	 */
	const CURRENCIES = array(
		'IRR'  => 1,
		'IRT'  => 10,
		'IRHR' => 1000,
		'IRHT' => 10000,
	);

	/**
	 * Storage.
	 *
	 * @var Repository
	 */
	private $repository;

	/**
	 * Gateways, keyed by id.
	 *
	 * @var array<string, Gateway>|null
	 */
	private $gateways = null;

	/**
	 * Consumers, keyed by id.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private $consumers = array();

	/**
	 * Creates the layer.
	 *
	 * @param Repository $repository Storage.
	 */
	public function __construct( Repository $repository ) {
		$this->repository = $repository;
	}

	/**
	 * Storage.
	 *
	 * @return Repository
	 */
	public function repository(): Repository {
		return $this->repository;
	}

	/**
	 * Every gateway driver: the free ones plus those added by add-ons
	 * (filter optikit_payment_gateways, ADR-0043: gateways that have no free
	 * plugin elsewhere are Pro-only).
	 *
	 * @return array<string, Gateway>
	 */
	public function gateways(): array {
		if ( null === $this->gateways ) {
			$list = array( new Zarinpal(), new Zibal(), new Mellat(), new Saman(), new Pasargad() );
			/**
			 * Filters the payment gateway drivers.
			 *
			 * @param array<int, Gateway> $list Drivers (instances of Optikit\Payments\Gateway).
			 */
			$list           = (array) apply_filters( 'optikit_payment_gateways', $list );
			$this->gateways = array();
			foreach ( $list as $gateway ) {
				// @phpstan-ignore instanceof.alwaysTrue (add-ons may return anything)
				if ( $gateway instanceof Gateway && preg_match( '/^[a-z0-9_]{2,30}$/', $gateway->id() ) && ! isset( $this->gateways[ $gateway->id() ] ) ) {
					$this->gateways[ $gateway->id() ] = $gateway;
				}
			}
		}
		return $this->gateways;
	}

	/**
	 * One gateway.
	 *
	 * @param string $id Gateway id.
	 * @return Gateway|null
	 */
	public function gateway( string $id ): ?Gateway {
		$all = $this->gateways();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Gateways that are on and configured.
	 *
	 * @return array<string, Gateway>
	 */
	public function enabled_gateways(): array {
		$out = array();
		foreach ( $this->gateways() as $id => $gateway ) {
			$settings = Gateway_Settings::get( $gateway );
			if ( $settings['enabled'] && $gateway->is_configured( $settings ) ) {
				$out[ $id ] = $gateway;
			}
		}
		return $out;
	}

	/**
	 * Registers a consumer (WooCommerce, a form…).
	 *
	 * @param string               $id   Consumer id ([a-z0-9-]).
	 * @param array<string, mixed> $args label, return_url, on_paid, on_failed, edit_url, details, sources.
	 * @return bool
	 */
	public function register_consumer( string $id, array $args ): bool {
		if ( ! preg_match( '/^[a-z0-9-]{2,40}$/', $id ) || ! isset( $args['return_url'] ) || ! is_callable( $args['return_url'] ) ) {
			return false;
		}
		$this->consumers[ $id ] = $args;
		return true;
	}

	/**
	 * Every registered consumer.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function consumers(): array {
		return $this->consumers;
	}

	/**
	 * A consumer's arguments.
	 *
	 * @param string $id Consumer id.
	 * @return array<string, mixed>|null
	 */
	public function consumer( string $id ): ?array {
		return isset( $this->consumers[ $id ] ) ? $this->consumers[ $id ] : null;
	}

	/**
	 * Converts an amount in a supported currency to whole rials.
	 *
	 * @param float|int|string $amount   Amount.
	 * @param string           $currency IRR, IRT, IRHR or IRHT.
	 * @return int|null Null for an unsupported currency or a non-positive amount.
	 */
	public static function to_rials( $amount, string $currency ): ?int {
		$currency = strtoupper( $currency );
		if ( ! isset( self::CURRENCIES[ $currency ] ) || ! is_numeric( $amount ) ) {
			return null;
		}
		$rials = (int) round( (float) $amount * self::CURRENCIES[ $currency ] );
		return $rials > 0 ? $rials : null;
	}

	/**
	 * Keyed hash of a state token (only the hash is stored).
	 *
	 * @param string $token Token.
	 * @return string
	 */
	private static function hash( string $token ): string {
		return hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
	}

	/**
	 * Creates a payment and asks the gateway for a token.
	 *
	 * @param array<string, mixed> $args gateway, consumer, consumer_ref, amount, currency, description, mobile, email, meta (array stored with the payment; keys redirect and callback are reserved).
	 * @return array{payment: Payment, redirect: string}|WP_Error
	 */
	public function create( array $args ) {
		$gateway_id = isset( $args['gateway'] ) ? (string) $args['gateway'] : '';
		$gateway    = $this->gateway( $gateway_id );
		$enabled    = $this->enabled_gateways();
		if ( null === $gateway || ! isset( $enabled[ $gateway_id ] ) ) {
			return new WP_Error( 'optikit_payment_gateway', __( 'This payment method is not available.', 'optikit' ) );
		}
		$consumer = isset( $args['consumer'] ) ? (string) $args['consumer'] : '';
		if ( null === $this->consumer( $consumer ) ) {
			return new WP_Error( 'optikit_payment_consumer', __( 'Unknown payment consumer.', 'optikit' ) );
		}
		$currency = isset( $args['currency'] ) ? strtoupper( (string) $args['currency'] ) : 'IRR';
		$rials    = self::to_rials( isset( $args['amount'] ) ? $args['amount'] : 0, $currency );
		if ( null === $rials || $rials < $gateway->min_amount() ) {
			return new WP_Error( 'optikit_payment_amount', __( 'The amount cannot be paid with this payment method.', 'optikit' ) );
		}
		$token     = bin2hex( random_bytes( 16 ) );
		$public_id = bin2hex( random_bytes( 16 ) );
		$extra     = isset( $args['meta'] ) && is_array( $args['meta'] ) ? array_diff_key( $args['meta'], array_flip( array( 'redirect', 'callback' ) ) ) : array();
		$payment   = $this->repository->insert(
			array(
				'public_id'    => $public_id,
				'gateway'      => $gateway_id,
				'consumer'     => $consumer,
				'consumer_ref' => substr( isset( $args['consumer_ref'] ) ? (string) $args['consumer_ref'] : '', 0, 64 ),
				'amount'       => $rials,
				'currency'     => $currency,
				'status'       => Payment::PENDING,
				'state_hash'   => self::hash( $token ),
				'description'  => mb_substr( sanitize_text_field( isset( $args['description'] ) ? (string) $args['description'] : '' ), 0, 250 ),
				'meta'         => array() === $extra ? null : (string) wp_json_encode( $extra ),
			)
		);
		if ( null === $payment ) {
			return new WP_Error( 'optikit_payment_storage', __( 'The payment could not be started. Please try again.', 'optikit' ) );
		}
		$context = array(
			'callback' => self::callback_url( $public_id, $token ),
			'mobile'   => isset( $args['mobile'] ) ? (string) $args['mobile'] : '',
			'email'    => isset( $args['email'] ) ? (string) $args['email'] : '',
		);
		try {
			$result = $gateway->request( $payment, Gateway_Settings::get( $gateway ), $context );
		} catch ( \Throwable $error ) {
			$result = array(
				'ok'      => false,
				'code'    => 'exception',
				'message' => '',
			);
		}
		if ( empty( $result['ok'] ) ) {
			$code = substr( (string) $result['code'], 0, 40 );
			$this->repository->update(
				$payment->id(),
				array(
					'status'     => Payment::FAILED,
					'error_code' => $code,
				)
			);
			$this->repository->log( $payment->id(), 'error', 'request', (string) $result['message'], array( 'code' => $code ) );
			return new WP_Error( 'optikit_payment_request', __( 'The payment gateway did not accept the payment. Please try again or choose another payment method.', 'optikit' ), array( 'code' => $code ) );
		}
		$redirect = $result['redirect'];
		$this->repository->update(
			$payment->id(),
			array(
				'status'        => Payment::REDIRECTED,
				'authority'     => substr( (string) $result['authority'], 0, 191 ),
				'gateway_order' => substr( (string) $result['gateway_order'], 0, 64 ),
				'meta'          => (string) wp_json_encode( array_merge( $extra, array( 'redirect' => $redirect ) ) ),
			)
		);
		$this->repository->log( $payment->id(), 'info', 'request', 'redirected', array( 'authority' => (string) $result['authority'] ) );
		$payment = $this->repository->find( $payment->id() );
		if ( null === $payment ) {
			return new WP_Error( 'optikit_payment_storage', __( 'The payment could not be started. Please try again.', 'optikit' ) );
		}
		$url = 'GET' === $redirect['method'] ? $redirect['url'] : add_query_arg(
			array(
				'optikit_pay' => $public_id,
				'key'         => $token,
			),
			home_url( '/' )
		);
		return array(
			'payment'  => $payment,
			'redirect' => $url,
		);
	}

	/**
	 * Callback URL of a payment (public REST route).
	 *
	 * @param string $public_id Public id.
	 * @param string $token     State token.
	 * @return string
	 */
	public static function callback_url( string $public_id, string $token ): string {
		return rest_url( 'optikit/v1/payments/callback/' . $public_id . '/' . $token );
	}

	/**
	 * The payment a public id and state token belong to (constant-time token check).
	 *
	 * @param string $public_id Public id.
	 * @param string $token     State token.
	 * @return Payment|null
	 */
	public function authorize( string $public_id, string $token ): ?Payment {
		$payment = $this->repository->find_public( $public_id );
		if ( null === $payment || ! preg_match( '/^[a-f0-9]{32}$/', $token ) || ! hash_equals( $payment->state_hash(), self::hash( $token ) ) ) {
			return null;
		}
		return $payment;
	}

	/**
	 * Handles the payer's return from the gateway: verifies once, tells the
	 * consumer, and gives the URL to send the payer to.
	 *
	 * @param Payment               $payment Authorized payment.
	 * @param array<string, string> $params  Sanitized callback parameters.
	 * @return string Redirect URL.
	 */
	public function complete( Payment $payment, array $params ): string {
		if ( ! $payment->is_final() && array() !== $params ) {
			$meta             = $payment->meta();
			$meta['callback'] = $params;
			$this->repository->update( $payment->id(), array( 'meta' => (string) wp_json_encode( $meta ) ) );
			$payment = $this->repository->find( $payment->id() );
		}
		$outcome = null === $payment ? 'failed' : $this->process( $payment, $params );
		return null === $payment ? home_url( '/' ) : $this->return_url( $payment, $outcome );
	}

	/**
	 * Verifies a payment that is waiting for it (also used by the admin
	 * "Check again" action with the stored callback parameters).
	 *
	 * @param Payment               $payment Payment.
	 * @param array<string, string> $params  Callback parameters.
	 * @return string Outcome: paid, failed, cancelled or pending.
	 */
	public function process( Payment $payment, array $params ): string {
		if ( $payment->is_final() ) {
			return $payment->status();
		}
		// Only one process verifies a payment: the conditional UPDATE is the lock (double callback, replay).
		if ( ! $this->repository->transition( $payment->id(), array( Payment::REDIRECTED ), Payment::VERIFYING ) ) {
			$fresh = $this->repository->find( $payment->id() );
			return null !== $fresh && $fresh->is_final() ? $fresh->status() : 'pending';
		}
		$gateway = $this->gateway( $payment->gateway() );
		if ( null === $gateway ) {
			$this->finish( $payment, 'failed', 'gateway_missing' );
			return 'failed';
		}
		try {
			$result = $gateway->verify( $payment, $params, Gateway_Settings::get( $gateway ) );
		} catch ( \Throwable $error ) {
			$result = array(
				'status'    => 'unknown',
				'code'      => 'exception',
				'message'   => '',
				'reference' => '',
				'card'      => '',
				'amount'    => 0,
			);
		}
		$this->repository->log(
			$payment->id(),
			'paid' === $result['status'] ? 'info' : ( 'unknown' === $result['status'] ? 'warning' : 'error' ),
			'verify',
			(string) $result['message'],
			array(
				'status' => $result['status'],
				'code'   => $result['code'],
			)
		);
		if ( 'unknown' === $result['status'] ) {
			// No reliable answer: the payment waits for another callback or an admin "Check again".
			$this->repository->update( $payment->id(), array( 'error_code' => substr( (string) $result['code'], 0, 40 ) ) );
			$this->repository->transition( $payment->id(), array( Payment::VERIFYING ), Payment::REDIRECTED );
			return 'pending';
		}
		if ( 'paid' === $result['status'] ) {
			if ( $result['amount'] > 0 && $result['amount'] !== $payment->amount() ) {
				$this->finish( $payment, 'failed', 'amount_mismatch' );
				return 'failed';
			}
			$reference = '' !== $result['reference'] ? $result['reference'] : $payment->reference();
			if ( $this->repository->reference_used( $payment->gateway(), $reference, $payment->id() ) ) {
				$this->finish( $payment, 'failed', 'reference_reused' );
				return 'failed';
			}
			$this->finish( $payment, 'paid', (string) $result['code'], $reference, (string) $result['card'] );
			return 'paid';
		}
		$this->finish( $payment, (string) $result['status'], (string) $result['code'] );
		return (string) $result['status'];
	}

	/**
	 * Stores a final state and tells the consumer and listeners.
	 *
	 * @param Payment $payment   Payment.
	 * @param string  $status    paid, failed or cancelled.
	 * @param string  $code      Gateway or OptiKit code.
	 * @param string  $reference Bank reference (paid).
	 * @param string  $card      Masked card (paid).
	 * @return void
	 */
	private function finish( Payment $payment, string $status, string $code, string $reference = '', string $card = '' ): void {
		$values = array(
			'status'     => $status,
			'error_code' => 'paid' === $status ? '' : substr( $code, 0, 40 ),
		);
		if ( 'paid' === $status ) {
			$values['reference'] = substr( sanitize_text_field( $reference ), 0, 191 );
			$values['card_mask'] = substr( sanitize_text_field( $card ), 0, 40 );
			$values['paid_at']   = current_time( 'mysql', true );
		}
		$this->repository->update( $payment->id(), $values );
		if ( 'paid' !== $status ) {
			$this->repository->log( $payment->id(), 'warning', $status, $code );
		}
		$fresh = $this->repository->find( $payment->id() );
		if ( null === $fresh ) {
			return;
		}
		$consumer = $this->consumer( $fresh->consumer() );
		$callback = 'paid' === $status ? 'on_paid' : 'on_failed';
		try {
			if ( null !== $consumer && isset( $consumer[ $callback ] ) && is_callable( $consumer[ $callback ] ) ) {
				call_user_func( $consumer[ $callback ], $fresh );
			}
		} catch ( \Throwable $error ) {
			$this->repository->log( $fresh->id(), 'error', 'consumer', 'The consumer failed to record the result.' );
		}
		if ( 'paid' === $status ) {
			/**
			 * Fires when a payment was verified.
			 *
			 * @param Payment $payment The payment.
			 */
			do_action( 'optikit_payment_paid', $fresh );
		} else {
			/**
			 * Fires when a payment failed or was cancelled.
			 *
			 * @param Payment $payment The payment.
			 */
			do_action( 'optikit_payment_failed', $fresh );
		}
	}

	/**
	 * Where the payer goes after a callback.
	 *
	 * @param Payment $payment Payment.
	 * @param string  $outcome paid, failed, cancelled or pending.
	 * @return string
	 */
	public function return_url( Payment $payment, string $outcome ): string {
		$consumer = $this->consumer( $payment->consumer() );
		$url      = '';
		if ( null !== $consumer ) {
			try {
				$url = (string) call_user_func( $consumer['return_url'], $payment, $outcome );
			} catch ( \Throwable $error ) {
				$url = '';
			}
		}
		return '' !== $url ? wp_validate_redirect( $url, home_url( '/' ) ) : home_url( '/' );
	}

	/**
	 * Front end: `?optikit_pay=<id>&key=<token>` renders a small page that
	 * POSTs the payer to a gateway that needs a form (Mellat, Saman).
	 *
	 * @return void
	 */
	public function maybe_render_redirect(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The keyed state token authorizes this read-only page.
		if ( ! isset( $_GET['optikit_pay'], $_GET['key'] ) ) {
			return;
		}
		$payment = $this->authorize( sanitize_key( wp_unslash( $_GET['optikit_pay'] ) ), sanitize_key( wp_unslash( $_GET['key'] ) ) );
		// phpcs:enable
		$meta     = null === $payment ? array() : $payment->meta();
		$redirect = isset( $meta['redirect'] ) && is_array( $meta['redirect'] ) ? $meta['redirect'] : array();
		if ( null === $payment || Payment::REDIRECTED !== $payment->status() || empty( $redirect['url'] ) || 0 !== strpos( (string) $redirect['url'], 'https://' ) ) {
			wp_die( esc_html__( 'This payment link is no longer valid.', 'optikit' ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Referrer-Policy: origin' );
		$fields = isset( $redirect['fields'] ) && is_array( $redirect['fields'] ) ? $redirect['fields'] : array();
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8" />
<meta name="robots" content="noindex, nofollow" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php esc_html_e( 'Redirecting to the payment page…', 'optikit' ); ?></title>
</head>
<body style="font-family: system-ui, sans-serif; text-align: center; padding: 3em 1em;">
<form id="optikit-pay" method="post" action="<?php echo esc_url( (string) $redirect['url'] ); ?>">
		<?php foreach ( $fields as $name => $value ) : ?>
<input type="hidden" name="<?php echo esc_attr( (string) $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" />
<?php endforeach; ?>
<p><?php esc_html_e( 'Redirecting to the payment page…', 'optikit' ); ?></p>
<p><button type="submit"><?php esc_html_e( 'Continue to the payment page', 'optikit' ); ?></button></p>
</form>
		<?php wp_print_inline_script_tag( 'document.getElementById("optikit-pay").submit();' ); ?>
</body>
</html>
		<?php
		exit;
	}
}
