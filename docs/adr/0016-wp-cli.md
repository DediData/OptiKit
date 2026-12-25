# ADR-0016: WP-CLI commands

- Status: Accepted
- Date: 2026-12-26

## Context

Agencies and the release/smoke tooling need to manage modules without the browser.

## Decision

Registered only when `WP_CLI` is defined (`Cli\Command::register()` on `plugins_loaded`):

- `wp optikit module list [--format]` (also locked Pro catalogue entries), `enable <id>...`, `disable <id>...` (same path as the screen: migrate, `on_enable`/`on_disable`, fail-safe), `get <id> [<key>] [--format]`, `set <id> <key> <value>` (validated by the schema; a warning when the value was not accepted as given; JSON for list values).
- `wp optikit faults [--clear] [--format]`.
- `wp optikit settings export [<file>]`, `wp optikit settings import <file|-> [--dry-run]` (same format and validation as the Tools tab, ADR-0014).

## Consequences

- Scriptable configuration; the smoke test (`tools/smoke.sh`) uses these commands.
- The commands live in `src/Cli/` and are never loaded on web requests.
