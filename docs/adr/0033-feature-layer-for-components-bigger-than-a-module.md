# ADR-0033: Feature layer for components bigger than a module

- Status: Accepted (design; nothing is implemented yet — the first Feature implements it and may refine details in an amending ADR)
- Date: 2026-12-27

## Context

Everything in OptiKit so far is a **module**: a small on/off tool with a few settings, shown as a card on the Modules tab, settings on the Settings tab (ADR-0001, ADR-0018, ADR-0022). The owner set an architecture rule on 2026-12-27 (R82), in his words:

> "Not everything in OptiKit must be a module. Some things are bigger than a module and need their own menu/screen and dedicated capabilities (add, edit, list, delete...). Do not put everything in the Modules area."

Candidates the owner has in mind (invoices, shipping methods, payment gateways, video feeds) need list/edit screens, their own data, their own permissions and their own API routes. Forcing them into a module card with a settings form would make the Modules area unusable and the code hard to keep safe.

## Decision

### 1. Two kinds of components

| | Module (existing) | Feature (new) |
|---|---|---|
| Size | one small behaviour, a few settings | a sub-application |
| Where the owner manages it | card on the Modules tab, form on the Settings tab | card on a new **Features** tab (enable/disable + "Open"), then **its own screen(s)** in the OptiKit menu |
| Data | only its settings in `optikit_settings` | its settings plus its own data: custom tables and/or a custom post type, versioned |
| Permissions | `Plugin::capability()` (manage_options by default) | its own capabilities (`optikit_<feature>_<action>`: view, create, edit, delete, manage…) |
| API | shared `optikit/v1/modules/{id}` | its own routes `optikit/v1/<feature>/…` |

Use a **Feature** when any of these is true: it needs a list/add/edit/delete screen; it stores records beyond a few settings; it needs permissions other than "site administrator"; it exposes its own REST resources; it integrates as a WooCommerce extension point with its own admin (payment gateway, shipping method with tables, invoice documents); it runs stateful background jobs. Otherwise it is a **module**. Small toggles stay modules; a Feature must not be used to avoid writing a small module. When unsure, record the choice in the requirement and, if it sets a precedent, in an ADR.

### 2. Shape (free core: `features/<id>/`; add-ons: same layout in the add-on)

```
features/<id>/
  feature.php            metadata array, read without loading code (like module.php): id, class, file, category,
                         languages, requires (wp, php, php_extensions, plugins e.g. woocommerce/woocommerce.php),
                         version (data schema version), capabilities, screens, settings schema, labels callable
  class-<id>.php         extends Optikit\Core\Feature (boot(), on_enable(), on_disable(), migrate($from), on_uninstall())
  screens/<screen>.php   one PHP data class per screen/tab (structured data, no HTML building in JS strings)
  assets/js/screens/<screen>.js (+ .min.js + .map)   one builder per screen/tab, el() only
  migrations/            ordered, idempotent steps keyed by schema version
```

`features/manifest.php` is generated like `modules/manifest.php` (ADR-0020). Add-ons register Features through a new `optikit_register_features` action; the free core lists Pro Features as metadata-only locked cards (ADR-0002 still holds: no Pro code in the free plugin, no locked code).

### 3. Lifecycle and loading

- Enabled state lives in `optikit_settings['features'][<id>]` (same delta writes and lock, ADR-0008); the feature's own data never lives in `optikit_settings`.
- A disabled Feature loads no code, registers no menu, no routes, no hooks. An enabled Feature loads only for the contexts it declares (ADR-0020), under the same fail-safe (ADR-0013), language scoping (ADR-0021) and requirements/conflicts checks (ADR-0019, extended with `requires.plugins`). A Feature whose required plugin (e.g. WooCommerce) is inactive is hidden and does not boot, and answers 409 on enable, like a language module.
- Disabling never deletes data. Uninstall (ADR-0014): unless "keep data" is on, each Feature's `on_uninstall()` drops its tables, options, CPT posts and scheduled events, per site on multisite.

### 4. Admin screens

- The OptiKit top-level screen gets a **Features** tab (real link, lazy, ADR-0007) with cards: name, description, state switch, required plugins, version, and an "Open" link.
- Each enabled Feature the current user may view adds a submenu page under the OptiKit menu: `admin.php?page=optikit-<id>`, rendered by the same shell (header, version badge, real tab links, empty panels) with its own tab registry (`&tab=<screen>`), each tab's PHP data + JS builder loaded on first open and only once, hidden not destroyed on switch, deep links and Back/Forward working. Edit screens use real URLs (`&tab=edit&item=<id>`), so "open in new tab" works.
- Same UI rules as the rest: full-width fluid layout, RTL-perfect logical CSS, centered table headers, `dir="ltr"` Latin inputs, minified CSS/JS + source maps, no innerHTML.

### 5. Capabilities

- Each Feature declares its capabilities (e.g. `optikit_invoices_view`, `optikit_invoices_edit`). By default they are granted dynamically (`user_has_cap` filter) to users who have the Feature's base capability (`Plugin::capability()`, or `manage_woocommerce` for store Features) — no role is written to the database, so nothing is left behind on uninstall. A filter `optikit_feature_capabilities` lets a site map them to other roles; a later "Permissions" screen may store a role map in the Feature's own option.
- Every screen, REST route and action checks the specific capability, plus a nonce for cookie requests.

### 6. REST

Routes under `optikit/v1/<feature>/…`, registered only when the Feature is enabled, each with a `permission_callback` on its capability, full argument schemas (`sanitize_callback`/`validate_callback`), pagination for lists, and no data in error messages. Public endpoints (e.g. payment callbacks) are explicit, documented, rate-limited where possible and verify their own signatures/state.

### 7. Data and migrations

- Custom tables are named `{$wpdb->prefix}optikit_<feature>_<table>`, created/updated with `dbDelta()` by ordered migrations; the schema version is stored per Feature (`optikit_feature_versions`) and migrations run once, under the existing lock, from the existing upgrade routine (ADR-0012). Prefer core objects when they fit (a CPT, WooCommerce order meta through the HPOS-compatible CRUD API) over new tables.
- All queries use `$wpdb->prepare()`; no data conversions in storage (ADR-0024 still applies to display).

### 8. Shared core services

Features reuse, not copy: settings and field types (ADR-0018), i18n and the Jalali/digits engine (ADR-0023), fonts, the asset build (ADR-0006), `el()` DOM helper (ADR-0007), the fail-safe, WP-CLI (`wp optikit feature list|enable|disable`), Site Health, settings export/import (settings only; data export is each Feature's own screen).

## Consequences

- The Modules area stays a place for small toggles; larger components get proper screens and permissions.
- New core pieces are needed before the first Feature: `Core\Feature`, `Core\Feature_Registry` (sharing validation, contexts, fail-safe and requirement code with `Registry`), the Features tab, the submenu shell, capability mapping, `requires.plugins`, per-Feature migrations and uninstall. They are built with the first Feature, in the same PR, with tests only where behaviour is non-obvious (migrations, capability checks).
- The planned WooCommerce work (R80, on hold) and the owner's own store plugins under study are classified per this ADR when they are scheduled.
- AGENTS.md, ARCHITECTURE.md and MODULE_API.md point to this ADR; FEATURE_API.md is written with the first implementation.
