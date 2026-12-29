# ADR-0051: Display conversion fixes after the 1.14.0 code review

- Status: Accepted
- Date: 2026-12-30
- Amends: ADR-0024 (HTML tokenizer of the display layer), ADR-0031 (default ZWNJ rules), ADR-0034 (uninstall of the fonts folder)
- Requirements: R107, R108, R109, R110, R111

## Context

An independent code review of 1.14.0 (2026-12-30) reproduced bugs in the display layer and a few small risks:

1. `Digits::html()` split HTML with `<[^>]*>`: a `>` inside a quoted attribute value (`alt="a > b"`) ended the tag early, the rest of the tag was treated as text and converted, so image URLs got Persian digits (broken images) and the ZWNJ fixer changed `alt` texts. A lone `<` in text (`a < b`) swallowed the text up to the next `>`, which then was not converted.
2. The ZWNJ fixer joined "دستمال تر" (تر = wet) and "جام می ناب" (می = wine), and missed the Arabic yeh in «مي».
3. Jalali Dates treated the site's own date format as a display format even when a theme asked for it by name. On a site whose date format is `Y-m-d`, `get_the_date( 'Y-m-d' )` written into a `datetime` attribute or schema became a Jalali date, an invalid machine date.
4. Refund Bank Details compared the rewrite rules on every request and, when the endpoint slug never appears in them (another plugin removes the query var), deleted `rewrite_rules` on every request.
5. Uninstall deleted the whole fonts folder; its location is filterable (`optikit_fonts_location`) and can be a shared folder.

## Decision

1. **Quote-aware tokenizer.** A tag is `<` followed by a letter, `/`, `!` or `?`, then any mix of unquoted characters and complete `"…"` / `'…'` values, then `>` (possessive quantifiers, no backtracking blow-up). A tag with an unbalanced quote falls back to the old rule (up to the first `>`). A `<` not followed by one of those characters is text. Comments, CDATA, entities and raw elements are unchanged.
2. **ZWNJ defaults.** The `comparatives` rule (تر / ترین) is off by default: تر alone is also an adjective, and no safe list can tell the two apart. Sites that saved their rules keep them. The `prefixes` rule accepts «مي» with the Arabic yeh and is skipped before a short list of adjectives that follow می meaning wine (ناب, گلگون, کهنه, لعل, ارغوانی, سرخ, صاف); compounds such as می‌خانه are correct with a half-space and are not listed.
3. **Named machine formats stay Gregorian.** `Jalali_Dates::is_machine_format( $format, $explicit )`: when the caller passed a format (a theme asked for `Y-m-d` by name) a machine format stays Gregorian even if it equals the site format; when the caller left it empty (the site default), the site format is a display format as before. The Post Date block keeps treating its format as display text.
4. **Rewrite check throttled.** `ensure_rewrite()` runs only on front-end and admin page requests and rebuilds at most once an hour (autoloaded option `optikit_refund_rewrite_flushed`, deleted on uninstall).
5. **Font uninstall deletes only what OptiKit created:** catalogue `<slug>` folders and `.tmp-*`/`.old-*` staging folders (no symlinks), then the fonts folder only when it is empty.
6. **Unit tests without WordPress.** `composer test:unit` (`phpunit-unit.xml.dist`, `tests/unit/`, a bootstrap that stubs only the few WordPress functions the pure classes call) runs the tests of pure classes on any machine; the integration suite (`composer test`) also runs them. ADR-0017 still applies: each kept test says why in its header.

## Consequences

- Images and attributes are never changed by the display conversions; text after a lone `<` is converted.
- Sites relying on the default ZWNJ rules no longer join تر / ترین; they can turn the rule on.
- A theme that asks for the site format by name on a `Y-m-d` site gets a Gregorian date there (correct for attributes and schema; a theme that prints it as visible text shows Gregorian). Themes that call `get_the_date()` without a format are unchanged.
- `optikit_fonts_location` pointing at a shared folder is safe on uninstall.
