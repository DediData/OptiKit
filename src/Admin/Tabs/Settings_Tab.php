<?php
/**
 * Settings tab: one form per module that has settings.
 *
 * @package Optikit
 */

namespace Optikit\Admin\Tabs;

use Optikit\Core\Fields;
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
	 * Modules with settings: fields grouped in sections, values, labels (ADR-0018).
	 *
	 * @return array<string, mixed>
	 */
	public function data(): array {
		$this->registry->load_catalogue();
		$modules = array();
		foreach ( $this->registry->all() as $id => $meta ) {
			$schema = (array) $meta['settings'];
			if ( array() === $schema || ! $this->registry->available( $meta ) ) {
				// No settings, or a language module hidden on this site (ADR-0021).
				continue;
			}
			$id       = (string) $id;
			$labels   = Module::labels( $meta );
			$values   = $this->settings->module_settings( $id, $schema );
			$sections = array();
			$show_all = true === $this->settings->general( 'show_all' );
			foreach ( $schema as $key => $field ) {
				if ( ! self::field_available( (array) $field, $show_all ) ) {
					// A field for other site languages (R131, ADR-0057): hidden, its value is kept.
					continue;
				}
				$section = isset( $field['section'] ) ? (string) $field['section'] : '';
				if ( ! isset( $sections[ $section ] ) ) {
					$sections[ $section ] = array(
						'id'     => $section,
						'title'  => '' === $section ? '' : ( isset( $labels['sections'][ $section ] ) ? $labels['sections'][ $section ] : $section ),
						'fields' => array(),
					);
				}
				$sections[ $section ]['fields'][] = self::field( (string) $key, (array) $field, $values[ $key ], $labels );
			}
			$modules[] = array(
				$meta,
				array(
					'id'        => $id,
					'name'      => $labels['name'],
					'tier'      => (string) $meta['tier'],
					'addon'     => 'core' === $meta['source'] ? '' : (string) $meta['addon'],
					'languages' => \Optikit\Core\Scope::labels( $meta ),
					'enabled'   => $this->settings->is_enabled( $id ),
					'sections'  => array_values( $sections ),
				),
			);
		}
		// Enabled modules first inside each group; ties keep catalogue order (usort is not stable before PHP 8).
		$order = array_flip( array_keys( $modules ) );
		uksort(
			$modules,
			static function ( $a, $b ) use ( $modules, $order ): int {
				return array( (int) $modules[ $b ][1]['enabled'], $order[ $a ] ) <=> array( (int) $modules[ $a ][1]['enabled'], $order[ $b ] );
			}
		);
		$modules = array_values( $modules );
		return array(
			// Same category grouping as the Modules tab (ADR-0022).
			'categories' => $this->group_entries( $modules ),
			'i18n'       => array(
				'intro'   => __( 'Settings of each module. A module keeps its settings while it is off.', 'optikit' ),
				'empty'   => __( 'No module has settings yet.', 'optikit' ),
				'save'    => __( 'Save settings', 'optikit' ),
				'on'      => __( 'On', 'optikit' ),
				'off'     => __( 'Off', 'optikit' ),
				'pro'     => __( 'Pro', 'optikit' ),
				'invalid' => __( 'Please check the highlighted field.', 'optikit' ),
				'addItem' => __( 'Add item', 'optikit' ),
				/* translators: %s: item number in a list of settings. */
				'item'    => __( 'Item %s', 'optikit' ),
				'remove'  => __( 'Remove', 'optikit' ),
				'maxRows' => __( 'The list is full.', 'optikit' ),
				'search'  => __( 'Search settings', 'optikit' ),
				'noMatch' => __( 'No module matches your search.', 'optikit' ),
				'nav'     => __( 'Categories', 'optikit' ),
			),
		);
	}

	/**
	 * Whether a field is shown on this site: a field that declares
	 * `languages` only when the site language is one of them, or with
	 * "Show all items" (R131, ADR-0057).
	 *
	 * @param array<string, mixed> $field    Schema field.
	 * @param bool                 $show_all The "Show all items" option.
	 * @return bool
	 */
	public static function field_available( array $field, bool $show_all ): bool {
		$codes = isset( $field['languages'] ) ? \Optikit\Core\Languages::normalize( $field['languages'] ) : array();
		return \Optikit\Core\Languages::available( $codes, $show_all, false );
	}

	/**
	 * Plain description of one field for the tab script.
	 *
	 * @param string                                                                                                                                                                                                                      $key    Field key (or `list.sub` for a row field).
	 * @param array<string, mixed>                                                                                                                                                                                                        $field  Schema field.
	 * @param mixed                                                                                                                                                                                                                       $value  Current value.
	 * @param array{name: string, description: string, settings: array<string, string>, choices: array<string, array<string, string>>, help: array<string, string>, placeholders: array<string, string>, sections: array<string, string>} $labels Module labels.
	 * @return array<string, mixed>
	 */
	private static function field( string $key, array $field, $value, array $labels ): array {
		$type = isset( $field['type'] ) && in_array( $field['type'], Fields::TYPES, true ) ? (string) $field['type'] : 'string';
		if ( 'select' === $type ) {
			$type = 'enum';
		}
		$name = false === strpos( $key, '.' ) ? $key : substr( $key, (int) strrpos( $key, '.' ) + 1 );
		$out  = array(
			'key'         => $name,
			'label'       => isset( $labels['settings'][ $key ] ) ? $labels['settings'][ $key ] : $name,
			'type'        => $type,
			'value'       => $value,
			'help'        => isset( $labels['help'][ $key ] ) ? $labels['help'][ $key ] : '',
			'placeholder' => isset( $labels['placeholders'][ $key ] ) ? $labels['placeholders'][ $key ] : '',
			'showIf'      => isset( $field['show_if'] ) && array() !== $field['show_if'] ? (object) $field['show_if'] : null,
			'validated'   => isset( $field['validate'] ),
		);
		if ( 'string' === $type && isset( $field['format'] ) && in_array( $field['format'], array( 'email', 'url' ), true ) ) {
			// 1.2 schemas: a string with a format is the same as the email/url types.
			$out['type'] = (string) $field['format'];
		}
		switch ( $out['type'] ) {
			case 'enum':
			case 'multiselect':
				$out['choices'] = array();
				foreach ( Fields::choices( $field ) as $choice ) {
					$out['choices'][] = array(
						'value' => $choice,
						'label' => isset( $labels['choices'][ $key ][ $choice ] ) ? (string) $labels['choices'][ $key ][ $choice ] : $choice,
					);
				}
				break;
			case 'int':
				$out['min'] = isset( $field['min'] ) ? (int) $field['min'] : null;
				$out['max'] = isset( $field['max'] ) ? (int) $field['max'] : null;
				$out['dir'] = 'ltr';
				break;
			case 'url':
			case 'email':
			case 'color':
				// Latin values are always left-to-right, also in an RTL admin.
				$out['dir'] = 'ltr';
				break;
			case 'textarea':
				$out['maxLength'] = isset( $field['max_length'] ) ? (int) $field['max_length'] : 2000;
				$out['rows']      = isset( $field['rows'] ) ? max( 2, min( 20, (int) $field['rows'] ) ) : 4;
				$out['dir']       = isset( $field['dir'] ) && 'ltr' === $field['dir'] ? 'ltr' : 'auto';
				break;
			case 'list':
				$out['maxItems'] = isset( $field['max_items'] ) ? (int) $field['max_items'] : Fields::MAX_ITEMS;
				$out['fields']   = array();
				foreach ( (array) $field['fields'] as $sub_key => $sub ) {
					$out['fields'][] = self::field( $key . '.' . $sub_key, (array) $sub, Fields::default_value( (array) $sub ), $labels );
				}
				break;
			case 'string':
				$out['maxLength'] = isset( $field['max_length'] ) ? (int) $field['max_length'] : 200;
				$out['dir']       = isset( $field['dir'] ) && 'ltr' === $field['dir'] ? 'ltr' : 'auto';
				break;
		}
		return $out;
	}
}
