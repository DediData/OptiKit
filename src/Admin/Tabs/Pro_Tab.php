<?php
/**
 * Pro tab: OptiKit Pro status and its modules.
 *
 * @package Optikit
 */

namespace Optikit\Admin\Tabs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data for assets/admin/js/tabs/pro.js.
 */
final class Pro_Tab extends Tab {

	/**
	 * Tab id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'pro';
	}

	/**
	 * Tab label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Pro', 'optikit' );
	}

	/**
	 * Tab data.
	 *
	 * @return array<string, mixed>
	 */
	public function data(): array {
		$active  = defined( 'OPTIKIT_PRO_VERSION' );
		$modules = array();
		foreach ( $this->grouped_modules() as $category ) {
			foreach ( $category['groups'] as $group ) {
				foreach ( $group['modules'] as $module ) {
					if ( 'pro' !== $module['tier'] ) {
						continue;
					}
					if ( $module['locked'] ) {
						$status = 'locked';
					} else {
						$status = $module['enabled'] ? 'on' : 'off';
					}
					$modules[] = array(
						'id'          => $module['id'],
						'name'        => $module['name'],
						'description' => $module['description'],
						'category'    => '' === $group['label'] ? $category['label'] : $category['label'] . ' › ' . $group['label'],
						'status'      => $status,
					);
				}
			}
		}
		return array(
			'active'  => $active,
			'version' => $active ? (string) constant( 'OPTIKIT_PRO_VERSION' ) : '',
			'proUrl'  => self::pro_url(),
			'modules' => $modules,
			'i18n'    => array(
				/* translators: %s: OptiKit Pro version. */
				'activeTitle'   => __( 'OptiKit Pro %s is active', 'optikit' ),
				'activeText'    => __( 'Pro modules are listed below and appear on the Modules tab, where you turn them on.', 'optikit' ),
				'inactiveTitle' => __( 'Get more with OptiKit Pro', 'optikit' ),
				'inactiveText'  => __( 'OptiKit Pro is a separate add-on that adds the modules below to this screen.', 'optikit' ),
				'learnMore'     => __( 'Learn about OptiKit Pro', 'optikit' ),
				'newTab'        => __( '(opens in a new tab)', 'optikit' ),
				'module'        => __( 'Module', 'optikit' ),
				'category'      => __( 'Category', 'optikit' ),
				'status'        => __( 'Status', 'optikit' ),
				'on'            => __( 'On', 'optikit' ),
				'off'           => __( 'Off', 'optikit' ),
				'locked'        => __( 'Locked', 'optikit' ),
				'none'          => __( 'No Pro modules yet.', 'optikit' ),
			),
		);
	}
}
