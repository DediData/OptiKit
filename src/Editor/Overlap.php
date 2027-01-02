<?php
/**
 * Editor modules: plugins that do the same job (R147, R148, ADR-0061).
 *
 * @package Optikit
 */

namespace Optikit\Editor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds the Classic Editor, Classic Widgets and Disable Gutenberg plugins,
 * and plugins that rebuild the classic editor toolbar (Advanced Classic
 * Editor, Advanced Editor Tools, WP Edit).
 * While one is active, the matching OptiKit module stands down (adds none of
 * its editor or widget filters), so the two never filter the same thing
 * twice. Informational only (WordPress.org guideline 11): a note on the
 * module card on the OptiKit Modules screen and, while the module is on, one
 * notice on the Dashboard and Plugins screens that each administrator can
 * dismiss for good. Never deactivates anything. Same pattern as Spam
 * Shield's note about other anti-spam plugins (ADR-0060).
 */
final class Overlap {

	/**
	 * Known plugins per module: folder slug (or `folder/file.php` basename) => name.
	 */
	const PLUGINS = array(
		'editor-switcher'        => array(
			'classic-editor'    => 'Classic Editor',
			'disable-gutenberg' => 'Disable Gutenberg',
		),
		'classic-widgets'        => array(
			'classic-widgets'   => 'Classic Widgets',
			'disable-gutenberg' => 'Disable Gutenberg',
		),
		// Plugins that rebuild the classic editor toolbar (R159, ADR-0062).
		'classic-editor-toolbar' => array(
			'best-editor'      => 'Advanced Classic Editor',
			'tinymce-advanced' => 'Advanced Editor Tools',
			'wp-edit'          => 'WP Edit',
		),
	);

	/**
	 * Modules with a notice.
	 *
	 * @return array<int, string>
	 */
	public static function modules(): array {
		return array_keys( self::PLUGINS );
	}

	/**
	 * Notice id of a module (REST dismiss route).
	 *
	 * @param string $module Module id.
	 * @return string
	 */
	public static function notice_id( string $module ): string {
		return $module . '-overlap';
	}

	/**
	 * User meta of a dismissed notice.
	 *
	 * @param string $module Module id.
	 * @return string
	 */
	public static function meta_key( string $module ): string {
		return 'optikit_dismissed_' . str_replace( '-', '_', $module ) . '_overlap';
	}

	/**
	 * The module a notice id belongs to ('' when unknown).
	 *
	 * @param string $notice Notice id.
	 * @return string
	 */
	public static function module_for_notice( string $notice ): string {
		foreach ( self::modules() as $module ) {
			if ( self::notice_id( $module ) === $notice ) {
				return $module;
			}
		}
		return '';
	}

	/**
	 * Names of the active plugins that overlap the module (slug => name),
	 * also network-activated ones.
	 *
	 * @param string                  $module Module id.
	 * @param array<int, string>|null $active Active plugin basenames (null: read from the site).
	 * @return array<string, string>
	 */
	public static function active( string $module, ?array $active = null ): array {
		if ( null === $active ) {
			$active = (array) get_option( 'active_plugins', array() );
			if ( is_multisite() ) {
				$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
			}
		}
		/**
		 * Filters the plugins an OptiKit editor module stands down for.
		 *
		 * @param array<string, string> $plugins Folder slug or plugin basename => name.
		 * @param string                $module  editor-switcher | classic-widgets | classic-editor-toolbar.
		 */
		$known = (array) apply_filters( 'optikit_editor_overlapping_plugins', self::PLUGINS[ $module ] ?? array(), $module );
		$found = array();
		foreach ( $active as $basename ) {
			$basename = (string) $basename;
			$slug     = false === strpos( $basename, '/' ) ? preg_replace( '/\.php$/', '', $basename ) : dirname( $basename );
			foreach ( array( $basename, (string) $slug ) as $key ) {
				if ( isset( $known[ $key ] ) ) {
					$found[ (string) $slug ] = (string) $known[ $key ];
					break;
				}
			}
		}
		return $found;
	}

	/**
	 * The message: which plugin, that the module stands down, the suggestion.
	 *
	 * @param string                $module Module id.
	 * @param array<string, string> $found  Active overlapping plugins.
	 * @return string Plain text ('' when none).
	 */
	public static function message( string $module, array $found ): string {
		if ( array() === $found ) {
			return '';
		}
		$names = implode( wp_get_list_item_separator(), array_values( $found ) );
		if ( 'classic-widgets' === $module ) {
			/* translators: %s: plugin name(s). */
			$first = sprintf( _n( 'The %s plugin is active and also restores the classic widgets.', 'These plugins are active and also restore the classic widgets: %s.', count( $found ), 'optikit' ), $names );
			return $first . ' ' . __( 'While it is active, OptiKit\'s Classic Widgets stands down so the two do not overlap. Use only one of them: deactivate the plugin or turn this module off.', 'optikit' );
		}
		if ( 'classic-editor-toolbar' === $module ) {
			/* translators: %s: plugin name(s). */
			$first = sprintf( _n( 'The %s plugin is active and also changes the classic editor toolbar.', 'These plugins are active and also change the classic editor toolbar: %s.', count( $found ), 'optikit' ), $names );
			return $first . ' ' . __( 'While it is active, Classic Editor Toolbar stands down (adds no buttons) so the two do not overlap. Use only one of them: deactivate the plugin or turn this module off.', 'optikit' );
		}
		/* translators: %s: plugin name(s). */
		$first = sprintf( _n( 'The %s plugin is active and also chooses the editor.', 'These plugins are active and also choose the editor: %s.', count( $found ), 'optikit' ), $names );
		return $first . ' ' . __( 'While it is active, Editor Switcher stands down (its settings are not applied) so the two do not overlap. Use only one of them: deactivate the plugin or turn this module off.', 'optikit' );
	}

	/**
	 * Card extras of a module (ADR-0060 `card`): the note and a link to the
	 * Plugins screen.
	 *
	 * @param string $module Module id.
	 * @return array<string, mixed>
	 */
	public static function card( string $module ): array {
		$found = self::active( $module );
		if ( array() === $found ) {
			return array();
		}
		$card = array( 'note' => self::message( $module, $found ) );
		if ( current_user_can( 'activate_plugins' ) ) {
			$card['links'] = array(
				array(
					'label' => __( 'Review plugins', 'optikit' ),
					'url'   => admin_url( 'plugins.php' ),
				),
			);
		}
		return $card;
	}

	/**
	 * Whether the current user dismissed the module's notice.
	 *
	 * @param string $module Module id.
	 * @return bool
	 */
	public static function dismissed( string $module ): bool {
		return (bool) get_user_meta( get_current_user_id(), self::meta_key( $module ), true );
	}

	/**
	 * Remembers the dismissal for the current user.
	 *
	 * @param string $module Module id.
	 * @return void
	 */
	public static function dismiss( string $module ): void {
		update_user_meta( get_current_user_id(), self::meta_key( $module ), 1 );
	}

	/**
	 * Adds the notice of a module (admin requests, module on).
	 *
	 * @param string $module Module id.
	 * @return void
	 */
	public static function register( string $module ): void {
		add_action(
			'admin_notices',
			static function () use ( $module ): void {
				self::notice( $module );
			}
		);
	}

	/**
	 * Whether the notice shows on this screen for this user: users who can
	 * activate plugins, Dashboard and Plugins screens only, not dismissed,
	 * something found.
	 *
	 * @param string $module Module id.
	 * @return bool
	 */
	public static function should_show( string $module ): bool {
		if ( ! current_user_can( 'activate_plugins' ) || self::dismissed( $module ) ) {
			return false;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'dashboard-network', 'plugins-network' ), true ) ) {
			return false;
		}
		return array() !== self::active( $module );
	}

	/**
	 * Prints the dismissible notice.
	 *
	 * @param string $module Module id.
	 * @return void
	 */
	public static function notice( string $module ): void {
		if ( ! self::should_show( $module ) ) {
			return;
		}
		\Optikit\Admin\Notices::enqueue_script();
		$screen = get_current_screen();
		$link   = null !== $screen && 'plugins' === $screen->id ? '' : ' <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">' . esc_html__( 'Review plugins', 'optikit' ) . '</a>';
		$titles = array(
			'classic-widgets'        => __( 'OptiKit Classic Widgets:', 'optikit' ),
			'classic-editor-toolbar' => __( 'OptiKit Classic Editor Toolbar:', 'optikit' ),
		);
		$title  = $titles[ $module ] ?? __( 'OptiKit Editor Switcher:', 'optikit' );
		printf(
			'<div class="notice notice-info is-dismissible" data-optikit-notice="%1$s"><p><strong>%2$s</strong> %3$s%4$s</p></div>',
			esc_attr( self::notice_id( $module ) ),
			esc_html( $title ),
			esc_html( self::message( $module, self::active( $module ) ) ),
			$link // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
		);
	}
}
