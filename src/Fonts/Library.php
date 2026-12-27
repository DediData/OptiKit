<?php
/**
 * The font library: which fonts are installed, which are in use, and the
 * actions on them (ADR-0034).
 *
 * @package Optikit
 */

namespace Optikit\Fonts;

use Optikit\Core\Module;
use Optikit\Core\Plugin;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A font module is a module in the `fonts` sub-group with a `font` select
 * setting whose choices are catalogue slugs (fonts, fonts-arabic,
 * fonts-hebrew, and add-on modules built on Font_Module).
 *
 * - A font is "in use" when an enabled font module selects it; it cannot be
 *   deleted then.
 * - Selecting a font that is not installed (saving the module while it is on,
 *   or turning the module on) installs it right away; settings changed in
 *   other ways (import, WP-CLI, update) schedule an install through WP-Cron.
 * - While a selected font is missing, its script's bundled font is used, so
 *   nothing breaks (Manager::add()).
 */
final class Library {

	/**
	 * WP-Cron hook that installs missing fonts in use.
	 */
	const CRON_HOOK = 'optikit_fonts_install_missing';

	/**
	 * Registers the hooks (cheap; called on every request).
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( self::CRON_HOOK, array( __CLASS__, 'install_missing' ) );
		add_action( 'update_option_optikit_settings', array( __CLASS__, 'schedule_missing' ), 20, 0 );
		add_filter( 'optikit_module_saved_notices', array( __CLASS__, 'on_module_saved' ), 10, 3 );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		if ( is_admin() ) {
			add_action( 'admin_notices', array( __CLASS__, 'missing_notice' ) );
		}
	}

	/**
	 * Font modules: id => array( 'meta' => metadata, 'slug' => selected font, 'enabled' => bool ).
	 *
	 * @return array<string, array{meta: array<string, mixed>, slug: string, enabled: bool}>
	 */
	public static function font_modules(): array {
		$plugin   = Plugin::instance();
		$registry = $plugin->registry();
		$settings = $plugin->settings();
		$out      = array();
		// Every module's metadata, not only the enabled ones (admin, REST, cron and WP-CLI only).
		$registry->load_catalogue();
		foreach ( $registry->all() as $id => $meta ) {
			$schema = (array) $meta['settings'];
			if ( 'fonts' !== $meta['subgroup'] || ! isset( $schema['font'] ) || ! isset( $schema['font']['type'] ) || 'select' !== $schema['font']['type'] ) {
				continue;
			}
			$values     = $settings->module_settings( (string) $id, $schema );
			$out[ $id ] = array(
				'meta'    => $meta,
				'slug'    => isset( $values['font'] ) && is_string( $values['font'] ) ? $values['font'] : '',
				'enabled' => $settings->is_enabled( (string) $id ),
			);
		}
		return $out;
	}

	/**
	 * Slugs selected by enabled font modules.
	 *
	 * @return array<int, string>
	 */
	public static function used(): array {
		$used = array();
		foreach ( self::font_modules() as $module ) {
			if ( $module['enabled'] && null !== Files::font( $module['slug'] ) ) {
				$used[] = $module['slug'];
			}
		}
		return array_values( array_unique( $used ) );
	}

	/**
	 * Used fonts whose files are missing.
	 *
	 * @return array<int, string>
	 */
	public static function missing(): array {
		return array_values(
			array_filter(
				self::used(),
				static function ( string $slug ): bool {
					return ! Files::is_available( $slug );
				}
			)
		);
	}

	/**
	 * Installs a font that is used or about to be used. Errors are kept for
	 * the Fonts tab.
	 *
	 * @param string $slug Font slug.
	 * @return true|WP_Error
	 */
	public static function install( string $slug ) {
		$result = Installer::install( $slug );
		if ( $result instanceof WP_Error && 'optikit_font_busy' === $result->get_error_code() ) {
			// Another install is running; nothing to remember.
			return $result;
		}
		$errors = self::errors();
		if ( $result instanceof WP_Error ) {
			$errors[ $slug ] = $result->get_error_message();
		} else {
			unset( $errors[ $slug ] );
		}
		if ( array() === $errors ) {
			delete_option( 'optikit_fonts_errors' );
		} else {
			update_option( 'optikit_fonts_errors', $errors, false );
		}
		return $result;
	}

	/**
	 * Deletes an installed font that no enabled module uses.
	 *
	 * @param string $slug Font slug (or folder of a font no longer in the catalogue).
	 * @return true|WP_Error
	 */
	public static function delete( string $slug ) {
		$users = array();
		foreach ( self::font_modules() as $module ) {
			if ( $module['enabled'] && $module['slug'] === $slug ) {
				$users[] = Module::labels( $module['meta'] )['name'];
			}
		}
		if ( array() !== $users ) {
			return new WP_Error(
				'optikit_font_in_use',
				/* translators: %s: module names. */
				sprintf( __( 'This font is in use by %s. Choose another font there (or turn the module off) first.', 'optikit' ), implode( ', ', $users ) ),
				array( 'status' => 409 )
			);
		}
		return Installer::delete( $slug );
	}

	/**
	 * Last install errors by slug.
	 *
	 * @return array<string, string>
	 */
	public static function errors(): array {
		$errors = get_option( 'optikit_fonts_errors', array() );
		return is_array( $errors ) ? array_map( 'strval', $errors ) : array();
	}

	/**
	 * WP-Cron: installs every missing font in use.
	 *
	 * @return void
	 */
	public static function install_missing(): void {
		foreach ( self::missing() as $slug ) {
			self::install( $slug );
		}
	}

	/**
	 * Schedules install_missing() when a font in use is missing (after any
	 * settings change, an import or an update).
	 *
	 * @return void
	 */
	public static function schedule_missing(): void {
		if ( array() !== self::missing() && false === wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_single_event( time(), self::CRON_HOOK );
		}
	}

	/**
	 * After a module was saved on the screen: installs the selected font of a
	 * font module that is on, and reports what happened.
	 *
	 * @param mixed  $notices Notices so far.
	 * @param string $id      Module id.
	 * @param bool   $enabled Whether the module is on.
	 * @return array<int, array{type: string, message: string}>
	 */
	public static function on_module_saved( $notices, string $id, bool $enabled ): array {
		$notices = is_array( $notices ) ? $notices : array();
		$modules = self::font_modules();
		if ( ! $enabled || ! isset( $modules[ $id ] ) ) {
			return $notices;
		}
		$slug = $modules[ $id ]['slug'];
		$font = Files::font( $slug );
		if ( null === $font || Files::is_available( $slug ) ) {
			return $notices;
		}
		$result = self::install( $slug );
		if ( $result instanceof WP_Error ) {
			$fallback  = Files::bundled_for( (string) $font['script'] );
			$notices[] = array(
				'type'    => 'error',
				'message' => sprintf(
					/* translators: 1: font name, 2: error message. */
					__( '%1$s could not be downloaded: %2$s', 'optikit' ),
					$font['name'],
					$result->get_error_message()
				) . ' ' . ( '' !== $fallback ? __( 'The bundled default font is used until it is installed; try again on the Fonts tab.', 'optikit' ) : __( 'Try again on the Fonts tab.', 'optikit' ) ),
			);
			return $notices;
		}
		$notices[] = array(
			'type'    => 'success',
			/* translators: 1: font name, 2: size, e.g. 54 KB. */
			'message' => sprintf( __( '%1$s was downloaded and installed (%2$s).', 'optikit' ), $font['name'], size_format( Files::download_size( $slug ) ) ),
		);
		return $notices;
	}

	/**
	 * Admin notice while a font in use is missing (cheap: file checks only).
	 *
	 * @return void
	 */
	public static function missing_notice(): void {
		if ( ! current_user_can( Plugin::capability() ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		// Dashboard and Plugins screens only; the OptiKit screen shows the state on its Fonts tab.
		if ( null === $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		$missing = self::missing();
		if ( array() === $missing ) {
			return;
		}
		$names = array();
		foreach ( $missing as $slug ) {
			$names[] = (string) Catalogue::FONTS[ $slug ]['name'];
		}
		$url = \Optikit\Admin\Tab_Registry::url( 'fonts' );
		printf(
			'<div class="notice notice-warning"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html(
				sprintf(
					/* translators: %s: font names. */
					__( 'OptiKit: the selected font %s is not installed yet; the default font is used until it is.', 'optikit' ),
					implode( ', ', $names )
				)
			),
			esc_url( $url ),
			esc_html__( 'Install it on the Fonts tab', 'optikit' )
		);
	}

	/**
	 * Every catalogue font (and every folder of a font no longer in the
	 * catalogue) with its state, for the Fonts tab and WP-CLI.
	 *
	 * @param bool $visible_only Leave out scripts whose font module is hidden (language rules, ADR-0021).
	 * @return array<int, array<string, mixed>>
	 */
	public static function status( bool $visible_only = true ): array {
		$plugin    = Plugin::instance();
		$registry  = $plugin->registry();
		$modules   = self::font_modules();
		$installed = Installer::installed();
		$errors    = self::errors();
		$scripts   = array();
		foreach ( $modules as $id => $module ) {
			$choices = isset( $module['meta']['settings']['font']['choices'] ) ? (array) $module['meta']['settings']['font']['choices'] : array();
			foreach ( $choices as $slug ) {
				$font = Files::font( (string) $slug );
				if ( null !== $font && ( ! $visible_only || $registry->language_available( $module['meta'] ) ) ) {
					$scripts[ (string) $font['script'] ] = true;
				}
			}
		}
		$out = array();
		foreach ( Catalogue::FONTS as $slug => $font ) {
			$slug = (string) $slug;
			if ( ! isset( $scripts[ $font['script'] ] ) ) {
				continue;
			}
			$used_by     = array();
			$selected_by = array();
			foreach ( $modules as $module ) {
				if ( $module['slug'] !== $slug ) {
					continue;
				}
				$name = Module::labels( $module['meta'] )['name'];
				if ( $module['enabled'] ) {
					$used_by[] = $name;
				} else {
					$selected_by[] = $name;
				}
			}
			$bundled   = true === $font['bundled'];
			$available = Files::is_available( $slug );
			if ( $bundled ) {
				$state = 'bundled';
			} elseif ( $available ) {
				$state = 'installed';
			} elseif ( isset( $installed[ $slug ] ) ) {
				$state = 'damaged';
			} else {
				$state = 'available';
			}
			$disk  = $bundled ? Files::download_size( $slug ) : ( isset( $installed[ $slug ] ) ? $installed[ $slug ] : 0 );
			$out[] = array(
				'slug'         => $slug,
				'name'         => (string) $font['name'],
				'family'       => (string) $font['family'],
				'script'       => (string) $font['script'],
				'style'        => (string) $font['style'],
				'state'        => $state,
				'downloadSize' => Files::download_size( $slug ),
				'diskSize'     => $disk,
				// On disk when present, else what a download takes.
				'sizeText'     => (string) size_format( $disk > 0 ? $disk : Files::download_size( $slug ) ),
				'usedBy'       => $used_by,
				'selectedBy'   => $selected_by,
				'license'      => (string) $font['license'],
				'upstream'     => (string) $font['upstream'],
				'source'       => (string) $font['source'],
				'error'        => isset( $errors[ $slug ] ) ? $errors[ $slug ] : '',
				'faces'        => $available ? Files::faces( $slug ) : array(),
			);
		}
		foreach ( $installed as $slug => $size ) {
			if ( null === Files::font( $slug ) ) {
				$out[] = array(
					'slug'         => $slug,
					'name'         => $slug,
					'family'       => '',
					'script'       => 'other',
					'style'        => '',
					'state'        => 'orphan',
					'downloadSize' => 0,
					'diskSize'     => $size,
					'sizeText'     => (string) size_format( $size ),
					'usedBy'       => array(),
					'selectedBy'   => array(),
					'license'      => '',
					'upstream'     => '',
					'source'       => '',
					'error'        => '',
					'faces'        => array(),
				);
			}
		}
		return $out;
	}

	/**
	 * Label of a font in a module's font choice list.
	 *
	 * @param string $slug Font slug.
	 * @return string
	 */
	public static function choice_label( string $slug ): string {
		$font = Files::font( $slug );
		if ( null === $font ) {
			return $slug;
		}
		$styles = array(
			'sans'    => __( 'sans-serif', 'optikit' ),
			'serif'   => __( 'serif', 'optikit' ),
			'rounded' => __( 'rounded', 'optikit' ),
		);
		$label  = (string) $font['name'];
		if ( isset( $styles[ $font['style'] ] ) ) {
			$label .= ' (' . $styles[ $font['style'] ] . ')';
		}
		if ( ! Files::is_available( $slug ) ) {
			/* translators: 1: font name, 2: download size, e.g. 54 KB. */
			$label = sprintf( __( '%1$s – downloads %2$s', 'optikit' ), $label, size_format( Files::download_size( $slug ) ) );
		}
		return $label;
	}

	/**
	 * Choice labels of a script's fonts for module metadata.
	 *
	 * @param string $script Script.
	 * @return array<string, string>
	 */
	public static function choice_labels( string $script ): array {
		$labels = array();
		foreach ( Files::slugs( $script ) as $slug ) {
			$labels[ $slug ] = self::choice_label( $slug );
		}
		return $labels;
	}

	/**
	 * REST routes (capability of the OptiKit screen; cookie requests need the wp_rest nonce):
	 * - GET    optikit/v1/fonts                 library state
	 * - POST   optikit/v1/fonts/{slug}/install  install or repair
	 * - DELETE optikit/v1/fonts/{slug}          delete (refused while in use)
	 *
	 * @return void
	 */
	public static function register_routes(): void {
		$permission = static function (): bool {
			return current_user_can( Plugin::capability() );
		};
		$slug       = array(
			'type'     => 'string',
			'pattern'  => '^[a-z0-9]+(?:-[a-z0-9]+)*$',
			'required' => true,
		);
		register_rest_route(
			'optikit/v1',
			'/fonts',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => static function (): WP_REST_Response {
					return self::response( array() );
				},
				'permission_callback' => $permission,
			)
		);
		register_rest_route(
			'optikit/v1',
			'/fonts/(?P<slug>[a-z0-9-]+)/install',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => static function ( WP_REST_Request $request ) {
					$slug = (string) $request->get_param( 'slug' );
					if ( null === Files::font( $slug ) ) {
						return new WP_Error( 'optikit_font_unknown', __( 'Unknown font.', 'optikit' ), array( 'status' => 404 ) );
					}
					$result = self::install( $slug );
					return $result instanceof WP_Error ? $result : self::response( array( 'installed' => $slug ) );
				},
				'permission_callback' => $permission,
				'args'                => array( 'slug' => $slug ),
			)
		);
		register_rest_route(
			'optikit/v1',
			'/fonts/(?P<slug>[a-z0-9-]+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => static function ( WP_REST_Request $request ) {
					$slug   = (string) $request->get_param( 'slug' );
					$result = self::delete( $slug );
					return $result instanceof WP_Error ? $result : self::response( array( 'deleted' => $slug ) );
				},
				'permission_callback' => $permission,
				'args'                => array( 'slug' => $slug ),
			)
		);
	}

	/**
	 * A REST response with the current library state.
	 *
	 * @param array<string, mixed> $extra Extra keys.
	 * @return WP_REST_Response
	 */
	private static function response( array $extra ): WP_REST_Response {
		Files::reset();
		$response = new WP_REST_Response( array_merge( $extra, array( 'fonts' => self::status() ) ) );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}
}
