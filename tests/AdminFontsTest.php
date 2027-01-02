<?php
/**
 * Admin font rule and icon fonts (ADR-0027, amendment 2027-01-02).
 *
 * Kept because the admin font is applied to every element with `!important`:
 * an element that gets an icon font on itself (core star ratings, WooCommerce
 * ratings, the Quicktags distraction-free button …) loses its glyph unless it
 * is excluded. The audit test reads the stylesheets of the WordPress install
 * the suite runs on (and WooCommerce when installed) and fails when a selector
 * sets an icon font on an element that the exclusion list does not cover, so a
 * new WordPress or WooCommerce release is caught before users see broken icons.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Fonts\Manager;

final class AdminFontsTest extends Test_Case {

	/**
	 * Font families that are icon fonts in WordPress and WooCommerce.
	 */
	const ICON_FONTS = '/(?:^|[\s,"\'\/])(dashicons|woocommerce|star|tinymce|tinymce-small)(?:$|[\s,"\'!;])/i';

	/**
	 * Slots before the test.
	 *
	 * @var array<string, mixed>
	 */
	private $slots = array();

	protected function setUp(): void {
		parent::setUp();
		$this->slots = $this->slots_property()->getValue();
	}

	protected function tearDown(): void {
		$this->slots_property()->setValue( null, $this->slots );
		remove_all_filters( 'optikit_fonts_admin_exclude' );
		wp_deregister_style( 'optikit-fonts-admin' );
		parent::tearDown();
	}

	public function test_every_icon_font_element_in_the_installed_stylesheets_is_excluded(): void {
		$exclude = Manager::admin_exclude();
		$found   = $this->icon_font_selectors();
		$this->assertArrayHasKey( '.star-rating .star', $found, 'The audit did not find the core star rating; the stylesheet parser is broken.' );
		$missing = array();
		foreach ( $found as $selector => $file ) {
			if ( ! $this->covered( $selector, $exclude ) ) {
				$missing[] = $selector . '  (' . $file . ')';
			}
		}
		$this->assertSame( array(), $missing, "Icon-font elements not excluded from the admin font (add them to Manager::ICON_ELEMENTS):\n" . implode( "\n", $missing ) );
	}

	public function test_admin_css_excludes_ratings_with_a_forgiving_list(): void {
		$css = $this->admin_css();
		$this->assertStringContainsString( 'body.wp-admin :not(:is(', $css );
		foreach ( array( '.star-rating *', '.star', '.qt-dfw', '.dashicons', '[class*="rating__stars"] *' ) as $selector ) {
			$this->assertStringContainsString( $selector, $css );
		}
		$this->assertSame( 1, preg_match( '/:where\(body\.wp-admin, [^{]+\{font-family:/', $css, $rule ) );
		$this->assertStringNotContainsString( '::', $rule[0], 'The admin font never targets pseudo-elements.' );
	}

	public function test_filter_adds_selectors_and_drops_unsafe_ones(): void {
		add_filter(
			'optikit_fonts_admin_exclude',
			static function ( array $selectors ): array {
				$selectors[] = '.my-rating';
				$selectors[] = '.my-rating *';
				$selectors[] = '.x{color:red}';
				$selectors[] = '</style><script>';
				$selectors[] = '@import url(x)';
				$selectors[] = 42;
				return $selectors;
			}
		);
		$exclude = Manager::admin_exclude();
		$this->assertContains( '.my-rating', $exclude );
		$this->assertContains( '.my-rating *', $exclude );
		$this->assertContains( '.star-rating *', $exclude );
		$css = $this->admin_css();
		$this->assertStringContainsString( '.my-rating *', $css );
		$this->assertStringNotContainsString( 'color:red', $css );
		$this->assertStringNotContainsString( '<', $css );
		$this->assertStringNotContainsString( '@import', $css );
	}

	public function test_a_filter_that_returns_no_array_keeps_the_defaults(): void {
		add_filter( 'optikit_fonts_admin_exclude', '__return_false' );
		$this->assertContains( '.star-rating', Manager::admin_exclude() );
	}

	/**
	 * Admin CSS with the bundled Vazirmatn as the admin font.
	 *
	 * @return string
	 */
	private function admin_css(): string {
		wp_deregister_style( 'optikit-fonts-admin' );
		Manager::add( 'optikit-test', 'vazirmatn', array( 'admin' ) );
		Manager::admin();
		$after = wp_styles()->get_data( 'optikit-fonts-admin', 'after' );
		$this->assertIsArray( $after );
		return implode( '', $after );
	}

	/**
	 * @return \ReflectionProperty
	 */
	private function slots_property(): \ReflectionProperty {
		$property = new \ReflectionProperty( Manager::class, 'slots' );
		$property->setAccessible( true );
		return $property;
	}

	/**
	 * Selectors of rules that set an icon font on an element (not on ::before
	 * or ::after), from the admin-relevant stylesheets of WordPress and
	 * WooCommerce, with the first file each was found in.
	 *
	 * @return array<string, string>
	 */
	private function icon_font_selectors(): array {
		$dirs = array( ABSPATH . 'wp-admin/css', ABSPATH . WPINC . '/css' );
		if ( is_dir( WP_PLUGIN_DIR . '/woocommerce/assets' ) ) {
			$dirs[] = WP_PLUGIN_DIR . '/woocommerce/assets/css';
			$dirs[] = WP_PLUGIN_DIR . '/woocommerce/assets/client';
		}
		$found = array();
		foreach ( $dirs as $dir ) {
			if ( ! is_dir( $dir ) ) {
				continue;
			}
			$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) );
			foreach ( $files as $file ) {
				$name = $file->getFilename();
				// Sources only where a .min copy exists; RTL copies repeat the selectors.
				if ( '.css' !== substr( $name, -4 ) || false !== strpos( $name, '-rtl.' ) || ( '.min.css' === substr( $name, -8 ) && is_file( substr( $file->getPathname(), 0, -8 ) . '.css' ) ) ) {
					continue;
				}
				$css = (string) file_get_contents( $file->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
				if ( ! preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER ) ) {
					continue;
				}
				foreach ( $rules as $rule ) {
					if ( ! preg_match_all( '/(?:^|;)\s*font(?:-family)?\s*:([^;]*)/i', $rule[2], $fonts ) || ! preg_match( self::ICON_FONTS, ' ' . implode( ' ', $fonts[1] ) . ' ' ) ) {
						continue;
					}
					foreach ( preg_split( '/,(?![^()]*\))/', $rule[1] ) ?: array() as $selector ) {
						$selector = trim( (string) preg_replace( '/\s+/', ' ', $selector ) );
						if ( '' === $selector || '@' === $selector[0] || preg_match( '/::|:(?:before|after)\b/i', $selector ) ) {
							continue;
						}
						if ( ! isset( $found[ $selector ] ) ) {
							$found[ $selector ] = str_replace( ABSPATH, '', $file->getPathname() );
						}
					}
				}
			}
		}
		ksort( $found );
		return $found;
	}

	/**
	 * Whether an exclusion list covers the element a selector styles: the
	 * selector itself, a class or tag of its last compound, a `[class*=…]`
	 * substring of one of its classes, or an ancestor excluded with `X *`.
	 *
	 * @param string             $selector Selector.
	 * @param array<int, string> $exclude  Exclusion selectors.
	 * @return bool
	 */
	private function covered( string $selector, array $exclude ): bool {
		if ( in_array( $selector, $exclude, true ) ) {
			return true;
		}
		$compounds = preg_split( '/\s*[\s>+~]\s*/', $selector ) ?: array();
		$subject   = (string) end( $compounds );
		preg_match_all( '/\.([\w-]+)/', $subject, $classes );
		$tag = preg_match( '/^([a-z][\w-]*)/i', $subject, $m ) ? strtolower( $m[1] ) : '';
		foreach ( $exclude as $rule ) {
			if ( preg_match( '/^\.([\w-]+)$/', $rule, $m ) && in_array( $m[1], $classes[1], true ) ) {
				return true;
			}
			if ( preg_match( '/^[a-z][\w-]*$/i', $rule ) && strtolower( $rule ) === $tag ) {
				return true;
			}
			if ( preg_match( '/^\[class\*="\s?([^"]+)"\]$/', $rule, $m ) ) {
				foreach ( $classes[1] as $class ) {
					if ( false !== strpos( $class, $m[1] ) ) {
						return true;
					}
				}
			}
			if ( preg_match( '/^(.+) \*$/', $rule, $m ) ) {
				foreach ( array_slice( $compounds, 0, -1 ) as $ancestor ) {
					if ( $this->covered( $ancestor, array( $m[1] ) ) ) {
						return true;
					}
				}
			}
		}
		return false;
	}
}
