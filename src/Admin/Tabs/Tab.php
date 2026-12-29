<?php
/**
 * Base class of an OptiKit screen tab (ADR-0007).
 *
 * @package Optikit
 */

namespace Optikit\Admin\Tabs;

use Optikit\Core\Languages;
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
	 * Pro catalogue entries (ADR-0022).
	 *
	 * @return array<int, array{id: string, label: string, count: int, groups: array<int, array{id: string, label: string, language: string, sublabel: string, modules: array<int, array<string, mixed>>}>}>
	 */
	protected function grouped_modules(): array {
		$this->registry->load_catalogue();
		$items = array();
		foreach ( $this->registry->all() as $id => $meta ) {
			if ( ! $this->registry->available( $meta ) ) {
				// Language module whose language is not active here: completely hidden (ADR-0021).
				continue;
			}
			$labels   = \Optikit\Core\Module::labels( $meta );
			$enabled  = $this->settings->is_enabled( (string) $id );
			$problems = \Optikit\Core\Dependencies::unmet( $meta, $this->registry, $this->settings, ! $enabled );
			$items[]  = array(
				$meta,
				array(
					'id'           => (string) $id,
					'name'         => $labels['name'],
					'description'  => $labels['description'],
					'tier'         => (string) $meta['tier'],
					'addon'        => 'core' === $meta['source'] ? '' : ( '' !== (string) $meta['addon'] ? (string) $meta['addon'] : __( 'Add-on', 'optikit' ) ),
					'enabled'      => $enabled,
					'locked'       => false,
					'lock'         => '',
					'hasSettings'  => array() !== (array) $meta['settings'],
					// Turning on is refused while these hold; an enabled module with problems does not run (ADR-0019).
					'problems'     => \Optikit\Core\Dependencies::messages( $problems, $this->registry ),
					// Scope badges (ADR-0021, ADR-0044): languages, countries, currencies.
					'languages'    => \Optikit\Core\Scope::labels( $meta ),
					'languageNote' => $this->language_note( $meta ),
					'docsUrl'      => (string) $meta['docs_url'],
				),
			);
		}
		// Not-yet-built modules (ADR-0050): planned free modules (planned-modules.php) and
		// planned Pro catalogue entries (ADR-0048) are "Coming soon" cards, also with
		// OptiKit Pro active. Other locked Pro cards (upgrade offers) only without
		// OptiKit Pro (ADR-0049).
		$pro_active = \Optikit\Core\Plugin::pro_active();
		$pending    = $this->registry->planned_modules();
		foreach ( $this->registry->locked_pro_modules() as $id => $meta ) {
			if ( 'planned' === $meta['lock'] || ! $pro_active ) {
				$pending[ $id ] = $meta;
			}
		}
		foreach ( $pending as $id => $meta ) {
			if ( ! $this->registry->available( $meta ) ) {
				continue;
			}
			$labels  = \Optikit\Core\Module::labels( $meta );
			$items[] = array(
				$meta,
				array(
					'id'           => (string) $id,
					'name'         => $labels['name'],
					'description'  => $labels['description'],
					'tier'         => (string) $meta['tier'],
					'addon'        => '',
					'enabled'      => false,
					// Cannot be turned on here.
					'locked'       => true,
					// Why: planned (not built yet: "Coming soon"), addon or pro (ADR-0048, ADR-0050).
					'lock'         => (string) $meta['lock'],
					'hasSettings'  => false,
					'problems'     => array(),
					'languages'    => \Optikit\Core\Scope::labels( $meta ),
					'languageNote' => '',
					'docsUrl'      => \Optikit\Core\Registry::docs_url( $meta ),
				),
			);
		}
		return $this->group_entries( $items );
	}

	/**
	 * Groups tab entries by category, then by sub-group (ADR-0022).
	 *
	 * Categories come in the order of categories(); unknown ones follow,
	 * before Language & Localization, which is always last (ADR-0028);
	 * empty ones are left out. Inside a category, entries without a sub-group
	 * come first. In the `localization` category an entry for exactly one
	 * language is grouped under that language ("فارسی / Persian"), and under
	 * "language: sub-group" when it also has a `subgroup`; elsewhere only
	 * `subgroup` makes groups.
	 *
	 * @param array<int, array{0: array<string, mixed>, 1: array<string, mixed>}> $items Metadata and entry pairs, in display order.
	 * @return array<int, array{id: string, label: string, count: int, groups: array<int, array{id: string, label: string, language: string, sublabel: string, modules: array<int, array<string, mixed>>}>}>
	 */
	protected function group_entries( array $items ): array {
		$categories = self::categories();
		$subgroups  = self::subgroups();
		$sub_order  = array_flip( array_keys( $subgroups ) );
		$buckets    = array();
		foreach ( $items as $item ) {
			list( $meta, $entry ) = $item;
			$category             = \Optikit\Core\Registry::category_id( $meta );
			$subgroup             = isset( $meta['subgroup'] ) && is_string( $meta['subgroup'] ) ? sanitize_key( $meta['subgroup'] ) : '';
			$language             = '';
			if ( 'localization' === $category ) {
				$bases = array();
				foreach ( Languages::normalize( isset( $meta['languages'] ) ? $meta['languages'] : array() ) as $code ) {
					$bases[ (string) strtok( $code, '_' ) ] = true;
				}
				$bases    = array_keys( $bases );
				$language = 1 === count( $bases ) ? (string) $bases[0] : '';
			}
			$key = $language . '|' . $subgroup;
			if ( ! isset( $buckets[ $category ][ $key ] ) ) {
				$language_label = '' === $language ? '' : Languages::label( $language );
				$sub_label      = '';
				if ( '' !== $subgroup ) {
					$sub_label = isset( $subgroups[ $subgroup ] ) ? $subgroups[ $subgroup ] : ucfirst( str_replace( '-', ' ', $subgroup ) );
				}
				$buckets[ $category ][ $key ] = array(
					'id'       => trim( $language . '-' . $subgroup, '-' ),
					'label'    => implode( ': ', array_filter( array( $language_label, $sub_label ) ) ),
					'language' => $language_label,
					'sublabel' => $sub_label,
					'order'    => '' === $subgroup ? -1 : ( isset( $sub_order[ $subgroup ] ) ? (int) $sub_order[ $subgroup ] : PHP_INT_MAX ),
					'modules'  => array(),
				);
			}
			$buckets[ $category ][ $key ]['modules'][] = $entry;
		}
		$order = array_keys( $categories );
		// Unknown (add-on) categories go before Language & Localization, which stays last (ADR-0028).
		$last = array_search( 'localization', $order, true );
		$last = false === $last ? array() : array_splice( $order, (int) $last, 1 );
		foreach ( array_keys( $buckets ) as $category ) {
			if ( ! in_array( $category, $order, true ) && ! in_array( $category, $last, true ) ) {
				$order[] = $category;
			}
		}
		$order = array_merge( $order, $last );
		$out   = array();
		foreach ( $order as $category ) {
			if ( empty( $buckets[ $category ] ) ) {
				continue;
			}
			$groups = array_values( $buckets[ $category ] );
			usort(
				$groups,
				static function ( array $a, array $b ): int {
					// General entries first, then by language, then by sub-group order.
					return array( '' !== $a['label'], $a['language'], $a['order'], $a['label'] ) <=> array( '' !== $b['label'], $b['language'], $b['order'], $b['label'] );
				}
			);
			$count = 0;
			foreach ( $groups as $i => $group ) {
				$count       += count( $group['modules'] );
				$groups[ $i ] = array(
					'id'       => $group['id'],
					// Combined text ("فارسی / Persian: Dates"); the screen shows language (as a badge) and sub-group separately.
					'label'    => $group['label'],
					'language' => $group['language'],
					'sublabel' => $group['sublabel'],
					'modules'  => $group['modules'],
				);
			}
			$out[] = array(
				'id'     => (string) $category,
				'label'  => isset( $categories[ $category ] ) ? (string) $categories[ $category ] : ucfirst( str_replace( '-', ' ', (string) $category ) ),
				'count'  => $count,
				'groups' => $groups,
			);
		}
		return $out;
	}

	/**
	 * A note for a shown scoped module or Feature whose scope does not match
	 * the site: it is available through the user's admin language or the
	 * "Show all items" option, and boots accordingly (ADR-0021, ADR-0044).
	 *
	 * @param array<string, mixed> $meta Module or Feature metadata.
	 * @return string
	 */
	protected function language_note( array $meta ): string {
		if ( ! \Optikit\Core\Scope::is_scoped( $meta ) || \Optikit\Core\Scope::site_matches( $meta ) ) {
			return '';
		}
		if ( (bool) $this->settings->general( 'show_all' ) ) {
			return __( 'Not meant for this site\'s language, country or currency; shown because "Show all items" is on.', 'optikit' );
		}
		return __( 'The site language is different; this module runs only on admin screens of users whose admin language matches.', 'optikit' );
	}

	/**
	 * Category labels, in display order. Filterable for add-ons.
	 *
	 * @return array<string, string>
	 */
	public static function categories(): array {
		$categories = array(
			// Order by importance and usage (R73, ADR-0028); Language & Localization is always last.
			'performance'  => __( 'Performance', 'optikit' ),
			'security'     => __( 'Security', 'optikit' ),
			'cleanup'      => __( 'Cleanup', 'optikit' ),
			'editor'       => __( 'Editor', 'optikit' ),
			'appearance'   => __( 'Fonts & Appearance', 'optikit' ),
			'woocommerce'  => __( 'WooCommerce', 'optikit' ),
			'developer'    => __( 'Developer', 'optikit' ),
			'utilities'    => __( 'Utilities', 'optikit' ),
			'localization' => __( 'Language & Localization', 'optikit' ),
		);
		/**
		 * Filters the module categories shown on the OptiKit screen (ADR-0022).
		 *
		 * @param array<string, string> $categories Category id => label, in display order.
		 */
		return array_map( 'strval', (array) apply_filters( 'optikit_categories', $categories ) );
	}

	/**
	 * Sub-group labels, in display order (metadata `subgroup`, ADR-0022).
	 * Filterable for add-ons.
	 *
	 * @return array<string, string>
	 */
	public static function subgroups(): array {
		$subgroups = array(
			'dates'   => __( 'Dates', 'optikit' ),
			'digits'  => __( 'Digits', 'optikit' ),
			'letters' => __( 'Letters', 'optikit' ),
			'editor'  => __( 'Editor', 'optikit' ),
			'fonts'   => __( 'Fonts', 'optikit' ),
			'forms'   => __( 'Forms', 'optikit' ),
			'store'   => __( 'Store', 'optikit' ),
		);
		/**
		 * Filters the module sub-groups shown inside a category (ADR-0022).
		 *
		 * @param array<string, string> $subgroups Sub-group id => label, in display order.
		 */
		return array_map( 'strval', (array) apply_filters( 'optikit_subgroups', $subgroups ) );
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
