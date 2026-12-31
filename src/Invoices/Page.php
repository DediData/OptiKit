<?php
/**
 * The printable invoice page of the invoices module (ADR-0057).
 *
 * @package Optikit
 */

namespace Optikit\Invoices;

use Optikit\Fonts\Files;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `/?optikit-invoice=<order id>[&key=<order key>]` (customers) or
 * `/?optikit-invoice=<id>,<id>&_wpnonce=…` (shop managers): a standalone
 * HTML document, outside the theme, made for the browser's print dialog.
 */
final class Page {

	/**
	 * Most orders in one bulk print.
	 */
	const MAX_ORDERS = 100;

	/**
	 * Paper sizes for @page.
	 */
	const PAPER = array(
		'a4'     => array( 'A4', '210mm', '12mm' ),
		'a5'     => array( 'A5', '148mm', '8mm' ),
		'letter' => array( 'letter', '216mm', '0.5in' ),
	);

	/**
	 * Module settings.
	 *
	 * @var array<string, mixed>
	 */
	private $settings;

	/**
	 * Assigns a number to a paid order: callable( \WC_Order ): ?array.
	 *
	 * @var callable
	 */
	private $assign;

	/**
	 * Module directory with a trailing slash.
	 *
	 * @var string
	 */
	private $dir;

	/**
	 * Creates the page.
	 *
	 * @param array<string, mixed> $settings Module settings.
	 * @param callable             $assign   Assigns a number to a paid order.
	 * @param string               $dir      Module directory.
	 */
	public function __construct( array $settings, callable $assign, string $dir ) {
		$this->settings = $settings;
		$this->assign   = $assign;
		$this->dir      = trailingslashit( $dir );
	}

	/**
	 * Order ids of the request (empty when it is not an invoice request).
	 *
	 * @return array<int, int>
	 */
	public static function requested_ids(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page; access is checked per order (key, owner or nonce + capability).
		$raw = isset( $_GET[ Access::QUERY_VAR ] ) && is_string( $_GET[ Access::QUERY_VAR ] ) ? sanitize_text_field( wp_unslash( $_GET[ Access::QUERY_VAR ] ) ) : '';
		$ids = array();
		foreach ( explode( ',', $raw ) as $part ) {
			$id = absint( trim( $part ) );
			if ( $id > 0 && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		return array_slice( $ids, 0, self::MAX_ORDERS );
	}

	/**
	 * Serves the page on template_redirect when requested.
	 *
	 * @return void
	 */
	public function maybe_serve(): void {
		$ids = self::requested_ids();
		if ( array() === $ids ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce is verified here.
		$nonce    = isset( $_GET['_wpnonce'] ) && is_string( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		$nonce_ok = '' !== $nonce && false !== wp_verify_nonce( $nonce, Access::NONCE );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The order key is the guest's credential, compared with hash_equals().
		$key     = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		$user_id = get_current_user_id();
		if ( count( $ids ) > 1 && ! ( $nonce_ok && current_user_can( Access::MANAGE ) ) ) {
			$ids = array_slice( $ids, 0, 1 );
		}
		$orders = array();
		foreach ( $ids as $id ) {
			$order = wc_get_order( $id );
			if ( ! $order instanceof \WC_Order || 'shop_order' !== $order->get_type() ) {
				$this->refuse( 404, __( 'This order does not exist.', 'optikit' ) );
				return;
			}
			if ( ! Access::can_view( $order, $user_id, $key, $nonce_ok ) ) {
				if ( 0 === $user_id && (int) $order->get_customer_id() > 0 ) {
					// The customer's own order: sign in first, then come back.
					wp_safe_redirect( wp_login_url( Access::customer_url( $order ) ) );
					exit;
				}
				$this->refuse( 403, __( 'Sorry, you are not allowed to view this invoice.', 'optikit' ) );
				return;
			}
			$orders[] = $order;
		}
		$this->render( $orders );
	}

	/**
	 * Ends the request with a message.
	 *
	 * @param int    $status  HTTP status.
	 * @param string $message Message.
	 * @return void
	 */
	private function refuse( int $status, string $message ): void {
		nocache_headers();
		wp_die( esc_html( $message ), esc_html__( 'Invoice', 'optikit' ), array( 'response' => (int) $status ) );
	}

	/**
	 * Builds the documents (in the site language) and prints the page.
	 *
	 * @param array<int, \WC_Order> $orders Orders the user may see.
	 * @return void
	 */
	public function render( array $orders ): void {
		$switched = function_exists( 'wc_switch_to_site_locale' );
		if ( $switched ) {
			wc_switch_to_site_locale();
		}
		$html = $this->html( $orders );
		if ( $switched && function_exists( 'wc_restore_locale' ) ) {
			wc_restore_locale();
		}
		if ( null === $html ) {
			$this->refuse( 404, __( 'There is no invoice for this order yet. An invoice is issued once the order is paid.', 'optikit' ) );
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The page-cache plugins' shared constant.
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'Content-Type: text/html; charset=utf-8' );
			header( 'X-Robots-Tag: noindex, nofollow' );
			header( 'Referrer-Policy: same-origin' );
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by the template, which escapes every value.
		echo $html;
		exit;
	}

	/**
	 * The page HTML, or null when an order has no invoice and cannot get one.
	 *
	 * @param array<int, \WC_Order> $orders Orders.
	 * @return string|null
	 */
	public function html( array $orders ): ?string {
		$layout  = Document::site_layout();
		$builder = new Document( $this->settings, $layout );
		$docs    = array();
		foreach ( $orders as $order ) {
			$invoice = Numbering::find( (int) $order->get_id() );
			if ( null === $invoice && $order->is_paid() ) {
				call_user_func( $this->assign, $order );
				$invoice = Numbering::find( (int) $order->get_id() );
			}
			if ( null === $invoice ) {
				if ( 1 === count( $orders ) ) {
					return null;
				}
				continue;
			}
			$docs[] = $builder->build( $order, $invoice );
		}
		if ( array() === $docs ) {
			return null;
		}
		$paper = isset( $this->settings['paper'] ) && isset( self::PAPER[ $this->settings['paper'] ] ) ? (string) $this->settings['paper'] : 'a4';
		$this->register_assets( $layout, $paper );
		$title = 1 === count( $docs ) ? sprintf(
			/* translators: %s: invoice number. */
			__( 'Invoice %s', 'optikit' ),
			$docs[0]['number']
		) : __( 'Invoices', 'optikit' );
		$optikit_docs = $docs;
		$optikit_page = array(
			'lang'  => str_replace( '_', '-', (string) get_locale() ),
			'dir'   => is_rtl() ? 'rtl' : 'ltr',
			'title' => wp_strip_all_tags( $title ),
			'paper' => $paper,
			'print' => __( 'Print / Save as PDF', 'optikit' ),
		);
		ob_start();
		include $this->dir . 'views/invoice.php';
		return (string) ob_get_clean();
	}

	/**
	 * Registers the page's stylesheet (with the paper size and the font) and script.
	 *
	 * @param string $layout Layout.
	 * @param string $paper  Paper key.
	 * @return void
	 */
	private function register_assets( string $layout, string $paper ): void {
		$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		$css = 'assets/invoice' . $min . '.css';
		$js  = 'assets/invoice' . $min . '.js';
		if ( ! is_readable( $this->dir . $css ) ) {
			$css = 'assets/invoice.css';
		}
		if ( ! is_readable( $this->dir . $js ) ) {
			$js = 'assets/invoice.js';
		}
		wp_register_style( 'optikit-invoices-print', plugins_url( $css, $this->dir . 'module.php' ), array(), OPTIKIT_VERSION );
		list( $size, $width, $margin ) = self::PAPER[ $paper ];
		$inline                        = '@page{size:' . $size . ';margin:' . $margin . '}body.okinv-page{--okinv-width:' . $width . '}' . $this->font_css( $layout );
		wp_add_inline_style( 'optikit-invoices-print', $inline );
		$script = plugins_url( $js, $this->dir . 'module.php' );
		if ( '' !== $script ) {
			wp_register_script( 'optikit-invoices-print', $script, array(), OPTIKIT_VERSION, true );
		}
	}

	/**
	 * Font CSS of the page.
	 *
	 * The @font-face rules and the font variable: the font chosen in the Arabic
	 * fonts module (Iran layout) or the Latin fonts module (Standard layout)
	 * when that module is on and the font is on the site; the bundled
	 * Vazirmatn for the Iran layout otherwise; system fonts for the rest.
	 *
	 * @param string $layout Layout.
	 * @return string
	 */
	private function font_css( string $layout ): string {
		$iran = Document::IRAN === $layout;
		$slug = self::module_font( $iran ? 'fonts-arabic' : 'fonts' );
		if ( '' === $slug && $iran ) {
			$slug = Files::bundled_for( 'arabic' );
		}
		$faces = '' === $slug ? array() : Files::faces( $slug );
		if ( array() === $faces ) {
			return $iran ? 'body.okinv-page{--okinv-font:Tahoma,"Segoe UI",system-ui,sans-serif}' : '';
		}
		$css = '';
		foreach ( $faces as $face ) {
			$url  = str_replace( array( '"', "'", '(', ')', '\\', ' ' ), array( '%22', '%27', '%28', '%29', '%5C', '%20' ), esc_url_raw( $face['url'] ) );
			$css .= "@font-face{font-family:'" . $face['family'] . "';font-style:normal;font-weight:" . preg_replace( '/[^0-9 ]/', '', $face['weight'] ) . ';font-display:swap;src:url(' . $url . ") format('woff2')" . ( '' !== $face['range'] ? ';unicode-range:' . preg_replace( '/[^0-9A-Fa-fUu+,\- ?]/', '', $face['range'] ) : '' ) . '}';
		}
		$family = (string) preg_replace( '/[^A-Za-z0-9 _-]/', '', $faces[0]['family'] );
		return $css . "body.okinv-page{--okinv-font:'" . $family . "'," . ( $iran ? 'Tahoma,' : '' ) . 'system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}';
	}

	/**
	 * The font chosen in a fonts module when it is on ('' otherwise).
	 *
	 * @param string $module Module id.
	 * @return string
	 */
	private static function module_font( string $module ): string {
		if ( ! function_exists( 'optikit' ) || ! optikit()->settings()->is_enabled( $module ) ) {
			return '';
		}
		$meta = optikit()->registry()->get( $module );
		if ( null === $meta ) {
			return '';
		}
		$values = optikit()->settings()->module_settings( $module, (array) $meta['settings'] );
		$slug   = isset( $values['font'] ) && is_string( $values['font'] ) ? $values['font'] : '';
		return '' !== $slug && Files::is_available( $slug ) ? $slug : '';
	}
}
