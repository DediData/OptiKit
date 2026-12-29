# ADR-0029: Former Pro Persian modules move to the free core

- Status: Accepted (amends ADR-0002 for the listed modules; ADR-0050 adds `persian-normalize-tool` and `rank-math-irt` to `FORMER_PRO_MODULES`)
- Date: 2026-12-27

## Context

ADR-0002 split OptiKit into a free core (WordPress.org) and the OptiKit Pro add-on; the core lists Pro modules only as metadata (`pro-modules.php`, locked cards). On 2026-12-27 the owner asked to make ten Persian and WooCommerce modules free and fully implemented in the core: Persian Date (Jalali) (the only module the Pro add-on actually shipped, shortcode `[optikit_jalali_date]`), Dual Dates, Jalali Archive Addresses, Jalali Calendar Widget, Persian Digits in Formatted Numbers, Persian Half-Space (ZWNJ) Fixer (1.7.0), and the four WooCommerce modules (1.8.0). Existing Pro users must keep their Persian Date settings. OptiKit Pro may become an empty add-on for now.

## Decision

1. **Same module ids.** Each moved module keeps the id of its Pro catalogue entry (`persian-date`, `jalali-dual-date`, `jalali-url-archives`, `jalali-calendar-widget`, `persian-number-format`, `persian-zwnj-fixer`; 1.8.0: `woocommerce-persian-prices`, `woocommerce-jalali-pickers`, `iran-checkout-validation`, `iran-provinces-cities`). Settings are stored per module id in `optikit_settings`, so the on/off state and the settings saved while `persian-date` was a Pro module are used unchanged: that *is* the migration; no data is copied or rewritten. The core `persian-date` keeps the Pro schema (`digits` persian|latin, `pattern` ICU pattern ≤ 40 characters of letters, spaces and `/ - . , :`), and the shortcode keeps its attributes and output (`<time class="optikit-jalali-date" datetime="ISO 8601">`).
2. **Core Jalali engine.** The core module formats with `Optikit\I18n\Jalali` (exact algorithm, ADR-0023) instead of the Pro module's intl/33-year code: the ICU pattern is translated to PHP date letters (`y`/`yyyy` → `Y`, `yy` → `y`, `M` → `n`, `MM` → `m`, `MMM+`/`L` → `F`, `d` → `j`, `dd` → `d`, `E+` → `l`, `H`/`HH`, `h`/`hh`, `m` → `i`, `s`, `a`; other letters dropped as before). Visible differences: `a` is `ق.ظ`/`ب.ظ` and single `m` is zero-padded.
3. **Older Pro add-ons.** `Registry::FORMER_PRO_MODULES` lists the moved ids. When an add-on registers one of them and the core ships it, the registration is ignored silently (no `_doing_it_wrong`), before the "already registered" check, so OptiKit Pro 1.1.x keeps working next to core 1.7.0 and the free module runs.
4. **Catalogue.** The moved entries are removed from `pro-modules.php` (no locked cards for them).
5. **OptiKit Pro 1.2.0** drops `persian-date` (no modules left), requires core 1.7.0 (`OPTIKIT_PRO_MIN_CORE`), and keeps its bootstrap, licensing placeholder and docs so future Pro modules can be added.
6. Free modules may build on each other through filters instead of hard links: Jalali Dates exposes `optikit_jalali_display_date` (Dual Dates), and links to Jalali archives go through `Optikit\I18n\Jalali_Urls` and `optikit_jalali_archive_url` (ADR-0030).

## Consequences

- Pro users lose nothing; free users get the modules. A Pro user who deactivates Pro keeps `persian-date` running (it is free now).
- The Pro add-on has no modules until new Pro work is planned; its locked-card catalogue in the core shrinks to the remaining ideas.
- Future moves follow the same pattern: keep the id, add it to `FORMER_PRO_MODULES`, remove the catalogue entry.
