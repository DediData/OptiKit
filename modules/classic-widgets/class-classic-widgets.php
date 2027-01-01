<?php
/**
 * Classic Widgets module (R148, ADR-0061).
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\Editor\Overlap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns the block-based widget editor off, so Appearance > Widgets and the
 * Customizer's widget panel use the classic widget screens again. Stands down
 * while the Classic Widgets or Disable Gutenberg plugin is active (R148).
 */
final class Classic_Widgets extends Module {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( array() !== Overlap::active( 'classic-widgets' ) ) {
			if ( is_admin() ) {
				Overlap::register( 'classic-widgets' );
			}
			return;
		}
		add_filter( 'use_widgets_block_editor', '__return_false', 100 );
		// The Gutenberg plugin's own switch for the same screens.
		add_filter( 'gutenberg_use_widgets_block_editor', '__return_false', 100 );
	}
}
