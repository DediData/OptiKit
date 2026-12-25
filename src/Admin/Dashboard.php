<?php
/**
 * The OptiKit admin screen: module cards grouped by category.
 *
 * @package Optikit
 */

namespace Optikit\Admin;

use Optikit\Core\Module;
use Optikit\Core\Registry;
use Optikit\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Top-level "OptiKit" menu page.
 */
final class Dashboard {

	const SLUG = 'optikit';

	const CAPABILITY = 'manage_options';

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Module registry.
	 *
	 * @var Registry
	 */
	private $registry;

	/**
	 * Screen hook suffix returned by add_menu_page().
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Creates the dashboard.
	 *
	 * @param Settings $settings Settings service.
	 * @param Registry $registry Module registry.
	 */
	public function __construct( Settings $settings, Registry $registry ) {
		$this->settings = $settings;
		$this->registry = $registry;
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
		$hook              = add_menu_page(
			__( 'OptiKit', 'optikit' ),
			__( 'OptiKit', 'optikit' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' ),
			OPTIKIT_URL . 'assets/images/logo.webp',
			81
		);
		$this->hook_suffix = (string) $hook;
	}

	/**
	 * Adds a "Settings" link on the Plugins screen.
	 *
	 * @param mixed $links Action links.
	 * @return mixed
	 */
	public function action_links( $links ) {
		if ( ! is_array( $links ) || ! current_user_can( self::CAPABILITY ) ) {
			return $links;
		}
		array_unshift(
			$links,
			sprintf( '<a href="%1$s">%2$s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'optikit' ) )
		);
		return $links;
	}

	/**
	 * Loads the screen's CSS and JS on the OptiKit screen only.
	 *
	 * @param string $hook_suffix Current admin screen.
	 * @return void
	 */
	public function enqueue( $hook_suffix ): void {
		if ( '' === $this->hook_suffix || $hook_suffix !== $this->hook_suffix ) {
			return;
		}
		wp_enqueue_style( 'optikit-admin', OPTIKIT_URL . 'assets/admin/css/admin.css', array(), OPTIKIT_VERSION );
		wp_style_add_data( 'optikit-admin', 'rtl', 'replace' );

		Notices::enqueue_script();
		wp_enqueue_script(
			'optikit-admin',
			OPTIKIT_URL . 'assets/admin/js/admin.js',
			array( 'wp-api-fetch', 'optikit-notices' ),
			OPTIKIT_VERSION,
			true
		);
		wp_localize_script(
			'optikit-admin',
			'optikitAdmin',
			array(
				'saving'  => __( 'Saving…', 'optikit' ),
				'saved'   => __( 'Saved.', 'optikit' ),
				'on'      => __( 'On', 'optikit' ),
				'off'     => __( 'Off', 'optikit' ),
				'failed'  => __( 'Could not save. Please try again.', 'optikit' ),
				'restUrl' => 'optikit/v1/modules/',
			)
		);
	}

	/**
	 * Category labels, in display order. Filterable for add-ons.
	 *
	 * @return array<string, string>
	 */
	public static function categories(): array {
		$categories = array(
			'performance'  => __( 'Performance', 'optikit' ),
			'security'     => __( 'Security', 'optikit' ),
			'localization' => __( 'Persian & localization', 'optikit' ),
			'utilities'    => __( 'Utilities', 'optikit' ),
		);
		/**
		 * Filters the module categories shown on the OptiKit screen.
		 *
		 * @param array<string, string> $categories Category id => label.
		 */
		return (array) apply_filters( 'optikit_categories', $categories );
	}

	/**
	 * URL of the OptiKit Pro page.
	 *
	 * @return string
	 */
	public static function pro_url(): string {
		/**
		 * Filters the "Get OptiKit Pro" link.
		 *
		 * @param string $url Link.
		 */
		return (string) apply_filters( 'optikit_pro_url', 'https://dedidata.com/' );
	}

	/**
	 * Renders the screen.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'optikit' ) );
		}
		$this->registry->load_catalogue();

		$groups = array();
		foreach ( $this->registry->all() as $id => $meta ) {
			$groups[ (string) $meta['category'] ][ $id ] = array(
				'meta'   => $meta,
				'locked' => false,
			);
		}
		foreach ( $this->registry->locked_pro_modules() as $id => $meta ) {
			$category                   = isset( $meta['category'] ) ? sanitize_key( (string) $meta['category'] ) : 'utilities';
			$groups[ $category ][ $id ] = array(
				'meta'   => $meta,
				'locked' => true,
			);
		}
		$categories = self::categories();
		foreach ( array_keys( $groups ) as $category ) {
			if ( ! isset( $categories[ $category ] ) ) {
				$categories[ $category ] = ucfirst( $category );
			}
		}
		?>
		<div class="wrap optikit">
			<h1><?php esc_html_e( 'OptiKit', 'optikit' ); ?></h1>
			<p class="optikit-intro"><?php esc_html_e( 'Turn the tools you need on, and leave the rest off. Modules that are off load no code.', 'optikit' ); ?></p>
			<noscript><div class="notice notice-warning"><p><?php esc_html_e( 'This screen needs JavaScript to save changes.', 'optikit' ); ?></p></div></noscript>
			<?php $this->render_upsell(); ?>
			<?php foreach ( $categories as $category => $label ) : ?>
				<?php
				if ( empty( $groups[ $category ] ) ) {
					continue;
				}
				?>
				<section class="optikit-category" aria-labelledby="<?php echo esc_attr( 'optikit-cat-' . $category ); ?>">
					<h2 id="<?php echo esc_attr( 'optikit-cat-' . $category ); ?>"><?php echo esc_html( $label ); ?></h2>
					<div class="optikit-cards">
						<?php
						foreach ( $groups[ $category ] as $id => $item ) {
							if ( $item['locked'] ) {
								$this->render_locked_card( (string) $id, $item['meta'] );
							} else {
								$this->render_card( (string) $id, $item['meta'] );
							}
						}
						?>
					</div>
				</section>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Dismissible Pro notice, only on this screen and only without the add-on
	 * (WordPress.org guideline 11).
	 *
	 * @return void
	 */
	private function render_upsell(): void {
		if ( defined( 'OPTIKIT_PRO_VERSION' ) || array() === $this->registry->locked_pro_modules() ) {
			return;
		}
		if ( get_user_meta( get_current_user_id(), Rest_Controller::UPSELL_META, true ) ) {
			return;
		}
		?>
		<div class="notice notice-info is-dismissible optikit-upsell" data-optikit-notice="upsell">
			<p>
				<?php esc_html_e( 'OptiKit Pro adds more modules, such as the Persian (Jalali) date.', 'optikit' ); ?>
				<a href="<?php echo esc_url( self::pro_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Learn about OptiKit Pro', 'optikit' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * One module card with its switch and settings.
	 *
	 * @param string               $id   Module id.
	 * @param array<string, mixed> $meta Module metadata.
	 * @return void
	 */
	private function render_card( string $id, array $meta ): void {
		$labels  = Module::labels( $meta );
		$enabled = $this->settings->is_enabled( $id );
		$schema  = (array) $meta['settings'];
		$values  = $this->settings->module_settings( $id, $schema );
		$dom_id  = 'optikit-module-' . $id;
		?>
		<article class="optikit-card<?php echo $enabled ? ' is-enabled' : ''; ?>" id="<?php echo esc_attr( $dom_id ); ?>" data-module="<?php echo esc_attr( $id ); ?>">
			<header class="optikit-card__header">
				<h3 class="optikit-card__title"><?php echo esc_html( $labels['name'] ); ?></h3>
				<?php if ( 'pro' === $meta['tier'] ) : ?>
					<span class="optikit-badge optikit-badge--pro"><?php esc_html_e( 'Pro', 'optikit' ); ?></span>
				<?php endif; ?>
				<label class="optikit-switch">
					<input type="checkbox" role="switch" data-optikit-toggle="<?php echo esc_attr( $id ); ?>" <?php checked( $enabled ); ?> />
					<span class="optikit-switch__track" aria-hidden="true"></span>
					<span class="screen-reader-text">
						<?php
						/* translators: %s: module name. */
						echo esc_html( sprintf( __( 'Enable %s', 'optikit' ), $labels['name'] ) );
						?>
					</span>
				</label>
			</header>
			<p class="optikit-card__description"><?php echo esc_html( $labels['description'] ); ?></p>
			<p class="optikit-card__status" aria-live="polite"></p>
			<?php if ( array() !== $schema ) : ?>
				<details class="optikit-card__settings">
					<summary><?php esc_html_e( 'Settings', 'optikit' ); ?></summary>
					<form data-optikit-settings="<?php echo esc_attr( $id ); ?>">
						<?php
						foreach ( $schema as $key => $field ) {
							$this->render_field( $id, (string) $key, $field, $values[ $key ], $labels );
						}
						?>
						<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'optikit' ); ?></button></p>
					</form>
				</details>
			<?php endif; ?>
		</article>
		<?php
	}

	/**
	 * A locked Pro card (metadata only).
	 *
	 * @param string               $id   Module id.
	 * @param array<string, mixed> $meta Catalogue metadata.
	 * @return void
	 */
	private function render_locked_card( string $id, array $meta ): void {
		$labels = Module::labels( $meta );
		?>
		<article class="optikit-card is-locked" id="<?php echo esc_attr( 'optikit-module-' . $id ); ?>">
			<header class="optikit-card__header">
				<h3 class="optikit-card__title"><?php echo esc_html( $labels['name'] ); ?></h3>
				<span class="optikit-badge optikit-badge--pro"><?php esc_html_e( 'Pro', 'optikit' ); ?></span>
			</header>
			<p class="optikit-card__description"><?php echo esc_html( $labels['description'] ); ?></p>
			<p class="optikit-card__locked">
				<span class="dashicons dashicons-lock" aria-hidden="true"></span>
				<?php esc_html_e( 'Available in OptiKit Pro.', 'optikit' ); ?>
				<a href="<?php echo esc_url( self::pro_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade', 'optikit' ); ?></a>
			</p>
		</article>
		<?php
	}

	/**
	 * One settings field generated from the schema.
	 *
	 * @param string               $id     Module id.
	 * @param string               $key    Setting key.
	 * @param array<string, mixed> $field  Schema field.
	 * @param mixed                $value  Current value.
	 * @param array<string, mixed> $labels Translated labels (Module::labels()).
	 * @return void
	 */
	private function render_field( string $id, string $key, array $field, $value, array $labels ): void {
		$field_id = 'optikit-' . $id . '-' . $key;
		$label    = isset( $labels['settings'][ $key ] ) ? $labels['settings'][ $key ] : $key;
		$type     = (string) $field['type'];
		echo '<p class="optikit-field">';
		switch ( $type ) {
			case 'bool':
				printf(
					'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" data-type="bool" value="1" %3$s /> %4$s</label>',
					esc_attr( $field_id ),
					esc_attr( $key ),
					checked( (bool) $value, true, false ),
					esc_html( $label )
				);
				break;
			case 'enum':
				printf( '<label for="%1$s">%2$s</label> ', esc_attr( $field_id ), esc_html( $label ) );
				printf( '<select id="%1$s" name="%2$s" data-type="enum">', esc_attr( $field_id ), esc_attr( $key ) );
				foreach ( (array) $field['choices'] as $choice ) {
					$choice       = (string) $choice;
					$choice_label = isset( $labels['choices'][ $key ][ $choice ] ) ? (string) $labels['choices'][ $key ][ $choice ] : $choice;
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( $choice ),
						selected( (string) $value, $choice, false ),
						esc_html( $choice_label )
					);
				}
				echo '</select>';
				break;
			case 'int':
				printf( '<label for="%1$s">%2$s</label> ', esc_attr( $field_id ), esc_html( $label ) );
				printf(
					'<input type="number" class="small-text" id="%1$s" name="%2$s" data-type="int" value="%3$s" dir="ltr" %4$s %5$s />',
					esc_attr( $field_id ),
					esc_attr( $key ),
					esc_attr( (string) (int) $value ),
					isset( $field['min'] ) ? 'min="' . esc_attr( (string) (int) $field['min'] ) . '"' : '',
					isset( $field['max'] ) ? 'max="' . esc_attr( (string) (int) $field['max'] ) . '"' : ''
				);
				break;
			default:
				printf( '<label for="%1$s">%2$s</label> ', esc_attr( $field_id ), esc_html( $label ) );
				printf(
					'<input type="text" class="regular-text" id="%1$s" name="%2$s" data-type="string" value="%3$s" dir="%4$s" maxlength="%5$s" />',
					esc_attr( $field_id ),
					esc_attr( $key ),
					esc_attr( (string) $value ),
					esc_attr( isset( $field['dir'] ) && 'ltr' === $field['dir'] ? 'ltr' : 'auto' ),
					esc_attr( (string) ( isset( $field['max_length'] ) ? (int) $field['max_length'] : 200 ) )
				);
		}
		echo '</p>';
	}
}
