<?php
/**
 * Classic Editor Toolbar (R155–R160, ADR-0063).
 *
 * Kept because this module injects third-party JavaScript (vendored official
 * TinyMCE plugins) into every classic editor and edits WordPress's toolbar
 * and editor settings: a regression loads plugins built for another TinyMCE
 * version (the editor breaks), drops or reorders other plugins' buttons,
 * turns off HTML verification or lets base64 images into posts, leaks into
 * the Classic block, teeny editors or the front end, or fights another
 * toolbar plugin. The version test is the early warning the owner asked for:
 * it fails as soon as WordPress ships another TinyMCE, so the plugins are
 * re-vendored (`php tools/vendor-tinymce.php --vendor --version=X.Y.Z`)
 * before a release.
 *
 * The module is booted directly with explicit settings; its hooks are
 * removed after each test.
 *
 * @package Optikit
 */

namespace Optikit\Tests;

use Optikit\Editor\Overlap;
use Optikit\Editor\Toolbar;

final class ClassicEditorToolbarTest extends Test_Case {

	/**
	 * Booted module instances.
	 *
	 * @var array<int, object>
	 */
	private $booted = array();

	/**
	 * Extra active plugins for the overlap test.
	 *
	 * @var array<int, string>
	 */
	private $extra_plugins = array();

	/**
	 * Saved $tinymce_version.
	 *
	 * @var string
	 */
	private $tinymce_version = '';

	/**
	 * WordPress's default row 2 (class-wp-editor.php, desktop).
	 */
	const WP_ROW2 = array( 'strikethrough', 'hr', 'forecolor', 'pastetext', 'removeformat', 'charmap', 'outdent', 'indent', 'undo', 'redo', 'wp_help' );

	protected function setUp(): void {
		parent::setUp();
		require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
		require_once ABSPATH . 'wp-admin/includes/screen.php';
		$this->tinymce_version = (string) $GLOBALS['tinymce_version'];
		wp_set_current_user( 1 );
		set_current_screen( 'post' );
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
		remove_filter( 'option_active_plugins', array( $this, 'active_plugins' ) );
		remove_all_filters( 'optikit_classic_toolbar_load_plugins' );
		remove_all_filters( 'optikit_classic_toolbar_applies' );
		$GLOBALS['tinymce_version'] = $this->tinymce_version;
		$GLOBALS['current_screen']  = null;
		$this->extra_plugins        = array();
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
	 * Module metadata.
	 *
	 * @return array<string, mixed>
	 */
	private function meta(): array {
		optikit()->registry()->load_catalogue();
		$meta = optikit()->registry()->get( 'classic-editor-toolbar' );
		$this->assertIsArray( $meta );
		return $meta;
	}

	/**
	 * Boots the module with settings (defaults for the rest).
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return \Optikit\Modules\Classic_Editor_Toolbar
	 */
	private function boot( array $settings = array() ) {
		$meta   = $this->meta();
		$values = array();
		foreach ( (array) $meta['settings'] as $key => $field ) {
			$values[ $key ] = \Optikit\Core\Fields::default_value( $field );
		}
		require_once $meta['file'];
		$module = new \Optikit\Modules\Classic_Editor_Toolbar( $meta, array_merge( $values, $settings ) );
		$module->boot();
		$this->booted[] = $module;
		return $module;
	}

	/**
	 * The vendored manifest.
	 *
	 * @return array<string, mixed>
	 */
	private static function manifest(): array {
		return (array) json_decode( (string) file_get_contents( OPTIKIT_PATH . 'modules/classic-editor-toolbar/tinymce/manifest.json' ), true );
	}

	public function test_vendored_version_matches_wordpress_tinymce(): void {
		$manifest = self::manifest();
		$this->assertSame( Toolbar::VENDORED, $manifest['version'], 'Toolbar::VENDORED and manifest.json disagree.' );
		$js = (string) file_get_contents( ABSPATH . WPINC . '/js/tinymce/tinymce.min.js' );
		$this->assertSame( 1, preg_match( '/majorVersion:"(\d+)",minorVersion:"(\d+)\.(\d+)"/', $js, $m ) );
		$bundled = $m[1] . '.' . $m[2] . '.' . $m[3];
		$this->assertSame( $bundled, Toolbar::wp_version(), '$tinymce_version and tinymce.min.js disagree.' );
		$this->assertSame(
			Toolbar::VENDORED,
			$bundled,
			"WordPress now bundles TinyMCE $bundled; the Classic Editor Toolbar vendors " . Toolbar::VENDORED . '. Re-vendor with: php tools/vendor-tinymce.php --vendor --version=' . $bundled . ' (and update Toolbar::VENDORED). Until then the module loads no vendored plugin when major.minor differs.'
		);
		// WordPress's own copies of plugins both ship are the same npm build.
		foreach ( (array) $manifest['shared'] as $plugin => $sha ) {
			$this->assertSame( $sha, hash_file( 'sha256', ABSPATH . WPINC . '/js/tinymce/plugins/' . $plugin . '/plugin.min.js' ), "$plugin differs from the npm build" );
		}
	}

	public function test_vendored_files_match_the_manifest(): void {
		$manifest = self::manifest();
		$this->assertSame( 'LGPL-2.1', $manifest['license'] );
		$dir = OPTIKIT_PATH . 'modules/classic-editor-toolbar/tinymce/';
		foreach ( (array) $manifest['files'] as $file => $sha ) {
			$this->assertSame( $sha, hash_file( 'sha256', $dir . $file ), $file );
		}
		foreach ( Toolbar::vendored( Toolbar::feature_ids() ) as $id ) {
			$this->assertArrayHasKey( 'plugins/' . Toolbar::FEATURES[ $id ]['plugin'] . '/plugin.min.js', $manifest['files'], $id );
		}
		$this->assertStringContainsString( 'GNU LESSER GENERAL PUBLIC LICENSE', (string) file_get_contents( $dir . 'license.txt' ) );
	}

	public function test_version_parsing_and_guard(): void {
		$this->assertSame( '4.9.11', Toolbar::wp_version( '49110-20250317' ) );
		$this->assertSame( '4.9.6', Toolbar::wp_version( '4960-20180123' ) );
		$this->assertSame( Toolbar::file_version(), Toolbar::wp_version( 'garbage' ), 'unknown format: read from tinymce.min.js' );
		$this->assertTrue( Toolbar::compatible( '4.9.9' ) );
		$this->assertFalse( Toolbar::compatible( '5.0.0' ) );
		$this->assertFalse( Toolbar::compatible( '4.8.5' ) );
		$this->assertFalse( Toolbar::compatible( '' ) );
		add_filter( 'optikit_classic_toolbar_load_plugins', '__return_true' );
		$this->assertTrue( Toolbar::compatible( '5.0.0' ), 'filterable' );
	}

	public function test_mismatch_loads_no_vendored_plugin_but_keeps_core_buttons(): void {
		$GLOBALS['tinymce_version'] = '50000-20300101';
		$module                     = $this->boot( array( 'preset' => 'full' ) );
		$this->assertSame( array(), (array) apply_filters( 'mce_external_plugins', array(), 'content' ) );
		$row3 = (array) apply_filters( 'mce_buttons_3', array(), 'content' );
		$this->assertSame( array( 'fontselect', 'fontsizeselect', 'wp_page' ), $row3 );
		$this->assertNotContains( 'table', $row3 );
		$this->assertContains( 'directionality', (array) apply_filters( 'tiny_mce_plugins', array(), 'content' ), 'WordPress ships directionality itself' );
		$card = \Optikit\Admin\Tabs\Modules_Tab::card( $this->meta(), true );
		$this->assertIsArray( $card );
		$this->assertStringContainsString( '5.0.0', $card['note'] );
		$this->assertStringContainsString( Toolbar::VENDORED, $card['note'] );
		$GLOBALS['tinymce_version'] = $this->tinymce_version;
		$card                       = \Optikit\Admin\Tabs\Modules_Tab::card( $this->meta(), true );
		$this->assertTrue( null === $card || ! isset( $card['note'] ), 'no note while the versions match' );
		$this->assertContains( 'table', $module->features() );
	}

	public function test_settings_presets_and_custom(): void {
		$meta     = $this->meta();
		$settings = optikit()->settings();
		$defaults = array();
		foreach ( (array) $meta['settings'] as $key => $field ) {
			$defaults[ $key ] = \Optikit\Core\Fields::default_value( $field );
		}
		$this->assertSame( 'standard', $defaults['preset'] );
		$this->assertTrue( $defaults['show_rows'] );
		$this->assertSame( 'content', $defaults['scope'] );
		$saved = $settings->update_module_settings(
			'classic-editor-toolbar',
			(array) $meta['settings'],
			array(
				'preset'   => 'custom',
				'features' => array( 'table', 'bootstrap', 'fontawesome', 'template', 'searchreplace' ),
				'scope'    => 'everywhere',
			)
		);
		$this->assertSame( array( 'table', 'searchreplace' ), $saved['features'], 'unknown features (Bootstrap, Font Awesome, templates) are dropped' );
		$this->assertSame( 'content', $saved['scope'] );
		$this->assertSame( Toolbar::PRESETS['minimal'], Toolbar::features( 'minimal' ) );
		$this->assertSame( Toolbar::feature_ids(), Toolbar::features( 'full' ) );
		$this->assertSame( Toolbar::PRESETS['standard'], Toolbar::features( 'nonsense' ) );
		$this->assertSame( array( 'table', 'searchreplace' ), Toolbar::features( 'custom', array( 'searchreplace', 'table' ) ) );
		foreach ( Toolbar::PRESETS as $list ) {
			$this->assertSame( array(), array_diff( $list, Toolbar::feature_ids() ) );
		}
		$this->assertSame( array( 'admin' ), $meta['contexts'], 'never boots on the front end' );
	}

	public function test_buttons_are_appended_and_others_kept(): void {
		$module = $this->boot( array( 'preset' => 'full' ) );
		$row2   = (array) apply_filters( 'mce_buttons_2', array_merge( self::WP_ROW2, array( 'other_plugin_btn' ) ), 'content' );
		$this->assertSame( array( 'strikethrough', 'hr', 'forecolor', 'backcolor', 'pastetext', 'removeformat', 'charmap', 'outdent', 'indent', 'undo', 'redo', 'underline', 'alignjustify', 'subscript', 'superscript', 'ltr', 'rtl', 'wp_help', 'other_plugin_btn' ), $row2 );
		// Existing buttons keep their relative order; nothing is removed.
		$this->assertSame( array_merge( self::WP_ROW2, array( 'other_plugin_btn' ) ), array_values( array_intersect( $row2, array_merge( self::WP_ROW2, array( 'other_plugin_btn' ) ) ) ) );
		$row3 = (array) apply_filters( 'mce_buttons_3', array( 'their_btn', 'table' ), 'content' );
		$this->assertSame( array( 'their_btn', 'table' ), array_slice( $row3, 0, 2 ), 'other plugins first, their table kept' );
		$this->assertSame( 1, count( array_keys( $row3, 'table', true ) ) );
		$this->assertContains( 'searchreplace', $row3 );
		$this->assertContains( 'print', $row3 );
		// A button another plugin put on row 4 wins over ours.
		$init = (array) apply_filters(
			'tiny_mce_before_init',
			array(
				'toolbar1' => 'bold',
				'toolbar2' => implode( ',', $row2 ),
				'toolbar3' => implode( ',', $row3 ),
				'toolbar4' => 'print,their_row4',
			),
			'content'
		);
		$this->assertNotContains( 'print', explode( ',', $init['toolbar3'] ) );
		$this->assertSame( 'print,their_row4', $init['toolbar4'] );
		$this->assertInstanceOf( \Optikit\Modules\Classic_Editor_Toolbar::class, $module );
	}

	public function test_rtl_screens_keep_the_direction_pair(): void {
		global $wp_locale;
		$this->boot();
		$row2 = (array) apply_filters( 'mce_buttons_2', self::WP_ROW2, 'content' );
		$this->assertContains( 'rtl', $row2 );
		$direction              = $wp_locale->text_direction;
		$wp_locale->text_direction = 'rtl';
		try {
			// WordPress's _mce_set_direction() adds "ltr" to row 1 on RTL screens (priority 10).
			$init = (array) apply_filters(
				'tiny_mce_before_init',
				array(
					'toolbar1' => 'bold,italic',
					'toolbar2' => implode( ',', $row2 ),
					'plugins'  => 'lists',
				),
				'content'
			);
			$this->assertSame( 'bold,italic,ltr,rtl', $init['toolbar1'] );
			$this->assertNotContains( 'ltr', explode( ',', $init['toolbar2'] ) );
			$this->assertNotContains( 'rtl', explode( ',', $init['toolbar2'] ) );
			// Editors the module does not change keep the directionality WordPress needs there.
			$core = (array) apply_filters( 'tiny_mce_plugins', array( 'lists' ), 'content' );
			$init = (array) apply_filters(
				'tiny_mce_before_init',
				array(
					'toolbar1' => 'bold',
					'plugins'  => implode( ',', $core ),
				),
				'excerpt'
			);
			$this->assertContains( 'directionality', explode( ',', $init['plugins'] ) );
		} finally {
			$wp_locale->text_direction = $direction;
		}
	}

	public function test_minimal_preset_rows(): void {
		$this->boot( array( 'preset' => 'minimal' ) );
		$this->assertSame( array( 'strikethrough', 'hr', 'forecolor', 'backcolor', 'pastetext', 'removeformat', 'charmap', 'outdent', 'indent', 'undo', 'redo', 'underline', 'alignjustify', 'wp_help' ), (array) apply_filters( 'mce_buttons_2', self::WP_ROW2, 'content' ) );
		$this->assertSame( array( 'table', 'searchreplace' ), (array) apply_filters( 'mce_buttons_3', array(), 'content' ) );
		$plugins = (array) apply_filters( 'mce_external_plugins', array(), 'content' );
		$this->assertSame( array( 'advlist', 'table', 'searchreplace' ), array_keys( $plugins ) );
		$this->assertNotContains( 'directionality', (array) apply_filters( 'tiny_mce_plugins', array(), 'content' ) );
	}

	public function test_plugin_registration_points_at_vendored_files(): void {
		$this->boot( array( 'preset' => 'full' ) );
		$plugins = (array) apply_filters( 'mce_external_plugins', array( 'table' => 'https://example.com/other-table.js' ), 'content' );
		$this->assertSame( 'https://example.com/other-table.js', $plugins['table'], 'another plugin\'s registration is kept' );
		foreach ( Toolbar::vendored( Toolbar::feature_ids() ) as $id ) {
			$name = Toolbar::FEATURES[ $id ]['plugin'];
			$this->assertArrayHasKey( $name, $plugins );
			if ( 'table' === $name ) {
				continue;
			}
			$this->assertStringStartsWith( plugins_url( 'modules/classic-editor-toolbar/tinymce/plugins/' . $name . '/plugin.min.js', OPTIKIT_FILE ), $plugins[ $name ] );
			$this->assertFileExists( OPTIKIT_PATH . 'modules/classic-editor-toolbar/tinymce/plugins/' . $name . '/plugin.min.js' );
		}
		$this->assertContains( 'directionality', (array) apply_filters( 'tiny_mce_plugins', array( 'lists' ), 'content' ) );
	}

	public function test_editor_scope(): void {
		$this->boot();
		$this->assertSame( self::WP_ROW2, (array) apply_filters( 'mce_buttons_2', self::WP_ROW2, 'excerpt' ), 'other editors unchanged by default' );
		$this->assertSame( self::WP_ROW2, (array) apply_filters( 'mce_buttons_2', self::WP_ROW2, 'classic-block' ), 'never the Classic block' );
		$this->assertSame( array(), (array) apply_filters( 'mce_external_plugins', array(), 'classic-block' ) );
		$this->assertSame( array( 'lists' ), (array) apply_filters( 'teeny_mce_plugins', array( 'lists' ), 'content' ), 'teeny editors untouched' );
		// The page's external plugins are stripped from editors that do not apply.
		$external = (array) apply_filters( 'mce_external_plugins', array( 'theirs' => 'https://example.com/theirs.js' ), 'content' );
		$core     = (array) apply_filters( 'tiny_mce_plugins', array( 'lists' ), 'content' );
		$init     = (array) apply_filters(
			'tiny_mce_before_init',
			array(
				'external_plugins' => wp_json_encode( $external ),
				'plugins'          => implode( ',', $core ),
			),
			'excerpt'
		);
		$this->assertSame( array( 'theirs' => 'https://example.com/theirs.js' ), json_decode( $init['external_plugins'], true ) );
		$this->assertSame( 'lists', $init['plugins'] );
		$this->assertArrayNotHasKey( 'paste_data_images', $init );
		// Front end (is_admin() false): nothing.
		$GLOBALS['current_screen'] = null;
		$this->assertSame( self::WP_ROW2, (array) apply_filters( 'mce_buttons_2', self::WP_ROW2, 'content' ) );
		set_current_screen( 'post' );
		// Admin scope: every full editor in the admin, still never the Classic block.
		$this->boot( array( 'scope' => 'admin' ) );
		$this->assertContains( 'underline', (array) apply_filters( 'mce_buttons_2', self::WP_ROW2, 'excerpt' ) );
		$this->assertNotContains( 'underline', (array) apply_filters( 'mce_buttons_2', self::WP_ROW2, 'classic-block' ) );
		add_filter( 'optikit_classic_toolbar_applies', '__return_false' );
		$this->assertSame( self::WP_ROW2, (array) apply_filters( 'mce_buttons_2', self::WP_ROW2, 'content' ), 'filterable' );
	}

	public function test_editor_settings_stay_safe(): void {
		$this->boot( array( 'preset' => 'full' ) );
		$init = (array) apply_filters(
			'tiny_mce_before_init',
			array(
				'toolbar1'          => 'bold',
				'paste_data_images' => true,
			),
			'content'
		);
		$this->assertFalse( $init['paste_data_images'], 'no base64 images' );
		$this->assertArrayNotHasKey( 'verify_html', $init );
		$this->assertArrayNotHasKey( 'valid_elements', $init );
		$this->assertArrayNotHasKey( 'extended_valid_elements', $init );
		$this->assertArrayNotHasKey( 'valid_children', $init );
		$this->assertFalse( $init['wordpress_adv_hidden'] );
		$this->assertSame( Toolbar::FONT_SIZES, $init['fontsize_formats'] );
		$this->assertSame( 'link openlink inserttable | cell row column deletetable', $init['contextmenu'] );
		$this->assertTrue( $init['importcss_append'] );
		$this->assertStringStartsWith( 'function(href)', $init['importcss_file_filter'] );
		$this->assertStringContainsString( get_stylesheet_directory_uri(), $init['importcss_file_filter'] );
		// Settings WordPress prints raw must stay valid JavaScript (no double quotes in strings it wraps).
		$this->assertStringNotContainsString( '"', $init['fontsize_formats'] );
		// Another plugin's verify_html choice is never touched; show_rows off keeps WordPress's toggle.
		$this->boot( array( 'show_rows' => false ) );
		$init = (array) apply_filters( 'tiny_mce_before_init', array( 'verify_html' => true ), 'content' );
		$this->assertTrue( $init['verify_html'] );
	}

	public function test_show_rows_off_respects_the_toggle(): void {
		$this->boot( array( 'show_rows' => false ) );
		$init = (array) apply_filters( 'tiny_mce_before_init', array(), 'content' );
		$this->assertArrayNotHasKey( 'wordpress_adv_hidden', $init );
	}

	public function test_optikit_fonts_in_the_font_list(): void {
		$reflection = new \ReflectionProperty( \Optikit\Fonts\Manager::class, 'slots' );
		$reflection->setAccessible( true );
		$saved = $reflection->getValue();
		try {
			$bundled = \Optikit\Fonts\Files::bundled_for( 'arabic' );
			$this->assertNotSame( '', $bundled );
			\Optikit\Fonts\Manager::add( 'fonts-arabic', $bundled, array( 'admin' ) );
			$this->boot();
			$init = (array) apply_filters( 'tiny_mce_before_init', array(), 'content' );
			$font = (array) \Optikit\Fonts\Files::font( $bundled );
			$this->assertStringStartsWith( $font['name'] . '=' . $font['family'] . ',sans-serif;', $init['font_formats'] );
			$this->assertStringEndsWith( Toolbar::DEFAULT_FONTS, $init['font_formats'] );
			$this->assertStringContainsString( '@font-face', $init['content_style'], 'not loaded by the editor area: faces added' );
			$this->assertStringNotContainsString( '"', $init['content_style'] );
		} finally {
			$reflection->setValue( null, $saved );
		}
	}

	public function test_missing_tinymce_strings_are_translatable(): void {
		$this->boot();
		$strings = (array) apply_filters( 'wp_mce_translation', array( 'Update' => 'Already translated' ), 'en' );
		$this->assertSame( 'Already translated', $strings['Update'], 'WordPress\'s translation wins' );
		$this->assertArrayHasKey( 'Code sample', $strings );
		$this->assertArrayHasKey( 'Border style', $strings );
	}

	public function test_stands_down_for_other_toolbar_plugins(): void {
		$this->assertSame( array( 'best-editor' => 'Advanced Classic Editor' ), Overlap::active( 'classic-editor-toolbar', array( 'best-editor/best-editor.php' ) ) );
		$this->assertSame( array( 'tinymce-advanced' => 'Advanced Editor Tools' ), Overlap::active( 'classic-editor-toolbar', array( 'tinymce-advanced/tinymce-advanced.php' ) ) );
		$this->assertSame( array(), Overlap::active( 'classic-editor-toolbar', array( 'classic-editor/classic-editor.php' ) ), 'Classic Editor only chooses the editor' );
		$this->extra_plugins = array( 'best-editor/best-editor.php' );
		$module              = $this->boot( array( 'preset' => 'full' ) );
		$this->assertFalse( has_filter( 'mce_buttons_3', array( $module, 'buttons_3' ) ) );
		$this->assertFalse( has_filter( 'mce_external_plugins', array( $module, 'external_plugins' ) ) );
		$card = \Optikit\Admin\Tabs\Modules_Tab::card( $this->meta(), false );
		$this->assertIsArray( $card );
		$this->assertStringContainsString( 'Advanced Classic Editor', $card['note'] );
		$this->assertStringContainsString( 'stands down', $card['note'] );
		delete_user_meta( 1, Overlap::meta_key( 'classic-editor-toolbar' ) );
		set_current_screen( 'dashboard' );
		$this->assertTrue( Overlap::should_show( 'classic-editor-toolbar' ) );
		ob_start();
		Overlap::notice( 'classic-editor-toolbar' );
		$this->assertStringContainsString( 'data-optikit-notice="classic-editor-toolbar-overlap"', (string) ob_get_clean() );
		$request = new \WP_REST_Request( 'POST', '/optikit/v1/notices/classic-editor-toolbar-overlap/dismiss' );
		$this->assertSame( 200, rest_do_request( $request )->get_status() );
		$this->assertFalse( Overlap::should_show( 'classic-editor-toolbar' ) );
		delete_user_meta( 1, Overlap::meta_key( 'classic-editor-toolbar' ) );
		add_filter(
			'optikit_editor_overlapping_plugins',
			static function ( array $plugins, string $module ): array {
				if ( 'classic-editor-toolbar' === $module ) {
					$plugins['my-toolbar'] = 'My Toolbar';
				}
				return $plugins;
			},
			10,
			2
		);
		$this->assertSame( array( 'my-toolbar' => 'My Toolbar' ), Overlap::active( 'classic-editor-toolbar', array( 'my-toolbar/my-toolbar.php' ) ) );
		remove_all_filters( 'optikit_editor_overlapping_plugins' );
		remove_filter( 'option_active_plugins', array( $this, 'active_plugins' ) );
		$this->assertNotContains( 'best-editor/best-editor.php', (array) get_option( 'active_plugins' ), 'nothing activated or deactivated for real' );
	}

	public function test_nothing_on_the_front_end(): void {
		optikit()->settings()->set_enabled( 'classic-editor-toolbar', true );
		$response = wp_remote_get( home_url( '/' ), array( 'timeout' => 20 ) );
		if ( is_wp_error( $response ) ) {
			$this->markTestSkipped( 'The test site is not served over HTTP: ' . $response->get_error_message() );
		}
		$html = wp_remote_retrieve_body( $response );
		$this->assertNotSame( '', $html );
		$this->assertStringNotContainsString( 'classic-editor-toolbar', $html );
		$this->assertStringNotContainsString( 'tinymce', strtolower( $html ) );
	}
}
