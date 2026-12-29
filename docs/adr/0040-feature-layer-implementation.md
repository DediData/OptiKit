# ADR-0040: Feature layer implementation (amends ADR-0033)

- Status: Accepted
- Date: 2026-12-29
- Amends: [ADR-0033](0033-feature-layer-for-components-bigger-than-a-module.md) (design) with the details of the first implementation (Payment Gateways, 1.12.0)

## Context

ADR-0033 designed Features (components bigger than a module) and left the details to the first Feature. The owner asked for Payment Gateways as that first Feature on 2026-12-29 (R90), with their own admin page under OptiKit, not in the Modules area.

## Decision

1. **Where the code lives.** `features/<id>/feature.php` (metadata array, read without loading code), `features/<id>/class-<id>.php` (the class extending `Optikit\Core\Feature`) and `features/<id>/assets/` (screen scripts, `js/screens/<screen>.js` + `.min.js` + `.map`). The Feature's other PHP code lives under `src/` in its own namespace (`src/Payments/` = `Optikit\Payments\…`) so the PSR-4 autoloader loads it on first use; nothing is required up front, so a disabled Feature still loads no code. `features/manifest.php` lists the free Feature ids and is written and checked by `tools/build-manifest.php` (also run by `tools/release.sh`).
2. **Metadata keys:** `id`, `class`, `file`, `version` (integer data-schema version), `requires` (same shape as modules, ADR-0019/0036), `capabilities` (action names, e.g. `view`, `manage`), `base_capabilities` (any one grants them; default `Plugin::capability()`), `labels` (callable: name, menu, description), optional `docs_url`, `assets_url` (add-ons).
3. **State and boot.** On/off lives in `optikit_settings['features'][<id>] = true` (same locked delta writes as modules). `Core\Feature_Registry` (service `features`, `optikit()->features()`) boots each enabled Feature whose requirements are met on `plugins_loaded`, after modules, inside `try/catch`; `OPTIKIT_SAFE_MODE` boots none. Fatal errors in Feature code are not yet attributed by the module fail-safe (ADR-0013); a later ADR may extend it.
4. **Lifecycle.** Turning a Feature on runs `migrate( $from )` (when the schema version in its metadata is newer than the stored one in the non-autoloaded option `optikit_feature_versions`) and then `on_enable()`; turning it off runs `on_disable()` and never deletes data. Admin requests re-run pending migrations after updates (`admin_init`). `uninstall.php` calls every free Feature's `on_uninstall()` unless "keep data" is on, then deletes `optikit_feature_versions`.
5. **Capabilities** `optikit_<id>_<action>` are granted dynamically on `user_has_cap` to users holding one of the base capabilities, only while the Feature is enabled; filter `optikit_feature_capabilities` changes the base list. No role is written.
6. **Admin.** The OptiKit screen gets a **Features** tab (after Modules): one card per Feature with an on/off switch (`POST optikit/v1/features/{id}`, `Plugin::capability()`), unmet requirements and a real "Open" link. Each booted Feature adds a submenu page `admin.php?page=optikit-<id>` (capability of its first screen the user may open), rendered by `Admin\Feature_Screen` with the same shell and the same `assets/admin/js/admin.js` as the OptiKit screen: real tab links `&tab=<screen>`, the current screen's data preloaded, other screens' scripts and data loaded on first open from `GET optikit/v1/<id>/screens/<screen>` (permission: the screen's capability), panels hidden not destroyed, Refresh per tab. A screen is declared by the Feature's `screens()` (label, capability, data callable).
7. **Not in this release:** Pro Features as locked cards, WP-CLI `wp optikit feature …`, Feature state in settings export/import, a Permissions screen. They are recorded in the roadmap.

## Consequences

- A second Feature needs only its metadata, class, screens and scripts; docs/FEATURE_API.md is the contract.
- Feature screens reuse every UI rule of the OptiKit screen for free (RTL, real links, lazy tabs, anti-XSS `el()`).
