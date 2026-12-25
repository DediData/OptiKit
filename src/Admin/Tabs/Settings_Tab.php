<?php
/**
 * Settings tab: one form per module that has settings.
 *
 * @package Optikit
 */

namespace Optikit\Admin\Tabs;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data for assets/admin/js/tabs/settings.js.
 */
final class Settings_Tab extends Tab {

	/**
	 * Tab id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'settings';
	}

	/**
	 * Tab label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Settings', 'optikit' );
	}

	/**
	 * Tab data: enabled modules first, then the others.
	 *
	 * @return array<string, mixed>
	 */
	public function data(): array {
		$this->registry->load_catalogue();
		$modules = array();
		foreach ( $this->registry->all() as $id => $meta ) {
			$schema = (array) $meta['settings'];
			if ( array() === $schema ) {
				continue;
			}
			$id     = (string) $id;
			$labels = Module::labels( $meta );
			$values = $this->settings->module_settings( $id, $schema );
			$fields = array();
			foreach ( $schema as $key => $field ) {
				$fields[] = self::field( (string) $key, (array) $field, $values[ $key ], $labels );
			}
			$modules[] = array(
				'id'      => $id,
				'name'    => $labels['name'],
				'tier'    => (string) $meta['tier'],
				'enabled' => $this->settings->is_enabled( $id ),
				'fields'  => $fields,
			);
		}
		usort(
			$modules,
			static function ( array $a, array $b ): int {
				return (int) $b['enabled'] - (int) $a['enabled'];
			}
		);
		return array(
			'modules' => $modules,
			'i18n'    => array(
				'intro'   => __( 'Settings of each module. A module keeps its settings while it is off.', 'optikit' ),
				'empty'   => __( 'No module has settings yet.', 'optikit' ),
				'save'    => __( 'Save settings', 'optikit' ),
				'on'      => __( 'On', 'optikit' ),
				'off'     => __( 'Off', 'optikit' ),
				'pro'     => __( 'Pro', 'optikit' ),
				'invalid' => __( 'Please check the highlighted field.', 'optikit' ),
			),
		);
	}

	/**
	 * One field description for the client.
	 *
	 * @param string               $key    Setting key.
	 * @param array<string, mixed> $field  Schema field.
	 * @param mixed                $value  Current value.
	 * @param array<string, mixed> $labels Module labels.
	 * @return array<string, mixed>
	 */
	private static function field( string $key, array $field, $value, array $labels ): array {
		$type   = isset( $field['type'] ) ? (string) $field['type'] : 'string';
		$format = isset( $field['format'] ) && in_array( $field['format'], array( 'email', 'url' ), true ) ? (string) $field['format'] : '';
		$out    = array(
			'key'   => $key,
			'label' => isset( $labels['settings'][ $key ] ) ? (string) $labels['settings'][ $key ] : $key,
			'type'  => in_array( $type, array( 'bool', 'int', 'enum' ), true ) ? $type : 'string',
			'value' => $value,
		);
		if ( 'enum' === $out['type'] ) {
			$out['choices'] = array();
			foreach ( (array) $field['choices'] as $choice ) {
				$choice           = (string) $choice;
				$out['choices'][] = array(
					'value' => $choice,
					'label' => isset( $labels['choices'][ $key ][ $choice ] ) ? (string) $labels['choices'][ $key ][ $choice ] : $choice,
				);
			}
		}
		if ( 'int' === $out['type'] ) {
			$out['min'] = isset( $field['min'] ) ? (int) $field['min'] : null;
			$out['max'] = isset( $field['max'] ) ? (int) $field['max'] : null;
			$out['dir'] = 'ltr';
		}
		if ( 'string' === $out['type'] ) {
			$out['format']    = $format;
			$out['maxLength'] = isset( $field['max_length'] ) ? (int) $field['max_length'] : 200;
			// Latin values (email, URL, codes, patterns) are always left-to-right, also in RTL admin.
			$out['dir'] = '' !== $format || ( isset( $field['dir'] ) && 'ltr' === $field['dir'] ) ? 'ltr' : 'auto';
		}
		return $out;
	}
}
