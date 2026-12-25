# Changelog

All notable changes to OptiKit (free core). Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.1.1] - 2026-12-25

### Changed
- Tested up to WordPress 7.2 (was 6.9) in `readme.txt` (R26).

## [1.1.0] - 2026-12-25

### Added
- Modular architecture: tools are modules switched on or off on the new top-level **OptiKit** screen; modules that are off load no code (ADR-0001).
- Module API for add-ons: `optikit_register_modules`, `optikit_loaded`, `optikit_module_failed`, `optikit_categories`, `optikit_pro_url`, `optikit_module_dirs`.
- REST endpoints `optikit/v1/modules/{id}` and `optikit/v1/notices/{notice}/dismiss` (administrators only, nonce-protected).
- Disable Emojis module (performance).
- Disable XML-RPC module (security): whole API or pingbacks only.
- Locked cards for OptiKit Pro modules (metadata only, ADR-0002), starting with Persian Date (Jalali).
- Fail-safe: a module that errors while loading is turned off and reported in a dismissible notice.
- Single autoloaded option `optikit_settings` with schema validation (ADR-0003); uninstall cleanup.
- Developer tooling: Composer, PHPCS (WPCS + PHPCompatibilityWP), PHPStan level 8, `.distignore`, translation template.
- Documentation system for agents (AGENTS.md, docs/, ADRs; ADR-0005).
- Tabbed OptiKit screen (ADR-0007): Modules (search, cards by category), Settings (one form per module), Pro (add-on status and Pro modules table) and About & Help. Every tab is a real link (`admin.php?page=optikit&tab=<id>`) with deep links and Back/Forward; each tab's script and data load once on first open; switching tabs keeps unsaved input; per-tab Refresh.
- REST endpoint `GET optikit/v1/admin/tabs/{tab}` (structured tab data, administrators only) and filter `optikit_admin_tabs` for add-on tabs.
- Version badge (OptiKit, and OptiKit Pro when active) in the corner of the screen.
- Settings schema `format` (`email`, `url`) for string fields: sanitized with `sanitize_email` / `esc_url_raw` and rendered `dir="ltr"`; all Latin inputs are left-to-right, also in RTL.
- Minified CSS/JS with source maps (`tools/build-assets.sh`, esbuild); sources kept and loaded with `SCRIPT_DEBUG` (ADR-0006).
- Local release tooling: `tools/build-zip.sh` builds `optikit-<version>.zip` honouring `.distignore` (ADR-0006).

### Changed
- Admin UI redesigned: modern cards, switches, pill tabs, centered table headers, admin colour-scheme aware, one RTL-ready stylesheet (logical properties) instead of `admin.css` + `admin-rtl.css`.
- All admin DOM is built with `createElement`/`textContent`/validated `setAttribute`; no HTML strings in JavaScript (ADR-0007).
- Development process: no GitHub Actions; local checks only; every change is a branch + PR squash-merged immediately and released (ADR-0006).

### Removed
- The GitHub Actions CI workflow added during 1.1.0 development (ADR-0006).
- Bundled Bootstrap and Font Awesome loaders and their settings page; Meta Booster placeholder (ADR-0004). The 1.0.x option `optikit` is deleted on update.
- Runtime `get_plugins()` call, Singleton base class and reflection-based autoloader.

## [1.0.3]
- Last release of the 1.0.x skeleton.
