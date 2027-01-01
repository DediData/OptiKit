<?php
/**
 * Modules tab: module cards by category with on/off switches and each
 * module's settings in a collapsible panel under its card (R133, ADR-0058).
 *
 * @package Optikit
 */

namespace Optikit\Admin\Tabs;

use Optikit\Admin\Module_Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data for assets/admin/js/tabs/modules.js.
 */
final class Modules_Tab extends Tab {

	/**
	 * Tab id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'modules';
	}

	/**
	 * Tab label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Modules', 'optikit' );
	}

	/**
	 * The module's card extras (metadata `card`, R144): a short plain-text
	 * status line, a plain-text note (highlighted) and links to admin
	 * screens. Anything else is dropped. The callable receives whether the
	 * module is on.
	 *
	 * @param array<string, mixed> $meta    Module metadata.
	 * @param bool                 $enabled Whether the module is on.
	 * @return array{text: string, note: string, links: array<int, array{label: string, url: string}>}|null
	 */
	public static function card( array $meta, bool $enabled = true ): ?array {
		if ( ! isset( $meta['card'] ) || ! is_callable( $meta['card'] ) ) {
			return null;
		}
		$raw   = call_user_func( $meta['card'], $enabled );
		$raw   = is_array( $raw ) ? $raw : array();
		$links = array();
		foreach ( isset( $raw['links'] ) && is_array( $raw['links'] ) ? $raw['links'] : array() as $link ) {
			$url = is_array( $link ) && isset( $link['url'] ) && is_string( $link['url'] ) ? esc_url_raw( $link['url'] ) : '';
			if ( '' === $url || 0 !== strpos( $url, admin_url() ) || ! isset( $link['label'] ) || ! is_scalar( $link['label'] ) ) {
				continue;
			}
			$links[] = array(
				'label' => wp_strip_all_tags( (string) $link['label'] ),
				'url'   => $url,
			);
		}
		$text = isset( $raw['text'] ) && is_scalar( $raw['text'] ) ? wp_strip_all_tags( (string) $raw['text'] ) : '';
		$note = isset( $raw['note'] ) && is_scalar( $raw['note'] ) ? wp_strip_all_tags( (string) $raw['note'] ) : '';
		return '' === $text && '' === $note && array() === $links ? null : array(
			'text'  => $text,
			'note'  => $note,
			'links' => $links,
		);
	}

	/**
	 * Tab data.
	 *
	 * @return array<string, mixed>
	 */
	public function data(): array {
		$categories = $this->grouped_modules();
		foreach ( $categories as $c => $category ) {
			foreach ( $category['groups'] as $g => $group ) {
				foreach ( $group['modules'] as $m => $module ) {
					$meta     = $module['locked'] ? null : $this->registry->get( (string) $module['id'] );
					$sections = null === $meta ? array() : Module_Settings::sections( (string) $module['id'], $meta, $this->settings );
					// The Settings toggle shows while the module is on and has fields for this site (ADR-0058).
					$categories[ $c ]['groups'][ $g ]['modules'][ $m ]['hasSettings'] = array() !== $sections;
					$categories[ $c ]['groups'][ $g ]['modules'][ $m ]['sections']    = $sections;
					$categories[ $c ]['groups'][ $g ]['modules'][ $m ]['card']        = null !== $meta ? self::card( $meta, ! empty( $module['enabled'] ) ) : null;
				}
			}
		}
		return array(
			'categories' => $categories,
			'proUrl'     => self::pro_url(),
			'i18n'       => array(
				'intro'       => __( 'Turn the tools you need on and leave the rest off. Modules that are off load no code.', 'optikit' ),
				'search'      => __( 'Search modules', 'optikit' ),
				'noMatch'     => __( 'No module matches your search.', 'optikit' ),
				/* translators: %s: module name. */
				'enable'      => __( 'Enable %s', 'optikit' ),
				'settings'    => __( 'Settings', 'optikit' ),
				'pro'         => __( 'Pro', 'optikit' ),
				'locked'      => __( 'Available in OptiKit Pro.', 'optikit' ),
				// Badge of a module that is not built yet, free or Pro (ADR-0050).
				'planned'     => __( 'Coming soon', 'optikit' ),
				'plannedHint' => __( 'This module is not available yet.', 'optikit' ),
				'upgrade'     => __( 'Upgrade', 'optikit' ),
				'newTab'      => __( '(opens in a new tab)', 'optikit' ),
				'enabledNow'  => __( 'On', 'optikit' ),
				'disabledNow' => __( 'Off', 'optikit' ),
				'notRunning'  => __( 'On, but not running:', 'optikit' ),
				'cannotOn'    => __( 'Cannot be turned on:', 'optikit' ),
				/* translators: %s: add-on name. */
				'from'        => __( 'From %s', 'optikit' ),
				'language'    => __( 'Language', 'optikit' ),
				'nav'         => __( 'Categories', 'optikit' ),
				'docs'        => __( 'Documentation', 'optikit' ),
				// Inline settings panel (ADR-0058).
				/* translators: %s: module name. */
				'settingsOf'  => __( 'Settings of %s', 'optikit' ),
				'save'        => __( 'Save settings', 'optikit' ),
				'invalid'     => __( 'Please check the highlighted field.', 'optikit' ),
				'addItem'     => __( 'Add item', 'optikit' ),
				/* translators: %s: item number in a list of settings. */
				'item'        => __( 'Item %s', 'optikit' ),
				'remove'      => __( 'Remove', 'optikit' ),
				'maxRows'     => __( 'The list is full.', 'optikit' ),
				// Secret fields (R144): the saved value is never shown.
				'secretSaved' => __( 'Saved. Leave empty to keep it, or type a new value.', 'optikit' ),
				'secretClear' => __( 'Remove the saved value', 'optikit' ),
			),
		);
	}
}
