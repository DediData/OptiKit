<?php
/**
 * Plugin Name:       OptiKit - Performance Optimization & Utility Toolkit
 * Plugin URI:        https://wordpress.org/plugins/optikit/
 * Description:       A modular WordPress toolkit: turn small performance, security and utility tools on or off from one screen instead of installing many small plugins.
 * Version:           1.22.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            DediData
 * Author URI:        https://profiles.wordpress.org/dedidata/
 * License:           GPLv3
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       optikit
 * Domain Path:       /languages
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OPTIKIT_VERSION', '1.22.0' );
define( 'OPTIKIT_FILE', __FILE__ );
define( 'OPTIKIT_PATH', plugin_dir_path( __FILE__ ) );
define( 'OPTIKIT_URL', plugin_dir_url( __FILE__ ) );

/*
 * PSR-4 style autoloader: Optikit\Core\Plugin => src/Core/Plugin.php.
 * Module classes live in modules/<id>/ and are required explicitly by the
 * registry, only when the module is enabled.
 */
spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'Optikit\\';
		if ( 0 !== strncmp( $class_name, $prefix, strlen( $prefix ) ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = OPTIKIT_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

// Developer functions: optikit_jalali_date(), optikit_digits_to_persian() … (docs/DEVELOPER_API.md, ADR-0023).
require_once OPTIKIT_PATH . 'src/functions.php';

/**
 * Returns the OptiKit plugin (service container).
 *
 * @return \Optikit\Core\Plugin
 */
function optikit(): \Optikit\Core\Plugin {
	return \Optikit\Core\Plugin::instance();
}

register_activation_hook( __FILE__, array( \Optikit\Core\Plugin::class, 'activate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		optikit()->boot();
	}
);
