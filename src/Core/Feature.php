<?php
/**
 * Base class of every Feature (ADR-0033, ADR-0040).
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A Feature is a component bigger than a module: its own admin screen(s)
 * under the OptiKit menu, its own capabilities, REST routes under
 * optikit/v1/<id>/ and its own data with versioned migrations.
 *
 * The object is built only when the Feature is enabled (or for its
 * lifecycle calls: enable, migrate, uninstall). See docs/FEATURE_API.md.
 */
abstract class Feature {

	/**
	 * Normalized metadata from features/<id>/feature.php.
	 *
	 * @var array<string, mixed>
	 */
	protected $meta;

	/**
	 * Creates the Feature.
	 *
	 * @param array<string, mixed> $meta Normalized metadata.
	 */
	final public function __construct( array $meta ) {
		$this->meta = $meta;
	}

	/**
	 * Adds the Feature's hooks. Runs on every request while it is enabled
	 * (plugins_loaded), so keep it to add_action()/add_filter() calls.
	 *
	 * @return void
	 */
	abstract public function boot(): void;

	/**
	 * The screens (tabs) of the Feature's admin page, in order.
	 *
	 * Each entry: label, capability (one of the Feature's capabilities),
	 * data (callable returning plain structured data, no markup).
	 * The script is features/<id>/assets/js/screens/<screen>(.min).js.
	 *
	 * @return array<string, array{label: string, capability: string, data: callable}>
	 */
	abstract public function screens(): array;

	/**
	 * Registers the Feature's REST routes (rest_api_init, only while enabled).
	 *
	 * @return void
	 */
	public function register_routes(): void {
	}

	/**
	 * Hooks that must work whenever the Feature is enabled, even where it is
	 * not available (outside its language, country or currency scope, or
	 * without a consumer): work already in flight, such as the payer's return
	 * from a payment gateway (ADR-0052). Runs before boot(); keep it to
	 * add_action()/add_filter() calls. boot() still runs only where the
	 * Feature is available.
	 *
	 * @return void
	 */
	public function boot_always(): void {
	}

	/**
	 * REST routes that must exist whenever the Feature is enabled (see
	 * boot_always()), e.g. a public payment callback.
	 *
	 * @return void
	 */
	public function register_always_routes(): void {
	}

	/**
	 * Runs once when the owner turns the Feature on (after migrate()).
	 *
	 * @return void
	 */
	public function on_enable(): void {
	}

	/**
	 * Runs once when the owner turns the Feature off. Never deletes data.
	 *
	 * @return void
	 */
	public function on_disable(): void {
	}

	/**
	 * Brings the Feature's data from schema version $from to the version in
	 * its metadata. Must be idempotent (dbDelta, "if missing" checks).
	 *
	 * @param int $from Stored schema version (0 = never installed).
	 * @return void
	 */
	public function migrate( int $from ): void {
	}

	/**
	 * Removes every piece of the Feature's data (tables, options, events).
	 * Called by uninstall.php unless "keep data" is on.
	 *
	 * @return void
	 */
	public function on_uninstall(): void {
	}

	/**
	 * Feature id.
	 *
	 * @return string
	 */
	public function id(): string {
		return (string) $this->meta['id'];
	}

	/**
	 * Translated name.
	 *
	 * @return string
	 */
	public function name(): string {
		$labels = Feature_Registry::labels( $this->meta );
		return $labels['name'];
	}

	/**
	 * Full capability name for an action, e.g. optikit_payments_manage.
	 *
	 * @param string $action Action declared in the metadata.
	 * @return string
	 */
	public function cap( string $action ): string {
		return Feature_Registry::capability_name( $this->id(), $action );
	}

	/**
	 * Real URL of one of the Feature's screens.
	 *
	 * @param string $screen Screen id.
	 * @return string
	 */
	public function url( string $screen = '' ): string {
		return Feature_Registry::screen_url( $this->id(), $screen );
	}
}
