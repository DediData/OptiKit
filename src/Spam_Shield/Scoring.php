<?php
/**
 * Spam Shield: points per signal, thresholds per strictness, decisions (R139, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every check adds a reason (code => count); the reasons add up to a score;
 * the score and the strictness decide allow, hold or reject. Pure: the
 * filters that change weights and thresholds are applied by Guard.
 */
final class Scoring {

	/**
	 * Points of one occurrence of each reason.
	 */
	const WEIGHTS = array(
		// Bot signals.
		'honeypot'         => 100,
		'honeypot_missing' => 45,
		'no_token'         => 35,
		'bad_token'        => 60,
		'expired_token'    => 25,
		'reused_token'     => 60,
		'too_fast'         => 40,
		'bad_pow'          => 60,
		// Content signals.
		'links'            => 15,
		'bbcode'           => 40,
		'duplicate'        => 50,
		'blocked_word'     => 60,
		'foreign_script'   => 35,
		'disposable_email' => 45,
		// Limits and challenges.
		'rate_limit'       => 100,
		'card_testing'     => 100,
		'captcha_failed'   => 100,
	);

	/**
	 * Highest points one reason may add however often it occurs.
	 */
	const CAPS = array(
		'links'        => 45,
		'blocked_word' => 120,
	);

	/**
	 * Reasons a passed Cloudflare Turnstile challenge cancels (it proves a
	 * browser with a person, not that the content is welcome).
	 */
	const BOT_REASONS = array( 'honeypot_missing', 'no_token', 'bad_token', 'expired_token', 'reused_token', 'too_fast', 'bad_pow' );

	/**
	 * Hold and reject thresholds per strictness.
	 */
	const THRESHOLDS = array(
		'relaxed'  => array(
			'hold'   => 60,
			'reject' => 100,
		),
		'balanced' => array(
			'hold'   => 40,
			'reject' => 80,
		),
		'strict'   => array(
			'hold'   => 30,
			'reject' => 60,
		),
	);

	/**
	 * Score of a set of reasons.
	 *
	 * @param array<string, int> $reasons Reason code => count.
	 * @param array<string, int> $weights Points per reason (default WEIGHTS).
	 * @return int
	 */
	public static function score( array $reasons, array $weights = self::WEIGHTS ): int {
		$score = 0;
		foreach ( $reasons as $reason => $count ) {
			if ( $count <= 0 || ! isset( $weights[ $reason ] ) ) {
				continue;
			}
			$points = (int) $weights[ $reason ] * (int) $count;
			if ( isset( self::CAPS[ $reason ] ) ) {
				$points = min( self::CAPS[ $reason ], $points );
			}
			$score += max( 0, $points );
		}
		return $score;
	}

	/**
	 * Thresholds of a strictness (balanced for an unknown value).
	 *
	 * @param string $strictness relaxed | balanced | strict.
	 * @return array{hold: int, reject: int}
	 */
	public static function thresholds( string $strictness ): array {
		return isset( self::THRESHOLDS[ $strictness ] ) ? self::THRESHOLDS[ $strictness ] : self::THRESHOLDS['balanced'];
	}

	/**
	 * The decision for a score.
	 *
	 * @param int                           $score      Score.
	 * @param array{hold: int, reject: int} $thresholds Thresholds.
	 * @return string allow | hold | reject
	 */
	public static function decide( int $score, array $thresholds ): string {
		if ( $score >= $thresholds['reject'] ) {
			return 'reject';
		}
		if ( $score >= $thresholds['hold'] ) {
			return 'hold';
		}
		return 'allow';
	}

	/**
	 * The reasons without the bot signals (after a passed challenge).
	 *
	 * @param array<string, int> $reasons Reasons.
	 * @return array<string, int>
	 */
	public static function without_bot_reasons( array $reasons ): array {
		return array_diff_key( $reasons, array_flip( self::BOT_REASONS ) );
	}

	/**
	 * Proof-of-work difficulty (leading zero bits of SHA-256) per strictness.
	 * About 2^bits hashes on average: 4,096 (balanced) take roughly 0.1 to
	 * 0.3 s with Web Crypto on a normal device.
	 *
	 * @param string $strictness Strictness.
	 * @return int
	 */
	public static function pow_bits( string $strictness ): int {
		$bits = array(
			'relaxed'  => 10,
			'balanced' => 12,
			'strict'   => 14,
		);
		return isset( $bits[ $strictness ] ) ? $bits[ $strictness ] : 12;
	}

	/**
	 * Minimum seconds between loading a form's challenge and sending it.
	 *
	 * @param string $strictness Strictness.
	 * @return int
	 */
	public static function min_seconds( string $strictness ): int {
		$seconds = array(
			'relaxed'  => 2,
			'balanced' => 3,
			'strict'   => 5,
		);
		return isset( $seconds[ $strictness ] ) ? $seconds[ $strictness ] : 3;
	}

	/**
	 * Links allowed in one text before each further link adds points.
	 *
	 * @param string $strictness Strictness.
	 * @return int
	 */
	public static function free_links( string $strictness ): int {
		$links = array(
			'relaxed'  => 3,
			'balanced' => 2,
			'strict'   => 1,
		);
		return isset( $links[ $strictness ] ) ? $links[ $strictness ] : 2;
	}
}
