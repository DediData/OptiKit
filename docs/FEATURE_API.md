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
| `base_capabilities` | no | any one of them grants the Feature's capabilities (default the OptiKit capability). Filter `optikit_feature_capabilities` |
| `docs_url` | no | https link shown on the Features tab |

## Class (`Optikit\Core\Feature`)

```php
final class My_Feature extends \Optikit\Core\Feature {
	public function boot(): void {}            // hooks only; runs on every request while enabled
	public function screens(): array {         // tabs of the page, in order
		return array(
			'items' => array( 'label' => __( 'Items', 'optikit' ), 'capability' => $this->cap( 'view' ), 'data' => array( $this, 'items_data' ) ),
		);
	}
	public function register_routes(): void {} // rest_api_init, only while enabled; check $this->cap(…) in every permission_callback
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
- Schema versions in `optikit_feature_versions` (not autoloaded). Tables: `{prefix}optikit_<id>_<table>` (or a clear `{prefix}optikit_<name>`), every query through `$wpdb->prepare()`.
- `uninstall.php` calls `on_uninstall()` of every free Feature unless "Keep data" is on.

## Not yet available

Pro Features as locked cards on the Features tab, `wp optikit feature …`, Features in settings export/import, a Permissions screen (ROADMAP.md).
