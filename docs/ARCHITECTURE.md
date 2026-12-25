# Architecture

OptiKit free core, version 1.1.2. Decisions behind this design: ADR-0001 to ADR-0011.

## Request flow

1. WordPress loads `optikit.php`: constants, the `Optikit\` autoloader (`src/`), the activation hook, and one `plugins_loaded` callback. Nothing else runs at include time.
2. `plugins_loaded` → `optikit()->boot()` (`Optikit\Core\Plugin`):
   1. On admin requests where `optikit_settings` does not exist yet (fresh install or update from 1.0.x), delete the legacy `optikit` option and store the default settings through the shared `Settings` service (so the rest of the request sees them).
   2. `Registry::load_enabled()`: read `modules/<id>/module.php` only for **enabled** free modules (intersection of `Registry::CORE_MODULES` and the enabled list), then fire `optikit_register_modules` once so add-ons register their metadata.
   3. `Registry::boot_enabled( $context )`: for each enabled, registered module whose `contexts` match the request, require its class file, build it, call `boot()`, all inside the fail-safe.
   4. Register the REST routes on `rest_api_init`; on admin requests register the dashboard and fault notices.
   5. Fire `optikit_loaded` with the plugin object.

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
	public function on_disable(): void {}  // optional, runs in the REST request that turns it off
}
```

`boot()` runs on `plugins_loaded`: add hooks only, do not translate or query heavily there.

### Registry rules

- Free module ids must be listed in `Registry::CORE_MODULES` (whitelist); only those directories are read.
- Add-on modules: `$registry->register( $meta )` from `optikit_register_modules`. Rejected (with `_doing_it_wrong`) when the id is invalid or taken (including any free module id), the class is missing, `labels` is not callable, or `file` is not a readable `.php` file inside `WP_PLUGIN_DIR`/`WPMU_PLUGIN_DIR` (filter `optikit_module_dirs`). "Inside" is checked by path and by real path, and symlinked plugin folders registered in `$GLOBALS['wp_plugin_paths']` are followed (ADR-0010).
- `Registry::locked_pro_modules()` returns entries of `pro-modules.php` whose id is not registered; the dashboard shows them as locked cards.
- An enabled id whose module is not registered (Pro add-on deactivated) stays in the enabled list, and its settings are kept; it does not boot and boots again when the add-on returns. Only the add-on's uninstall removes them (`Settings::forget_module()`, ADR-0008).

### Fail-safe

`Registry::safely( $id, $callback )` wraps loading the class file, `boot()`, `on_enable()` and `on_disable()` in `try/catch ( \Throwable )`. On error the module is removed from the enabled list, the message is stored under `faults`, `optikit_module_failed` fires, and administrators see a dismissible notice until they dismiss it or turn the module on again. Limits: errors thrown later inside a module's hook callbacks and fatal engine errors are not caught here; WordPress recovery mode handles fatal errors.

## Settings storage

One autoloaded option, `optikit_settings` (ADR-0003):

```php
array(
	'version' => 1,
	'enabled' => array( 'disable-emojis' ),
	'modules' => array( 'disable-xmlrpc' => array( 'mode' => 'all' ) ),
	'faults'  => array( 'some-module' => array( 'message' => '…', 'time' => 1798221469 ) ),
)
```

### Writes (ADR-0008)

Every write is a delta applied by `Settings::mutate()`: take the lock row `optikit_lock` (`INSERT IGNORE`, token `<time>:<random>`, stale after 15 s, wait up to 5 s), drop the cached option, read it fresh, apply the change, store, release. Public methods: `set_enabled()`, `update_module_settings()`, `record_fault()`, `clear_fault()`, `forget_module()`, `reload()`; `save()` stores the whole in-memory copy and is only for creating the option. A write that cannot get the lock returns false (REST: 503 `optikit_busy`).

Per-user: user meta `optikit_dismissed_upsell` (Pro notice dismissed). `uninstall.php` deletes both (all sites on multisite).

## REST API (`optikit/v1`)

| Method and route | Body | Result |
|---|---|---|
| `POST /modules/{id}` | `enabled` (bool, optional), `settings` (object, optional) | `{ id, enabled, settings }`; 404 unknown id; 403 `optikit_pro_required` for a locked Pro module; 500 when `on_enable`/`on_disable` failed (module turned off) |
| `POST /notices/{notice}/dismiss` | — | `notice` = `upsell` or `fault-{id}` |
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

## Admin screen

`Admin\Dashboard` renders a shell (header with version badge, real tab links, empty panels); `Admin\Tab_Registry` holds the tabs (`Admin\Tabs\*_Tab` classes, filter `optikit_admin_tabs`); each tab's script builds its panel from structured data with safe DOM APIs. Details: `docs/FRONTEND.md`, ADR-0007.

## Tooling and release (ADR-0006)

- No GitHub Actions. Everything runs locally:
  - `composer install` then `composer check` (= `php -l`, PHPCS/WPCS + PHPCompatibilityWP, PHPStan level 8);
  - `tools/build-assets.sh`: minified CSS/JS + source maps (commit the outputs);
  - `node --check` on every JS source; the anti-XSS grep from FRONTEND.md;
  - Plugin Check on the built zip contents (`wp plugin check optikit`);
  - a runtime smoke test on a local WordPress (toggle, settings save, tab loading, deep link, Back/Forward, RTL).
- Translation template: `wp i18n make-pot . languages/optikit.pot --exclude=vendor,docs,.phpstan,tools,build`.
- Release zip: `tools/build-zip.sh [dir]` → `<dir>/optikit-<version>.zip` (needs `rsync` and `zip`), excluding the paths in `.distignore`, top folder `optikit/`.
- Release: after the squash-merge, GitHub release `v<version>` on the merge commit with notes from `CHANGELOG.md` and the zip attached.
