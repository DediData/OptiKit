<?php
/**
 * Asset URLs: minified files by default, sources with SCRIPT_DEBUG.
 *
 * @package Optikit
 */

namespace Optikit\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves admin asset URLs (ADR-0006).
 */
final class Assets {

	/**
	 * File suffix before the extension: ".min" unless SCRIPT_DEBUG is on.
	 *
	 * @return string
	 */
	public static function suffix(): string {
		return defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
	}

	/**
	 * URL of an asset inside the plugin.
	 *
	 * @param string $path      Path without extension, relative to the plugin folder (e.g. assets/admin/js/admin).
	 * @param string $extension "js" or "css".
	 * @return string
	 */
	public static function url( string $path, string $extension ): string {
		return OPTIKIT_URL . ltrim( $path, '/' ) . self::suffix() . '.' . $extension;
	}
}
