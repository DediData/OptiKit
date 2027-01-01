<?php
/**
 * The OptiKit admin screen: a shell with real tab links; each tab's content
 * is built by its own script from structured data (ADR-0007).
 *
 * @package Optikit
 */

namespace Optikit\Admin;

use Optikit\Core\Plugin;
use Optikit\Core\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Top-level "OptiKit" menu page.
 */
final class Dashboard {

	const SLUG = 'optikit';

	/**
	 * Default capability. Kept for add-ons that read it; the effective
	 * capability is Plugin::capability() (filter optikit_capability).
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Module registry.
	 *
	 * @var Registry
	 */
	private $registry;

	/**
	 * Tab registry.
	 *
	 * @var Tab_Registry
	 */
	private $tabs;

	/**
	 * Screen hook suffix returned by add_menu_page().
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Creates the dashboard.
	 *
	 * @param Registry     $registry Module registry.
	 * @param Tab_Registry $tabs     Tab registry.
	 */
	public function __construct( Registry $registry, Tab_Registry $tabs ) {
		$this->registry = $registry;
		$this->tabs     = $tabs;
	}

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( OPTIKIT_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * URL of the OptiKit screen.
	 *
	 * @return string
	 */
	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/**
	 * Adds the top-level menu.
	 *
	 * @return void
	 */
	public function add_menu(): void {
		// One menu; it reads "OptiKit Pro" while the add-on is active (ADR-0049).
		$hook              = add_menu_page(
			Plugin::brand_name(),
			Plugin::brand_name(),
			Plugin::capability(),
			self::SLUG,
			array( $this, 'render' ),
			OPTIKIT_URL . 'assets/images/logo.webp',
			81
		);
		$this->hook_suffix = (string) $hook;
		add_action( 'load-' . $this->hook_suffix, array( $this, 'redirect_settings_tab' ) );
	}

	/**
	 * Address that replaces a link to the retired Settings tab (R133,
	 * ADR-0058): `tab=settings` goes to the Modules tab, and
	 * `&module=<id>` to that module's settings panel. Null for every other
	 * address, or when an add-on registers its own `settings` tab.
	 * A `#optikit-settings-<id>` fragment of an old link is kept by the
	 * browser across the redirect and opens the panel.
	 *
	 * @param array<string, mixed> $query Query arguments of the request.
	 * @return string|null
	 */
	public function settings_tab_redirect( array $query ): ?string {
		$tab = isset( $query['tab'] ) && is_string( $query['tab'] ) ? sanitize_key( $query['tab'] ) : '';
		if ( 'settings' !== $tab || $this->tabs->has( 'settings' ) ) {
			return null;
		}
		$module = isset( $query['module'] ) && is_string( $query['module'] ) ? sanitize_key( $query['module'] ) : '';
		return Tab_Registry::url( 'modules' ) . ( '' !== $module ? '#optikit-settings-' . $module : '' );
	}

	/**
	 * Redirects old Settings tab links before the screen is drawn.
	 *
	 * @return void
	 */
	public function redirect_settings_tab(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect of an old address.
		$url = $this->settings_tab_redirect( wp_unslash( $_GET ) );
		if ( null !== $url && current_user_can( Plugin::capability() ) ) {
			wp_safe_redirect( $url );
			exit;
		}
	}

	/**
	 * Adds a "Settings" link on the Plugins screen.
	 *
	 * @param mixed $links Action links.
	 * @return mixed
	 */
	public function action_links( $links ) {
		if ( ! is_array( $links ) || ! current_user_can( Plugin::capability() ) ) {
			return $links;
		}
		array_unshift(
			$links,
			sprintf( '<a href="%1$s">%2$s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'optikit' ) )
		);
		return $links;
	}

	/**
	 * Loads the screen's CSS and JS on the OptiKit screen only: the shell
	 * script and the script of the tab in the URL. Other tab scripts load on
	 * first open.
	 *
	 * @param string $hook_suffix Current admin screen.
	 * @return void
	 */
	public function enqueue( $hook_suffix ): void {
		if ( '' === $this->hook_suffix || $hook_suffix !== $this->hook_suffix || ! current_user_can( Plugin::capability() ) ) {
			return;
		}
		wp_enqueue_style( 'optikit-admin', Assets::url( 'assets/admin/css/admin', 'css' ), array(), OPTIKIT_VERSION );

		Notices::enqueue_script();
		wp_enqueue_script( 'optikit-admin', Assets::url( 'assets/admin/js/admin', 'js' ), array( 'wp-api-fetch' ), OPTIKIT_VERSION, true );

		$current = $this->tabs->current();
		$tabs    = array();
		foreach ( $this->tabs->all() as $id => $tab ) {
			$tabs[ $id ] = array(
				'label'  => $tab['label'],
				'script' => $tab['script'],
				'url'    => Tab_Registry::url( $id ),
			);
		}
		$initial = $this->tabs->data_or_error( $current );
		$config  = array(
			'tabs'    => $tabs,
			'current' => $current,
			'initial' => array(
				'tab'   => $current,
				// Null when the tab's data failed: the script shows "could not be loaded" with a retry.
				'data'  => is_array( $initial ) ? $initial : null,
				'error' => ! is_array( $initial ),
			),
			'rest'    => array(
				'tabs'    => Rest_Controller::REST_NAMESPACE . '/admin/tabs/',
				'modules' => Rest_Controller::REST_NAMESPACE . '/modules/',
			),
			'l10n'    => self::l10n(),
		);
		wp_add_inline_script(
			'optikit-admin',
			'window.optikitAdminConfig = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
			'before'
		);
		// The tab in the URL is preloaded; its script registers itself with admin.js.
		// The URL already carries its own ?ver= (Tab_Registry), so no second version is appended.
		wp_enqueue_script( 'optikit-tab-' . $current, $tabs[ $current ]['script'], array( 'optikit-admin' ), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Version is in the URL.
	}

	/**
	 * Strings of the screen shell (admin.js), shared with Feature screens.
	 *
	 * @return array<string, string>
	 */
	public static function l10n(): array {
		return array(
			'loading'   => __( 'Loading…', 'optikit' ),
			'loadError' => __( 'This tab could not be loaded.', 'optikit' ),
			'timeout'   => __( 'The request took too long.', 'optikit' ),
			'retry'     => __( 'Try again', 'optikit' ),
			'refresh'   => __( 'Refresh', 'optikit' ),
			'saving'    => __( 'Saving…', 'optikit' ),
			'saved'     => __( 'Saved.', 'optikit' ),
			'failed'    => __( 'Could not save. Please try again.', 'optikit' ),
		);
	}

	/**
	 * Renders the shell: header, version badge, tab links and empty panels.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( Plugin::capability() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'optikit' ) );
		}
		$current = $this->tabs->current();
		?>
		<div class="wrap optikit">
			<header class="optikit-header">
				<div class="optikit-header__brand">
					<img class="optikit-header__logo" src="<?php echo esc_url( OPTIKIT_URL . 'assets/images/logo.webp' ); ?>" alt="" width="32" height="32" />
					<h1 class="optikit-header__title"><?php echo esc_html( Plugin::brand_name() ); ?></h1>
				</div>
				<?php self::render_version(); ?>
			</header>
			<hr class="wp-header-end" />
			<noscript><div class="notice notice-warning"><p><?php esc_html_e( 'This screen needs JavaScript.', 'optikit' ); ?></p></div></noscript>
			<?php $this->render_upsell(); ?>
			<nav class="optikit-tabs" aria-label="<?php esc_attr_e( 'OptiKit sections', 'optikit' ); ?>">
				<?php foreach ( $this->tabs->all() as $id => $tab ) : ?>
					<a class="optikit-tabs__link<?php echo $id === $current ? ' is-active' : ''; ?>" href="<?php echo esc_url( Tab_Registry::url( $id ) ); ?>" data-optikit-tab="<?php echo esc_attr( $id ); ?>"<?php echo $id === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tab['label'] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="optikit-panels">
				<?php foreach ( array_keys( $this->tabs->all() ) as $id ) : ?>
					<section class="optikit-panel" id="<?php echo esc_attr( 'optikit-panel-' . $id ); ?>" data-optikit-panel="<?php echo esc_attr( $id ); ?>"<?php echo $id === $current ? '' : ' hidden'; ?>></section>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Version badge in the header corner: core, and Pro when active.
	 *
	 * @return void
	 */
	public static function render_version(): void {
		?>
		<p class="optikit-version" title="<?php esc_attr_e( 'Installed versions', 'optikit' ); ?>">
			<span class="optikit-version__item"><?php echo esc_html( 'OptiKit v' . OPTIKIT_VERSION ); ?></span>
			<?php if ( Plugin::pro_active() && defined( 'OPTIKIT_PRO_VERSION' ) ) : ?>
				<span class="optikit-version__item optikit-version__item--pro"><?php echo esc_html( 'Pro v' . (string) constant( 'OPTIKIT_PRO_VERSION' ) ); ?></span>
			<?php endif; ?>
		</p>
		<?php
	}

	/**
	 * Dismissible Pro notice, only on this screen and only without the add-on
	 * (WordPress.org guideline 11).
	 *
	 * @return void
	 */
	private function render_upsell(): void {
		if ( Plugin::pro_active() ) {
			return;
		}
		$this->registry->load_catalogue();
		// Only modules a released OptiKit Pro version includes are advertised (ADR-0048).
		$available = array_filter(
			$this->registry->locked_pro_modules(),
			static function ( array $meta ): bool {
				return 'pro' === $meta['lock'];
			}
		);
		if ( array() === $available || get_user_meta( get_current_user_id(), Rest_Controller::UPSELL_META, true ) ) {
			return;
		}
		?>
		<div class="notice notice-info is-dismissible optikit-upsell" data-optikit-notice="upsell">
			<p>
				<?php esc_html_e( 'OptiKit Pro adds more modules.', 'optikit' ); ?>
				<a href="<?php echo esc_url( Tab_Registry::url( 'pro' ) ); ?>" data-optikit-tab="pro"><?php esc_html_e( 'Learn about OptiKit Pro', 'optikit' ); ?></a>
			</p>
		</div>
		<?php
	}
}
