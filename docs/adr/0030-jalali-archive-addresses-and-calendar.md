# ADR-0030: Jalali archive addresses and the Jalali calendar

- Status: Accepted
- Date: 2026-12-27

## Context

Jalali Archives (1.5.0) linked Jalali months to `?optikit_jmonth=YYYYMM` listings marked `noindex`. The owner asked (R76, R77) for real Jalali archive pages with pretty addresses (/1405/10/) built with proper rewrite rules and query variables translated to exact Gregorian date ranges via `date_query` (leap years and Esfand correct, site timezone), safe canonical/redirect behaviour, no SQL regex, rewrite rules flushed on enable/disable; and for a Jalali calendar block and widget with escaped output and an efficient, cached query.

## Decision

1. **Addresses.** `[prefix/]YYYY/`, `YYYY/MM/`, `YYYY/MM/DD/`, each with `page/N/`. Months and days are written zero-padded; one-digit forms are redirected to the padded canonical form. The year must be 1200–1499 (Jalali); Gregorian archives (/2026/12/) use 19xx/20xx and keep working, so the rules never overlap. An optional prefix (lowercase slug path, e.g. `archive`) avoids clashes with pages or categories named like a year. Plain permalinks use the query arguments `?optikit_jy=1405&optikit_jm=10[&optikit_jd=4]`.
2. **Rules.** Added with `add_rewrite_rule( …, 'top' )` on `init` (priority 5) on every request while the module is on. Month and day accept any one or two digits so impossible values reach the module and become a real 404 (`set_404()` plus the 404 status) instead of falling through to the Gregorian rules. Rules are rebuilt by dropping the stored `rewrite_rules` option (WordPress regenerates it from this request's rules), on enable, disable, uninstall, and when the stored signature (`optikit_jalali_url_rules`: rule version + prefix) differs — so a prefix change takes effect on the next request without a manual "Save permalinks". `flush_rewrite_rules()` is never called during a request that still has the old filters (same approach as Disable Embeds).
3. **Query.** In `pre_get_posts` the main query gets one `date_query` on `post_date` (the site's local time, which already contains the timezone) from the first second of the Jalali period to the last second before the next period, computed with `Jalali::to_datetime()` / `Jalali::month_range()` (exact leap years: 30 Esfand only in leap years). No hand-written SQL. In `parse_query` the query is flagged `is_archive`, `is_date` and `is_year`/`is_month`/`is_day` (`is_home` false), so themes use their date/archive templates and core picks the translated title prefix.
4. **Titles and canonicals.** `get_the_archive_title` and `document_title_parts` show ۱۴۰۵ / دی ۱۴۰۵ / ۴ دی ۱۴۰۵ (digits setting). `redirect_canonical` may only redirect to the archive's own canonical URL (padding, trailing slash, page), never to another archive. Yoast SEO and Rank Math canonicals (`wpseo_canonical`, `rank_math/frontend/canonical`) are replaced on these pages, because they build date-archive canonicals from the Gregorian query variables, which are empty here. These archives are indexable (unlike the `noindex` `?optikit_jmonth=` listings), and old listing links are redirected (301) to the month address when the option is on.
5. **Shared links.** `Optikit\I18n\Jalali_Urls` builds month/day/year links for every module: without Jalali Archive Addresses a month links to the `?optikit_jmonth=` listing (`Optikit\I18n\Jalali_Listing`, now shared by Jalali Archives and Jalali Calendar) and a day to the core Gregorian day archive (a Jalali day is exactly one Gregorian day); Jalali Archive Addresses filters them through `optikit_jalali_archive_url`.
6. **Calendar.** Block `optikit/jalali-calendar` (dynamic, ServerSideRender in the editor) and widget `optikit_jalali_calendar`. Weeks start on Saturday; days with published posts link to the day; previous/next links go to the nearest months with posts (the cached list of Jalali_Months). One grouped query per month (`SUBSTRING(post_date, 1, 10)` counts in the month's local range, prepared), cached in the object cache keyed by the posts `last_changed` value. Markup uses the core calendar classes (`wp-calendar-table`, `wp-calendar-nav`) and a small stylesheet; every value is escaped.

## Consequences

- Jalali archives behave like core date archives (templates, titles, 404 for empty or impossible periods, pagination).
- A page or category whose slug is a number between 1200 and 1499 is shadowed while the module is on without a prefix; the prefix setting is the remedy (documented in the setting help).
- Feeds of Jalali archives (`/1405/10/feed/`) are not provided.
