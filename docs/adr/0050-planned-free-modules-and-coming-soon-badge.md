# ADR-0050: Planned free modules, catalogue reclassification and a compact "Coming soon" badge

- Status: Accepted
- Date: 2026-12-29
- Amends: ADR-0048 (card text of planned entries), ADR-0049 §4 (planned entries are shown also while OptiKit Pro is active), ADR-0029 (two more ids in `FORMER_PRO_MODULES`)
- Requirements: R105, R106

## Context

Owner decisions (2026-12-29 23:47) after 1.13.2:

1. The long card text of not-yet-implemented items ("Coming soon to OptiKit Pro. No OptiKit Pro version includes this module yet.") is too heavy. Every not-built item, free or Pro, gets only a compact **"Coming soon"** badge (fa: «به‌زودی»).
2. The ten planned catalogue items are reclassified:
   - **Pro** (stay in `pro-modules.php`, `status: planned`): Regional Month Names (Dari, Kurdish, Pashto) `jalali-regional-months`; Iran Official Holidays `iran-holidays-calendar`; Easy Digital Downloads Toman `edd-toman`; Jalali Date Fields for Form and Field Plugins `jalali-form-fields`.
   - **Free core** (not built now): Normalize Existing Content `persian-normalize-tool`; WooCommerce Persian Prices and E-mails `woocommerce-persian-prices`; WooCommerce Jalali Date Pickers `woocommerce-jalali-pickers`; Iran Mobile and Postcode Validation `iran-checkout-validation`; Iran Provinces and Cities `iran-provinces-cities`; Rank Math Toman Schema Fix `rank-math-irt`.

Planned free modules must be visible on the Modules tab (respecting the scope rules of ADR-0044/ADR-0046) without any Pro or upgrade wording, and cannot be turned on. A free module needs code (`modules/<id>/module.php` with a class and file, ADR-0019), which these do not have yet, so they cannot be ordinary core modules with a flag.

## Decision

1. **`planned-modules.php`** (plugin root, shipped in the zip): a metadata-only catalogue of planned FREE modules, same entry shape as `pro-modules.php` (`category`, `subgroup`, `languages`, `countries`, `currencies`, `labels` callable, optional `docs_url`); no `status` key (every entry is planned by definition). It holds the six free items above with their former catalogue metadata unchanged (category `localization` or `woocommerce`, `languages: fa`; no countries added, ADR-0046).
2. **`Registry::planned_modules()`** returns those entries normalized like catalogue entries (`tier: free`, `status: planned`, `lock: planned`, scope normalized by `Core\Scope`), leaving out any id that is registered. The file path is the optional 4th `Registry` constructor argument (default: `planned-modules.php` next to the modules directory).
3. **One rendering for every not-built item.** The Modules tab lists planned free modules and planned Pro catalogue entries as cards with `locked: true`, `lock: planned`: a compact `"Coming soon"` badge in the card header where the switch would be (tooltip "This module is not available yet."), no switch, no settings link, no footer text, no Upgrade link. A planned free card has no Pro badge; a planned Pro card keeps its Pro tier badge. Scope rules apply unchanged (hidden outside their language/country/currency unless "Show all items").
4. **With OptiKit Pro active** planned Pro entries are still listed with the "Coming soon" badge (and as "Coming soon" in the Pro tab table). They are roadmap information, not an upgrade offer, and the owner allowed it; this amends ADR-0049 §4 for planned entries only. Available-but-unregistered Pro entries (lock `pro`/`addon`) keep the ADR-0049 rule: no locked cards, teasers or Upgrade links while Pro is active; without Pro they keep "Available in OptiKit Pro." + Upgrade.
5. **Refusals.** REST `POST /optikit/v1/modules/<planned free id>` answers 403 `optikit_module_planned` ("This module is not available yet."); planned Pro ids keep `optikit_pro_planned`. `wp optikit module list` lists planned free modules with tier `free` and status `planned`; `module enable` refuses them.
6. **Building one later.** Add `modules/<id>/` with the same id (and to `CORE_MODULES`/manifest) and delete its `planned-modules.php` entry in the same release. `persian-normalize-tool` and `rank-math-irt` join `Registry::FORMER_PRO_MODULES` (the four WooCommerce ids already were), so an OptiKit Pro that ever registered one of these ids yields silently to the free module.

## Consequences

- The catalogue is honest per tier: four Pro items, six free items, all "Coming soon".
- The Pro tab table lists only the four Pro items; planned free items never carry Pro wording.
- `planned-modules.php` is public metadata only (no code), like `pro-modules.php` (ADR-0002).
