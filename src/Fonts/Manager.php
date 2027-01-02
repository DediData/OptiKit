<?php
/**
 * Applies the chosen fonts to the admin, the editors and the front end (ADR-0027).
 *
 * @package Optikit
 */

namespace Optikit\Fonts;

use Optikit\Core\Languages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Font modules add a slot (one font for one script) with the areas it covers.
 * Each area gets one font stack: the slots' families in order, each limited to
 * its script by `unicode-range` in @font-face, then the system fonts. CSS is
 * built from the files on disk only; a slot whose font is missing uses the
 * bundled font of its script (ADR-0034), or is skipped when there is none.
 * Modules may also ask to reset letter-spacing for Arabic-script text in their
 * areas (ADR-0035).
 */
final class Manager {

	/**
	 * WordPress admin system font stack (the fallback).
	 */
	const SYSTEM = "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen-Sans, Ubuntu, Cantarell, 'Helvetica Neue', sans-serif";

	/**
	 * Elements and classes the admin font never applies to: icon fonts
	 * (Dashicons, TinyMCE, Font Awesome, Elementor …) and code. Kept as a
	 * string for code that read it before 1.21.1; the admin CSS uses
	 * admin_exclude(), which adds ICON_ELEMENTS and the filter.
	 */
	const ADMIN_EXCLUDE = '.dashicons, .dashicons-before, [class*="dashicons"], .ab-icon, .wp-menu-image, .mce-ico, [class*="mce-i-"], i, [class*="icon"], .fa, .fab, .fas, .far, .fal, [class^="fa-"], [class*=" fa-"], code, pre, kbd, samp, tt, var, .code, textarea.code, .wp-editor-area, .CodeMirror, .CodeMirror *, .cm-editor, .cm-editor *';

	/**
	 * Elements that get an icon font on the element itself (not on its
	 * ::before), so their glyph inherits it: the admin font must not reach
	 * them or their children (ADR-0027 amendment 2027-01-02). Audited from the
	 * stylesheets of WordPress 7.2 (wp-admin/css, wp-includes/css) and
	 * WooCommerce 11.4 (admin, dashboard, blocks); tests/AdminFontsTest.php
	 * parses the installed stylesheets and fails when a new one is missing.
	 * Selectors already covered by ADMIN_EXCLUDE (.dashicons, .ab-icon,
	 * .mce-ico, i.mce-i-*) are not repeated.
	 */
	const ICON_ELEMENTS = array(
		'.star-rating', // Core plugin/theme ratings (.star-rating .star), WooCommerce ratings (dashboard Recent reviews, blocks).
		'.star-rating *',
		'.star',
		'.qt-dfw', // Text editor (Quicktags) distraction-free button.
		'.wp-admin-bar-arrow', // Toolbar submenu arrow.
		'[role="treeitem"] span[aria-hidden]', // File editors: folder arrows.
		'.toggle-indicator', // Meta box toggles (WooCommerce order attribution).
		'[class*="rating__stars"]', // WooCommerce blocks: product and review ratings.
		'[class*="rating__stars"] *',
		'[class*="rating-stars__"]',
		'[class*="rating-stars__"] *',
		'[class*="rating__norating"]',
		'[class*="rating__norating"] *',
	);

	/**
	 * Code areas that keep a monospace font.
	 */
	const MONOSPACE = 'Consolas, Monaco, monospace';

	/**
	 * Slots: id => array( slug, areas, order ).
	 *
	 * @var array<string, array{slug: string, areas: array<int, string>, order: int}>
	 */
	private static $slots = array();

	/**
	 * Areas where letter-spacing of Arabic-script text is reset (ADR-0035).
	 *
	 * @var array<int, string>
	 */
	private static $spacing = array();

	/**
	 * Whether the hooks were added.
	 *
	 * @var bool
	 */
	private static $hooked = false;

	/**
	 * Adds a font for this request.
	 *
	 * @param string             $id    Slot id (module id).
	 * @param string             $slug  Catalogue font slug.
	 * @param array<int, string> $areas admin | editor | frontend.
	 * @param int                $order Lower first in the font stack (general fonts 10, script fonts 20).
	 * @return void
	 */
	public static function add( string $id, string $slug, array $areas, int $order = 20 ): void {
		$font = Files::font( $slug );
		if ( null === $font || array() === $areas ) {
			return;
		}
		if ( ! Files::is_available( $slug ) ) {
			// Not installed (yet): the script's bundled font keeps the text readable meanwhile.
			$fallback = Files::bundled_for( (string) $font['script'] );
			if ( '' === $fallback || ! Files::is_available( $fallback ) ) {
				return;
			}
			$slug = $fallback;
		}
		self::$slots[ $id ] = array(
			'slug'  => $slug,
			'areas' => self::areas( $areas ),
			'order' => $order,
		);
		self::hook();
	}

	/**
	 * Resets letter-spacing of Arabic-script text in these areas: letter-spacing
	 * separates the joined letters of a cursive script (ADR-0035).
	 *
	 * @param array<int, string> $areas admin | editor | frontend.
	 * @return void
	 */
	public static function reset_letter_spacing( array $areas ): void {
		$areas = self::areas( $areas );
		if ( array() === $areas ) {
			return;
		}
		self::$spacing = array_values( array_unique( array_merge( self::$spacing, $areas ) ) );
		self::hook();
	}

	/**
	 * Valid areas, in a fixed order.
	 *
	 * @param array<int, string> $areas Areas.
	 * @return array<int, string>
	 */
	private static function areas( array $areas ): array {
		return array_values( array_intersect( array( 'admin', 'editor', 'frontend' ), $areas ) );
	}

	/**
	 * Adds the output hooks once.
	 *
	 * @return void
	 */
	private static function hook(): void {
		if ( self::$hooked ) {
			return;
		}
		self::$hooked = true;
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin' ), 20 );
		add_filter( 'block_editor_settings_all', array( __CLASS__, 'block_editor' ), 20 );
		add_filter( 'tiny_mce_before_init', array( __CLASS__, 'classic_editor' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'frontend' ), 20 );
		add_filter( 'wp_theme_json_data_theme', array( __CLASS__, 'theme_json' ), 20 );
	}

	/**
	 * CSS that resets letter-spacing of Arabic-script text in an area ('' when
	 * not asked for). Elements count by their language (`lang`, inherited from
	 * the page): :lang() of every Arabic-script language (Languages::GROUPS
	 * 'arab'), with their ::before/::after. Editor content has no language of
	 * its own, so in the editors the whole canvas counts when the site language
	 * is written in the Arabic script. Zero specificity, `!important` to win over
	 * themes and component styles.
	 *
	 * @param string $area Area.
	 * @param string $root Editor root selector ('' outside the editors).
	 * @return string
	 */
	public static function letter_spacing_css( string $area, string $root = '' ): string {
		if ( ! in_array( $area, self::$spacing, true ) ) {
			return '';
		}
		$langs = array();
		foreach ( Languages::GROUPS['arab'] as $code ) {
			$langs[] = ':lang(' . $code . ')';
		}
		$scope = ':where(' . implode( ', ', $langs ) . ')';
		if ( '' !== $root && Languages::site_matches( array( 'arab' ) ) ) {
			$scope = ':where(' . $root . ', ' . $root . ' *, ' . implode( ', ', $langs ) . ')';
		}
		return $scope . ', ' . $scope . '::before, ' . $scope . '::after{letter-spacing:normal !important}';
	}

	/**
	 * Admin screens (including the block editor's interface).
	 *
	 * @return void
	 */
	public static function admin(): void {
		$stack = self::stack( 'admin' );
		$css   = self::letter_spacing_css( 'admin' );
		if ( '' !== $stack ) {
			$css = self::font_faces( 'admin' )
				. ':where(body.wp-admin, body.wp-admin :not(:is(' . implode( ', ', self::admin_exclude() ) . '))){font-family:' . $stack . ' !important}'
				. ':where(body.wp-admin) :is(code, pre, .code, textarea.code, .wp-editor-area){font-family:' . self::MONOSPACE . ' !important}'
				. $css;
		}
		if ( '' === $css ) {
			return;
		}
		wp_register_style( 'optikit-fonts-admin', false, array(), OPTIKIT_VERSION );
		wp_enqueue_style( 'optikit-fonts-admin' );
		wp_add_inline_style( 'optikit-fonts-admin', $css );
	}

	/**
	 * Selectors the admin font never applies to: ADMIN_EXCLUDE, ICON_ELEMENTS
	 * and what plugins add through the `optikit_fonts_admin_exclude` filter
	 * (an icon font set on an element instead of its ::before). They are used
	 * inside `:not(:is(…))`, a forgiving list: a selector the browser does not
	 * understand is skipped without dropping the rule. Entries that could end
	 * the rule or the style element are removed.
	 *
	 * @return array<int, string>
	 */
	public static function admin_exclude(): array {
		$selectors = array_merge( array_map( 'trim', explode( ',', self::ADMIN_EXCLUDE ) ), self::ICON_ELEMENTS );
		/**
		 * Filters the selectors of elements that keep their own font in the admin.
		 *
		 * Add elements that get an icon font on the element itself, e.g.
		 * `.my-rating` and `.my-rating *` for `.my-rating{font-family:my-icons}`.
		 *
		 * @param array<int, string> $selectors CSS selectors.
		 */
		return self::clean_selectors( apply_filters( 'optikit_fonts_admin_exclude', $selectors ), $selectors );
	}

	/**
	 * Safe selectors from a filter's answer (the defaults when it is no array).
	 *
	 * @param mixed              $value    Filtered value.
	 * @param array<int, string> $defaults Selectors before the filter.
	 * @return array<int, string>
	 */
	private static function clean_selectors( $value, array $defaults ): array {
		$clean = array();
		foreach ( is_array( $value ) ? $value : $defaults as $selector ) {
			if ( ! is_string( $selector ) ) {
				continue;
			}
			$selector = trim( preg_replace( '/\s+/', ' ', $selector ) ?? '' );
			if ( '' === $selector || strlen( $selector ) > 200 || preg_match( '#[{};<@\\\\]|/\*#', $selector ) ) {
				continue;
			}
			$clean[] = $selector;
		}
		return array_values( array_unique( $clean ) );
	}

	/**
	 * Block editor canvas (styles are scoped to the canvas by core).
	 *
	 * @param mixed $settings Editor settings.
	 * @return mixed
	 */
	public static function block_editor( $settings ) {
		$stack = self::stack( 'editor' );
		$css   = ( '' === $stack ? '' : self::font_faces( 'editor' ) . self::content_rules( 'body', $stack ) ) . self::letter_spacing_css( 'editor', 'body' );
		if ( '' === $css || ! is_array( $settings ) ) {
			return $settings;
		}
		$styles             = isset( $settings['styles'] ) && is_array( $settings['styles'] ) ? $settings['styles'] : array();
		$styles[]           = array(
			'css' => $css,
		);
		$settings['styles'] = $styles;
		return $settings;
	}

	/**
	 * Classic editor (TinyMCE) content. The value is printed inside a
	 * double-quoted JavaScript string, so the CSS uses single quotes only.
	 *
	 * @param mixed $init TinyMCE settings.
	 * @return mixed
	 */
	public static function classic_editor( $init ) {
		$stack = self::stack( 'editor' );
		$css   = ( '' === $stack ? '' : self::font_faces( 'editor' ) . self::content_rules( 'body#tinymce', $stack ) ) . self::letter_spacing_css( 'editor', 'body#tinymce' );
		if ( '' === $css || ! is_array( $init ) ) {
			return $init;
		}
		$init['content_style'] = trim( ( isset( $init['content_style'] ) ? (string) $init['content_style'] . ' ' : '' ) . str_replace( array( '"', "\n", "\r", '\\' ), '', $css ) );
		return $init;
	}

	/**
	 * Fonts of the font modules on this request, for the classic editor's
	 * font list (Classic Editor Toolbar, R157): every slot whose files are on
	 * disk, whatever its areas. `faces` holds the @font-face rules (single
	 * quotes only, safe inside TinyMCE's double-quoted `content_style`) for
	 * slots the editor area does not load already.
	 *
	 * @return array<int, array{name: string, family: string, faces: string}>
	 */
	public static function editor_font_choices(): array {
		$out     = array();
		$editor  = wp_list_pluck( self::slots( 'editor' ), 'slug' );
		$ordered = self::$slots;
		uasort(
			$ordered,
			static function ( array $a, array $b ): int {
				return $a['order'] <=> $b['order'];
			}
		);
		$seen = array();
		foreach ( $ordered as $slot ) {
			$font = Files::font( $slot['slug'] );
			if ( null === $font || isset( $seen[ $slot['slug'] ] ) || ! Files::is_available( $slot['slug'] ) ) {
				continue;
			}
			$seen[ $slot['slug'] ] = true;
			$faces                 = '';
			if ( ! in_array( $slot['slug'], $editor, true ) ) {
				foreach ( Files::faces( $slot['slug'] ) as $face ) {
					$faces .= "@font-face{font-family:'" . $face['family'] . "';font-style:normal;font-weight:" . $face['weight'] . ';font-display:swap;'
						. "src:url('" . self::url( $face['url'] ) . "') format('woff2');unicode-range:" . $face['range'] . '}';
				}
			}
			$out[] = array(
				'name'   => (string) $font['name'],
				'family' => (string) $font['family'],
				'faces'  => $faces,
			);
		}
		return $out;
	}

	/**
	 * Front end: body text and form controls; themes keep their own heading
	 * fonts when they set one.
	 *
	 * @return void
	 */
	public static function frontend(): void {
		$stack = self::stack( 'frontend' );
		$css   = self::letter_spacing_css( 'frontend' );
		if ( '' !== $stack ) {
			$css = self::font_faces( 'frontend' )
				. 'html body{font-family:' . $stack . '}'
				. ':where(button, input, select, textarea){font-family:inherit}'
				. $css;
		}
		if ( '' === $css ) {
			return;
		}
		wp_register_style( 'optikit-fonts', false, array(), OPTIKIT_VERSION );
		wp_enqueue_style( 'optikit-fonts' );
		wp_add_inline_style( 'optikit-fonts', $css );
	}

	/**
	 * Block themes (WordPress 6.1+): fonts used on the front end are added to
	 * the theme's font families, so they can be picked in the Site Editor
	 * (Styles › Typography) for headings, buttons or blocks.
	 *
	 * @param mixed $theme_json WP_Theme_JSON_Data.
	 * @return mixed
	 */
	public static function theme_json( $theme_json ) {
		if ( ! is_object( $theme_json ) || ! method_exists( $theme_json, 'get_data' ) || ! method_exists( $theme_json, 'update_with' ) ) {
			return $theme_json;
		}
		$add = array();
		foreach ( self::slots( 'frontend' ) as $slot ) {
			$font  = Files::font( $slot['slug'] );
			$faces = Files::faces( $slot['slug'] );
			if ( null === $font || array() === $faces ) {
				continue;
			}
			$font_faces = array();
			foreach ( $faces as $face ) {
				$font_faces[] = array(
					'fontFamily'   => $face['family'],
					'fontWeight'   => $face['weight'],
					'fontStyle'    => 'normal',
					'fontDisplay'  => 'swap',
					'src'          => array( self::url( $face['url'] ) ),
					'unicodeRange' => $face['range'],
				);
			}
			$add[] = array(
				'name'       => (string) $font['name'],
				'slug'       => 'optikit-' . $slot['slug'],
				'fontFamily' => "'" . $font['family'] . "', " . self::SYSTEM,
				'fontFace'   => $font_faces,
			);
		}
		if ( array() === $add ) {
			return $theme_json;
		}
		$data     = (array) $theme_json->get_data();
		$families = isset( $data['settings']['typography']['fontFamilies'] ) && is_array( $data['settings']['typography']['fontFamilies'] ) ? $data['settings']['typography']['fontFamilies'] : array();
		// The theme origin may already be split by origin ( 'theme' => [...] ) or be a plain list.
		if ( isset( $families['theme'] ) && is_array( $families['theme'] ) ) {
			$families = $families['theme'];
		}
		$data['settings']['typography']['fontFamilies'] = array_merge( array_values( $families ), $add );
		return $theme_json->update_with( $data );
	}

	/**
	 * Font stack of an area ('' when no slot of the area has its font on disk).
	 *
	 * @param string $area Area.
	 * @return string
	 */
	public static function stack( string $area ): string {
		$families = array();
		foreach ( self::slots( $area ) as $slot ) {
			$font = Files::font( $slot['slug'] );
			if ( null !== $font && Files::is_available( $slot['slug'] ) ) {
				$families[] = "'" . $font['family'] . "'";
			}
		}
		return array() === $families ? '' : implode( ', ', array_unique( $families ) ) . ', ' . self::SYSTEM;
	}

	/**
	 * Rules for editor content: text elements use the stack; code stays monospace.
	 *
	 * @param string $root  Root selector.
	 * @param string $stack Font stack.
	 * @return string
	 */
	private static function content_rules( string $root, string $stack ): string {
		return $root . ', ' . $root . ' :where(h1, h2, h3, h4, h5, h6, p, li, dt, dd, blockquote, figcaption, caption, td, th, label, input, textarea, select, button, .wp-block-post-title, .wp-block-button__link, .rich-text){font-family:' . $stack . ' !important}'
			. $root . ' :where(code, pre, kbd, samp, .wp-block-code, .wp-block-code *){font-family:' . self::MONOSPACE . ' !important}';
	}

	/**
	 * The @font-face rules of an area.
	 *
	 * @param string $area Area.
	 * @return string
	 */
	private static function font_faces( string $area ): string {
		$css = '';
		foreach ( self::slots( $area ) as $slot ) {
			foreach ( Files::faces( $slot['slug'] ) as $face ) {
				$css .= "@font-face{font-family:'" . $face['family'] . "';font-style:normal;font-weight:" . $face['weight'] . ';font-display:swap;'
					. "src:url('" . self::url( $face['url'] ) . "') format('woff2');unicode-range:" . $face['range'] . '}';
			}
		}
		return $css;
	}

	/**
	 * Slots of an area in stack order.
	 *
	 * @param string $area Area.
	 * @return array<int, array{slug: string, areas: array<int, string>, order: int}>
	 */
	private static function slots( string $area ): array {
		$slots = array_values(
			array_filter(
				self::$slots,
				static function ( array $slot ) use ( $area ): bool {
					return in_array( $area, $slot['areas'], true );
				}
			)
		);
		usort(
			$slots,
			static function ( array $a, array $b ): int {
				return $a['order'] <=> $b['order'];
			}
		);
		return $slots;
	}

	/**
	 * A font URL safe inside url('…') and a JavaScript string.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function url( string $url ): string {
		$url = set_url_scheme( esc_url_raw( $url ) );
		return str_replace( array( "'", '"', '(', ')', '\\', ' ', "\n", "\r" ), array( '%27', '%22', '%28', '%29', '', '%20', '', '' ), $url );
	}
}
