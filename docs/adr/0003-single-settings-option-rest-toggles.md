# ADR-0003: One autoloaded settings option, changed through REST

- Status: Accepted
- Date: 2026-12-25

## Context

Every request must know which modules are enabled. Separate options per module would add queries or pollute the options table; the Settings API form posts of the skeleton reload the whole page for each change.

## Decision

- All settings live in one autoloaded option `optikit_settings`: `version`, `enabled` (list of ids), `modules` (per-module settings), `faults` (modules turned off by the fail-safe).
- Per-module settings are validated against the module's schema (`bool`, `int`, `string`, `enum`) on write and on read; unknown keys are dropped.
- The OptiKit screen changes settings through `POST optikit/v1/modules/{id}` (`enabled`, `settings`), with `permission_callback` `manage_options` and the `wp_rest` nonce sent by `wp.apiFetch`. Notices are dismissed through `POST optikit/v1/notices/{notice}/dismiss`.
- The 1.0.x option `optikit` (Bootstrap/Font Awesome flags) is deleted on activation and on the first admin request after updating.

## Consequences

- Zero extra queries per request; toggles save instantly without a page reload.
- The option grows with module settings; modules must keep their settings small (large data belongs in its own non-autoloaded option, decided per module with an ADR).
- The screen needs JavaScript to save (a `noscript` warning is shown).
