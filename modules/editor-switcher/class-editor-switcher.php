<?php
/**
 * Editor Switcher module (R146, R147, ADR-0061).
 *
 * @package Optikit
 */

namespace Optikit\Modules;

use Optikit\Core\Module;
use Optikit\Editor\Choice;
use Optikit\Editor\Native;
use Optikit\Editor\Overlap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Chooses the classic or the block editor per site, post type, role, user
 * and post. The decision rules live in `Optikit\Editor\Choice`; this class
 * reads the inputs (settings, user meta, post meta, the switch link) and adds
 * the admin pieces: row actions, a post state, the switch in both editors,
 * the profile field, the warning for posts with blocks and the classic
 * screen fixes. It only ever turns the block editor off; it never forces the
 * block editor where WordPress or another plugin does not allow it.
 *
 * While the Classic Editor or Disable Gutenberg plugin is active, it adds
 * none of these filters (R147) and only shows its note.
 */
final class Editor_Switcher extends Module {

	/**
	 * Post meta: the editor a post was last opened in (classic | block).
	 */
	const POST_META = '_optikit_editor';

	/**
	 * User meta: the user's default editor ('' = site default).
	 */
	const USER_META = 'optikit_editor';

	/**
	 * Query argument of the switch links.
	 */
	const PARAM = 'optikit-editor';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( array() !== Overlap::active( 'editor-switcher' ) ) {
			// The Classic Editor / Disable Gutenberg plugin decides; never filter the same thing twice (R147).
			if ( is_admin() ) {
				Overlap::register( 'editor-switcher' );
			}
			return;
		}
		add_filter( 'use_block_editor_for_post', array( $this, 'filter_post' ), 100, 2 );
		add_filter( 'use_block_editor_for_post_type', array( $this, 'filter_post_type' ), 100, 2 );
		add_action( 'admin_notices', array( $this, 'blocks_notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'classic_fixes' ) );
		if ( ! $this->switching() ) {
			return;
		}
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 15, 2 );
		add_filter( 'page_row_actions', array( $this, 'row_actions' ), 15, 2 );
		add_filter( 'display_post_states', array( $this, 'post_states' ), 10, 2 );
		add_action( 'add_meta_boxes', array( $this, 'meta_box' ), 10, 2 );
		add_action( 'edit_form_top', array( $this, 'classic_form_top' ) );
		add_filter( 'block_editor_settings_all', array( $this, 'remember_block' ), 10, 2 );
		add_filter( 'redirect_post_location', array( $this, 'redirect_location' ) );
		add_action( 'personal_options', array( $this, 'profile_field' ) );
		add_action( 'personal_options_update', array( $this, 'save_profile' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_profile' ) );
		$this->enqueue_script(
			'block',
			'assets/block-editor.js',
			array(
				'where' => array( 'admin' ),
				'when'  => array( $this, 'is_block_editor_screen' ),
				'deps'  => array( 'wp-plugins', 'wp-element', 'wp-data', 'wp-components', 'wp-editor', 'wp-edit-post' ),
			)
		);
		$this->enqueue_script(
			'links',
			'assets/switch-links.js',
			array(
				'where' => array( 'admin' ),
				'when'  => static function ( string $hook ): bool {
					return 'edit.php' === $hook;
				},
			)
		);
		// After the script above is enqueued (the block editor assets action runs before admin_enqueue_scripts).
		add_action( 'admin_enqueue_scripts', array( $this, 'block_editor_data' ), 99 );
	}

	/**
	 * Whether users may switch.
	 *
	 * @return bool
	 */
	private function switching(): bool {
		return true === $this->setting( 'allow_switch' );
	}

	/**
	 * The role lock of a user ('' when none).
	 *
	 * @param int $user_id User id (0: current user).
	 * @return string
	 */
	public function lock( int $user_id = 0 ): string {
		$user = 0 === $user_id ? wp_get_current_user() : get_userdata( $user_id );
		if ( ! $user instanceof \WP_User || 0 === $user->ID ) {
			return '';
		}
		return Choice::lock( array_values( (array) $user->roles ), (array) $this->setting( 'role_lock' ) );
	}

	/**
	 * Whether the current user may switch editors (switching on, no role lock).
	 *
	 * @return bool
	 */
	public function user_can_switch(): bool {
		return $this->switching() && '' === $this->lock();
	}

	/**
	 * The editor asked for by a switch link on this request ('' when none).
	 *
	 * @return string
	 */
	private static function requested(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only choice of the editor screen to open; it changes nothing by itself.
		return isset( $_GET[ self::PARAM ] ) ? Choice::valid( sanitize_key( wp_unslash( $_GET[ self::PARAM ] ) ) ) : '';
	}

	/**
	 * Inputs of the decision for a post and the current user.
	 *
	 * @param \WP_Post $post         Post.
	 * @param bool     $with_request Whether a switch link in the address counts.
	 * @return array<string, mixed>
	 */
	private function inputs( \WP_Post $post, bool $with_request ): array {
		$types = (array) $this->setting( 'post_types' );
		return array(
			'site'         => (string) $this->setting( 'default_editor' ),
			'type'         => isset( $types[ $post->post_type ] ) ? (string) $types[ $post->post_type ] : '',
			'allow_switch' => $this->switching(),
			'remember'     => true === $this->setting( 'remember' ),
			'user'         => (string) get_user_meta( get_current_user_id(), self::USER_META, true ),
			'remembered'   => $post->ID > 0 ? (string) get_post_meta( $post->ID, self::POST_META, true ) : '',
			'requested'    => $with_request ? self::requested() : '',
			'lock'         => $this->lock(),
			'has_blocks'   => has_blocks( $post->post_content ),
			'existing'     => $post->ID > 0 && 'auto-draft' !== $post->post_status,
		);
	}

	/**
	 * The editor a post opens in for the current user.
	 *
	 * @param \WP_Post $post         Post.
	 * @param bool     $with_request Whether a switch link in the address counts.
	 * @return string classic | block
	 */
	public function editor_for( \WP_Post $post, bool $with_request = false ): string {
		$editor = Choice::decide( $this->inputs( $post, $with_request ) );
		/**
		 * Filters the editor Editor Switcher opens a post in. The block editor
		 * is still only used where WordPress allows it.
		 *
		 * @param string   $editor  classic | block.
		 * @param \WP_Post $post    Post.
		 * @param int      $user_id Current user id.
		 */
		$filtered = Choice::valid( apply_filters( 'optikit_editor_switcher_editor', $editor, $post, get_current_user_id() ) );
		return '' !== $filtered ? $filtered : $editor;
	}

	/**
	 * The editor a post of this type opens in for the current user when the
	 * post itself has no say (no switch link, nothing remembered, no blocks).
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public function default_for( \WP_Post $post ): string {
		$inputs               = $this->inputs( $post, false );
		$inputs['remembered'] = '';
		$inputs['has_blocks'] = false;
		return Choice::decide( $inputs );
	}

	/**
	 * Filter `use_block_editor_for_post`.
	 *
	 * @param mixed $use_block Whether the block editor is used.
	 * @param mixed $post      Post.
	 * @return mixed
	 */
	public function filter_post( $use_block, $post ) {
		if ( Native::asking() || ! $use_block ) {
			return $use_block;
		}
		$post = get_post( $post );
		if ( ! $post instanceof \WP_Post ) {
			return $use_block;
		}
		return Choice::BLOCK === $this->editor_for( $post, true ) ? $use_block : false;
	}

	/**
	 * Filter `use_block_editor_for_post_type`: only when the answer cannot
	 * depend on the post (switching off or a role lock), so a switch link can
	 * still open the block editor.
	 *
	 * @param mixed $use_block Whether the block editor is used.
	 * @param mixed $post_type Post type.
	 * @return mixed
	 */
	public function filter_post_type( $use_block, $post_type ) {
		if ( Native::asking() || ! $use_block || ( $this->switching() && '' === $this->lock() ) ) {
			return $use_block;
		}
		$types  = (array) $this->setting( 'post_types' );
		$editor = Choice::decide(
			array(
				'site' => (string) $this->setting( 'default_editor' ),
				'type' => is_string( $post_type ) && isset( $types[ $post_type ] ) ? (string) $types[ $post_type ] : '',
				'lock' => $this->lock(),
			)
		);
		return Choice::BLOCK === $editor ? $use_block : false;
	}

	/**
	 * The edit link of a post in one editor.
	 *
	 * @param \WP_Post $post   Post.
	 * @param string   $editor classic | block.
	 * @return string '' when the user cannot edit it.
	 */
	public static function switch_url( \WP_Post $post, string $editor ): string {
		$link = get_edit_post_link( $post->ID, 'raw' );
		return is_string( $link ) && '' !== $link ? add_query_arg( self::PARAM, $editor, $link ) : '';
	}

	/**
	 * Whether the current user can open this post in both editors.
	 *
	 * @param \WP_Post $post Post.
	 * @return bool
	 */
	private function can_switch_post( \WP_Post $post ): bool {
		return $this->user_can_switch() && 'trash' !== $post->post_status && current_user_can( 'edit_post', $post->ID ) && Native::block_for_post( $post );
	}

	/**
	 * Row action for the editor the "Edit" link does not open.
	 *
	 * @param mixed $actions Row actions.
	 * @param mixed $post    Post.
	 * @return mixed
	 */
	public function row_actions( $actions, $post ) {
		if ( ! is_array( $actions ) || ! $post instanceof \WP_Post || ! isset( $actions['edit'] ) || ! $this->can_switch_post( $post ) ) {
			return $actions;
		}
		$other = Choice::other( $this->editor_for( $post ) );
		$url   = self::switch_url( $post, $other );
		if ( '' === $url ) {
			return $actions;
		}
		$title = _draft_or_post_title( $post );
		$warn  = Choice::CLASSIC === $other && has_blocks( $post->post_content );
		$link  = sprintf(
			'<a href="%1$s" aria-label="%2$s"%3$s>%4$s</a>',
			esc_url( $url ),
			/* translators: %s: post title. */
			esc_attr( sprintf( Choice::CLASSIC === $other ? __( 'Edit &#8220;%s&#8221; in the classic editor', 'optikit' ) : __( 'Edit &#8220;%s&#8221; in the block editor', 'optikit' ), $title ) ),
			$warn ? ' data-optikit-blocks-warning="1"' : '',
			esc_html( Choice::CLASSIC === $other ? __( 'Edit (Classic)', 'optikit' ) : __( 'Edit (Block)', 'optikit' ) )
		);
		$out = array();
		foreach ( $actions as $key => $action ) {
			$out[ $key ] = $action;
			if ( 'edit' === $key ) {
				$out[ 'optikit_edit_' . $other ] = $link;
			}
		}
		return $out;
	}

	/**
	 * Post state: the editor a post opens in, when it is not the one this
	 * user's posts of its type open in by default.
	 *
	 * @param mixed $states Post states.
	 * @param mixed $post   Post.
	 * @return mixed
	 */
	public function post_states( $states, $post ) {
		if ( ! is_array( $states ) || ! $post instanceof \WP_Post || ! $this->can_switch_post( $post ) ) {
			return $states;
		}
		$editor = $this->editor_for( $post );
		if ( $editor !== $this->default_for( $post ) ) {
			$states['optikit-editor'] = Choice::CLASSIC === $editor ? __( 'Classic editor', 'optikit' ) : __( 'Block editor', 'optikit' );
		}
		return $states;
	}

	/**
	 * Remembers the editor a post was opened in.
	 *
	 * @param \WP_Post $post   Post.
	 * @param string   $editor classic | block.
	 * @return void
	 */
	private function remember( \WP_Post $post, string $editor ): void {
		if ( true !== $this->setting( 'remember' ) || ! $this->user_can_switch() || $post->ID <= 0 || ! current_user_can( 'edit_post', $post->ID ) || ! Native::block_for_post( $post ) ) {
			return;
		}
		if ( get_post_meta( $post->ID, self::POST_META, true ) !== $editor ) {
			update_post_meta( $post->ID, self::POST_META, $editor );
		}
	}

	/**
	 * Classic editor screen: remember it and keep a switch link's choice
	 * through the save redirect.
	 *
	 * @param mixed $post Post.
	 * @return void
	 */
	public function classic_form_top( $post ): void {
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		$this->remember( $post, Choice::CLASSIC );
		if ( Choice::CLASSIC === self::requested() ) {
			printf( '<input type="hidden" name="%1$s" value="%2$s" />', esc_attr( self::PARAM ), esc_attr( Choice::CLASSIC ) );
		}
	}

	/**
	 * Block editor of a post: remember it. The settings pass through.
	 *
	 * @param mixed $settings Editor settings.
	 * @param mixed $context  WP_Block_Editor_Context.
	 * @return mixed
	 */
	public function remember_block( $settings, $context = null ) {
		if ( $context instanceof \WP_Block_Editor_Context && 'core/edit-post' === $context->name && $context->post instanceof \WP_Post ) {
			$this->remember( $context->post, Choice::BLOCK );
		}
		return $settings;
	}

	/**
	 * After saving in the classic editor, come back to it when a switch link
	 * opened it (needed when remembering is off).
	 *
	 * @param mixed $location Redirect URL.
	 * @return mixed
	 */
	public function redirect_location( $location ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- post.php verified the post nonce before redirecting; only an editor id is read.
		$posted = isset( $_POST[ self::PARAM ] ) ? Choice::valid( sanitize_key( wp_unslash( $_POST[ self::PARAM ] ) ) ) : '';
		if ( is_string( $location ) && Choice::CLASSIC === $posted ) {
			return add_query_arg( self::PARAM, Choice::CLASSIC, $location );
		}
		return $location;
	}

	/**
	 * Classic editor: a box with the link to the block editor.
	 *
	 * @param mixed $post_type Post type.
	 * @param mixed $post      Post.
	 * @return void
	 */
	public function meta_box( $post_type, $post = null ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $post instanceof \WP_Post || null === $screen || 'post' !== $screen->base || $screen->is_block_editor() || ! $this->can_switch_post( $post ) ) {
			return;
		}
		add_meta_box( 'optikit-editor-switcher', __( 'Editor', 'optikit' ), array( $this, 'render_meta_box' ), null, 'side', 'default' );
	}

	/**
	 * Content of the classic editor's box.
	 *
	 * @param mixed $post Post.
	 * @return void
	 */
	public function render_meta_box( $post ): void {
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		printf(
			'<p>%1$s</p><p><a class="button" href="%2$s">%3$s</a></p><p class="description">%4$s</p>',
			esc_html__( 'This post is being edited in the classic editor.', 'optikit' ),
			esc_url( self::switch_url( $post, Choice::BLOCK ) ),
			esc_html__( 'Switch to the block editor', 'optikit' ),
			esc_html__( 'Save your changes first; unsaved changes are lost when you switch.', 'optikit' )
		);
	}

	/**
	 * Whether the admin page is the block editor of a post (not the Site
	 * Editor or the widget screens) and the current user may switch.
	 *
	 * @param string $hook Admin page hook.
	 * @return bool
	 */
	public function is_block_editor_screen( string $hook = '' ): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || null === $screen || 'post' !== $screen->base || ! $screen->is_block_editor() ) {
			return false;
		}
		$post = get_post();
		return $post instanceof \WP_Post && $this->can_switch_post( $post );
	}

	/**
	 * Data for the scripts: the classic editor link and texts.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public function block_editor_data( string $hook = '' ): void {
		if ( wp_script_is( 'optikit-editor-switcher-links', 'enqueued' ) ) {
			// Translated here, never on plugins_loaded.
			wp_add_inline_script( 'optikit-editor-switcher-links', 'window.optikitEditorSwitcher = ' . wp_json_encode( array( 'warning' => self::blocks_warning() ) ) . ';', 'before' );
		}
		if ( ! wp_script_is( 'optikit-editor-switcher-block', 'enqueued' ) || ! $this->is_block_editor_screen( $hook ) ) {
			return;
		}
		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		$data = array(
			'url'     => self::switch_url( $post, Choice::CLASSIC ),
			'label'   => __( 'Switch to the classic editor', 'optikit' ),
			'editor'  => __( 'Editor', 'optikit' ),
			'warning' => self::blocks_warning(),
		);
		wp_add_inline_script( 'optikit-editor-switcher-block', 'window.optikitEditorSwitcher = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * The warning before a post with blocks opens in the classic editor.
	 *
	 * @return string
	 */
	public static function blocks_warning(): string {
		return __( 'This post contains blocks. The classic editor does not understand blocks: their layout and settings may be lost when you save there. Open it in the classic editor anyway?', 'optikit' );
	}

	/**
	 * Classic editor screen of a post with blocks: a warning with a link to
	 * the block editor.
	 *
	 * @return void
	 */
	public function blocks_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$post   = get_post();
		if ( null === $screen || 'post' !== $screen->base || $screen->is_block_editor() || ! $post instanceof \WP_Post || ! has_blocks( $post->post_content ) || ! Native::block_for_post( $post ) ) {
			return;
		}
		$link = '';
		if ( $this->can_switch_post( $post ) ) {
			$link = ' <a href="' . esc_url( self::switch_url( $post, Choice::BLOCK ) ) . '">' . esc_html__( 'Open it in the block editor', 'optikit' ) . '</a>';
		}
		printf(
			'<div class="notice notice-warning"><p>%1$s%2$s</p></div>',
			esc_html__( 'This post contains blocks. The classic editor does not understand blocks: their layout and settings may be lost when you save here.', 'optikit' ),
			$link // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
		);
	}

	/**
	 * Compatibility fixes for the classic editor screen, only for the browsers
	 * or WordPress versions that need them (ADR-0061):
	 * - Safari 18.0 cleared floats wrongly (WebKit bug 280063, fixed in later
	 *   Safari releases; Core ticket #62082): the meta boxes below the content
	 *   overlapped the sidebar. The rule matches Safari only.
	 * - WordPress 7.0.0 crowded the Publish box buttons (Core ticket #65286,
	 *   fixed in 7.0.1).
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public function classic_fixes( string $hook = '' ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || null === $screen || $screen->is_block_editor() ) {
			return;
		}
		$css = self::fixes_css( (string) get_bloginfo( 'version' ), is_rtl() );
		if ( '' === $css ) {
			return;
		}
		wp_register_style( 'optikit-editor-switcher-fixes', false, array(), OPTIKIT_VERSION );
		wp_enqueue_style( 'optikit-editor-switcher-fixes' );
		wp_add_inline_style( 'optikit-editor-switcher-fixes', $css );
	}

	/**
	 * CSS of the classic screen fixes for a WordPress version.
	 *
	 * @param string $wp_version WordPress version.
	 * @param bool   $rtl        Right-to-left admin.
	 * @return string
	 */
	public static function fixes_css( string $wp_version, bool $rtl ): string {
		/**
		 * Filters which classic editor screen fixes Editor Switcher prints.
		 *
		 * @param array<string, bool> $fixes  safari18 | wp70_publish => whether it is printed.
		 * @param string              $wp_version WordPress version.
		 */
		$fixes = (array) apply_filters(
			'optikit_editor_switcher_fixes',
			array(
				'safari18'     => true,
				'wp70_publish' => version_compare( $wp_version, '7.0', '>=' ) && version_compare( $wp_version, '7.0.1', '<' ),
			),
			$wp_version
		);
		$css   = '';
		if ( ! empty( $fixes['safari18'] ) ) {
			// Matches Safari only (the -webkit-full-page-media and :future hacks).
			$css .= '_::-webkit-full-page-media,_:future,:root #post-body #postbox-container-2{clear:' . ( $rtl ? 'right' : 'left' ) . '}';
		}
		if ( ! empty( $fixes['wp70_publish'] ) ) {
			$css .= '#major-publishing-actions{flex-wrap:wrap}';
		}
		return $css;
	}

	/**
	 * Profile: the user's default editor.
	 *
	 * @param mixed $user Profile user.
	 * @return void
	 */
	public function profile_field( $user ): void {
		if ( ! $user instanceof \WP_User || ! current_user_can( 'edit_user', $user->ID ) || ! user_can( $user, 'edit_posts' ) ) {
			return;
		}
		$lock = $this->lock( $user->ID );
		echo '<tr class="optikit-editor-default"><th scope="row">' . esc_html__( 'Default editor', 'optikit' ) . '</th><td>';
		if ( '' !== $lock ) {
			echo '<p class="description">' . esc_html( Choice::CLASSIC === $lock ? __( 'The classic editor is always used for this role.', 'optikit' ) : __( 'The block editor is always used for this role.', 'optikit' ) ) . '</p></td></tr>';
			return;
		}
		$current = Choice::valid( get_user_meta( $user->ID, self::USER_META, true ) );
		$options = array(
			''              => __( 'Site default', 'optikit' ),
			Choice::CLASSIC => __( 'Classic editor', 'optikit' ),
			Choice::BLOCK   => __( 'Block editor', 'optikit' ),
		);
		echo '<fieldset><legend class="screen-reader-text"><span>' . esc_html__( 'Default editor', 'optikit' ) . '</span></legend>';
		foreach ( $options as $value => $label ) {
			printf(
				'<label><input type="radio" name="optikit_editor" value="%1$s"%2$s /> %3$s</label><br />',
				esc_attr( $value ),
				checked( $current, $value, false ),
				esc_html( $label )
			);
		}
		echo '<p class="description">' . esc_html__( 'Posts open in this editor unless they contain blocks or were last edited in the other editor.', 'optikit' ) . '</p></fieldset></td></tr>';
	}

	/**
	 * Saves the user's default editor (profile form; WordPress checked the
	 * form nonce before this action, checked again here).
	 *
	 * @param mixed $user_id User id.
	 * @return void
	 */
	public function save_profile( $user_id ): void {
		$user_id = (int) $user_id;
		$nonce   = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( $user_id <= 0 || ! current_user_can( 'edit_user', $user_id ) || ! wp_verify_nonce( $nonce, 'update-user_' . $user_id ) || ! isset( $_POST['optikit_editor'] ) ) {
			return;
		}
		$editor = Choice::valid( sanitize_key( wp_unslash( $_POST['optikit_editor'] ) ) );
		if ( '' === $editor ) {
			delete_user_meta( $user_id, self::USER_META );
		} else {
			update_user_meta( $user_id, self::USER_META, $editor );
		}
	}

	/**
	 * Plugin deleted and data not kept: the remembered editors (the users'
	 * defaults are deleted by uninstall.php, user meta is network-wide).
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
		delete_metadata( 'post', 0, self::POST_META, '', true );
	}
}
