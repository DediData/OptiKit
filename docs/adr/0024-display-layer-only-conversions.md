# ADR-0024: Persian conversions only in the display layer

- Status: Accepted
- Date: 2026-12-27

## Context

Plugins that convert dates and digits for Persian sites often filter `date_i18n`/`wp_date` globally or rewrite `$_POST`, which breaks machine-readable dates (sitemaps, schema, feeds, REST), saved data, attributes, URLs and other plugins. The owner's rule (R60): convert only what people see.

## Decision

1. Conversions run only through a whitelist of specific display hooks; `wp_date()`, `date_i18n()` and `mysql2date()` are never filtered.
2. Never in: REST/JSON, feeds, XML-RPC, sitemaps, robots.txt, cron, WP-CLI; admin only where a module says so (Jalali Dates' `admin` option, admin month filters, pickers).
3. Dates: only display formats are converted; machine formats (`c`, `r`, `U`, ISO 8601/RFC formats and the list in `Jalali_Dates::machine_formats()`, filter `optikit_jalali_machine_formats`) stay Gregorian. WordPress 6.9+ renders the Post Date block with `wp_date()`, so the module re-renders only the text inside its `<time>` element (`render_block_core/post-date`), keeping the `datetime` attribute and links.
4. Digits and letters: `Optikit\I18n\Display` registers each hook once for all text modules and runs `Digits::html()`, which changes text nodes only (never tags, attributes, URLs, entities, or the content of script/style/code/pre/kbd/samp/var/textarea/svg/math/template/noscript/iframe/object/select). Document titles are converted as text, not inside attributes.
5. Input: Latin Digits in Forms uses the filters WordPress and WooCommerce run before validation (`sanitize_user`, the search query var and `pre_get_posts`, `woocommerce_process_checkout_field_*`); `$_POST` is never rewritten; passwords are never changed.
6. Search: Persian Letters extends the search SQL (`posts_search`, `$wpdb->prepare()`) so ي/ی and ك/ک variants find each other; content is not rewritten.
7. Every Persian module declares `languages` (fa; the LTR text tab: all RTL languages via the pseudo-language `rtl`) and stays hidden where that language is not active (ADR-0021).

## Consequences

- Saved data, APIs and SEO output stay Gregorian with Latin digits; turning a module off fully reverts the site.
- Output from themes or plugins that bypass the whitelisted hooks is not converted; developers use the API (ADR-0023).
- The HTML walker costs a little CPU on converted hooks; it runs only on front-end display requests of enabled modules.
