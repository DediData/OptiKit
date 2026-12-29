<?php
/**
 * One OptiKit payment method in the WooCommerce Cart/Checkout blocks.
 *
 * @package Optikit
 */

namespace Optikit\Payments\WooCommerce;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;
use Optikit\Admin\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The block checkout shows the title and description; the payment itself
 * goes through WC_Gateway::process_payment() (Store API legacy handling).
 */
final class Blocks_Method extends AbstractPaymentMethodType {

	const HANDLE = 'optikit-payments-blocks';

	/**
	 * Names of every registered OptiKit method, passed to the script once.
	 *
	 * @var array<int, string>
	 */
	private static $names = array();

	/**
	 * Title shown at checkout.
	 *
	 * @var string
	 */
	private $title;

	/**
	 * Description shown at checkout.
	 *
	 * @var string
	 */
	private $description;

	/**
	 * Creates the method.
	 *
	 * @param string $name        Method id (optikit_<gateway>).
	 * @param string $title       Title.
	 * @param string $description Description.
	 */
	public function __construct( string $name, string $title, string $description ) {
		$this->name        = $name;
		$this->title       = $title;
		$this->description = $description;
		self::$names[]     = $name;
	}

	/**
	 * Nothing to load: the settings come from the constructor.
	 *
	 * @return void
	 */
	public function initialize() {
	}

	/**
	 * Always active when registered (only enabled, configured gateways are).
	 *
	 * @return bool
	 */
	public function is_active() {
		return true;
	}

	/**
	 * The shared script that registers every OptiKit method.
	 *
	 * @return array<int, string>
	 */
	public function get_payment_method_script_handles() {
		$src = Assets::url( 'features/payments/assets/js/blocks', 'js' );
		if ( '' !== $src && ! wp_script_is( self::HANDLE, 'registered' ) ) {
			wp_register_script( self::HANDLE, $src, array( 'wc-blocks-registry', 'wc-settings', 'wp-element' ), OPTIKIT_VERSION, true );
			wp_add_inline_script( self::HANDLE, 'window.optikitPaymentMethods = ' . wp_json_encode( array_values( array_unique( self::$names ) ) ) . ';', 'before' );
		}
		return array( self::HANDLE );
	}

	/**
	 * Data for the script.
	 *
	 * @return array<string, mixed>
	 */
	public function get_payment_method_data() {
		return array(
			'title'       => $this->title,
			'description' => $this->description,
			'supports'    => array( 'products' ),
		);
	}
}
