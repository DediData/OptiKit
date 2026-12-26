<?php
/**
 * Disable Self Pingbacks module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes links to this site from the list of links WordPress pings.
 */
final class Disable_Self_Pingbacks extends Module {

	/**
	 * Adds the hook.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_action( 'pre_ping', array( $this, 'remove_own_links' ) );
	}

	/**
	 * Drops links that point to this site (any scheme).
	 *
	 * @param mixed $links Links found in the post (passed by reference).
	 * @return void
	 */
	public function remove_own_links( &$links ): void {
		if ( ! is_array( $links ) ) {
			return;
		}
		$home = (string) preg_replace( '#^https?:#i', '', untrailingslashit( home_url() ) );
		foreach ( $links as $key => $link ) {
			$url = (string) preg_replace( '#^https?:#i', '', (string) $link );
			if ( $url === $home || 0 === stripos( $url, $home . '/' ) || 0 === stripos( $url, $home . '?' ) || 0 === stripos( $url, $home . '#' ) ) {
				unset( $links[ $key ] );
			}
		}
	}
}
