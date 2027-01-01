<?php
/**
 * Spam Shield: evaluates one submission (R139–R141, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collects the reasons of a submission (bot signals, content signals,
 * limits), scores them and decides allow, hold or reject. Shared by every
 * protected form; the form integrations decide what "hold" means for them.
 */
final class Guard {

	/**
	 * Name of the hidden field that carries the browser's answer.
	 */
	const FIELD = 'optikit_shield';

	/**
	 * Header that carries the answer on Store API checkout requests.
	 */
	const HEADER = 'X-OptiKit-Shield';

	/**
	 * Setting value of each form id (the `forms` setting).
	 */
	const FORM_SETTINGS = array(
		'comment'      => 'comments',
		'review'       => 'woo_reviews',
		'register'     => 'registration',
		'wc_register'  => 'woo_registration',
		'login'        => 'login',
		'lostpassword' => 'lost_password',
		'checkout'     => 'woo_checkout',
	);

	/**
	 * Module settings.
	 *
	 * @var array<string, mixed>
	 */
	private $settings;

	/**
	 * Creates the guard.
	 *
	 * @param array<string, mixed> $settings Module settings.
	 */
	public function __construct( array $settings ) {
		$this->settings = $settings;
	}

	/**
	 * A setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public function setting( string $key ) {
		return array_key_exists( $key, $this->settings ) ? $this->settings[ $key ] : null;
	}

	/**
	 * Strictness: relaxed, balanced or strict.
	 *
	 * @return string
	 */
	public function strictness(): string {
		$value = (string) $this->setting( 'strictness' );
		return isset( Scoring::THRESHOLDS[ $value ] ) ? $value : 'balanced';
	}

	/**
	 * Whether a form is protected (the `forms` setting).
	 *
	 * @param string $form Form id.
	 * @return bool
	 */
	public function protects( string $form ): bool {
		$forms = (array) $this->setting( 'forms' );
		return isset( self::FORM_SETTINGS[ $form ] ) && in_array( self::FORM_SETTINGS[ $form ], $forms, true );
	}

	/**
	 * Whether the current user skips every check: signed-in users who can
	 * moderate comments (administrators, editors, shop managers).
	 *
	 * @param string $form Form id.
	 * @return bool
	 */
	public static function bypass( string $form = '' ): bool {
		$bypass = is_user_logged_in() && current_user_can( 'moderate_comments' );
		/**
		 * Filters whether the current visitor skips Spam Shield.
		 *
		 * @param bool   $bypass Default: signed in and can moderate comments.
		 * @param string $form   Form id.
		 */
		return (bool) apply_filters( 'optikit_spam_shield_bypass', $bypass, $form );
	}

	/**
	 * Key of the challenge signatures and of the hashes (derived from the
	 * site's salts; never stored, never sent).
	 *
	 * @return string
	 */
	public static function key(): string {
		return hash_hmac( 'sha256', 'optikit-spam-shield-key', wp_salt( 'nonce' ) );
	}

	/**
	 * The visitor's IP address (REMOTE_ADDR; forwarded headers can be forged,
	 * so sites behind a proxy or CDN use the filter).
	 *
	 * @return string
	 */
	public static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		/**
		 * Filters the visitor IP address Spam Shield hashes for its limits.
		 *
		 * @param string $ip REMOTE_ADDR.
		 */
		return (string) apply_filters( 'optikit_spam_shield_client_ip', $ip );
	}

	/**
	 * Salted hash of an IP address (IPv6 by its /64 network, which one
	 * subscriber usually holds). The address itself is never stored.
	 *
	 * @param string $ip IP address ('' for the current visitor).
	 * @return string 32 hex characters.
	 */
	public static function ip_hash( string $ip = '' ): string {
		$ip = '' === $ip ? self::client_ip() : $ip;
		if ( false !== strpos( $ip, ':' ) ) {
			$packed = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input only returns false.
			if ( is_string( $packed ) && 16 === strlen( $packed ) ) {
				$ip = bin2hex( substr( $packed, 0, 8 ) ) . '::/64';
			}
		}
		return substr( hash_hmac( 'sha256', 'ip|' . $ip, self::key() ), 0, 32 );
	}

	/**
	 * Salted hash of any value (user names, content fingerprints).
	 *
	 * @param string $value Value.
	 * @return string 32 hex characters.
	 */
	public static function hash( string $value ): string {
		return substr( hash_hmac( 'sha256', 'v|' . $value, self::key() ), 0, 32 );
	}

	/**
	 * Name of the honeypot field: a plausible word and a suffix derived from
	 * the site key, so it differs per site but stays the same in cached pages.
	 * The words are not autofill categories of browsers.
	 *
	 * @return string
	 */
	public static function honeypot_name(): string {
		$hash  = hash_hmac( 'sha256', 'honeypot-name', self::key() );
		$words = array( 'website', 'homepage', 'weblink', 'portfolio' );
		return $words[ hexdec( substr( $hash, 0, 2 ) ) % count( $words ) ] . '_' . substr( $hash, 2, 6 );
	}

	/**
	 * Hidden markup added to a protected form: the honeypot (invisible, out
	 * of the tab order, hidden from assistive technology) and the empty
	 * answer field the script fills. The same for every visitor, so it is
	 * safe in cached pages.
	 *
	 * @param string $form Form id.
	 * @return string
	 */
	public static function fields_html( string $form ): string {
		$name = self::honeypot_name();
		$id   = 'optikit-' . $name . '-' . $form;
		return '<div class="optikit-shield" aria-hidden="true" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);clip-path:inset(50%);white-space:nowrap;">'
			. '<label for="' . esc_attr( $id ) . '">' . esc_html__( 'Leave this field empty', 'optikit' ) . '</label>'
			. '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" tabindex="-1" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-form-type="other">'
			. '</div>'
			. '<input type="hidden" name="' . esc_attr( self::FIELD ) . '" value="" data-optikit-shield="' . esc_attr( $form ) . '">';
	}

	/**
	 * Maximum age of a challenge in seconds.
	 *
	 * @return int
	 */
	public static function max_age(): int {
		/**
		 * Filters how long a Spam Shield challenge stays valid (seconds).
		 *
		 * @param int $seconds Default 7200 (2 hours); the script fetches a new one before it expires.
		 */
		return max( 300, (int) apply_filters( 'optikit_spam_shield_token_lifetime', 2 * HOUR_IN_SECONDS ) );
	}

	/**
	 * Proof-of-work difficulty for this site.
	 *
	 * @return int
	 */
	public function pow_bits(): int {
		/**
		 * Filters the proof-of-work difficulty (leading zero bits, 0–24).
		 *
		 * @param int    $bits       Default by strictness: 10 / 12 / 14.
		 * @param string $strictness Strictness.
		 */
		return max( 0, min( 24, (int) apply_filters( 'optikit_spam_shield_pow_bits', Scoring::pow_bits( $this->strictness() ), $this->strictness() ) ) );
	}

	/**
	 * Minimum seconds between loading a challenge and sending the form.
	 *
	 * @param string $form Form id.
	 * @return int
	 */
	public function min_seconds( string $form ): int {
		/**
		 * Filters the time trap: the fewest seconds a person needs to fill a form.
		 *
		 * @param int    $seconds Default by strictness: 2 / 3 / 5.
		 * @param string $form    Form id.
		 */
		return max( 0, (int) apply_filters( 'optikit_spam_shield_min_seconds', Scoring::min_seconds( $this->strictness() ), $form ) );
	}

	/**
	 * Scripts allowed in texts: the setting, or Latin plus the site
	 * language's script when it is empty.
	 *
	 * @return array<int, string>
	 */
	public function allowed_scripts(): array {
		$chosen = array_values( array_intersect( (array) $this->setting( 'allowed_scripts' ), array_keys( Scripts::PATTERNS ) ) );
		return array() === $chosen ? Scripts::for_locale( get_locale() ) : $chosen;
	}

	/**
	 * Evaluates one submission.
	 *
	 * Input keys (all optional): `answer` (string, null when the field was
	 * not sent at all), `honeypot` (string, null when not sent),
	 * `expect_honeypot` (bool), `text`, `name`, `email`, `url` (strings),
	 * `content` (bool: run the content checks), `duplicate` (bool),
	 * `uses` (int: how often one challenge may be used, default 1),
	 * `rate` (array{0: int limit, 1: int window} or null), `passed` (bool:
	 * a Turnstile challenge was passed), `extra` (array of reason => count
	 * found by the caller).
	 *
	 * @param string               $form  Form id.
	 * @param array<string, mixed> $input Input.
	 * @return array{form: string, reasons: array<string, int>, score: int, decision: string}
	 */
	public function evaluate( string $form, array $input ): array {
		$reasons = isset( $input['extra'] ) && is_array( $input['extra'] ) ? $input['extra'] : array();
		$add     = static function ( string $reason, int $count = 1 ) use ( &$reasons ): void {
			$reasons[ $reason ] = ( isset( $reasons[ $reason ] ) ? $reasons[ $reason ] : 0 ) + $count;
		};

		// 1. Bot signals: challenge answer (signature, time trap, proof-of-work, reuse) and honeypot.
		$answer = isset( $input['answer'] ) && is_string( $input['answer'] ) ? $input['answer'] : '';
		$check  = Token::verify( $answer, self::key(), $form, time(), $this->min_seconds( $form ), self::max_age(), min( 8, $this->pow_bits() ) );
		foreach ( $check['reasons'] as $reason ) {
			$add( $reason );
		}
		if ( '' !== $check['nonce'] && ! array_intersect( $check['reasons'], array( 'bad_token', 'expired_token', 'bad_pow' ) ) ) {
			$uses = Store::hit( 'nonce:' . $check['nonce'], self::max_age() + 120 );
			if ( $uses > max( 1, isset( $input['uses'] ) ? (int) $input['uses'] : 1 ) ) {
				$add( 'reused_token' );
			}
		}
		$honeypot = array_key_exists( 'honeypot', $input ) ? $input['honeypot'] : null;
		if ( null === $honeypot ) {
			if ( ! empty( $input['expect_honeypot'] ) ) {
				$add( 'honeypot_missing' );
			}
		} elseif ( '' !== trim( (string) $honeypot ) ) {
			$add( 'honeypot' );
		}

		// 2. Content signals.
		$text = isset( $input['text'] ) ? (string) $input['text'] : '';
		$all  = trim( $text . ' ' . ( isset( $input['name'] ) ? (string) $input['name'] : '' ) . ' ' . ( isset( $input['url'] ) ? (string) $input['url'] : '' ) );
		if ( ! empty( $input['content'] ) ) {
			$extra_links = Content::link_count( $text ) - Scoring::free_links( $this->strictness() );
			if ( $extra_links > 0 ) {
				$add( 'links', $extra_links );
			}
			if ( Content::has_bbcode( $all ) ) {
				$add( 'bbcode' );
			}
			$blocked = Content::blocked_words( $all . ' ' . ( isset( $input['email'] ) ? (string) $input['email'] : '' ), Content::word_list( (string) $this->setting( 'blocked_words' ) ) );
			if ( $blocked > 0 ) {
				$add( 'blocked_word', $blocked );
			}
			$words = trim( $text . ' ' . ( isset( $input['name'] ) ? (string) $input['name'] : '' ) );
			if ( Scripts::foreign_share( $words, $this->allowed_scripts() ) > 0.5 ) {
				$add( 'foreign_script' );
			}
			$email = isset( $input['email'] ) ? (string) $input['email'] : '';
			if ( '' !== $email && true === $this->setting( 'disposable_emails' ) && Disposable::is_disposable( $email ) ) {
				$add( 'disposable_email' );
			}
		}
		if ( ! empty( $input['duplicate'] ) ) {
			$fingerprint = Content::fingerprint( $text );
			if ( '' !== $fingerprint && Store::count( 'dup:' . self::hash( $fingerprint ) ) > 0 ) {
				$add( 'duplicate' );
			}
		}

		// 3. Rate limit per hashed IP address and form.
		if ( isset( $input['rate'] ) && is_array( $input['rate'] ) && count( $input['rate'] ) >= 2 ) {
			$hits = Store::hit( 'rate:' . $form . ':' . self::ip_hash(), (int) $input['rate'][1] );
			if ( $hits > max( 1, (int) $input['rate'][0] ) ) {
				$add( 'rate_limit' );
			}
		}

		// 4. A passed Turnstile challenge cancels the bot signals.
		if ( ! empty( $input['passed'] ) ) {
			$reasons = Scoring::without_bot_reasons( $reasons );
		}

		return $this->decide( $form, $reasons );
	}

	/**
	 * Scores reasons and decides, with the developer filters.
	 *
	 * @param string             $form    Form id.
	 * @param array<string, int> $reasons Reasons.
	 * @return array{form: string, reasons: array<string, int>, score: int, decision: string}
	 */
	public function decide( string $form, array $reasons ): array {
		/**
		 * Filters the points of each Spam Shield reason.
		 *
		 * @param array<string, int> $weights Reason code => points (Scoring::WEIGHTS).
		 * @param string             $form    Form id.
		 */
		$weights = (array) apply_filters( 'optikit_spam_shield_weights', Scoring::WEIGHTS, $form );
		$score   = Scoring::score( $reasons, array_map( 'intval', $weights ) );
		/**
		 * Filters the score of a submission.
		 *
		 * @param int                $score   Score.
		 * @param array<string, int> $reasons Reason code => count.
		 * @param string             $form    Form id.
		 */
		$score = max( 0, (int) apply_filters( 'optikit_spam_shield_score', $score, $reasons, $form ) );
		/**
		 * Filters the hold and reject thresholds.
		 *
		 * @param array{hold: int, reject: int} $thresholds By strictness (relaxed 60/100, balanced 40/80, strict 30/60).
		 * @param string                        $form       Form id.
		 * @param string                        $strictness Strictness.
		 */
		$defaults   = Scoring::thresholds( $this->strictness() );
		$filtered   = array_merge( $defaults, (array) apply_filters( 'optikit_spam_shield_thresholds', $defaults, $form, $this->strictness() ) );
		$thresholds = array(
			'hold'   => (int) $filtered['hold'],
			'reject' => (int) $filtered['reject'],
		);
		$decision   = Scoring::decide( $score, $thresholds );
		/**
		 * Filters the decision for a submission.
		 *
		 * @param string             $decision allow | hold | reject.
		 * @param string             $form     Form id.
		 * @param int                $score    Score.
		 * @param array<string, int> $reasons  Reason code => count.
		 */
		$decision = (string) apply_filters( 'optikit_spam_shield_decision', $decision, $form, $score, $reasons );
		if ( ! in_array( $decision, array( 'allow', 'hold', 'reject' ), true ) ) {
			$decision = 'allow';
		}
		return array(
			'form'     => $form,
			'reasons'  => $reasons,
			'score'    => $score,
			'decision' => $decision,
		);
	}

	/**
	 * Reports the outcome of a submission: fires `optikit_spam_shield_verdict`
	 * (an add-on can log it; the free plugin keeps no log, owner decision
	 * 2027-01-01) and counts blocked submissions for the module card.
	 *
	 * @param array{form: string, reasons: array<string, int>, score: int, decision: string} $verdict Verdict.
	 * @param string                                                                         $action  allowed | rejected | spam | held | challenged | flagged | locked.
	 * @return void
	 */
	public static function report( array $verdict, string $action ): void {
		if ( in_array( $action, Store::BLOCKED, true ) ) {
			Store::count_blocked();
		}
		/**
		 * Fires after every Spam Shield decision, also for allowed submissions.
		 * No personal data is passed: the IP address only as a salted hash.
		 *
		 * @param string $action  allowed | rejected | spam | held | challenged | flagged | locked.
		 * @param array  $context form (id), score (int), reasons (code => count), decision (allow | hold | reject), ip_hash (32 hex), time (Unix).
		 */
		do_action(
			'optikit_spam_shield_verdict',
			$action,
			array(
				'form'     => $verdict['form'],
				'score'    => $verdict['score'],
				'reasons'  => $verdict['reasons'],
				'decision' => $verdict['decision'],
				'ip_hash'  => self::ip_hash(),
				'time'     => time(),
			)
		);
	}

	/**
	 * Remembers a text for duplicate detection (24 hours).
	 *
	 * @param string $text Text.
	 * @return void
	 */
	public static function remember( string $text ): void {
		$fingerprint = Content::fingerprint( $text );
		if ( '' !== $fingerprint ) {
			Store::set( 'dup:' . self::hash( $fingerprint ), 1, DAY_IN_SECONDS );
		}
	}
}
