<?php
/**
 * Editor modules (ADR-0061): Editor Switcher, Classic Widgets, Block Editor
 * Cleanup and Remove Block CSS on Classic Pages, plus the `map` field type.
 *
 * Kept because these modules decide which editor opens every post and which
 * stylesheets every page gets: a regression opens posts full of blocks in the
 * classic editor (saving there can break them), ignores a role lock, fights
 * the Classic Editor plugin, hides the widgets OptiKit ships, or strips the
 * block styles from pages that need them. The cases pin: site / post type /
 * user / remembered / switch-link / role-lock choices through the real
 * `use_block_editor_for_post` filters, WooCommerce products listed only when
 * they support the block editor, row actions and the post state, the
 * block-content warning, the classic screen fixes per WordPress version,
 * the profile field, the stand-down and notice while Classic Editor or
 * Classic Widgets is active, the classic widget screens with the Jalali
 * widgets, each cleanup option on and off, and the CSS removal on and off
 * with the block-theme skip.
 *
 * Modules are booted directly with explicit settings; their hooks are removed
 * after each test. Turn these modules off on the test site first.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Editor\Native;
use Optikit\Editor\Overlap;

final class EditorModulesTest extends Test_Case {

	/**
	 * Booted module instances.
	 *
	 * @var array<int, object>
	 */
	private $booted = array();

	/**
	 * Objects to delete: list of [type, id].
	 *
	 * @var array<int, array{0: string, 1: int}>
	 */
	private $created = array();

	/**
	 * Saved superglobals.
	 *
	 * @var array<string, mixed>
	 */
	private $globals = array();

	/**
	 * Extra active plugins for the overlap tests.
	 *
	 * @var array<int, string>
	 */
	private $extra_plugins = array();

	protected function setUp(): void {
		parent::setUp();
		require_once ABSPATH . 'wp-admin/includes/post.php';
		require_once ABSPATH . 'wp-admin/includes/template.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
		require_once ABSPATH . 'wp-admin/includes/screen.php';
		$this->globals = array(
			'get'  => $_GET,
			'post' => $_POST,
		);
		$_GET  = array();
		$_POST = array();
		wp_set_current_user( 1 );
		add_filter( 'option_active_plugins', array( $this, 'active_plugins' ) );
	}

	protected function tearDown(): void {
		global $wp_filter;
		foreach ( $wp_filter as $hook => $filter ) {
			foreach ( $filter->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$object = is_array( $callback['function'] ) ? $callback['function'][0] : null;
					if ( in_array( $object, $this->booted, true ) ) {
						remove_filter( $hook, $callback['function'], $priority );
					}
				}
			}
		}
		remove_filter( 'use_widgets_block_editor', '__return_false', 100 );
		remove_filter( 'gutenberg_use_widgets_block_editor', '__return_false', 100 );
		remove_filter( 'should_load_remote_block_patterns', '__return_false' );
		remove_filter( 'option_active_plugins', array( $this, 'active_plugins' ) );
		remove_all_filters( 'optikit_editor_switcher_editor' );
		remove_all_filters( 'optikit_editor_switcher_fixes' );
		remove_all_filters( 'optikit_remove_block_css' );
		remove_all_filters( 'optikit_remove_block_css_handles' );
		remove_all_filters( 'sidebars_widgets' );
		remove_all_filters( 'stylesheet' );
		remove_all_filters( 'template' );
		if ( ! has_action( 'enqueue_block_editor_assets', 'wp_enqueue_editor_block_directory_assets' ) ) {
			add_action( 'enqueue_block_editor_assets', 'wp_enqueue_editor_block_directory_assets' );
		}
		foreach ( array_reverse( $this->created ) as $item ) {
			if ( 'post' === $item[0] ) {
				wp_delete_post( $item[1], true );
			} elseif ( 'user' === $item[0] ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
				wp_delete_user( $item[1] );
			}
		}
		delete_user_meta( 1, 'optikit_editor' );
		$_GET                      = $this->globals['get'];
		$_POST                     = $this->globals['post'];
		$GLOBALS['current_screen'] = null;
		$this->extra_plugins       = array();
		parent::tearDown();
	}

	/**
	 * Adds the test's extra plugins to the active plugins.
	 *
	 * @param mixed $plugins Active plugins.
	 * @return array<int, string>
	 */
	public function active_plugins( $plugins ): array {
		return array_merge( is_array( $plugins ) ? $plugins : array(), $this->extra_plugins );
	}

	/**
	 * Boots a module with settings (defaults for the rest).
	 *
	 * @param string               $id       Module id.
	 * @param array<string, mixed> $settings Settings.
	 * @return object
	 */
	private function boot( string $id, array $settings = array() ) {
		optikit()->registry()->load_catalogue();
		$meta = optikit()->registry()->get( $id );
		$this->assertIsArray( $meta );
		$this->assertFalse( optikit()->settings()->is_enabled( $id ), "Turn $id off on the test site before running these tests." );
		$values = array();
		foreach ( (array) $meta['settings'] as $key => $field ) {
			$values[ $key ] = \Optikit\Core\Fields::default_value( $field );
		}
		require_once $meta['file'];
		$class  = $meta['class'];
		$module = new $class( $meta, array_merge( $values, $settings ) );
		$module->boot();
		$this->booted[] = $module;
		return $module;
	}

	/**
	 * Creates a post.
	 *
	 * @param string $content Content.
	 * @param string $type    Post type.
	 * @return \WP_Post
	 */
	private function post( string $content = 'Plain text.', string $type = 'post' ): \WP_Post {
		$id              = (int) wp_insert_post(
			array(
				'post_title'   => 'Editor test',
				'post_content' => $content,
				'post_status'  => 'publish',
				'post_type'    => $type,
			)
		);
		$this->created[] = array( 'post', $id );
		$post            = get_post( $id );
		$this->assertInstanceOf( \WP_Post::class, $post );
		return $post;
	}

	/**
	 * Creates a user with a role and makes them current.
	 *
	 * @param string $role Role.
	 * @return int
	 */
	private function user( string $role ): int {
		$id              = (int) wp_insert_user(
			array(
				'user_login' => 'editor-test-' . wp_generate_password( 6, false ),
				'user_pass'  => wp_generate_password(),
				'role'       => $role,
			)
		);
		$this->created[] = array( 'user', $id );
		wp_set_current_user( $id );
		return $id;
	}

	/**
	 * Block post content.
	 *
	 * @return string
	 */
	private static function blocks(): string {
		return "<!-- wp:paragraph -->\n<p>Block text.</p>\n<!-- /wp:paragraph -->";
	}

	public function test_site_default_and_post_type_choice(): void {
		$post = $this->post();
		$page = $this->post( 'Plain page.', 'page' );
		$this->assertTrue( use_block_editor_for_post( $post ), 'WordPress default without the module' );
		$this->boot( 'editor-switcher' );
		$this->assertFalse( use_block_editor_for_post( $post ), 'site default: classic' );
		$this->assertFalse( use_block_editor_for_post( $page ) );
		$this->assertTrue( use_block_editor_for_post_type( 'post' ), 'the post type filter stays open while users may switch' );
		$this->tearDown();
		$this->setUp();
		$post = $this->post();
		$page = $this->post( 'Plain page.', 'page' );
		$this->boot(
			'editor-switcher',
			array(
				'default_editor' => 'classic',
				'post_types'     => array( 'page' => 'block' ),
			)
		);
		$this->assertFalse( use_block_editor_for_post( $post ) );
		$this->assertTrue( use_block_editor_for_post( $page ), 'per post type choice' );
		$this->tearDown();
		$this->setUp();
		$post = $this->post();
		$this->boot(
			'editor-switcher',
			array(
				'default_editor' => 'block',
				'allow_switch'   => false,
				'post_types'     => array( 'page' => 'classic' ),
			)
		);
		$this->assertTrue( use_block_editor_for_post( $post ) );
		$this->assertFalse( use_block_editor_for_post_type( 'page' ), 'without switching the post type filter decides too' );
		$this->assertTrue( use_block_editor_for_post_type( 'post' ) );
	}

	public function test_never_forces_the_block_editor(): void {
		add_filter( 'use_block_editor_for_post', '__return_false', 5 );
		try {
			$post = $this->post();
			$this->boot( 'editor-switcher', array( 'default_editor' => 'block' ) );
			$_GET['optikit-editor'] = 'block';
			$this->assertFalse( use_block_editor_for_post( $post ), 'another plugin said classic' );
		} finally {
			remove_filter( 'use_block_editor_for_post', '__return_false', 5 );
		}
	}

	public function test_woocommerce_product_only_when_block_capable(): void {
		if ( ! post_type_exists( 'product' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active.' );
		}
		$types = Native::block_post_types();
		$this->assertArrayHasKey( 'post', $types );
		$this->assertArrayHasKey( 'page', $types );
		$this->assertArrayNotHasKey( 'product', $types, 'WooCommerce keeps products in the classic editor' );
		$this->assertArrayNotHasKey( 'attachment', $types );
		$enable = static function ( $use, $type ) {
			return 'product' === $type ? true : $use;
		};
		add_filter( 'use_block_editor_for_post_type', $enable, 50, 2 );
		try {
			$this->assertArrayHasKey( 'product', Native::block_post_types(), 'listed once the block editor is enabled for products' );
			// The settings form lists the same rows.
			optikit()->registry()->load_catalogue();
			$meta     = (array) optikit()->registry()->get( 'editor-switcher' );
			$sections = \Optikit\Admin\Module_Settings::sections( 'editor-switcher', $meta, optikit()->settings() );
			$rows     = array();
			foreach ( $sections as $section ) {
				foreach ( $section['fields'] as $field ) {
					if ( 'post_types' === $field['key'] ) {
						$this->assertSame( 'map', $field['type'] );
						$rows = wp_list_pluck( $field['rows'], 'key' );
						$this->assertSame( array( 'default', 'classic', 'block' ), wp_list_pluck( $field['choices'], 'value' ) );
					}
				}
			}
			$this->assertContains( 'product', $rows );
			$this->assertContains( 'page', $rows );
		} finally {
			remove_filter( 'use_block_editor_for_post_type', $enable, 50 );
		}
		// While the module runs, the list still shows what is possible, not the module's own choice.
		$this->boot( 'editor-switcher', array( 'allow_switch' => false ) );
		$this->assertArrayHasKey( 'post', Native::block_post_types() );
	}

	public function test_switch_link_remember_and_user_default(): void {
		$post   = $this->post();
		$module = $this->boot( 'editor-switcher' );
		$this->assertFalse( use_block_editor_for_post( $post ) );
		$_GET['optikit-editor'] = 'block';
		$this->assertTrue( use_block_editor_for_post( $post ), 'switch link' );
		// Opening the block editor remembers it.
		apply_filters( 'block_editor_settings_all', array(), new \WP_Block_Editor_Context( array( 'post' => $post ) ) );
		$this->assertSame( 'block', get_post_meta( $post->ID, '_optikit_editor', true ) );
		$_GET = array();
		$this->assertTrue( use_block_editor_for_post( $post ), 'remembered' );
		// Opening the classic editor remembers that, and keeps a switch link's choice through the save redirect.
		$_GET['optikit-editor'] = 'classic';
		ob_start();
		do_action( 'edit_form_top', $post );
		$hidden = (string) ob_get_clean();
		$this->assertStringContainsString( 'name="optikit-editor" value="classic"', $hidden );
		$this->assertSame( 'classic', get_post_meta( $post->ID, '_optikit_editor', true ) );
		$_POST['optikit-editor'] = 'classic';
		$this->assertStringContainsString( 'optikit-editor=classic', (string) apply_filters( 'redirect_post_location', admin_url( 'post.php?post=1&action=edit' ), $post->ID ) );
		$_GET  = array();
		$_POST = array();
		$this->assertFalse( use_block_editor_for_post( $post ) );
		// The user's default applies to posts without a remembered editor.
		$fresh = $this->post();
		update_user_meta( 1, 'optikit_editor', 'block' );
		$this->assertTrue( use_block_editor_for_post( $fresh ) );
		$this->assertFalse( use_block_editor_for_post( $post ), 'remembered beats the profile' );
		$this->assertSame( 'block', $module->editor_for( $fresh ) );
		// Developer filter.
		add_filter(
			'optikit_editor_switcher_editor',
			static function () {
				return 'classic';
			}
		);
		$this->assertFalse( use_block_editor_for_post( $fresh ) );
	}

	public function test_remember_off_and_switching_off(): void {
		$post = $this->post();
		$this->boot( 'editor-switcher', array( 'remember' => false ) );
		apply_filters( 'block_editor_settings_all', array(), new \WP_Block_Editor_Context( array( 'post' => $post ) ) );
		$this->assertSame( '', get_post_meta( $post->ID, '_optikit_editor', true ), 'nothing remembered' );
		$this->tearDown();
		$this->setUp();
		$post = $this->post();
		$this->boot( 'editor-switcher', array( 'allow_switch' => false ) );
		$_GET['optikit-editor'] = 'block';
		$this->assertFalse( use_block_editor_for_post( $post ), 'switch links are ignored' );
		$this->assertFalse( has_filter( 'post_row_actions' ) && has_filter( 'post_row_actions', array( end( $this->booted ), 'row_actions' ) ), 'no row actions' );
		$this->assertSame( array( 'edit' => 'x' ), apply_filters( 'post_row_actions', array( 'edit' => 'x' ), $post ) );
	}

	public function test_posts_with_blocks_and_the_warning(): void {
		$blocks = $this->post( self::blocks() );
		$plain  = $this->post();
		$this->boot( 'editor-switcher' );
		$this->assertTrue( use_block_editor_for_post( $blocks ), 'a post with blocks opens in the block editor' );
		$this->assertFalse( use_block_editor_for_post( $plain ) );
		// Row actions: the other editor; the classic link of a post with blocks asks first.
		$actions = apply_filters( 'post_row_actions', array( 'edit' => '<a>Edit</a>', 'trash' => '<a>Trash</a>' ), $blocks );
		$this->assertSame( array( 'edit', 'optikit_edit_classic', 'trash' ), array_keys( $actions ) );
		$this->assertStringContainsString( 'optikit-editor=classic', $actions['optikit_edit_classic'] );
		$this->assertStringContainsString( 'data-optikit-blocks-warning="1"', $actions['optikit_edit_classic'] );
		$this->assertStringContainsString( 'Edit (Classic)', $actions['optikit_edit_classic'] );
		$actions = apply_filters( 'page_row_actions', array( 'edit' => '<a>Edit</a>' ), $plain );
		$this->assertArrayHasKey( 'optikit_edit_block', $actions );
		$this->assertStringNotContainsString( 'data-optikit-blocks-warning', $actions['optikit_edit_block'] );
		$this->assertSame( array( 'trash' => 'x' ), apply_filters( 'post_row_actions', array( 'trash' => 'x' ), $plain ), 'no Edit link, no switch link' );
		// Post state: only when the post opens in an editor other than the type's default.
		$this->assertSame( array( 'optikit-editor' => 'Block editor' ), apply_filters( 'display_post_states', array(), $blocks ) );
		$this->assertSame( array(), apply_filters( 'display_post_states', array(), $plain ) );
		// Classic screen of a post with blocks: a warning with a link to the block editor.
		$GLOBALS['post'] = $blocks;
		set_current_screen( 'post' );
		get_current_screen()->is_block_editor( false );
		ob_start();
		do_action( 'admin_notices' );
		$notice = (string) ob_get_clean();
		$this->assertStringContainsString( 'notice-warning', $notice );
		$this->assertStringContainsString( 'optikit-editor=block', $notice );
		$GLOBALS['post'] = $plain;
		ob_start();
		do_action( 'admin_notices' );
		$this->assertStringNotContainsString( 'notice-warning', (string) ob_get_clean() );
		unset( $GLOBALS['post'] );
	}

	public function test_classic_meta_box(): void {
		global $wp_meta_boxes;
		$post = $this->post();
		$this->boot( 'editor-switcher' );
		set_current_screen( 'post' );
		get_current_screen()->is_block_editor( false );
		$wp_meta_boxes = array();
		do_action( 'add_meta_boxes', 'post', $post );
		$this->assertArrayHasKey( 'optikit-editor-switcher', $wp_meta_boxes['post']['side']['default'] ?? array() );
		ob_start();
		$this->booted[0]->render_meta_box( $post );
		$this->assertStringContainsString( 'optikit-editor=block', (string) ob_get_clean() );
		$wp_meta_boxes = array();
	}

	public function test_role_lock(): void {
		$this->user( 'editor' );
		$post   = $this->post();
		$module = $this->boot(
			'editor-switcher',
			array(
				'default_editor' => 'block',
				'role_lock'      => array( 'editor' => 'classic' ),
			)
		);
		$_GET['optikit-editor'] = 'block';
		$this->assertFalse( use_block_editor_for_post( $post ), 'locked to classic, whatever the link says' );
		$this->assertFalse( use_block_editor_for_post_type( 'post' ) );
		$this->assertSame( array( 'edit' => 'x' ), apply_filters( 'post_row_actions', array( 'edit' => 'x' ), $post ), 'no switch for locked roles' );
		$this->assertFalse( $module->user_can_switch() );
		$blocks = $this->post( self::blocks() );
		$this->assertFalse( use_block_editor_for_post( $blocks ) );
		// Other roles are free.
		wp_set_current_user( 1 );
		$this->assertTrue( use_block_editor_for_post( $post ) );
		$this->assertTrue( $module->user_can_switch() );
		// The role list of the settings comes from the site.
		$this->assertArrayHasKey( 'editor', Native::roles() );
	}

	public function test_profile_field(): void {
		$module = $this->boot( 'editor-switcher' );
		$user   = get_userdata( 1 );
		$this->assertInstanceOf( \WP_User::class, $user );
		ob_start();
		do_action( 'personal_options', $user );
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( 'name="optikit_editor"', $html );
		$_POST = array(
			'_wpnonce'       => wp_create_nonce( 'update-user_1' ),
			'optikit_editor' => 'block',
		);
		do_action( 'personal_options_update', 1 );
		$this->assertSame( 'block', get_user_meta( 1, 'optikit_editor', true ) );
		$_POST['optikit_editor'] = '';
		do_action( 'personal_options_update', 1 );
		$this->assertSame( '', get_user_meta( 1, 'optikit_editor', true ) );
		$_POST = array(
			'_wpnonce'       => 'forged',
			'optikit_editor' => 'block',
		);
		do_action( 'personal_options_update', 1 );
		$this->assertSame( '', get_user_meta( 1, 'optikit_editor', true ), 'a bad nonce changes nothing' );
		// A locked user sees the lock instead of the choice.
		$this->tearDown();
		$this->setUp();
		$this->boot( 'editor-switcher', array( 'role_lock' => array( 'administrator' => 'block' ) ) );
		ob_start();
		do_action( 'personal_options', get_userdata( 1 ) );
		$html = (string) ob_get_clean();
		$this->assertStringNotContainsString( 'name="optikit_editor"', $html );
		$this->assertStringContainsString( 'block editor is always used', $html );
		unset( $module );
	}

	public function test_switch_link_survives_the_save_redirect(): void {
		$this->boot( 'editor-switcher', array( 'remember' => false ) );
		$location = admin_url( 'post.php?post=5&action=edit&message=1' );
		$this->assertSame( $location, apply_filters( 'redirect_post_location', $location, 5 ), 'nothing posted: unchanged' );
		$_POST['optikit-editor'] = 'classic';
		$this->assertStringContainsString( 'optikit-editor=classic', (string) apply_filters( 'redirect_post_location', $location, 5 ), 'back to the classic editor after saving' );
		$_POST['optikit-editor'] = 'block';
		$this->assertSame( $location, apply_filters( 'redirect_post_location', $location, 5 ), 'only the classic choice is carried' );
		$_POST['optikit-editor'] = '<script>';
		$this->assertSame( $location, apply_filters( 'redirect_post_location', $location, 5 ), 'junk ignored' );
	}

	public function test_classic_screen_fixes_by_version(): void {
		$class = 'Optikit\\Modules\\Editor_Switcher';
		$this->boot( 'editor-switcher' );
		$this->assertStringContainsString( '#major-publishing-actions{flex-wrap:wrap}', $class::fixes_css( '7.0', false ) );
		$this->assertStringNotContainsString( 'flex-wrap', $class::fixes_css( '7.0.1', false ), 'fixed in 7.0.1' );
		$this->assertStringNotContainsString( 'flex-wrap', $class::fixes_css( '7.2', false ) );
		$this->assertStringNotContainsString( 'flex-wrap', $class::fixes_css( '6.9', false ) );
		$this->assertStringContainsString( 'clear:left', $class::fixes_css( '7.2', false ) );
		$this->assertStringContainsString( 'clear:right', $class::fixes_css( '7.2', true ), 'RTL' );
		add_filter(
			'optikit_editor_switcher_fixes',
			static function () {
				return array();
			}
		);
		$this->assertSame( '', $class::fixes_css( '7.0', false ) );
	}

	public function test_classic_editor_plugin_makes_it_stand_down(): void {
		$this->assertSame( array( 'classic-editor' => 'Classic Editor' ), Overlap::active( 'editor-switcher', array( 'classic-editor/classic-editor.php', 'hello.php' ) ) );
		$this->assertSame( array( 'disable-gutenberg' => 'Disable Gutenberg' ), Overlap::active( 'classic-widgets', array( 'disable-gutenberg/disable-gutenberg.php' ) ) );
		$this->assertSame( array(), Overlap::active( 'classic-widgets', array( 'classic-editor/classic-editor.php' ) ) );
		$this->extra_plugins = array( 'classic-editor/classic-editor.php' );
		$post                = $this->post();
		$module              = $this->boot( 'editor-switcher' );
		$this->assertFalse( has_filter( 'use_block_editor_for_post', array( $module, 'filter_post' ) ), 'no double filtering' );
		$this->assertFalse( has_filter( 'post_row_actions', array( $module, 'row_actions' ) ) );
		$this->assertTrue( use_block_editor_for_post( $post ), 'the other plugin (not loaded here) decides' );
		// Card note (also while off) and the notice for administrators on the Dashboard, dismissible for good.
		optikit()->registry()->load_catalogue();
		$card = \Optikit\Admin\Tabs\Modules_Tab::card( (array) optikit()->registry()->get( 'editor-switcher' ), false );
		$this->assertIsArray( $card );
		$this->assertStringContainsString( 'Classic Editor', $card['note'] );
		$this->assertStringContainsString( 'stands down', $card['note'] );
		delete_user_meta( 1, Overlap::meta_key( 'editor-switcher' ) );
		set_current_screen( 'dashboard' );
		$this->assertTrue( Overlap::should_show( 'editor-switcher' ) );
		ob_start();
		Overlap::notice( 'editor-switcher' );
		$this->assertStringContainsString( 'data-optikit-notice="editor-switcher-overlap"', (string) ob_get_clean() );
		set_current_screen( 'edit-post' );
		$this->assertFalse( Overlap::should_show( 'editor-switcher' ) );
		set_current_screen( 'dashboard' );
		wp_set_current_user( 0 );
		$this->assertFalse( Overlap::should_show( 'editor-switcher' ) );
		wp_set_current_user( 1 );
		$request = new \WP_REST_Request( 'POST', '/optikit/v1/notices/editor-switcher-overlap/dismiss' );
		$this->assertSame( 200, rest_do_request( $request )->get_status() );
		$this->assertFalse( Overlap::should_show( 'editor-switcher' ) );
		$this->assertTrue( Overlap::should_show( 'classic-widgets' ) === false, 'Classic Widgets has nothing to say about Classic Editor' );
		delete_user_meta( 1, Overlap::meta_key( 'editor-switcher' ) );
		// Nothing is deactivated.
		$this->assertContains( 'classic-editor/classic-editor.php', (array) get_option( 'active_plugins' ) );
	}

	public function test_classic_widgets_and_jalali_widgets(): void {
		$this->assertTrue( wp_use_widgets_block_editor(), 'block widgets by default (theme supports widgets)' );
		$module = $this->boot( 'classic-widgets' );
		$this->assertFalse( wp_use_widgets_block_editor(), 'classic widgets screen and Customizer' );
		$this->assertFalse( apply_filters( 'gutenberg_use_widgets_block_editor', true ) );
		// OptiKit's Jalali widgets register and render as classic widgets.
		foreach ( array( 'jalali-calendar-widget', 'jalali-archives' ) as $id ) {
			optikit()->registry()->load_catalogue();
			$meta = (array) optikit()->registry()->get( $id );
			require_once $meta['file'];
			$values = array();
			foreach ( (array) $meta['settings'] as $key => $field ) {
				$values[ $key ] = \Optikit\Core\Fields::default_value( $field );
			}
			$class  = $meta['class'];
			$widget = new $class( $meta, $values );
			$widget->register_widget();
		}
		global $wp_widget_factory;
		foreach ( array( 'Optikit\\Modules\\Jalali_Calendar_Widget_Widget', 'Optikit\\Modules\\Jalali_Archives_Widget' ) as $class ) {
			$this->assertArrayHasKey( $class, $wp_widget_factory->widgets );
			$instance = $wp_widget_factory->widgets[ $class ];
			ob_start();
			$instance->form( array() );
			$form = (string) ob_get_clean();
			$this->assertStringContainsString( '<input', $form, $class . ' has a classic settings form' );
			ob_start();
			$instance->widget(
				array(
					'before_widget' => '<section class="w">',
					'after_widget'  => '</section>',
					'before_title'  => '<h2>',
					'after_title'   => '</h2>',
				),
				array()
			);
			$this->assertStringContainsString( '<section class="w">', (string) ob_get_clean(), $class . ' renders' );
		}
		unset( $module );
	}

	public function test_classic_widgets_stands_down(): void {
		$this->extra_plugins = array( 'classic-widgets/classic-widgets.php' );
		$this->boot( 'classic-widgets' );
		$this->assertFalse( has_filter( 'use_widgets_block_editor', '__return_false' ) );
		optikit()->registry()->load_catalogue();
		$card = \Optikit\Admin\Tabs\Modules_Tab::card( (array) optikit()->registry()->get( 'classic-widgets' ), true );
		$this->assertIsArray( $card );
		$this->assertStringContainsString( 'Classic Widgets', $card['note'] );
	}

	public function test_block_editor_cleanup_options(): void {
		$this->boot( 'block-editor-cleanup', array( 'code_editor_admins' => true ) );
		$this->assertFalse( apply_filters( 'should_load_remote_block_patterns', true ), 'remote patterns' );
		$this->assertFalse( has_action( 'enqueue_block_editor_assets', 'wp_enqueue_editor_block_directory_assets' ), 'Block Directory' );
		$settings = apply_filters( 'block_editor_settings_all', array( 'codeEditingEnabled' => true ), new \WP_Block_Editor_Context() );
		$this->assertFalse( $settings['enableOpenverseMediaCategory'], 'Openverse' );
		$this->assertTrue( $settings['codeEditingEnabled'], 'administrators keep the Code editor' );
		$this->user( 'editor' );
		$settings = apply_filters( 'block_editor_settings_all', array( 'codeEditingEnabled' => true ), new \WP_Block_Editor_Context() );
		$this->assertFalse( $settings['codeEditingEnabled'], 'editors lose it' );
		// The fullscreen default script only on post editor screens.
		$class = 'Optikit\\Modules\\Block_Editor_Cleanup';
		set_current_screen( 'post' );
		get_current_screen()->is_block_editor( true );
		$this->assertTrue( $class::is_post_editor( 'post.php' ) );
		$this->assertFalse( $class::is_post_editor( 'site-editor.php' ) );
		get_current_screen()->is_block_editor( false );
		$this->assertFalse( $class::is_post_editor( 'post.php' ), 'classic editor' );
	}

	public function test_block_editor_cleanup_options_off(): void {
		$this->boot(
			'block-editor-cleanup',
			array(
				'no_fullscreen'      => false,
				'no_block_directory' => false,
				'no_remote_patterns' => false,
				'no_openverse'       => false,
				'code_editor_admins' => false,
			)
		);
		$this->assertTrue( apply_filters( 'should_load_remote_block_patterns', true ) );
		$this->assertNotFalse( has_action( 'enqueue_block_editor_assets', 'wp_enqueue_editor_block_directory_assets' ) );
		$this->user( 'editor' );
		$settings = apply_filters( 'block_editor_settings_all', array( 'codeEditingEnabled' => true ), new \WP_Block_Editor_Context() );
		$this->assertTrue( $settings['codeEditingEnabled'] );
		$this->assertArrayNotHasKey( 'enableOpenverseMediaCategory', $settings );
	}

	/**
	 * Uses a theme for this test without saving it.
	 *
	 * @param string $theme Theme slug.
	 * @return void
	 */
	private function theme( string $theme ): void {
		if ( ! wp_get_theme( $theme )->exists() ) {
			$this->markTestSkipped( "Theme $theme is not installed." );
		}
		$set = static function () use ( $theme ) {
			return $theme;
		};
		add_filter( 'stylesheet', $set );
		add_filter( 'template', $set );
		// No widgets unless a test adds them (a fresh site has block widgets in its sidebar).
		add_filter( 'sidebars_widgets', array( $this, 'no_widgets' ) );
	}

	/**
	 * Empty widget areas (test filter).
	 *
	 * @return array<string, array<int, string>>
	 */
	public function no_widgets(): array {
		return array( 'wp_inactive_widgets' => array() );
	}

	/**
	 * A block widget in the first widget area (test filter).
	 *
	 * @return array<string, array<int, string>>
	 */
	public function block_widget(): array {
		return array(
			'wp_inactive_widgets' => array(),
			'sidebar-1'           => array( 'block-9001' ),
		);
	}

	/**
	 * Shows a post as the main query and returns the enqueued block styles
	 * after the module ran.
	 *
	 * @param \WP_Post $post Post.
	 * @return array<int, string>
	 */
	private function styles_on( \WP_Post $post ): array {
		query_posts(
			array(
				'p'         => $post->ID,
				'post_type' => $post->post_type,
			)
		);
		$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
		$handles                 = array( 'wp-block-library', 'global-styles', 'classic-theme-styles' );
		foreach ( $handles as $handle ) {
			wp_register_style( $handle, false, array(), '1' );
			wp_enqueue_style( $handle );
		}
		foreach ( $this->booted as $module ) {
			if ( method_exists( $module, 'dequeue' ) ) {
				$module->dequeue();
			}
		}
		$left = array();
		foreach ( $handles as $handle ) {
			if ( wp_style_is( $handle, 'enqueued' ) ) {
				$left[] = $handle;
			}
			wp_dequeue_style( $handle );
		}
		wp_reset_query();
		return $left;
	}

	public function test_block_css_removed_on_classic_pages_only(): void {
		$this->theme( 'twentytwentyone' );
		$this->assertFalse( wp_is_block_theme() );
		$plain  = $this->post();
		$blocks = $this->post( self::blocks() );
		$this->boot( 'remove-block-css' );
		$this->assertSame( array(), $this->styles_on( $plain ), 'removed on a page without blocks' );
		$this->assertSame( array( 'wp-block-library', 'global-styles', 'classic-theme-styles' ), $this->styles_on( $blocks ), 'kept on a page with blocks' );
		// Block widgets need the styles too.
		remove_filter( 'sidebars_widgets', array( $this, 'no_widgets' ) );
		add_filter( 'sidebars_widgets', array( $this, 'block_widget' ) );
		$this->booted = array();
		$this->boot( 'remove-block-css' );
		$this->assertCount( 3, $this->styles_on( $plain ), 'kept with block widgets' );
	}

	public function test_block_css_filters_and_module_off(): void {
		$this->theme( 'twentytwentyone' );
		$plain = $this->post();
		$this->assertSame( array( 'wp-block-library', 'global-styles', 'classic-theme-styles' ), $this->styles_on( $plain ), 'module off: nothing removed' );
		$this->boot( 'remove-block-css' );
		add_filter(
			'optikit_remove_block_css_handles',
			static function () {
				return array( 'global-styles' );
			}
		);
		$this->assertSame( array( 'wp-block-library', 'classic-theme-styles' ), $this->styles_on( $plain ), 'handles filter' );
		$this->tearDown();
		$this->setUp();
		$this->theme( 'twentytwentyone' );
		$plain = $this->post();
		$this->boot( 'remove-block-css' );
		add_filter( 'optikit_remove_block_css', '__return_false' );
		$this->assertCount( 3, $this->styles_on( $plain ), 'decision filter' );
	}

	public function test_block_css_kept_on_block_themes(): void {
		$this->theme( 'twentytwentyfive' );
		$this->assertTrue( wp_is_block_theme() );
		$plain = $this->post();
		$this->boot( 'remove-block-css' );
		add_filter( 'optikit_remove_block_css', '__return_true' );
		$this->assertCount( 3, $this->styles_on( $plain ), 'block themes always keep them' );
		optikit()->registry()->load_catalogue();
		$card = \Optikit\Admin\Tabs\Modules_Tab::card( (array) optikit()->registry()->get( 'remove-block-css' ), true );
		$this->assertIsArray( $card );
		$this->assertStringContainsString( 'block theme', $card['note'] );
	}

	public function test_map_field_type(): void {
		$field = array(
			'type'    => 'map',
			'choices' => array( 'default', 'classic', 'block' ),
			'keys'    => array( Native::class, 'block_post_types' ),
		);
		$this->assertSame(
			array(
				'post'    => 'classic',
				'my_type' => 'block',
			),
			\Optikit\Core\Fields::sanitize(
				array(
					'post'     => 'classic',
					'my_type'  => 'block',
					'Bad Key'  => 'block',
					'page'     => 'sideways',
					'portfoli' => array( 'block' ),
				),
				$field
			),
			'keys checked for shape only, values against the choices'
		);
		$this->assertSame( array(), \Optikit\Core\Fields::sanitize( 'nope', $field ) );
		$this->assertSame( array(), \Optikit\Core\Fields::default_value( $field ) );
		$this->assertArrayHasKey( 'post', \Optikit\Core\Fields::map_keys( $field ) );
		$normalized = \Optikit\Core\Fields::normalize_schema( array( 'x' => array( 'type' => 'map', 'keys' => 'not_a_function_xyz' ) ) );
		$this->assertArrayNotHasKey( 'keys', $normalized['x'] );
		// Saved through the module REST route like any other field.
		optikit()->settings()->set_enabled( 'editor-switcher', true );
		try {
			$request = new \WP_REST_Request( 'POST', '/optikit/v1/modules/editor-switcher' );
			$request->set_param(
				'settings',
				array(
					'post_types' => array( 'page' => 'block' ),
					'role_lock'  => array( 'author' => 'classic' ),
				)
			);
			$response = rest_do_request( $request );
			$this->assertSame( 200, $response->get_status() );
			$saved = optikit()->settings()->module_settings( 'editor-switcher', (array) ( (array) optikit()->registry()->get( 'editor-switcher' ) )['settings'] );
			$this->assertSame( array( 'page' => 'block' ), $saved['post_types'] );
			$this->assertSame( array( 'author' => 'classic' ), $saved['role_lock'] );
		} finally {
			optikit()->settings()->set_enabled( 'editor-switcher', false );
		}
	}
}
