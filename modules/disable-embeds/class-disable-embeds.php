<?php
/**
 * Disable Embeds module.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns off WordPress as an oEmbed provider (others embedding this site) and,
 * optionally, as an oEmbed consumer (this site embedding others).
 */
final class Disable_Embeds extends Module {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		// This site as a provider: discovery links, host script, embed pages and rules.
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links', 4 );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_oembed_add_host_js' );
		remove_filter( 'embed_oembed_html', 'wp_maybe_enqueue_oembed_host_js' );
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_script' ), 100 );
		add_filter( 'rewrite_rules_array', array( $this, 'remove_rewrite_rules' ) );
		add_action( 'template_redirect', array( $this, 'block_embed_pages' ), 1 );
		// Embeds of this site's own posts inside its content (a pasted link to a sibling post).
		remove_filter( 'pre_oembed_result', 'wp_filter_pre_oembed_result', 10 );
		add_filter( 'tiny_mce_plugins', array( $this, 'tinymce_plugins' ) );
		// OptiKit deactivated while this module is on: the /embed/ rules must come back.
		add_action( 'deactivate_' . plugin_basename( OPTIKIT_FILE ), array( self::class, 'reset_rewrite_rules' ) );

		if ( ! $this->setting( 'external' ) ) {
			// This site as a consumer: links stay links.
			add_filter( 'embed_oembed_discover', '__return_false' );
			add_filter( 'pre_oembed_result', array( $this, 'no_oembed_result' ), 100 );
			remove_filter( 'oembed_dataparse', 'wp_filter_oembed_result', 10 );
		}
		if ( $this->setting( 'rest_endpoint' ) ) {
			remove_action( 'rest_api_init', 'wp_oembed_register_route' );
		}
	}

	/**
	 * Removes the wp-embed script if something enqueued it anyway.
	 *
	 * @return void
	 */
	public function dequeue_script(): void {
		wp_dequeue_script( 'wp-embed' );
	}

	/**
	 * Drops the rewrite rules of the /embed/ addresses.
	 *
	 * @param mixed $rules Rewrite rules (regex => query).
	 * @return mixed
	 */
	public function remove_rewrite_rules( $rules ) {
		if ( ! is_array( $rules ) ) {
			return $rules;
		}
		foreach ( $rules as $regex => $query ) {
			if ( is_string( $query ) && false !== strpos( $query, 'embed=true' ) ) {
				unset( $rules[ $regex ] );
			}
		}
		return $rules;
	}

	/**
	 * Embed pages still reachable with ?embed=true (plain permalinks) answer 404.
	 *
	 * @return void
	 */
	public function block_embed_pages(): void {
		if ( ! is_embed() ) {
			return;
		}
		global $wp_query;
		$wp_query->set_404();
		// set_404() keeps is_embed, which would still load the embed template.
		$wp_query->is_embed = false;
		status_header( 404 );
		nocache_headers();
	}

	/**
	 * Removes the classic editor's wpembed plugin.
	 *
	 * @param mixed $plugins TinyMCE plugin names.
	 * @return mixed
	 */
	public function tinymce_plugins( $plugins ) {
		return is_array( $plugins ) ? array_values( array_diff( $plugins, array( 'wpembed' ) ) ) : $plugins;
	}

	/**
	 * No oEmbed HTML: WordPress keeps the plain link.
	 *
	 * @return false
	 */
	public function no_oembed_result(): bool {
		return false;
	}

	/**
	 * The /embed/ rules are removed on the next request (rules are rebuilt without them).
	 *
	 * @return void
	 */
	public function on_enable(): void {
		self::reset_rewrite_rules();
	}

	/**
	 * The /embed/ rules come back on the next request.
	 *
	 * @return void
	 */
	public function on_disable(): void {
		self::reset_rewrite_rules();
	}

	/**
	 * OptiKit is deleted: rebuild the rules without this module.
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
		self::reset_rewrite_rules();
	}

	/**
	 * Asks WordPress to rebuild its rewrite rules on the next request. Rebuilding
	 * here would still see this request's filters (the module is on while it is
	 * being turned off), so the stored rules are dropped instead.
	 *
	 * @return void
	 */
	public static function reset_rewrite_rules(): void {
		delete_option( 'rewrite_rules' );
	}
}
