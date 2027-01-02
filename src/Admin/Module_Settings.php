<?php
/**
 * Settings forms of modules, shown inline under each card on the Modules tab
 * (R133, ADR-0058).
 *
 * @package Optikit
 */

namespace Optikit\Admin;

use Optikit\Core\Fields;
use Optikit\Core\Module;
use Optikit\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plain descriptions of a module's settings fields (sections, values, labels;
 * ADR-0018) for assets/admin/js/tabs/modules.js. Saving goes through the
 * existing REST route POST optikit/v1/modules/{id} (capability + wp_rest nonce).
 */
final class Module_Settings {

	/**
	 * Sections of one module's settings form; empty when the module has no
	 * settings or every field is for other site languages.
	 *
	 * @param string               $id       Module id.
	 * @param array<string, mixed> $meta     Module metadata.
	 * @param Settings             $settings Settings service.
	 * @return array<int, array{id: string, title: string, fields: array<int, array<string, mixed>>}>
	 */
	public static function sections( string $id, array $meta, Settings $settings ): array {
		$schema = isset( $meta['settings'] ) ? (array) $meta['settings'] : array();
		if ( array() === $schema ) {
			return array();
		}
		$labels   = Module::labels( $meta );
		$values   = $settings->module_settings( $id, $schema );
		$show_all = true === $settings->general( 'show_all' );
		$sections = array();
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
		return array_values( $sections );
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
	public static function field( string $key, array $field, $value, array $labels ): array {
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
			case 'map':
				// Rows from the field's `keys` callable (post types, roles…), each with a select of the choices (ADR-0061).
				$out['choices'] = array();
				foreach ( Fields::choices( $field ) as $choice ) {
					$out['choices'][] = array(
						'value' => $choice,
						'label' => isset( $labels['choices'][ $key ][ $choice ] ) ? (string) $labels['choices'][ $key ][ $choice ] : $choice,
					);
				}
				$out['rows'] = array();
				foreach ( Fields::map_keys( $field ) as $row_key => $row_label ) {
					$out['rows'][] = array(
						'key'   => $row_key,
						'label' => $row_label,
					);
				}
				$out['value'] = (object) ( is_array( $value ) ? $value : array() );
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
			case 'secret':
				// Never sent to the browser (R144): the form only learns whether a value is saved; empty input keeps it.
				$out['saved']     = is_string( $value ) && '' !== $value;
				$out['value']     = '';
				$out['dir']       = 'ltr';
				$out['maxLength'] = 500;
				break;
			case 'string':
				$out['maxLength'] = isset( $field['max_length'] ) ? (int) $field['max_length'] : 200;
				$out['dir']       = isset( $field['dir'] ) && 'ltr' === $field['dir'] ? 'ltr' : 'auto';
				break;
		}
		return $out;
	}
}
