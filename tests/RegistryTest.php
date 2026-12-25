<?php
/**
 * Registry: metadata validation and module file checks (incl. symlinks).
 *
 * Kept because the path rules are a security boundary (which files an add-on
 * may make OptiKit include) and symlink handling regressed once (ADR-0010).
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Core\Registry;
use Optikit\Core\Settings;

final class RegistryTest extends Test_Case {

	/**
	 * Temporary paths to remove.
	 *
	 * @var array<int, string>
	 */
	private $cleanup = array();

	protected function tearDown(): void {
		foreach ( array_reverse( $this->cleanup ) as $path ) {
			if ( is_link( $path ) || is_file( $path ) ) {
				unlink( $path );
			} elseif ( is_dir( $path ) ) {
				rmdir( $path );
			}
		}
		parent::tearDown();
	}

	private function registry(): Registry {
		return new Registry( new Settings(), OPTIKIT_PATH . 'modules', OPTIKIT_PATH . 'pro-modules.php' );
	}

	/**
	 * Creates a module file in a new directory outside WordPress.
	 *
	 * @return string Directory.
	 */
	private function outside_module(): string {
		$dir = sys_get_temp_dir() . '/optikit-test-' . wp_generate_password( 8, false );
		mkdir( $dir );
		file_put_contents( $dir . '/class-test.php', "<?php\n" );
		$this->cleanup[] = $dir;
		$this->cleanup[] = $dir . '/class-test.php';
		return $dir;
	}

	private function meta( string $id, string $file ): array {
		return array(
			'id'       => $id,
			'class'    => 'Optikit_Test_Module',
			'file'     => $file,
			'category' => 'utilities',
			'labels'   => static function (): array {
				return array( 'name' => 'Test' );
			},
		);
	}

	public function test_rejects_invalid_or_reserved_metadata(): void {
		$this->setExpectedIncorrectUsage();
		$registry = $this->registry();
		$file     = OPTIKIT_PATH . 'modules/disable-emojis/class-disable-emojis.php';
		$this->assertFalse( $registry->register( $this->meta( 'Bad_Id', $file ) ) );
		$this->assertFalse( $registry->register( $this->meta( 'disable-emojis', $file ) ), 'free module ids are reserved' );
		$this->assertFalse( $registry->register( array( 'id' => 'no-labels', 'class' => 'X', 'file' => $file ) ) );
		$this->assertFalse( $registry->register( array_merge( $this->meta( 'bad-version', $file ), array( 'version' => 'v1' ) ) ) );
		$this->assertFalse( $registry->register( $this->meta( 'outside', $this->outside_module() . '/class-test.php' ) ), 'files outside the plugin directories are refused' );
		$this->assertTrue( $registry->register( array_merge( $this->meta( 'good-one', $file ), array( 'version' => '1.2.0' ) ) ) );
		$this->assertSame( 'addon', $registry->get( 'good-one' )['source'] );
	}

	public function test_accepts_module_in_symlinked_plugin_folder(): void {
		$target = $this->outside_module();
		file_put_contents( $target . '/plugin.php', "<?php\n" );
		$this->cleanup[] = $target . '/plugin.php';
		$link            = WP_PLUGIN_DIR . '/optikit-test-symlinked';
		symlink( $target, $link );
		$this->cleanup[] = $link;
		$previous        = $GLOBALS['wp_plugin_paths'] ?? array();
		wp_register_plugin_realpath( $link . '/plugin.php' );
		// PHP resolves __DIR__ of a symlinked plugin to the target, so the add-on passes the real path.
		$ok                         = $this->registry()->register( $this->meta( 'symlinked-mod', realpath( $target ) . '/class-test.php' ) );
		$GLOBALS['wp_plugin_paths'] = $previous;
		$this->assertTrue( $ok );
	}

	public function test_module_for_file_maps_core_and_addon_directories(): void {
		$registry = $this->registry();
		$registry->load_catalogue();
		$this->assertSame( 'disable-xmlrpc', $registry->module_for_file( OPTIKIT_PATH . 'modules/disable-xmlrpc/class-disable-xmlrpc.php' ) );
		$this->assertNull( $registry->module_for_file( OPTIKIT_PATH . 'src/Core/Plugin.php' ) );
		$this->assertNull( $registry->module_for_file( ABSPATH . 'wp-includes/functions.php' ) );
	}

	/**
	 * Expect the _doing_it_wrong notices of rejected registrations.
	 *
	 * @return void
	 */
	private function setExpectedIncorrectUsage(): void {
		add_filter( 'doing_it_wrong_trigger_error', '__return_false' );
	}
}
