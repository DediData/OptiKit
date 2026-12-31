<?php
/**
 * Data of the Payment Forms screens (plain arrays, no markup).
 *
 * @package Optikit
 */

namespace Optikit\Payment_Forms;

use Optikit\Admin\Tab_Registry;
use Optikit\Core\Feature_Registry;
use Optikit\Payments\Gateway_Settings;
use Optikit\Payments\Payment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Screens: forms (list) and edit (add or edit one form, ?form=<id>).
 */
final class Admin {

	/**
	 * Gateways by id => label: all known ones, or only those enabled,
	 * configured and offered to the current visitor (a gateway in test mode
	 * is hidden from customers unless the owner shows it to everyone, ADR-0054).
	 *
	 * @param bool $enabled_only Only enabled gateways offered to this visitor.
	 * @return array<string, string>
	 */
	public static function gateway_labels( bool $enabled_only ): array {
		$payments = optikit_payments();
		if ( null === $payments ) {
			return array();
		}
		$out = array();
		foreach ( $enabled_only ? $payments->available_gateways() : $payments->gateways() as $id => $gateway ) {
			$title      = $enabled_only ? (string) Gateway_Settings::get( $gateway )['title'] : '';
			$out[ $id ] = '' !== $title ? $title : $gateway->label();
		}
		return $out;
	}

	/**
	 * Paid count and total (in rials) of each form.
	 *
	 * @return array<string, array{count: int, total: int}>
	 */
	private static function stats(): array {
		global $wpdb;
		if ( null === optikit_payments() ) {
			return array();
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; admin screen only.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT consumer_ref, COUNT(*) AS paid, SUM(amount) AS total FROM {$wpdb->prefix}optikit_payments WHERE consumer = %s AND status = %s GROUP BY consumer_ref", Consumer::ID, Payment::PAID ), ARRAY_A );
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$row                                  = (array) $row;
			$out[ (string) $row['consumer_ref'] ] = array(
				'count' => (int) $row['paid'],
				'total' => (int) $row['total'],
			);
		}
		return $out;
	}

	/**
	 * One form for the editor.
	 *
	 * @param array<string, mixed> $form Form.
	 * @return array<string, mixed>
	 */
	public static function form_data( array $form ): array {
		$data              = $form;
		$data['shortcode'] = '[optikit_payment_form id="' . (int) $form['id'] . '"]';
		$data['editUrl']   = add_query_arg( 'form', (int) $form['id'], Feature_Registry::screen_url( 'payment-forms', 'edit' ) );
		$data['payments']  = add_query_arg( 'for', Consumer::ID . ':' . (int) $form['id'], Feature_Registry::screen_url( 'payments', 'transactions' ) );
		return $data;
	}

	/**
	 * Rows of the forms list.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function rows(): array {
		$stats = self::stats();
		$modes = array(
			'fixed'   => __( 'Fixed amount', 'optikit' ),
			'free'    => __( 'Amount entered by the payer', 'optikit' ),
			'presets' => __( 'Preset amounts', 'optikit' ),
		);
		$rows  = array();
		foreach ( Forms::all() as $form ) {
			$id     = (string) $form['id'];
			$paid   = isset( $stats[ $id ] ) ? $stats[ $id ] : array(
				'count' => 0,
				'total' => 0,
			);
			$per    = 'IRT' === $form['currency'] ? 10 : 1;
			$rows[] = array(
				'id'        => (int) $form['id'],
				'title'     => (string) $form['title'],
				'active'    => (bool) $form['active'],
				'mode'      => isset( $modes[ $form['mode'] ] ) ? $modes[ $form['mode'] ] : (string) $form['mode'],
				'amount'    => 'fixed' === $form['mode'] ? Forms::money( (int) $form['amount'], (string) $form['currency'] ) : Forms::currency_label( (string) $form['currency'] ),
				'shortcode' => '[optikit_payment_form id="' . (int) $form['id'] . '"]',
				'paid'      => number_format_i18n( $paid['count'] ),
				'total'     => Forms::money( (int) round( $paid['total'] / $per ), (string) $form['currency'] ),
				'editUrl'   => add_query_arg( 'form', (int) $form['id'], Feature_Registry::screen_url( 'payment-forms', 'edit' ) ),
				'payments'  => add_query_arg( 'for', Consumer::ID . ':' . (int) $form['id'], Feature_Registry::screen_url( 'payments', 'transactions' ) ),
			);
		}
		return $rows;
	}

	/**
	 * Notices shared by both screens: payment layer off, no gateway enabled.
	 *
	 * @return array<int, array{type: string, text: string, link: string, linkText: string}>
	 */
	private static function notices(): array {
		$payments = optikit_payments();
		if ( null === $payments ) {
			return array(
				array(
					'type'     => 'warning',
					'text'     => __( 'Payment forms take payments through the Payment Gateways feature, which is off. Turn it on, then enable a gateway.', 'optikit' ),
					'link'     => Tab_Registry::url( 'features' ),
					'linkText' => __( 'Open Features', 'optikit' ),
				),
			);
		}
		if ( array() === $payments->enabled_gateways() ) {
			return array(
				array(
					'type'     => 'warning',
					'text'     => __( 'No payment gateway is enabled yet: visitors cannot pay until you enable one.', 'optikit' ),
					'link'     => Feature_Registry::screen_url( 'payments', 'gateways' ),
					'linkText' => __( 'Open Payment Gateways', 'optikit' ),
				),
			);
		}
		return array();
	}

	/**
	 * Forms screen.
	 *
	 * @return array<string, mixed>
	 */
	public static function forms(): array {
		return array(
			'forms'   => self::rows(),
			'notices' => self::notices(),
			'addUrl'  => Feature_Registry::screen_url( 'payment-forms', 'edit' ),
			'i18n'    => array(
				'intro'     => __( 'Each form takes one payment: the visitor enters their details and the amount, then pays through an enabled gateway. Put a form on a page with the "Payment Form" block or its shortcode.', 'optikit' ),
				'add'       => __( 'Add a form', 'optikit' ),
				'id'        => __( 'ID', 'optikit' ),
				'title'     => __( 'Title', 'optikit' ),
				'amount'    => __( 'Amount', 'optikit' ),
				'status'    => __( 'Status', 'optikit' ),
				'shortcode' => __( 'Shortcode', 'optikit' ),
				'paid'      => __( 'Paid', 'optikit' ),
				'actions'   => __( 'Actions', 'optikit' ),
				'active'    => __( 'Active', 'optikit' ),
				'inactive'  => __( 'Inactive', 'optikit' ),
				'edit'      => __( 'Edit', 'optikit' ),
				'payments'  => __( 'Payments', 'optikit' ),
				'delete'    => __( 'Delete', 'optikit' ),
				/* translators: %s: form title. */
				'confirm'   => __( 'Delete the form "%s"? Its payments stay in the transactions list.', 'optikit' ),
				'deleted'   => __( 'Deleted.', 'optikit' ),
				'empty'     => __( 'No forms yet.', 'optikit' ),
				'copy'      => __( 'Copy', 'optikit' ),
				'copied'    => __( 'Copied', 'optikit' ),
			),
		);
	}

	/**
	 * Edit screen (the form itself is loaded by the script from ?form=<id>).
	 *
	 * @return array<string, mixed>
	 */
	public static function edit(): array {
		$gateways = array();
		$enabled  = self::gateway_labels( true );
		foreach ( self::gateway_labels( false ) as $id => $label ) {
			$gateways[] = array(
				'id'      => $id,
				'label'   => $label,
				'enabled' => isset( $enabled[ $id ] ),
			);
		}
		return array(
			'defaults'   => Forms::defaults(),
			'gateways'   => $gateways,
			'notices'    => self::notices(),
			'listUrl'    => Feature_Registry::screen_url( 'payment-forms', 'forms' ),
			'adminEmail' => (string) get_option( 'admin_email' ),
			'i18n'       => array(
				'newForm'      => __( 'New payment form', 'optikit' ),
				'editForm'     => __( 'Edit payment form', 'optikit' ),
				'back'         => __( 'All forms', 'optikit' ),
				'general'      => __( 'Form', 'optikit' ),
				'title'        => __( 'Title', 'optikit' ),
				'intro'        => __( 'Text above the form', 'optikit' ),
				'active'       => __( 'Active (visitors can pay)', 'optikit' ),
				'amountTitle'  => __( 'Amount', 'optikit' ),
				'currency'     => __( 'Currency', 'optikit' ),
				'IRT'          => __( 'Toman', 'optikit' ),
				'IRR'          => __( 'Rial', 'optikit' ),
				'mode'         => __( 'How the amount is set', 'optikit' ),
				'fixed'        => __( 'Fixed amount', 'optikit' ),
				'free'         => __( 'The payer enters the amount', 'optikit' ),
				'presets'      => __( 'Preset amounts (buttons)', 'optikit' ),
				'amount'       => __( 'Amount', 'optikit' ),
				'min'          => __( 'Minimum amount', 'optikit' ),
				'max'          => __( 'Maximum amount', 'optikit' ),
				'limitHelp'    => __( '0 = no limit. In the currency of the form.', 'optikit' ),
				'presetList'   => __( 'Preset amounts', 'optikit' ),
				'presetHelp'   => __( 'Up to 8 amounts, separated by commas or new lines, e.g. 50000, 100000, 200000.', 'optikit' ),
				'custom'       => __( 'Also allow another amount (within the minimum and maximum)', 'optikit' ),
				'fieldsTitle'  => __( 'Payer details', 'optikit' ),
				'name'         => __( 'Full name', 'optikit' ),
				'mobile'       => __( 'Mobile', 'optikit' ),
				'email'        => __( 'E-mail', 'optikit' ),
				'note'         => __( 'Description', 'optikit' ),
				'off'          => __( 'Hidden', 'optikit' ),
				'optional'     => __( 'Optional', 'optikit' ),
				'required'     => __( 'Required', 'optikit' ),
				'gatewayTitle' => __( 'Payment methods', 'optikit' ),
				'gatewayHelp'  => __( 'None ticked = every enabled gateway.', 'optikit' ),
				'notEnabled'   => __( 'not enabled', 'optikit' ),
				'messages'     => __( 'Messages and e-mails', 'optikit' ),
				'button'       => __( 'Button text', 'optikit' ),
				'buttonHelp'   => __( 'Empty = "Pay" with the amount.', 'optikit' ),
				'success'      => __( 'Message after a successful payment', 'optikit' ),
				'failure'      => __( 'Message after a failed or cancelled payment', 'optikit' ),
				'notifyAdmin'  => __( 'E-mail me each successful payment', 'optikit' ),
				'adminEmail'   => __( 'Send to', 'optikit' ),
				'notifyPayer'  => __( 'E-mail the payer a receipt (needs the e-mail field)', 'optikit' ),
				'save'         => __( 'Save', 'optikit' ),
				'saved'        => __( 'Saved.', 'optikit' ),
				'shortcode'    => __( 'Shortcode', 'optikit' ),
				'payments'     => __( 'Payments of this form', 'optikit' ),
				'notFound'     => __( 'Form not found.', 'optikit' ),
			),
		);
	}
}
