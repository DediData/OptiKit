<?php
/**
 * Persian Date (Jalali) shortcode module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use DateTimeImmutable;
use Optikit\Core\Module;
use Optikit\I18n\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode [optikit_jalali_date] (moved from OptiKit Pro, ADR-0029), built
 * on the core Jalali engine (ADR-0023).
 *
 * Attributes:
 * - date:    now (default) | post | modified | YYYY-MM-DD | YYYY-MM-DD HH:MM (Gregorian, site timezone; must be a real date)
 * - pattern: ICU date pattern (letters, spaces and / - . , :), default from the module settings
 * - digits:  persian | latin, default from the module settings
 *
 * The output is `<time datetime="(ISO 8601)">text</time>`, escaped.
 */
final class Persian_Date extends Module {

	const SHORTCODE = 'optikit_jalali_date';

	const DEFAULT_PATTERN = 'd MMMM y';

	/**
	 * Adds the shortcode.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_shortcode( self::SHORTCODE, array( $this, 'render_shortcode' ) );
	}

	/**
	 * Whether a pattern only uses safe characters (ASCII letters, spaces, / - . , :).
	 *
	 * @param string $pattern ICU date pattern.
	 * @return bool
	 */
	public static function is_valid_pattern( string $pattern ): bool {
		return 1 === preg_match( '/^[A-Za-z \/\-.,:]{1,40}$/', $pattern );
	}

	/**
	 * Translates an ICU date pattern to the PHP date letters of
	 * Jalali::format(). Supported: y yy yyyy (year), M MM (month number),
	 * MMM+ and L (month name), d dd (day), E+ (weekday name), H HH, h hh,
	 * m mm, s ss, a. Other letters are dropped (as the Pro version did);
	 * spaces and / - . , : are kept.
	 *
	 * @param string $pattern ICU pattern (validated with is_valid_pattern()).
	 * @return string PHP date format.
	 */
	public static function icu_to_php( string $pattern ): string {
		$map = array(
			'M' => array(
				1 => 'n',
				2 => 'm',
			),
			'L' => array(
				1 => 'n',
				2 => 'm',
			),
			'd' => array(
				1 => 'j',
				2 => 'd',
			),
			'H' => array(
				1 => 'G',
				2 => 'H',
			),
			'h' => array(
				1 => 'g',
				2 => 'h',
			),
		);
		$out = preg_replace_callback(
			'/([A-Za-z])\1*/',
			static function ( array $found ) use ( $map ): string {
				$letter = $found[1];
				$length = strlen( $found[0] );
				switch ( $letter ) {
					case 'y':
						return 2 === $length ? 'y' : 'Y';
					case 'M':
					case 'L':
						return $length >= 3 ? 'F' : $map[ $letter ][ min( 2, $length ) ];
					case 'd':
					case 'H':
					case 'h':
						return $map[ $letter ][ min( 2, $length ) ];
					case 'E':
						return 'l';
					case 'm':
						return 'i';
					case 's':
						return 's';
					case 'a':
						return 'a';
					default:
						return '';
				}
			},
			$pattern
		);
		return trim( (string) $out );
	}

	/**
	 * Renders the shortcode.
	 *
	 * @param mixed $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ): string {
		$atts   = shortcode_atts(
			array(
				'date'    => 'now',
				'pattern' => (string) $this->setting( 'pattern' ),
				'digits'  => (string) $this->setting( 'digits' ),
			),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		$moment = $this->moment( (string) $atts['date'] );
		if ( null === $moment ) {
			return '';
		}
		$pattern = self::is_valid_pattern( (string) $atts['pattern'] ) ? (string) $atts['pattern'] : self::DEFAULT_PATTERN;
		$format  = self::icu_to_php( $pattern );
		if ( '' === $format ) {
			$format = self::icu_to_php( self::DEFAULT_PATTERN );
		}
		$text = Jalali::format( $format, $moment, $moment->getTimezone(), 'latin' !== $atts['digits'] );
		return sprintf(
			'<time class="optikit-jalali-date" datetime="%1$s">%2$s</time>',
			esc_attr( $moment->format( DATE_ATOM ) ),
			esc_html( $text )
		);
	}

	/**
	 * Resolves the date attribute to a moment in the site timezone.
	 *
	 * @param string $date Attribute value.
	 * @return DateTimeImmutable|null
	 */
	private function moment( string $date ): ?DateTimeImmutable {
		$date = trim( $date );
		$zone = wp_timezone();
		if ( '' === $date || 'now' === $date ) {
			return new DateTimeImmutable( 'now', $zone );
		}
		if ( 'post' === $date || 'modified' === $date ) {
			$moment = get_post_datetime( null, 'post' === $date ? 'date' : 'modified' );
			return $moment instanceof DateTimeImmutable ? $moment : null;
		}
		if ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2}))?$/', $date, $parts ) ) {
			return null;
		}
		// Reject impossible dates (2026-02-30) instead of letting PHP roll them over.
		if ( ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
			return null;
		}
		if ( isset( $parts[4], $parts[5] ) && ( (int) $parts[4] > 23 || (int) $parts[5] > 59 ) ) {
			return null;
		}
		$parsed = DateTimeImmutable::createFromFormat( strlen( $date ) > 10 ? '!Y-m-d H:i' : '!Y-m-d', $date, $zone );
		return false === $parsed ? null : $parsed;
	}
}
