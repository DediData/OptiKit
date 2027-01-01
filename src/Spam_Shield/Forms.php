<?php
/**
 * Spam Shield: protected WordPress and WooCommerce forms (R142, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the hidden fields to each protected form, evaluates its submissions
 * and applies the decision the way that form can:
 *
 * - comments and reviews: hold for moderation (or spam, a setting) / refuse;
 * - registration and lost password: refuse; "hold" shows the Turnstile
 *   challenge when it is configured, otherwise the submission passes and is
 *   reported as flagged;
 * - login: never refused by the score (fails open: a missing script, an
 *   expired challenge or a password manager must not lock anyone out); only
 *   repeated failed logins pause that IP address + user name, or that IP
 *   address, for a while;
 * - checkout (classic and Store API): refused only for a clear bot score, a
 *   filled honeypot, or too many failed orders / attempts from one IP
 *   address (card testing).
 */
final class Forms {

	/**
	 * Evaluator.
	 *
	 * @var Guard
	 */
	private $guard;

	/**
	 * Optional challenge.
	 *
	 * @var Turnstile
	 */
	private $turnstile;

	/**
	 * Base URL of the module (for the script).
	 *
	 * @var string
	 */
	private $url;

	/**
	 * REST request of the comment being created over REST, if any.
	 *
	 * @var WP_REST_Request|null
	 */
	private $rest_comment = null;

	/**
	 * Verdicts of comments in this request (WordPress applies
	 * `pre_comment_approved` twice per comment).
	 *
	 * @var array<string, array{form: string, reasons: array<string, int>, score: int, decision: string}>
	 */
	private $comment_verdicts = array();

	/**
	 * Whether this request is a post of the core comment form
	 * (wp-comments-post.php fires `pre_comment_on_post`).
	 *
	 * @var bool
	 */
	private $core_comment_form = false;

	/**
	 * Login verdict of this request.
	 *
	 * @var array{form: string, reasons: array<string, int>, score: int, decision: string}|null
	 */
	private $login_verdict = null;

	/**
	 * Whether this request's login was refused by a lockout (not counted again).
	 *
	 * @var bool
	 */
	private $locked_now = false;

	/**
	 * Whether this request is a Store API checkout.
	 *
	 * @var bool
	 */
	private $store_checkout = false;

	/**
	 * Orders whose failure was counted in this request.
	 *
	 * @var array<int, bool>
	 */
	private $failed_counted = array();

	/**
	 * Whether the script was enqueued.
	 *
	 * @var bool
	 */
	private $enqueued = false;

	/**
	 * Creates the integrations.
	 *
	 * @param Guard     $guard     Evaluator.
	 * @param Turnstile $turnstile Optional challenge.
	 * @param string    $url       Module URL (trailing slash).
	 */
	public function __construct( Guard $guard, Turnstile $turnstile, string $url ) {
		$this->guard     = $guard;
		$this->turnstile = $turnstile;
		$this->url       = $url;
	}

	/**
	 * Adds the hooks of the protected forms.
	 *
	 * @return void
	 */
	public function register(): void {
		$guard = $this->guard;
		if ( $guard->protects( 'comment' ) || $guard->protects( 'review' ) ) {
			add_filter( 'comment_form_submit_field', array( $this, 'comment_fields' ), 20 );
			add_filter( 'rest_preprocess_comment', array( $this, 'capture_rest_comment' ), 10, 2 );
			add_action( 'pre_comment_on_post', array( $this, 'core_comment_form' ) );
			add_filter( 'pre_comment_approved', array( $this, 'comment_approved' ), 20, 2 );
			add_action( 'comment_post', array( $this, 'comment_posted' ), 10, 3 );
		}
		if ( $guard->protects( 'register' ) ) {
			add_action( 'register_form', array( $this, 'print_register' ) );
			add_filter( 'registration_errors', array( $this, 'registration_errors' ), 20, 3 );
		}
		if ( $guard->protects( 'login' ) ) {
			add_action( 'login_form', array( $this, 'print_login' ) );
			add_action( 'woocommerce_login_form', array( $this, 'print_login' ) );
			add_filter( 'authenticate', array( $this, 'authenticate' ), 99, 2 );
			add_action( 'wp_login_failed', array( $this, 'login_failed' ) );
			add_action( 'wp_login', array( $this, 'login_succeeded' ) );
		}
		if ( $guard->protects( 'lostpassword' ) ) {
			add_action( 'lostpassword_form', array( $this, 'print_lostpassword' ) );
			add_action( 'woocommerce_lostpassword_form', array( $this, 'print_lostpassword' ) );
			add_action( 'lostpassword_post', array( $this, 'lost_password' ), 20 );
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		if ( $guard->protects( 'wc_register' ) ) {
			add_action( 'woocommerce_register_form', array( $this, 'print_wc_register' ) );
			add_filter( 'woocommerce_process_registration_errors', array( $this, 'wc_registration_errors' ), 20, 4 );
		}
		if ( $guard->protects( 'checkout' ) ) {
			add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'print_checkout' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'checkout_script' ) );
			add_action( 'woocommerce_after_checkout_validation', array( $this, 'classic_checkout' ), 20, 2 );
			add_filter( 'rest_pre_dispatch', array( $this, 'store_api_checkout' ), 20, 3 );
			add_filter( 'rest_request_after_callbacks', array( $this, 'store_api_checkout_result' ), 20, 3 );
			add_action( 'woocommerce_order_status_failed', array( $this, 'order_failed' ), 10, 2 );
		}
	}

	/**
	 * The generic refusal message (no reasons: they would teach bots).
	 *
	 * @return string
	 */
	public static function message(): string {
		return __( 'Your submission looks automated and was not accepted. If you are a person, please wait a moment and try again.', 'optikit' );
	}

	// ------------------------------------------------------------------
	// Script and hidden fields.
	// ------------------------------------------------------------------

	/**
	 * Enqueues the front-end script once (only on pages with a protected form).
	 *
	 * @param array<int, non-empty-string> $deps Extra dependencies.
	 * @return void
	 */
	public function enqueue( array $deps = array() ): void {
		if ( $this->enqueued ) {
			return;
		}
		$this->enqueued = true;
		$file           = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? 'spam-shield.js' : 'spam-shield.min.js';
		wp_enqueue_script( 'optikit-spam-shield', $this->url . 'assets/' . $file, $deps, OPTIKIT_VERSION, array( 'in_footer' => true ) );
		wp_add_inline_script(
			'optikit-spam-shield',
			'window.optikitSpamShield = ' . wp_json_encode(
				array(
					'rest'     => esc_url_raw( rest_url( 'optikit/v1/shield/challenge' ) ),
					'lifetime' => Guard::max_age(),
					'header'   => Guard::HEADER,
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Prints the hidden fields of a form and enqueues the script.
	 *
	 * @param string $form Form id.
	 * @return void
	 */
	private function output( string $form ): void {
		echo Guard::fields_html( $form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Guard::fields_html().
		$this->enqueue();
	}

	/**
	 * Comment and review forms: the fields before the submit button.
	 *
	 * @param string $field Submit field markup.
	 * @return string
	 */
	public function comment_fields( $field ): string {
		$form = 'product' === get_post_type() ? 'review' : 'comment';
		if ( ! $this->guard->protects( $form ) || Guard::bypass( $form ) ) {
			return (string) $field;
		}
		$this->enqueue();
		return Guard::fields_html( $form ) . (string) $field;
	}

	/**
	 * WordPress registration form.
	 *
	 * @return void
	 */
	public function print_register(): void {
		$this->output( 'register' );
	}

	/**
	 * Login forms (wp-login.php and WooCommerce My Account).
	 *
	 * @return void
	 */
	public function print_login(): void {
		$this->output( 'login' );
	}

	/**
	 * Lost password forms.
	 *
	 * @return void
	 */
	public function print_lostpassword(): void {
		$this->output( 'lostpassword' );
	}

	/**
	 * WooCommerce My Account registration form.
	 *
	 * @return void
	 */
	public function print_wc_register(): void {
		$this->output( 'wc_register' );
	}

	/**
	 * Classic checkout: the fields after the billing form (not in the part
	 * WooCommerce redraws when the order review updates).
	 *
	 * @return void
	 */
	public function print_checkout(): void {
		if ( ! Guard::bypass( 'checkout' ) ) {
			$this->output( 'checkout' );
		}
	}

	/**
	 * Checkout page (classic or block): the script, with wp.apiFetch on the
	 * block checkout so it can add the answer to the Store API request.
	 *
	 * @return void
	 */
	public function checkout_script(): void {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || Guard::bypass( 'checkout' ) ) {
			return;
		}
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
			return;
		}
		$block = function_exists( 'has_block' ) && has_block( 'woocommerce/checkout' );
		$this->enqueue( $block ? array( 'wp-api-fetch' ) : array() );
	}

	// ------------------------------------------------------------------
	// Request values.
	// ------------------------------------------------------------------

	/**
	 * A posted string, or null when the field was not sent.
	 *
	 * @param string $name Field name.
	 * @return string|null
	 */
	private static function posted( string $name ): ?string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public anti-spam checks of forms that have no nonce (comments, login, registration); values are only compared, never stored.
		if ( ! isset( $_POST[ $name ] ) || ! is_scalar( $_POST[ $name ] ) ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- See above.
		return sanitize_text_field( wp_unslash( (string) $_POST[ $name ] ) );
	}

	/**
	 * Bot-signal input of a normal form post.
	 *
	 * @return array<string, mixed>
	 */
	private function posted_signals(): array {
		$input     = array(
			'answer'          => self::posted( Guard::FIELD ),
			'honeypot'        => self::posted( Guard::honeypot_name() ),
			'expect_honeypot' => true,
		);
		$turnstile = $this->turnstile->verify();
		if ( 'pass' === $turnstile ) {
			$input['passed'] = true;
		} elseif ( 'fail' === $turnstile ) {
			$input['extra'] = array( 'captcha_failed' => 1 );
		}
		return $input;
	}

	/**
	 * Rate limit of a form: submissions per IP address in 10 minutes.
	 *
	 * @return array{0: int, 1: int}
	 */
	private function rate(): array {
		return array( max( 1, (int) $this->guard->setting( 'rate_limit' ) ), 10 * MINUTE_IN_SECONDS );
	}

	/**
	 * Applies a verdict on a form without a moderation queue: refuse, show
	 * the challenge (ends the request) or let it pass.
	 *
	 * @param array{form: string, reasons: array<string, int>, score: int, decision: string} $verdict Verdict.
	 * @param bool                                                                           $page    Whether the form is a normal page post (the challenge can be shown).
	 * @return bool Whether to refuse.
	 */
	private function unmoderated( array $verdict, bool $page ): bool {
		if ( 'reject' === $verdict['decision'] ) {
			Guard::report( $verdict, 'rejected' );
			return true;
		}
		if ( 'hold' === $verdict['decision'] ) {
			if ( $page && $this->turnstile->enabled() && ! Turnstile::answered() ) {
				Guard::report( $verdict, 'challenged' );
				$this->turnstile->challenge();
			}
			Guard::report( $verdict, 'flagged' );
			return false;
		}
		Guard::report( $verdict, 'allowed' );
		return false;
	}

	// ------------------------------------------------------------------
	// Comments and reviews.
	// ------------------------------------------------------------------

	/**
	 * Marks the request as a post of the core comment form.
	 *
	 * @return void
	 */
	public function core_comment_form(): void {
		$this->core_comment_form = true;
	}

	/**
	 * Remembers the REST request of a comment created over REST.
	 *
	 * @param array<string, mixed> $prepared Prepared comment.
	 * @param mixed                $request  Request.
	 * @return array<string, mixed>
	 */
	public function capture_rest_comment( $prepared, $request ) {
		if ( $request instanceof WP_REST_Request ) {
			$this->rest_comment = $request;
		}
		return $prepared;
	}

	/**
	 * Decides a comment or review: keeps WordPress's status, holds it (0),
	 * marks it spam, or refuses it (WP_Error, shown by WordPress and
	 * answered 403 over REST).
	 *
	 * @param int|string|WP_Error $approved Status so far.
	 * @param mixed               $data     Comment data.
	 * @return int|string|WP_Error
	 */
	public function comment_approved( $approved, $data ) {
		if ( is_wp_error( $approved ) || 'spam' === $approved || 'trash' === $approved || ! is_array( $data ) ) {
			return $approved;
		}
		$type = isset( $data['comment_type'] ) ? (string) $data['comment_type'] : '';
		if ( ! in_array( $type, array( '', 'comment', 'review' ), true ) ) {
			return $approved;
		}
		$post = isset( $data['comment_post_ID'] ) ? (int) $data['comment_post_ID'] : 0;
		$form = 'review' === $type || 'product' === get_post_type( $post ) ? 'review' : 'comment';
		if ( ! $this->guard->protects( $form ) || Guard::bypass( $form ) ) {
			return $approved;
		}
		$memo = md5( $post . '|' . ( isset( $data['comment_author_email'] ) ? (string) $data['comment_author_email'] : '' ) . '|' . ( isset( $data['comment_content'] ) ? (string) $data['comment_content'] : '' ) );
		if ( ! isset( $this->comment_verdicts[ $memo ] ) ) {
			$this->comment_verdicts[ $memo ] = $this->evaluate_comment( $form, $data );
		}
		$verdict = $this->comment_verdicts[ $memo ];
		if ( 'reject' === $verdict['decision'] ) {
			// wp-comments-post.php reads the error data as the HTTP status; the REST API reads `status`.
			return new WP_Error( 'optikit_spam_shield', self::message(), null !== $this->rest_comment ? array( 'status' => 403 ) : 403 );
		}
		if ( 'hold' === $verdict['decision'] ) {
			return 'spam' === $this->guard->setting( 'suspicious_comments' ) ? 'spam' : 0;
		}
		return $approved;
	}

	/**
	 * Evaluates a comment once and reports it.
	 *
	 * @param string               $form Form id.
	 * @param array<string, mixed> $data Comment data.
	 * @return array{form: string, reasons: array<string, int>, score: int, decision: string}
	 */
	private function evaluate_comment( string $form, array $data ): array {
		$rest = null !== $this->rest_comment;
		if ( $rest ) {
			$answer = (string) $this->rest_comment->get_header( 'x_optikit_shield' );
			if ( '' === $answer && is_string( $this->rest_comment->get_param( Guard::FIELD ) ) ) {
				$answer = (string) $this->rest_comment->get_param( Guard::FIELD );
			}
			// Apps and headless sites post over REST without the form: no honeypot is expected there.
			$input = array( 'answer' => $answer );
		} else {
			$input = $this->posted_signals();
			if ( ! $this->core_comment_form ) {
				// Not the core comment form (wp-comments-post.php): an AJAX comment plugin or code
				// calling wp_new_comment() has no honeypot field, so its absence says nothing.
				$input['expect_honeypot'] = false;
			}
		}
		$input  += array(
			'text'      => isset( $data['comment_content'] ) ? (string) $data['comment_content'] : '',
			'name'      => isset( $data['comment_author'] ) ? (string) $data['comment_author'] : '',
			'email'     => isset( $data['comment_author_email'] ) ? (string) $data['comment_author_email'] : '',
			'url'       => isset( $data['comment_author_url'] ) ? (string) $data['comment_author_url'] : '',
			'content'   => true,
			'duplicate' => true,
			'rate'      => $this->rate(),
		);
		$verdict = $this->guard->evaluate( $form, $input );
		if ( 'hold' === $verdict['decision'] && ! $rest && $this->turnstile->enabled() && ! Turnstile::answered() ) {
			Guard::report( $verdict, 'challenged' );
			$this->turnstile->challenge();
		}
		$actions = array(
			'allow'  => 'allowed',
			'hold'   => 'spam' === $this->guard->setting( 'suspicious_comments' ) ? 'spam' : 'held',
			'reject' => 'rejected',
		);
		Guard::report( $verdict, $actions[ $verdict['decision'] ] );
		return $verdict;
	}

	/**
	 * Remembers the text of a saved comment for duplicate detection.
	 *
	 * @param int        $id       Comment id.
	 * @param int|string $approved Status.
	 * @param mixed      $data     Comment data.
	 * @return void
	 */
	public function comment_posted( $id, $approved, $data = array() ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Hook signature.
		if ( is_array( $data ) && isset( $data['comment_content'] ) && in_array( isset( $data['comment_type'] ) ? (string) $data['comment_type'] : '', array( '', 'comment', 'review' ), true ) && ! Guard::bypass() ) {
			Guard::remember( (string) $data['comment_content'] );
		}
	}

	// ------------------------------------------------------------------
	// Registration and lost password.
	// ------------------------------------------------------------------

	/**
	 * WordPress registration.
	 *
	 * @param mixed $errors Errors.
	 * @param mixed $login  User name.
	 * @param mixed $email  E-mail address.
	 * @return mixed
	 */
	public function registration_errors( $errors, $login, $email ) {
		if ( ! $errors instanceof WP_Error ) {
			return $errors;
		}
		$verdict = $this->guard->evaluate( 'register', $this->registration_input( (string) $login, (string) $email ) );
		if ( $this->unmoderated( $verdict, true ) ) {
			$errors->add( 'optikit_spam_shield', self::message() );
		}
		return $errors;
	}

	/**
	 * WooCommerce My Account registration.
	 *
	 * @param mixed  $errors   Errors.
	 * @param string $username User name ('' when generated).
	 * @param string $password Password (not used).
	 * @param string $email    E-mail address.
	 * @return mixed
	 */
	public function wc_registration_errors( $errors, $username, $password, $email ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Hook signature.
		if ( ! $errors instanceof WP_Error || Guard::bypass( 'wc_register' ) ) {
			return $errors;
		}
		$verdict = $this->guard->evaluate( 'wc_register', $this->registration_input( (string) $username, (string) $email ) );
		if ( $this->unmoderated( $verdict, true ) ) {
			$errors->add( 'optikit_spam_shield', self::message() );
		}
		return $errors;
	}

	/**
	 * Input of a registration.
	 *
	 * @param string $login User name.
	 * @param string $email E-mail address.
	 * @return array<string, mixed>
	 */
	private function registration_input( string $login, string $email ): array {
		return $this->posted_signals() + array(
			'name'    => $login,
			'email'   => $email,
			'content' => true,
			'rate'    => $this->rate(),
		);
	}

	/**
	 * Lost password (wp-login.php and WooCommerce): at most 5 requests per
	 * IP address per hour and 3 per IP address and user name, plus the bot
	 * signals. A refusal never tells whether the account exists.
	 *
	 * @param mixed $errors Errors.
	 * @return void
	 */
	public function lost_password( $errors ): void {
		if ( ! $errors instanceof WP_Error || Guard::bypass( 'lostpassword' ) ) {
			return;
		}
		$login = strtolower( trim( (string) self::posted( 'user_login' ) ) );
		$input = $this->posted_signals();
		if ( '' !== $login && Store::hit( 'lpuser:' . Guard::hash( Guard::ip_hash() . '|' . $login ), HOUR_IN_SECONDS ) > 3 ) {
			$input['extra'] = ( isset( $input['extra'] ) ? $input['extra'] : array() ) + array( 'rate_limit' => 1 );
		}
		/**
		 * Filters how many lost password requests one IP address may send per hour.
		 *
		 * @param int $limit Default 5.
		 */
		$input['rate'] = array( max( 1, (int) apply_filters( 'optikit_spam_shield_lost_password_limit', 5 ) ), HOUR_IN_SECONDS );
		$verdict       = $this->guard->evaluate( 'lostpassword', $input );
		if ( $this->unmoderated( $verdict, true ) ) {
			$errors->add( 'optikit_spam_shield', self::message() );
		}
	}

	// ------------------------------------------------------------------
	// Login.
	// ------------------------------------------------------------------

	/**
	 * Lockout seconds.
	 *
	 * @return int
	 */
	private function lockout(): int {
		return max( 1, (int) $this->guard->setting( 'login_lockout' ) ) * MINUTE_IN_SECONDS;
	}

	/**
	 * Counter keys of the current IP address and a user name.
	 *
	 * @param string $username User name or e-mail address.
	 * @return array{pair: string, ip: string}
	 */
	private static function login_keys( string $username ): array {
		$ip = Guard::ip_hash();
		return array(
			'pair' => Guard::hash( $ip . '|' . strtolower( trim( $username ) ) ),
			'ip'   => $ip,
		);
	}

	/**
	 * Refuses a login while its IP address + user name (or the IP address)
	 * is paused after too many failures, also with the right password. Runs
	 * after WordPress checked the password. Never refuses for the score.
	 *
	 * @param mixed $user     User, error or null.
	 * @param mixed $username User name.
	 * @return mixed
	 */
	public function authenticate( $user, $username ) {
		$username = is_string( $username ) ? $username : '';
		if ( '' === $username ) {
			return $user;
		}
		$keys = self::login_keys( $username );
		$wait = max( Store::count( 'lock:' . $keys['pair'] ) > 0 ? Store::remaining( 'lock:' . $keys['pair'] ) : 0, Store::count( 'iplock:' . $keys['ip'] ) > 0 ? Store::remaining( 'iplock:' . $keys['ip'] ) : 0 );
		if ( $wait > 0 ) {
			$this->locked_now = true;
			$minutes          = (int) max( 1, ceil( $wait / MINUTE_IN_SECONDS ) );
			/* translators: %d: minutes. */
			return new WP_Error( 'optikit_login_paused', sprintf( _n( 'Too many failed login attempts. Please try again in %d minute.', 'Too many failed login attempts. Please try again in %d minutes.', $minutes, 'optikit' ), $minutes ) );
		}
		// Bot signals of a login form post: reported only, and counted double on failure.
		if ( null === $this->login_verdict && ( null !== self::posted( 'log' ) || null !== self::posted( 'username' ) ) && ! Guard::bypass( 'login' ) ) {
			$this->login_verdict = $this->guard->evaluate(
				'login',
				array(
					'answer'          => self::posted( Guard::FIELD ),
					'honeypot'        => self::posted( Guard::honeypot_name() ),
					'expect_honeypot' => true,
					'uses'            => 3,
				)
			);
			Guard::report( $this->login_verdict, 'allow' === $this->login_verdict['decision'] ? 'allowed' : 'flagged' );
		}
		return $user;
	}

	/**
	 * Counts a failed login; pauses the IP address + user name after the
	 * configured number of failures, and the IP address after four times as
	 * many (any user names). Both pauses end by themselves.
	 *
	 * @param mixed $username User name.
	 * @return void
	 */
	public function login_failed( $username ): void {
		if ( $this->locked_now || ! is_string( $username ) || '' === $username ) {
			return;
		}
		$keys     = self::login_keys( $username );
		$attempts = max( 1, (int) $this->guard->setting( 'login_attempts' ) );
		$window   = max( 15 * MINUTE_IN_SECONDS, $this->lockout() );
		$fails    = Store::hit( 'fail:' . $keys['pair'], $window );
		if ( null !== $this->login_verdict && 'allow' !== $this->login_verdict['decision'] ) {
			$fails = Store::hit( 'fail:' . $keys['pair'], $window );
		}
		$verdict = array(
			'form'     => 'login',
			'reasons'  => array( 'login_attempts' => $fails ),
			'score'    => 0,
			'decision' => 'reject',
		);
		if ( $fails >= $attempts ) {
			Store::set( 'lock:' . $keys['pair'], 1, $this->lockout() );
			Store::forget( 'fail:' . $keys['pair'] );
			Guard::report( $verdict, 'locked' );
		}
		$ip_fails = Store::hit( 'ipfail:' . $keys['ip'], $window );
		if ( $ip_fails >= $attempts * 4 ) {
			Store::set( 'iplock:' . $keys['ip'], 1, $this->lockout() );
			Store::forget( 'ipfail:' . $keys['ip'] );
			$verdict['reasons'] = array( 'login_attempts_ip' => $ip_fails );
			Guard::report( $verdict, 'locked' );
		}
	}

	/**
	 * A successful login clears the failures of that IP address + user name.
	 *
	 * @param mixed $username User name.
	 * @return void
	 */
	public function login_succeeded( $username ): void {
		if ( is_string( $username ) && '' !== $username ) {
			Store::forget( 'fail:' . self::login_keys( $username )['pair'] );
		}
	}

	// ------------------------------------------------------------------
	// WooCommerce checkout.
	// ------------------------------------------------------------------

	/**
	 * Evaluates a checkout: card-testing limits and bot signals. No content
	 * checks and no "honeypot missing" (themes may leave the hook out).
	 *
	 * @param string|null $answer   Answer.
	 * @param string|null $honeypot Honeypot value (null: not sent).
	 * @return array{form: string, reasons: array<string, int>, score: int, decision: string}
	 */
	private function evaluate_checkout( ?string $answer, ?string $honeypot ): array {
		$ip     = Guard::ip_hash();
		$failed = max( 1, (int) $this->guard->setting( 'checkout_failed' ) );
		$extra  = array();
		if ( Store::count( 'cfail:' . $ip ) >= $failed ) {
			$extra['card_testing'] = 1;
		}
		/**
		 * Filters how many checkout attempts one IP address may make per hour.
		 *
		 * @param int $limit Default: four times the failed-orders limit.
		 */
		$attempts = max( 1, (int) apply_filters( 'optikit_spam_shield_checkout_attempts', $failed * 4 ) );
		if ( Store::hit( 'catt:' . $ip, HOUR_IN_SECONDS ) > $attempts ) {
			$extra['rate_limit'] = 1;
		}
		$verdict = $this->guard->evaluate(
			'checkout',
			array(
				'answer'   => $answer,
				'honeypot' => $honeypot,
				'uses'     => 5,
				'extra'    => $extra,
			)
		);
		$this->unmoderated( $verdict, false );
		return $verdict;
	}

	/**
	 * Refusal message of a checkout verdict.
	 *
	 * @param array{form: string, reasons: array<string, int>, score: int, decision: string} $verdict Verdict.
	 * @return string
	 */
	private static function checkout_message( array $verdict ): string {
		if ( isset( $verdict['reasons']['card_testing'] ) || isset( $verdict['reasons']['rate_limit'] ) ) {
			return __( 'Too many checkout attempts from your network. Please try again later.', 'optikit' );
		}
		return self::message();
	}

	/**
	 * Classic checkout validation.
	 *
	 * @param array<string, mixed> $data   Posted data.
	 * @param mixed                $errors Errors.
	 * @return void
	 */
	public function classic_checkout( $data, $errors ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Hook signature.
		if ( ! $errors instanceof WP_Error || Guard::bypass( 'checkout' ) ) {
			return;
		}
		$verdict = $this->evaluate_checkout( self::posted( Guard::FIELD ), self::posted( Guard::honeypot_name() ) );
		if ( 'reject' === $verdict['decision'] ) {
			$errors->add( 'optikit_spam_shield', self::checkout_message( $verdict ) );
		}
	}

	/**
	 * Whether a REST request places an order through the Store API.
	 *
	 * @param mixed $request Request.
	 * @return bool
	 */
	private static function is_store_checkout( $request ): bool {
		return $request instanceof WP_REST_Request && 'POST' === $request->get_method() && 1 === preg_match( '#^/wc/store(?:/v\d+)?/checkout(?:/\d+)?/?$#', $request->get_route() );
	}

	/**
	 * Store API checkout (block checkout and direct API calls): refuses
	 * before WooCommerce validates, creates or pays the order
	 * (`rest_pre_dispatch`).
	 *
	 * @param mixed $response Response so far (null).
	 * @param mixed $server   REST server.
	 * @param mixed $request  Request.
	 * @return mixed
	 */
	public function store_api_checkout( $response, $server, $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Hook signature.
		if ( null !== $response || ! self::is_store_checkout( $request ) || Guard::bypass( 'checkout' ) ) {
			return $response;
		}
		$this->store_checkout = true;
		$answer               = (string) $request->get_header( 'x_optikit_shield' );
		$verdict              = $this->evaluate_checkout( $answer, null );
		if ( 'reject' === $verdict['decision'] ) {
			return new WP_Error( 'optikit_spam_shield', self::checkout_message( $verdict ), array( 'status' => 403 ) );
		}
		return $response;
	}

	/**
	 * Counts a failed payment of a Store API checkout (HTTP 400/500 payment
	 * result or a payment error) for the IP address.
	 *
	 * @param mixed $response Response.
	 * @param mixed $handler  Route handler.
	 * @param mixed $request  Request.
	 * @return mixed
	 */
	public function store_api_checkout_result( $response, $handler, $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Hook signature.
		if ( ! $this->store_checkout || ! self::is_store_checkout( $request ) ) {
			return $response;
		}
		$failed = false;
		if ( is_wp_error( $response ) ) {
			$failed = false !== strpos( (string) $response->get_error_code(), 'payment' );
		} elseif ( $response instanceof WP_REST_Response ) {
			$data   = $response->get_data();
			$status = is_array( $data ) && isset( $data['payment_result']['payment_status'] ) ? (string) $data['payment_result']['payment_status'] : '';
			$code   = is_array( $data ) && isset( $data['code'] ) ? (string) $data['code'] : '';
			$failed = in_array( $status, array( 'failure', 'error' ), true ) || false !== strpos( $code, 'payment' );
			$order  = is_array( $data ) && isset( $data['order_id'] ) ? (int) $data['order_id'] : 0;
			if ( $failed && $order > 0 ) {
				if ( isset( $this->failed_counted[ $order ] ) ) {
					// Already counted when the order turned "failed" during this request.
					return $response;
				}
				$this->failed_counted[ $order ] = true;
			}
		}
		if ( $failed ) {
			self::count_failure( Guard::ip_hash() );
		}
		return $response;
	}

	/**
	 * An order became "failed" (declined card): counted for the IP address
	 * stored on the order, also when a gateway callback sets the status.
	 *
	 * @param int   $order_id Order id.
	 * @param mixed $order    Order.
	 * @return void
	 */
	public function order_failed( $order_id, $order = null ): void {
		$order_id = (int) $order_id;
		if ( isset( $this->failed_counted[ $order_id ] ) ) {
			return;
		}
		$this->failed_counted[ $order_id ] = true;
		$order                             = $order instanceof \WC_Order ? $order : wc_get_order( $order_id );
		$ip                                = $order instanceof \WC_Order ? (string) $order->get_customer_ip_address() : '';
		if ( '' !== $ip ) {
			self::count_failure( Guard::ip_hash( $ip ) );
		}
	}

	/**
	 * Adds a failed payment of an IP address hash (one-hour window).
	 *
	 * @param string $ip_hash IP address hash.
	 * @return void
	 */
	private static function count_failure( string $ip_hash ): void {
		Store::hit( 'cfail:' . $ip_hash, HOUR_IN_SECONDS );
	}
}
