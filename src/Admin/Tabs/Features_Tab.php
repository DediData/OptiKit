<?php
/**
 * OptiKit screen, Features tab (ADR-0033 §4, ADR-0040).
 *
 * @package Optikit
 */

namespace Optikit\Admin\Tabs;

use Optikit\Core\Feature_Registry;
use Optikit\Core\Scope;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One card per Feature: name, description, on/off switch, unmet requirements and an "Open" link.
 */
final class Features_Tab extends Tab {

	/**
	 * Tab id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'features';
	}

	/**
	 * Tab label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Features', 'optikit' );
	}

	/**
	 * Whether at least one Feature is available here (ADR-0044).
	 *
	 * @return bool
	 */
	public static function has_any(): bool {
		$registry = optikit()->features();
		foreach ( $registry->all() as $meta ) {
			if ( $registry->available( $meta ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Tab data.
	 *
	 * @return array<string, mixed>
	 */
	public function data(): array {
		$registry = optikit()->features();
		$features = array();
		foreach ( $registry->all() as $id => $meta ) {
			if ( ! $registry->available( $meta ) ) {
				// Not for this site's language, country or currency, or nothing uses it: hidden (ADR-0044).
				continue;
			}
			$labels     = Feature_Registry::labels( $meta );
			$features[] = array(
				'id'          => $id,
				'name'        => $labels['name'],
				'description' => $labels['description'],
				'enabled'     => $this->settings->feature_enabled( $id ),
				'problems'    => $registry->problems( $meta ),
				'url'         => Feature_Registry::screen_url( $id ),
				'docsUrl'     => (string) $meta['docs_url'],
				'tier'        => (string) $meta['tier'],
				'badges'      => Scope::labels( $meta ),
				'note'        => $this->feature_note( $registry, $meta ),
			);
		}
		return array(
			'features' => $features,
			'i18n'     => array(
				'intro'       => __( 'Features are bigger tools with their own page in the OptiKit menu. Turn one on, then open it.', 'optikit' ),
				/* translators: %s: feature name. */
				'enable'      => __( 'Turn %s on or off', 'optikit' ),
				'open'        => __( 'Open', 'optikit' ),
				'docs'        => __( 'Documentation', 'optikit' ),
				'newTab'      => __( '(opens in a new tab)', 'optikit' ),
				'enabledNow'  => __( 'On. Its page is in the OptiKit menu.', 'optikit' ),
				'disabledNow' => __( 'Off. Its data is kept.', 'optikit' ),
				'cannotOn'    => __( 'Cannot be turned on:', 'optikit' ),
				'empty'       => __( 'No features for this site yet.', 'optikit' ),
				'scope'       => __( 'Only for these languages, countries or currencies', 'optikit' ),
			),
		);
	}

	/**
	 * A note for a Feature shown only because "Show all items" is on (ADR-0044).
	 *
	 * @param Feature_Registry     $registry Feature registry.
	 * @param array<string, mixed> $meta     Feature metadata.
	 * @return string
	 */
	private function feature_note( Feature_Registry $registry, array $meta ): string {
		if ( ! (bool) $this->settings->general( 'show_all' ) ) {
			return '';
		}
		if ( Scope::is_scoped( $meta ) && ! Scope::site_matches( $meta ) ) {
			return __( 'Not meant for this site\'s language, country or currency; shown because "Show all items" is on.', 'optikit' );
		}
		if ( null !== $meta['consumers'] && array() === $registry->consumers( (string) $meta['id'] ) ) {
			return __( 'Nothing on this site uses it yet (for example WooCommerce is not active); shown because "Show all items" is on.', 'optikit' );
		}
		return '';
	}
}
