<?php
/**
 * Editor Switcher: which editor opens a post (R146, ADR-0061).
 *
 * @package Optikit
 */

namespace Optikit\Editor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pure decision rules, without WordPress calls, so they are unit-tested.
 *
 * Order (first match wins):
 * 1. a role lock of the user (`classic` wins when two roles disagree);
 * 2. when users may switch: the editor asked for in the address (a switch
 *    link), the editor the post was last opened in (when remembering is on),
 *    the block editor for an existing post that already contains blocks (so
 *    blocks are never opened in the classic editor by a default), then the
 *    user's own default from their profile;
 * 3. the editor set for the post type;
 * 4. the site default.
 *
 * The result only decides between the two editors; WordPress still opens the
 * classic editor where the block editor cannot be used (the module never
 * forces the block editor on a post type that does not support it).
 */
final class Choice {

	/**
	 * Classic editor.
	 */
	const CLASSIC = 'classic';

	/**
	 * Block editor.
	 */
	const BLOCK = 'block';

	/**
	 * An editor id, or '' for anything else ("default", "none", junk).
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function valid( $value ): string {
		return is_string( $value ) && in_array( $value, array( self::CLASSIC, self::BLOCK ), true ) ? $value : '';
	}

	/**
	 * The editor for one request.
	 *
	 * @param array<string, mixed> $in site (site default), type (post type setting), allow_switch, remember,
	 *                                 user (profile default), remembered (post meta), requested (switch link),
	 *                                 lock (role lock), has_blocks, existing (saved post, not an auto-draft).
	 * @return string classic | block
	 */
	public static function decide( array $in ): string {
		$lock = self::valid( $in['lock'] ?? '' );
		if ( '' !== $lock ) {
			return $lock;
		}
		if ( ! empty( $in['allow_switch'] ) ) {
			$requested = self::valid( $in['requested'] ?? '' );
			if ( '' !== $requested ) {
				return $requested;
			}
			$remembered = self::valid( $in['remembered'] ?? '' );
			if ( ! empty( $in['remember'] ) && '' !== $remembered ) {
				return $remembered;
			}
			if ( ! empty( $in['existing'] ) && ! empty( $in['has_blocks'] ) ) {
				return self::BLOCK;
			}
			$user = self::valid( $in['user'] ?? '' );
			if ( '' !== $user ) {
				return $user;
			}
		}
		$type = self::valid( $in['type'] ?? '' );
		if ( '' !== $type ) {
			return $type;
		}
		$site = self::valid( $in['site'] ?? '' );
		return '' !== $site ? $site : self::CLASSIC;
	}

	/**
	 * The editor a user's roles are locked to ('' when none): the classic
	 * editor wins when the roles disagree, because opening blocks there is
	 * warned about while the reverse would convert classic content silently.
	 *
	 * @param array<int, string>    $roles The user's roles.
	 * @param array<string, string> $map   Role => none | classic | block.
	 * @return string
	 */
	public static function lock( array $roles, array $map ): string {
		$lock = '';
		foreach ( $roles as $role ) {
			$editor = self::valid( $map[ (string) $role ] ?? '' );
			if ( self::CLASSIC === $editor ) {
				return self::CLASSIC;
			}
			if ( '' !== $editor ) {
				$lock = $editor;
			}
		}
		return $lock;
	}

	/**
	 * The other editor.
	 *
	 * @param string $editor classic | block.
	 * @return string
	 */
	public static function other( string $editor ): string {
		return self::CLASSIC === $editor ? self::BLOCK : self::CLASSIC;
	}
}
