<?php
/**
 * Block Editor Cleanup module (R149, ADR-0061).
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Independent tweaks, each behind its own setting; each uses a documented
 * WordPress filter or preference, so turning one off restores core's
 * behaviour at once.
 */
final class Block_Editor_Cleanup extends Module {

	/**
	 * Adds the hooks of the options that are on.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( true === $this->setting( 'no_fullscreen' ) ) {
			$this->enqueue_script(
				'defaults',
				'assets/editor-defaults.js',
				array(
					'where' => array( 'admin' ),
					'when'  => array( self::class, 'is_post_editor' ),
					'deps'  => array( 'wp-data', 'wp-dom-ready', 'wp-edit-post', 'wp-preferences' ),
				)
			);
		}
		if ( true === $this->setting( 'no_block_directory' ) ) {
			add_action( 'plugins_loaded', array( self::class, 'remove_block_directory' ), 20 );
			self::remove_block_directory();
		}
		if ( true === $this->setting( 'no_remote_patterns' ) ) {
			add_filter( 'should_load_remote_block_patterns', '__return_false' );
		}
		if ( true === $this->setting( 'no_openverse' ) || true === $this->setting( 'code_editor_admins' ) ) {
			add_filter( 'block_editor_settings_all', array( $this, 'editor_settings' ), 20 );
		}
	}

	/**
	 * Whether the admin page is the block editor of a post (the Site Editor
	 * has its own fullscreen design and is left alone).
	 *
	 * @param string $hook Admin page hook.
	 * @return bool
	 */
	public static function is_post_editor( string $hook = '' ): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && null !== $screen && $screen->is_block_editor();
	}

	/**
	 * Removes the Block Directory from the inserter (core and the Gutenberg
	 * plugin).
	 *
	 * @return void
	 */
	public static function remove_block_directory(): void {
		remove_action( 'enqueue_block_editor_assets', 'wp_enqueue_editor_block_directory_assets' );
		remove_action( 'enqueue_block_editor_assets', 'gutenberg_enqueue_block_directory_assets' );
	}

	/**
	 * Editor settings: Openverse tab, Code editor.
	 *
	 * @param mixed $settings Editor settings.
	 * @return mixed
	 */
	public function editor_settings( $settings ) {
		if ( ! is_array( $settings ) ) {
			return $settings;
		}
		if ( true === $this->setting( 'no_openverse' ) ) {
			$settings['enableOpenverseMediaCategory'] = false;
		}
		if ( true === $this->setting( 'code_editor_admins' ) && ! current_user_can( 'manage_options' ) ) {
			$settings['codeEditingEnabled'] = false;
		}
		return $settings;
	}
}
