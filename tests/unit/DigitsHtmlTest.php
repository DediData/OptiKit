<?php
/**
 * Digits::html(): converters touch text nodes only (ADR-0024).
 *
 * Kept because the bug it pins was real and silent (1.14.0, review M6): a ">"
 * inside a quoted attribute value ended the tag early, so the rest of the
 * tag was converted and image URLs got Persian digits (broken images), and
 * the ZWNJ fixer changed alt texts.
 *
 * @package Optikit
 */

namespace Optikit\Tests\Unit;

use Optikit\I18n\Digits;
use PHPUnit\Framework\TestCase;

final class DigitsHtmlTest extends TestCase {

	/**
	 * Persian digits converter.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function persian( string $html ): string {
		return Digits::html( $html, array( Digits::class, 'to_persian' ) );
	}

	public function test_greater_than_inside_attributes_keeps_the_tag(): void {
		$img = '<img alt="a > b 12" src="/wp-content/uploads/2024/01/x-300x200.jpg">';
		$this->assertSame( $img . ' ۱۲', self::persian( $img . ' 12' ) );
		$single = "<a title='x > 3' href=\"/?p=123\" data-json='{\"a\":1}'>page 4</a>";
		$this->assertSame( "<a title='x > 3' href=\"/?p=123\" data-json='{\"a\":1}'>page ۴</a>", self::persian( $single ) );
	}

	public function test_lone_less_than_is_text(): void {
		$this->assertSame( 'a < b ۲ <b>۳</b>', self::persian( 'a < b 2 <b>3</b>' ) );
	}

	public function test_raw_elements_comments_and_entities_are_kept(): void {
		$html = '<p>1</p><pre>2</pre><code>3</code><script>var a = 4 > 1;</script><!-- 5 -->&#8211;&amp;6';
		$this->assertSame( '<p>۱</p><pre>2</pre><code>3</code><script>var a = 4 > 1;</script><!-- 5 -->&#8211;&amp;۶', self::persian( $html ) );
	}

	public function test_urls_and_emails_in_text_are_kept(): void {
		$this->assertSame( 'see https://example.com/2024 and me@example.com ۷', self::persian( 'see https://example.com/2024 and me@example.com 7' ) );
	}

	public function test_unbalanced_quote_falls_back_to_the_first_greater_than(): void {
		$this->assertSame( '<p data-x=it\'s>۱</p>', self::persian( '<p data-x=it\'s>1</p>' ) );
	}
}
