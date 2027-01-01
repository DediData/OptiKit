<?php
/**
 * Editor Switcher decision rules (R146, ADR-0061).
 *
 * Kept because these rules decide which editor opens every post: a changed
 * order would open posts full of blocks in the classic editor (where saving
 * can break them), ignore a role lock or a user's switch, or force an editor
 * the owner did not choose.
 *
 * @package Optikit
 */

namespace Optikit\Tests\Unit;

use Optikit\Editor\Choice;
use PHPUnit\Framework\TestCase;

final class EditorChoiceTest extends TestCase {

	/**
	 * Inputs with defaults.
	 *
	 * @param array<string, mixed> $in Overrides.
	 * @return array<string, mixed>
	 */
	private static function in( array $in = array() ): array {
		return array_merge(
			array(
				'site'         => 'classic',
				'type'         => '',
				'allow_switch' => true,
				'remember'     => true,
				'user'         => '',
				'remembered'   => '',
				'requested'    => '',
				'lock'         => '',
				'has_blocks'   => false,
				'existing'     => true,
			),
			$in
		);
	}

	public function test_site_and_post_type_defaults(): void {
		$this->assertSame( 'classic', Choice::decide( self::in() ) );
		$this->assertSame( 'block', Choice::decide( self::in( array( 'site' => 'block' ) ) ) );
		$this->assertSame( 'classic', Choice::decide( self::in( array( 'site' => 'junk' ) ) ), 'unknown site default falls back to classic' );
		$this->assertSame( 'block', Choice::decide( self::in( array( 'type' => 'block' ) ) ), 'post type beats the site default' );
		$this->assertSame( 'classic', Choice::decide( self::in( array( 'site' => 'block', 'type' => 'classic' ) ) ) );
		$this->assertSame( 'block', Choice::decide( self::in( array( 'site' => 'block', 'type' => 'default' ) ) ), '"default" follows the site' );
		$this->assertSame( 'classic', Choice::decide( array() ), 'no inputs at all' );
	}

	public function test_user_switching_order(): void {
		$this->assertSame( 'block', Choice::decide( self::in( array( 'user' => 'block' ) ) ), 'profile default' );
		$this->assertSame( 'classic', Choice::decide( self::in( array( 'type' => 'block', 'user' => 'classic' ) ) ), 'profile beats the post type default' );
		$this->assertSame( 'block', Choice::decide( self::in( array( 'remembered' => 'block', 'user' => 'classic' ) ) ), 'remembered beats the profile' );
		$this->assertSame( 'classic', Choice::decide( self::in( array( 'remembered' => 'block', 'remember' => false ) ) ), 'remembering off' );
		$this->assertSame( 'classic', Choice::decide( self::in( array( 'requested' => 'classic', 'remembered' => 'block', 'has_blocks' => true ) ) ), 'a switch link wins' );
		$this->assertSame( 'block', Choice::decide( self::in( array( 'requested' => 'block', 'type' => 'classic' ) ) ) );
		$this->assertSame( 'classic', Choice::decide( self::in( array( 'requested' => 'nope' ) ) ), 'junk in the address is ignored' );
	}

	public function test_posts_with_blocks_open_in_the_block_editor(): void {
		$this->assertSame( 'block', Choice::decide( self::in( array( 'has_blocks' => true ) ) ) );
		$this->assertSame( 'block', Choice::decide( self::in( array( 'has_blocks' => true, 'user' => 'classic', 'type' => 'classic' ) ) ), 'defaults never open blocks in classic' );
		$this->assertSame( 'classic', Choice::decide( self::in( array( 'has_blocks' => true, 'remembered' => 'classic' ) ) ), 'unless it was last edited in classic' );
		$this->assertSame( 'classic', Choice::decide( self::in( array( 'has_blocks' => true, 'existing' => false ) ) ), 'auto-drafts have no content yet' );
		$this->assertSame( 'classic', Choice::decide( self::in( array( 'has_blocks' => true, 'allow_switch' => false ) ) ), 'without switching the owner\'s choice holds' );
	}

	public function test_switching_off_ignores_user_inputs(): void {
		$off = array( 'allow_switch' => false );
		$this->assertSame( 'classic', Choice::decide( self::in( $off + array( 'requested' => 'block' ) ) ) );
		$this->assertSame( 'classic', Choice::decide( self::in( $off + array( 'remembered' => 'block' ) ) ) );
		$this->assertSame( 'classic', Choice::decide( self::in( $off + array( 'user' => 'block' ) ) ) );
		$this->assertSame( 'block', Choice::decide( self::in( $off + array( 'type' => 'block' ) ) ) );
	}

	public function test_role_lock(): void {
		$this->assertSame( 'classic', Choice::decide( self::in( array( 'lock' => 'classic', 'requested' => 'block', 'has_blocks' => true, 'site' => 'block' ) ) ), 'a lock beats everything' );
		$this->assertSame( 'block', Choice::decide( self::in( array( 'lock' => 'block', 'requested' => 'classic', 'allow_switch' => false ) ) ) );
		$map = array(
			'editor'      => 'classic',
			'author'      => 'block',
			'contributor' => 'none',
		);
		$this->assertSame( '', Choice::lock( array( 'subscriber' ), $map ) );
		$this->assertSame( '', Choice::lock( array( 'contributor' ), $map ), '"none" is no lock' );
		$this->assertSame( 'block', Choice::lock( array( 'author' ), $map ) );
		$this->assertSame( 'classic', Choice::lock( array( 'author', 'editor' ), $map ), 'classic wins when roles disagree' );
		$this->assertSame( 'classic', Choice::lock( array( 'editor', 'author' ), $map ) );
		$this->assertSame( '', Choice::lock( array(), $map ) );
	}

	public function test_helpers(): void {
		$this->assertSame( 'block', Choice::other( 'classic' ) );
		$this->assertSame( 'classic', Choice::other( 'block' ) );
		$this->assertSame( '', Choice::valid( 'default' ) );
		$this->assertSame( '', Choice::valid( array( 'classic' ) ) );
		$this->assertSame( 'block', Choice::valid( 'block' ) );
	}
}
