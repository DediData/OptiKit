<?php
/**
 * Bundles the catalogue fonts and generates src/Fonts/Catalogue.php (ADR-0026).
 *
 * Development tool, not shipped; run it on a developer machine only. For every
 * font below it reads the pinned Fontsource package (index.css, LICENSE and the
 * normal-style variable WOFF2 files of the listed subsets) from the npm CDN,
 * refuses a license that is not the SIL Open Font License, writes the files to
 * assets/fonts/<slug>/ with the license as OFL.txt, and records each face's
 * file, weight range, unicode-range and SHA-256 in the catalogue. The plugin
 * itself never downloads anything.
 *
 * Usage: php tools/build-font-catalogue.php [--check]
 *
 * @package Optikit
 */

// phpcs:disable -- CLI build tool, not part of the plugin.

$fonts = array(
	// slug => array( name, package, version, subsets ).
	'inter'             => array( 'Inter', '@fontsource-variable/inter', '6.0.0', array( 'latin', 'latin-ext', 'cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'vietnamese' ) ),
	'noto-sans'         => array( 'Noto Sans', '@fontsource-variable/noto-sans', '6.0.0', array( 'latin', 'latin-ext', 'cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'vietnamese' ) ),
	'open-sans'         => array( 'Open Sans', '@fontsource-variable/open-sans', '6.0.0', array( 'latin', 'latin-ext', 'cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'vietnamese' ) ),
	'source-sans-3'     => array( 'Source Sans 3', '@fontsource-variable/source-sans-3', '6.0.0', array( 'latin', 'latin-ext', 'cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'vietnamese' ) ),
	'vazirmatn'         => array( 'Vazirmatn', '@fontsource-variable/vazirmatn', '6.0.0', array( 'arabic' ) ),
	'noto-sans-arabic'  => array( 'Noto Sans Arabic', '@fontsource-variable/noto-sans-arabic', '6.0.0', array( 'arabic' ) ),
	'noto-naskh-arabic' => array( 'Noto Naskh Arabic', '@fontsource-variable/noto-naskh-arabic', '6.0.0', array( 'arabic' ) ),
	'noto-kufi-arabic'  => array( 'Noto Kufi Arabic', '@fontsource-variable/noto-kufi-arabic', '6.0.0', array( 'arabic' ) ),
	'heebo'             => array( 'Heebo', '@fontsource-variable/heebo', '6.0.0', array( 'hebrew' ) ),
	'rubik'             => array( 'Rubik', '@fontsource-variable/rubik', '6.0.0', array( 'hebrew' ) ),
	'assistant'         => array( 'Assistant', '@fontsource-variable/assistant', '6.0.0', array( 'hebrew' ) ),
	'noto-sans-hebrew'  => array( 'Noto Sans Hebrew', '@fontsource-variable/noto-sans-hebrew', '6.0.0', array( 'hebrew' ) ),
);

$cdn   = 'https://cdn.jsdelivr.net/npm/'; // Build time only.
$out   = array();
$files = array();
foreach ( $fonts as $slug => list( $name, $package, $version, $subsets ) ) {
	$base    = $cdn . $package . '@' . $version . '/';
	$license = get( $base . 'LICENSE' );
	if ( false === stripos( $license, 'SIL Open Font License' ) ) {
		fwrite( STDERR, "$slug: license is not OFL\n" );
		exit( 1 );
	}
	$css   = get( $base . 'index.css' );
	$faces = array();
	preg_match_all( '/@font-face\s*\{(.*?)\}/s', $css, $blocks );
	foreach ( $blocks[1] as $block ) {
		if ( ! preg_match( "/font-style:\s*normal/", $block ) || ! preg_match( "/src:\s*url\(\.\/files\/([a-z0-9-]+)-wght-normal\.woff2\)/", $block, $src ) ) {
			continue;
		}
		$subset = '';
		foreach ( $subsets as $candidate ) {
			$suffix = '-' . $candidate;
			if ( substr( $src[1], -strlen( $suffix ) ) === $suffix && strlen( $candidate ) > strlen( $subset ) ) {
				$subset = $candidate;
			}
		}
		if ( '' === $subset ) {
			continue;
		}
		$src = array( $src[0], substr( $src[1], 0, -strlen( $subset ) - 1 ) );
		preg_match( '/font-weight:\s*([0-9 ]+);/', $block, $weight );
		preg_match( '/unicode-range:\s*([^;]+);/', $block, $range );
		$file    = $src[1] . '-' . $subset . '-wght-normal.woff2';
		$data    = get( $base . 'files/' . $file );
		$files[ $slug ][ $file ] = $data;
		$faces[] = array(
			'subset' => $subset,
			'file'   => $file,
			'sha256' => hash( 'sha256', $data ),
			'size'   => strlen( $data ),
			'weight' => trim( $weight[1] ),
			'range'  => trim( $range[1] ),
		);
	}
	if ( array() === $faces ) {
		fwrite( STDERR, "$slug: no faces for " . implode( ',', $subsets ) . "\n" );
		exit( 1 );
	}
	$files[ $slug ]['OFL.txt'] = $license;
	$out[ $slug ] = array(
		'name'    => $name,
		'family'  => 'OptiKit ' . $name,
		'source'  => $package . ' ' . $version,
		'license' => 'OFL-1.1',
		'faces'   => $faces,
	);
	fwrite( STDERR, sprintf( "%s: %d faces, %d bytes\n", $slug, count( $faces ), array_sum( array_column( $faces, 'size' ) ) ) );
}

$php  = "<?php\n/**\n * Font catalogue: the OFL fonts bundled in assets/fonts/ (ADR-0026). Generated\n * by tools/build-font-catalogue.php from pinned Fontsource packages; do not edit.\n *\n * @package Optikit\n */\n\nnamespace Optikit\\Fonts;\n\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n\n/**\n * Bundled font files (assets/fonts/<slug>/) with their SHA-256 hashes.\n */\nfinal class Catalogue {\n\n\t/**\n\t * Fonts by slug.\n\t */\n\tconst FONTS = " . export( $out, 1 ) . ";\n}\n";
$target = dirname( __DIR__ ) . '/src/Fonts/Catalogue.php';
if ( in_array( '--check', $argv, true ) ) {
	echo file_get_contents( $target ) === $php ? "Catalogue up to date\n" : "Catalogue differs\n";
	exit( file_get_contents( $target ) === $php ? 0 : 1 );
}
file_put_contents( $target, $php );
$root = dirname( __DIR__ ) . '/assets/fonts';
foreach ( glob( $root . '/*/*' ) ?: array() as $old ) {
	unlink( $old );
}
foreach ( $files as $slug => $list ) {
	if ( ! is_dir( $root . '/' . $slug ) ) {
		mkdir( $root . '/' . $slug, 0755, true );
	}
	foreach ( $list as $name => $data ) {
		file_put_contents( $root . '/' . $slug . '/' . $name, $data );
	}
}
echo "wrote src/Fonts/Catalogue.php and assets/fonts/\n";

function get( string $url ): string {
	$data = file_get_contents( $url );
	if ( false === $data || '' === $data ) {
		fwrite( STDERR, "download failed: $url\n" );
		exit( 1 );
	}
	return $data;
}

function export( $value, int $depth ): string {
	$tab = str_repeat( "\t", $depth );
	if ( ! is_array( $value ) ) {
		return is_int( $value ) ? (string) $value : var_export( $value, true );
	}
	$list  = array_keys( $value ) === range( 0, count( $value ) - 1 );
	$lines = array();
	$width = $list ? 0 : max( array_map( static function ( $k ) { return strlen( var_export( $k, true ) ); }, array_keys( $value ) ) );
	foreach ( $value as $k => $v ) {
		$lines[] = $tab . "\t" . ( $list ? '' : str_pad( var_export( $k, true ), $width ) . ' => ' ) . export( $v, $depth + 1 ) . ',';
	}
	return "array(\n" . implode( "\n", $lines ) . "\n" . $tab . ')';
}
