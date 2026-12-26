<?php
/**
 * The bundled font files (ADR-0026).
 *
 * @package Optikit
 */

namespace Optikit\Fonts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fonts ship with OptiKit in `assets/fonts/<slug>/` with their license as
 * OFL.txt, and are served from the site. Nothing is downloaded.
 */
final class Files {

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
	 * Directory of one font.
	 *
	 * @param string $slug Font slug.
	 * @return string
	 */
	public static function dir( string $slug ): string {
		return OPTIKIT_PATH . 'assets/fonts/' . sanitize_key( $slug );
	}

	/**
	 * Whether every file of a font and its license are present.
	 *
	 * @param string $slug Font slug.
	 * @return bool
	 */
	public static function is_available( string $slug ): bool {
		$font = self::font( $slug );
		if ( null === $font || ! is_readable( self::dir( $slug ) . '/OFL.txt' ) ) {
			return false;
		}
		foreach ( (array) $font['faces'] as $face ) {
			if ( ! is_readable( self::dir( $slug ) . '/' . $face['file'] ) ) {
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
		$url   = plugins_url( 'assets/fonts/' . sanitize_key( $slug ) . '/', OPTIKIT_FILE );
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
}
