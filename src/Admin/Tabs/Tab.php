<?php
/**
 * Base class of an OptiKit screen tab (ADR-0007).
 *
 * @package Optikit
 */

namespace Optikit\Admin\Tabs;

use Optikit\Core\Registry;
use Optikit\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A tab returns plain structured data; its script (assets/admin/js/tabs/<id>.js)
 * builds the DOM from it with safe APIs only. No markup crosses the wire.
 */
abstract class Tab {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	protected $settings;

	/**
	 * Module registry.
	 *
	 * @var Registry
	 */
	protected $registry;

	/**
	 * Creates the tab.
	 *
	 * @param Settings $settings Settings service.
	 * @param Registry $registry Module registry.
	 */
	public function __construct( Settings $settings, Registry $registry ) {
		$this->settings = $settings;
		$this->registry = $registry;
	}

	/**
	 * Tab id (also the script file name and the `tab` URL value).
	 *
	 * @return string
	 */
	abstract public function id(): string;

	/**
	 * Translated tab label.
	 *
	 * @return string
	 */
	abstract public function label(): string;

	/**
	 * The tab's data, sent as JSON. Plain text only, never markup.
	 *
	 * @return array<string, mixed>
	 */
	abstract public function data(): array;

	/**
	 * Module entries grouped by category, in category order, including locked
	 * Pro catalogue entries.
	 *
	 * @return array<int, array{id: string, label: string, modules: array<int, array<string, mixed>>}>
	 */
	protected function grouped_modules(): array {
		$this->registry->load_catalogue();
		$groups = array();
		foreach ( $this->registry->all() as $id => $meta ) {
			$labels                                 = \Optikit\Core\Module::labels( $meta );
			$enabled                                = $this->settings->is_enabled( (string) $id );
			$problems                               = \Optikit\Core\Dependencies::unmet( $meta, $this->registry, $this->settings, ! $enabled );
			$groups[ (string) $meta['category'] ][] = array(
				'id'          => (string) $id,
				'name'        => $labels['name'],
				'description' => $labels['description'],
				'tier'        => (string) $meta['tier'],
				'addon'       => 'core' === $meta['source'] ? '' : ( '' !== (string) $meta['addon'] ? (string) $meta['addon'] : __( 'Add-on', 'optikit' ) ),
				'enabled'     => $enabled,
				'locked'      => false,
				'hasSettings' => array() !== (array) $meta['settings'],
				// Turning on is refused while these hold; an enabled module with problems does not run (ADR-0019).
				'problems'    => \Optikit\Core\Dependencies::messages( $problems, $this->registry ),
			);
		}
		foreach ( $this->registry->locked_pro_modules() as $id => $meta ) {
			$category              = isset( $meta['category'] ) ? sanitize_key( (string) $meta['category'] ) : 'utilities';
			$labels                = \Optikit\Core\Module::labels( $meta );
			$groups[ $category ][] = array(
				'id'          => (string) $id,
				'name'        => $labels['name'],
				'description' => $labels['description'],
				'tier'        => 'pro',
				'addon'       => '',
				'enabled'     => false,
				'locked'      => true,
				'hasSettings' => false,
				'problems'    => array(),
			);
		}
		$out = array();
		foreach ( self::categories() as $category => $label ) {
			if ( empty( $groups[ $category ] ) ) {
				continue;
			}
			$out[] = array(
				'id'      => (string) $category,
				'label'   => (string) $label,
				'modules' => $groups[ $category ],
			);
			unset( $groups[ $category ] );
		}
		foreach ( $groups as $category => $modules ) {
			$out[] = array(
				'id'      => (string) $category,
				'label'   => ucfirst( (string) $category ),
				'modules' => $modules,
			);
		}
		return $out;
	}

	/**
	 * Category labels, in display order. Filterable for add-ons.
	 *
	 * @return array<string, string>
	 */
	public static function categories(): array {
		$categories = array(
			'performance'  => __( 'Performance', 'optikit' ),
			'security'     => __( 'Security', 'optikit' ),
			'localization' => __( 'Persian & localization', 'optikit' ),
			'utilities'    => __( 'Utilities', 'optikit' ),
		);
		/**
		 * Filters the module categories shown on the OptiKit screen.
		 *
		 * @param array<string, string> $categories Category id => label.
		 */
		return array_map( 'strval', (array) apply_filters( 'optikit_categories', $categories ) );
	}

	/**
	 * URL of the OptiKit Pro page.
	 *
	 * @return string
	 */
	public static function pro_url(): string {
		/**
		 * Filters the "Get OptiKit Pro" link.
		 *
		 * @param string $url Link.
		 */
		return esc_url_raw( (string) apply_filters( 'optikit_pro_url', 'https://dedidata.com/' ) );
	}
}
