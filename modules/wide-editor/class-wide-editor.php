<?php
/**
 * Wide Editor module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Css;
use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widens the content of the post editors only (ADR-0032).
 *
 * Block editor: a style added to the editor settings (core scopes it to the
 * canvas, also inside the iframe) overrides the theme's layout variables
 * `--wp--style--global--content-size` / `--wide-size`, plus the 840px default
 * width that themes without layout support get. Classic editor: TinyMCE's
 * `content_style`. The module runs in the admin context only, so the front
 * end, REST and feeds are never touched.
 */
final class Wide_Editor extends Module {

	/**
	 * Wide width used when the theme declares none (core's editor default).
	 */
	const DEFAULT_WIDE = '1100px';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( '' !== $this->width( 'block' ) ) {
			add_filter( 'block_editor_settings_all', array( $this, 'block_editor' ), 30, 2 );
		}
		if ( '' !== $this->width( 'classic' ) ) {
			add_filter( 'tiny_mce_before_init', array( $this, 'classic_editor' ), 30 );
		}
	}

	/**
	 * Content width for an editor: a CSS length, '100%' for full width, or ''
	 * for the theme default (also when a stored custom value is invalid).
	 *
	 * @param string $editor block | classic.
	 * @return string
	 */
	public function width( string $editor ): string {
		$mode = (string) $this->setting( $editor . '_mode' );
		if ( 'full' === $mode ) {
			return '100%';
		}
		if ( 'custom' === $mode ) {
			return Css::length( $this->setting( $editor . '_width' ) );
		}
		return '';
	}

	/**
	 * Block editor of posts, pages and custom post types (not the Site
	 * Editor, the widget editors or the Customizer).
	 *
	 * @param mixed $settings Editor settings.
	 * @param mixed $context  WP_Block_Editor_Context.
	 * @return mixed
	 */
	public function block_editor( $settings, $context = null ) {
		if ( ! is_array( $settings ) || ! $context instanceof \WP_Block_Editor_Context || 'core/edit-post' !== $context->name ) {
			return $settings;
		}
		$styles             = isset( $settings['styles'] ) && is_array( $settings['styles'] ) ? $settings['styles'] : array();
		$styles[]           = array(
			'css'    => $this->block_css( $this->width( 'block' ), $this->theme_wide() ),
			'source' => 'optikit-wide-editor',
		);
		$settings['styles'] = $styles;
		return $settings;
	}

	/**
	 * CSS for the block editor canvas. `body` becomes the canvas wrapper when
	 * core scopes editor styles.
	 *
	 * @param string $width Content width.
	 * @param string $wide  The theme's wide width.
	 * @return string
	 */
	public function block_css( string $width, string $wide ): string {
		$wide = '100%' === $width ? '100%' : 'max(' . $width . ', ' . $wide . ')';
		// Themes without layout support: core (or the theme's editor style) gives top-level blocks a fixed width.
		$roots = array( '.is-root-container:not(.is-layout-constrained)', '.edit-post-visual-editor__post-title-wrapper:not(.is-layout-constrained)' );
		$plain = array();
		$wides = array();
		foreach ( $roots as $root ) {
			$plain[] = $root . ' > .wp-block:not([data-align="wide"]):not([data-align="full"]):not(.alignwide):not(.alignfull)';
			$wides[] = $root . ' > .wp-block[data-align="wide"]';
			$wides[] = $root . ' > .wp-block.alignwide';
		}
		// Block themes: the editor prints the post content's resolved layout widths for the root container
		// (`.block-editor-block-list__layout.is-root-container > …{max-width:640px}`); the repeated class wins on specificity
		// with or without the canvas wrapper prefix.
		$constrained = '.is-root-container.is-root-container.is-layout-constrained';
		return 'body{--wp--style--global--content-size:' . $width . ' !important;--wp--style--global--wide-size:' . $wide . ' !important}'
			. $constrained . ' > :where(:not(.alignleft):not(.alignright):not(.alignfull)){max-width:' . $width . '}'
			. $constrained . ' > .alignwide{max-width:' . $wide . '}'
			. implode( ',', $plain ) . '{max-width:' . $width . '}'
			// Their wide width comes from the theme's editor style and is unknown here: keep it, but never narrower than the content.
			. implode( ',', $wides ) . '{min-width:min(' . $width . ', 100%)}';
	}

	/**
	 * The theme's wide width (theme.json `layout.wideSize`), if it is a
	 * plain length; otherwise core's default.
	 *
	 * @return string
	 */
	private function theme_wide(): string {
		$wide = function_exists( 'wp_get_global_settings' ) ? wp_get_global_settings( array( 'layout', 'wideSize' ) ) : '';
		$wide = Css::length(
			$wide,
			array(
				'px'  => array( 1, 10000 ),
				'%'   => array( 1, 100 ),
				'rem' => array( 1, 1000 ),
				'em'  => array( 1, 1000 ),
				'vw'  => array( 1, 100 ),
			)
		);
		return '' !== $wide ? $wide : self::DEFAULT_WIDE;
	}

	/**
	 * Classic editor (TinyMCE) content. The value is printed inside a
	 * double-quoted JavaScript string, so the CSS has no quotes.
	 *
	 * @param mixed $init TinyMCE settings.
	 * @return mixed
	 */
	public function classic_editor( $init ) {
		if ( ! is_array( $init ) ) {
			return $init;
		}
		$width                 = $this->width( 'classic' );
		$css                   = '100%' === $width
			? 'body#tinymce{max-width:none !important;width:auto !important}'
			: 'body#tinymce{max-width:' . $width . ' !important;width:auto !important;margin-left:auto !important;margin-right:auto !important}';
		$init['content_style'] = trim( ( isset( $init['content_style'] ) ? (string) $init['content_style'] . ' ' : '' ) . $css );
		return $init;
	}
}
