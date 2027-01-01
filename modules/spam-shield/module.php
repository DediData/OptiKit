<?php
/**
 * Spam Shield: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'spam-shield',
	'class'    => 'Optikit\\Modules\\Spam_Shield',
	'file'     => __DIR__ . '/class-spam-shield.php',
	'category' => 'security',
	// Comment and login forms (front end, wp-login.php), the challenge and comment endpoints (REST), checkout (wc-ajax, Store API), cleanup (cron), unlock (WP-CLI).
	'contexts' => array( 'all' ),
	'version'  => '1.0.0',
	'docs_url' => 'https://github.com/DediData/OptiKit/blob/main/docs/adr/0060-spam-shield.md',
	'settings' => array(
		'strictness'           => array(
			'type'    => 'select',
			'choices' => array( 'relaxed', 'balanced', 'strict' ),
			'default' => 'balanced',
		),
		'forms'                => array(
			'type'    => 'multiselect',
			'choices' => array( 'comments', 'registration', 'login', 'lost_password', 'woo_registration', 'woo_reviews', 'woo_checkout' ),
			'default' => array( 'comments', 'registration', 'login', 'lost_password', 'woo_registration', 'woo_reviews', 'woo_checkout' ),
		),
		'suspicious_comments'  => array(
			'type'    => 'select',
			'choices' => array( 'hold', 'spam' ),
			'default' => 'hold',
		),
		'allowed_scripts'      => array(
			'type'    => 'multiselect',
			'choices' => array( 'latin', 'arabic', 'cyrillic', 'greek', 'hebrew', 'armenian', 'georgian', 'devanagari', 'bengali', 'tamil', 'thai', 'han', 'japanese', 'hangul', 'ethiopic' ),
			'default' => array(),
			'section' => 'content',
		),
		'blocked_words'        => array(
			'type'       => 'textarea',
			'max_length' => 5000,
			'rows'       => 4,
			'section'    => 'content',
		),
		'disposable_emails'    => array(
			'type'    => 'bool',
			'default' => true,
			'section' => 'content',
		),
		'rate_limit'           => array(
			'type'    => 'int',
			'default' => 10,
			'min'     => 1,
			'max'     => 1000,
			'section' => 'limits',
		),
		'login_attempts'       => array(
			'type'    => 'int',
			'default' => 5,
			'min'     => 3,
			'max'     => 100,
			'section' => 'limits',
		),
		'login_lockout'        => array(
			'type'    => 'int',
			'default' => 15,
			'min'     => 1,
			'max'     => 1440,
			'section' => 'limits',
		),
		'checkout_failed'      => array(
			'type'    => 'int',
			'default' => 5,
			'min'     => 1,
			'max'     => 100,
			'section' => 'limits',
		),
		'turnstile'            => array(
			'type'    => 'bool',
			'default' => false,
			'section' => 'turnstile',
		),
		'turnstile_site_key'   => array(
			'type'       => 'string',
			'max_length' => 100,
			'dir'        => 'ltr',
			'section'    => 'turnstile',
			'show_if'    => array( 'turnstile' => true ),
		),
		'turnstile_secret_key' => array(
			'type'    => 'secret',
			'section' => 'turnstile',
			'show_if' => array( 'turnstile' => true ),
		),
	),
	// Card extras (R144): blocked submissions of the last 30 days while on; other active anti-spam plugins (R145), also while off.
	'card'     => static function ( bool $enabled = true ): array {
		$card  = array();
		$found = \Optikit\Spam_Shield\Overlap::active();
		if ( array() !== $found ) {
			$card['note'] = \Optikit\Spam_Shield\Overlap::message( $found );
			if ( current_user_can( 'activate_plugins' ) ) {
				$card['links'] = array(
					array(
						'label' => __( 'Review plugins', 'optikit' ),
						'url'   => admin_url( 'plugins.php' ),
					),
				);
			}
		}
		if ( ! $enabled ) {
			return $card;
		}
		if ( defined( 'OPTIKIT_SPAM_SHIELD_DISABLE' ) && OPTIKIT_SPAM_SHIELD_DISABLE ) {
			$card['text'] = __( 'Paused by OPTIKIT_SPAM_SHIELD_DISABLE in wp-config.php.', 'optikit' );
			return $card;
		}
		$blocked = \Optikit\Spam_Shield\Store::blocked( 30 );
		/* translators: %s: number of blocked submissions. */
		$card['text'] = sprintf( _n( '%s submission blocked in the last 30 days.', '%s submissions blocked in the last 30 days.', $blocked, 'optikit' ), number_format_i18n( $blocked ) );
		return $card;
	},
	'labels'   => static function (): array {
		return array(
			'name'         => __( 'Spam Shield', 'optikit' ),
			'description'  => __( 'Stops spam and bots on comments, registration, login, lost password and WooCommerce registration, reviews and checkout, without puzzles for real visitors: a hidden trap field, a time check and a tiny browser challenge, plus content checks and rate limits. Works with page caching. No external service, no cookies.', 'optikit' ),
			'settings'     => array(
				'strictness'           => __( 'Strictness', 'optikit' ),
				'forms'                => __( 'Protected forms', 'optikit' ),
				'suspicious_comments'  => __( 'Suspicious comments and reviews', 'optikit' ),
				'allowed_scripts'      => __( 'Expected writing systems', 'optikit' ),
				'blocked_words'        => __( 'Blocked words', 'optikit' ),
				'disposable_emails'    => __( 'Treat disposable e-mail addresses as suspicious', 'optikit' ),
				'rate_limit'           => __( 'Submissions per form from one IP address in 10 minutes', 'optikit' ),
				'login_attempts'       => __( 'Failed logins before a pause', 'optikit' ),
				'login_lockout'        => __( 'Pause after failed logins (minutes)', 'optikit' ),
				'checkout_failed'      => __( 'Failed orders from one IP address per hour before checkout is paused', 'optikit' ),
				'turnstile'            => __( 'Ask suspicious visitors to pass Cloudflare Turnstile', 'optikit' ),
				'turnstile_site_key'   => __( 'Turnstile site key', 'optikit' ),
				'turnstile_secret_key' => __( 'Turnstile secret key', 'optikit' ),
			),
			'choices'      => array(
				'strictness'          => array(
					'relaxed'  => __( 'Relaxed: block only clear bots', 'optikit' ),
					'balanced' => __( 'Balanced (recommended)', 'optikit' ),
					'strict'   => __( 'Strict: hold anything unusual', 'optikit' ),
				),
				'forms'               => array(
					'comments'         => __( 'Comments', 'optikit' ),
					'registration'     => __( 'Registration', 'optikit' ),
					'login'            => __( 'Login', 'optikit' ),
					'lost_password'    => __( 'Lost password', 'optikit' ),
					'woo_registration' => __( 'WooCommerce account registration', 'optikit' ),
					'woo_reviews'      => __( 'WooCommerce product reviews', 'optikit' ),
					'woo_checkout'     => __( 'WooCommerce checkout (card testing)', 'optikit' ),
				),
				'suspicious_comments' => array(
					'hold' => __( 'Hold for moderation', 'optikit' ),
					'spam' => __( 'Mark as spam', 'optikit' ),
				),
				'allowed_scripts'     => array(
					'latin'      => __( 'Latin', 'optikit' ),
					'arabic'     => __( 'Arabic script (Persian, Arabic, Urdu…)', 'optikit' ),
					'cyrillic'   => __( 'Cyrillic', 'optikit' ),
					'greek'      => __( 'Greek', 'optikit' ),
					'hebrew'     => __( 'Hebrew', 'optikit' ),
					'armenian'   => __( 'Armenian', 'optikit' ),
					'georgian'   => __( 'Georgian', 'optikit' ),
					'devanagari' => __( 'Devanagari', 'optikit' ),
					'bengali'    => __( 'Bengali', 'optikit' ),
					'tamil'      => __( 'Tamil', 'optikit' ),
					'thai'       => __( 'Thai', 'optikit' ),
					'han'        => __( 'Chinese characters (Han)', 'optikit' ),
					'japanese'   => __( 'Japanese kana', 'optikit' ),
					'hangul'     => __( 'Korean (Hangul)', 'optikit' ),
					'ethiopic'   => __( 'Ethiopic', 'optikit' ),
				),
			),
			'help'         => array(
				'strictness'           => __( 'Each check adds points. Balanced holds a submission from 40 points and refuses it from 80; Relaxed uses 60 and 100, Strict 30 and 60. Login is never refused by points, only paused after repeated failed attempts.', 'optikit' ),
				'forms'                => __( 'WooCommerce forms are protected only while WooCommerce is active. Administrators, editors and shop managers are never checked.', 'optikit' ),
				'suspicious_comments'  => __( 'For comments between the hold and refuse thresholds. Clear bots are refused either way.', 'optikit' ),
				'allowed_scripts'      => __( 'Comments and names written mostly in other writing systems are suspicious. Leave all unticked to use Latin plus the script of the site language.', 'optikit' ),
				'blocked_words'        => __( 'One word or phrase per line, matched as whole words in any letter case, in comments, reviews, names, e-mail addresses and user names.', 'optikit' ),
				'disposable_emails'    => __( 'Uses a list of throw-away mail domains bundled with the plugin; nothing is looked up online.', 'optikit' ),
				'rate_limit'           => __( 'IP addresses are stored only as salted hashes and counters expire by themselves.', 'optikit' ),
				'login_attempts'       => __( 'Counted per IP address and user name, so an attacker cannot lock you out from another network. An IP address that fails four times as often with any user names is paused too.', 'optikit' ),
				'login_lockout'        => __( 'Pauses end by themselves. To lift them now: wp optikit spam-shield unlock. To turn the whole module off from wp-config.php: define( \'OPTIKIT_SPAM_SHIELD_DISABLE\', true );', 'optikit' ),
				'checkout_failed'      => __( 'Stops card testing: after this many declined payments from one IP address in an hour, its checkout attempts are refused for the rest of the hour.', 'optikit' ),
				'turnstile'            => __( 'Only visitors whose submission would be held see the challenge, on comments, reviews, registration and lost password. Their browser then connects to Cloudflare (see the plugin\'s readme). Off by default.', 'optikit' ),
				'turnstile_secret_key' => __( 'Stored encrypted. You can also define OPTIKIT_SPAM_SHIELD_TURNSTILE_SECRET in wp-config.php instead.', 'optikit' ),
			),
			'placeholders' => array(
				'blocked_words' => __( "casino\ncheap pills", 'optikit' ),
			),
			'sections'     => array(
				'content'   => __( 'Content checks', 'optikit' ),
				'limits'    => __( 'Rate limits', 'optikit' ),
				'turnstile' => __( 'Cloudflare Turnstile (optional)', 'optikit' ),
			),
		);
	},
);
