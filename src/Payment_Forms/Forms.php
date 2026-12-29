<?php
/**
 * Payment forms: storage and validation (ADR-0047).
 *
 * @package Optikit
 */

namespace Optikit\Payment_Forms;

use Optikit\I18n\Digits;
use Optikit\Payments\Gateway;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One custom table, {prefix}optikit_payment_forms: id, title, status and the
 * form's settings as JSON. Every query goes through $wpdb->prepare(). The
 * amounts of a form are stored in the form's own currency (IRR or IRT).
 *
 * Settings of a form (normalized by sanitize()):
 *     title, intro, active, currency (IRR|IRT), mode (fixed|free|presets),
 *     amount (fixed), min, max (0 = no limit), presets (list), custom (bool),
 *     fields { name, mobile, email, note: off|optional|required },
 *     gateways (ids; empty = every enabled gateway), button, success, failure,
 *     notify_admin, admin_email, notify_payer.
 */
final class Forms {

	/**
	 * Option listing the currencies of the active forms (scope context, ADR-0047).
	 */
	const CURRENCIES_OPTION = 'optikit_payment_forms_currencies';

	/**
	 * Currencies a form may charge in.
	 */
	const CURRENCIES = array( 'IRR', 'IRT' );

	/**
	 * Largest amount accepted, in the form's currency.
	 */
	const MAX_AMOUNT = 100000000000;

	/**
	 * Payer fields and their states.
	 */
	const FIELDS = array( 'name', 'mobile', 'email', 'note' );

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'optikit_payment_forms';
	}

	/**
	 * Creates or updates the table (schema version 1).
	 *
	 * @return void
	 */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
title varchar(190) NOT NULL DEFAULT '',
status varchar(20) NOT NULL DEFAULT 'active',
settings longtext NULL,
created_at datetime NOT NULL,
updated_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY status (status)
) {$charset};"
		);
	}

	/**
	 * Drops the table and deletes the option (uninstall).
	 *
	 * @return void
	 */
	public static function drop(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Uninstall of our own table; the name is not user input.
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'optikit_payment_forms' );
		delete_option( self::CURRENCIES_OPTION );
	}

	/**
	 * Default settings of a new form.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'title'        => '',
			'intro'        => '',
			'active'       => true,
			'currency'     => 'IRT',
			'mode'         => 'free',
			'amount'       => 0,
			'min'          => 0,
			'max'          => 0,
			'presets'      => array(),
			'custom'       => true,
			'fields'       => array(
				'name'   => 'required',
				'mobile' => 'optional',
				'email'  => 'optional',
				'note'   => 'off',
			),
			'gateways'     => array(),
			'button'       => '',
			'success'      => '',
			'failure'      => '',
			'notify_admin' => true,
			'admin_email'  => '',
			'notify_payer' => false,
		);
	}

	/**
	 * Digits of an amount typed with Persian/Arabic digits and separators, as an integer.
	 *
	 * @param mixed $raw Raw value.
	 * @return int|null Null when it is not a whole non-negative number.
	 */
	public static function parse_amount( $raw ): ?int {
		if ( is_int( $raw ) ) {
			return $raw >= 0 ? $raw : null;
		}
		if ( ! is_string( $raw ) && ! is_float( $raw ) ) {
			return null;
		}
		$text = Digits::to_latin( trim( (string) $raw ) );
		// Thousands separators: comma, Arabic comma, Persian thousands sign, spaces.
		$text = str_replace( array( ',', '،', '٬', ' ', "\u{00A0}", "\u{202F}", '_' ), '', $text );
		if ( '' === $text || ! preg_match( '/^\d{1,15}$/', $text ) ) {
			return null;
		}
		return (int) $text;
	}

	/**
	 * Validates and normalizes form settings from the admin screen.
	 *
	 * @param array<string, mixed> $raw         Submitted settings.
	 * @param array<int, string>   $gateway_ids Known gateway ids.
	 * @return array{0: array<string, mixed>, 1: array<string, string>} Settings and errors by field.
	 */
	public static function sanitize( array $raw, array $gateway_ids ): array {
		$out    = self::defaults();
		$errors = array();

		$out['title'] = mb_substr( sanitize_text_field( isset( $raw['title'] ) ? (string) $raw['title'] : '' ), 0, 120 );
		if ( '' === $out['title'] ) {
			$errors['title'] = __( 'Enter a title.', 'optikit' );
		}
		foreach ( array(
			'intro'   => 1000,
			'success' => 1000,
			'failure' => 1000,
		) as $key => $length ) {
			$out[ $key ] = mb_substr( sanitize_textarea_field( isset( $raw[ $key ] ) ? (string) $raw[ $key ] : '' ), 0, $length );
		}
		$out['button']   = mb_substr( sanitize_text_field( isset( $raw['button'] ) ? (string) $raw['button'] : '' ), 0, 60 );
		$out['active']   = ! empty( $raw['active'] );
		$currency        = isset( $raw['currency'] ) ? strtoupper( (string) $raw['currency'] ) : 'IRT';
		$out['currency'] = in_array( $currency, self::CURRENCIES, true ) ? $currency : 'IRT';
		$mode            = isset( $raw['mode'] ) ? (string) $raw['mode'] : 'free';
		$out['mode']     = in_array( $mode, array( 'fixed', 'free', 'presets' ), true ) ? $mode : 'free';

		foreach ( array( 'amount', 'min', 'max' ) as $key ) {
			$value = self::parse_amount( isset( $raw[ $key ] ) ? $raw[ $key ] : 0 );
			if ( null === $value || $value > self::MAX_AMOUNT ) {
				$errors[ $key ] = __( 'Enter a whole number.', 'optikit' );
				$value          = 0;
			}
			$out[ $key ] = $value;
		}
		$presets = array();
		foreach ( isset( $raw['presets'] ) ? (array) $raw['presets'] : array() as $preset ) {
			$value = self::parse_amount( $preset );
			if ( null === $value || 0 === $value || $value > self::MAX_AMOUNT ) {
				$errors['presets'] = __( 'Each preset amount must be a whole number greater than zero.', 'optikit' );
				continue;
			}
			$presets[] = $value;
		}
		$presets        = array_values( array_unique( $presets ) );
		$out['presets'] = array_slice( $presets, 0, 8 );
		$out['custom']  = ! empty( $raw['custom'] );

		if ( 'fixed' === $out['mode'] && $out['amount'] <= 0 ) {
			$errors['amount'] = __( 'Enter the amount of the form.', 'optikit' );
		}
		if ( 'presets' === $out['mode'] && array() === $out['presets'] && ! isset( $errors['presets'] ) ) {
			$errors['presets'] = __( 'Enter at least one preset amount.', 'optikit' );
		}
		if ( $out['max'] > 0 && $out['min'] > $out['max'] ) {
			$errors['max'] = __( 'The maximum must not be smaller than the minimum.', 'optikit' );
		}

		$fields = isset( $raw['fields'] ) && is_array( $raw['fields'] ) ? $raw['fields'] : array();
		foreach ( self::FIELDS as $field ) {
			$state                   = isset( $fields[ $field ] ) ? (string) $fields[ $field ] : $out['fields'][ $field ];
			$out['fields'][ $field ] = in_array( $state, array( 'off', 'optional', 'required' ), true ) ? $state : 'off';
		}

		$gateways = array();
		foreach ( isset( $raw['gateways'] ) ? (array) $raw['gateways'] : array() as $id ) {
			if ( in_array( (string) $id, $gateway_ids, true ) ) {
				$gateways[] = (string) $id;
			}
		}
		$out['gateways'] = array_values( array_unique( $gateways ) );

		$out['notify_admin'] = ! empty( $raw['notify_admin'] );
		$out['notify_payer'] = ! empty( $raw['notify_payer'] );
		$email               = sanitize_email( isset( $raw['admin_email'] ) ? (string) $raw['admin_email'] : '' );
		if ( isset( $raw['admin_email'] ) && '' !== trim( (string) $raw['admin_email'] ) && ! is_email( $email ) ) {
			$errors['admin_email'] = __( 'Enter a valid e-mail address.', 'optikit' );
			$email                 = '';
		}
		$out['admin_email'] = $email;
		if ( $out['notify_payer'] && 'off' === $out['fields']['email'] ) {
			$errors['notify_payer'] = __( 'Show the e-mail field to send the payer a receipt.', 'optikit' );
		}
		return array( $out, $errors );
	}

	/**
	 * A form row from the table, settings merged over the defaults.
	 *
	 * @param array<string, mixed> $row Row.
	 * @return array<string, mixed>
	 */
	private static function hydrate( array $row ): array {
		$settings        = isset( $row['settings'] ) && is_string( $row['settings'] ) ? json_decode( $row['settings'], true ) : null;
		$form            = array_merge( self::defaults(), is_array( $settings ) ? $settings : array() );
		$form['fields']  = array_merge( self::defaults()['fields'], is_array( $form['fields'] ) ? $form['fields'] : array() );
		$form['id']      = (int) $row['id'];
		$form['title']   = (string) $row['title'];
		$form['active']  = 'active' === (string) $row['status'];
		$form['created'] = (string) $row['created_at'];
		$form['updated'] = (string) $row['updated_at'];
		return $form;
	}

	/**
	 * One form.
	 *
	 * @param int $id Form id.
	 * @return array<string, mixed>|null
	 */
	public static function find( int $id ): ?array {
		global $wpdb;
		if ( $id <= 0 ) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}optikit_payment_forms WHERE id = %d", $id ), ARRAY_A );
		return is_array( $row ) ? self::hydrate( $row ) : null;
	}

	/**
	 * Every form, newest first.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all(): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, small.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}optikit_payment_forms ORDER BY id DESC LIMIT %d", 500 ), ARRAY_A );
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$out[] = self::hydrate( (array) $row );
		}
		return $out;
	}

	/**
	 * Inserts or updates a form.
	 *
	 * @param int                  $id       Form id (0 = new).
	 * @param array<string, mixed> $settings Normalized settings.
	 * @return int|null Form id, null on failure.
	 */
	public static function save( int $id, array $settings ): ?int {
		global $wpdb;
		$now    = current_time( 'mysql', true );
		$stored = $settings;
		unset( $stored['title'], $stored['active'] );
		$values = array(
			'title'      => (string) $settings['title'],
			'status'     => empty( $settings['active'] ) ? 'inactive' : 'active',
			'settings'   => (string) wp_json_encode( $stored ),
			'updated_at' => $now,
		);
		if ( $id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
			$ok = $wpdb->update( self::table(), $values, array( 'id' => $id ) );
		} else {
			$values['created_at'] = $now;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
			$ok = $wpdb->insert( self::table(), $values );
			$id = (int) $wpdb->insert_id;
		}
		if ( false === $ok ) {
			return null;
		}
		self::sync_currencies();
		return $id;
	}

	/**
	 * Deletes a form (its payments stay in the transactions table).
	 *
	 * @param int $id Form id.
	 * @return bool
	 */
	public static function delete( int $id ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		$ok = $wpdb->delete( self::table(), array( 'id' => $id ) );
		self::sync_currencies();
		return false !== $ok && $ok > 0;
	}

	/**
	 * Stores the currencies of the active forms (read on every request by the scope context).
	 *
	 * @return void
	 */
	public static function sync_currencies(): void {
		$currencies = array();
		foreach ( self::all() as $form ) {
			if ( $form['active'] ) {
				$currencies[] = (string) $form['currency'];
			}
		}
		$currencies = array_values( array_unique( $currencies ) );
		sort( $currencies );
		update_option( self::CURRENCIES_OPTION, $currencies, true );
		\Optikit\Core\Scope::flush();
	}

	/**
	 * Gateways offered by a form: its chosen gateways that are enabled now,
	 * in the order of the enabled list (all enabled ones when none is chosen).
	 *
	 * @param array<string, mixed>  $form    Form.
	 * @param array<string, string> $enabled Enabled gateways: id => label.
	 * @return array<string, string>
	 */
	public static function offered_gateways( array $form, array $enabled ): array {
		$chosen = (array) $form['gateways'];
		if ( array() === $chosen ) {
			return $enabled;
		}
		return array_intersect_key( $enabled, array_flip( $chosen ) );
	}

	/**
	 * Checks a visitor's submission against the form. The amount is decided
	 * here, never taken from the browser as is (fixed amount: the form's).
	 *
	 * @param array<string, mixed>  $form    Form.
	 * @param array<string, mixed>  $input   Submitted values: amount, name, mobile, email, note, gateway.
	 * @param array<string, string> $offered Offered gateways: id => label.
	 * @return array{0: array<string, mixed>, 1: array<string, string>} Clean values (amount in the form's currency) and errors by field.
	 */
	public static function validate_submission( array $form, array $input, array $offered ): array {
		$errors = array();
		$values = array();

		if ( 'fixed' === $form['mode'] ) {
			$amount = (int) $form['amount'];
		} else {
			$amount = self::parse_amount( isset( $input['amount'] ) ? $input['amount'] : '' );
			$amount = null === $amount ? 0 : $amount;
			$in_set = 'presets' === $form['mode'] && in_array( $amount, array_map( 'intval', (array) $form['presets'] ), true );
			if ( ! $in_set ) {
				if ( 'presets' === $form['mode'] && empty( $form['custom'] ) ) {
					$errors['amount'] = __( 'Choose one of the amounts.', 'optikit' );
				} elseif ( $amount <= 0 ) {
					$errors['amount'] = __( 'Enter the amount.', 'optikit' );
				} elseif ( (int) $form['min'] > 0 && $amount < (int) $form['min'] ) {
					/* translators: %s: smallest amount with its currency. */
					$errors['amount'] = sprintf( __( 'The amount must be at least %s.', 'optikit' ), self::money( (int) $form['min'], (string) $form['currency'] ) );
				} elseif ( (int) $form['max'] > 0 && $amount > (int) $form['max'] ) {
					/* translators: %s: largest amount with its currency. */
					$errors['amount'] = sprintf( __( 'The amount must not be more than %s.', 'optikit' ), self::money( (int) $form['max'], (string) $form['currency'] ) );
				} elseif ( $amount > self::MAX_AMOUNT ) {
					$errors['amount'] = __( 'The amount is too large.', 'optikit' );
				}
			}
		}
		$values['amount'] = $amount;

		$fields = (array) $form['fields'];
		$raw    = array();
		foreach ( self::FIELDS as $field ) {
			$raw[ $field ] = isset( $input[ $field ] ) && is_scalar( $input[ $field ] ) ? (string) $input[ $field ] : '';
		}
		$values['name']   = mb_substr( sanitize_text_field( $raw['name'] ), 0, 100 );
		$values['note']   = mb_substr( sanitize_textarea_field( $raw['note'] ), 0, 500 );
		$mobile_raw       = trim( Digits::to_latin( $raw['mobile'] ) );
		$values['mobile'] = '' === $mobile_raw ? '' : Gateway::mobile( $mobile_raw );
		if ( '' !== $mobile_raw && '' === $values['mobile'] ) {
			$errors['mobile'] = __( 'Enter a valid Iranian mobile number, e.g. 09121234567.', 'optikit' );
		}
		$email_raw       = trim( Digits::to_latin( $raw['email'] ) );
		$values['email'] = '' === $email_raw ? '' : (string) sanitize_email( $email_raw );
		if ( '' !== $email_raw && ! is_email( $values['email'] ) ) {
			$errors['email'] = __( 'Enter a valid e-mail address.', 'optikit' );
			$values['email'] = '';
		}
		foreach ( self::FIELDS as $field ) {
			$state = isset( $fields[ $field ] ) ? (string) $fields[ $field ] : 'off';
			if ( 'off' === $state ) {
				$values[ $field ] = '';
			} elseif ( 'required' === $state && '' === $values[ $field ] && ! isset( $errors[ $field ] ) ) {
				$errors[ $field ] = __( 'This field is required.', 'optikit' );
			}
		}

		$gateway = isset( $input['gateway'] ) && is_string( $input['gateway'] ) ? $input['gateway'] : '';
		if ( '' === $gateway && 1 === count( $offered ) ) {
			$gateway = (string) array_key_first( $offered );
		}
		if ( ! isset( $offered[ $gateway ] ) ) {
			$errors['gateway'] = __( 'Choose a payment method.', 'optikit' );
			$gateway           = '';
		}
		$values['gateway'] = $gateway;
		return array( $values, $errors );
	}

	/**
	 * Translated currency name.
	 *
	 * @param string $currency IRR or IRT.
	 * @return string
	 */
	public static function currency_label( string $currency ): string {
		return 'IRR' === $currency ? __( 'Rials', 'optikit' ) : __( 'Tomans', 'optikit' );
	}

	/**
	 * An amount with thousands separators and its currency, e.g. "150,000 Tomans".
	 *
	 * @param int    $amount   Amount in the currency.
	 * @param string $currency IRR or IRT.
	 * @return string
	 */
	public static function money( int $amount, string $currency ): string {
		/* translators: 1: amount with thousands separators, 2: currency name (Rials, Tomans). */
		return sprintf( __( '%1$s %2$s', 'optikit' ), number_format_i18n( $amount ), self::currency_label( $currency ) );
	}
}
