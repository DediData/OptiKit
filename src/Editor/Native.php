<?php
/**
 * Editor Switcher: what WordPress and other plugins allow without OptiKit's choice (R146, ADR-0061).
 *
 * @package Optikit
 */

namespace Optikit\Editor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks WordPress whether the block editor can be used while the Editor
 * Switcher filters let the answer through unchanged, so the settings list
 * only post types that really support the block editor (WooCommerce
 * products only when something enables the block editor for them) and the
 * switch links only appear where both editors work.
 */
final class Native {

	/**
	 * Set while asking; the module's filters return their input then.
	 *
	 * @var bool
	 */
	private static $asking = false;

	/**
	 * Whether a native answer is being computed.
	 *
	 * @return bool
	 */
	public static function asking(): bool {
		return self::$asking;
	}

	/**
	 * Whether WordPress would open this post in the block editor without the
	 * module.
	 *
	 * @param \WP_Post $post Post.
	 * @return bool
	 */
	public static function block_for_post( \WP_Post $post ): bool {
		if ( ! function_exists( 'use_block_editor_for_post' ) ) {
			require_once ABSPATH . 'wp-admin/includes/post.php';
		}
		self::$asking = true;
		try {
			return (bool) use_block_editor_for_post( $post );
		} finally {
			self::$asking = false;
		}
	}

	/**
	 * Whether the post type supports the block editor without the module.
	 *
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public static function block_for_type( string $post_type ): bool {
		if ( ! function_exists( 'use_block_editor_for_post_type' ) ) {
			require_once ABSPATH . 'wp-admin/includes/post.php';
		}
		self::$asking = true;
		try {
			return (bool) use_block_editor_for_post_type( $post_type );
		} finally {
			self::$asking = false;
		}
	}

	/**
	 * Post types with an admin screen that support the block editor: name =>
	 * plural label. Choices of the "Editor per post type" setting.
	 *
	 * @return array<string, string>
	 */
	public static function block_post_types(): array {
		$types = array();
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $name => $object ) {
			if ( in_array( $name, array( 'attachment', 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part' ), true ) || ! self::block_for_type( (string) $name ) ) {
				continue;
			}
			$types[ (string) $name ] = isset( $object->labels->name ) ? (string) $object->labels->name : (string) $name;
		}
		return $types;
	}

	/**
	 * Roles of the site: name => translated name. Choices of the role lock.
	 *
	 * @return array<string, string>
	 */
	public static function roles(): array {
		$roles = array();
		if ( ! function_exists( 'wp_roles' ) ) {
			return $roles;
		}
		foreach ( wp_roles()->get_names() as $role => $name ) {
			$roles[ (string) $role ] = translate_user_role( (string) $name );
		}
		return $roles;
	}
}
