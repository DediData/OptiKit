<?php
/**
 * Remove Block CSS on Classic Pages module (R150, ADR-0061).
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dequeues the block stylesheets on front-end singular pages without blocks,
 * only with a classic theme. Runs late on `wp_enqueue_scripts` and again
 * before the footer styles are printed (global styles can be enqueued there).
 */
final class Remove_Block_Css extends Module {

	/**
	 * Stylesheets removed by default.
	 */
	const HANDLES = array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles' );

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue' ), 100 );
		add_action( 'wp_footer', array( $this, 'dequeue' ), 2 );
	}

	/**
	 * Whether this request should lose the block styles.
	 *
	 * @return bool
	 */
	public function should_remove(): bool {
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			// Block themes need these styles: never removed, whatever a filter says.
			return false;
		}
		$post   = is_singular() ? get_queried_object() : null;
		$remove = $post instanceof \WP_Post
			&& ! has_blocks( $post->post_content )
			&& ! is_active_widget( false, false, 'block', true );
		/**
		 * Filters whether the block stylesheets are removed on this front-end
		 * page (classic themes only; never asked with a block theme).
		 *
		 * @param bool          $remove Whether to remove them (default: a singular page without blocks and no block widgets).
		 * @param \WP_Post|null $post   The post shown, or null outside singular pages.
		 */
		return (bool) apply_filters( 'optikit_remove_block_css', $remove, $post instanceof \WP_Post ? $post : null );
	}

	/**
	 * Dequeues the stylesheets.
	 *
	 * @return void
	 */
	public function dequeue(): void {
		if ( is_admin() || ! $this->should_remove() ) {
			return;
		}
		/**
		 * Filters the stylesheet handles removed on pages without blocks.
		 *
		 * @param array<int, string> $handles Style handles.
		 */
		$handles = (array) apply_filters( 'optikit_remove_block_css_handles', self::HANDLES );
		foreach ( $handles as $handle ) {
			$handle = (string) $handle;
			if ( '' !== $handle ) {
				wp_dequeue_style( $handle );
			}
		}
	}
}
