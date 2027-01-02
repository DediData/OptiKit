# Roadmap

Planned and in-progress work. Every item is added here (and in REQUIREMENTS.md) with status `Planned` before implementation and marked `Done` afterwards. PR numbers refer to the archived pull requests in `docs/history/GITHUB_ARCHIVE.md`.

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
| Implement the Feature layer (core classes, Features tab, submenu shell, capabilities, migrations) with the first Feature | R82 | Done in 1.12.0 (ADR-0040) |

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
| Bank Mellat (SOAP), Saman (SEP REST), Pasargad (PEP Dorsa REST): mocked tests, not live-tested | R90, R92 | Done (ADR-0042); Mellat live-tested by the owner 2027-01-01 (R134); Saman and Pasargad: live test needs a terminal |
| Feature follow-ups: Pro Features as locked cards, `wp optikit feature …`, Features in settings export/import, Permissions screen | R91 | Planned |
| Order forms and "connect any form to a gateway" (Pro, on the consumer API) | R90 | Planned (Pro) |
| Gateways without a free plugin elsewhere | R92 | Planned (Pro, ADR-0043) |

## 1.13.0: scopes for languages, countries and currencies; bank driver review (feat/scopes-and-bank-review-1-13-0)

| Item | Requirement | Status |
|---|---|---|
| Generic scope (`languages`, `countries`, `currencies`) for modules and Features, one context resolver, combination rule | R93 | Done (ADR-0044) |
| "Show all items" option replacing "Show modules for all languages" (migrated) | R94 | Done (ADR-0044) |
| Payment Gateways scoped to Iran/rial and hidden without a consumer (WooCommerce or a registered form) | R93, R95 | Done (ADR-0044) |
| Review of the Mellat, Saman and Pasargad drivers against the official docs; fixes and tests | R96 | Done (ADR-0045); Mellat live-tested 2027-01-01 (R134), Saman and Pasargad pending |
| Documentation notes for the owner's 1.12.0 answers | R97 | Done |

## 1.13.1: currency-only scope for Payment Gateways (fix/currency-only-payment-scope)

| Item | Requirement | Status |
|---|---|---|
| Payment Gateways scoped by currency only (rial/toman), no store country | R98 | Done (ADR-0046) |
| Refund Bank Details back to language-only scope (no store country) | R99 | Done (ADR-0046) |
| Unique receipt index (SEP RefNum reuse at the same moment) in a later payments schema version | R96 | Done in 1.15.0 (R112, ADR-0052) |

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

## 1.17.0: WooCommerce invoice printing module (feat/woocommerce-invoices)

| Item | Requirement | Status |
|---|---|---|
| `invoices` module: printable invoice page (Standard and Iran layouts by site language), numbering, customer and admin buttons, bulk print | R129 | Done (1.17.0) |
| Optional Iranian buyer identity fields with checksum validation (classic and block checkout), privacy export/erase | R129 | Done (1.17.0) |
| One-time import from the standalone OptiKit WooCommerce Invoice plugin (temporary) | R130 | Done (1.17.0) |
| Field-level `languages` in the Module API settings schema | R131 | Done (1.17.0) |

## 1.18.0: inline module settings, legacy invoice import removed, Mellat verified (feature/inline-module-settings-1.18.0)

| Item | Requirement | Status |
|---|---|---|
| Remove the temporary invoice import (`Legacy_Import`) | R132 | Done (1.18.0) |
| Module settings inline and collapsible on the Modules tab; Settings tab retired, its links redirected | R133 | Done (1.18.0) |
| Bank Mellat marked live-tested (verified by the owner 2027-01-01) | R134 | Done (1.18.0) |

## 1.19.0: WooCommerce store modules and paper invoice request (feature/woocommerce-store-modules-1.19.0)

| Item | Requirement | Status |
|---|---|---|
| `price-label` module (text before prices, product pages / lists / both) | R135 | Done (1.19.0) |
| `show-empty-categories` module | R136 | Done (1.19.0) |
| `cart-quantity-limits` module (classic, AJAX, Store API, final check; per-product override) | R137 | Done (1.19.0) |
| Invoices: paper invoice request, buyer fields shown/required only with it (invoices 1.1.0) | R138 | Done (1.19.0) |

## 1.20.0: Spam Shield anti-spam module (feature/spam-shield-1.20.0)

| Item | Requirement | Status |
|---|---|---|
| `spam-shield` module: honeypot, signed time trap, proof-of-work, scoring (allow / hold / reject) | R139 | Done (1.20.0) |
| Content analysis: links, BBCode, duplicates, blocked words, allowed scripts, disposable e-mail domains | R140 | Done (1.20.0) |
| Rate limits, login / lost password throttling, escape hatch | R141 | Done (1.20.0) |
| Coverage: comments (+ REST), registration, login, lost password, WooCommerce registration, reviews, checkout (classic + Store API) | R142 | Done (1.20.0) |
| Inline settings, optional Turnstile, card counter, counter table, `optikit_spam_shield_verdict` action (no log in free) | R143 | Done (1.20.0) |
| Module API: `secret` field type, `card` callable | R144 | Done (1.20.0) |
| Note about other active anti-spam plugins (card + one dismissible notice) | R145 | Done (1.20.0) |
| Spam Shield for form builders (Contact Form 7, WPForms, Elementor Forms, Gravity Forms) | R142 | Planned (Pro, owner 2027-01-01) |
| Spam log / report screen on the `optikit_spam_shield_verdict` action | R143 | Planned (Pro, owner 2027-01-01) |

## 1.21.0: editor modules (feature/editor-modules-1.21.0)

| Item | Requirement | Status |
|---|---|---|
| `editor-switcher` module: site default, per post type, switching + profile default, role lock, remember, row actions and post state, switch in both editors, block-content warning, classic-screen fixes | R146 | Done (1.21.0) |
| Classic Editor / Disable Gutenberg detection: card note, dismissible notice, filters stand down | R147 | Done (1.21.0) |
| `classic-widgets` module (admin + Customizer), Jalali widgets checked there | R148 | Done (1.21.0) |
| `block-editor-cleanup` module (fullscreen/welcome guide, Block Directory, remote patterns, Openverse, Code editor for administrators) | R149 | Done (1.21.0) |
| `remove-block-css` module (Performance; classic themes only) | R150 | Done (1.21.0) |
| Translations, tests, browser check, docs, release | R151 | Done (1.21.0) |
| International-first reaffirmed: neutral wording, readme pass (general modules first, one localization section), ADR-0056 note | R152 | Done (1.21.0) |
| Editor Switcher: multisite network settings (network default editor, per-site override) | R147 | Planned (later; not requested for now) |

## 1.21.1: admin font and icon glyphs (fix/admin-font-icon-glyphs)

| Item | Requirement | Status |
|---|---|---|
| Audited icon-font elements excluded from the admin font (core ratings, Quicktags, admin bar arrow, file editor tree, WooCommerce ratings and toggles), stylesheet audit test, `optikit_fonts_admin_exclude` filter | R153 | Done (1.21.1) |

## 1.21.2: two-column Modules tab (feature/modules-two-columns)

| Item | Requirement | Status |
|---|---|---|
| Card lists in at most two columns (one on narrow screens); module cards in two independent column stacks so an open settings panel grows only its own column; search hides non-matching cards again | R154 | Done (1.21.2) |

## 1.22.0: Classic Editor Toolbar (feature/classic-editor-toolbar)

| Item | Requirement | Status |
|---|---|---|
| `classic-editor-toolbar` module (Editor, free, off by default): presets, per-feature choice, appended buttons, advanced rows shown | R155, R157 | Done (1.22.0) |
| Vendored official TinyMCE 4.9.11 plugins (manifest + SHA-256, `tools/vendor-tinymce.php`), version guard (test + runtime, filterable), core-only buttons, OptiKit fonts in the font list | R156, R157 | Done (1.22.0) |
| Safety (verify_html, valid elements, kses, no base64 images), scope (main content editor; optionally every full classic editor in the admin), nothing on the front end | R158 | Done (1.22.0) |
| Stand down for Advanced Classic Editor / Advanced Editor Tools / similar (card note, dismissible notice, filter) | R159 | Done (1.22.0) |
| Translations (incl. missing TinyMCE strings), tests, browser check, docs, release | R160 | Done (1.22.0) |

## Repository cleanup, no release (docs/repository-cleanup)

| Item | Requirement | Status |
|---|---|---|
| Remove duplicated, outdated and agent-internal text from the docs; keep the archived PR and release history | R126 | Done |

## Planned free modules ("Coming soon" cards, `planned-modules.php`, ADR-0050)

| Item | Requirement | Status |
|---|---|---|
| Normalize Existing Content (`persian-normalize-tool`) | R106 | Planned (free) |
| WooCommerce Persian Prices and E-mails (`woocommerce-persian-prices`) | R106, R80 | Planned (free); on hold (R80) |
| WooCommerce Jalali Date Pickers (`woocommerce-jalali-pickers`) | R106, R80 | Planned (free); on hold (R80) |
| Iran Mobile and Postcode Validation (`iran-checkout-validation`) | R106, R80 | Planned (free); on hold (R80) |
| Iran Provinces and Cities (`iran-provinces-cities`) | R106, R80 | Planned (free); on hold (R80) |
| Rank Math Toman Schema Fix (`rank-math-irt`) | R106 | Planned (free) |

The four WooCommerce items are on hold since 2026-12-27: the owner first reviews a study of his own WooCommerce plugins, which overlap them.

## Pro (OptiKit Pro add-on, planned; "Coming soon" cards in the core catalogue, `status: planned`, ADR-0048)

The other R69 catalogue items moved to the free core in 1.7.0 (R74–R79) or to the planned free modules above (R106, ADR-0050).

| Item | Requirement | Status |
|---|---|---|
| Regional Jalali month names (Dari, Kurdish, Pashto) | R69, R106 | Planned (Pro) |
| Easy Digital Downloads Toman | R69, R106 | Planned (Pro) |
| Jalali date fields for ACF, Elementor Forms, JetEngine, Dokan | R69, R106 | Planned (Pro) |
| Iran official holidays calendar | R69, R106 | Planned (Pro) |
| Spam Shield: form-builder integrations (Contact Form 7, WPForms, Elementor Forms, Gravity Forms) | R142 | Planned (Pro; design in OptiKit-Pro) |
| Spam Shield: Spam log and reports (on `optikit_spam_shield_verdict`) | R143 | Planned (Pro; design in OptiKit-Pro) |

## Next (proposed, not yet requested)

| Item | Status | Notes |
|---|---|---|
| More free modules | Proposed | Owner to choose the list. |
| Screenshots and banner/icon assets for WordPress.org | Proposed | |

## Open questions for the owner

- Upgrade/"Learn about OptiKit Pro" link: stays `https://dedidata.com/` (filter `optikit_pro_url`) until the owner names the final page.
- Default state of modules on a fresh install: all off (current). Should some modules be on by default?
- A license field on a core tab for OptiKit Pro: only if the owner wants it (licensing and the Pro updater are designed in `DediData/OptiKit-Pro`).
