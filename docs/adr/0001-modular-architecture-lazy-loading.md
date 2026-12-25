# ADR-0001: Modular architecture with lazy loading

- Status: Accepted
- Date: 2026-12-25

## Context

The owner wants OptiKit to replace many small single-purpose plugins with one toolkit whose tools can be switched on and off trivially, while staying fast, secure and easy to extend. The 1.0.x skeleton was a single class tree with a Singleton base, a reflection-based autoloader, `get_plugins()` at runtime and hard-wired features.

## Decision

- Every tool is a **module**: `modules/<id>/module.php` (metadata array) plus `modules/<id>/class-<id>.php` (class extending `Optikit\Core\Module`).
- The `Registry` reads metadata only for enabled modules on normal requests, and the whole catalogue only on the OptiKit screen and its REST endpoint. A module's class file is required only when the module is enabled **and** its declared `contexts` (admin, frontend, rest, cron, all) match the request.
- Free module ids are whitelisted in `Registry::CORE_MODULES`; directories are never scanned.
- Labels are a callable in the metadata, so metadata can be read on `plugins_loaded` without loading translations early (WordPress 6.7+ notice).
- `Optikit\Core\Plugin` is a small lazy service container instead of a Singleton per class; `optikit()` is the single global accessor.
- Core code is PSR-4 (`Optikit\` → `src/`, `src/Core/Plugin.php`); WPCS file-name sniffs are excluded for `src/` only. Module class files keep the WordPress `class-*.php` naming.
- Each module boot is wrapped in a fail-safe (`Registry::safely()`): a `Throwable` turns the module off and shows a dismissible notice.
- Constants `OPTIKIT_VERSION/FILE/PATH/URL` replace reading the plugin header at runtime.

## Consequences

- Adding a module is two files and one whitelist entry; turning one off removes all its code from the request.
- A broken module cannot take the site down through its boot code; errors inside its later hook callbacks are not caught (documented limit; WordPress recovery mode handles fatal errors).
- `OPTIKIT_VERSION` must be bumped together with the plugin header.
