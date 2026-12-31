# Roadmap

Planned and in-progress work. Every item is added here (and in REQUIREMENTS.md) with status `Planned` before implementation and marked `Done` afterwards.

## 1.1.0: modular core (feat/core-architecture)

| Item | Requirement | Status |
|---|---|---|
| Module system: `Plugin` container, `Module`, `Registry`, `Settings`, fail-safe | R1, R2, R6 | Done |
| Admin screen with module cards, switches, settings panels, REST endpoints | R7 | Done |
| Free modules: Disable Emojis, Disable XML-RPC | R8 | Done |
| Pro catalogue entry: Persian Date (Jalali), locked card | R3, R8 | Done |
| Remove placeholder Bootstrap / Font Awesome / Meta Booster, delete legacy option | R5 | Done |
| Tooling: composer, PHPCS, PHPStan, `.distignore`, POT (CI workflow later removed, R16) | R9 | Done |
| Documentation system and process | R11, R12 | Done |
| Public repository: README, readme.txt source link, no secrets / Pro code rule | R14 | Done |

## 1.1.0: owner rules of 2026-12-25 (evening, PR #1)

| Item | Requirement | Status |
|---|---|---|
| Minified CSS/JS with source maps, local build script | R15 | Done |
| Remove GitHub Actions; local checks only | R16 | Done |
| Git flow: branch → PR → squash-merge → delete branch → release | R17 | Done |
| SemVer and GitHub release with zip asset per version | R18 | Done |
| `dir="ltr"` on Latin inputs, centered table headers, modern RTL-perfect UI | R19, R20, R21 | Done |
| Anti-XSS DOM rule | R22 | Done |
| No pointless tests | R23 | Done |
| Lazy tabs with persistence, real links, deep links, history | R24 | Done |
| Version badge in the admin UI corner | R25 | Done |

## 1.1.1: compatibility (chore/tested-up-to-7-2)

| Item | Requirement | Status |
|---|---|---|
| Raise "Tested up to" 6.9 → 7.2; PATCH release 1.1.1 | R26 | Done |

## 1.1.2: audit fixes, release A (fix/audit-release-a, PR #3)

| Item | Requirement | Status |
|---|---|---|
| Settings: single delta write path with fresh read and lock; stale Settings after legacy upgrade | R27 | Done |
| Tab script URLs with `?ver=`, per-tab version, https on https screens | R28 | Done |
| `el()` hardening (tag allowlist, denied attributes, URL attributes, forced `rel`) | R29 | Done |
| REST detection by path prefix | R30 | Done |
| Tab data errors: REST `WP_Error`, preload error with Retry | R31 | Done |
| Symlinked add-on modules accepted | R32 | Done |
| `readme.txt` disclosure of the Meta Booster removal; changelog gaps; no empty Screenshots | R33 | Done |
| Low-severity fixes (script timeout/retry, listeners, XML-RPC 403, embed emoji styles, `optikit_capability`, unknown-module settings policy, stale docs) | R34 | Done |
| GitHub Actions disabled in repository settings | R35 | Done |

## 1.2.0: infrastructure, release B (feat/infrastructure-1-2-0, PR #4)

| Item | Requirement | Status |
|---|---|---|
| `tools/release.sh` (version bump, checks, assets no-diff, POT, zip, Plugin Check, optional GitHub release) | R36 | Done |
| Migrations: `optikit_db_version`, ordered steps, module `migrate( $from )` | R37 | Done |
| Fail-safe v2: fatal-error handler, safe mode, file:line, threshold, `on_disable()` on auto-disable, `OPTIKIT_DEBUG` | R38 | Done |
| WP-CLI `wp optikit …` | R39 | Done |
| Settings import/export (Tools tab) | R40 | Done |
| Site Health tests and debug information | R41 | Done |
| Uninstall policy (keep-data setting, `on_uninstall()`) | R42 | Done |
| PHPUnit suite + `tools/smoke.sh` | R43 | Done |

## 1.3.0: Module API v2, release C (feat/module-api-v2)

| Item | Requirement | Status |
|---|---|---|
| Settings field types textarea, select, multiselect, list, color, url, email; help, placeholder, sections, `show_if`, `validate` | R44 | Done |
| `requires` / `conflicts` with UI messages and refusal to enable | R45 | Done |
| Per-module asset helpers | R46 | Done |
| Source label (`tier`, `addon`) for hook-registered modules | R47 | Done |
| Contexts `ajax`, `cli`, `login` | R48 | Done |
| Generated module manifest with scan fallback | R49 | Done |
| `docs/MODULE_API.md`, ARCHITECTURE, ADRs, tests | R50 | Done |

## 1.4.0: language-scoped modules and first optimization modules (feat/language-modules-1-4-0)

| Item | Requirement | Status |
|---|---|---|
| Module metadata `languages`, active-language rule, "Show modules for all languages" option, language badge; Registry, REST, WP-CLI, import, Pro catalogue | R51 | Done |
| Disable Embeds | R52 | Done |
| Remove jQuery Migrate | R53 | Done |
| Heartbeat Control | R54 | Done |
| Hide WordPress Version | R55 | Done |
| Clean Head | R56 | Done |
| Disable Self Pingbacks | R57 | Done |
| Modules and Settings tabs grouped by category (metadata `category`/`subgroup`, per-language sub-groups, counts, sticky category navigation, search) | R58 | Done |

## 1.5.0: Persian toolkit (feat/persian-toolkit-1-5-0)

| Item | Requirement | Status |
|---|---|---|
| Jalali engine, developer API, `docs/DEVELOPER_API.md`, metadata `docs_url` | R59 | Done |
| Display-layer rule for Persian modules (ADR) | R60 | Done |
| Jalali Dates | R61 | Done |
| Jalali Admin Filters | R62 | Done |
| Jalali Archives (block + widget) | R63 | Done |
| Persian Digits | R64 | Done |
| Latin Digits in Forms | R65 | Done |
| Persian Letters (display + search) | R66 | Done |
| Jalali Date Picker (block editor, classic, Quick Edit) | R67 | Done |
| LTR Text Tab in the Classic Editor (RTL languages) | R68 | Done |
| Pro catalogue cards (metadata only) | R69 | Done |

## 1.6.0: Font manager (feat/font-manager-1-6-0)

| Item | Requirement | Status |
|---|---|---|
| Font manager core (`Optikit\Fonts`), bundled OFL fonts and catalogue, CSS for admin, editor canvas, classic editor, front end | R70, R71 | Done |
| Module Fonts (Latin, Greek, Cyrillic; every language) | R70 | Done |
| Module Arabic-script fonts (fa, ar, ur, ps, ckb …) | R70 | Done |
| Module Hebrew fonts (he, yi) | R70 | Done |
| ADR-0026: fonts are bundled (bundle vs download decided) | R71 | Done |

## 1.6.1: full-width admin screen, category order (fix/admin-full-width-category-order-1-6-1)

| Item | Requirement | Status |
|---|---|---|
| Fluid full-width admin screen, responsive card grids, readable text measure | R72 | Done |
| Category order: Performance, Security, Cleanup, Editor, Fonts & Appearance, WooCommerce, Developer, Language & Localization last | R73 | Done (ADR-0028) |

## 1.7.0: former Pro Persian modules in the free core (feat/free-persian-modules-1-7-0)

| Item | Requirement | Status |
|---|---|---|
| Persian Date (Jalali) shortcode moved from Pro (same id and settings), core Jalali engine | R74 | Done (ADR-0029) |
| Dual Dates (Jalali + Gregorian) | R75 | Done |
| Jalali Archive Addresses (/1405/10/) | R76 | Done (ADR-0030) |
| Jalali Calendar Widget (block + widget) | R77 | Done (ADR-0030) |
| Persian Digits in Formatted Numbers | R78 | Done (ADR-0031) |
| Persian Half-Space (ZWNJ) Fixer | R79 | Done (ADR-0031) |
| OptiKit Pro 1.2.0 without persian-date (minimum core 1.7.0) | R74 | Done |

## 1.8.0: Wide Editor module and the Feature layer decision (feat/wide-editor-feature-layer-1-8-0)

| Item | Requirement | Status |
|---|---|---|
| Wide Editor: block editor (and optional classic editor) content width, editor only | R81 | Done (ADR-0032) |
| Feature layer for components bigger than a module: ADR, AGENTS.md and ARCHITECTURE.md rules (docs only) | R82 | Done (ADR-0033) |
| Implement the Feature layer (core classes, Features tab, submenu shell, capabilities, migrations) with the first Feature | R82 | Planned (with the first Feature) |

## 1.9.0: font library (feat/font-library-1-9-0)

| Item | Requirement | Status |
|---|---|---|
| More free Persian/Arabic-script fonts (licences verified; Yekan not added) | R84 | Done |
| Reset letter-spacing for Arabic-script text | R85 | Done (ADR-0035) |
| On-demand font installation into uploads, Fonts tab (installed fonts, size, used/unused, install, delete), SHA-256-pinned downloads, migration of bundled fonts | R86 | Done (ADR-0034) |

## 1.10.0: Refund Bank Details (feat/refund-bank-details-1-10-0)

| Item | Requirement | Status |
|---|---|---|
| Module requirement `requires.plugins` (hidden unless the plugin is active, minimum version) | R87 | Done (ADR-0036) |
| Refund Bank Details module: Sheba, holder, card; classic and block checkout; masking; privacy exporter/eraser; automatic erasure | R87 | Done (ADR-0037) |
| Persian (fa_IR) translation in `languages/` | R88 | Done (ADR-0038) |

## 1.11.0: Refund Bank Details on the account (feat/refund-bank-details-account-1-11-0)

| Item | Requirement | Status |
|---|---|---|
| Bank details on the customer's account (My Account section, user profile for managers); guests on the order; checkout summary + change | R89 | Done (ADR-0039) |
| Refund transfer records (WooCommerce refund panel and manual), admin box, masked customer line | R89 | Done (ADR-0039) |
| Remove automatic erasure; privacy exporter/eraser for account, guest orders and records; migration from 1.10.0 | R89 | Done (ADR-0039) |

## 1.12.0: Payment Gateways, the first Feature (feat/payment-gateways-1-12-0)

| Item | Requirement | Status |
|---|---|---|
| Feature layer: `Core\Feature`, `Feature_Registry`, Features tab, Feature pages (`admin.php?page=optikit-<id>`), dynamic capabilities, schema versions, uninstall, docs/FEATURE_API.md | R91 | Done (ADR-0040) |
| Payment layer (records, flow, consumer API, REST, logs), Gateways and Transactions screens | R90 | Done (ADR-0041) |
| WooCommerce payment methods (classic + block checkout, HPOS) | R90 | Done (ADR-0041) |
| Zarinpal (v4), Zibal (v1): live-tested with sandbox / test merchant | R90, R92 | Done (ADR-0042) |
| Bank Mellat (SOAP), Saman (SEP REST), Pasargad (PEP Dorsa REST): mocked tests, not live-tested | R90, R92 | Done (ADR-0042); live test needs a terminal |
| Feature follow-ups: Pro Features as locked cards, `wp optikit feature …`, Features in settings export/import, Permissions screen | R91 | Planned |
| Order forms and "connect any form to a gateway" (Pro, on the consumer API) | R90 | Planned (Pro) |
| Gateways without a free plugin elsewhere | R92 | Planned (Pro, ADR-0043) |

## 1.13.0: scopes for languages, countries and currencies; bank driver review (feat/scopes-and-bank-review-1-13-0)

| Item | Requirement | Status |
|---|---|---|
| Generic scope (`languages`, `countries`, `currencies`) for modules and Features, one context resolver, combination rule | R93 | Done (ADR-0044) |
| "Show all items" option replacing "Show modules for all languages" (migrated) | R94 | Done (ADR-0044) |
| Payment Gateways scoped to Iran/rial and hidden without a consumer (WooCommerce or a registered form) | R93, R95 | Done (ADR-0044) |
| Review of the Mellat, Saman and Pasargad drivers against the official docs; fixes and tests | R96 | Done (ADR-0045); live test by the owner pending |
| Documentation notes for the owner's 1.12.0 answers | R97 | Done |

## 1.13.1: currency-only scope for Payment Gateways (fix/currency-only-payment-scope)

| Item | Requirement | Status |
|---|---|---|
| Payment Gateways scoped by currency only (rial/toman), no store country | R98 | Done (ADR-0046) |
| Refund Bank Details back to language-only scope (no store country) | R99 | Done (ADR-0046) |
| Unique receipt index (SEP RefNum reuse at the same moment) in a later payments schema version | R96 | Planned (ADR-0045) |

## 1.13.2: honest Pro catalogue cards, "OptiKit Pro" branding (fix/planned-pro-modules)

| Item | Requirement | Status |
|---|---|---|
| Catalogue `status: planned` ("Coming soon", no upgrade link); lock reason planned / license-or-update / no Pro on cards, Pro tab, REST, WP-CLI; notice only for available Pro modules | R103 | Done (ADR-0048) |
| One menu branded "OptiKit Pro" (menu, title, header, Pro version badge) while Pro is active; no teasers or locked cards with Pro | R104 | Done (ADR-0049) |
| First real OptiKit Pro modules (owner to choose); their catalogue entries drop `status: planned` in the next core release | R103 | Planned (owner) |

## 1.13.3: catalogue reclassification and "Coming soon" badge (fix/catalogue-coming-soon)

| Item | Requirement | Status |
|---|---|---|
| Compact "Coming soon" badge for every not-built item (free and Pro), no long text, no Upgrade link | R105 | Done (ADR-0050) |
| Catalogue split: 4 Pro items stay in `pro-modules.php`; 6 free items move to `planned-modules.php` (planned free modules, `Registry::planned_modules()`), shown with scope rules, not toggleable, REST 403 `optikit_module_planned`, WP-CLI `planned` | R106 | Done (ADR-0050) |
| Planned Pro items still listed ("Coming soon") while OptiKit Pro is active | R106 | Done (ADR-0050, amends ADR-0049 §4) |

## 1.14.0: Payment Forms (feat/payment-forms-1-14-0)

| Item | Requirement | Status |
|---|---|---|
| Payment Forms Feature: forms screen + editor, fixed/free/preset amounts, payer fields, gateways per form, messages, e-mails; block `optikit/payment-form` and shortcode | R100 | Done (ADR-0047) |
| Signed token + honeypot + rate limit; server-side amount; keyed receipt with no-cache | R100 | Done (ADR-0047) |
| Consumer API `details`/`sources`/`meta`, Transactions *Source* filter and payer details; Payment Gateways without WooCommerce; Feature `setup`; region currencies | R101 | Done (ADR-0047) |
| OptiKit Pro order forms (design in OptiKit-Pro; owner answers needed) | R102 | Planned (Pro) |

## 1.14.1: display conversion fixes after the code review (fix/display-conversions-and-small-fixes)

| Item | Requirement | Status |
|---|---|---|
| Quote-aware HTML tokenizer in `Digits::html()` (attributes and URLs never converted) | R107 | Done (ADR-0051) |
| ZWNJ fixer: `comparatives` off by default, «می» (wine) exceptions, Arabic yeh | R108 | Done (ADR-0051) |
| Jalali Dates: machine formats named by a theme stay Gregorian | R109 | Done (ADR-0051) |
| Refund Bank Details rewrite check throttled; font uninstall deletes only OptiKit folders | R110 | Done (ADR-0051) |
| Docs refresh (README, ARCHITECTURE, SECURITY) and `composer test:unit` | R111 | Done (ADR-0051) |

## 1.15.0: payment layer hardening after the code review (fix/payments-security-review)

| Item | Requirement | Status |
|---|---|---|
| Receipts table + atomic claim, schema 2 migration with backfill | R112 | Done (ADR-0052) |
| Test mode stored per payment, on-hold orders, labels, admin warning | R113 | Done (ADR-0052) |
| Separate redirect key, first callback kept | R114 | Done (ADR-0052) |
| Background re-check of undecided payments | R115 | Done (ADR-0052) |
| Pasargad host allowlist, `manage` for administrators only, settings log | R116 | Done (ADR-0052) |
| Form token per form and single use, rate limits, CAPTCHA hook, cleanup | R117 | Done (ADR-0052) |
| Privacy exporter/eraser, retention filter, no payer name to the gateway | R118 | Done (ADR-0052) |
| Work in flight independent of the scope; small per-request costs | R119 | Done (ADR-0052) |
| Hide test gateways from customers; Mellat order prefix; secrets in wp-config | R121–R123 | Done in 1.16.0 (ADR-0054) |

## 1.16.0: test gateways hidden from customers, shared-terminal prefix, encrypted secrets, payer retention (feat/payments-test-visibility-secrets-retention)

| Item | Requirement | Status |
|---|---|---|
| Gateways in test mode offered only to administrators and shop managers; "show to everyone" option | R121 | Done (ADR-0054) |
| Optional order number prefix for Mellat and Pasargad terminals shared by several sites | R122 | Done (ADR-0054) |
| Secrets encrypted at rest, wp-config.php constants, migration (schema 3), unreadable-secret handling | R123 | Done (ADR-0054) |
| Payer-details retention setting (default 11 years), privacy text | R124 | Done (ADR-0054) |
| ADR-0047 open question answered (forms keep Payment Gateways on an English site) | R125 | Done (docs) |

## Repository move preparation, no release (docs/repository-move-archive)

| Item | Requirement | Status |
|---|---|---|
| GitHub archive (PRs, comments, issues, releases + asset SHA-256, settings) in `docs/history/GITHUB_ARCHIVE.md` | R126 | Done (ADR-0055) |
| Audit of everything that depends on the repository name, move checklist `docs/REPOSITORY_MOVE.md` | R126 | Done (ADR-0055) |
| `tools/github-repo.sh`; `tools/release.sh` without a default repository; one font repository value in `tools/build-font-catalogue.php` | R126 | Done (ADR-0055) |
| The move itself: content moved onto the starred repository, names swapped (old one is `DediData/OptiKit-legacy`, archived), releases re-created with identical assets | R127 | Done (2026-12-31, note in ADR-0055) |
| Follow-up PR + release with a new name (links, readme.txt, font address) | R126 | Dropped: the name stayed `DediData/OptiKit` |

## Planned free modules ("Coming soon" cards, `planned-modules.php`, ADR-0050)

| Item | Requirement | Status |
|---|---|---|
| Normalize Existing Content (`persian-normalize-tool`) | R106 | Planned (free) |
| WooCommerce Persian Prices and E-mails (`woocommerce-persian-prices`) | R106, R80 | Planned (free) |
| WooCommerce Jalali Date Pickers (`woocommerce-jalali-pickers`) | R106, R80 | Planned (free) |
| Iran Mobile and Postcode Validation (`iran-checkout-validation`) | R106, R80 | Planned (free) |
| Iran Provinces and Cities (`iran-provinces-cities`) | R106, R80 | Planned (free) |
| Rank Math Toman Schema Fix (`rank-math-irt`) | R106 | Planned (free) |

## Free WooCommerce modules (on hold since 2026-12-27; version to be decided)

The owner first reviews a study of his own WooCommerce plugins, which overlap these modules; this list may change.

| Item | Requirement | Status |
|---|---|---|
| WooCommerce Persian Prices and E-mails | R80 | On hold |
| WooCommerce Jalali Date Pickers | R80 | On hold |
| Iran Mobile and Postcode Validation | R80 | On hold |
| Iran Provinces and Cities | R80 | On hold |

## Pro (OptiKit Pro add-on, planned; "Coming soon" cards in the core catalogue, `status: planned`, ADR-0048)

| Item | Requirement | Status |
|---|---|---|
| Regional Jalali month names (Dari, Kurdish, Pashto) | R69, R106 | Planned (Pro) |
| Dual date (Jalali + Gregorian) | R69 | Moved to the free core (R75, 1.7.0) |
| Jalali URL archives (`/1405/10/`) | R69 | Moved to the free core (R76, 1.7.0) |
| Jalali calendar widget | R69 | Moved to the free core (R77, 1.7.0) |
| Persian digits in `number_format_i18n` | R69 | Moved to the free core (R78, 1.7.0) |
| WooCommerce Persian prices and e-mails | R69 | Moved to planned free modules (R106, ADR-0050; R80) |
| WooCommerce Jalali date pickers (display/input layer only, round-trip tested) | R69 | Moved to planned free modules (R106, ADR-0050; R80) |
| Iran mobile and postcode validation | R69 | Moved to planned free modules (R106, ADR-0050; R80) |
| Iran provinces and cities | R69 | Moved to planned free modules (R106, ADR-0050; R80) |
| Easy Digital Downloads Toman | R69, R106 | Planned (Pro) |
| Rank Math schema IRT → IRR | R69 | Moved to planned free modules (R106, ADR-0050) |
| Jalali date fields for ACF, Elementor Forms, JetEngine, Dokan | R69, R106 | Planned (Pro) |
| Persian half-space (ZWNJ) fixer | R69 | Moved to the free core (R79, 1.7.0; display-only) |
| Iran official holidays calendar | R69, R106 | Planned (Pro) |
| Normalize-on-save tool with preview | R69 | Moved to planned free modules (R106, ADR-0050) |
| Persian Date reuses the core's Jalali engine | R59 | Done: Persian Date moved to the free core on the engine (R74, 1.7.0) |

## Next (proposed, not yet requested)

| Item | Status | Notes |
|---|---|---|
| More free modules beyond 1.4.0 | Proposed | Owner to choose the list. |
| Screenshots and banner/icon assets for WordPress.org | Proposed | |

## Open questions for the owner

Not in scope of the audit releases (2026-12-26); they need owner decisions.

- (Answered 2026-12-25: no GitHub Actions; local checks only, ADR-0006.)
- Upgrade/"Learn about OptiKit Pro" link: stays `https://dedidata.com/` (filter `optikit_pro_url`) until the owner names the final page.
- Default state of modules on a fresh install: all off (current). Should some modules be on by default?
- OptiKit Pro licensing server and the Pro updater (`Update URI` endpoint) are designed in `DediData/OptiKit-Pro`; the core needs no change for them unless the owner wants a license field on a core tab.
- WordPress.org SVN deployment is a manual step outside this repository (the former Rust tool in `DediData/tools` was removed on 2026-12-30, ADR-0053), not done by this repository's scripts.
