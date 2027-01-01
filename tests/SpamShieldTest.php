<?php
/**
 * Spam Shield (ADR-0060): bot signals, decisions and every protected form.
 *
 * Kept because the module refuses real submissions when it is wrong: a
 * regression could lock administrators out of the login, refuse paying
 * customers at checkout or let bots through. The cases pin the rules that
 * must hold: honeypot, time trap, invalid / expired / reused challenge,
 * proof-of-work, rate limits, comments held or refused (also over REST),
 * registration, login pauses that never lock out the administrator from
 * another network and never refuse for the score, lost password limits,
 * WooCommerce reviews and checkout (classic and Store API card testing),
 * the challenge endpoint that lets cached pages work, counter cleanup,
 * the `secret` settings field and the note about other anti-spam plugins.
 *
 * The module is booted directly with explicit settings; its hooks are
 * removed after each test. Turn the module off on the test site first
 * (`wp optikit module disable spam-shield`) so only these instances run.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Spam_Shield\Forms;
use Optikit\Spam_Shield\Guard;
use Optikit\Spam_Shield\Overlap;
use Optikit\Spam_Shield\Store;
use Optikit\Spam_Shield\Token;

final class SpamShieldTest extends Test_Case {

	/**
	 * Booted module instances.
	 *
	 * @var array<int, object>
	 */
	private $booted = array();

	/**
	 * Verdicts reported during the test: list of [action, context].
	 *
	 * @var array<int, array{0: string, 1: array<string, mixed>}>
	 */
	private $verdicts = array();

	/**
	 * Post for comments.
	 *
	 * @var int
	 */
	private $post = 0;

	/**
	 * Objects to delete: list of [type, id].
	 *
	 * @var array<int, array{0: string, 1: int}>
	 */
	private $created = array();

	/**
	 * Saved superglobals.
	 *
	 * @var array<string, mixed>
	 */
	private $globals = array();

	protected function setUp(): void {
		parent::setUp();
		global $wpdb;
		$this->globals = array(
			'post'   => $_POST,
			'server' => $_SERVER,
		);
		$_POST                  = array();
		$_SERVER['REMOTE_ADDR'] = '198.51.100.' . wp_rand( 1, 250 );
		Store::install();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Test site only.
		$wpdb->query( "DELETE FROM {$wpdb->prefix}optikit_spam_counters" );
		$this->post      = (int) wp_insert_post(
			array(
				'post_title'     => 'Spam Shield test',
				'post_status'    => 'publish',
				'comment_status' => 'open',
			)
		);
		$this->created[] = array( 'post', $this->post );
		add_filter( 'comment_flood_filter', '__return_false', 99 );
		add_filter( 'pre_wp_mail', '__return_true' );
		add_filter( 'pre_option_comment_previously_approved', '__return_zero' );
		add_filter( 'pre_option_comment_moderation', '__return_zero' );
		add_action( 'optikit_spam_shield_verdict', array( $this, 'capture' ), 10, 2 );
	}

	protected function tearDown(): void {
		global $wp_filter;
		foreach ( $wp_filter as $hook => $filter ) {
			foreach ( $filter->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$object = is_array( $callback['function'] ) ? $callback['function'][0] : null;
					if ( $object instanceof Forms || in_array( $object, $this->booted, true ) ) {
						remove_filter( $hook, $callback['function'], $priority );
					}
				}
			}
		}
		remove_all_actions( 'optikit_spam_shield_verdict' );
		remove_filter( 'comment_flood_filter', '__return_false', 99 );
		remove_filter( 'pre_wp_mail', '__return_true' );
		remove_filter( 'pre_option_comment_previously_approved', '__return_zero' );
		remove_filter( 'pre_option_comment_moderation', '__return_zero' );
		remove_all_filters( 'optikit_spam_shield_overlapping_plugins' );
		foreach ( array_reverse( $this->created ) as $item ) {
			if ( 'post' === $item[0] ) {
				wp_delete_post( $item[1], true );
			} elseif ( 'user' === $item[0] ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
				wp_delete_user( $item[1] );
			} elseif ( 'order' === $item[0] ) {
				$order = wc_get_order( $item[1] );
				if ( $order ) {
					$order->delete( true );
				}
			}
		}
		$_POST   = $this->globals['post'];
		$_SERVER = $this->globals['server'];
		parent::tearDown();
	}

	/**
	 * Records a reported verdict.
	 *
	 * @param string               $action  Action.
	 * @param array<string, mixed> $context Context.
	 * @return void
	 */
	public function capture( $action, $context ): void {
		$this->verdicts[] = array( $action, $context );
	}

	/**
	 * Boots the module with settings.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return object
	 */
	private function boot( array $settings = array() ) {
		optikit()->registry()->load_catalogue();
		$meta = optikit()->registry()->get( 'spam-shield' );
		$this->assertIsArray( $meta );
		$this->assertFalse( optikit()->settings()->is_enabled( 'spam-shield' ), 'Turn spam-shield off on the test site before running these tests.' );
		$values = optikit()->settings()->module_settings( 'spam-shield', (array) $meta['settings'] );
		foreach ( (array) $meta['settings'] as $key => $field ) {
			$values[ $key ] = \Optikit\Core\Fields::default_value( $field );
		}
		require_once $meta['file'];
		$class  = $meta['class'];
		$module = new $class( $meta, array_merge( $values, $settings ) );
		$module->boot();
		$this->booted[] = $module;
		return $module;
	}

	/**
	 * A solved challenge answer.
	 *
	 * @param string $form Form id.
	 * @param int    $age  Seconds since issue.
	 * @return string
	 */
	private static function answer( string $form, int $age = 20 ): string {
		return Token::solve( Token::issue( Guard::key(), $form, time() - $age, 12 ) );
	}

	/**
	 * Posts the fields a real browser sends with the form.
	 *
	 * @param string $form     Form id.
	 * @param string $honeypot Honeypot value.
	 * @param int    $age      Challenge age.
	 * @return void
	 */
	private static function browser( string $form, string $honeypot = '', int $age = 20 ): void {
		$_POST[ Guard::FIELD ]           = self::answer( $form, $age );
		$_POST[ Guard::honeypot_name() ] = $honeypot;
	}

	/**
	 * Sends a comment through wp_new_comment().
	 *
	 * @param string $text Text.
	 * @param int    $post Post id.
	 * @param string $type Comment type.
	 * @param bool   $form Whether it comes from the core comment form.
	 * @return int|false|\WP_Error
	 */
	private function comment( string $text = '', int $post = 0, string $type = 'comment', bool $form = true ) {
		if ( $form ) {
			// What wp-comments-post.php fires before wp_new_comment().
			do_action( 'pre_comment_on_post', $post > 0 ? $post : $this->post );
		}
		$text = '' === $text ? 'A thoughtful reply number ' . wp_generate_password( 8, false ) . ' about this article.' : $text;
		$id   = wp_new_comment(
			array(
				'comment_post_ID'      => $post > 0 ? $post : $this->post,
				'comment_author'       => 'Jane Reader',
				'comment_author_email' => 'jane' . wp_rand( 1, 99999 ) . '@example.org',
				'comment_author_url'   => '',
				'comment_content'      => $text,
				'comment_type'         => $type,
				'comment_author_IP'    => $_SERVER['REMOTE_ADDR'],
			),
			true
		);
		return $id;
	}

	/**
	 * Status of a comment.
	 *
	 * @param mixed $id Comment id.
	 * @return string
	 */
	private function status( $id ): string {
		$this->assertIsInt( $id, is_wp_error( $id ) ? $id->get_error_code() : 'no comment' );
		return (string) get_comment( $id )->comment_approved;
	}

	/**
	 * Reasons of the last verdict.
	 *
	 * @return array<string, int>
	 */
	private function last_reasons(): array {
		$this->assertNotEmpty( $this->verdicts );
		return (array) end( $this->verdicts )[1]['reasons'];
	}

	public function test_real_comment_passes_and_bot_post_is_refused(): void {
		$this->boot();
		self::browser( 'comment' );
		$this->assertSame( '1', $this->status( $this->comment() ) );
		$this->assertSame( 'allowed', end( $this->verdicts )[0] );

		// A bot posting to wp-comments-post.php: no honeypot field, no answer.
		$_POST  = array();
		$result = $this->comment();
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'optikit_spam_shield', $result->get_error_code() );
		$this->assertArrayHasKey( 'no_token', $this->last_reasons() );
		$this->assertArrayHasKey( 'honeypot_missing', $this->last_reasons() );
		$this->assertSame( 'rejected', end( $this->verdicts )[0] );
		$this->assertSame( 1, Store::blocked( 1 ) );
	}

	public function test_comment_plugins_without_the_core_form(): void {
		// An AJAX comment plugin calls wp_new_comment() without the core form: no honeypot is expected.
		$this->boot();
		$this->assertSame( '1', $this->status( $this->comment( '', 0, 'comment', false ) ) );
		$this->assertSame( array( 'no_token' => 1 ), $this->last_reasons() );
		// Content checks still apply.
		$this->tearDown();
		$this->setUp();
		$this->boot( array( 'blocked_words' => 'casino' ) );
		$this->assertInstanceOf( \WP_Error::class, $this->comment( 'Play casino games here now friends', 0, 'comment', false ) );
	}

	public function test_filled_honeypot_is_refused(): void {
		$this->boot();
		self::browser( 'comment', 'https://spam.example' );
		$result = $this->comment();
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertArrayHasKey( 'honeypot', $this->last_reasons() );
	}

	public function test_time_trap_holds_or_marks_spam(): void {
		$this->boot();
		self::browser( 'comment', '', 0 );
		$this->assertSame( '0', $this->status( $this->comment() ) );
		$this->assertArrayHasKey( 'too_fast', $this->last_reasons() );
		$this->assertSame( 'held', end( $this->verdicts )[0] );

		$this->tearDown();
		$this->setUp();
		$this->boot( array( 'suspicious_comments' => 'spam' ) );
		self::browser( 'comment', '', 0 );
		$this->assertSame( 'spam', $this->status( $this->comment() ) );
		$this->assertSame( 'spam', end( $this->verdicts )[0] );
	}

	public function test_invalid_expired_and_reused_tokens(): void {
		$this->boot();
		$answer                          = self::answer( 'comment' );
		$_POST[ Guard::honeypot_name() ] = '';

		// Forged signature.
		$_POST[ Guard::FIELD ] = preg_replace( '/\.[a-f0-9]{32}~/', '.' . str_repeat( 'a', 32 ) . '~', $answer );
		$this->assertSame( '0', $this->status( $this->comment() ) );
		$this->assertArrayHasKey( 'bad_token', $this->last_reasons() );

		// Token for another form.
		$_POST[ Guard::FIELD ] = self::answer( 'review' );
		$this->comment();
		$this->assertArrayHasKey( 'bad_token', $this->last_reasons() );

		// Expired (older than 2 hours).
		$_POST[ Guard::FIELD ] = self::answer( 'comment', 3 * HOUR_IN_SECONDS );
		$this->comment();
		$this->assertArrayHasKey( 'expired_token', $this->last_reasons() );

		// Wrong proof-of-work counter.
		$bad = preg_replace_callback(
			'/~(\d+)$/',
			static function ( $m ) {
				return '~' . ( (int) $m[1] + 1 );
			},
			$answer
		);
		$_POST[ Guard::FIELD ] = $bad;
		$this->comment();
		$reasons = $this->last_reasons();
		$this->assertTrue( isset( $reasons['bad_pow'] ) || array() === $reasons, 'a neighbouring counter rarely solves it too' );

		// Reused answer.
		$_POST[ Guard::FIELD ] = $answer;
		$this->assertSame( '1', $this->status( $this->comment() ) );
		$this->comment();
		$this->assertArrayHasKey( 'reused_token', $this->last_reasons() );
	}

	public function test_content_checks(): void {
		$this->boot( array( 'blocked_words' => "casino\ncheap pills" ) );
		self::browser( 'comment' );
		$this->assertInstanceOf( \WP_Error::class, $this->comment( 'Visit our CASINO today [url=http://x.example]win[/url] now please.' ) );
		$reasons = $this->last_reasons();
		$this->assertArrayHasKey( 'blocked_word', $reasons );
		$this->assertArrayHasKey( 'bbcode', $reasons );

		self::browser( 'comment' );
		$this->comment( 'Links http://a.example http://b.example http://c.example http://d.example http://e.example here.' );
		$this->assertSame( 3, $this->last_reasons()['links'] );

		// Duplicate of a saved comment.
		self::browser( 'comment' );
		$text = 'This exact same sentence is posted twice by a spam bot today.';
		$this->assertSame( '1', $this->status( $this->comment( $text ) ) );
		self::browser( 'comment' );
		$this->comment( $text . ' ' );
		$this->assertArrayHasKey( 'duplicate', $this->last_reasons() );

		// Script not expected on an English site (Latin only by default).
		self::browser( 'comment' );
		$this->comment( 'Отличная статья, спасибо большое за информацию и помощь.' );
		$this->assertArrayHasKey( 'foreign_script', $this->last_reasons() );
		// Allowed when the owner expects Cyrillic.
		$this->tearDown();
		$this->setUp();
		$this->boot( array( 'allowed_scripts' => array( 'latin', 'cyrillic' ) ) );
		self::browser( 'comment' );
		$this->assertSame( '1', $this->status( $this->comment( 'Отличная статья, спасибо большое за информацию и помощь!' ) ) );
	}

	public function test_rate_limit(): void {
		$this->boot( array( 'rate_limit' => 2 ) );
		for ( $i = 0; $i < 2; $i++ ) {
			self::browser( 'comment' );
			$this->assertSame( '1', $this->status( $this->comment() ) );
		}
		self::browser( 'comment' );
		$this->assertInstanceOf( \WP_Error::class, $this->comment() );
		$this->assertArrayHasKey( 'rate_limit', $this->last_reasons() );
		// Another IP address is not affected.
		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';
		self::browser( 'comment' );
		$this->assertSame( '1', $this->status( $this->comment() ) );
	}

	public function test_moderators_bypass(): void {
		$this->boot();
		wp_set_current_user( 1 );
		self::browser( 'comment', 'filled' );
		$this->assertIsInt( $this->comment() );
		$this->assertSame( array(), $this->verdicts );
	}

	public function test_rest_comment(): void {
		$this->boot( array( 'blocked_words' => 'casino' ) );
		$user            = (int) wp_insert_user(
			array(
				'user_login' => 'okss' . wp_rand( 1000, 99999 ),
				'user_pass'  => wp_generate_password(),
				'user_email' => 'okss' . wp_rand( 1000, 99999 ) . '@example.org',
				'role'       => 'subscriber',
			)
		);
		$this->created[] = array( 'user', $user );
		wp_set_current_user( $user );
		$send = function ( string $text, string $answer = '' ) {
			$request = new \WP_REST_Request( 'POST', '/wp/v2/comments' );
			$request->set_param( 'post', $this->post );
			$request->set_param( 'content', $text );
			if ( '' !== $answer ) {
				$request->set_header( 'X-OptiKit-Shield', $answer );
			}
			return rest_do_request( $request );
		};
		// No answer over REST: only scored (no honeypot is expected there), allowed at "balanced".
		$response = $send( 'A normal REST comment from an app ' . wp_generate_password( 6, false ) );
		$this->assertSame( 201, $response->get_status() );
		$this->assertArrayHasKey( 'no_token', $this->last_reasons() );
		// With the header answer: clean.
		$response = $send( 'A REST comment with an answer ' . wp_generate_password( 6, false ), self::answer( 'comment' ) );
		$this->assertSame( 201, $response->get_status() );
		$this->assertSame( array(), $this->last_reasons() );
		// No answer and a blocked word: refused with 403.
		$response = $send( 'Best casino bonus here ' . wp_generate_password( 6, false ) );
		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( 'optikit_spam_shield', $response->get_data()['code'] );
	}

	public function test_registration(): void {
		$this->boot();
		// Bot: no fields, disposable address.
		$result = register_new_user( 'botuser' . wp_rand( 1000, 9999 ), 'bot' . wp_rand( 1000, 9999 ) . '@mailinator.com' );
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertContains( 'optikit_spam_shield', $result->get_error_codes() );
		$this->assertArrayHasKey( 'disposable_email', $this->last_reasons() );

		// Person.
		self::browser( 'register' );
		$result = register_new_user( 'realuser' . wp_rand( 1000, 9999 ), 'real' . wp_rand( 1000, 9999 ) . '@example.org' );
		$this->assertIsInt( $result, is_wp_error( $result ) ? implode( ',', $result->get_error_codes() ) : '' );
		$this->created[] = array( 'user', $result );
	}

	public function test_woocommerce_registration(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active.' );
		}
		$this->boot();
		$check = static function ( string $email ): \WP_Error {
			return apply_filters( 'woocommerce_process_registration_errors', new \WP_Error(), '', 'secret-pass-123', $email );
		};
		// Bot post without the form fields.
		$this->assertContains( 'optikit_spam_shield', $check( 'shopper@example.org' )->get_error_codes() );
		// Person with the script.
		self::browser( 'wc_register' );
		$this->assertFalse( $check( 'shopper@example.org' )->has_errors() );
		// Answer of the WordPress registration form is not valid here.
		self::browser( 'register' );
		$check( 'shopper2@example.org' );
		$this->assertArrayHasKey( 'bad_token', $this->last_reasons() );
	}

	/**
	 * The escape hatch turns every check off while the module stays on.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_escape_hatch_constant(): void {
		define( 'OPTIKIT_SPAM_SHIELD_DISABLE', true );
		$this->boot();
		$_POST = array();
		$this->assertIsInt( $this->comment() );
		$this->assertSame( array(), $this->verdicts );
		optikit()->registry()->load_catalogue();
		$card = \Optikit\Admin\Tabs\Modules_Tab::card( (array) optikit()->registry()->get( 'spam-shield' ), true );
		$this->assertStringContainsString( 'OPTIKIT_SPAM_SHIELD_DISABLE', (string) $card['text'] );
	}

	public function test_login_pause_never_locks_the_admin_out(): void {
		$this->boot( array( 'login_attempts' => 3 ) );
		$admin = get_user_by( 'id', 1 );
		$this->assertInstanceOf( \WP_User::class, $admin );
		$password = 'okss-' . wp_generate_password( 12, false );
		$old_hash = $admin->user_pass;
		wp_set_password( $password, 1 );
		try {
			// A login without any answer (script blocked, password manager) is not refused.
			$this->assertInstanceOf( \WP_User::class, wp_authenticate( $admin->user_login, $password ) );
			// Attacker network: three failures pause this IP address + user name.
			$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
			for ( $i = 0; $i < 3; $i++ ) {
				$this->assertInstanceOf( \WP_Error::class, wp_authenticate( $admin->user_login, 'wrong-' . $i ) );
			}
			$paused = wp_authenticate( $admin->user_login, $password );
			$this->assertInstanceOf( \WP_Error::class, $paused );
			$this->assertSame( 'optikit_login_paused', $paused->get_error_code() );
			$this->assertSame( 'locked', end( $this->verdicts )[0] );
			// The administrator from another network still gets in.
			$_SERVER['REMOTE_ADDR'] = '192.0.2.44';
			$this->assertInstanceOf( \WP_User::class, wp_authenticate( $admin->user_login, $password ) );
			// The pause ends by itself (simulated) or with "wp optikit spam-shield unlock".
			$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
			$this->assertGreaterThan( 0, Store::forget_types( array( 'lock:' ) ) );
			$this->assertInstanceOf( \WP_User::class, wp_authenticate( $admin->user_login, $password ) );
		} finally {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Restore the test admin's password hash.
			$wpdb->update( $wpdb->users, array( 'user_pass' => $old_hash ), array( 'ID' => 1 ) );
			clean_user_cache( 1 );
		}
	}

	public function test_lost_password_limit(): void {
		$this->boot();
		$_POST['user_login'] = 'someone@example.org';
		$refused             = 0;
		for ( $i = 0; $i < 5; $i++ ) {
			self::browser( 'lostpassword' );
			$errors = new \WP_Error();
			do_action( 'lostpassword_post', $errors, false );
			$refused += $errors->has_errors() ? 1 : 0;
		}
		$this->assertSame( 2, $refused, 'more than 3 requests per IP address and user name in an hour are refused' );
		$this->assertArrayHasKey( 'rate_limit', $this->last_reasons() );
	}

	public function test_woocommerce_review(): void {
		if ( ! function_exists( 'wc_get_product' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active.' );
		}
		$this->boot();
		$product         = new \WC_Product_Simple();
		$product->set_name( 'Spam Shield tea' );
		$product->set_reviews_allowed( true );
		$product->save();
		$this->created[] = array( 'post', $product->get_id() );
		self::browser( 'review' );
		$this->assertSame( '1', $this->status( $this->comment( '', $product->get_id(), 'review' ) ) );
		$this->assertSame( 'review', end( $this->verdicts )[1]['form'] );
		self::browser( 'review', 'I am a bot' );
		$this->assertInstanceOf( \WP_Error::class, $this->comment( '', $product->get_id(), 'review' ) );
		// Reviews off in the settings: not checked.
		$this->tearDown();
		$this->setUp();
		$this->boot( array( 'forms' => array( 'comments' ) ) );
		$product         = new \WC_Product_Simple();
		$product->set_name( 'Spam Shield tea 2' );
		$product->set_reviews_allowed( true );
		$product->save();
		$this->created[] = array( 'post', $product->get_id() );
		self::browser( 'review', 'I am a bot' );
		$this->assertIsInt( $this->comment( '', $product->get_id(), 'review' ) );
	}

	public function test_classic_checkout_card_testing(): void {
		if ( ! function_exists( 'wc_create_order' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active.' );
		}
		$this->boot( array( 'checkout_failed' => 3 ) );
		$validate = function (): \WP_Error {
			$errors = new \WP_Error();
			do_action( 'woocommerce_after_checkout_validation', array(), $errors );
			return $errors;
		};
		// A customer with the script, and one without it: both pass.
		self::browser( 'checkout' );
		$this->assertFalse( $validate()->has_errors() );
		$_POST = array();
		$this->assertFalse( $validate()->has_errors() );
		// Honeypot filled.
		self::browser( 'checkout', 'filled' );
		$this->assertTrue( $validate()->has_errors() );
		// Three declined payments from this IP address: checkout paused for it.
		for ( $i = 0; $i < 3; $i++ ) {
			$order = wc_create_order();
			$order->set_customer_ip_address( $_SERVER['REMOTE_ADDR'] );
			$order->save();
			$this->created[] = array( 'order', $order->get_id() );
			$order->update_status( 'failed' );
		}
		self::browser( 'checkout' );
		$errors = $validate();
		$this->assertTrue( $errors->has_errors() );
		$this->assertArrayHasKey( 'card_testing', $this->last_reasons() );
		// Other customers are not affected.
		$_SERVER['REMOTE_ADDR'] = '192.0.2.77';
		self::browser( 'checkout' );
		$this->assertFalse( $validate()->has_errors() );
	}

	public function test_store_api_checkout(): void {
		if ( ! function_exists( 'wc_create_order' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active.' );
		}
		$this->boot( array( 'checkout_failed' => 2 ) );
		add_filter( 'woocommerce_store_api_disable_nonce_check', '__return_true' );
		$send = static function ( string $answer = '' ) {
			$request = new \WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
			$request->set_header( 'Content-Type', 'application/json' );
			if ( '' !== $answer ) {
				$request->set_header( 'X-OptiKit-Shield', $answer );
			}
			$request->set_body( '{}' );
			return rest_do_request( $request );
		};
		try {
			// Not refused by Spam Shield (WooCommerce answers for the empty cart itself).
			$response = $send( self::answer( 'checkout' ) );
			$this->assertNotSame( 'optikit_spam_shield', $response->get_data()['code'] ?? '' );
			$response = $send();
			$this->assertNotSame( 'optikit_spam_shield', $response->get_data()['code'] ?? '' );
			// Card testing: declined payments from this IP address.
			for ( $i = 0; $i < 2; $i++ ) {
				$order = wc_create_order();
				$order->set_customer_ip_address( $_SERVER['REMOTE_ADDR'] );
				$order->save();
				$this->created[] = array( 'order', $order->get_id() );
				$order->update_status( 'failed' );
			}
			$response = $send( self::answer( 'checkout' ) );
			$this->assertSame( 403, $response->get_status() );
			$this->assertSame( 'optikit_spam_shield', $response->get_data()['code'] );
		} finally {
			remove_filter( 'woocommerce_store_api_disable_nonce_check', '__return_true' );
		}
	}

	public function test_challenge_endpoint_for_cached_pages(): void {
		$this->boot();
		do_action( 'rest_api_init', rest_get_server() );
		$get = static function () {
			$request = new \WP_REST_Request( 'GET', '/optikit/v1/shield/challenge' );
			$request->set_param( 'form', 'comment' );
			return rest_do_request( $request );
		};
		$first  = $get();
		$second = $get();
		$this->assertSame( 200, $first->get_status() );
		$this->assertStringContainsString( 'no-store', $first->get_headers()['Cache-Control'] );
		$this->assertNotSame( $first->get_data()['token'], $second->get_data()['token'] );
		// The page markup holds no token: the same for every visitor, safe to cache.
		$this->assertSame( Guard::fields_html( 'comment' ), Guard::fields_html( 'comment' ) );
		$this->assertStringContainsString( 'value=""', Guard::fields_html( 'comment' ) );
		// A challenge fetched from the endpoint is accepted once solved and old enough.
		$token = (string) $first->get_data()['token'];
		$this->assertMatchesRegularExpression( '/^\d{10}\.comment\./', $token );
		$answer = Token::solve( $token );
		$check  = Token::verify( $answer, Guard::key(), 'comment', time() + 10, 3, 7200, 8 );
		$this->assertSame( array(), $check['reasons'] );
		// Unknown form ids are refused.
		$request = new \WP_REST_Request( 'GET', '/optikit/v1/shield/challenge' );
		$request->set_param( 'form', 'other' );
		$this->assertSame( 400, rest_do_request( $request )->get_status() );
	}

	public function test_counter_cleanup_and_schedule(): void {
		$module = $this->boot();
		Store::set( 'rate:test:old', 5, 1 );
		Store::set( 'rate:test:new', 5, 3600 );
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Test: age a counter.
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}optikit_spam_counters SET expires_at = %d WHERE ckey = %s", time() - 10, 'rate:test:old' ) );
		do_action( \Optikit\Modules\Spam_Shield::CRON_HOOK );
		$this->assertSame( 0, Store::remaining( 'rate:test:old' ) );
		$this->assertSame( 5, Store::count( 'rate:test:new' ) );
		$module->schedule();
		$this->assertNotFalse( wp_next_scheduled( \Optikit\Modules\Spam_Shield::CRON_HOOK ) );
		$module->on_disable();
		$this->assertFalse( wp_next_scheduled( \Optikit\Modules\Spam_Shield::CRON_HOOK ) );
	}

	public function test_secret_field_is_encrypted_and_never_shown(): void {
		optikit()->registry()->load_catalogue();
		$meta   = optikit()->registry()->get( 'spam-shield' );
		$schema = (array) $meta['settings'];
		$saved  = optikit()->settings()->update_module_settings( 'spam-shield', $schema, array( 'turnstile_secret_key' => '0x4AAAA-secret' ) );
		$this->assertStringStartsWith( \Optikit\Payments\Secrets::PREFIX, (string) $saved['turnstile_secret_key'] );
		$this->assertSame( '0x4AAAA-secret', \Optikit\Payments\Secrets::decrypt( (string) $saved['turnstile_secret_key'] ) );
		// Empty input keeps it; the form and REST answers never receive it.
		$kept = optikit()->settings()->update_module_settings( 'spam-shield', $schema, array( 'turnstile_secret_key' => '' ) );
		$this->assertSame( $saved['turnstile_secret_key'], $kept['turnstile_secret_key'] );
		$this->assertSame( '', \Optikit\Core\Fields::mask_secrets( $schema, $kept )['turnstile_secret_key'] );
		$fields = \Optikit\Admin\Module_Settings::sections( 'spam-shield', $meta, optikit()->settings() );
		$found  = null;
		foreach ( $fields as $section ) {
			foreach ( $section['fields'] as $field ) {
				if ( 'turnstile_secret_key' === $field['key'] ) {
					$found = $field;
				}
			}
		}
		$this->assertIsArray( $found );
		$this->assertSame( '', $found['value'] );
		$this->assertTrue( $found['saved'] );
		wp_set_current_user( 1 );
		$request = new \WP_REST_Request( 'POST', '/optikit/v1/modules/spam-shield' );
		$request->set_param( 'settings', array( 'strictness' => 'strict' ) );
		$data = rest_do_request( $request )->get_data();
		$this->assertSame( '', $data['settings']['turnstile_secret_key'] ?? 'missing' );
		$export = ( new \Optikit\Core\Settings_Transfer( optikit()->settings(), optikit()->registry() ) )->export();
		$this->assertArrayNotHasKey( 'turnstile_secret_key', (array) ( (array) $export['modules'] )['spam-shield'] );
		// false clears it.
		$cleared = optikit()->settings()->update_module_settings( 'spam-shield', $schema, array( 'turnstile_secret_key' => false ) );
		$this->assertSame( '', $cleared['turnstile_secret_key'] );
	}

	public function test_other_anti_spam_plugins_note(): void {
		$found = Overlap::active( array( 'akismet/akismet.php', 'hello.php', 'antispam-bee/antispam_bee.php', 'woocommerce/woocommerce.php' ) );
		$this->assertSame(
			array(
				'akismet'      => 'Akismet',
				'antispam-bee' => 'Antispam Bee',
			),
			$found
		);
		$message = Overlap::message( $found );
		$this->assertStringContainsString( '2', $message );
		$this->assertStringContainsString( 'Akismet', $message );
		$this->assertSame( '', Overlap::message( array() ) );
		add_filter(
			'optikit_spam_shield_overlapping_plugins',
			static function ( $plugins ) {
				$plugins['my-captcha'] = 'My Captcha';
				return $plugins;
			}
		);
		$this->assertSame( array( 'my-captcha' => 'My Captcha' ), Overlap::active( array( 'my-captcha/my-captcha.php' ) ) );

		// Card note on the Modules screen, also while the module is off.
		add_filter( 'option_active_plugins', array( $this, 'with_akismet' ) );
		try {
			optikit()->registry()->load_catalogue();
			$card = \Optikit\Admin\Tabs\Modules_Tab::card( (array) optikit()->registry()->get( 'spam-shield' ), false );
			$this->assertIsArray( $card );
			$this->assertStringContainsString( 'Akismet', $card['note'] );
			// Elsewhere: only administrators, only Dashboard / Plugins, dismissible for good.
			set_current_screen( 'dashboard' );
			wp_set_current_user( 0 );
			$this->assertFalse( Overlap::should_show() );
			wp_set_current_user( 1 );
			delete_user_meta( 1, Overlap::DISMISSED_META );
			$this->assertTrue( Overlap::should_show() );
			set_current_screen( 'edit-post' );
			$this->assertFalse( Overlap::should_show() );
			set_current_screen( 'dashboard' );
			$request = new \WP_REST_Request( 'POST', '/optikit/v1/notices/' . Overlap::NOTICE . '/dismiss' );
			$this->assertSame( 200, rest_do_request( $request )->get_status() );
			$this->assertFalse( Overlap::should_show() );
		} finally {
			remove_filter( 'option_active_plugins', array( $this, 'with_akismet' ) );
			delete_user_meta( 1, Overlap::DISMISSED_META );
			$GLOBALS['current_screen'] = null;
		}
	}

	/**
	 * Adds Akismet to the active plugins (test filter).
	 *
	 * @param mixed $plugins Active plugins.
	 * @return array<int, string>
	 */
	public function with_akismet( $plugins ): array {
		$plugins   = is_array( $plugins ) ? $plugins : array();
		$plugins[] = 'akismet/akismet.php';
		return $plugins;
	}
}
