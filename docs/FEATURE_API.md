# Feature API

How to write a **Feature**: a component bigger than a module, with its own page under the OptiKit menu, its own capabilities, REST routes and data (ADR-0033, ADR-0040). Small on/off tools stay modules (docs/MODULE_API.md). The first Feature is Payment Gateways (`features/payments/`, docs/PAYMENTS.md); read it as the reference implementation.

## Files

```
features/<id>/feature.php                  metadata (array), read without loading code
features/<id>/class-<id>.php               class extending Optikit\Core\Feature
features/<id>/assets/js/screens/<s>.js     one builder per screen (+ .min.js + .map, tools/build-assets.sh)
src/<Namespace>/…                          the Feature's other PHP classes (PSR-4 autoloaded on first use)
```

Run `php tools/build-manifest.php` after adding or removing a Feature (writes `features/manifest.php`). Add-ons call `$registry->register( $meta )` on the `optikit_register_features` action, with `assets_url` pointing at their own assets folder.

## Metadata (`feature.php`)

| Key | Required | Meaning |
|---|---|---|
| `id` | yes | `[a-z0-9-]{2,40}`; page `optikit-<id>`, REST `optikit/v1/<id>/…`, capabilities `optikit_<id with _>_<action>` |
| `class`, `file` | yes | Feature class and its file |
| `labels` | yes | callable returning `name`, `menu`, `description` (translated at call time, never on `plugins_loaded`) |
| `version` | no | integer data-schema version (0 = no data); `migrate( $from )` runs when it grows |
| `requires` | no | as modules: `php`, `wp`, `php_extensions`, `plugins` (ADR-0019, ADR-0036). Unmet = cannot be turned on (409), does not boot |
| `capabilities` | no | actions, e.g. `array( 'view', 'manage' )` |
| `base_capabilities` | no | a list (any one of them grants every capability of the Feature) or a map `action => list` (since 1.15.0, ADR-0052: e.g. `view` for store managers, `manage` for administrators only); an action without an entry gets the OptiKit capability. Filter `optikit_feature_capabilities` |
| `docs_url` | no | https link shown on the Features tab |
| `languages`, `countries`, `currencies` | no | scope (ADR-0044): the Feature is shown, can be turned on and boots only where every declared dimension matches (site/admin language; WooCommerce store country and currency; filter `optikit_scope_context`), or with "Show all items" on |
| `setup` | no | callable run early on every request while the Feature is enabled (before any Feature boots, also outside its scope check), for cross-Feature filters such as `optikit_feature_consumers` and `optikit_scope_context` (ADR-0047). Keep it tiny: no queries beyond cached options |
| `consumers` | no | callable returning the ids of the built-in consumers active now (e.g. `array( 'woocommerce' )` when WooCommerce is loaded). When set, the Feature also needs one active consumer; plugins add theirs with the filter `optikit_feature_consumers( $list, $feature_id )` (add it when the plugin file loads) |

A Feature that is not available here (ADR-0044) has no card on the Features tab (the tab is left out when no Feature is available), no menu, no admin REST routes, no capabilities and does not boot; turning it on answers 409 `optikit_feature_unavailable`. Its stored state and data are kept. What is already in flight still works (ADR-0052): `boot_always()` and `register_always_routes()` run whenever the Feature is enabled, whatever its scope (e.g. the payment callback route, consumers that record a payment's result, background re-checks); `boot()` and `register_routes()` only where it is available.

## Class (`Optikit\Core\Feature`)

```php
final class My_Feature extends \Optikit\Core\Feature {
	public function boot(): void {}            // hooks only; runs on every request while enabled
	public function screens(): array {         // tabs of the page, in order
		return array(
			'items' => array( 'label' => __( 'Items', 'optikit' ), 'capability' => $this->cap( 'view' ), 'data' => array( $this, 'items_data' ) ),
		);
	}
	public function register_routes(): void {} // rest_api_init, only while enabled and available; check $this->cap(…) in every permission_callback
	public function boot_always(): void {}      // optional: hooks for work in flight, run whenever enabled (also outside the scope), before boot()
	public function register_always_routes(): void {} // optional: routes that must exist whenever enabled (a public callback)
	public function migrate( int $from ): void {} // idempotent (dbDelta), runs before on_enable() and after updates
	public function on_enable(): void {}
	public function on_disable(): void {}       // never delete data here
	public function on_uninstall(): void {}     // drop tables, delete options and events
}
```

Helpers: `$this->id()`, `$this->name()`, `$this->cap( 'manage' )`, `$this->url( 'items' )`.

## Screens

- The page `admin.php?page=optikit-<id>&tab=<screen>` uses the OptiKit shell and `assets/admin/js/admin.js` (ADR-0007): real tab links, the current screen's data preloaded, other screens loaded on first open from `GET optikit/v1/<id>/screens/<screen>` (the screen's capability), panels hidden not destroyed, a Refresh button per screen.
- A screen script calls `window.optikitAdmin.registerTab( '<screen>', { mount( root, data, ctx ) { … } } )` and builds DOM only with `ctx.el()` (no `innerHTML`). `ctx.api( path, method, data )` calls the REST API with the nonce; `ctx.l10n` has the shell strings; `ctx.sprintf()` replaces `%s`.
- Data callables return plain arrays (no markup) and the translated strings the script needs (`i18n`).
- UI rules: `dir="ltr"` on Latin inputs, centered table headers, logical CSS properties (RTL), admin colour scheme, minified assets with source maps.

## Lifecycle, data and uninstall

- On: requirements checked → `migrate( stored → version )` → `on_enable()` → stored in `optikit_settings['features']`. Off: `on_disable()`; data kept.
- Schema versions in `optikit_feature_versions` (autoloaded since 1.15.0: read on every admin request). Migrations run on `admin_init` for every enabled Feature, also outside its scope (ADR-0052). Tables: `{prefix}optikit_<id>_<table>` (or a clear `{prefix}optikit_<name>`), every query through `$wpdb->prepare()`.
- `uninstall.php` calls `on_uninstall()` of every free Feature unless "Keep data" is on.

## Not yet available

Pro Features as locked cards on the Features tab, `wp optikit feature …`, Features in settings export/import, a Permissions screen (ROADMAP.md).
