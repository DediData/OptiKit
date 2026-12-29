# ADR-0021: Language-scoped modules

- Status: Accepted (extended by ADR-0044: languages are one dimension of a scope; the option is now "Show all items")
- Date: 2026-12-26

## Context

OptiKit will ship modules that only make sense for one language or script (Persian dates and digits, Arabic/Persian letters, RTL editor fixes). The owner requires that an English site never sees them: they must not appear on the screen, cannot be turned on and never boot, unless the site (or the admin user) actually uses that language. Multilingual sites and agencies still need a way to use them anyway.

## Decision

1. Module metadata `languages` (registered modules, add-on modules and locked entries of `pro-modules.php`): a list of language codes or locale prefixes, e.g. `array( 'fa' )` (matches `fa_IR`, `fa_AF`) or `array( 'fa_IR' )` (exact locale and its variants). Normalized by `Optikit\Core\Languages::normalize()`; invalid codes are dropped. Empty (default) = general module.
2. A language module is **available** when one of its languages matches:
   - the site language `get_locale()` (Settings > General, as filtered by multilingual plugins), in every request; or
   - the current user's admin language `get_user_locale()`, but only for that user's admin screens and actions: the Modules/Settings/Pro tabs, REST calls of the OptiKit screen, WP-CLI with `--user`, and **booting on `admin` and `ajax` requests**.
   Front-end, REST (booting), cron, login and WP-CLI requests boot language modules by the site language only, so every visitor, every cached page and every background job sees the same behaviour. The owner accepted this rule (2026-12-26).
3. Plugin-wide option `general.all_languages` ("Show modules for all languages", Tools tab, default off; REST `POST settings/general`, WP-CLI `wp optikit settings general all_languages on|off`, included in export/import) makes every language module available everywhere.
4. When a module is not available it is completely hidden: not on the Modules, Settings or Pro tabs, not booted (`Registry::boot_enabled()` checks `language_available()` with the user locale only for admin/ajax), `wp optikit module list` hides it unless `--all` (status `hidden (on|off|locked)`). Turning it on or changing its settings is refused with HTTP 409 `optikit_language_inactive` (REST), an error (WP-CLI) or a `language` entry in the import report. Turning it **off** is never refused. Its stored enabled flag and settings are kept, so it resumes when the language becomes active again.
5. Import applies the document's `all_languages` value first, so a file exported with the option on imports its language modules.
6. Cards of language modules carry one badge per language: native name / English name (`Languages::label()`, filter `optikit_language_label`), e.g. "فارسی / Persian". A shown module whose language is not the site language carries a note saying why it is shown and where it runs.

## Consequences

- English sites carry no cost and no clutter from language modules.
- A Persian admin on an English site gets the module on their admin screens only; front-end output never depends on who is logged in.
- Every new language module must declare `languages`; reviewers check it (MODULE_API.md §2).
- Add-ons use the same key; older cores ignore it (the module then behaves as a general module).
