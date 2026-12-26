<?php
/**
 * Heartbeat Control module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Per area (front end, admin screens, post editor): leave the Heartbeat as is,
 * turn it off (not in the editor) or set its interval.
 */
final class Heartbeat_Control extends Module {

	/**
	 * Admin pages that are the post editor (classic and block editor).
	 */
	const EDITOR_PAGES = array( 'post.php', 'post-new.php' );

	/**
	 * Adds the hooks for the area of this request.
	 *
	 * @return void
	 */
	public function boot(): void {
		// Every Heartbeat answer repeats the interval: screens may change it after load (the post editor sets 10 s for post locks).
		add_filter( 'heartbeat_send', array( $this, 'answer_interval' ), 100, 2 );
		add_filter( 'heartbeat_nopriv_send', array( $this, 'answer_interval' ), 100, 2 );
		$area     = self::area();
		$mode     = (string) $this->setting( $area );
		$interval = (int) $this->setting( $area . '_interval' );
		if ( 'disable' === $mode && 'editor' !== $area ) {
			$hook = 'frontend' === $area ? 'wp_enqueue_scripts' : 'admin_enqueue_scripts';
			add_action( $hook, array( $this, 'deregister' ), 100 );
		} elseif ( 'custom' === $mode && $interval > 0 ) {
			add_filter(
				'heartbeat_settings',
				static function ( $settings ) use ( $interval ) {
					$settings             = is_array( $settings ) ? $settings : array();
					$settings['interval'] = $interval;
					return $settings;
				}
			);
		}
	}

	/**
	 * Adds `heartbeat_interval` to a Heartbeat answer when the area of the
	 * sending screen has a custom interval; the script applies it on every tick.
	 * A temporary "fast" request of another plugin is left alone.
	 *
	 * @param mixed $response  Answer data.
	 * @param mixed $screen_id Screen id sent by the script ('front' on the front end, the post type in the editor).
	 * @return mixed
	 */
	public function answer_interval( $response, $screen_id ) {
		if ( ! is_array( $response ) || ( isset( $response['heartbeat_interval'] ) && 'fast' === $response['heartbeat_interval'] ) ) {
			return $response;
		}
		$screen = is_string( $screen_id ) ? $screen_id : '';
		if ( 'front' === $screen ) {
			$area = 'frontend';
		} else {
			$area = '' !== $screen && post_type_exists( $screen ) ? 'editor' : 'admin';
		}
		$interval = (int) $this->setting( $area . '_interval' );
		if ( 'custom' === $this->setting( $area ) && $interval > 0 ) {
			$response['heartbeat_interval'] = $interval;
		}
		return $response;
	}

	/**
	 * Removes the Heartbeat script (scripts that need it are not printed either).
	 *
	 * @return void
	 */
	public function deregister(): void {
		wp_deregister_script( 'heartbeat' );
	}

	/**
	 * The area of this request: frontend, admin or editor. Known from the page
	 * name alone, because the Heartbeat settings may be built before the admin
	 * screen is set up.
	 *
	 * @return string
	 */
	private static function area(): string {
		if ( ! is_admin() ) {
			return 'frontend';
		}
		$page = isset( $GLOBALS['pagenow'] ) && is_string( $GLOBALS['pagenow'] ) ? $GLOBALS['pagenow'] : '';
		return in_array( $page, self::EDITOR_PAGES, true ) ? 'editor' : 'admin';
	}
}
