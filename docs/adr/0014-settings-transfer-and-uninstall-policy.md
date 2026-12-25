# ADR-0014: Settings import/export and the uninstall data policy

- Status: Accepted
- Date: 2026-12-26

## Context

Site owners asked for a way to copy OptiKit's configuration between sites and to back it up, and the plugin deleted everything on uninstall without a choice. Modules also had no hook to remove their own data (options, cron events, tables) on uninstall.

## Decision

1. **Format.** A JSON document `{ format: "optikit-settings", format_version: 1, plugin_version, exported_at, enabled: [ids], modules: { id: { key: value } }, general: { keep_data } }`. Export includes settings of modules that are not registered now (kept as stored).
2. **Import** (`Core\Settings_Transfer`, shared by REST and WP-CLI) refuses other formats and newer `format_version`s; validates each registered module's values through its schema (unknown keys dropped); skips (and reports) ids not registered on this site; changes the enabled state only of registered modules, through the same path as a switch (migrate, `on_enable`/`on_disable` through the fail-safe); never touches modules that are not in the document. A dry run reports the changes without applying them.
3. **Screen.** New **Tools** tab: download the export, check/import a file (file input, `dir="ltr"`), and the keep-data switch. REST: `GET optikit/v1/settings/export`, `POST optikit/v1/settings/import` (`document`, `dry_run`), `POST optikit/v1/settings/general` (`keep_data`); OptiKit capability + REST nonce like every route.
4. **Uninstall policy.** Default: deleting OptiKit removes its data (the WordPress norm), now explicitly controlled by `general.keep_data` ("Keep OptiKit data when the plugin is deleted", default off). When off, `uninstall.php` runs each free module's `on_uninstall()` (errors ignored) and deletes `optikit_settings`, `optikit`, `optikit_db_version`, `optikit_module_versions`, `optikit_lock` per site; the user meta `optikit_dismissed_upsell` is deleted unless a site kept its data. Add-on modules are uninstalled by their add-on.

## Consequences

- Moving a configuration between sites is a download and an upload (or `wp optikit settings export|import`).
- Keeping data is an explicit, visible choice.
- `uninstall.php` loads `optikit.php` (constants and autoloader only; nothing boots because the plugin is inactive).
