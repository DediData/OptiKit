<?php
/**
 * OptiKit screen, Features tab (ADR-0033 §4, ADR-0040).
 *
 * @package Optikit
 */

namespace Optikit\Admin\Tabs;

use Optikit\Core\Feature_Registry;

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
	 * Tab data.
	 *
	 * @return array<string, mixed>
	 */
	public function data(): array {
		$registry = optikit()->features();
		$features = array();
		foreach ( $registry->all() as $id => $meta ) {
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
				'empty'       => __( 'No features yet.', 'optikit' ),
			),
		);
	}
}
