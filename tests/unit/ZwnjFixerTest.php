<?php
/**
 * Persian ZWNJ fixer rules (ADR-0031, ADR-0051).
 *
 * Kept because each rule is a regular expression over Persian text where a
 * false positive silently shows visitors a wrong word: the list below pins
 * what must change and what must not.
 *
 * @package Optikit
 */

namespace Optikit\Tests\Unit;

use Optikit\Modules\Persian_Zwnj_Fixer;
use PHPUnit\Framework\TestCase;

final class ZwnjFixerTest extends TestCase {

	const ALL = array( 'prefixes', 'plurals', 'comparatives', 'endings', 'cleanup' );

	public static function setUpBeforeClass(): void {
		if ( ! class_exists( Persian_Zwnj_Fixer::class, false ) ) {
			require_once dirname( __DIR__, 2 ) . '/src/Core/Module.php';
			require_once dirname( __DIR__, 2 ) . '/modules/persian-zwnj-fixer/class-persian-zwnj-fixer.php';
		}
	}

	public function test_fixes(): void {
		$z     = "\u{200C}";
		$cases = array(
			'می شود'      => 'می' . $z . 'شود',
			'نمی توان'    => 'نمی' . $z . 'توان',
			'مي شود'      => 'مي' . $z . 'شود',
			'کتاب ها'     => 'کتاب' . $z . 'ها',
			'کتاب های من' => 'کتاب' . $z . 'های من',
			'بزرگ تر'     => 'بزرگ' . $z . 'تر',
			'رفته ام'     => 'رفته' . $z . 'ام',
			'خانه ' . $z . ' ها' => 'خانه' . $z . 'ها',
		);
		foreach ( $cases as $in => $out ) {
			$this->assertSame( $out, Persian_Zwnj_Fixer::fix( $in, self::ALL ), $in );
		}
	}

	public function test_no_false_positives(): void {
		foreach ( array( 'جام می ناب', 'می کهنه', 'abc ها', 'سلام 12' ) as $text ) {
			$this->assertSame( $text, Persian_Zwnj_Fixer::fix( $text, self::ALL ), $text );
		}
	}

	public function test_comparatives_are_off_by_default(): void {
		$meta = require dirname( __DIR__, 2 ) . '/modules/persian-zwnj-fixer/module.php';
		$this->assertNotContains( 'comparatives', $meta['settings']['rules']['default'] );
		$this->assertSame( 'دستمال تر', Persian_Zwnj_Fixer::fix( 'دستمال تر', $meta['settings']['rules']['default'] ) );
	}
}
