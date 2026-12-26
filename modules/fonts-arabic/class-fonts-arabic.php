<?php
/**
 * Arabic-Script Fonts module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Fonts\Font_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One catalogue font for its script, applied by Optikit\Fonts\Manager (ADR-0027).
 */
final class Fonts_Arabic extends Font_Module {

	/**
	 * Position in the font stack.
	 *
	 * @return int
	 */
	protected function order(): int {
		return 20;
	}
}
