# ADR-0018: Module API v2: settings field types, sections, conditions and validation

- Status: Accepted
- Date: 2026-12-26

## Context

Module settings in 1.2 had four types (`bool`, `int`, `string`, `enum`) and no way to explain a field, group fields, hide fields that do not apply, or refuse a value with a message. Upcoming modules (redirects, header rules, Persian helpers) need lists, multi-choice values, colours and URLs, and their authors (often AI agents) need one clear, safe contract.

## Decision

1. New field types, sanitized on the server by `Optikit\Core\Fields` (`Settings::sanitize_value()` delegates to it): `textarea` (`sanitize_textarea_field`, `max_length` 2000), `select` (same as `enum`), `multiselect` (array, subset of `choices`, in choice order), `list` (array of rows; `fields` = row schema of simple types only, no nesting; `max_items`, default 50), `color` (`#rrggbb`, lower case), `url` (http/https), `email`. The 1.2 types and `string` + `format` keep working unchanged.
2. Common keys: `section` (section id; titles in `labels['sections']`), `show_if` (field key => value or list of values; all conditions must match one value; conditions on unknown fields are dropped), `validate` (callable `( $value, array $values ): true|string|WP_Error`).
3. Translated texts stay in the `labels` callable (never translated on `plugins_loaded`): `settings` (row fields of a list as `list.sub`), `choices`, `help`, `placeholders`, `sections`.
4. Saving: values are sanitized first; then the `validate` callbacks of the **visible** fields run on the would-be values; if any fails, nothing is saved and REST answers 400 `optikit_invalid_settings` with `data.errors` (field key => message). The Settings tab shows each message under its field (`role="alert"`, `aria-invalid`). WP-CLI `module set` refuses with the messages; settings import skips that module and reports it as `invalid`. A validator that throws counts as "not valid" and does not trip the fail-safe (it is not module boot code).
5. Hidden fields keep their stored value and are not validated; the browser does not validate them either (their inputs are disabled while hidden).
6. The Settings tab builds every control with `el()` (ADR-0009); Latin inputs (`url`, `email`, `color`, `int`, `dir: ltr`) are `dir="ltr"`.

## Consequences

- Modules get rich settings without custom admin code; values that reach module code always have the declared shape.
- `Settings::FIELD_TYPES` now equals `Fields::TYPES`; code that relied on the four-item list sees more types.
- Validation runs only on save paths (REST, WP-CLI, import), never on page views.
