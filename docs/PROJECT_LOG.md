# Project log

Chronological project-level events (newest first). PR numbers refer to the archived pull requests in `docs/history/GITHUB_ARCHIVE.md`.

## 2027-01-02

- Version 1.21.0 (R146–R152, ADR-0061): four new free modules from the owner-approved editor brief of 2027-01-01: Editor Switcher (classic or block editor per site, post type, role, user and post, with switching links, remembering and a warning for posts with blocks), Classic Widgets, Block Editor Cleanup and Remove Block CSS on Classic Pages; they stand aside while Classic Editor, Classic Widgets or Disable Gutenberg is active. New `map` settings field type. Owner's standing rule of 2027-01-01 20:22 applied (R152): OptiKit is international, not Iran/Persian-focused; the readme was reordered so general modules lead and the Persian/Jalali/RTL tools form one localization section (nothing removed), with a dated note on ADR-0056.

## 2027-01-01

- Version 1.20.0 (R139–R145, ADR-0060): new free Security module Spam Shield (layered anti-spam without CAPTCHAs or external services, cache-friendly, WooCommerce checkout card-testing protection, login pauses that never lock out the administrator). Owner decisions the same day: form-builder integrations and a Spam log/report are OptiKit Pro features (the free module fires `optikit_spam_shield_verdict` for them); Spam Shield mentions other active anti-spam plugins without nagging.
- Version 1.19.0 (R135–R138, ADR-0059): three new free WooCommerce modules from a client's custom plugin (Price Label, Show Empty Categories, Cart Quantity Limits with Store API enforcement and a per-product override) and a paper invoice request in Invoices, with the Iranian buyer fields optionally tied to it.
- Version 1.18.0 (R132–R134, ADR-0058): module settings open inline under each card on the Modules tab and the Settings tab is retired (old links redirect); the temporary invoice import from the standalone plugin is removed (the owner's site has imported its numbers); Bank Mellat verified live by the owner. An "Active modules only" filter was requested and dropped the same day (not needed with inline settings).

## 2026-12-31

- Version 1.17.0 (R129–R131, ADR-0057): new free WooCommerce module Invoices (printable invoices, Iran and Standard layouts by site language, numbering, optional Iranian buyer fields, temporary import from the standalone invoice plugin) and field-level `languages` in the Module API. Replaces the owner's standalone "OptiKit WooCommerce Invoice" plugin.
- Version 1.16.0 (R121–R125, ADR-0054): owner's answers to the items left open by the 1.15.0 review. Gateways in test mode are now shown only to administrators and shop managers (an option shows them to everyone), Mellat/Pasargad get an optional order number prefix for shared terminals, gateway secrets are encrypted at rest (or set as wp-config.php constants), and payment-form payer details are erased after 11 years by default (configurable). ADR-0047's open question answered: saved toman/rial forms keep Payment Gateways on an English site.

## 2026-12-30

- Version 1.15.0 (R112–R119, ADR-0052): payment layer hardening after an independent code review of 1.14.0 (one bank receipt pays one payment, test mode stored per payment, background re-check, gateway settings for administrators only, single-use form tokens, privacy tools). WordPress.org SVN deployment is a manual step by the owner (R120, ADR-0053).
- Version 1.14.1 (R107–R111, ADR-0051): display conversion fixes from the same review (HTML attributes never converted, ZWNJ false positives, machine date formats), unit tests without WordPress.

## 2026-12-29

- Version 1.14.0: **Payment Forms** (R100–R101, ADR-0047): free online payment forms without WooCommerce, paid through the Payment Gateways (consumer API extended with payer details and source filters). Pro order forms designed in OptiKit-Pro (R102), waiting for the owner's answers.
- Version 1.13.3: owner reclassified the planned catalogue (R106, ADR-0050): four items stay Pro, six become planned free modules (`planned-modules.php`); every not-built item shows a compact "Coming soon" badge (R105), also planned Pro items while OptiKit Pro is active.
- Version 1.13.2: owner bug "Pro installed but Pro modules still locked" (R103, ADR-0048). Cause: the Pro catalogue lists only planned modules; OptiKit Pro has shipped no module since 1.2.0. Cards now say "Coming soon" without an upgrade offer, and with OptiKit Pro active no Pro teaser is shown at all; the single admin menu, page title and header then read "OptiKit Pro" (R104, ADR-0049).
- Version 1.13.1: owner decision (ADR-0046): Payment Gateways depends on the currency only (rial/toman), not on the store country; Refund Bank Details back to Persian-language scope only, so existing users keep it.
- Version 1.13.0: owner's global rule (ADR-0044): anything tied to a language, country or currency is shown and booted only where it is active; "Show all items" replaces "Show modules for all languages"; Payment Gateways only for Iranian WooCommerce stores (or a registered form consumer). Bank Mellat, Saman and Pasargad drivers reviewed against the official docs (ADR-0045); still awaiting live tests by the owner. Owner: no bank terms/privacy URLs needed, WooCommerce's own toggle stays ignored, Zibal test-merchant quirks accepted.
- Version 1.12.0: the first Feature, **Payment Gateways** (R90–R92; ADR-0040 to ADR-0043): Feature layer built (Features tab, own pages and capabilities), a generic payment layer with transaction records, WooCommerce payment methods for Zarinpal, Zibal, Bank Mellat, Saman and Pasargad (free; later gateways without a free plugin elsewhere are Pro). Zarinpal and Zibal tested live against their sandboxes; the bank gateways await a real terminal.
- Version 1.11.0: Refund Bank Details redesigned after the owner's answers (R89, ADR-0039): registered customers' bank details on their account, guests' on the order, refund transfer records on the order, no automatic erasure; the refund panel's "record as bank transfer" checkbox is ticked by default when details exist (owner, 2026-12-29).

## 2026-12-28

- Version 1.10.0: Refund Bank Details (first WooCommerce module; owner's old woo-iran-shetab-card-field rebuilt, R87), `requires.plugins` (ADR-0036) and a bundled Persian translation of the whole plugin (R88, ADR-0038).
- Owner direction: the owner's old plugins are obsolete; only their ideas are taken and rebuilt our own way; the owner picks items one by one (R83). First two items: font manager improvements (1.9.0) and the Refund Bank Details module (1.10.0).
- Version 1.9.0: on-demand font library (ADR-0034 supersedes ADR-0026: fonts downloaded from our own `fonts-1` GitHub release, SHA-256-pinned, into uploads; only Vazirmatn bundled), eight more Arabic-script fonts, letter-spacing reset (ADR-0035).

## 2026-12-27

- Version 1.8.0: Wide Editor module (ADR-0032). Owner architecture rule: components bigger than a module become Features with their own screens, capabilities, REST routes and data (ADR-0033, design). The WooCommerce modules (R80) are on hold while the owner reviews a study of his own store plugins.
- Version 1.7.0: owner made the Persian Pro modules free (ADR-0029). Persian Date moved from OptiKit Pro (same id, settings kept); new free modules Dual Dates, Jalali Archive Addresses (ADR-0030), Jalali Calendar Widget, Persian Digits in Formatted Numbers and Half-Space Fixer (ADR-0031). OptiKit Pro 1.2.0 has no modules for now. WooCommerce modules follow in 1.8.0.
- Version 1.6.1: full-width admin screen (R72) and category order by importance with Language & Localization last (R73, ADR-0028).
- Version 1.6.0: font manager (Fonts, Arabic-Script Fonts, Hebrew Fonts), twelve OFL fonts bundled with their licenses and served from the site (bundling chosen over download: Plugin Check flags CDN URLs). ADR-0026, ADR-0027 accepted.
- Version 1.5.0: Persian toolkit (7 free Persian modules and the LTR text tab for RTL languages), Jalali engine and public developer API (`docs/DEVELOPER_API.md`), 15 Pro catalogue cards. ADR-0023…0025 accepted.

## 2026-12-26
- 1.4.0 (PR #6): language-scoped modules (ADR-0021; owner accepted the rule that the user's admin language counts only on admin screens), category-grouped Modules/Settings tabs (owner request R58, ADR-0022) and six optimization modules.
- Release C: Module API v2 (PR #5) squash-merged and released as `v1.3.0`. ADR-0018 to ADR-0020 accepted; `docs/MODULE_API.md` is the module contract for agents.
- Release B: PR #4 squash-merged and released as `v1.2.0` with `tools/release.sh` (first release made with the script). ADR-0012 to ADR-0017 accepted. A minimal PHPUnit suite is now committed (R43, refines R23).
- Owner approved executing the read-only audit of 1.1.1 in three releases (A fixes 1.1.2, B infrastructure 1.2.0, C Module API v2). Release A: PR #3 squash-merged and released as `v1.1.2` with OptiKit Pro `v1.1.2`. ADR-0008 to ADR-0011 accepted.
- GitHub Actions disabled in the settings of both repositories (R35).

## 2026-12-25
- Owner approved raising "Tested up to" from 6.9 to 7.2 (R26). PR #2 squash-merged and released as `v1.1.1` (PATCH) with `optikit-1.1.1.zip`, together with OptiKit Pro `v1.1.1`.
- Owner set standing rules (R15–R25): minified assets with source maps, no GitHub Actions, branch → PR → immediate squash-merge → release flow with SemVer, `dir="ltr"` Latin inputs, centered table headers, modern RTL-perfect UI, strict anti-XSS DOM rule, no pointless tests, lazy-loading tabs with real links, version badge. ADR-0006 and ADR-0007 accepted. `.github/workflows/ci.yml` removed.
- PR #1 (1.1.0) squash-merged into `main` and released as `v1.1.0` with `optikit-1.1.0.zip`; the first release of the modular core.
- Owner defined the OptiKit product vision: a modular toolkit, free core on WordPress.org plus a separate Pro add-on with all features (REQUIREMENTS R1–R13).
- New repository `DediData/OptiKit` created for the free core and made **public** by the owner (public development repo of the free plugin); `DediData/OptiKit-Pro` becomes the add-on.
- Version 1.1.0 core architecture built on branch `feat/core-architecture`: module system, admin screen, two free modules, Pro catalogue, tooling, documentation system. ADR-0001 to ADR-0005 accepted.
- Placeholder Bootstrap, Font Awesome and Meta Booster code dropped (ADR-0004).
