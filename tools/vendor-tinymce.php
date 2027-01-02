<?php
/**
 * Vendors or verifies the official TinyMCE plugins of the Classic Editor
 * Toolbar module (R156, ADR-0062). Development only; not in the release zip.
 *
 * The files come from the official npm package `tinymce@<version>` (LGPL-2.1):
 * only `plugins/<name>/plugin.min.js` of the listed plugins, plus the CSS a
 * plugin loads into the editor itself (codesample: css/prism.css,
 * visualblocks: css/visualblocks.css), and the package's license.txt. The
 * manifest records the version, the tarball integrity and a SHA-256 per file.
 *
 * Usage:
 *   php tools/vendor-tinymce.php --verify
 *       Offline: every file listed in the manifest exists with its SHA-256 and
 *       no other file is in the folder. With OPTIKIT_WP_PATH set, also checks
 *       that WordPress's bundled TinyMCE has the vendored major.minor.patch and
 *       that WordPress's own copies of shared plugins (hr, lists, charmap …)
 *       are byte-identical to the same npm build.
 *   php tools/vendor-tinymce.php --vendor [--version=4.9.11] [--from=<unpacked package dir>]
 *       Downloads `tinymce-<version>.tgz` from the npm registry (checks its
 *       sha512 integrity against `npm view`), or reads an unpacked package,
 *       and rewrites modules/classic-editor-toolbar/tinymce/ and its manifest.
 *       Update Classic_Editor_Toolbar::VENDORED afterwards when the version changes.
 *
 * @package Optikit
 */

// phpcs:disable -- CLI development tool, not part of the plugin (excluded from the zip by .distignore).

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' ); // Lets the ABSPATH guard rule pass; this script never runs inside WordPress.
}

const OPTIKIT_TMCE_PLUGINS = array( 'advlist', 'anchor', 'code', 'codesample', 'contextmenu', 'importcss', 'insertdatetime', 'nonbreaking', 'print', 'searchreplace', 'table', 'toc', 'visualblocks', 'visualchars' );
const OPTIKIT_TMCE_EXTRA   = array( 'plugins/codesample/css/prism.css', 'plugins/visualblocks/css/visualblocks.css' );
const OPTIKIT_TMCE_SHARED  = array( 'charmap', 'colorpicker', 'directionality', 'fullscreen', 'hr', 'image', 'link', 'lists', 'media', 'paste', 'tabfocus', 'textcolor' );

$optikit_root = dirname( __DIR__ );
$optikit_dir  = $optikit_root . '/modules/classic-editor-toolbar/tinymce';
$optikit_args = array_slice( $argv, 1 );

/**
 * Prints a message and exits with an error.
 *
 * @param string $message Message.
 * @return void
 */
function optikit_tmce_fail( string $message ): void {
	fwrite( STDERR, 'vendor-tinymce: ' . $message . PHP_EOL );
	exit( 1 );
}

/**
 * Value of a --name=value argument.
 *
 * @param array<int, string> $args Arguments.
 * @param string             $name Name.
 * @return string
 */
function optikit_tmce_arg( array $args, string $name ): string {
	foreach ( $args as $arg ) {
		if ( 0 === strpos( $arg, '--' . $name . '=' ) ) {
			return substr( $arg, strlen( $name ) + 3 );
		}
	}
	return '';
}

/**
 * The files the module ships, relative to the package root.
 *
 * @return array<int, string>
 */
function optikit_tmce_files(): array {
	$files = array();
	foreach ( OPTIKIT_TMCE_PLUGINS as $plugin ) {
		$files[] = 'plugins/' . $plugin . '/plugin.min.js';
	}
	$files = array_merge( $files, OPTIKIT_TMCE_EXTRA );
	sort( $files );
	return $files;
}

/**
 * Version of WordPress's bundled TinyMCE (major.minor.patch) read from tinymce.min.js.
 *
 * @param string $wp WordPress path.
 * @return string
 */
function optikit_tmce_wp_version( string $wp ): string {
	$js = (string) @file_get_contents( rtrim( $wp, '/' ) . '/wp-includes/js/tinymce/tinymce.min.js' );
	return preg_match( '/majorVersion:"(\d+)",minorVersion:"(\d+)\.(\d+)"/', $js, $m ) ? $m[1] . '.' . $m[2] . '.' . $m[3] : '';
}

if ( in_array( '--verify', $optikit_args, true ) ) {
	$manifest = json_decode( (string) @file_get_contents( $optikit_dir . '/manifest.json' ), true );
	if ( ! is_array( $manifest ) || ! isset( $manifest['version'], $manifest['files'] ) || ! is_array( $manifest['files'] ) ) {
		optikit_tmce_fail( 'manifest.json missing or unreadable' );
	}
	$expected = array_merge( array_keys( $manifest['files'] ), array( 'manifest.json', 'license.txt' ) );
	$errors   = array();
	foreach ( $manifest['files'] as $file => $sha ) {
		$path = $optikit_dir . '/' . $file;
		if ( ! is_file( $path ) ) {
			$errors[] = "missing $file";
		} elseif ( hash_file( 'sha256', $path ) !== $sha ) {
			$errors[] = "checksum mismatch $file";
		}
	}
	if ( optikit_tmce_files() !== array_values( array_diff( array_keys( $manifest['files'] ), array( 'license.txt' ) ) ) ) {
		$errors[] = 'manifest does not list exactly the expected plugin files';
	}
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $optikit_dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $iterator as $item ) {
		$rel = substr( (string) $item, strlen( $optikit_dir ) + 1 );
		if ( ! in_array( $rel, $expected, true ) ) {
			$errors[] = "unexpected file $rel";
		}
	}
	$wp = (string) getenv( 'OPTIKIT_WP_PATH' );
	if ( '' !== $wp ) {
		$wp_version = optikit_tmce_wp_version( $wp );
		if ( $wp_version !== $manifest['version'] ) {
			$errors[] = "WordPress bundles TinyMCE $wp_version, the module vendors {$manifest['version']}: re-vendor with --vendor --version=$wp_version";
		}
		foreach ( (array) ( $manifest['shared'] ?? array() ) as $plugin => $sha ) {
			$core = rtrim( $wp, '/' ) . '/wp-includes/js/tinymce/plugins/' . $plugin . '/plugin.min.js';
			if ( is_file( $core ) && hash_file( 'sha256', $core ) !== $sha ) {
				$errors[] = "WordPress's $plugin plugin is not the npm {$manifest['version']} build";
			}
		}
	}
	if ( array() !== $errors ) {
		optikit_tmce_fail( implode( PHP_EOL . '  ', array_merge( array( 'verify failed:' ), $errors ) ) );
	}
	echo 'TinyMCE plugins ' . $manifest['version'] . ' verified (' . count( $manifest['files'] ) . ' files' . ( '' !== $wp ? ', WordPress TinyMCE ' . optikit_tmce_wp_version( $wp ) : '' ) . ').' . PHP_EOL;
	exit( 0 );
}

if ( ! in_array( '--vendor', $optikit_args, true ) ) {
	optikit_tmce_fail( 'usage: php tools/vendor-tinymce.php --verify | --vendor [--version=X.Y.Z] [--from=<package dir>]' );
}

$optikit_version = optikit_tmce_arg( $optikit_args, 'version' );
$optikit_version = '' === $optikit_version ? '4.9.11' : $optikit_version;
if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $optikit_version ) ) {
	optikit_tmce_fail( 'bad version' );
}
$optikit_from      = optikit_tmce_arg( $optikit_args, 'from' );
$optikit_integrity = '';
$optikit_tarball   = 'https://registry.npmjs.org/tinymce/-/tinymce-' . $optikit_version . '.tgz';
$optikit_tmp       = '';
if ( '' === $optikit_from ) {
	$optikit_tmp = sys_get_temp_dir() . '/optikit-tinymce-' . getmypid();
	@mkdir( $optikit_tmp, 0700, true );
	$optikit_integrity = trim( (string) shell_exec( 'npm view ' . escapeshellarg( 'tinymce@' . $optikit_version ) . ' dist.integrity 2>/dev/null' ) );
	$data              = @file_get_contents( $optikit_tarball );
	if ( false === $data || 0 !== strpos( $optikit_integrity, 'sha512-' ) ) {
		optikit_tmce_fail( 'download or integrity lookup failed' );
	}
	if ( 'sha512-' . base64_encode( hash( 'sha512', $data, true ) ) !== $optikit_integrity ) {
		optikit_tmce_fail( 'tarball integrity mismatch' );
	}
	file_put_contents( $optikit_tmp . '/p.tgz', $data );
	exec( 'tar -xzf ' . escapeshellarg( $optikit_tmp . '/p.tgz' ) . ' -C ' . escapeshellarg( $optikit_tmp ), $out, $code );
	if ( 0 !== $code ) {
		optikit_tmce_fail( 'tar failed' );
	}
	$optikit_from = $optikit_tmp . '/package';
}
$optikit_package = json_decode( (string) @file_get_contents( $optikit_from . '/package.json' ), true );
if ( ! is_array( $optikit_package ) || 'tinymce' !== ( $optikit_package['name'] ?? '' ) || $optikit_version !== ( $optikit_package['version'] ?? '' ) ) {
	optikit_tmce_fail( 'not the tinymce ' . $optikit_version . ' package: ' . $optikit_from );
}

// Fresh folder: only the listed files.
if ( is_dir( $optikit_dir ) ) {
	exec( 'rm -rf ' . escapeshellarg( $optikit_dir ) );
}
$optikit_manifest = array(
	'package'   => 'tinymce',
	'version'   => $optikit_version,
	'license'   => (string) ( $optikit_package['license'] ?? '' ),
	'source'    => $optikit_tarball,
	'integrity' => $optikit_integrity,
	'notes'     => 'Official npm build, unmodified. Only plugin.min.js of each plugin and the CSS a plugin loads into the editor itself. Regenerate with: php tools/vendor-tinymce.php --vendor --version=' . $optikit_version,
	'files'     => array(),
	'shared'    => array(),
);
foreach ( array_merge( optikit_tmce_files(), array( 'license.txt' ) ) as $optikit_file ) {
	$source = $optikit_from . '/' . $optikit_file;
	if ( ! is_file( $source ) ) {
		optikit_tmce_fail( 'missing in package: ' . $optikit_file );
	}
	$target = $optikit_dir . '/' . $optikit_file;
	@mkdir( dirname( $target ), 0755, true );
	copy( $source, $target );
	$optikit_manifest['files'][ $optikit_file ] = hash_file( 'sha256', $target );
}
ksort( $optikit_manifest['files'] );
// SHA-256 of the npm build's copies of plugins WordPress also bundles: --verify compares WordPress's copies with them.
foreach ( OPTIKIT_TMCE_SHARED as $optikit_plugin ) {
	$optikit_manifest['shared'][ $optikit_plugin ] = hash_file( 'sha256', $optikit_from . '/plugins/' . $optikit_plugin . '/plugin.min.js' );
}
file_put_contents( $optikit_dir . '/manifest.json', json_encode( $optikit_manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n" );
if ( '' !== $optikit_tmp ) {
	exec( 'rm -rf ' . escapeshellarg( $optikit_tmp ) );
}
echo 'Vendored TinyMCE ' . $optikit_version . ' plugins into ' . $optikit_dir . PHP_EOL;
