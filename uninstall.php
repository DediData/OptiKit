<?php
/**
 * Removes OptiKit data when the plugin is deleted.
 *
 * @package Optikit
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes OptiKit's option(s) for the current site.
 *
 * @return void
 */
function optikit_uninstall_site(): void {
	delete_option( 'optikit_settings' );
	delete_option( 'optikit' ); // Option of version 1.0.x.
}

if ( is_multisite() ) {
	$optikit_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $optikit_site_ids as $optikit_site_id ) {
		switch_to_blog( (int) $optikit_site_id );
		optikit_uninstall_site();
		restore_current_blog();
	}
} else {
	optikit_uninstall_site();
}

delete_metadata( 'user', 0, 'optikit_dismissed_upsell', '', true );
