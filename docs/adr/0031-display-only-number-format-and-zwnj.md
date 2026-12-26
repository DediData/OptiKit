# ADR-0031: Persian digits in formatted numbers and half-space fixes are display-only

- Status: Accepted (applies ADR-0024)
- Date: 2026-12-27

## Context

Two former Pro catalogue items became free modules (R78, R79): Persian digits in numbers formatted with `number_format_i18n()`, and a Persian half-space (ZWNJ, U+200C) fixer. The catalogue described the fixer as working "when you save, with a preview"; the owner asked for display-only, conservative fixes. `number_format_i18n()` output is used by WordPress and plugins in visible text, but sometimes also in attributes, form values or data that is parsed back.

## Decision

1. **Persian Digits in Formatted Numbers** filters `number_format_i18n` only on requests that show pages to people (`Display::is_display_request()`: not admin, AJAX, REST/JSON, feeds, XML-RPC, cron, WP-CLI, sitemaps, robots). Admin screens are an opt-in (off by default, with a warning; never admin AJAX or JSON). With the separators option the number is formatted again from the original value and decimals with ٬ (thousands) and ٫ (decimal), because some locales use the same character for both and the formatted string cannot be mapped back. The risk that a plugin prints such a number into an attribute or a form value on a front-end page is documented in the module help and FEATURES.md.
2. **Persian Half-Space (ZWNJ) Fixer** adds a converter to the shared display whitelist (`Display::add()`, areas content, titles, excerpts, comments, terms; default content, titles, excerpts). It runs on text nodes only (`Digits::html()`: no attributes, URLs, code, pre, textarea …) on the front end, never on stored content, REST, feeds or the admin. Rules (each can be turned off): `prefixes` (word-initial می / نمی + space before a word of 2+ letters), `plurals` (2+ letter word + space + ها / های / هایی / هایم … at a word end), `comparatives` (2+ letter word + space + تر / ترین at a word end), `endings` (word of 3+ letters ending in ه, not هه, + space + ام / ای / ایم / اید / اند), `cleanup` (spaces around a ZWNJ and repeated ZWNJs between letters). Every rule needs Arabic-script letters on both sides; Latin text and digits never match; there is a fast exit for text without Arabic-script characters.
3. No "fix on save" or bulk rewrite of content is offered (that would change stored data); it stays a separate catalogue idea (normalize tool with preview).

## Consequences

- Saved content, search and exports are unchanged; only what visitors see is improved.
- Words split by inline formatting (`<b>کتاب</b> ها`) are not fixed. Rare false positives are possible (for example a separate word تر "wet"); rules can be turned off one by one.
