<?php
/**
 * Latin Digits in Forms module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\I18n\Digits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Persian/Arabic digits in form input become Latin through the filters
 * WordPress and WooCommerce run before validation (ADR-0024). $_POST is
 * never rewritten.
 */
final class Persian_Digit_Input extends Module {

	/**
	 * WooCommerce checkout fields normalized.
	 */
	const CHECKOUT_FIELDS = array( 'billing_phone', 'billing_postcode', 'shipping_phone', 'shipping_postcode' );

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		$forms = array_map( 'strval', (array) $this->setting( 'forms' ) );
		if ( in_array( 'login', $forms, true ) ) {
			// wp_authenticate() and registration run user names through sanitize_user().
			add_filter( 'sanitize_user', array( $this, 'latin' ), 1 );
		}
		if ( in_array( 'search', $forms, true ) ) {
			add_filter( 'request', array( $this, 'search_request' ) );
			add_action( 'pre_get_posts', array( $this, 'search_query' ), 1 );
		}
		if ( in_array( 'woocommerce', $forms, true ) ) {
			foreach ( self::CHECKOUT_FIELDS as $field ) {
				add_filter( 'woocommerce_process_checkout_field_' . $field, array( $this, 'latin' ), 1 );
			}
		}
	}

	/**
	 * Latin digits in a string value.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	public function latin( $value ) {
		return is_string( $value ) ? Digits::to_latin( $value ) : $value;
	}

	/**
	 * Main query of the front end: the `s` query variable.
	 *
	 * @param mixed $vars Query variables.
	 * @return mixed
	 */
	public function search_request( $vars ) {
		if ( is_array( $vars ) && isset( $vars['s'] ) && is_string( $vars['s'] ) ) {
			$vars['s'] = Digits::to_latin( $vars['s'] );
		}
		return $vars;
	}

	/**
	 * Admin list searches (edit.php, upload.php …) set `s` on the query directly.
	 *
	 * @param mixed $query Query.
	 * @return void
	 */
	public function search_query( $query ): void {
		if ( $query instanceof \WP_Query && is_admin() && $query->is_main_query() ) {
			$search = $query->get( 's' );
			if ( is_string( $search ) && '' !== $search ) {
				$query->set( 's', Digits::to_latin( $search ) );
			}
		}
	}
}
