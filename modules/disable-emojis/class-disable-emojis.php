<?php
/**
 * Disable Emojis module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes the emoji script, styles and filters WordPress adds by default.
 */
final class Disable_Emojis extends Module {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'embed_head', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		// WordPress 6.4+ enqueues the emoji styles instead of printing them.
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'enqueue_embed_scripts', 'wp_enqueue_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'tiny_mce_plugins', array( $this, 'remove_tinymce_plugin' ) );
		if ( true === $this->setting( 'remove_dns_prefetch' ) ) {
			add_filter( 'wp_resource_hints', array( $this, 'remove_dns_prefetch' ), 10, 2 );
		}
	}

	/**
	 * Removes the emoji plugin from the classic editor.
	 *
	 * @param mixed $plugins TinyMCE plugin names.
	 * @return mixed
	 */
	public function remove_tinymce_plugin( $plugins ) {
		if ( ! is_array( $plugins ) ) {
			return $plugins;
		}
		return array_values( array_diff( $plugins, array( 'wpemoji' ) ) );
	}

	/**
	 * Removes the emoji CDN from the dns-prefetch hints.
	 *
	 * @param mixed  $urls          Resource hint URLs.
	 * @param string $relation_type Hint type.
	 * @return mixed
	 */
	public function remove_dns_prefetch( $urls, $relation_type ) {
		if ( 'dns-prefetch' !== $relation_type || ! is_array( $urls ) ) {
			return $urls;
		}
		// Core adds the emoji CDN (its path contains /images/core/emoji/) as a dns-prefetch hint.
		foreach ( $urls as $key => $url ) {
			$href = is_array( $url ) && isset( $url['href'] ) ? $url['href'] : $url;
			if ( is_string( $href ) && false !== strpos( $href, '/images/core/emoji/' ) ) {
				unset( $urls[ $key ] );
			}
		}
		return $urls;
	}
}
