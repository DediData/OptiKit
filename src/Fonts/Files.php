<?php
/**
 * Where font files live and how they are served (ADR-0034).
 *
 * @package Optikit
 */

namespace Optikit\Fonts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A bundled font is in the plugin (`assets/fonts/<slug>/`); every other
 * catalogue font, once installed, is in `wp-content/uploads/optikit-fonts/<slug>/`
 * (filter `optikit_fonts_location`). Each font folder holds the WOFF2 files of
 * the catalogue and the license as OFL.txt. Fonts are always served from the
 * site itself.
 */
final class Files {

	/**
	 * Folder name below the uploads directory.
	 */
	const FOLDER = 'optikit-fonts';

	/**
	 * License file name inside a font folder.
	 */
	const LICENSE = 'OFL.txt';

	/**
	 * Allowed file names (catalogue values are checked again before use).
	 */
	const FILE_PATTERN = '/^[a-z0-9][a-z0-9-]*\.woff2$/';

	/**
	 * Resolved location, per request.
	 *
	 * @var array{path: string, url: string}|null
	 */
	private static $location = null;

	/**
	 * Availability per slug, per request.
	 *
	 * @var array<string, bool>
	 */
	private static $available = array();

	/**
	 * Catalogue entry of a font, or null.
	 *
	 * @param string $slug Font slug.
	 * @return array<string, mixed>|null
	 */
	public static function font( string $slug ): ?array {
		return isset( Catalogue::FONTS[ $slug ] ) ? Catalogue::FONTS[ $slug ] : null;
	}

	/**
	 * Slugs of the catalogue fonts of a script (latin, arabic, hebrew), or all.
	 *
	 * @param string $script Script, '' for every font.
	 * @return array<int, string>
	 */
	public static function slugs( string $script = '' ): array {
		$slugs = array();
		foreach ( Catalogue::FONTS as $slug => $font ) {
			if ( '' === $script || $script === $font['script'] ) {
				$slugs[] = (string) $slug;
			}
		}
		return $slugs;
	}

	/**
	 * The bundled font of a script (works offline), or ''.
	 *
	 * @param string $script Script.
	 * @return string
	 */
	public static function bundled_for( string $script ): string {
		foreach ( Catalogue::FONTS as $slug => $font ) {
			if ( $script === $font['script'] && true === $font['bundled'] ) {
				return (string) $slug;
			}
		}
		return '';
	}

	/**
	 * Whether a font ships with the plugin.
	 *
	 * @param string $slug Font slug.
	 * @return bool
	 */
	public static function is_bundled( string $slug ): bool {
		$font = self::font( $slug );
		return null !== $font && true === $font['bundled'];
	}

	/**
	 * Base folder and URL of installed fonts (created on the first install).
	 *
	 * @return array{path: string, url: string} Path and URL without a trailing slash; empty when uploads are unavailable.
	 */
	public static function location(): array {
		if ( null !== self::$location ) {
			return self::$location;
		}
		$uploads  = wp_upload_dir( null, false );
		$location = array(
			'path' => '',
			'url'  => '',
		);
		if ( empty( $uploads['error'] ) ) {
			$location = array(
				'path' => untrailingslashit( wp_normalize_path( $uploads['basedir'] ) ) . '/' . self::FOLDER,
				'url'  => untrailingslashit( (string) $uploads['baseurl'] ) . '/' . self::FOLDER,
			);
		}
		/**
		 * Filters where downloaded fonts are stored and served from.
		 *
		 * @param mixed $location array( 'path' => absolute folder, 'url' => its URL ), both without a trailing slash.
		 */
		$filtered = apply_filters( 'optikit_fonts_location', $location );
		if ( is_array( $filtered ) && isset( $filtered['path'], $filtered['url'] ) && is_string( $filtered['path'] ) && is_string( $filtered['url'] ) ) {
			$path = untrailingslashit( wp_normalize_path( $filtered['path'] ) );
			// An absolute path without "..": the folder is created, filled and deleted by OptiKit.
			if ( '' !== $path && path_is_absolute( $path ) && false === strpos( $path . '/', '/../' ) ) {
				$location = array(
					'path' => $path,
					'url'  => untrailingslashit( esc_url_raw( $filtered['url'] ) ),
				);
			}
		}
		self::$location = $location;
		return $location;
	}

	/**
	 * Forgets the resolved location (after a filter change, in tests).
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$location  = null;
		self::$available = array();
	}

	/**
	 * Folder of one font ('' when the font is unknown or uploads are unavailable).
	 *
	 * @param string $slug Font slug.
	 * @return string
	 */
	public static function dir( string $slug ): string {
		if ( null === self::font( $slug ) ) {
			return '';
		}
		if ( self::is_bundled( $slug ) ) {
			return OPTIKIT_PATH . 'assets/fonts/' . $slug;
		}
		$base = self::location()['path'];
		return '' === $base ? '' : $base . '/' . $slug;
	}

	/**
	 * URL of a font folder, with a trailing slash ('' when unknown).
	 *
	 * @param string $slug Font slug.
	 * @return string
	 */
	public static function url( string $slug ): string {
		if ( null === self::font( $slug ) ) {
			return '';
		}
		if ( self::is_bundled( $slug ) ) {
			return plugins_url( 'assets/fonts/' . $slug . '/', OPTIKIT_FILE );
		}
		$base = self::location()['url'];
		return '' === $base ? '' : $base . '/' . $slug . '/';
	}

	/**
	 * Whether every file of a font and its license are present with the
	 * catalogue size (the SHA-256 is checked when the font is installed).
	 *
	 * @param string $slug Font slug.
	 * @return bool
	 */
	public static function is_available( string $slug ): bool {
		if ( ! isset( self::$available[ $slug ] ) ) {
			self::$available[ $slug ] = self::check( $slug );
		}
		return self::$available[ $slug ];
	}

	/**
	 * Checks the files of a font on disk (uncached).
	 *
	 * @param string $slug Font slug.
	 * @return bool
	 */
	private static function check( string $slug ): bool {
		$font = self::font( $slug );
		$dir  = self::dir( $slug );
		if ( null === $font || '' === $dir || ! is_readable( $dir . '/' . self::LICENSE ) ) {
			return false;
		}
		foreach ( (array) $font['faces'] as $face ) {
			$file = $dir . '/' . $face['file'];
			if ( ! is_readable( $file ) || (int) filesize( $file ) !== (int) $face['size'] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Faces of a font with their URLs (empty when a file is missing).
	 *
	 * @param string $slug Font slug.
	 * @return array<int, array{family: string, url: string, weight: string, range: string}>
	 */
	public static function faces( string $slug ): array {
		$font = self::font( $slug );
		if ( null === $font || ! self::is_available( $slug ) ) {
			return array();
		}
		$url   = self::url( $slug );
		$faces = array();
		foreach ( (array) $font['faces'] as $face ) {
			$faces[] = array(
				'family' => (string) $font['family'],
				'url'    => $url . $face['file'],
				'weight' => (string) $face['weight'],
				'range'  => (string) $face['range'],
			);
		}
		return $faces;
	}

	/**
	 * Download size of a font: its files and the license, in bytes.
	 *
	 * @param string $slug Font slug.
	 * @return int
	 */
	public static function download_size( string $slug ): int {
		$font = self::font( $slug );
		if ( null === $font ) {
			return 0;
		}
		$size = (int) $font['license_file']['size'];
		foreach ( (array) $font['faces'] as $face ) {
			$size += (int) $face['size'];
		}
		return $size;
	}
}
