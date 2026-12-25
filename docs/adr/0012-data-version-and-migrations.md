# ADR-0012: Data version in its own option, ordered migrations, module migrate()

- Status: Accepted
- Date: 2026-12-26

## Context

Up to 1.1.2 the only upgrade logic was "create `optikit_settings` and delete the 1.0.x option when the settings are missing", run on admin requests. The settings structure has its own `version` key, but nothing recorded which plugin version last touched the data, so later data changes (renamed settings, new structures, module data) had no place to run, and modules could not convert their own data.

## Decision

1. The plugin's data version is the autoloaded option `optikit_db_version` (string, the `OPTIKIT_VERSION` that last upgraded). It is separate from `optikit_settings['version']`, which only describes the settings array layout.
2. `Core\Migrations::maybe_upgrade()` runs on `admin_init` (priority 1), on `init` in WP-CLI and on activation, never on front-end page views. When the stored version differs from `OPTIKIT_VERSION`, every step in `steps()` whose version is newer than the stored one runs in ascending order; steps are idempotent. Step `1.1.0` is the former legacy upgrade (delete `optikit`, create `optikit_settings`); step `1.2.0` is empty (only the version moved).
3. Modules may declare `version` in their metadata (`1.2.3` form) and implement `migrate( string $from )`. Stored module versions live in `optikit_module_versions` (not autoloaded). When the metadata version is newer than the stored one, `migrate( $from )` runs through the fail-safe (immediately disabling on error) — for enabled modules during `maybe_upgrade()`, for disabled modules just before they are turned on. A module seen for the first time only gets its version stored (no `migrate('')`).

## Consequences

- Front-end requests are unaffected: `maybe_upgrade()` does not run there (the autoloaded `optikit_db_version` costs no query).
- Future data changes add a step; module authors get a hook for their own data.
- `uninstall.php` also deletes `optikit_db_version` and `optikit_module_versions`.
