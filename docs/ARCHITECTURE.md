# Architecture

OptiKit free core (current version: see `OPTIKIT_VERSION` in `optikit.php` and CHANGELOG.md). Decisions behind this design: every ADR listed in [DECISIONS.md](DECISIONS.md). Module authors: read [MODULE_API.md](MODULE_API.md) (the full module contract); Feature authors: [FEATURE_API.md](FEATURE_API.md); the payment layer: [PAYMENTS.md](PAYMENTS.md) and [PAYMENT_FORMS.md](PAYMENT_FORMS.md).

## Request flow

1. WordPress loads `optikit.php`: constants, the `Optikit\` autoloader (`src/`), the activation hook, and one `plugins_loaded` callback. Nothing else runs at include time.
2. `plugins_loaded` → `optikit()->boot()` (`Optikit\Core\Plugin`):
   1. Register the fail-safe (`Core\Fail_Safe`: `wp_php_error_message` filter + shutdown function) before any module code runs (ADR-0013).
   2. `Registry::load_enabled()`: read `modules/<id>/module.php` only for **enabled** free modules (intersection of `Registry::core_ids()`, from the generated `modules/manifest.php` or a directory scan, and the enabled list; ADR-0020), then fire `optikit_register_modules` once so add-ons register their metadata.
   3. `Registry::boot_enabled( Plugin::request_context() )`: unless `OPTIKIT_SAFE_MODE`, for each enabled, registered module whose `contexts` match the request, whose scope (languages, countries, currencies; ADR-0021, ADR-0044) and required plugins (ADR-0036) are active and whose `requires` are met (ADR-0019), require its class file, build it, call `boot()`, all inside the fail-safe.
   4. Hook `Migrations::maybe_upgrade()` on `admin_init` (and on `init` in WP-CLI, where the `wp optikit` commands are registered) (ADR-0012, ADR-0016).
   5. Register the REST routes on `rest_api_init`; on admin requests register the dashboard, notices and Site Health (ADR-0015).
   6. Fire `optikit_loaded` with the plugin object.

A front-end page view with no module enabled costs: one autoloaded option (already in memory), three small class files (Plugin, Settings, Registry), no database query of its own.

## Request contexts

`Plugin::request_context()` returns one of (ADR-0020):

| Context | When |
|---|---|
| `cron` | `wp_doing_cron()` |
| `cli` | WP-CLI (`WP_CLI`) |
| `rest` | `REST_REQUEST`, `?rest_route=`, or the URL **path** equals or starts with `<home path>/<rest prefix>/` (detected early because `REST_REQUEST` is only defined at `parse_request`; a `wp-json` elsewhere in the URL does not count, ADR-0010) |
| `ajax` | `wp_doing_ajax()` (`admin-ajax.php`) |
| `admin` | `is_admin()` |
| `login` | `$pagenow === 'wp-login.php'` |
| `frontend` | everything else, including `xmlrpc.php` and feeds |

`Plugin::current_context()` still returns the 1.2 values (admin, frontend, rest, cron). A module that declares none of `ajax`, `cli`, `login` matches as in 1.2 (`ajax` → `admin`, `login`/`cli` → `frontend`); a module that declares one of them matches exactly (`Registry::context_matches()`).

Capability: every permission check uses `Plugin::capability()` = filter `optikit_capability` (default `manage_options`, ADR-0010).

A module declares `contexts` (any of `admin`, `frontend`, `rest`, `cron`, `ajax`, `cli`, `login`, or `all`).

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
	'category' => 'security',                             // performance | security | cleanup | editor | appearance | woocommerce | developer | utilities | localization (display order, ADR-0022, ADR-0028)
	'subgroup' => '',                                     // optional group inside the category (ADR-0022)
	'languages'=> array(),                                // optional; language module, e.g. array( 'fa' ) or array( 'rtl' ) (ADR-0021)
	'docs_url' => '',                                     // optional https documentation link on the card (ADR-0023)
	'contexts' => array( 'all' ),                         // admin | frontend | rest | cron | all
	'version'  => '1.0.0',                                // optional; enables migrate( $from ) (ADR-0012)
	'requires' => array( 'php_extensions' => array( 'intl' ), 'modules' => array(), 'wp' => '6.4', 'php' => '7.4', 'plugins' => array( 'woocommerce' => '8.9' ) ), // optional (ADR-0019; plugins: hidden while not active, ADR-0036)
	'conflicts'=> array( 'modules' => array(), 'plugins' => array( 'dir/file.php' ) ),                         // optional (ADR-0019)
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

Free modules shipped here are always `free`. Modules registered through the hook may declare `tier` (`free`/`pro`) and `addon` (display name, shown as "From …"); without `tier` they are `pro` only when their id is in `pro-modules.php` (ADR-0019). Full reference with every key: [MODULE_API.md](MODULE_API.md).

### Settings schema (ADR-0018)

Sanitizing lives in `Core\Fields` (`Settings::sanitize_value()` delegates to it).

| `type` | Keys | Sanitizing |
|---|---|---|
| `bool` | `default` | `rest_sanitize_boolean` |
| `int` | `default`, `min`, `max` | cast, clamped |
| `string` | `default`, `max_length` (200), `dir` (`ltr` for Latin-only values), `format` (`email` or `url`) | `sanitize_text_field` + length limit; `format` like the `email`/`url` types |
| `textarea` | `default`, `max_length` (2000), `rows`, `dir` | `sanitize_textarea_field` + length limit |
| `enum`, `select` | `choices`, `default` | must be one of `choices`, else default |
| `multiselect` | `choices`, `default` (array) | subset of `choices`, in choice order |
| `color` | `default` | `sanitize_hex_color`, lower case; invalid → default |
| `url` | `default` | `esc_url_raw` (http/https) |
| `email` | `default` | `sanitize_email` |
| `list` | `fields` (row schema, simple types), `max_items` (50), `default` | array of rows, each row sanitized by `fields`; non-array rows dropped |
| `secret` | — | stored encrypted (`Payments\Secrets`); empty keeps, `false` clears; never sent back (ADR-0060) |
| `map` | `choices`, `keys` (callable ⇒ key => label, form only), `default` (array) | object of `sanitize_key()` keys (≤ 64 chars) => one of `choices`, at most 200 entries; `keys` is never called while sanitizing (ADR-0061) |

Every field may have `section`, `show_if` (field key => value(s); all must match) and `validate` (callable returning `true`, a message or a `WP_Error`; runs on save for visible fields; failures block the save with REST 400 `optikit_invalid_settings`, `data.errors`). Texts (labels, `help`, `placeholders`, `sections`) come from the `labels` callable. Unknown keys are dropped; missing keys keep their stored value or default.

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

Asset helpers (ADR-0019): `$this->enqueue_style( $handle, $path, $args )` and `$this->enqueue_script( … )` from `boot()`; path relative to the module directory, `.min` file unless `SCRIPT_DEBUG`, `where` = frontend/admin/login, optional `when` callable; handle `optikit-<id>-<handle>`.

`boot()` runs on `plugins_loaded`: add hooks only, do not translate or query heavily there.

### Registry rules

- Free modules are the directories listed in the generated `modules/manifest.php` (`php tools/build-manifest.php`; `tools/release.sh` checks it is current); without a manifest, `modules/*/module.php` is scanned. Only files inside `modules/` are read. `Registry::CORE_MODULES` is deprecated and kept equal to the manifest (ADR-0020).
- Requirements and conflicts (ADR-0019, `Core\Dependencies`): turning a module on is refused (409 `optikit_requirements`) while a requirement or conflict is not met; turning off a module required by an enabled module is refused (409 `optikit_required_by`); an enabled module with unmet requirements does not boot.
- Add-on modules: `$registry->register( $meta )` from `optikit_register_modules`. Rejected (with `_doing_it_wrong`) when the id is invalid or taken (including any free module id), the class is missing, `labels` is not callable, or `file` is not a readable `.php` file inside `WP_PLUGIN_DIR`/`WPMU_PLUGIN_DIR` (filter `optikit_module_dirs`). "Inside" is checked by path and by real path, and symlinked plugin folders registered in `$GLOBALS['wp_plugin_paths']` are followed (ADR-0010).
- Scopes (ADR-0021, ADR-0044; `Core\Languages`, `Core\Scope`): metadata `languages`, `countries`, `currencies` of modules and Features; `Scope::context()` resolves the active ones (site/admin language, WooCommerce store country and currency; without WooCommerce the region of the site language and its currencies, `Scope::REGION_CURRENCIES` e.g. IR ⇒ IRR, IRT (ADR-0047); filter `optikit_scope_context`); `Registry::scope_available( $meta, $with_user )` (alias `language_available()`) and `Feature_Registry::available()` (also needs an active consumer when the Feature declares `consumers`; filter `optikit_feature_consumers`) decide visibility and booting. `boot_enabled()` and Feature boot count the user's admin language only for `admin`/`ajax` requests; everything else boots by the site language. `general.show_all` ("Show all items", formerly `all_languages`) makes everything available. Hidden modules keep their stored state; enabling/configuring answers 409 `optikit_language_inactive` (`Settings_Transfer::language_error()`).
- `Registry::locked_pro_modules()` returns entries of `pro-modules.php` whose id is not registered; the dashboard shows them as locked cards. Each carries `status` (`available`, or `planned` when no OptiKit Pro version ships it yet) and `lock` (`Registry::lock_reason()`: `planned`, `addon` = OptiKit Pro active but did not register it (license or old Pro), `pro` = no OptiKit Pro), which choose the card text, the Pro tab status, the REST error (`optikit_pro_planned` / `optikit_pro_required`) and the WP-CLI status (ADR-0048). Planned entries never get an Upgrade link or the Pro notice. While OptiKit Pro is active (`Plugin::pro_active()`, filter `optikit_pro_active`) no catalogue card, teaser or Pro notice is shown at all, and the single menu, page title and header read `Plugin::brand_name()` = "OptiKit Pro" (ADR-0049).
- `Registry::planned_modules()` returns entries of `planned-modules.php` (planned FREE modules, metadata only) whose id is not registered (ADR-0050). Planned free modules and planned Pro catalogue entries are both cards with `lock: planned`: a compact "Coming soon" badge instead of the switch, no upgrade wording, shown with the scope rules and, for planned Pro entries, also while OptiKit Pro is active (amends ADR-0049 §4 for planned entries). REST refuses planned free ids with 403 `optikit_module_planned`.
- `Registry::FORMER_PRO_MODULES`: ids that moved from OptiKit Pro to the free core (ADR-0029). An add-on that still registers one of them is ignored silently; the free module (same id, same stored settings) runs.
- An enabled id whose module is not registered (Pro add-on deactivated) stays in the enabled list, and its settings are kept; it does not boot and boots again when the add-on returns. Only the add-on's uninstall removes them (`Settings::forget_module()`, ADR-0008).

### Fail-safe (ADR-0013)

- `Registry::safely( $id, $callback, $immediate = false )` wraps loading the class file, `boot()`, `on_enable()`, `on_disable()` and `migrate()` in `try/catch ( \Throwable )`. `Core\Fail_Safe` attributes PHP fatal errors to the module whose directory contains the error's file (`Registry::module_for_file()`).
- Each error is recorded (`message`, `file`, `line`, `count`, …). The module is turned off after `optikit_failsafe_threshold` (2) errors within `optikit_failsafe_window` (600 s), at once for admin actions and for modules with `'failsafe' => 'immediate'`. When an exception turns it off, `on_disable()` runs and `optikit_module_failed` fires; after a fatal error `on_disable()` is skipped.
- Administrators see a dismissible notice per module that was turned off (with file:line) until they dismiss it or turn the module on again.
- `OPTIKIT_SAFE_MODE` (constant): no module boots; admin notice and Site Health warning. `OPTIKIT_DEBUG`: failures with stack traces go to the PHP error log.

## Feature layer (ADR-0033, built in 1.12.0: ADR-0040; contract: docs/FEATURE_API.md)

Components bigger than a module (own screens, capabilities, REST routes and data) are **Features**, not modules: `features/<id>/feature.php` (metadata) + `class-<id>.php` (extends `Core\Feature`) + one data class and one lazily loaded JS builder per screen/tab + ordered migrations. A Features tab on the OptiKit screen enables them; each enabled Feature adds a submenu page `admin.php?page=optikit-<id>` with the same shell and lazy tab rules (ADR-0007), REST routes under `optikit/v1/<id>/…` with per-route capability checks, capabilities `optikit_<id>_<action>` granted dynamically (no role writes), tables `{$prefix}optikit_<id>_<table>` via `dbDelta()` with a per-Feature schema version, data kept on disable and removed on uninstall unless "keep data" (ADR-0014). Features share the registry rules (contexts, fail-safe, language scope, requirements incl. `requires.plugins`), settings fields, i18n/Jalali engine, assets and WP-CLI. Implemented in 1.12.0 (ADR-0040): `Core\Feature`, `Core\Feature_Registry` (service `features`), `Admin\Feature_Screen` and the Features tab; Feature PHP code beyond the class lives under `src/<Namespace>/` (autoloaded on use). The first Feature is Payment Gateways (`features/payments/`, `src/Payments/`, docs/PAYMENTS.md, ADR-0041); the second is Payment Forms (`features/payment-forms/`, `src/Payment_Forms/`, docs/PAYMENT_FORMS.md, ADR-0047), a consumer of Payment Gateways. Feature metadata `setup` (callable) runs for every enabled Feature before Features boot, so one Feature can be the consumer or scope context of another (ADR-0047). Then `Feature::boot_always()` runs for every enabled Feature whatever its scope (work in flight: payment callbacks, consumers, background re-checks; `register_always_routes()` for its public routes), and `boot()` only for the available ones (ADR-0052). `Scope::context()` is cached per request (key: its inputs and the callbacks of `optikit_scope_context`) and reads the store's own `woocommerce_currency` option.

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
| `POST /modules/{id}` | `enabled` (bool, optional), `settings` (object, optional) | `{ id, enabled, settings, notices }` (`notices`: `[{ type, message }]` from `optikit_module_saved_notices`, e.g. a font that was just installed); 404 unknown id; 403 `optikit_pro_required` for a locked Pro module; 400 `optikit_invalid_settings` (`data.errors`: key → message) when a `validate` callback refused a value (nothing saved); 409 `optikit_language_inactive` when enabling/configuring a language module whose language is not active (ADR-0021); 409 `optikit_requirements` / `optikit_required_by` (`data.problems`); 500 when `on_enable`/`on_disable` failed (module turned off) |
| `POST /notices/{notice}/dismiss` | — | `notice` = `upsell`, `fault-{id}`, `spam-shield-overlap`, `editor-switcher-overlap` or `classic-widgets-overlap` (the last three: dismissed for good for the current user) |
| `GET /settings/export` | — | settings document (ADR-0014) |
| `POST /settings/import` | `document` (object), `dry_run` (bool) | `{ report: { enabled, disabled, updated, skipped, failed, invalid, language } }`; 400 `optikit_import_format` / `optikit_import_version` |
| `POST /settings/general` | `keep_data` and/or `show_all` (bool; `all_languages` accepted as the old name) | `{ keep_data, show_all }`; 400 `optikit_nothing_to_save` when none is given |
| `GET /site-health/xmlrpc` | — | async Site Health test result (capability `view_site_health_checks`) |
| `GET /fonts` | — | `{ fonts: [...] }`: font library state (slug, name, script, style, state `bundled`/`installed`/`available`/`damaged`/`orphan`, sizes, `usedBy`, `selectedBy`, licence, upstream, last error, face URLs of installed fonts) (ADR-0034) |
| `POST /fonts/{slug}/install` | — | `{ installed, fonts }`; 404 unknown font; 403 `optikit_font_file_mods`; 409 `optikit_font_busy`; 500 download/checksum/write errors (nothing changed) |
| `DELETE /fonts/{slug}` | — | `{ deleted, fonts }`; 409 `optikit_font_in_use` while an enabled module selects it; 404 when not installed or bundled |
| `GET /admin/tabs/{tab}` | — | `{ tab, data }`: structured data of one screen tab (plain values, no markup; `Cache-Control: no-store`); 404 `optikit_unknown_tab`; 500 `optikit_tab_failed` when the tab's data callback threw |

Every route: `permission_callback` = `current_user_can( Plugin::capability() )` (`manage_options` unless filtered). `POST /modules/{id}` answers 503 `optikit_busy` when the settings lock could not be taken. Cookie-authenticated calls need the `wp_rest` nonce (sent by `wp.apiFetch`).

## Hooks

| Hook | Type | Purpose |
|---|---|---|
| `optikit_register_modules` | action ( `Registry` ) | add-ons register module metadata |
| `optikit_loaded` | action ( `Plugin` ) | after enabled modules booted |
| `optikit_module_failed` | action ( `string $id, Throwable $error` ) | a module was turned off by the fail-safe |
| `optikit_categories` | filter ( `array` ) | category id → label on the screen, in display order (ADR-0022) |
| `optikit_subgroups` | filter ( `array` ) | sub-group id → label, in display order (ADR-0022) |
| `optikit_language_label` | filter ( `string $label, string $code` ) | badge text of a module language (ADR-0021) |
| `optikit_country_label` | filter ( `string $label, string $code` ) | badge text of a scope country, e.g. "Iran (IR)" (ADR-0044) |
| `optikit_scope_context` | filter ( `array $context, bool $with_user` ) | active `languages` (locales), `countries`, `currencies` (ADR-0044) |
| `optikit_payment_forms_rate_limit` | filter ( `int $limit` ) | payment starts per IP per 10 minutes on payment forms, default 10 (ADR-0047) |
| `optikit_payment_forms_client_ip` | filter ( `string $ip` ) | visitor IP for that rate limit, default `REMOTE_ADDR` (ADR-0047) |
| `optikit_feature_consumers` | filter ( `array $list, string $feature_id` ) | active consumers of a Feature; a Feature with `consumers` needs one (ADR-0044) |
| `optikit_pro_url` | filter ( `string` ) | "Learn about / Upgrade" link |
| `optikit_jalali_month_names` | filter ( `array` ) | Jalali month names (ADR-0023) |
| `optikit_jalali_machine_formats` | filter ( `array` ) | date formats Jalali Dates keeps Gregorian (ADR-0024) |
| `wp_theme_json_data_theme` (core) | filter | font modules add their front-end fonts to block themes' font families (ADR-0027) |
| `optikit_module_saved_notices` | filter ( `array $notices, string $id, bool $enabled, array $settings` ) | after a module was saved or turned on/off on the screen; listeners may act and return `[ type, message ]` notices (the font library installs a newly selected font, ADR-0034) |
| `optikit_fonts_admin_exclude` | filter ( `array $selectors` ) | elements the admin font never applies to (icon fonts set on an element, code); since 1.21.1 (ADR-0027 amendment) |
| `optikit_fonts_location` | filter ( `array{path, url}` ) | folder and URL of downloaded fonts (default `uploads/optikit-fonts`) |
| `optikit_font_download_url` | filter ( `string $url, string $slug, string $file, string $release` ) | where a font file is downloaded from (mirrors); files are still checked by SHA-256 |
| `optikit_fonts_install_missing` | WP-Cron action | installs fonts selected by enabled modules that are missing (after imports, WP-CLI changes, the 1.9.0 update) |
| `optikit_display_conversions` | filter ( `bool` ) | run the Persian digit/letter display conversions on this request (ADR-0024) |
| `optikit_module_dirs` | filter ( `array` ) | directories add-on module files may live in |
| `optikit_admin_tabs` | filter ( `array` ) | tabs of the OptiKit screen: id → `label`, `script` (URL), `data` (callable returning plain data), optional `version` (added as `?ver=`); see FRONTEND.md |
| `optikit_capability` | filter ( `string` ) | capability for the screen, REST routes and notices (default `manage_options`) |
| `optikit_failsafe_threshold` | filter ( `int` ) | errors within the window that turn a module off (default 2) |
| `optikit_failsafe_window` | filter ( `int` ) | fail-safe window in seconds (default 600) |

Constants: `OPTIKIT_SAFE_MODE` (boot no module), `OPTIKIT_DEBUG` (log module failures with stack traces).

## WP-CLI (ADR-0016)

`wp optikit module list [--all]|enable|disable|get|set`, `wp optikit faults [--clear]`, `wp optikit settings export [<file>]|import <file|-> [--dry-run]|general [<key>] [on|off]`, `wp optikit font list|install <slug>|delete <slug>` (ADR-0034). Classes in `src/Cli/`, registered only under WP-CLI.

## Uninstall (ADR-0014)

`uninstall.php` loads `optikit.php` (nothing boots), and per site: if `general.keep_data` is true, keeps everything; otherwise runs each free module's `on_uninstall()` and deletes `optikit_settings`, `optikit`, `optikit_db_version`, `optikit_module_versions`, `optikit_lock`, `optikit_fonts_errors`, `optikit_fonts_lock`, the folder `uploads/optikit-fonts` and the font cron event (ADR-0034). The user meta `optikit_dismissed_upsell` is deleted unless a site kept its data.

## Admin screen

`Admin\Dashboard` renders a shell (header with version badge, real tab links, empty panels); `Admin\Tab_Registry` holds the tabs (`Admin\Tabs\*_Tab` classes, filter `optikit_admin_tabs`); each tab's script builds its panel from structured data with safe DOM APIs. The Modules tab uses `ctx.categoryView()` (admin.js): category sections with counts, sub-groups, a sticky category bar of real links and search (ADR-0022). Module settings are edited inline under each card on the Modules tab (`Admin\Module_Settings` describes the fields; ADR-0058; the Settings tab was retired in 1.18.0 and `tab=settings` links redirect). Details: `docs/FRONTEND.md`, ADR-0007.

## Tooling and release (ADR-0006)

- One command prepares a release: `tools/release.sh X.Y.Z` (version bump everywhere, checks, tests, assets no-diff, POT, zip, Plugin Check); after the squash-merge `tools/release.sh X.Y.Z --publish --target=<merge sha>` creates the GitHub release (ADR-0017). WordPress.org SVN deployment is a manual step outside this repository (ADR-0053).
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

## Store modules and translations (1.10.0)

- `requires.plugins` (ADR-0036): `Dependencies::plugins_active()` / `inactive_plugin()` / `plugin_version()` (filter `optikit_plugin_version`); `Registry::available()` = language available and required plugins active, used by the Modules/Settings tabs, WP-CLI `module list`, and `Settings_Transfer::availability_error()` (409 `optikit_language_inactive` / `optikit_plugin_inactive`) for REST, WP-CLI and import (report key `plugin`). `Plugin::declare_woocommerce_compatibility()` declares HPOS (`custom_order_tables`) and `cart_checkout_blocks` on `before_woocommerce_init`.
- `Optikit\I18n\Iran_Bank` (ADR-0037): Sheba (mod-97) and card (Luhn) normalizing, validation, `format()` and `mask()`; used by the Refund Bank Details module (`modules/refund-bank-details/`, module version 2.0.0, ADR-0039): `class-refund-bank-details.php` (storage: user meta `_optikit_refund_{holder,sheba,card}` for registered customers, the same keys as order meta for guests through the WooCommerce CRUD; transfer records in order meta `_optikit_refund_transfers`; block checkout via the Additional Checkout Fields API with `hidden`/`required` rules, classic checkout after the billing form; My Account endpoint `refund-bank-details` as a WooCommerce query var with a rewrite self-check; user profile section; refund panel integration through `woocommerce_order_meta_box_do_refund_ajax_data` + `woocommerce_refund_created`; admin-ajax `optikit_refund_transfer` / `optikit_refund_transfer_delete`; privacy exporter/eraser; batched 1.10.0 → 2.0.0 migration on `init`), `views/` (account.php, admin-box.php, profile.php; loaded only where shown), `assets/admin.js|css` (+ .min and maps; order edit screens only). Dates of records: stored Gregorian `Y-m-d`, shown through `Optikit\I18n\Jalali::format()` with Persian digits when the locale is `fa*`. No cron.
- Bundled translations (ADR-0038): `languages/optikit-fa_IR.po/.mo`; `Plugin::bundled_language_dir()` on `lang_dir_for_domain` (WordPress ≥ 6.6) and `Plugin::load_bundled_translation()` (6.0–6.5) use them only when no language pack exists in `wp-content/languages/plugins/`. `tools/release.sh` updates the `.po` from the POT and rebuilds the `.mo`.

## Editor modules (1.21.0, ADR-0061)

- `src/Editor/Choice.php`: pure decision rules of Editor Switcher (role lock → switch link → last editor → blocks stay in the block editor → user default → post type → site default) and role locks; no WordPress calls, unit-tested (`tests/unit/EditorChoiceTest.php`).
- `src/Editor/Native.php`: WordPress's unfiltered answer to "can this post / post type use the block editor" (the module's filters stand aside while it asks); keys of the `map` settings (`block_post_types()`, `roles()`).
- `src/Editor/Overlap.php`: Classic Editor / Classic Widgets / Disable Gutenberg detection (filter `optikit_editor_overlapping_plugins`), card note, one dismissible notice per administrator on the Dashboard and Plugins screens; while such a plugin is active the matching module adds no filters.
- Modules: `modules/editor-switcher/` (class + `assets/block-editor.js` for the block editor switch, `assets/switch-links.js` for the confirmation on row actions), `modules/classic-widgets/`, `modules/block-editor-cleanup/` (`assets/editor-defaults.js` sets the `core/edit-post` preference defaults), `modules/remove-block-css/`.
- Data: post meta `_optikit_editor` (last editor; deleted by the module's `on_uninstall()`), user meta `optikit_editor` (profile default) and `optikit_dismissed_{editor_switcher,classic_widgets}_overlap` (deleted by `uninstall.php`).

