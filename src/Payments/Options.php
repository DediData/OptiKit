<?php
/**
 * General settings of the payment layer (one small autoloaded option).
 *
 * @package Optikit
 */

namespace Optikit\Payments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Option `optikit_payments_options` (ADR-0054):
 *
 * - `test_visibility`: who is offered a gateway while it is in test mode:
 *   `admins` (default: site administrators and shop managers, so the owner
 *   can test on the live site) or `everyone`.
 * - `payer_retention_years`: after how many years the payer's details of a
 *   payment form payment are erased (amount, status, date and bank reference
 *   are kept); 0 keeps them. Default 11: Iran's Commercial Code (art. 13)
 *   keeps books at least ten years from the end of each year.
 */
final class Options {

	const OPTION = 'optikit_payments_options';

	const DEFAULT_RETENTION_YEARS = 11;

	const MAX_RETENTION_YEARS = 30;

	/**
	 * Every option with its default.
	 *
	 * @return array{test_visibility: string, payer_retention_years: int}
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$years  = isset( $stored['payer_retention_years'] ) && is_numeric( $stored['payer_retention_years'] ) ? (int) $stored['payer_retention_years'] : self::DEFAULT_RETENTION_YEARS;
		return array(
			'test_visibility'       => isset( $stored['test_visibility'] ) && 'everyone' === $stored['test_visibility'] ? 'everyone' : 'admins',
			'payer_retention_years' => min( self::MAX_RETENTION_YEARS, max( 0, $years ) ),
		);
	}

	/**
	 * Whether gateways in test mode are offered to every visitor.
	 *
	 * @return bool
	 */
	public static function test_for_everyone(): bool {
		return 'everyone' === self::all()['test_visibility'];
	}

	/**
	 * Retention of payer details in days (366 per year, so "N years" is never
	 * shorter than N calendar years); 0 = keep.
	 *
	 * @return int
	 */
	public static function payer_retention_days(): int {
		return self::all()['payer_retention_years'] * 366;
	}

	/**
	 * Validates and saves.
	 *
	 * @param array<string, mixed> $input test_visibility, payer_retention_years (missing keys keep their value).
	 * @return array<string, string> Errors by key; empty when saved.
	 */
	public static function save( array $input ): array {
		$values = self::all();
		$errors = array();
		if ( array_key_exists( 'test_visibility', $input ) ) {
			if ( in_array( $input['test_visibility'], array( 'admins', 'everyone' ), true ) ) {
				$values['test_visibility'] = (string) $input['test_visibility'];
			} else {
				$errors['test_visibility'] = __( 'Invalid value.', 'optikit' );
			}
		}
		if ( array_key_exists( 'payer_retention_years', $input ) ) {
			$raw = $input['payer_retention_years'];
			if ( is_numeric( $raw ) && (int) $raw == $raw && (int) $raw >= 0 && (int) $raw <= self::MAX_RETENTION_YEARS ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- "5" and 5.0 are whole numbers.
				$values['payer_retention_years'] = (int) $raw;
			} else {
				/* translators: %d: largest number of years. */
				$errors['payer_retention_years'] = sprintf( __( 'Enter a whole number of years from 0 to %d.', 'optikit' ), self::MAX_RETENTION_YEARS );
			}
		}
		if ( array() !== $errors ) {
			return $errors;
		}
		update_option( self::OPTION, $values, true );
		return array();
	}

	/**
	 * Deletes the option (uninstall).
	 *
	 * @return void
	 */
	public static function delete(): void {
		delete_option( self::OPTION );
	}
}
