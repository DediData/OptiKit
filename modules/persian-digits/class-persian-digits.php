<?php
/**
 * Persian Digits module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\I18n\Digits;
use Optikit\I18n\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Persian digits in the text of front-end output (ADR-0024).
 */
final class Persian_Digits extends Module {

	/**
	 * Adds the converter to the chosen display areas.
	 *
	 * @return void
	 */
	public function boot(): void {
		$convert = $this->setting( 'separators' )
			? array( Digits::class, 'to_persian_number' )
			: array( Digits::class, 'to_persian' );
		Display::add( 'persian-digits', array_map( 'strval', (array) $this->setting( 'areas' ) ), $convert );
	}
}
