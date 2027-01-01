<?php
/**
 * About tab: versions, help and links.
 *
 * @package Optikit
 */

namespace Optikit\Admin\Tabs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data for assets/admin/js/tabs/about.js.
 */
final class About_Tab extends Tab {

	/**
	 * Tab id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'about';
	}

	/**
	 * Tab label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'About & Help', 'optikit' );
	}

	/**
	 * Tab data.
	 *
	 * @return array<string, mixed>
	 */
	public function data(): array {
		$versions = array(
			array(
				'name'    => __( 'OptiKit', 'optikit' ),
				'version' => OPTIKIT_VERSION,
			),
		);
		if ( defined( 'OPTIKIT_PRO_VERSION' ) ) {
			$versions[] = array(
				'name'    => __( 'OptiKit Pro', 'optikit' ),
				'version' => (string) constant( 'OPTIKIT_PRO_VERSION' ),
			);
		}
		$versions[] = array(
			'name'    => __( 'WordPress', 'optikit' ),
			'version' => (string) get_bloginfo( 'version' ),
		);
		$versions[] = array(
			'name'    => __( 'PHP', 'optikit' ),
			'version' => PHP_VERSION,
		);
		return array(
			'versions' => $versions,
			'help'     => array(
				__( 'Each tool is a module. Turn a module on in the Modules tab; a module that is off loads no code.', 'optikit' ),
				__( 'A module that is on and has options shows a Settings button on its card; its form opens below the card and saves with its own button.', 'optikit' ),
				__( 'If a module causes an error, OptiKit turns it off and shows a notice. Your site keeps working.', 'optikit' ),
				__( 'Every tab has its own address, so you can bookmark it or open it in a new browser tab.', 'optikit' ),
			),
			'links'    => array(
				array(
					'label' => __( 'Plugin page on WordPress.org', 'optikit' ),
					'url'   => 'https://wordpress.org/plugins/optikit/',
				),
				array(
					'label' => __( 'Support forum', 'optikit' ),
					'url'   => 'https://wordpress.org/support/plugin/optikit/',
				),
				array(
					'label' => __( 'Source code on GitHub', 'optikit' ),
					'url'   => 'https://github.com/DediData/OptiKit',
				),
			),
			'i18n'     => array(
				'versions'  => __( 'Versions', 'optikit' ),
				'component' => __( 'Component', 'optikit' ),
				'version'   => __( 'Version', 'optikit' ),
				'help'      => __( 'How OptiKit works', 'optikit' ),
				'links'     => __( 'Links', 'optikit' ),
				'newTab'    => __( '(opens in a new tab)', 'optikit' ),
			),
		);
	}
}
