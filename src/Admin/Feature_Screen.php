<?php
/**
 * Admin page of each enabled Feature: a submenu of OptiKit with the same
 * shell as the OptiKit screen (ADR-0033 §4, ADR-0040).
 *
 * @package Optikit
 */

namespace Optikit\Admin;

use Optikit\Core\Feature;
use Optikit\Core\Feature_Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page admin.php?page=optikit-<id>&tab=<screen>: real tab links, each screen's
 * script (features/<id>/assets/js/screens/<screen>.js) loaded on first
 * open, panels hidden (not destroyed) on switch. The shell script is the
 * one of the OptiKit screen (assets/admin/js/admin.js).
 */
final class Feature_Screen {

	/**
	 * Feature registry.
	 *
	 * @var Feature_Registry
	 */
	private $features;

	/**
	 * Screen hook suffix => Feature id.
	 *
	 * @var array<string, string>
	 */
	private $hooks = array();

	/**
	 * Creates the screens.
	 *
	 * @param Feature_Registry $features Feature registry.
	 */
	public function __construct( Feature_Registry $features ) {
		$this->features = $features;
	}

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menus' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Screens of a Feature the current user may open.
	 *
	 * @param Feature $feature Feature.
	 * @return array<string, array{label: string, capability: string, data: callable}>
	 */
	private static function visible( Feature $feature ): array {
		$out = array();
		foreach ( $feature->screens() as $id => $screen ) {
			if ( preg_match( '/^[a-z0-9-]+$/', (string) $id ) && current_user_can( $screen['capability'] ) ) {
				$out[ (string) $id ] = $screen;
			}
		}
		return $out;
	}

	/**
	 * One submenu page per booted Feature with at least one visible screen.
	 *
	 * @return void
	 */
	public function add_menus(): void {
		foreach ( $this->features->booted() as $id ) {
			$feature = $this->features->instance( $id );
			$meta    = $this->features->get( $id );
			if ( null === $feature || null === $meta ) {
				continue;
			}
			$screens = self::visible( $feature );
			if ( array() === $screens ) {
				continue;
			}
			$first  = reset( $screens );
			$labels = Feature_Registry::labels( $meta );
			$hook   = add_submenu_page(
				Dashboard::SLUG,
				$labels['name'],
				$labels['menu'],
				$first['capability'],
				'optikit-' . $id,
				function () use ( $feature ): void {
					$this->render( $feature );
				}
			);
			if ( is_string( $hook ) && '' !== $hook ) {
				$this->hooks[ $hook ] = $id;
			}
		}
	}

	/**
	 * The screen in the URL, or the first visible one.
	 *
	 * @param array<string, mixed> $screens Visible screens.
	 * @return string
	 */
	private static function current( array $screens ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection, validated against the screens.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		return isset( $screens[ $tab ] ) ? $tab : (string) array_key_first( $screens );
	}

	/**
	 * Script URL of a screen.
	 *
	 * @param array<string, mixed> $meta   Feature metadata.
	 * @param string               $screen Screen id.
	 * @return string
	 */
	private static function script( array $meta, string $screen ): string {
		$url = (string) $meta['assets_url'] . 'js/screens/' . $screen . Assets::suffix() . '.js';
		return add_query_arg( 'ver', rawurlencode( OPTIKIT_VERSION ), $url );
	}

	/**
	 * Loads the shell, the CSS and the current screen's script.
	 *
	 * @param string $hook_suffix Current admin screen.
	 * @return void
	 */
	public function enqueue( $hook_suffix ): void {
		if ( ! isset( $this->hooks[ $hook_suffix ] ) ) {
			return;
		}
		$id      = $this->hooks[ $hook_suffix ];
		$feature = $this->features->instance( $id );
		$meta    = $this->features->get( $id );
		if ( null === $feature || null === $meta ) {
			return;
		}
		$screens = self::visible( $feature );
		if ( array() === $screens ) {
			return;
		}
		$current = self::current( $screens );
		$tabs    = array();
		foreach ( $screens as $screen_id => $screen ) {
			$tabs[ $screen_id ] = array(
				'label'  => $screen['label'],
				'script' => self::script( $meta, $screen_id ),
				'url'    => Feature_Registry::screen_url( $id, $screen_id ),
			);
		}
		try {
			$initial = (array) call_user_func( $screens[ $current ]['data'] );
		} catch ( \Throwable $error ) {
			$initial = null;
		}
		wp_enqueue_style( 'optikit-admin', Assets::url( 'assets/admin/css/admin', 'css' ), array(), OPTIKIT_VERSION );
		wp_enqueue_script( 'optikit-admin', Assets::url( 'assets/admin/js/admin', 'js' ), array( 'wp-api-fetch' ), OPTIKIT_VERSION, true );
		$config = array(
			'tabs'    => $tabs,
			'current' => $current,
			'initial' => array(
				'tab'   => $current,
				'data'  => $initial,
				'error' => null === $initial,
			),
			'rest'    => array(
				'tabs'    => 'optikit/v1/' . $id . '/screens/',
				'modules' => 'optikit/v1/modules/',
			),
			'l10n'    => Dashboard::l10n(),
		);
		wp_add_inline_script(
			'optikit-admin',
			'window.optikitAdminConfig = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
			'before'
		);
		wp_enqueue_script( 'optikit-' . $id . '-' . $current, $tabs[ $current ]['script'], array( 'optikit-admin' ), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Version is in the URL.
	}

	/**
	 * Renders the shell.
	 *
	 * @param Feature $feature Feature.
	 * @return void
	 */
	public function render( Feature $feature ): void {
		$screens = self::visible( $feature );
		if ( array() === $screens ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'optikit' ) );
		}
		$current = self::current( $screens );
		?>
		<div class="wrap optikit optikit-feature" data-optikit-feature="<?php echo esc_attr( $feature->id() ); ?>">
			<header class="optikit-header">
				<div class="optikit-header__brand">
					<img class="optikit-header__logo" src="<?php echo esc_url( OPTIKIT_URL . 'assets/images/logo.webp' ); ?>" alt="" width="32" height="32" />
					<h1 class="optikit-header__title"><?php echo esc_html( $feature->name() ); ?></h1>
				</div>
				<?php Dashboard::render_version(); ?>
			</header>
			<hr class="wp-header-end" />
			<noscript><div class="notice notice-warning"><p><?php esc_html_e( 'This screen needs JavaScript.', 'optikit' ); ?></p></div></noscript>
			<nav class="optikit-tabs" aria-label="<?php echo esc_attr( $feature->name() ); ?>">
				<?php foreach ( $screens as $id => $screen ) : ?>
					<a class="optikit-tabs__link<?php echo $id === $current ? ' is-active' : ''; ?>" href="<?php echo esc_url( Feature_Registry::screen_url( $feature->id(), $id ) ); ?>" data-optikit-tab="<?php echo esc_attr( $id ); ?>"<?php echo $id === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $screen['label'] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="optikit-panels">
				<?php foreach ( array_keys( $screens ) as $id ) : ?>
					<section class="optikit-panel" id="<?php echo esc_attr( 'optikit-panel-' . $id ); ?>" data-optikit-panel="<?php echo esc_attr( $id ); ?>"<?php echo $id === $current ? '' : ' hidden'; ?>></section>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
