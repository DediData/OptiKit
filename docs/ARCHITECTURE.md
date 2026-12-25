# Architecture

OptiKit free core, version 1.2.0. Decisions behind this design: ADR-0001 to ADR-0017.

## Request flow

1. WordPress loads `optikit.php`: constants, the `Optikit\` autoloader (`src/`), the activation hook, and one `plugins_loaded` callback. Nothing else runs at include time.
2. `plugins_loaded` → `optikit()->boot()` (`Optikit\Core\Plugin`):
   1. Register the fail-safe (`Core\Fail_Safe`: `wp_php_error_message` filter + shutdown function) before any module code runs (ADR-0013).
   2. `Registry::load_enabled()`: read `modules/<id>/module.php` only for **enabled** free modules (intersection of `Registry::CORE_MODULES` and the enabled list), then fire `optikit_register_modules` once so add-ons register their metadata.
   3. `Registry::boot_enabled( $context )`: unless `OPTIKIT_SAFE_MODE`, for each enabled, registered module whose `contexts` match the request, require its class file, build it, call `boot()`, all inside the fail-safe.
   4. Hook `Migrations::maybe_upgrade()` on `admin_init` (and on `init` in WP-CLI, where the `wp optikit` commands are registered) (ADR-0012, ADR-0016).
   5. Register the REST routes on `rest_api_init`; on admin requests register the dashboard, notices and Site Health (ADR-0015).
   6. Fire `optikit_loaded` with the plugin object.

A front-end page view with no module enabled costs: one autoloaded option (already in memory), three small class files (Plugin, Settings, Registry), no database query of its own.

## Request contexts

`Plugin::current_context()` returns one of:

| Context | When |
|---|---|
| `cron` | `wp_doing_cron()` |
| `rest` | `REST_REQUEST`, `?rest_route=`, or the URL **path** equals or starts with `<home path>/<rest prefix>/` (detected early because `REST_REQUEST` is only defined at `parse_request`; a `wp-json` elsewhere in the URL does not count, ADR-0010) |
| `admin` | `is_admin()` (includes `admin-ajax.php`) |
| `frontend` | everything else, including `xmlrpc.php` and feeds |

Capability: every permission check uses `Plugin::capability()` = filter `optikit_capability` (default `manage_options`, ADR-0010).

A module declares `contexts` (any of `admin`, `frontend`, `rest`, `cron`, or `all`).

## Services (`Optikit\Core\Plugin`)

A small container instead of a singleton per class. `optikit()` returns the plugin; services are built lazily:

| Id | Class | Notes |
|---|---|---|
| `settings` | `Core\Settings` | also `optikit()->settings()` |
| `registry` | `Core\Registry` | also `optikit()->registry()` |
| `rest` | `Admin\Rest_Controller` | built on `rest_api_init` only |
| `tabs` | `Admin\Tab_Registry` | tabs of the OptiKit screen (ADR-0007); built only by the dashboard or the tab REST route |
| `dashboard` | `Admin\Dashboard` | admin only |
| `notices` | `Admin\Notices` | admin only |
| `failsafe` | `Core\Fail_Safe` | fatal-error attribution, safe mode, debug log (ADR-0013) |
| `migrations` | `Core\Migrations` | `optikit_db_version`, ordered steps, module `migrate()` (ADR-0012) |
| `transfer` | `Core\Settings_Transfer` | settings export/import, module on/off with hooks (ADR-0014) |
| `site_health` | `Admin\Site_Health` | Site Health tests and debug information (ADR-0015) |

Add-ons may add services with `optikit()->set( 'id', $factory )`.

## Module API

### Metadata: `modules/<id>/module.php`

Returns an array. Read without loading the module class and without translating anything.

```php
return array(
	'id'       => 'disable-xmlrpc',                       // lowercase, digits, dashes; ≤ 64 chars
	'class'    => 'Optikit\\Modules\\Disable_Xmlrpc',     // extends Optikit\Core\Module
	'file'     => __DIR__ . '/class-disable-xmlrpc.php',  // required only when the module boots
	'category' => 'security',                             // performance | security | localization | utilities | (filter optikit_categories)
	'contexts' => array( 'all' ),                         // admin | frontend | rest | cron | all
	'version'  => '1.0.0',                                // optional; enables migrate( $from ) (ADR-0012)
	'failsafe' => 'threshold',                            // optional; 'immediate' = off at the first error (ADR-0013)
	'settings' => array(                                  // schema, see below
		'mode' => array( 'type' => 'enum', 'choices' => array( 'all', 'pingbacks' ), 'default' => 'all' ),
	),
	'labels'   => static function (): array {             // called only when labels are displayed
		return array(
			'name'        => __( 'Disable XML-RPC', 'optikit' ),
			'description' => __( '…', 'optikit' ),
			'settings'    => array( 'mode' => __( 'What to disable', 'optikit' ) ),
			'choices'     => array( 'mode' => array( 'all' => __( '…', 'optikit' ), 'pingbacks' => __( '…', 'optikit' ) ) ),
		);
	},
);
```

`tier` is not declared: free modules shipped here are always `free`, modules registered through the hook are always `pro`.

### Settings schema

| `type` | Keys | Sanitizing |
|---|---|---|
| `bool` | `default` | `rest_sanitize_boolean` |
| `int` | `default`, `min`, `max` | cast, clamped |
| `string` | `default`, `max_length` (200), `dir` (`ltr` for Latin-only values), `format` (`email` or `url`: input type and `dir="ltr"`) | `sanitize_text_field` + length limit; `format` `email` → `sanitize_email`, `url` → `esc_url_raw` (http/https) |
| `enum` | `choices`, `default` | must be one of `choices`, else default |

Unknown keys are dropped; missing keys keep their stored value or default.

### Class

```php
final class Disable_Xmlrpc extends \Optikit\Core\Module {
	public function boot(): void { /* add hooks; read settings with $this->setting( 'mode' ) */ }
	public function on_enable(): void {}   // optional, runs in the REST request that turns it on
	public function on_disable(): void {}  // optional, runs in the request that turns it off, and when the fail-safe turns it off after an exception
	public function migrate( string $from ): void {}  // optional, metadata version newer than the stored one (ADR-0012)
	public function on_uninstall(): void {}  // optional, OptiKit (or the add-on) is deleted and data is not kept (ADR-0014)
}
```

`boot()` runs on `plugins_loaded`: add hooks only, do not translate or query heavily there.

### Registry rules

- Free module ids must be listed in `Registry::CORE_MODULES` (whitelist); only those directories are read.
- Add-on modules: `$registry->register( $meta )` from `optikit_register_modules`. Rejected (with `_doing_it_wrong`) when the id is invalid or taken (including any free module id), the class is missing, `labels` is not callable, or `file` is not a readable `.php` file inside `WP_PLUGIN_DIR`/`WPMU_PLUGIN_DIR` (filter `optikit_module_dirs`). "Inside" is checked by path and by real path, and symlinked plugin folders registered in `$GLOBALS['wp_plugin_paths']` are followed (ADR-0010).
- `Registry::locked_pro_modules()` returns entries of `pro-modules.php` whose id is not registered; the dashboard shows them as locked cards.
- An enabled id whose module is not registered (Pro add-on deactivated) stays in the enabled list, and its settings are kept; it does not boot and boots again when the add-on returns. Only the add-on's uninstall removes them (`Settings::forget_module()`, ADR-0008).

### Fail-safe (ADR-0013)

- `Registry::safely( $id, $callback, $immediate = false )` wraps loading the class file, `boot()`, `on_enable()`, `on_disable()` and `migrate()` in `try/catch ( \Throwable )`. `Core\Fail_Safe` attributes PHP fatal errors to the module whose directory contains the error's file (`Registry::module_for_file()`).
- Each error is recorded (`message`, `file`, `line`, `count`, …). The module is turned off after `optikit_failsafe_threshold` (2) errors within `optikit_failsafe_window` (600 s), at once for admin actions and for modules with `'failsafe' => 'immediate'`. When an exception turns it off, `on_disable()` runs and `optikit_module_failed` fires; after a fatal error `on_disable()` is skipped.
- Administrators see a dismissible notice per module that was turned off (with file:line) until they dismiss it or turn the module on again.
- `OPTIKIT_SAFE_MODE` (constant): no module boots; admin notice and Site Health warning. `OPTIKIT_DEBUG`: failures with stack traces go to the PHP error log.

## Settings storage

One autoloaded option, `optikit_settings` (ADR-0003):

```php
array(
	'version' => 1,
	'enabled' => array( 'disable-emojis' ),
	'modules' => array( 'disable-xmlrpc' => array( 'mode' => 'all' ) ),
	'faults'  => array( 'some-module' => array( 'message' => '…', 'time' => 1798221469, 'file' => 'plugins/x/y.php', 'line' => 12, 'first' => 1798221400, 'count' => 2, 'disabled' => true ) ),
	'general' => array( 'keep_data' => false ),   // keep data on uninstall (ADR-0014)
)
```

Other options: `optikit_db_version` (autoloaded string, ADR-0012), `optikit_module_versions` (not autoloaded, id → version), `optikit_lock` (transient lock row, ADR-0008).

### Writes (ADR-0008)

Every write is a delta applied by `Settings::mutate()`: take the lock row `optikit_lock` (`INSERT IGNORE`, token `<time>:<random>`, stale after 15 s, wait up to 5 s), drop the cached option, read it fresh, apply the change, store, release. Public methods: `set_enabled()`, `update_module_settings()`, `record_fault()`, `record_failure()`, `clear_fault()`, `clear_faults()`, `forget_module()`, `set_general()`, `apply_import()`, `reload()`; `save()` stores the whole in-memory copy and is only for creating the option. A write that cannot get the lock returns false (REST: 503 `optikit_busy`).

Per-user: user meta `optikit_dismissed_upsell` (Pro notice dismissed). Uninstall: see below (ADR-0014).

## REST API (`optikit/v1`)

| Method and route | Body | Result |
|---|---|---|
| `POST /modules/{id}` | `enabled` (bool, optional), `settings` (object, optional) | `{ id, enabled, settings }`; 404 unknown id; 403 `optikit_pro_required` for a locked Pro module; 500 when `on_enable`/`on_disable` failed (module turned off) |
| `POST /notices/{notice}/dismiss` | — | `notice` = `upsell` or `fault-{id}` |
| `GET /settings/export` | — | settings document (ADR-0014) |
| `POST /settings/import` | `document` (object), `dry_run` (bool) | `{ report: { enabled, disabled, updated, skipped, failed } }`; 400 `optikit_import_format` / `optikit_import_version` |
| `POST /settings/general` | `keep_data` (bool) | `{ keep_data }` |
| `GET /site-health/xmlrpc` | — | async Site Health test result (capability `view_site_health_checks`) |
| `GET /admin/tabs/{tab}` | — | `{ tab, data }`: structured data of one screen tab (plain values, no markup; `Cache-Control: no-store`); 404 `optikit_unknown_tab`; 500 `optikit_tab_failed` when the tab's data callback threw |

Every route: `permission_callback` = `current_user_can( Plugin::capability() )` (`manage_options` unless filtered). `POST /modules/{id}` answers 503 `optikit_busy` when the settings lock could not be taken. Cookie-authenticated calls need the `wp_rest` nonce (sent by `wp.apiFetch`).

## Hooks

| Hook | Type | Purpose |
|---|---|---|
| `optikit_register_modules` | action ( `Registry` ) | add-ons register module metadata |
| `optikit_loaded` | action ( `Plugin` ) | after enabled modules booted |
| `optikit_module_failed` | action ( `string $id, Throwable $error` ) | a module was turned off by the fail-safe |
| `optikit_categories` | filter ( `array` ) | category id → label on the screen |
| `optikit_pro_url` | filter ( `string` ) | "Learn about / Upgrade" link |
| `optikit_module_dirs` | filter ( `array` ) | directories add-on module files may live in |
| `optikit_admin_tabs` | filter ( `array` ) | tabs of the OptiKit screen: id → `label`, `script` (URL), `data` (callable returning plain data), optional `version` (added as `?ver=`); see FRONTEND.md |
| `optikit_capability` | filter ( `string` ) | capability for the screen, REST routes and notices (default `manage_options`) |
| `optikit_failsafe_threshold` | filter ( `int` ) | errors within the window that turn a module off (default 2) |
| `optikit_failsafe_window` | filter ( `int` ) | fail-safe window in seconds (default 600) |

Constants: `OPTIKIT_SAFE_MODE` (boot no module), `OPTIKIT_DEBUG` (log module failures with stack traces).

## WP-CLI (ADR-0016)

`wp optikit module list|enable|disable|get|set`, `wp optikit faults [--clear]`, `wp optikit settings export [<file>]|import <file|-> [--dry-run]`. Classes in `src/Cli/`, registered only under WP-CLI.

## Uninstall (ADR-0014)

`uninstall.php` loads `optikit.php` (nothing boots), and per site: if `general.keep_data` is true, keeps everything; otherwise runs each free module's `on_uninstall()` and deletes `optikit_settings`, `optikit`, `optikit_db_version`, `optikit_module_versions`, `optikit_lock`. The user meta `optikit_dismissed_upsell` is deleted unless a site kept its data.

## Admin screen

`Admin\Dashboard` renders a shell (header with version badge, real tab links, empty panels); `Admin\Tab_Registry` holds the tabs (`Admin\Tabs\*_Tab` classes, filter `optikit_admin_tabs`); each tab's script builds its panel from structured data with safe DOM APIs. Details: `docs/FRONTEND.md`, ADR-0007.

## Tooling and release (ADR-0006)

- One command prepares a release: `tools/release.sh X.Y.Z` (version bump everywhere, checks, tests, assets no-diff, POT, zip, Plugin Check); after the squash-merge `tools/release.sh X.Y.Z --publish --target=<merge sha>` creates the GitHub release (ADR-0017). WordPress.org SVN deployment is a separate tool (`DediData/tools`).
- Tests: `OPTIKIT_WP_PATH=… composer test` (PHPUnit 9, real local WordPress, `tests/`), `OPTIKIT_WP_PATH=… OPTIKIT_URL=… tools/smoke.sh`.
- No GitHub Actions. Everything runs locally:
  - `composer install` then `composer check` (= `php -l`, PHPCS/WPCS + PHPCompatibilityWP, PHPStan level 8);
  - `tools/build-assets.sh`: minified CSS/JS + source maps (commit the outputs);
  - `node --check` on every JS source; the anti-XSS grep from FRONTEND.md;
  - Plugin Check on the built zip contents (`wp plugin check optikit`);
  - a runtime smoke test on a local WordPress (toggle, settings save, tab loading, deep link, Back/Forward, RTL).
- Translation template: `wp i18n make-pot . languages/optikit.pot --exclude=vendor,docs,.phpstan,tools,build`.
- Release zip: `tools/build-zip.sh [dir]` → `<dir>/optikit-<version>.zip` (needs `rsync` and `zip`), excluding the paths in `.distignore`, top folder `optikit/`.
- Release: after the squash-merge, GitHub release `v<version>` on the merge commit with notes from `CHANGELOG.md` and the zip attached.
