<?php
/**
 * Removes OptiKit data when the plugin is deleted (ADR-0014).
 *
 * Per site: when "Keep OptiKit data when the plugin is deleted" is on (Tools
 * tab, `general.keep_data`), nothing is removed. Otherwise each free module's
 * on_uninstall() runs, then each free Feature's on_uninstall() (its tables and
 * options; errors are ignored), then OptiKit's options are deleted.
 * The per-user dismissal meta is deleted when no site kept its data.
 * Settings of add-on modules are part of `optikit_settings`; an add-on's own
 * data is removed by the add-on's uninstall routine.
 *
 * @package Optikit
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Constants, autoloader and optikit(); the plugin is inactive, so nothing boots.
require_once __DIR__ . '/optikit.php';

/**
 * Deletes OptiKit's data for the current site unless it keeps data.
 *
 * @return bool Whether the data was kept.
 */
function optikit_uninstall_site(): bool {
	$optikit_settings = new \Optikit\Core\Settings();
	if ( true === $optikit_settings->general( 'keep_data' ) ) {
		return true;
	}
	$optikit_registry = new \Optikit\Core\Registry( $optikit_settings, OPTIKIT_PATH . 'modules', OPTIKIT_PATH . 'pro-modules.php' );
	$optikit_registry->load_catalogue();
	foreach ( $optikit_registry->all() as $optikit_meta ) {
		if ( 'core' !== $optikit_meta['source'] ) {
			continue;
		}
		try {
			$optikit_registry->instance( $optikit_meta )->on_uninstall();
		} catch ( \Throwable $optikit_error ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- A failing module must not stop the uninstall.
		}
	}
	// Features: tables, options and events of each free Feature (ADR-0040).
	$optikit_features = new \Optikit\Core\Feature_Registry( $optikit_settings, OPTIKIT_PATH . 'features' );
	$optikit_features->uninstall();
	// Downloaded fonts (wp-content/uploads/optikit-fonts, ADR-0034).
	\Optikit\Fonts\Installer::remove_all();
	wp_clear_scheduled_hook( \Optikit\Fonts\Library::CRON_HOOK );
	foreach ( array( 'optikit_settings', 'optikit', 'optikit_db_version', 'optikit_module_versions', 'optikit_lock', 'optikit_fonts_errors', 'optikit_fonts_lock' ) as $optikit_option ) {
		delete_option( $optikit_option );
	}
	return false;
}

$optikit_kept = false;
if ( is_multisite() ) {
	$optikit_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $optikit_site_ids as $optikit_site_id ) {
		switch_to_blog( (int) $optikit_site_id );
		$optikit_kept = optikit_uninstall_site() || $optikit_kept;
		restore_current_blog();
	}
} else {
	$optikit_kept = optikit_uninstall_site();
}

if ( ! $optikit_kept ) {
	delete_metadata( 'user', 0, 'optikit_dismissed_upsell', '', true );
	delete_metadata( 'user', 0, 'optikit_dismissed_spam_overlap', '', true );
	delete_metadata( 'user', 0, 'optikit_dismissed_editor_switcher_overlap', '', true );
	delete_metadata( 'user', 0, 'optikit_dismissed_classic_widgets_overlap', '', true );
	// Editor Switcher: each user's default editor (user meta is shared by every site of a network).
	delete_metadata( 'user', 0, 'optikit_editor', '', true );
}
