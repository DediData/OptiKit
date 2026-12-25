# Changelog

All notable changes to OptiKit (free core). Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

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
- Developer tooling: Composer, PHPCS (WPCS + PHPCompatibilityWP), PHPStan level 8, CI workflow, `.distignore`, translation template.
- Documentation system for agents (AGENTS.md, docs/, ADRs; ADR-0005).

### Removed
- Bundled Bootstrap and Font Awesome loaders and their settings page; Meta Booster placeholder (ADR-0004). The 1.0.x option `optikit` is deleted on update.
- Runtime `get_plugins()` call, Singleton base class and reflection-based autoloader.

## [1.0.3]
- Last release of the 1.0.x skeleton.
