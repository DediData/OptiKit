<?php
/**
 * Tools tab: settings export/import and the uninstall data policy.
 *
 * @package Optikit
 */

namespace Optikit\Admin\Tabs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data for assets/admin/js/tabs/tools.js (ADR-0014).
 */
final class Tools_Tab extends Tab {

	/**
	 * Tab id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'tools';
	}

	/**
	 * Tab label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Tools', 'optikit' );
	}

	/**
	 * Tab data.
	 *
	 * @return array<string, mixed>
	 */
	public function data(): array {
		return array(
			'keepData' => (bool) $this->settings->general( 'keep_data' ),
			'showAll'  => (bool) $this->settings->general( 'show_all' ),
			'rest'     => array(
				'export'  => 'optikit/v1/settings/export',
				'import'  => 'optikit/v1/settings/import',
				'general' => 'optikit/v1/settings/general',
			),
			'i18n'     => array(
				'exportTitle'  => __( 'Export settings', 'optikit' ),
				'exportText'   => __( 'Download every OptiKit setting (enabled modules and their options) as a JSON file, for a backup or another site.', 'optikit' ),
				'exportButton' => __( 'Download settings file', 'optikit' ),
				'importTitle'  => __( 'Import settings', 'optikit' ),
				'importText'   => __( 'Choose a settings file exported by OptiKit. Every value is checked; modules that are not installed here are skipped.', 'optikit' ),
				'importFile'   => __( 'Settings file (.json)', 'optikit' ),
				'check'        => __( 'Check file', 'optikit' ),
				'import'       => __( 'Import', 'optikit' ),
				'noFile'       => __( 'Choose a file first.', 'optikit' ),
				'badJson'      => __( 'This file is not valid JSON.', 'optikit' ),
				'checked'      => __( 'The file is valid. Importing it would make these changes:', 'optikit' ),
				'imported'     => __( 'Imported.', 'optikit' ),
				'nothing'      => __( 'No changes.', 'optikit' ),
				'enabled'      => __( 'Turned on', 'optikit' ),
				'disabled'     => __( 'Turned off', 'optikit' ),
				'updated'      => __( 'Settings updated', 'optikit' ),
				'skipped'      => __( 'Skipped (not installed here)', 'optikit' ),
				'failed'       => __( 'Failed', 'optikit' ),
				'invalid'      => __( 'Not imported (invalid settings)', 'optikit' ),
				'dataTitle'    => __( 'Data on uninstall', 'optikit' ),
				'dataText'     => __( 'By default, deleting OptiKit from the Plugins screen removes all of its settings. Turn this on to keep them, for example before reinstalling.', 'optikit' ),
				'keepData'     => __( 'Keep OptiKit data when the plugin is deleted', 'optikit' ),
				'language'     => __( 'Skipped (its language, country or currency is not active on this site)', 'optikit' ),
				'plugin'       => __( 'Skipped (a plugin it needs is not active)', 'optikit' ),
				'langTitle'    => __( 'Language, country and currency items', 'optikit' ),
				'langText'     => __( 'Some modules and features are only for a certain language, country or currency (for example Persian, Iran or the rial). They are hidden and do not run unless the site language (or your admin language), the store country and the store currency match. Turn this on to show and run them anyway.', 'optikit' ),
				'showAll'      => __( 'Show all items (all languages, countries and currencies)', 'optikit' ),
				'reloadNote'   => __( 'Saved. Reload the page to see the changed lists and menus.', 'optikit' ),
			),
		);
	}
}
