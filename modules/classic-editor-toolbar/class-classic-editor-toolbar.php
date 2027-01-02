<?php
/**
 * Classic Editor Toolbar module (R155–R160, ADR-0063).
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\Editor\Overlap;
use Optikit\Editor\Toolbar;
use Optikit\Fonts\Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds buttons to the classic editor (TinyMCE) through WordPress's own
 * filters. The plugin-based buttons use the official TinyMCE plugins of the
 * version WordPress bundles, vendored unmodified in tinymce/ (manifest.json
 * lists each file's SHA-256); they are loaded only while WordPress's TinyMCE
 * has the same major.minor version (Toolbar::compatible()).
 *
 * Which editors: the content editor of any post type edited in the classic
 * editor (editor id `content`), or, with the `admin` scope, every full
 * (non-teeny) classic editor in the admin. Never the Classic block of the
 * block editor, teeny editors or anything on the front end (the module only
 * boots on admin requests). Only filters run, and only while WordPress builds
 * an editor; no script or stylesheet of its own is enqueued anywhere.
 *
 * Safety: `verify_html` and the valid elements are never changed (the
 * plugins need nothing beyond TinyMCE's HTML5 schema), kses still filters
 * what users without `unfiltered_html` save, and pasted images are never
 * turned into base64 data (`paste_data_images` off).
 */
final class Classic_Editor_Toolbar extends Module {

	/**
	 * TinyMCE strings of the vendored plugins that WordPress does not
	 * translate (filled on first use).
	 *
	 * @var array<string, string>|null
	 */
	private $strings = null;

	/**
	 * Buttons this module added per editor id (row => buttons).
	 *
	 * @var array<string, array<int, string>>
	 */
	private $added = array();

	/**
	 * Core plugins this module added to the page's plugin list.
	 *
	 * @var array<int, string>
	 */
	private $core_added = array();

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( array() !== Overlap::active( 'classic-editor-toolbar' ) ) {
			// Another toolbar plugin decides; never filter the same toolbar twice (R159).
			Overlap::register( 'classic-editor-toolbar' );
			return;
		}
		add_filter( 'mce_external_plugins', array( $this, 'external_plugins' ), 20, 2 );
		add_filter( 'tiny_mce_plugins', array( $this, 'core_plugins' ), 20, 2 );
		add_filter( 'mce_buttons_2', array( $this, 'buttons_2' ), 999, 2 );
		add_filter( 'mce_buttons_3', array( $this, 'buttons_3' ), 999, 2 );
		add_filter( 'tiny_mce_before_init', array( $this, 'init' ), 999, 2 );
		add_filter( 'wp_mce_translation', array( $this, 'translations' ) );
	}

	/**
	 * The features in use (vendored ones only while the versions match).
	 *
	 * @return array<int, string>
	 */
	public function features(): array {
		$features = Toolbar::features( (string) $this->setting( 'preset' ), (array) $this->setting( 'features' ) );
		if ( array() !== Toolbar::vendored( $features ) && ! Toolbar::compatible() ) {
			$features = array_values( array_diff( $features, Toolbar::vendored( $features ) ) );
		}
		return $features;
	}

	/**
	 * Whether an editor gets the buttons.
	 *
	 * @param mixed $editor_id Editor id.
	 * @return bool
	 */
	public function applies( $editor_id ): bool {
		$editor_id = is_string( $editor_id ) ? $editor_id : '';
		if ( '' === $editor_id || 'classic-block' === $editor_id || ! is_admin() ) {
			return false;
		}
		$applies = 'admin' === $this->setting( 'scope' ) || 'content' === $editor_id;
		/**
		 * Filters whether the Classic Editor Toolbar changes a classic editor.
		 *
		 * @param bool   $applies   Whether it does (scope setting).
		 * @param string $editor_id Editor id (`content` on the post edit screen).
		 */
		return (bool) apply_filters( 'optikit_classic_toolbar_applies', $applies, $editor_id );
	}

	/**
	 * URL of a vendored plugin.
	 *
	 * @param string $plugin Plugin name.
	 * @return string
	 */
	private function plugin_url( string $plugin ): string {
		return plugins_url( 'tinymce/plugins/' . $plugin . '/plugin.min.js', __FILE__ ) . '?ver=' . Toolbar::VENDORED;
	}

	/**
	 * Vendored plugins. WordPress computes external plugins once per page
	 * for every editor on it, so they are added whenever the page may have an
	 * editor that uses them; init() removes them again from the editors
	 * that do not apply.
	 *
	 * @param mixed $plugins   Plugin name => URL.
	 * @param mixed $editor_id Editor id (WordPress 5.3+).
	 * @return mixed
	 */
	public function external_plugins( $plugins, $editor_id = '' ) {
		if ( ! is_array( $plugins ) || 'classic-block' === $editor_id || ! is_admin() ) {
			return $plugins;
		}
		foreach ( Toolbar::vendored( $this->features() ) as $id ) {
			$name = (string) Toolbar::FEATURES[ $id ]['plugin'];
			if ( ! isset( $plugins[ $name ] ) ) {
				$plugins[ $name ] = $this->plugin_url( $name );
			}
		}
		return $plugins;
	}

	/**
	 * Plugins WordPress ships but does not load by default (directionality).
	 *
	 * @param mixed $plugins   Plugin names.
	 * @param mixed $editor_id Editor id.
	 * @return mixed
	 */
	public function core_plugins( $plugins, $editor_id = '' ) {
		if ( ! is_array( $plugins ) || 'classic-block' === $editor_id || ! is_admin() ) {
			return $plugins;
		}
		foreach ( $this->features() as $id ) {
			$name = (string) Toolbar::FEATURES[ $id ]['plugin'];
			if ( 'core' === Toolbar::FEATURES[ $id ]['source'] && ! in_array( $name, $plugins, true ) ) {
				$plugins[]          = $name;
				$this->core_added[] = $name;
			}
		}
		return $plugins;
	}

	/**
	 * Second row.
	 *
	 * @param mixed $buttons   Buttons.
	 * @param mixed $editor_id Editor id.
	 * @return mixed
	 */
	public function buttons_2( $buttons, $editor_id = '' ) {
		return $this->row( $buttons, $editor_id, 2 );
	}

	/**
	 * Third row.
	 *
	 * @param mixed $buttons   Buttons.
	 * @param mixed $editor_id Editor id.
	 * @return mixed
	 */
	public function buttons_3( $buttons, $editor_id = '' ) {
		return $this->row( $buttons, $editor_id, 3 );
	}

	/**
	 * Adds the features' buttons to a row.
	 *
	 * @param mixed $buttons   Buttons.
	 * @param mixed $editor_id Editor id.
	 * @param int   $row       Row.
	 * @return mixed
	 */
	private function row( $buttons, $editor_id, int $row ) {
		if ( ! is_array( $buttons ) || ! $this->applies( $editor_id ) ) {
			return $buttons;
		}
		$key       = (string) $editor_id;
		$elsewhere = 3 === $row ? ( $this->added[ $key . ':2' ] ?? array() ) : array();
		$placed    = Toolbar::place( $buttons, Toolbar::buttons( $this->features(), $row ), $elsewhere );

		$this->added[ $key . ':' . $row ] = array_values( array_diff( $placed, array_map( 'strval', $buttons ) ) );
		return $placed;
	}

	/**
	 * Editor settings: fonts, sizes, rows, plugin options; removes the
	 * module's plugins from editors it does not apply to; drops a button it
	 * added when another plugin put the same button on row 1 or 4.
	 *
	 * @param mixed $init      TinyMCE settings.
	 * @param mixed $editor_id Editor id.
	 * @return mixed
	 */
	public function init( $init, $editor_id = '' ) {
		if ( ! is_array( $init ) ) {
			return $init;
		}
		if ( ! $this->applies( $editor_id ) ) {
			return $this->strip( $init );
		}
		$key      = (string) $editor_id;
		$features = $this->features();
		$init     = $this->dedupe( $init, $key );

		// Never store pasted images as base64 data in posts (R158).
		$init['paste_data_images'] = false;
		if ( true === $this->setting( 'show_rows' ) ) {
			$init['wordpress_adv_hidden'] = false;
		}
		if ( in_array( 'fonts', $features, true ) ) {
			$init = $this->fonts( $init );
		}
		if ( in_array( 'importcss', $features, true ) ) {
			$init['importcss_append'] = true;
			// Only the theme's editor styles feed the Formats menu, not WordPress's own editor CSS.
			$init['importcss_file_filter'] = 'function(href){return ' . wp_json_encode( array_values( array_unique( array( get_stylesheet_directory_uri() . '/', get_template_directory_uri() . '/' ) ) ), JSON_UNESCAPED_SLASHES ) . '.some(function(base){return String(href).indexOf(base)===0;});}';
		}
		if ( in_array( 'contextmenu', $features, true ) && ! isset( $init['contextmenu'] ) ) {
			$init['contextmenu'] = in_array( 'table', $features, true ) ? 'link openlink inserttable | cell row column deletetable' : 'link openlink';
		}
		return $init;
	}

	/**
	 * Removes the module's plugins from an editor it does not apply to.
	 *
	 * @param array<string, mixed> $init TinyMCE settings.
	 * @return array<string, mixed>
	 */
	private function strip( array $init ): array {
		$names = array();
		foreach ( Toolbar::FEATURES as $feature ) {
			if ( '' !== $feature['plugin'] ) {
				$names[] = (string) $feature['plugin'];
			}
		}
		if ( isset( $init['external_plugins'] ) && is_string( $init['external_plugins'] ) ) {
			$external = json_decode( $init['external_plugins'], true );
			if ( is_array( $external ) ) {
				foreach ( $names as $name ) {
					if ( isset( $external[ $name ] ) && is_string( $external[ $name ] ) && $this->plugin_url( $name ) === $external[ $name ] ) {
						unset( $external[ $name ] );
					}
				}
				if ( array() === $external ) {
					unset( $init['external_plugins'] );
				} else {
					$init['external_plugins'] = (string) wp_json_encode( $external );
				}
			}
		}
		// Only what this module added; a plugin another filter asked for stays, and
		// on right-to-left screens WordPress itself needs directionality (_mce_set_direction()).
		$remove = is_rtl() ? array_diff( $this->core_added, array( 'directionality' ) ) : $this->core_added;
		if ( array() !== $remove && isset( $init['plugins'] ) && is_string( $init['plugins'] ) ) {
			$init['plugins'] = implode( ',', array_diff( explode( ',', $init['plugins'] ), $remove ) );
		}
		return $init;
	}

	/**
	 * Drops a button this module added when another plugin also put it on
	 * row 1 or row 4 (their placement wins). On right-to-left screens
	 * WordPress adds "Left to right" to row 1 (_mce_set_direction()); the
	 * module's "Right to left" then joins it there so the pair stays together.
	 *
	 * @param array<string, mixed> $init TinyMCE settings.
	 * @param string               $key  Editor id.
	 * @return array<string, mixed>
	 */
	private function dedupe( array $init, string $key ): array {
		$others = array();
		foreach ( array( 'toolbar1', 'toolbar4' ) as $toolbar ) {
			if ( isset( $init[ $toolbar ] ) && is_string( $init[ $toolbar ] ) ) {
				$others = array_merge( $others, explode( ',', $init[ $toolbar ] ) );
			}
		}
		$row1 = isset( $init['toolbar1'] ) && is_string( $init['toolbar1'] ) ? explode( ',', $init['toolbar1'] ) : array();
		$pos  = array_search( 'ltr', $row1, true );
		if ( false !== $pos && in_array( 'rtl', $this->added[ $key . ':2' ] ?? array(), true ) && ! in_array( 'rtl', $row1, true ) ) {
			array_splice( $row1, (int) $pos + 1, 0, array( 'rtl' ) );
			$init['toolbar1'] = implode( ',', $row1 );
			$others[]         = 'rtl';
		}
		foreach ( array( 2, 3 ) as $row ) {
			$toolbar = 'toolbar' . $row;
			$mine    = array_intersect( $this->added[ $key . ':' . $row ] ?? array(), $others );
			if ( array() === $mine || ! isset( $init[ $toolbar ] ) || ! is_string( $init[ $toolbar ] ) ) {
				continue;
			}
			$init[ $toolbar ] = implode( ',', array_diff( explode( ',', $init[ $toolbar ] ), $mine ) );
		}
		return $init;
	}

	/**
	 * Font list (OptiKit's fonts first, then TinyMCE's) and px sizes.
	 *
	 * @param array<string, mixed> $init TinyMCE settings.
	 * @return array<string, mixed>
	 */
	private function fonts( array $init ): array {
		if ( ! isset( $init['fontsize_formats'] ) ) {
			$init['fontsize_formats'] = Toolbar::FONT_SIZES;
		}
		$choices = class_exists( Manager::class ) ? Manager::editor_font_choices() : array();
		if ( array() === $choices ) {
			return $init;
		}
		$list  = array();
		$faces = '';
		foreach ( $choices as $font ) {
			$name = str_replace( array( '=', ';', '"', '\\' ), '', $font['name'] );
			$fam  = str_replace( array( '=', ';', '"', '\\', "'" ), '', $font['family'] );
			if ( '' === $name || '' === $fam ) {
				continue;
			}
			// Unquoted like TinyMCE's own list, so the list shows the font of the text under the cursor (OptiKit family names start with a letter).
			$list[] = $name . '=' . $fam . ',sans-serif';
			$faces .= $font['faces'];
		}
		$base                 = isset( $init['font_formats'] ) && is_string( $init['font_formats'] ) ? $init['font_formats'] : Toolbar::DEFAULT_FONTS;
		$init['font_formats'] = implode( ';', $list ) . ( '' !== $base ? ';' . $base : '' );
		if ( '' !== $faces ) {
			$init['content_style'] = trim( ( isset( $init['content_style'] ) ? (string) $init['content_style'] . ' ' : '' ) . str_replace( array( '"', "\n", "\r", '\\' ), '', $faces ) );
		}
		return $init;
	}

	/**
	 * Strings of the vendored plugins WordPress does not translate. Added only
	 * when missing, so WordPress's own translations win.
	 *
	 * @param mixed $strings TinyMCE strings.
	 * @return mixed
	 */
	public function translations( $strings ) {
		if ( ! is_array( $strings ) ) {
			return $strings;
		}
		if ( null === $this->strings ) {
			$this->strings = array(
				'Code sample'  => __( 'Code sample', 'optikit' ),
				'Border style' => __( 'Border style', 'optikit' ),
				'Class'        => _x( 'Class', 'CSS class of a table or cell', 'optikit' ),
				'Select...'    => __( 'Select...', 'optikit' ),
				'Solid'        => _x( 'Solid', 'table border style', 'optikit' ),
				'Dotted'       => _x( 'Dotted', 'table border style', 'optikit' ),
				'Dashed'       => _x( 'Dashed', 'table border style', 'optikit' ),
				'Double'       => _x( 'Double', 'table border style', 'optikit' ),
				'Groove'       => _x( 'Groove', 'table border style', 'optikit' ),
				'Ridge'        => _x( 'Ridge', 'table border style', 'optikit' ),
				'Inset'        => _x( 'Inset', 'table border style', 'optikit' ),
				'Outset'       => _x( 'Outset', 'table border style', 'optikit' ),
				'Hidden'       => _x( 'Hidden', 'table border style', 'optikit' ),
				'Update'       => _x( 'Update', 'update the table of contents', 'optikit' ),
			);
		}
		foreach ( $this->strings as $key => $value ) {
			if ( ! isset( $strings[ $key ] ) ) {
				$strings[ $key ] = $value;
			}
		}
		return $strings;
	}
}
