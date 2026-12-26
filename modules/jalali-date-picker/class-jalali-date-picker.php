<?php
/**
 * Jalali Date Picker module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\I18n\Jalali;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Jalali fields for the publish date (ADR-0025). The pickers only write
 * core's own Gregorian values (the block editor's `date` attribute, the
 * classic mm/jj/aa/hh/mn fields), so WordPress saves the date exactly as it
 * does without the module. No core component is patched; no PHP save hook
 * is added.
 */
final class Jalali_Date_Picker extends Module {

	/**
	 * Adds the hooks (assets only).
	 *
	 * @return void
	 */
	public function boot(): void {
		$editors = array_map( 'strval', (array) $this->setting( 'editors' ) );
		$block   = in_array( 'block', $editors, true );
		$classic = in_array( 'classic', $editors, true );
		$quick   = in_array( 'quick_edit', $editors, true );
		if ( ! $block && ! $classic && ! $quick ) {
			return;
		}
		$data = array(
			'data'      => $this->script_data(),
			'data_name' => 'optikitJalaliPicker',
		);
		$any  = static function ( string $hook ) use ( $block, $classic, $quick ): bool {
			return ( ( $block || $classic ) && self::is_editor_screen( $hook, null ) ) || ( $quick && 'edit.php' === $hook );
		};
		$this->enqueue_script(
			'jalali',
			'assets/jalali.js',
			array_merge(
				array(
					'where' => array( 'admin' ),
					'when'  => $any,
				),
				$data
			)
		);
		$this->enqueue_style(
			'picker',
			'assets/picker.css',
			array(
				'where' => array( 'admin' ),
				'when'  => $any,
			)
		);
		if ( $block ) {
			$this->enqueue_script(
				'block',
				'assets/block.js',
				array(
					'where' => array( 'admin' ),
					'when'  => static function ( string $hook ): bool {
						return self::is_editor_screen( $hook, true );
					},
					'deps'  => array( 'optikit-jalali-date-picker-jalali', 'wp-plugins', 'wp-element', 'wp-data', 'wp-components', 'wp-editor', 'wp-edit-post' ),
				)
			);
		}
		if ( $classic || $quick ) {
			$this->enqueue_script(
				'classic',
				'assets/classic.js',
				array(
					'where'     => array( 'admin' ),
					'when'      => static function ( string $hook ) use ( $classic, $quick ): bool {
						return ( $classic && self::is_editor_screen( $hook, false ) ) || ( $quick && 'edit.php' === $hook );
					},
					'deps'      => array( 'optikit-jalali-date-picker-jalali' ),
					'data'      => array(
						'classic' => $classic,
						'quick'   => $quick,
					),
					'data_name' => 'optikitJalaliPickerScope',
				)
			);
		}
	}

	/**
	 * Whether the admin page is a post editor (post.php / post-new.php).
	 *
	 * @param string    $hook  Admin page hook.
	 * @param bool|null $block True = block editor only, false = classic only, null = either.
	 * @return bool
	 */
	private static function is_editor_screen( string $hook, ?bool $block ): bool {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return false;
		}
		if ( null === $block ) {
			return true;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is     = $screen instanceof \WP_Screen && $screen->is_block_editor();
		return $block === $is;
	}

	/**
	 * Texts and settings for the scripts.
	 *
	 * @return array<string, mixed>
	 */
	private function script_data(): array {
		$months = array();
		for ( $m = 1; $m <= 12; $m++ ) {
			$months[] = Jalali::month_name( $m );
		}
		return array(
			'digits' => 'latin' === $this->setting( 'digits' ) ? 'latin' : 'persian',
			'months' => $months,
			'i18n'   => array(
				'legend'      => __( 'Jalali date', 'optikit' ),
				'day'         => __( 'Day', 'optikit' ),
				'month'       => __( 'Month', 'optikit' ),
				'year'        => __( 'Year', 'optikit' ),
				'hour'        => __( 'Hour', 'optikit' ),
				'minute'      => __( 'Minute', 'optikit' ),
				'apply'       => __( 'Apply', 'optikit' ),
				'cancel'      => __( 'Cancel', 'optikit' ),
				'change'      => __( 'Change', 'optikit' ),
				'immediately' => __( 'Immediately', 'optikit' ),
				'invalid'     => __( 'This Jalali date does not exist.', 'optikit' ),
			),
		);
	}
}
