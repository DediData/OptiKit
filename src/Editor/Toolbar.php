<?php
/**
 * Classic Editor Toolbar: features, presets, button placement and the
 * TinyMCE version guard (R155–R158, ADR-0063).
 *
 * @package Optikit
 */

namespace Optikit\Editor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Decision rules of the Classic Editor Toolbar module, kept apart from the
 * hooks so they can be tested directly:
 *
 * - FEATURES: each feature, the official TinyMCE plugin it needs (vendored
 *   from the npm build in modules/classic-editor-toolbar/tinymce/, or shipped
 *   with WordPress) and the buttons it adds to toolbar row 2 or row 3.
 * - PRESETS: Minimal, Standard and Full; Custom uses the owner's own list.
 * - place(): adds buttons to a row without dropping or reordering the
 *   buttons already there (WordPress's or other plugins').
 * - The version guard: the vendored plugins are loaded only while
 *   WordPress's bundled TinyMCE has the same major.minor version.
 */
final class Toolbar {

	/**
	 * Version of the vendored official TinyMCE plugins (manifest.json).
	 */
	const VENDORED = '4.9.11';

	/**
	 * Features: id => array( plugin, where the plugin comes from, row 2 buttons, row 3 buttons ).
	 * `vendor` plugins live in the module's tinymce/ folder; `core` plugins ship
	 * with WordPress; '' means TinyMCE's own core buttons (no plugin).
	 */
	const FEATURES = array(
		'underline'      => array(
			'plugin' => '',
			'source' => '',
			'row2'   => array( 'underline' ),
			'row3'   => array(),
		),
		'alignjustify'   => array(
			'plugin' => '',
			'source' => '',
			'row2'   => array( 'alignjustify' ),
			'row3'   => array(),
		),
		'backcolor'      => array(
			'plugin' => '',
			'source' => '',
			'row2'   => array( 'backcolor' ),
			'row3'   => array(),
		),
		'subsup'         => array(
			'plugin' => '',
			'source' => '',
			'row2'   => array( 'subscript', 'superscript' ),
			'row3'   => array(),
		),
		'directionality' => array(
			'plugin' => 'directionality',
			'source' => 'core',
			'row2'   => array( 'ltr', 'rtl' ),
			'row3'   => array(),
		),
		'fonts'          => array(
			'plugin' => '',
			'source' => '',
			'row2'   => array(),
			'row3'   => array( 'fontselect', 'fontsizeselect' ),
		),
		'importcss'      => array(
			'plugin' => 'importcss',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'styleselect' ),
		),
		'advlist'        => array(
			'plugin' => 'advlist',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array(),
		),
		'table'          => array(
			'plugin' => 'table',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'table' ),
		),
		'anchor'         => array(
			'plugin' => 'anchor',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'anchor' ),
		),
		'toc'            => array(
			'plugin' => 'toc',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'toc' ),
		),
		'codesample'     => array(
			'plugin' => 'codesample',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'codesample' ),
		),
		'insertdatetime' => array(
			'plugin' => 'insertdatetime',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'insertdatetime' ),
		),
		'nonbreaking'    => array(
			'plugin' => 'nonbreaking',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'nonbreaking' ),
		),
		'pagebreak'      => array(
			'plugin' => '',
			'source' => '',
			'row2'   => array(),
			'row3'   => array( 'wp_page' ),
		),
		'searchreplace'  => array(
			'plugin' => 'searchreplace',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'searchreplace' ),
		),
		'visualblocks'   => array(
			'plugin' => 'visualblocks',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'visualblocks' ),
		),
		'visualchars'    => array(
			'plugin' => 'visualchars',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'visualchars' ),
		),
		'code'           => array(
			'plugin' => 'code',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'code' ),
		),
		'print'          => array(
			'plugin' => 'print',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array( 'print' ),
		),
		'contextmenu'    => array(
			'plugin' => 'contextmenu',
			'source' => 'vendor',
			'row2'   => array(),
			'row3'   => array(),
		),
	);

	/**
	 * Presets: id => features. Full is every feature.
	 */
	const PRESETS = array(
		'minimal'  => array( 'underline', 'alignjustify', 'backcolor', 'advlist', 'table', 'searchreplace' ),
		'standard' => array( 'underline', 'alignjustify', 'backcolor', 'subsup', 'directionality', 'fonts', 'advlist', 'table', 'anchor', 'codesample', 'nonbreaking', 'pagebreak', 'searchreplace', 'visualblocks', 'visualchars' ),
	);

	/**
	 * Row 2 buttons of WordPress after which a feature's buttons go (the
	 * background colour next to the text colour); others go before the Help
	 * button, or at the end.
	 */
	const AFTER = array(
		'backcolor' => 'forecolor',
	);

	/**
	 * Font sizes of the size list (px).
	 */
	const FONT_SIZES = '10px 12px 13px 14px 16px 18px 20px 24px 28px 32px 36px 48px';

	/**
	 * TinyMCE 4's default font list (themes/modern), kept when OptiKit's fonts
	 * are added in front of it.
	 */
	const DEFAULT_FONTS = 'Andale Mono=andale mono,monospace;Arial=arial,helvetica,sans-serif;Arial Black=arial black,sans-serif;Book Antiqua=book antiqua,palatino,serif;Comic Sans MS=comic sans ms,sans-serif;Courier New=courier new,courier,monospace;Georgia=georgia,palatino,serif;Helvetica=helvetica,arial,sans-serif;Impact=impact,sans-serif;Symbol=symbol;Tahoma=tahoma,arial,helvetica,sans-serif;Terminal=terminal,monaco,monospace;Times New Roman=times new roman,times,serif;Trebuchet MS=trebuchet ms,geneva,sans-serif;Verdana=verdana,geneva,sans-serif;Webdings=webdings;Wingdings=wingdings,zapf dingbats';

	/**
	 * Feature ids.
	 *
	 * @return array<int, string>
	 */
	public static function feature_ids(): array {
		return array_keys( self::FEATURES );
	}

	/**
	 * Features of a preset (Custom: the given list, unknown ids dropped).
	 *
	 * @param string             $preset minimal | standard | full | custom.
	 * @param array<int, string> $custom Features chosen for Custom.
	 * @return array<int, string> In FEATURES order.
	 */
	public static function features( string $preset, array $custom = array() ): array {
		if ( 'full' === $preset ) {
			$list = self::feature_ids();
		} elseif ( 'custom' === $preset ) {
			$list = $custom;
		} else {
			$list = self::PRESETS[ $preset ] ?? self::PRESETS['standard'];
		}
		return array_values( array_intersect( self::feature_ids(), $list ) );
	}

	/**
	 * Features that need a vendored plugin.
	 *
	 * @param array<int, string> $features Features.
	 * @return array<int, string>
	 */
	public static function vendored( array $features ): array {
		return array_values(
			array_filter(
				$features,
				static function ( string $id ): bool {
					return 'vendor' === ( self::FEATURES[ $id ]['source'] ?? '' );
				}
			)
		);
	}

	/**
	 * Buttons of the features for a row.
	 *
	 * @param array<int, string> $features Features.
	 * @param int                $row      2 or 3.
	 * @return array<int, string>
	 */
	public static function buttons( array $features, int $row ): array {
		$buttons = array();
		foreach ( $features as $id ) {
			$list    = self::FEATURES[ $id ][ 2 === $row ? 'row2' : 'row3' ] ?? array();
			$buttons = array_merge( $buttons, (array) $list );
		}
		return $buttons;
	}

	/**
	 * Adds buttons to a row: existing buttons keep their order and none is
	 * removed; a button already on the row (or on another row, `$elsewhere`)
	 * is not added again. Row 2 buttons go before WordPress's Help button
	 * (after their AFTER anchor when present); row 3 buttons go at the end.
	 *
	 * @param mixed              $row       Current buttons.
	 * @param array<int, string> $add       Buttons to add.
	 * @param array<int, string> $elsewhere Buttons on the other rows.
	 * @return array<int, string>
	 */
	public static function place( $row, array $add, array $elsewhere = array() ): array {
		$row = is_array( $row ) ? array_values( array_map( 'strval', $row ) ) : array();
		foreach ( $add as $button ) {
			if ( in_array( $button, $row, true ) || in_array( $button, $elsewhere, true ) ) {
				continue;
			}
			$anchor = self::AFTER[ $button ] ?? '';
			$at     = '' !== $anchor ? array_search( $anchor, $row, true ) : false;
			if ( false !== $at ) {
				array_splice( $row, (int) $at + 1, 0, array( $button ) );
				continue;
			}
			$help = array_search( 'wp_help', $row, true );
			if ( false !== $help ) {
				array_splice( $row, (int) $help, 0, array( $button ) );
				continue;
			}
			$row[] = $button;
		}
		return $row;
	}

	/**
	 * WordPress's TinyMCE version as major.minor.patch ('' when unknown).
	 * Read from `$tinymce_version` (such as 49110-20250317 = 4.9.11), else
	 * from the version stamped into wp-includes/js/tinymce/tinymce.min.js.
	 *
	 * @param string|null $raw `$tinymce_version` (null: the global).
	 * @return string
	 */
	public static function wp_version( ?string $raw = null ): string {
		if ( null === $raw ) {
			$raw = isset( $GLOBALS['tinymce_version'] ) && is_string( $GLOBALS['tinymce_version'] ) ? $GLOBALS['tinymce_version'] : '';
		}
		if ( preg_match( '/^(\d)(\d)(\d+)(\d)-\d{8}$/', $raw, $m ) ) {
			return $m[1] . '.' . $m[2] . '.' . (int) $m[3];
		}
		return self::file_version();
	}

	/**
	 * Version stamped into WordPress's tinymce.min.js ('' when unreadable).
	 *
	 * @return string
	 */
	public static function file_version(): string {
		static $version = null;
		if ( null === $version ) {
			$file    = ABSPATH . ( defined( 'WPINC' ) ? (string) constant( 'WPINC' ) : 'wp-includes' ) . '/js/tinymce/tinymce.min.js';
			$js      = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local core file.
			$version = preg_match( '/majorVersion:"(\d+)",minorVersion:"(\d+)\.(\d+)"/', $js, $m ) ? $m[1] . '.' . $m[2] . '.' . $m[3] : '';
		}
		return $version;
	}

	/**
	 * Major.minor of a version ('' when empty).
	 *
	 * @param string $version Version.
	 * @return string
	 */
	public static function major_minor( string $version ): string {
		return preg_match( '/^(\d+)\.(\d+)/', $version, $m ) ? $m[1] . '.' . $m[2] : '';
	}

	/**
	 * Whether the vendored plugins may be loaded: WordPress's TinyMCE has the
	 * same major.minor as the vendored build (filter
	 * `optikit_classic_toolbar_load_plugins`).
	 *
	 * @param string|null $wp_version WordPress's TinyMCE version (null: detected).
	 * @return bool
	 */
	public static function compatible( ?string $wp_version = null ): bool {
		$wp_version = null === $wp_version ? self::wp_version() : $wp_version;
		$load       = '' !== $wp_version && self::major_minor( $wp_version ) === self::major_minor( self::VENDORED );
		/**
		 * Filters whether the Classic Editor Toolbar loads its vendored
		 * official TinyMCE plugins. By default only while WordPress's bundled
		 * TinyMCE has the same major.minor version as the vendored build.
		 *
		 * @param bool   $load       Whether to load them.
		 * @param string $wp_version WordPress's TinyMCE version ('' when unknown).
		 * @param string $vendored   Version of the vendored plugins.
		 */
		return (bool) apply_filters( 'optikit_classic_toolbar_load_plugins', $load, $wp_version, self::VENDORED );
	}

	/**
	 * Card note while the versions differ ('' when they match).
	 *
	 * @return string
	 */
	public static function version_note(): string {
		$wp_version = self::wp_version();
		if ( self::compatible( $wp_version ) ) {
			return '';
		}
		return sprintf(
			/* translators: 1: TinyMCE version bundled with WordPress, 2: TinyMCE version of the module's plugins. */
			__( 'WordPress now ships TinyMCE %1$s, but this module\'s TinyMCE plugins are version %2$s. To avoid breaking the editor, the plugin-based buttons (table, search and replace, anchor, code sample and others) are not loaded until an OptiKit update matches the new version. The other buttons still work.', 'optikit' ),
			'' === $wp_version ? __( '(unknown)', 'optikit' ) : $wp_version,
			self::VENDORED
		);
	}
}
