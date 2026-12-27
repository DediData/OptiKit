# ADR-0038: Bundled Persian translation with WordPress.org language packs taking precedence

- Status: Accepted
- Date: 2026-12-28

## Context

Most OptiKit modules are for Persian sites, yet the plugin speaks English until volunteers translate it on translate.wordpress.org. R88 asks to ship a Persian translation. WordPress loads translations of wp.org plugins just in time from `wp-content/languages/plugins/`; it does not look into the plugin's own `languages/` folder unless the plugin registers it. `load_plugin_textdomain()` would register it, but Plugin Check reports it as discouraged for wp.org plugins.

## Decision

1. Ship `languages/optikit-fa_IR.po` and `.mo` (generated from the POT with `wp i18n make-mo`). OptiKit's admin scripts get their texts from PHP (tab data), not from `wp.i18n`, so no JSON translation files are needed; when a script starts using `wp.i18n`, add `wp i18n make-json` output and `wp_set_script_translations()`.
2. Loading: the filter `lang_dir_for_domain` (WordPress ≥ 6.6) returns OptiKit's `languages/` folder only when WordPress found no file for the `optikit` domain and locale in `wp-content/languages/plugins/` **and** the bundled `.mo` exists. A language pack from translate.wordpress.org therefore always wins; the bundled file is the fallback. WordPress 6.0–6.5: the same fallback through `load_textdomain()` on `init`.
3. `tools/release.sh` updates the `.po` from the new POT (`wp i18n update-po`) and regenerates the `.mo` (`wp i18n make-mo`) so they never drift; untranslated strings fall back to English.
4. The translation is also the basis for translate.wordpress.org: it can be imported there by a Persian translation editor.

## Consequences

- Persian sites get a Persian OptiKit immediately; future string changes need the `.po` updated in the same PR (untranslated strings stay English).
