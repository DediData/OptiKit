# ADR-0002: Free core on WordPress.org, Pro as a separate add-on plugin

- Status: Accepted
- Date: 2026-12-25

## Context

OptiKit is published on WordPress.org; a Pro edition has all features. WordPress.org plugin guidelines forbid locked or trial code in a hosted plugin (guideline 5), forbid a hosted plugin installing or updating premium code from elsewhere (guideline 8), and require upsells and notices to be limited and dismissible (guideline 11). The owner still wants free users to see that Pro modules exist.

## Decision

- `DediData/OptiKit` (slug `optikit`) is the complete free plugin: module system, admin screen, free modules. It contains **no Pro code**.
- `DediData/OptiKit-Pro` is a separate plugin with the header `Requires Plugins: optikit`. It registers its modules on the `optikit_register_modules` action with `$registry->register( $meta )`; its module classes extend `Optikit\Core\Module`.
- The free plugin ships only metadata of Pro modules in `pro-modules.php` (id, category, translated name and description). While the add-on is missing, the screen shows them as locked cards with a "Pro" badge and an upgrade link; the REST endpoint refuses to enable them (403 `optikit_pro_required`). When the add-on registers the same id, the card unlocks.
- Upsell appears only on the OptiKit screen: the locked cards and one notice that each user can dismiss permanently. No notices elsewhere in wp-admin, no nag on the dashboard or Plugins screen.
- The free plugin never downloads, installs or updates the add-on. Pro licensing and updates live entirely in the add-on.

## Consequences

- The free plugin is fully functional on its own and passes guideline 5/8/11 review.
- Each Pro module needs an entry in `pro-modules.php` (free repo) and a registration in the add-on (Pro repo) with the same id; keep `docs/FEATURES.md` in both repos in sync.
- The add-on depends on the core's public API (`Module`, `Registry::register()`, the hooks); breaking changes to it need a major version and an ADR.
