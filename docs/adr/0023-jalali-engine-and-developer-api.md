# ADR-0023: Jalali engine and developer API in the core

- Status: Accepted
- Date: 2026-12-27

## Context

The Persian toolkit (R59–R69) needs Jalali (Solar Hijri) dates in several modules (dates, admin filters, archives, pickers), and developers asked for a stable API. Copying conversion code into each module, or depending on a third-party library or on the `intl` extension, would duplicate logic and fail on hosts without `intl`. The owner ruled that wp-parsidate may be studied for ideas only, never copied.

## Decision

1. One engine in the core: `Optikit\I18n\Jalali` (exact arithmetic algorithm with the 33-year-cycle break table, years -61 to 3177; `DateTimeImmutable` and `wp_timezone()` for every moment; `format()` with PHP `date()` characters, Persian month/weekday names, machine formats `c`, `r`, `U` kept Gregorian) and `Optikit\I18n\Digits` (Persian/Arabic-Indic digits, ي/ك letters, HTML text-node walker). Written from the published algorithm, validated against known dates (2026-12-25 = 1405-10-04, 2026-03-21 = 1405-01-01, 30 Esfand only in leap years).
2. Global wrappers in `src/functions.php` with the `optikit_` prefix (`optikit_jalali_date()`, `optikit_gregorian_to_jalali()`, `optikit_jalali_to_gregorian()`, `optikit_jalali_to_datetime()`, `optikit_jalali_is_leap()`, `optikit_jalali_month_days()`, `optikit_digits_to_persian()`, `optikit_digits_to_latin()`), each in `function_exists()`, never throwing (null for invalid input), always loaded while OptiKit is active (independent of modules).
3. Filters `optikit_jalali_month_names`, `optikit_jalali_machine_formats`, `optikit_display_conversions`.
4. `docs/DEVELOPER_API.md` (English, with examples) is the public contract; modules link it through the new optional metadata key `docs_url` (https only, shown as a "Documentation" link on the card).
5. A JavaScript twin (`modules/jalali-date-picker/assets/jalali.js`) implements the same algorithm for the pickers; a change in one must be made in the other.
6. OptiKit Pro's Persian Date module should reuse the core engine (ROADMAP note).

## Consequences

- One tested implementation; modules stay small.
- The global function names are a public API: they can be added to but not changed or removed without a major version.
- Two implementations (PHP and JS) must be kept in sync; the round-trip of the pickers was tested against the PHP engine.
