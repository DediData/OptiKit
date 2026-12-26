# ADR-0022: Category-grouped Modules and Settings tabs

- Status: Accepted
- Date: 2026-12-26

## Context

With six new modules in 1.4.0 and a Persian toolkit and font manager planned, a flat card list becomes crowded. The owner asked (R58) for modules grouped by category with headings, counts, a sticky category navigation and search, and the same grouping on the Settings tab.

## Decision

1. Metadata `category` (required for free modules; `tools/build-manifest.php` refuses a module without it; defaults to `utilities` for add-ons) and optional `subgroup` (`sanitize_key()`), on registered modules, add-on modules and locked Pro catalogue entries. `modules/manifest.php` records `category`, `subgroup` and `languages` of each free module for readers and tools (the Registry still reads `module.php` for metadata).
2. Categories, in display order (filter `optikit_categories`): `performance` (Performance), `security` (Security), `cleanup` (Cleanup: head and feed clutter), `editor` (Editor), `localization` (Language & Localization), `appearance` (Fonts & Appearance), `developer` (Developer), `woocommerce` (WooCommerce), `utilities` (Utilities). Unknown ids follow in order of appearance with a humanized label. Sub-groups (filter `optikit_subgroups`): `dates`, `digits`, `letters`, `editor`, `fonts`, `forms`, `store`.
3. Grouping (`Tab::group_entries()`): category, then sub-group. In `localization`, a module with exactly one base language is grouped by that language and its sub-group ("فارسی / Persian" + "Dates"); elsewhere only `subgroup` creates groups. Entries without a group come first. Empty categories are not sent. Language-hidden modules (ADR-0021) are filtered out before grouping. Tab JSON: `categories: [{ id, label, count, groups: [{ id, label, language, sublabel, modules }] }]`.
4. One shared renderer in `admin.js` (`ctx.categoryView()`), used by the Modules and Settings tabs: a sticky bar (below the admin bar) with one real link per category (`<a href="admin.php?page=optikit&tab=<tab>#optikit-cat-<id>">`, so open-in-new-tab and deep links work; a plain click scrolls and updates the hash with `replaceState`) and its count, and a search box; sections with an `h3` heading and count; sub-groups with an `h4` heading where the language is an isolated `dir="auto"` badge (correct in RTL). Search filters by name, description, language and (Settings) field labels, updates every count, and hides empty groups, sections and their links. The current section is marked `aria-current="location"` while scrolling (IntersectionObserver). DOM only through `el()` (ADR-0007/0009). Settings ids use the prefix `optikit-scat-` so both panels can live in the page at once.
5. The Settings tab keeps enabled modules first inside each group; the Pro tab shows "Category › Group" in its category column.
6. Free modules in 1.4.0: performance (disable-emojis, disable-embeds, heartbeat-control, remove-jquery-migrate), security (disable-xmlrpc, hide-wp-version), cleanup (clean-head, disable-self-pingbacks). `persian-date` (Pro catalogue): localization / fa / dates.

## Consequences

- The screen scales to dozens of modules; a site sees only categories that have modules for it.
- New modules must pick a category from the list (or add one through the filter); reviewers check it.
- The tab JSON changed shape (`categories[].groups[]` instead of `categories[].modules[]`; Settings `categories` instead of `modules`); only OptiKit's own scripts read it.
