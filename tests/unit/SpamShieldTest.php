<?php
/**
 * Pure parts of Spam Shield (ADR-0060): scoring and decisions, writing
 * system detection, content checks and the signed challenge.
 *
 * Kept because these decide whether a real person's comment, registration
 * or order is refused: a changed weight, threshold, regular expression or
 * signature check changes that silently.
 *
 * @package Optikit
 */

namespace Optikit\Tests\Unit;

use Optikit\Spam_Shield\Content;
use Optikit\Spam_Shield\Scoring;
use Optikit\Spam_Shield\Scripts;
use Optikit\Spam_Shield\Token;
use Optikit\Spam_Shield\Turnstile;
use PHPUnit\Framework\TestCase;

final class SpamShieldTest extends TestCase {

	public function test_scores_caps_and_decisions(): void {
		$this->assertSame( 0, Scoring::score( array() ) );
		$this->assertSame( 80, Scoring::score( array( 'no_token' => 1, 'honeypot_missing' => 1 ) ), 'a direct bot post' );
		$this->assertSame( 45, Scoring::score( array( 'links' => 10 ) ), 'links are capped' );
		$this->assertSame( 0, Scoring::score( array( 'unknown' => 3, 'links' => 0 ) ) );
		$balanced = Scoring::thresholds( 'balanced' );
		$this->assertSame( 'allow', Scoring::decide( 35, $balanced ), 'no script alone is allowed' );
		$this->assertSame( 'hold', Scoring::decide( 40, $balanced ) );
		$this->assertSame( 'reject', Scoring::decide( 80, $balanced ) );
		$this->assertSame( 'hold', Scoring::decide( 80, Scoring::thresholds( 'relaxed' ) ) );
		$this->assertSame( 'hold', Scoring::decide( 35, Scoring::thresholds( 'strict' ) ) );
		$this->assertSame( $balanced, Scoring::thresholds( 'nonsense' ) );
		$this->assertSame( array( 'blocked_word' => 1 ), Scoring::without_bot_reasons( array( 'no_token' => 1, 'too_fast' => 1, 'blocked_word' => 1 ) ) );
		$this->assertSame( 12, Scoring::pow_bits( 'balanced' ) );
		$this->assertLessThan( Scoring::pow_bits( 'strict' ), Scoring::pow_bits( 'relaxed' ) );
	}

	public function test_scripts(): void {
		$this->assertSame( array( 'latin', 'arabic' ), Scripts::for_locale( 'fa_IR' ) );
		$this->assertSame( array( 'latin' ), Scripts::for_locale( 'en_US' ) );
		$this->assertSame( array( 'latin', 'han', 'japanese' ), Scripts::for_locale( 'ja' ) );
		$persian = 'این مقاله بسیار مفید بود، ممنون از شما';
		$this->assertSame( 0.0, Scripts::foreign_share( $persian, Scripts::for_locale( 'fa_IR' ) ) );
		$this->assertGreaterThan( 0.9, Scripts::foreign_share( $persian, Scripts::for_locale( 'en_US' ) ) );
		$this->assertSame( 0.0, Scripts::foreign_share( 'Привет', array( 'latin' ) ), 'too short to judge' );
		$this->assertLessThan( 0.5, Scripts::foreign_share( 'Great WordPress article, thanks! 很好', array( 'latin' ) ) );
		$counts = Scripts::counts( 'abc Ωμέγα 日本 ひらがな' );
		$this->assertSame( 3, $counts['latin'] );
		$this->assertSame( 5, $counts['greek'] );
		$this->assertSame( 2, $counts['han'] );
		$this->assertSame( 4, $counts['japanese'] );
	}

	public function test_content_checks(): void {
		$this->assertSame( 3, Content::link_count( 'see http://a.example and https://b.example or www.c.example, not mail@www.x' ) );
		$this->assertTrue( Content::has_bbcode( 'Buy [URL=http://x]now[/URL]' ) );
		$this->assertTrue( Content::has_bbcode( '[img]x.png[/img]' ) );
		$this->assertFalse( Content::has_bbcode( 'array[0] and [note]' ) );
		$words = Content::word_list( "  Casino \n\ncheap   pills\ncasino\nکازینو" );
		$this->assertSame( array( 'casino', 'cheap pills', 'کازینو' ), $words );
		$this->assertSame( 2, Content::blocked_words( 'Best CASINO and cheap  pills', $words ) );
		$this->assertSame( 0, Content::blocked_words( 'casinos are whole words only? occasional', array( 'casino' ) ) );
		$this->assertSame( 1, Content::blocked_words( 'بهترین کازینو آنلاین', $words ) );
		$this->assertSame( Content::fingerprint( 'Hello, World! This is a long comment.' ), Content::fingerprint( 'hello world   this is a LONG comment' ) );
		$this->assertSame( '', Content::fingerprint( 'Thanks!' ) );
		$this->assertSame( 'mailinator.com', Content::email_domain( 'Bot@Mailinator.COM' ) );
		$list = array( 'mailinator.com' => true );
		$this->assertTrue( Content::is_listed( 'mailinator.com', $list ) );
		$this->assertTrue( Content::is_listed( 'eu.mailinator.com', $list ) );
		$this->assertFalse( Content::is_listed( 'notmailinator.com', $list ) );
		$this->assertFalse( Content::is_listed( 'com', $list ) );
	}

	public function test_challenge_token(): void {
		$key       = 'unit-key';
		$now       = 1800000000;
		$challenge = Token::issue( $key, 'comment', $now - 10, 8 );
		$answer    = Token::solve( $challenge );
		$this->assertNotSame( '', $answer );
		$this->assertSame( array(), Token::verify( $answer, $key, 'comment', $now, 3, 7200, 8 )['reasons'] );
		$this->assertSame( 16, strlen( Token::verify( $answer, $key, 'comment', $now, 3, 7200, 8 )['nonce'] ) );
		$this->assertSame( array( 'too_fast' ), Token::verify( $answer, $key, 'comment', $now - 8, 3, 7200, 8 )['reasons'] );
		$this->assertSame( array( 'expired_token' ), Token::verify( $answer, $key, 'comment', $now + 8000, 3, 7200, 8 )['reasons'] );
		$this->assertSame( array( 'bad_token' ), Token::verify( $answer, 'other-key', 'comment', $now, 3, 7200, 8 )['reasons'] );
		$this->assertSame( array( 'bad_token' ), Token::verify( $answer, $key, 'review', $now, 3, 7200, 8 )['reasons'] );
		$this->assertSame( array( 'bad_token' ), Token::verify( $answer, $key, 'comment', $now, 3, 7200, 12 )['reasons'], 'too easy for the current difficulty' );
		$this->assertSame( array( 'bad_token' ), Token::verify( $answer, $key, 'comment', $now - 100, 0, 7200, 8 )['reasons'], 'issued in the future' );
		$this->assertSame( array( 'no_token' ), Token::verify( '', $key, 'comment', $now, 3, 7200, 8 )['reasons'] );
		$this->assertSame( array( 'bad_token' ), Token::verify( $challenge, $key, 'comment', $now, 3, 7200, 8 )['reasons'], 'unsolved' );
		// A counter that does not solve it.
		list( $body, $counter ) = explode( '~', $answer );
		for ( $wrong = 0; $wrong < 100000; $wrong++ ) {
			if ( Token::zero_bits( hash( 'sha256', $body . ':' . $wrong, true ) ) < 8 ) {
				break;
			}
		}
		$this->assertSame( array( 'bad_pow' ), Token::verify( $body . '~' . $wrong, $key, 'comment', $now, 3, 7200, 8 )['reasons'] );
		$this->assertSame( 12, Token::zero_bits( "\x00\x0f\xff" ) );
		$this->assertSame( 0, Token::zero_bits( "\x80" ) );
	}

	public function test_turnstile_repost_fields(): void {
		$this->assertSame(
			array(
				'author'        => 'Jane',
				'items[0]'      => 'a',
				'items[1]'      => 'b',
				'meta[x][y]'    => '1',
				'optikit_field' => '',
			),
			Turnstile::flatten(
				array(
					'author'        => 'Jane',
					'items'         => array( 'a', 'b' ),
					'meta'          => array( 'x' => array( 'y' => 1 ) ),
					'optikit_field' => '',
					'object'        => null,
				)
			)
		);
	}
}
