<?php
/**
 * Payment Forms on the front end: shortcode, block, form and receipt (ADR-0047).
 *
 * @package Optikit
 */

namespace Optikit\Payment_Forms;

use Optikit\Admin\Assets;
use Optikit\Payments\Payment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The form HTML holds nothing user-specific (no nonce), so cached pages
 * stay valid: the script fetches a signed token when the visitor starts
 * filling it in and submits to the REST API. A page opened with receipt
 * parameters (?optikit_receipt=<id>&optikit_key=<key>) shows the receipt of
 * that payment in place of the form and is sent with no-cache headers.
 */
final class Front {

	/**
	 * Shortcode tag.
	 */
	const SHORTCODE = 'optikit_payment_form';

	/**
	 * Registers the shortcode, the block and the assets.
	 *
	 * @return void
	 */
	public function register(): void {
		add_shortcode( self::SHORTCODE, array( $this, 'shortcode' ) );
		wp_register_style( 'optikit-payment-form', Assets::url( 'features/payment-forms/assets/css/form', 'css' ), array(), OPTIKIT_VERSION );
		$form_js  = Assets::url( 'features/payment-forms/assets/js/form', 'js' );
		$block_js = Assets::url( 'features/payment-forms/assets/js/block', 'js' );
		if ( '' === $form_js || '' === $block_js ) {
			return; // Never: the URLs always have a path; narrows the type for wp_register_script().
		}
		wp_register_script( 'optikit-payment-form', $form_js, array(), OPTIKIT_VERSION, true );
		wp_register_script(
			'optikit-payment-form-editor',
			$block_js,
			array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
			OPTIKIT_VERSION,
			true
		);
		wp_set_script_translations( 'optikit-payment-form-editor', 'optikit' );
		// The form list is read only when the block editor loads (L5, ADR-0052), not on every admin request.
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_data' ) );
		register_block_type(
			OPTIKIT_PATH . 'features/payment-forms/block.json',
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * The list of forms for the block's form picker (block editor only).
	 *
	 * @return void
	 */
	public function editor_data(): void {
		$forms = array();
		foreach ( Forms::all() as $form ) {
			$forms[] = array(
				'id'    => (int) $form['id'],
				'title' => (string) $form['title'],
			);
		}
		wp_add_inline_script(
			'optikit-payment-form-editor',
			'window.optikitPaymentForms = ' . wp_json_encode(
				array(
					'forms'  => $forms,
					'manage' => current_user_can( 'optikit_payment_forms_manage' ) ? \Optikit\Core\Feature_Registry::screen_url( 'payment-forms', 'edit' ) : '',
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Pages showing a receipt must never be cached.
	 *
	 * @return void
	 */
	public function no_cache_receipt(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of the presence of the parameter.
		if ( isset( $_GET['optikit_receipt'] ) ) {
			nocache_headers();
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Shared convention honoured by page-cache plugins, not our own constant.
			}
		}
	}

	/**
	 * Shortcode [optikit_payment_form id="3"].
	 *
	 * @param mixed $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ): string {
		$atts = shortcode_atts( array( 'id' => 0 ), is_array( $atts ) ? $atts : array(), self::SHORTCODE );
		return $this->render( (int) $atts['id'], '' );
	}

	/**
	 * Block optikit/payment-form.
	 *
	 * @param mixed $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ): string {
		$attributes = is_array( $attributes ) ? $attributes : array();
		return $this->render( isset( $attributes['formId'] ) ? (int) $attributes['formId'] : 0, get_block_wrapper_attributes() );
	}

	/**
	 * Whether this signed-in user is offered a gateway in test mode that
	 * visitors are not (ADR-0054).
	 *
	 * @param array<string, string> $offered Gateways offered to this user: id => label.
	 * @return bool
	 */
	private static function tests_hidden_from_public( array $offered ): bool {
		$payments = optikit_payments();
		if ( null === $payments || \Optikit\Payments\Options::test_for_everyone() || ! is_user_logged_in() ) {
			return false;
		}
		foreach ( array_keys( $offered ) as $id ) {
			$gateway = $payments->gateway( (string) $id );
			if ( null !== $gateway && $gateway->is_test( \Optikit\Payments\Gateway_Settings::get( $gateway ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * A message for site managers only (visitors see nothing).
	 *
	 * @param string $text Message.
	 * @return string
	 */
	private static function manager_note( string $text ): string {
		return current_user_can( 'optikit_payment_forms_manage' ) ? '<p class="optikit-pf__note">' . esc_html( $text ) . '</p>' : '';
	}

	/**
	 * The form, or the receipt when the page carries a valid receipt for it.
	 *
	 * @param int    $id      Form id.
	 * @param string $wrapper Block wrapper attributes ('' for the shortcode).
	 * @return string
	 */
	public function render( int $id, string $wrapper ): string {
		$form = Forms::find( $id );
		if ( null === $form ) {
			return self::manager_note( __( 'Payment form: choose an existing form.', 'optikit' ) );
		}
		if ( empty( $form['active'] ) ) {
			return self::manager_note( __( 'This payment form is inactive: visitors do not see it.', 'optikit' ) );
		}
		wp_enqueue_style( 'optikit-payment-form' );
		$open  = '' !== $wrapper ? '<div ' . $wrapper . '>' : '<div>';
		$inner = $this->receipt( $form );
		if ( '' === $inner ) {
			wp_enqueue_script( 'optikit-payment-form' );
			$inner = $this->form( $form );
		}
		return $open . $inner . '</div>';
	}

	/**
	 * The receipt of the payment named in the URL, when it belongs to this form.
	 *
	 * @param array<string, mixed> $form Form.
	 * @return string '' when there is no valid receipt for this form.
	 */
	private function receipt( array $form ): string {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The keyed receipt hash authorizes this read-only view.
		if ( ! isset( $_GET['optikit_receipt'], $_GET['optikit_key'] ) ) {
			return '';
		}
		$public_id = sanitize_key( wp_unslash( $_GET['optikit_receipt'] ) );
		$key       = sanitize_key( wp_unslash( $_GET['optikit_key'] ) );
		// phpcs:enable
		$payments = optikit_payments();
		if ( null === $payments || ! hash_equals( Consumer::receipt_key( $public_id ), $key ) ) {
			return '';
		}
		$payment = $payments->repository()->find_public( $public_id );
		if ( null === $payment || Consumer::ID !== $payment->consumer() || (string) $form['id'] !== $payment->consumer_ref() ) {
			return '';
		}
		$status = $payment->status();
		if ( Payment::PAID === $status ) {
			$state   = 'paid';
			$heading = __( 'Payment successful', 'optikit' );
			$message = '' !== (string) $form['success'] ? (string) $form['success'] : __( 'Thank you. Your payment was successful.', 'optikit' );
		} elseif ( Payment::REDIRECTED === $status || Payment::VERIFYING === $status ) {
			$state   = 'pending';
			$heading = __( 'Payment not confirmed yet', 'optikit' );
			$message = __( 'The bank has not confirmed this payment yet. If money was taken from your account, it is confirmed or returned by the bank automatically; keep this page\'s address and contact us with the payment number.', 'optikit' );
		} else {
			$state   = 'failed';
			$heading = Payment::CANCELLED === $status ? __( 'Payment cancelled', 'optikit' ) : __( 'Payment failed', 'optikit' );
			$message = '' !== (string) $form['failure'] ? (string) $form['failure'] : __( 'The payment was not completed. No money was taken; if it was, the bank returns it automatically. You can try again.', 'optikit' );
		}
		$gateway = $payments->gateway( $payment->gateway() );
		$rows    = array(
			__( 'Amount', 'optikit' )         => Consumer::amount_text( $payment ),
			__( 'Tracking code', 'optikit' )  => $payment->reference(),
			__( 'Payment number', 'optikit' ) => (string) $payment->id(),
			__( 'Payment method', 'optikit' ) => null !== $gateway ? $gateway->label() : $payment->gateway(),
			__( 'Date', 'optikit' )           => (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) strtotime( ( '' !== $payment->paid_at() ? $payment->paid_at() : $payment->created_at() ) . ' UTC' ) ),
		);
		$html    = '<section class="optikit-pf optikit-pf--receipt is-' . esc_attr( $state ) . '" role="status">';
		$html   .= '<h3 class="optikit-pf__title">' . esc_html( $heading ) . '</h3>';
		if ( $payment->is_test() ) {
			// Test mode (H2, ADR-0052).
			$html .= '<p class="optikit-pf__message"><strong>' . esc_html__( 'Test payment: made in the gateway\'s test mode, no money was received.', 'optikit' ) . '</strong></p>';
		}
		$html .= '<p class="optikit-pf__message">' . nl2br( esc_html( $message ) ) . '</p>';
		$html .= '<dl class="optikit-pf__receipt">';
		foreach ( $rows as $label => $value ) {
			if ( '' === $value ) {
				continue;
			}
			$latin = __( 'Tracking code', 'optikit' ) === $label || __( 'Payment number', 'optikit' ) === $label;
			$html .= '<div><dt>' . esc_html( $label ) . '</dt><dd' . ( $latin ? ' dir="ltr"' : '' ) . '>' . esc_html( $value ) . '</dd></div>';
		}
		$html .= '</dl>';
		if ( 'paid' !== $state ) {
			$again = remove_query_arg( array( 'optikit_receipt', 'optikit_key' ) );
			$html .= '<p><a class="optikit-pf__again" href="' . esc_url( $again ) . '">' . esc_html__( 'Back to the form', 'optikit' ) . '</a></p>';
		}
		return $html . '</section>';
	}

	/**
	 * Escaped input attributes.
	 *
	 * @param array<string, string|int|bool> $attrs Attributes (false = left out, true = boolean attribute).
	 * @return string
	 */
	private static function attrs( array $attrs ): string {
		$out = '';
		foreach ( $attrs as $name => $value ) {
			if ( false === $value ) {
				continue;
			}
			$out .= true === $value ? ' ' . esc_attr( $name ) : ' ' . esc_attr( $name ) . '="' . esc_attr( (string) $value ) . '"';
		}
		return $out;
	}

	/**
	 * The form markup.
	 *
	 * @param array<string, mixed> $form Form.
	 * @return string
	 */
	private function form( array $form ): string {
		$id       = (int) $form['id'];
		$prefix   = 'optikit-pf-' . $id . '-';
		$currency = (string) $form['currency'];
		$unit     = Forms::currency_label( $currency );
		$offered  = Forms::offered_gateways( $form, Admin::gateway_labels( true ) );
		$html     = '<form class="optikit-pf" novalidate' . self::attrs(
			array(
				'data-form'      => $id,
				'data-submit'    => rest_url( 'optikit/v1/payment-forms/submit/' . $id ),
				'data-token'     => add_query_arg( 'form', $id, rest_url( 'optikit/v1/payment-forms/token' ) ),
				'data-mode'      => (string) $form['mode'],
				'data-fixed'     => 'fixed' === $form['mode'] ? (int) $form['amount'] : false,
				'data-unit'      => $unit,
				/* translators: %s: amount with currency, e.g. 150,000 Tomans. */
				'data-pay'       => '' !== (string) $form['button'] ? (string) $form['button'] : __( 'Pay %s', 'optikit' ),
				'data-sending'   => __( 'Connecting to the payment gateway…', 'optikit' ),
				'data-error'     => __( 'The form could not be sent. Please check your connection and try again.', 'optikit' ),
				'data-redirect'  => __( 'Redirecting to the payment gateway…', 'optikit' ),
				'data-separator' => ',',
				// An administrator testing a gateway in test mode that customers do not see: the submission is
				// sent signed in (REST nonce) so the server offers the test gateway to this user only (ADR-0054).
				'data-nonce'     => self::tests_hidden_from_public( $offered ) ? wp_create_nonce( 'wp_rest' ) : false,
			)
		) . '>';
		$html    .= '<h3 class="optikit-pf__title">' . esc_html( (string) $form['title'] ) . '</h3>';
		if ( '' !== (string) $form['intro'] ) {
			$html .= '<p class="optikit-pf__intro">' . nl2br( esc_html( (string) $form['intro'] ) ) . '</p>';
		}
		if ( self::tests_hidden_from_public( $offered ) ) {
			$html .= '<p class="optikit-pf__note">' . esc_html__( 'Test mode: a payment method here is in test mode and only administrators and shop managers see it. Visitors do not.', 'optikit' ) . '</p>';
		}
		if ( array() === $offered ) {
			$html .= '<p class="optikit-pf__unavailable" role="status">' . esc_html__( 'Online payment is not available at the moment.', 'optikit' ) . '</p>';
			$html .= self::manager_note( __( 'Enable a payment gateway (OptiKit → Payment Gateways) or tick an enabled one in this form.', 'optikit' ) );
			return $html . '</form>';
		}

		$html .= $this->amount_markup( $form, $prefix, $unit );

		$fields = array(
			'name'   => array( __( 'Full name', 'optikit' ), 'text', 'auto', 'name', false, 100 ),
			'mobile' => array( __( 'Mobile', 'optikit' ), 'tel', 'ltr', 'tel', 'tel', 20 ),
			'email'  => array( __( 'E-mail', 'optikit' ), 'email', 'ltr', 'email', 'email', 100 ),
			'note'   => array( __( 'Description', 'optikit' ), 'textarea', 'auto', 'off', false, 500 ),
		);
		foreach ( $fields as $key => $def ) {
			$state = isset( $form['fields'][ $key ] ) ? (string) $form['fields'][ $key ] : 'off';
			if ( 'off' === $state ) {
				continue;
			}
			$required = 'required' === $state;
			$attrs    = array(
				'id'               => $prefix . $key,
				'name'             => $key,
				'dir'              => $def[2],
				'autocomplete'     => $def[3],
				'inputmode'        => $def[4],
				'maxlength'        => $def[5],
				'required'         => $required,
				'aria-describedby' => $prefix . $key . '-error',
				'placeholder'      => 'mobile' === $key ? '09121234567' : false,
			);
			$label    = esc_html( $def[0] ) . ( $required ? ' <span class="optikit-pf__req" aria-hidden="true">*</span>' : ' <span class="optikit-pf__opt">(' . esc_html__( 'optional', 'optikit' ) . ')</span>' );
			$control  = 'textarea' === $def[1] ? '<textarea rows="3"' . self::attrs( $attrs ) . '></textarea>' : '<input' . self::attrs( array( 'type' => $def[1] ) + $attrs ) . ' />';
			$html    .= '<p class="optikit-pf__field"><label for="' . esc_attr( $prefix . $key ) . '">' . $label . '</label>' . $control . '<span class="optikit-pf__error" id="' . esc_attr( $prefix . $key . '-error' ) . '" data-error-for="' . esc_attr( $key ) . '" hidden></span></p>';
		}

		if ( count( $offered ) > 1 ) {
			$html .= '<fieldset class="optikit-pf__choices optikit-pf__gateways"><legend>' . esc_html__( 'Payment method', 'optikit' ) . '</legend>';
			$first = true;
			foreach ( $offered as $gateway_id => $label ) {
				$html .= '<label class="optikit-pf__choice"><input type="radio" name="gateway" value="' . esc_attr( $gateway_id ) . '"' . ( $first ? ' checked' : '' ) . ' /><span>' . esc_html( $label ) . '</span></label>';
				$first = false;
			}
			$html .= '<span class="optikit-pf__error" data-error-for="gateway" hidden></span></fieldset>';
		} else {
			$html .= '<input type="hidden" name="gateway" value="' . esc_attr( (string) array_key_first( $offered ) ) . '" />';
		}

		// Honeypot: hidden from people (CSS and aria), filled in by naive bots.
		$html .= '<p class="optikit-pf__hp" aria-hidden="true"><label for="' . esc_attr( $prefix . 'website' ) . '">Website</label><input type="text" id="' . esc_attr( $prefix . 'website' ) . '" name="website" tabindex="-1" autocomplete="off" /></p>';
		$label = 'fixed' === $form['mode'] && '' === (string) $form['button']
			/* translators: %s: amount with currency, e.g. 150,000 Tomans. */
			? sprintf( __( 'Pay %s', 'optikit' ), Forms::money( (int) $form['amount'], $currency ) )
			: ( '' !== (string) $form['button'] ? (string) $form['button'] : __( 'Pay', 'optikit' ) );
		$html .= '<p class="optikit-pf__actions"><button type="submit" class="optikit-pf__submit wp-element-button">' . esc_html( $label ) . '</button></p>';
		$html .= '<p class="optikit-pf__status" role="status" aria-live="polite"></p>';
		$html .= '<noscript><p class="optikit-pf__unavailable">' . esc_html__( 'Please turn on JavaScript to pay with this form.', 'optikit' ) . '</p></noscript>';
		return $html . '</form>';
	}

	/**
	 * The amount part of the form.
	 *
	 * @param array<string, mixed> $form   Form.
	 * @param string               $prefix Id prefix.
	 * @param string               $unit   Currency name.
	 * @return string
	 */
	private function amount_markup( array $form, string $prefix, string $unit ): string {
		$currency = (string) $form['currency'];
		if ( 'fixed' === $form['mode'] ) {
			return '<p class="optikit-pf__fixed">' . esc_html__( 'Amount', 'optikit' ) . ': <strong>' . esc_html( Forms::money( (int) $form['amount'], $currency ) ) . '</strong></p>';
		}
		$limits = array();
		if ( (int) $form['min'] > 0 ) {
			/* translators: %s: amount with currency. */
			$limits[] = sprintf( __( 'at least %s', 'optikit' ), Forms::money( (int) $form['min'], $currency ) );
		}
		if ( (int) $form['max'] > 0 ) {
			/* translators: %s: amount with currency. */
			$limits[] = sprintf( __( 'at most %s', 'optikit' ), Forms::money( (int) $form['max'], $currency ) );
		}
		$help  = array() !== $limits ? '<span class="optikit-pf__help" id="' . esc_attr( $prefix . 'amount-help' ) . '">' . esc_html( implode( wp_get_list_item_separator(), $limits ) ) . '</span>' : '';
		$input = '<span class="optikit-pf__money"><input' . self::attrs(
			array(
				'type'             => 'text',
				'id'               => $prefix . 'amount',
				'name'             => 'amount',
				'dir'              => 'ltr',
				'inputmode'        => 'numeric',
				'autocomplete'     => 'off',
				'maxlength'        => 20,
				'required'         => 'free' === $form['mode'],
				'aria-describedby' => trim( ( '' !== $help ? $prefix . 'amount-help ' : '' ) . $prefix . 'amount-error' ),
				'data-min'         => (int) $form['min'],
				'data-max'         => (int) $form['max'],
			)
		) . ' /><span class="optikit-pf__unit">' . esc_html( $unit ) . '</span></span>';
		$error = '<span class="optikit-pf__error" id="' . esc_attr( $prefix . 'amount-error' ) . '" data-error-for="amount" hidden></span>';
		if ( 'free' === $form['mode'] ) {
			/* translators: %s: currency name (Rials, Tomans). */
			return '<p class="optikit-pf__field"><label for="' . esc_attr( $prefix . 'amount' ) . '">' . esc_html( sprintf( __( 'Amount (%s)', 'optikit' ), $unit ) ) . ' <span class="optikit-pf__req" aria-hidden="true">*</span></label>' . $input . $help . $error . '</p>';
		}
		$html  = '<fieldset class="optikit-pf__choices optikit-pf__presets"><legend>' . esc_html__( 'Amount', 'optikit' ) . '</legend>';
		$first = true;
		foreach ( (array) $form['presets'] as $preset ) {
			$html .= '<label class="optikit-pf__choice"><input type="radio" name="preset" value="' . esc_attr( (string) (int) $preset ) . '"' . ( $first ? ' checked' : '' ) . ' /><span>' . esc_html( Forms::money( (int) $preset, $currency ) ) . '</span></label>';
			$first = false;
		}
		if ( ! empty( $form['custom'] ) ) {
			$html .= '<label class="optikit-pf__choice"><input type="radio" name="preset" value="custom" /><span>' . esc_html__( 'Another amount', 'optikit' ) . '</span></label>';
			$html .= '<span class="optikit-pf__custom" hidden><label class="screen-reader-text" for="' . esc_attr( $prefix . 'amount' ) . '">' . esc_html( sprintf( /* translators: %s: currency name. */ __( 'Amount (%s)', 'optikit' ), $unit ) ) . '</label>' . $input . $help . '</span>';
		}
		return $html . $error . '</fieldset>';
	}
}
