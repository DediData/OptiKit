<?php
/**
 * Builds the font catalogue, the bundled default font and the font release
 * assets (ADR-0034, which supersedes ADR-0026).
 *
 * Development tool, not shipped; run it on a developer machine only. For every
 * font below it takes the pinned upstream files (a Fontsource package of the
 * Google Fonts build, or the official release zip of the font project, whose
 * own SHA-256 is pinned here), refuses a licence that is not the SIL Open Font
 * License, and writes:
 *
 * - src/Fonts/Catalogue.php: per font its name, script, style, licence,
 *   upstream, release tag, licence file and faces (file, SHA-256, size,
 *   weight range, unicode-range);
 * - assets/fonts/<slug>/ for the bundled fonts (OFL.txt next to the files);
 * - build/fonts/<release>/: every file of every font plus <slug>-OFL.txt,
 *   flat, to upload to the GitHub release <release> of the font repository
 *   ($font_repo below, OPTIKIT_FONT_REPO to override; ADR-0055). The
 *   plugin downloads a font from there on an admin action and checks every
 *   file against the catalogue's SHA-256 before it uses it.
 *
 * Font files are byte-identical copies of the upstream WOFF2 files (only
 * renamed); nothing is subset or converted here.
 *
 * Usage: php tools/build-font-catalogue.php [--check]
 *
 * @package Optikit
 */

// phpcs:disable -- CLI build tool, not part of the plugin.

const RELEASE = 'fonts-1';

// unicode-range of the Arabic subset (Google Fonts / Fontsource), used for fonts taken from a release zip.
const ARABIC_RANGE = 'U+0600-06FF, U+0750-077F, U+0870-088E, U+0890-0891, U+0897-08E1, U+08E3-08FF, U+200C-200E, U+2010-2011, U+204F, U+2E41, U+FB50-FDFF, U+FE70-FE74, U+FE76-FEFC, U+102E0-102FB, U+10E60-10E7E, U+10EC2-10EC4, U+10EFC-10EFF, U+1EE00-1EEFF';

$latin = array( 'latin', 'latin-ext', 'cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'vietnamese' );

/*
 * slug => definition. Fontsource: package, version, subsets, optional static weights.
 * Zip: url, sha256 of the zip, faces (path in zip => weight), licence path.
 */
$fonts = array(
	// Latin, Greek, Cyrillic, Vietnamese (module fonts).
	'inter'                => array( 'name' => 'Inter', 'script' => 'latin', 'style' => 'sans', 'upstream' => 'https://github.com/rsms/inter', 'fontsource' => array( '@fontsource-variable/inter', '6.0.0', $latin ) ),
	'noto-sans'            => array( 'name' => 'Noto Sans', 'script' => 'latin', 'style' => 'sans', 'upstream' => 'https://github.com/notofonts/latin-greek-cyrillic', 'fontsource' => array( '@fontsource-variable/noto-sans', '6.0.0', $latin ) ),
	'open-sans'            => array( 'name' => 'Open Sans', 'script' => 'latin', 'style' => 'sans', 'upstream' => 'https://github.com/googlefonts/opensans', 'fontsource' => array( '@fontsource-variable/open-sans', '6.0.0', $latin ) ),
	'source-sans-3'        => array( 'name' => 'Source Sans 3', 'script' => 'latin', 'style' => 'sans', 'upstream' => 'https://github.com/adobe-fonts/source-sans', 'fontsource' => array( '@fontsource-variable/source-sans-3', '6.0.0', $latin ) ),
	// Arabic script (module fonts-arabic). Vazirmatn is bundled: it is the default and must work offline.
	'vazirmatn'            => array( 'name' => 'Vazirmatn', 'script' => 'arabic', 'style' => 'sans', 'bundled' => true, 'upstream' => 'https://github.com/rastikerdar/vazirmatn', 'fontsource' => array( '@fontsource-variable/vazirmatn', '6.0.0', array( 'arabic' ) ) ),
	'estedad'              => array( 'name' => 'Estedad', 'script' => 'arabic', 'style' => 'sans', 'upstream' => 'https://github.com/aminabedi68/Estedad', 'fontsource' => array( '@fontsource-variable/estedad', '6.0.0', array( 'arabic' ) ) ),
	'sahel'                => array(
		'name'     => 'Sahel',
		'script'   => 'arabic',
		'style'    => 'sans',
		'upstream' => 'https://github.com/rastikerdar/sahel-font',
		'zip'      => array( 'https://github.com/rastikerdar/sahel-font/releases/download/v3.4.0/sahel-font-v3.4.0.zip', 'sahel-font v3.4.0', array( 'Sahel-VF.woff2' => '400 900' ), 'LICENSE' ),
	),
	'samim'                => array(
		'name'     => 'Samim',
		'script'   => 'arabic',
		'style'    => 'sans',
		'upstream' => 'https://github.com/rastikerdar/samim-font',
		'zip'      => array( 'https://github.com/rastikerdar/samim-font/releases/download/v4.0.5/samim-font-v4.0.5.zip', 'samim-font v4.0.5', array( 'Without-Latin/Samim-WOL.woff2' => '400', 'Without-Latin/Samim-Medium-WOL.woff2' => '500', 'Without-Latin/Samim-Bold-WOL.woff2' => '700' ), 'LICENSE' ),
	),
	'shabnam'              => array(
		'name'     => 'Shabnam',
		'script'   => 'arabic',
		'style'    => 'sans',
		'upstream' => 'https://github.com/rastikerdar/shabnam-font',
		'zip'      => array( 'https://github.com/rastikerdar/shabnam-font/releases/download/v5.0.1/shabnam-font-v5.0.1.zip', 'shabnam-font v5.0.1', array( 'Without-Latin/Shabnam-Light-WOL.woff2' => '300', 'Without-Latin/Shabnam-WOL.woff2' => '400', 'Without-Latin/Shabnam-Medium-WOL.woff2' => '500', 'Without-Latin/Shabnam-Bold-WOL.woff2' => '700' ), 'LICENSE' ),
	),
	'mikhak'               => array( 'name' => 'Mikhak', 'script' => 'arabic', 'style' => 'rounded', 'upstream' => 'https://github.com/aminabedi68/Mikhak', 'fontsource' => array( '@fontsource-variable/mikhak', '6.0.0', array( 'arabic' ) ) ),
	'ibm-plex-sans-arabic' => array( 'name' => 'IBM Plex Sans Arabic', 'script' => 'arabic', 'style' => 'sans', 'upstream' => 'https://github.com/IBM/plex', 'fontsource' => array( '@fontsource/ibm-plex-sans-arabic', '6.0.0', array( 'arabic' ), array( '300', '400', '500', '600', '700' ) ) ),
	'noto-sans-arabic'     => array( 'name' => 'Noto Sans Arabic', 'script' => 'arabic', 'style' => 'sans', 'upstream' => 'https://github.com/notofonts/arabic', 'fontsource' => array( '@fontsource-variable/noto-sans-arabic', '6.0.0', array( 'arabic' ) ) ),
	'noto-kufi-arabic'     => array( 'name' => 'Noto Kufi Arabic', 'script' => 'arabic', 'style' => 'sans', 'upstream' => 'https://github.com/notofonts/arabic', 'fontsource' => array( '@fontsource-variable/noto-kufi-arabic', '6.0.0', array( 'arabic' ) ) ),
	'noto-naskh-arabic'    => array( 'name' => 'Noto Naskh Arabic', 'script' => 'arabic', 'style' => 'serif', 'upstream' => 'https://github.com/notofonts/arabic', 'fontsource' => array( '@fontsource-variable/noto-naskh-arabic', '6.0.0', array( 'arabic' ) ) ),
	'markazi-text'         => array( 'name' => 'Markazi Text', 'script' => 'arabic', 'style' => 'serif', 'upstream' => 'https://github.com/googlefonts/markazitext', 'fontsource' => array( '@fontsource-variable/markazi-text', '6.0.1', array( 'arabic' ) ) ),
	'parastoo'             => array(
		'name'     => 'Parastoo',
		'script'   => 'arabic',
		'style'    => 'serif',
		'upstream' => 'https://github.com/rastikerdar/parastoo-font',
		'zip'      => array( 'https://github.com/rastikerdar/parastoo-font/releases/download/v2.0.1/parastoo-font-v2.0.1.zip', 'parastoo-font v2.0.1', array( 'web/Without-Latin/Parastoo-WOL.woff2' => '400', 'web/Without-Latin/Parastoo-Bold-WOL.woff2' => '700' ), 'LICENSE' ),
	),
	// Hebrew (module fonts-hebrew).
	'heebo'                => array( 'name' => 'Heebo', 'script' => 'hebrew', 'style' => 'sans', 'upstream' => 'https://github.com/OdedEzer/heebo', 'fontsource' => array( '@fontsource-variable/heebo', '6.0.0', array( 'hebrew' ) ) ),
	'rubik'                => array( 'name' => 'Rubik', 'script' => 'hebrew', 'style' => 'sans', 'upstream' => 'https://github.com/googlefonts/rubik', 'fontsource' => array( '@fontsource-variable/rubik', '6.0.0', array( 'hebrew' ) ) ),
	'assistant'            => array( 'name' => 'Assistant', 'script' => 'hebrew', 'style' => 'sans', 'upstream' => 'https://github.com/hafontia/Assistant', 'fontsource' => array( '@fontsource-variable/assistant', '6.0.0', array( 'hebrew' ) ) ),
	'noto-sans-hebrew'     => array( 'name' => 'Noto Sans Hebrew', 'script' => 'hebrew', 'style' => 'sans', 'upstream' => 'https://github.com/notofonts/hebrew', 'fontsource' => array( '@fontsource-variable/noto-sans-hebrew', '6.0.0', array( 'hebrew' ) ) ),
);

// SHA-256 of the upstream release zips, pinned in tools/font-sources.sha256 (checked before anything is taken from them).
$zip_sha256 = array();
$pins = __DIR__ . '/font-sources.sha256';
if ( is_readable( $pins ) ) {
	foreach ( file( $pins, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) as $line ) {
		list( $hash, $url ) = preg_split( '/\s+/', trim( $line ), 2 );
		$zip_sha256[ $url ] = $hash;
	}
}

$cdn   = 'https://cdn.jsdelivr.net/npm/'; // Build time only; the plugin never contacts it.
// Repository whose releases serve the font files at run time (written into Catalogue::DOWNLOAD_BASE).
// Deliberately explicit, not taken from the git remote: sites download from this address, and
// installed versions keep the old address for ever (ADR-0055). Change it only with a new fonts release there.
$font_repo = getenv( 'OPTIKIT_FONT_REPO' ) ?: 'DediData/OptiKit';
if ( ! preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $font_repo ) ) {
	fwrite( STDERR, "OPTIKIT_FONT_REPO must be owner/name\n" );
	exit( 1 );
}
$root  = dirname( __DIR__ );
$cache = $root . '/build/font-cache';
@mkdir( $cache, 0755, true );
$out   = array();
$files = array();
foreach ( $fonts as $slug => $def ) {
	$faces = array();
	if ( isset( $def['fontsource'] ) ) {
		list( $package, $version, $subsets ) = $def['fontsource'];
		$weights = isset( $def['fontsource'][3] ) ? $def['fontsource'][3] : null;
		$base    = $cdn . $package . '@' . $version . '/';
		$license = get( $base . 'LICENSE' );
		$css     = get( $base . 'index.css' );
		$ranges  = array();
		preg_match_all( '/@font-face\s*\{(.*?)\}/s', $css, $blocks );
		foreach ( $blocks[1] as $block ) {
			if ( ! preg_match( '/font-style:\s*normal/', $block ) || ! preg_match( '/src:\s*url\(\.\/files\/([a-z0-9-]+?)-(wght|\d+)-normal\.woff2\)/', $block, $src ) ) {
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
			preg_match( '/font-weight:\s*([0-9 ]+);/', $block, $weight );
			preg_match( '/unicode-range:\s*([^;]+);/', $block, $range );
			$ranges[ $subset ] = array( substr( $src[1], 0, -strlen( $subset ) - 1 ), trim( $weight[1] ), trim( $range[1] ) );
		}
		foreach ( $subsets as $subset ) {
			if ( ! isset( $ranges[ $subset ] ) ) {
				fail( "$slug: subset $subset not found" );
			}
			list( $prefix, $weight, $range ) = $ranges[ $subset ];
			foreach ( null === $weights ? array( 'wght' ) : $weights as $w ) {
				$file = $prefix . '-' . $subset . '-' . $w . '-normal.woff2';
				$data = get( $base . 'files/' . $file );
				$name = $slug . '-' . $subset . '-' . $w . '-normal.woff2';
				$faces[] = face( $name, $data, $subset, 'wght' === $w ? $weight : $w, $range );
				$files[ $slug ][ $name ] = $data;
			}
		}
		$source = $package . ' ' . $version;
	} else {
		list( $url, $source, $map, $license_path ) = $def['zip'];
		$zip_file = $cache . '/' . basename( $url );
		if ( ! is_file( $zip_file ) ) {
			file_put_contents( $zip_file, get( $url ) );
		}
		$hash = hash_file( 'sha256', $zip_file );
		if ( ! isset( $zip_sha256[ $url ] ) ) {
			fail( "$slug: pin the zip first: echo '$hash  $url' >> tools/font-sources.sha256" );
		}
		if ( ! hash_equals( $zip_sha256[ $url ], $hash ) ) {
			fail( "$slug: zip SHA-256 mismatch ($hash)" );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $zip_file ) ) {
			fail( "$slug: cannot open zip" );
		}
		$license = from_zip( $zip, $license_path, $slug );
		foreach ( $map as $path => $weight ) {
			$data   = from_zip( $zip, $path, $slug );
			$w      = false === strpos( $weight, ' ' ) ? $weight : 'wght';
			$name   = $slug . '-arabic-' . $w . '-normal.woff2';
			$faces[] = face( $name, $data, 'arabic', $weight, ARABIC_RANGE );
			$files[ $slug ][ $name ] = $data;
		}
		$zip->close();
	}
	if ( false === stripos( $license, 'SIL Open Font License' ) ) {
		fail( "$slug: licence is not the SIL Open Font License" );
	}
	if ( array() === $faces ) {
		fail( "$slug: no faces" );
	}
	$files[ $slug ]['OFL.txt'] = $license;
	$out[ $slug ] = array(
		'name'     => $def['name'],
		'family'   => 'OptiKit ' . $def['name'],
		'script'   => $def['script'],
		'style'    => $def['style'],
		'license'  => 'OFL-1.1',
		'upstream' => $def['upstream'],
		'source'   => $source,
		'release'  => RELEASE,
		'bundled'  => ! empty( $def['bundled'] ),
		'license_file' => array(
			'file'   => $slug . '-OFL.txt',
			'sha256' => hash( 'sha256', $license ),
			'size'   => strlen( $license ),
		),
		'faces'    => $faces,
	);
	fwrite( STDERR, sprintf( "%-22s %2d faces %8d bytes\n", $slug, count( $faces ), array_sum( array_column( $faces, 'size' ) ) ) );
}

$php = "<?php\n/**\n * Font catalogue (ADR-0034). Generated by tools/build-font-catalogue.php from\n * pinned upstream files; do not edit.\n *\n * @package Optikit\n */\n\nnamespace Optikit\\Fonts;\n\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n\n/**\n * Every font OptiKit offers: bundled fonts live in assets/fonts/<slug>/, the\n * others are downloaded on demand from the GitHub release `release` of\n * " . $font_repo . " and checked against the SHA-256 of every file.\n */\nfinal class Catalogue {\n\n\t/**\n\t * Where the release assets are downloaded from (filter optikit_font_download_url).\n\t */\n\tconst DOWNLOAD_BASE = 'https://github.com/" . $font_repo . "/releases/download/';\n\n\t/**\n\t * Fonts by slug.\n\t */\n\tconst FONTS = " . export( $out, 1 ) . ";\n}\n";
$target = $root . '/src/Fonts/Catalogue.php';
if ( in_array( '--check', $argv, true ) ) {
	$same = file_get_contents( $target ) === $php;
	echo $same ? "Catalogue up to date\n" : "Catalogue differs\n";
	exit( $same ? 0 : 1 );
}
file_put_contents( $target, $php );

// Bundled fonts.
foreach ( glob( $root . '/assets/fonts/*/*' ) ?: array() as $old ) {
	unlink( $old );
}
foreach ( glob( $root . '/assets/fonts/*', GLOB_ONLYDIR ) ?: array() as $dir ) {
	rmdir( $dir );
}
foreach ( $out as $slug => $font ) {
	if ( ! $font['bundled'] ) {
		continue;
	}
	@mkdir( $root . '/assets/fonts/' . $slug, 0755, true );
	foreach ( $files[ $slug ] as $name => $data ) {
		file_put_contents( $root . '/assets/fonts/' . $slug . '/' . $name, $data );
	}
}

// Release assets (flat).
$release_dir = $root . '/build/fonts/' . RELEASE;
@mkdir( $release_dir, 0755, true );
foreach ( glob( $release_dir . '/*' ) ?: array() as $old ) {
	unlink( $old );
}
$sums = '';
foreach ( $files as $slug => $list ) {
	foreach ( $list as $name => $data ) {
		$asset = 'OFL.txt' === $name ? $slug . '-OFL.txt' : $name;
		file_put_contents( $release_dir . '/' . $asset, $data );
		$sums .= hash( 'sha256', $data ) . '  ' . $asset . "\n";
	}
}
file_put_contents( $release_dir . '/SHA256SUMS', $sums );
echo "wrote src/Fonts/Catalogue.php, assets/fonts/ (bundled) and build/fonts/" . RELEASE . "/ (release assets)\n";

function face( string $name, string $data, string $subset, string $weight, string $range ): array {
	if ( 'wOF2' !== substr( $data, 0, 4 ) ) {
		fail( "$name is not WOFF2" );
	}
	return array(
		'subset' => $subset,
		'file'   => $name,
		'sha256' => hash( 'sha256', $data ),
		'size'   => strlen( $data ),
		'weight' => $weight,
		'range'  => $range,
	);
}

function from_zip( ZipArchive $zip, string $suffix, string $slug ): string {
	for ( $i = 0; $i < $zip->numFiles; $i++ ) {
		$name = (string) $zip->getNameIndex( $i );
		if ( $name === $suffix || substr( $name, -strlen( '/' . $suffix ) ) === '/' . $suffix ) {
			return (string) $zip->getFromIndex( $i );
		}
	}
	fail( "$slug: $suffix not in zip" );
}

function get( string $url ): string {
	global $cache;
	$key = $cache . '/' . hash( 'sha256', $url );
	if ( is_file( $key ) ) {
		return (string) file_get_contents( $key );
	}
	$data = @file_get_contents( $url );
	if ( false === $data || '' === $data ) {
		fail( "download failed: $url" );
	}
	file_put_contents( $key, $data );
	return $data;
}

function fail( string $message ) {
	fwrite( STDERR, $message . "\n" );
	exit( 1 );
}

function export( $value, int $depth ): string {
	$tab = str_repeat( "\t", $depth );
	if ( ! is_array( $value ) ) {
		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}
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
