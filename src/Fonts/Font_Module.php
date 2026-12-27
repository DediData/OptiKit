<?php
/**
 * Base class of the font modules (ADR-0027).
 *
 * @package Optikit
 */

namespace Optikit\Fonts;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A font module chooses one catalogue font for a script (settings `font`)
 * and the areas it applies to (`admin`, `editor`, `frontend`). A module with
 * the bool setting `letter_spacing` (Arabic-Script Fonts) also resets
 * letter-spacing of Arabic-script text in those areas (ADR-0035).
 */
abstract class Font_Module extends Module {

	/**
	 * Position in the font stack: general (Latin) fonts first.
	 *
	 * @return int
	 */
	protected function order(): int {
		return 20;
	}

	/**
	 * Adds the slot to the font manager.
	 *
	 * @return void
	 */
	public function boot(): void {
		$areas = array();
		foreach ( array( 'admin', 'editor', 'frontend' ) as $area ) {
			if ( $this->setting( $area ) ) {
				$areas[] = $area;
			}
		}
		Manager::add( $this->id(), (string) $this->setting( 'font' ), $areas, $this->order() );
		if ( true === $this->setting( 'letter_spacing' ) ) {
			Manager::reset_letter_spacing( $areas );
		}
	}
}
