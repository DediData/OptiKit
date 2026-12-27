<?php
/**
 * Font installer (ADR-0034).
 *
 * Kept because the installer writes downloaded files into the uploads folder:
 * a file that does not match its pinned SHA-256 must never be installed, a
 * failed download must leave nothing behind, names outside the catalogue must
 * never reach the filesystem, and a font in use must not be deletable. HTTP is
 * answered locally (pre_http_request); nothing is downloaded.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Fonts\Catalogue;
use Optikit\Fonts\Files;
use Optikit\Fonts\Installer;
use Optikit\Fonts\Library;

final class FontInstallerTest extends Test_Case {

	/**
	 * Temporary fonts folder.
	 *
	 * @var string
	 */
	private $dir = '';

	/**
	 * Bytes served per asset name; a missing name answers 404.
	 *
	 * @var array<string, string>
	 */
	private $served = array();

	protected function setUp(): void {
		parent::setUp();
		$this->dir = trailingslashit( get_temp_dir() ) . 'optikit-fonts-test-' . wp_generate_password( 6, false, false );
		add_filter( 'optikit_fonts_location', array( $this, 'location' ) );
		add_filter( 'pre_http_request', array( $this, 'http' ), 10, 3 );
		Files::reset();
	}

	protected function tearDown(): void {
		// Remove the temporary folder while the location filter still points at it.
		Installer::remove_all();
		remove_filter( 'optikit_fonts_location', array( $this, 'location' ) );
		remove_filter( 'pre_http_request', array( $this, 'http' ), 10 );
		Files::reset();
		delete_option( 'optikit_fonts_errors' );
		parent::tearDown();
	}

	/**
	 * @return array{path: string, url: string}
	 */
	public function location(): array {
		return array(
			'path' => $this->dir,
			'url'  => 'https://example.org/fonts',
		);
	}

	/**
	 * @param mixed                $pre  Short-circuit value.
	 * @param array<string, mixed> $args Request arguments.
	 * @param string               $url  URL.
	 * @return array<string, mixed>
	 */
	public function http( $pre, array $args, string $url ): array {
		$name = basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		if ( ! isset( $this->served[ $name ] ) ) {
			return array( 'headers' => array(), 'body' => '', 'response' => array( 'code' => 404, 'message' => 'Not Found' ), 'cookies' => array(), 'filename' => null );
		}
		file_put_contents( (string) $args['filename'], $this->served[ $name ] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		return array( 'headers' => array(), 'body' => '', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => $args['filename'] );
	}

	public function test_a_file_that_does_not_match_its_checksum_is_never_installed(): void {
		$font = Catalogue::FONTS['assistant'];
		foreach ( $font['faces'] as $face ) {
			// Right size and WOFF2 signature, wrong content.
			$this->served[ $face['file'] ] = 'wOF2' . str_repeat( 'x', (int) $face['size'] - 4 );
		}
		$this->served[ $font['license_file']['file'] ] = str_repeat( 'L', (int) $font['license_file']['size'] );

		$result = Installer::install( 'assistant' );

		$this->assertWPError( $result, 'optikit_font_checksum' );
		$this->assertFalse( Files::is_available( 'assistant' ) );
		$this->assertDirectoryDoesNotExist( $this->dir . '/assistant' );
		$this->assertSame( array(), glob( $this->dir . '/.tmp-*' ), 'no staging folder is left behind' );
		$this->assertSame( 0, (int) get_option( Installer::LOCK, 0 ), 'the lock is released' );
	}

	public function test_a_failed_download_keeps_the_installed_copy(): void {
		$source = dirname( __DIR__ ) . '/build/fonts/' . Catalogue::FONTS['assistant']['release'];
		if ( ! is_dir( $source ) ) {
			$this->markTestSkipped( 'Run tools/build-font-catalogue.php first (build/fonts/ holds the release assets).' );
		}
		$font = Catalogue::FONTS['assistant'];
		foreach ( $font['faces'] as $face ) {
			$this->served[ $face['file'] ] = (string) file_get_contents( $source . '/' . $face['file'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		}
		$this->served[ $font['license_file']['file'] ] = (string) file_get_contents( $source . '/' . $font['license_file']['file'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		$this->assertTrue( Installer::install( 'assistant' ) );
		$this->assertTrue( Files::is_available( 'assistant' ) );
		$this->assertFileExists( $this->dir . '/assistant/' . Files::LICENSE );

		// A repair whose download fails must not touch the working copy.
		$this->served = array();
		$this->assertWPError( Installer::install( 'assistant' ), 'optikit_font_download' );
		Files::reset();
		$this->assertTrue( Files::is_available( 'assistant' ) );
	}

	public function test_names_outside_the_catalogue_never_reach_the_filesystem(): void {
		mkdir( $this->dir, 0755, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
		foreach ( array( '../uploads', 'a/../b', '.tmp-x', 'UPPER', 'vazirmatn' ) as $slug ) {
			$this->assertWPError( Installer::delete( $slug ), '', $slug );
		}
		$this->assertWPError( Installer::install( '../../wp-config' ), 'optikit_font_unknown' );
		$this->assertTrue( Installer::install( 'vazirmatn' ), 'the bundled font needs no install' );
	}

	public function test_a_font_in_use_cannot_be_deleted(): void {
		$settings = optikit()->settings();
		optikit()->registry()->load_catalogue();
		$settings->set_enabled( 'fonts-hebrew', true );
		$settings->update_module_settings( 'fonts-hebrew', (array) optikit()->registry()->get( 'fonts-hebrew' )['settings'], array( 'font' => 'rubik' ) );
		mkdir( $this->dir . '/rubik', 0755, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir

		$this->assertWPError( Library::delete( 'rubik' ), 'optikit_font_in_use' );
		$this->assertDirectoryExists( $this->dir . '/rubik' );
	}

	/**
	 * @param mixed  $value Value.
	 * @param string $code  Expected error code ('' for any).
	 * @param string $label Label.
	 */
	private function assertWPError( $value, string $code, string $label = '' ): void {
		$this->assertInstanceOf( \WP_Error::class, $value, $label );
		if ( '' !== $code ) {
			$this->assertSame( $code, $value->get_error_code(), $label );
		}
	}
}
