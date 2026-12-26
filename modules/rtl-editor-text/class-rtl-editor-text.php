<?php
/**
 * LTR Text Tab module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The classic editor's Text tab (the `.wp-editor-area` textarea, which is
 * hidden while the Visual tab is shown) is LTR on RTL admin screens.
 */
final class Rtl_Editor_Text extends Module {

	/**
	 * Adds the hook.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'style' ) );
	}

	/**
	 * Adds the rule after the editor styles, only on RTL admin screens.
	 *
	 * @return void
	 */
	public function style(): void {
		if ( ! is_rtl() ) {
			return;
		}
		wp_register_style( 'optikit-rtl-editor-text', false, array(), OPTIKIT_VERSION );
		wp_enqueue_style( 'optikit-rtl-editor-text' );
		wp_add_inline_style( 'optikit-rtl-editor-text', '.rtl .wp-editor-container textarea.wp-editor-area{direction:ltr;text-align:left}' );
	}
}
