<?php
/**
 * Downloads, verifies and installs catalogue fonts; deletes installed fonts (ADR-0034).
 *
 * @package Optikit
 */

namespace Optikit\Fonts;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Installs one font atomically:
 *
 * 1. every file of the catalogue entry (WOFF2 faces and the license) is
 *    downloaded with the WordPress HTTP API (`wp_safe_remote_get`, timeouts,
 *    size limit) into a temporary file;
 * 2. its size and SHA-256 must equal the catalogue values, a face must start
 *    with the WOFF2 signature; anything else aborts the install;
 * 3. the files are put into a fresh staging folder inside the fonts folder,
 *    which then replaces the font's folder by a rename; on any error the
 *    staging folder is removed and an existing folder stays untouched.
 *
 * File operations go through WP_Filesystem and only when it can write
 * directly (the uploads folder is written by PHP itself, like media uploads);
 * every path is built from the catalogue (slug and file names checked against
 * strict patterns) and checked to be inside the fonts folder.
 */
final class Installer {

	/**
	 * Option used as a short lock (one install or delete at a time).
	 */
	const LOCK = 'optikit_fonts_lock';

	/**
	 * Seconds after which a lock is considered stale.
	 */
	const LOCK_TTL = 300;

	/**
	 * Slug pattern.
	 */
	const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

	/**
	 * Installs (or repairs) a catalogue font.
	 *
	 * @param string $slug Font slug.
	 * @return true|WP_Error
	 */
	public static function install( string $slug ) {
		$font = Files::font( $slug );
		if ( null === $font || 1 !== preg_match( self::SLUG_PATTERN, $slug ) ) {
			return new WP_Error( 'optikit_font_unknown', __( 'Unknown font.', 'optikit' ), array( 'status' => 404 ) );
		}
		if ( Files::is_bundled( $slug ) ) {
			return true;
		}
		if ( ! wp_is_file_mod_allowed( 'optikit_font_install' ) ) {
			return new WP_Error( 'optikit_font_file_mods', __( 'File changes are disabled on this site (DISALLOW_FILE_MODS), so fonts cannot be downloaded.', 'optikit' ), array( 'status' => 403 ) );
		}
		$fs = self::filesystem();
		if ( $fs instanceof WP_Error ) {
			return $fs;
		}
		if ( ! self::lock() ) {
			return new WP_Error( 'optikit_font_busy', __( 'Another font is being installed or deleted. Please try again in a moment.', 'optikit' ), array( 'status' => 409 ) );
		}
		$temp    = array();
		$staging = '';
		try {
			$base = Files::location()['path'];
			self::cleanup_leftovers( $fs, $base );
			$staging = $base . '/.tmp-' . $slug . '-' . strtolower( wp_generate_password( 8, false, false ) );
			if ( ! $fs->mkdir( $staging, FS_CHMOD_DIR ) ) {
				return self::error( 'optikit_font_write', __( 'The fonts folder is not writable.', 'optikit' ) );
			}
			$files = array();
			foreach ( (array) $font['faces'] as $face ) {
				$files[ (string) $face['file'] ] = array( (string) $face['file'], (string) $face['sha256'], (int) $face['size'], true );
			}
			$license                 = $font['license_file'];
			$files[ Files::LICENSE ] = array( (string) $license['file'], (string) $license['sha256'], (int) $license['size'], false );
			foreach ( $files as $target => $file ) {
				list( $asset, $sha256, $size, $is_font ) = $file;
				$result                                  = self::download( $slug, (string) $font['release'], $asset, $sha256, $size, $is_font );
				if ( $result instanceof WP_Error ) {
					return $result;
				}
				$temp[] = $result;
				if ( ! $fs->move( $result, $staging . '/' . $target, true ) ) {
					return self::error( 'optikit_font_write', __( 'The fonts folder is not writable.', 'optikit' ) );
				}
				$fs->chmod( $staging . '/' . $target, FS_CHMOD_FILE );
			}
			// Swap: the old folder (a damaged or older copy) is replaced only when everything is in place.
			$target = $base . '/' . $slug;
			$old    = '';
			if ( $fs->exists( $target ) ) {
				$old = $base . '/.old-' . $slug . '-' . strtolower( wp_generate_password( 8, false, false ) );
				if ( ! $fs->move( $target, $old ) ) {
					return self::error( 'optikit_font_write', __( 'The installed copy of the font could not be replaced.', 'optikit' ) );
				}
			}
			if ( ! $fs->move( $staging, $target ) ) {
				if ( '' !== $old ) {
					$fs->move( $old, $target );
				}
				return self::error( 'optikit_font_write', __( 'The fonts folder is not writable.', 'optikit' ) );
			}
			$staging = '';
			if ( '' !== $old ) {
				$fs->delete( $old, true );
			}
			Files::reset();
			return true;
		} finally {
			foreach ( $temp as $file ) {
				if ( $fs->exists( $file ) ) {
					$fs->delete( $file );
				}
			}
			if ( '' !== $staging && self::inside( $staging, Files::location()['path'] ) ) {
				$fs->delete( $staging, true );
			}
			self::unlock();
		}
	}

	/**
	 * Deletes an installed font folder (callers check that it is not in use).
	 * Also deletes folders of fonts no longer in the catalogue.
	 *
	 * @param string $slug Folder name (font slug).
	 * @return true|WP_Error
	 */
	public static function delete( string $slug ) {
		if ( 1 !== preg_match( self::SLUG_PATTERN, $slug ) || Files::is_bundled( $slug ) ) {
			return new WP_Error( 'optikit_font_unknown', __( 'Unknown font.', 'optikit' ), array( 'status' => 404 ) );
		}
		$base = Files::location()['path'];
		$dir  = $base . '/' . $slug;
		if ( '' === $base || ! is_dir( $dir ) ) {
			return new WP_Error( 'optikit_font_not_installed', __( 'This font is not installed.', 'optikit' ), array( 'status' => 404 ) );
		}
		if ( ! self::inside( $dir, $base ) || is_link( $dir ) ) {
			return new WP_Error( 'optikit_font_path', __( 'The font folder is not where OptiKit expects it, so it was not deleted.', 'optikit' ), array( 'status' => 400 ) );
		}
		$fs = self::filesystem();
		if ( $fs instanceof WP_Error ) {
			return $fs;
		}
		if ( ! self::lock() ) {
			return new WP_Error( 'optikit_font_busy', __( 'Another font is being installed or deleted. Please try again in a moment.', 'optikit' ), array( 'status' => 409 ) );
		}
		try {
			if ( ! $fs->delete( $dir, true ) ) {
				return self::error( 'optikit_font_write', __( 'The font folder could not be deleted.', 'optikit' ) );
			}
			Files::reset();
			return true;
		} finally {
			self::unlock();
		}
	}

	/**
	 * Why fonts cannot be installed on this site, or '' when they can.
	 *
	 * @return string
	 */
	public static function problem(): string {
		if ( ! wp_is_file_mod_allowed( 'optikit_font_install' ) ) {
			return __( 'File changes are disabled on this site (DISALLOW_FILE_MODS), so fonts cannot be downloaded.', 'optikit' );
		}
		$base = Files::location()['path'];
		if ( '' === $base ) {
			return __( 'The uploads folder is not available.', 'optikit' );
		}
		$dir = $base;
		while ( ! is_dir( $dir ) && dirname( $dir ) !== $dir ) {
			$dir = dirname( $dir );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( ! wp_is_writable( $dir ) || 'direct' !== get_filesystem_method( array(), $dir, true ) ) {
			return __( 'WordPress cannot write to the uploads folder directly, so fonts cannot be installed.', 'optikit' );
		}
		return '';
	}

	/**
	 * Removes what OptiKit put in the fonts folder (uninstall): the folders of
	 * catalogue fonts and staging/backup leftovers, then the folder itself
	 * only when it is empty. The location is filterable
	 * (`optikit_fonts_location`) and may point at a shared folder, so nothing
	 * else in it is ever deleted.
	 *
	 * @return void
	 */
	public static function remove_all(): void {
		Files::reset();
		$base = Files::location()['path'];
		delete_option( self::LOCK );
		if ( '' === $base || ! is_dir( $base ) || is_link( $base ) ) {
			return;
		}
		$fs = self::filesystem( false );
		if ( $fs instanceof WP_Error ) {
			return;
		}
		foreach ( self::removable( $base ) as $path ) {
			$fs->delete( $path, true );
		}
		$left = scandir( $base );
		if ( is_array( $left ) && array() === array_diff( $left, array( '.', '..' ) ) ) {
			$fs->rmdir( $base );
		}
	}

	/**
	 * Folders below the fonts folder that OptiKit created: catalogue font
	 * slugs and `.tmp-*` / `.old-*` staging folders (never symlinks).
	 *
	 * @param string $base Fonts folder.
	 * @return array<int, string> Absolute paths.
	 */
	public static function removable( string $base ): array {
		$out = array();
		foreach ( (array) scandir( $base ) as $name ) {
			$name = (string) $name;
			$path = $base . '/' . $name;
			if ( ! is_dir( $path ) || is_link( $path ) ) {
				continue;
			}
			if ( isset( Catalogue::FONTS[ $name ] ) || 1 === preg_match( '/^\.(tmp|old)-[a-z0-9-]+$/', $name ) ) {
				$out[] = $path;
			}
		}
		return $out;
	}

	/**
	 * Folders below the fonts folder: slug => size in bytes (staging and
	 * backup folders are skipped).
	 *
	 * @return array<string, int>
	 */
	public static function installed(): array {
		$base = Files::location()['path'];
		$out  = array();
		if ( '' === $base || ! is_dir( $base ) ) {
			return $out;
		}
		foreach ( (array) scandir( $base ) as $name ) {
			$name = (string) $name;
			if ( 1 !== preg_match( self::SLUG_PATTERN, $name ) || ! is_dir( $base . '/' . $name ) || is_link( $base . '/' . $name ) ) {
				continue;
			}
			$size = 0;
			foreach ( (array) scandir( $base . '/' . $name ) as $file ) {
				if ( is_file( $base . '/' . $name . '/' . $file ) ) {
					$size += (int) filesize( $base . '/' . $name . '/' . $file );
				}
			}
			$out[ $name ] = $size;
		}
		return $out;
	}

	/**
	 * Download URL of a release asset.
	 *
	 * @param string $slug    Font slug.
	 * @param string $release Release tag.
	 * @param string $asset   Asset file name.
	 * @return string
	 */
	public static function url( string $slug, string $release, string $asset ): string {
		$url = Catalogue::DOWNLOAD_BASE . rawurlencode( $release ) . '/' . rawurlencode( $asset );
		/**
		 * Filters the URL a font file is downloaded from, e.g. to use a mirror.
		 * Every file is still checked against the catalogue's size and SHA-256.
		 *
		 * @param string $url     URL (https).
		 * @param string $slug    Font slug.
		 * @param string $asset   File name.
		 * @param string $release Release tag of DediData/OptiKit.
		 */
		return (string) apply_filters( 'optikit_font_download_url', $url, $slug, $asset, $release );
	}

	/**
	 * Downloads one file to a temporary file and verifies it.
	 *
	 * @param string $slug    Font slug.
	 * @param string $release Release tag.
	 * @param string $asset   Asset name.
	 * @param string $sha256  Expected SHA-256.
	 * @param int    $size    Expected size in bytes.
	 * @param bool   $is_font Whether it is a WOFF2 face (else the license text).
	 * @return string|WP_Error Temporary file.
	 */
	private static function download( string $slug, string $release, string $asset, string $sha256, int $size, bool $is_font ) {
		$valid_name = $is_font ? 1 === preg_match( Files::FILE_PATTERN, $asset ) : 1 === preg_match( '/^[a-z0-9][a-z0-9-]*-OFL\.txt$/', $asset );
		if ( ! $valid_name || 1 !== preg_match( '/^[0-9a-f]{64}$/', $sha256 ) || $size <= 0 ) {
			return self::error( 'optikit_font_catalogue', __( 'The font catalogue entry is invalid.', 'optikit' ) );
		}
		$url = self::url( $slug, $release, $asset );
		if ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) ) {
			return self::error( 'optikit_font_url', __( 'Fonts are only downloaded over HTTPS.', 'optikit' ) );
		}
		$temp = wp_tempnam( $asset );
		if ( '' === $temp ) {
			return self::error( 'optikit_font_write', __( 'No temporary file could be created.', 'optikit' ) );
		}
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 30,
				'redirection'         => 5,
				'stream'              => true,
				'filename'            => $temp,
				'limit_response_size' => $size + 1,
				'user-agent'          => 'OptiKit/' . OPTIKIT_VERSION . ' (WordPress)',
				'headers'             => array( 'Accept' => 'application/octet-stream' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			wp_delete_file( $temp );
			/* translators: 1: file name, 2: error message. */
			return self::error( 'optikit_font_download', sprintf( __( 'Downloading %1$s failed: %2$s', 'optikit' ), $asset, $response->get_error_message() ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			wp_delete_file( $temp );
			/* translators: 1: file name, 2: HTTP status code. */
			return self::error( 'optikit_font_download', sprintf( __( 'Downloading %1$s failed (HTTP %2$d).', 'optikit' ), $asset, $code ) );
		}
		clearstatcache( true, $temp );
		$ok = is_file( $temp ) && (int) filesize( $temp ) === $size && hash_equals( $sha256, (string) hash_file( 'sha256', $temp ) );
		if ( $ok ) {
			$head = (string) file_get_contents( $temp, false, null, 0, 4 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads 4 bytes of a local temporary file.
			$ok   = $is_font ? 'wOF2' === $head : false === strpos( $head, "\0" );
		}
		if ( ! $ok ) {
			wp_delete_file( $temp );
			/* translators: %s: file name. */
			return self::error( 'optikit_font_checksum', sprintf( __( 'The downloaded file %s did not match its checksum, so it was not installed.', 'optikit' ), $asset ) );
		}
		return $temp;
	}

	/**
	 * WP_Filesystem when it can write directly to the fonts folder.
	 *
	 * @param bool $create Create the fonts folder first.
	 * @return \WP_Filesystem_Base|WP_Error
	 */
	private static function filesystem( bool $create = true ) {
		$base = Files::location()['path'];
		if ( '' === $base ) {
			return self::error( 'optikit_font_uploads', __( 'The uploads folder is not available.', 'optikit' ) );
		}
		if ( $create && ! wp_mkdir_p( $base ) ) {
			return self::error( 'optikit_font_write', __( 'The fonts folder could not be created in the uploads folder.', 'optikit' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$context = is_dir( $base ) ? $base : dirname( $base );
		if ( 'direct' !== get_filesystem_method( array(), $context, true ) || ! WP_Filesystem( false, $context, true ) ) {
			return self::error( 'optikit_font_write', __( 'WordPress cannot write to the uploads folder directly, so fonts cannot be installed.', 'optikit' ) );
		}
		global $wp_filesystem;
		if ( ! $wp_filesystem instanceof \WP_Filesystem_Base ) {
			return self::error( 'optikit_font_write', __( 'WordPress cannot write to the uploads folder directly, so fonts cannot be installed.', 'optikit' ) );
		}
		return $wp_filesystem;
	}

	/**
	 * Removes staging and backup folders older than an hour (interrupted runs).
	 *
	 * @param \WP_Filesystem_Base $fs   Filesystem.
	 * @param string              $base Fonts folder.
	 * @return void
	 */
	private static function cleanup_leftovers( $fs, string $base ): void {
		foreach ( (array) scandir( $base ) as $name ) {
			$name = (string) $name;
			$path = $base . '/' . $name;
			if ( 1 === preg_match( '/^\.(tmp|old)-[a-z0-9-]+$/', $name ) && is_dir( $path ) && ! is_link( $path ) && (int) filemtime( $path ) < time() - HOUR_IN_SECONDS ) {
				$fs->delete( $path, true );
			}
		}
	}

	/**
	 * Whether a path is inside a folder (by real path).
	 *
	 * @param string $path   Path.
	 * @param string $folder Folder.
	 * @return bool
	 */
	private static function inside( string $path, string $folder ): bool {
		$real_path   = realpath( $path );
		$real_parent = realpath( $folder );
		if ( false === $real_path || false === $real_parent ) {
			return false;
		}
		return 0 === strpos( wp_normalize_path( $real_path ), trailingslashit( wp_normalize_path( $real_parent ) ) );
	}

	/**
	 * Takes the lock.
	 *
	 * @return bool
	 */
	private static function lock(): bool {
		if ( add_option( self::LOCK, time(), '', false ) ) {
			return true;
		}
		$since = (int) get_option( self::LOCK, 0 );
		if ( $since < time() - self::LOCK_TTL ) {
			delete_option( self::LOCK );
			return add_option( self::LOCK, time(), '', false );
		}
		return false;
	}

	/**
	 * Releases the lock.
	 *
	 * @return void
	 */
	private static function unlock(): void {
		delete_option( self::LOCK );
	}

	/**
	 * An installation error (HTTP 500 for REST).
	 *
	 * @param string $code    Code.
	 * @param string $message Message.
	 * @return WP_Error
	 */
	private static function error( string $code, string $message ): WP_Error {
		return new WP_Error( $code, $message, array( 'status' => 500 ) );
	}
}
