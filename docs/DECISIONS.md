# Decisions

Index of Architecture Decision Records. Full records live in `docs/adr/` (format: Status, Context, Decision, Consequences, Date). Add a new ADR for every project decision; never rewrite an accepted ADR, supersede it.

| ADR | Title | Status | Date |
|---|---|---|---|
| [0001](adr/0001-modular-architecture-lazy-loading.md) | Modular architecture with lazy loading | Accepted | 2026-12-25 |
| [0002](adr/0002-free-core-pro-addon-split.md) | Free core on WordPress.org, Pro as a separate add-on plugin | Accepted | 2026-12-25 |
| [0003](adr/0003-single-settings-option-rest-toggles.md) | One autoloaded settings option, changed through REST | Accepted | 2026-12-25 |
| [0004](adr/0004-remove-placeholder-libraries.md) | Remove the placeholder Bootstrap, Font Awesome and Meta Booster code | Accepted | 2026-12-25 |
| [0005](adr/0005-documentation-and-change-request-process.md) | Documentation system and change-request process | Accepted | 2026-12-25 |
| [0006](adr/0006-build-release-and-git-workflow-without-github-actions.md) | Build, release and Git workflow without GitHub Actions (note 2026-12-31: no release when the release zip is unchanged or only readme.txt changed) | Accepted | 2026-12-25 |
| [0007](adr/0007-admin-ui-lazy-tabs-persistence-links-anti-xss.md) | Admin UI: lazy tabs, persistence, real links, no HTML strings | Accepted | 2026-12-25 |
| [0008](adr/0008-settings-delta-writes-with-lock.md) | Settings are changed by deltas on a fresh copy, under a short lock | Accepted | 2026-12-26 |
| [0009](adr/0009-admin-screen-hardening.md) | Admin screen hardening: el() allowlists, versioned tab scripts, tab failures | Accepted | 2026-12-26 |
| [0010](adr/0010-runtime-boundaries-context-capability-symlinks.md) | Request context by path prefix, filterable capability, symlinked add-ons | Accepted | 2026-12-26 |
| [0011](adr/0011-disable-xmlrpc-early-403.md) | Disable XML-RPC answers 403 early in "all" mode | Accepted | 2026-12-26 |
| [0012](adr/0012-data-version-and-migrations.md) | Data version in its own option, ordered migrations, module migrate() | Accepted | 2026-12-26 |
| [0013](adr/0013-fail-safe-v2.md) | Fail-safe v2: fatal errors, threshold, safe mode, debug log | Accepted | 2026-12-26 |
| [0014](adr/0014-settings-transfer-and-uninstall-policy.md) | Settings import/export and the uninstall data policy | Accepted | 2026-12-26 |
| [0015](adr/0015-site-health.md) | Site Health tests and debug information | Accepted | 2026-12-26 |
| [0016](adr/0016-wp-cli.md) | WP-CLI commands | Accepted | 2026-12-26 |
| [0017](adr/0017-release-script-and-tests.md) | Release script, minimal PHPUnit suite and smoke test | Accepted | 2026-12-26 |
| [0018](adr/0018-module-api-v2-settings-fields.md) | Module API v2: settings field types, sections, conditions and validation | Accepted | 2026-12-26 |
| [0019](adr/0019-module-metadata-v2-requirements-source-assets.md) | Module metadata v2: requirements, conflicts, source label, asset helpers | Accepted | 2026-12-26 |
| [0020](adr/0020-request-contexts-v2-and-module-manifest.md) | Request contexts ajax, cli, login; generated module manifest | Accepted | 2026-12-26 |
| [0021](adr/0021-language-scoped-modules.md) | Language-scoped modules | Accepted (extended by 0044) | 2026-12-26 |
| [0022](adr/0022-category-grouped-module-screens.md) | Category-grouped Modules and Settings tabs | Accepted | 2026-12-26 |
| [0023](adr/0023-jalali-engine-and-developer-api.md) | Jalali engine and developer API in the core | Accepted | 2026-12-27 |
| [0024](adr/0024-display-layer-only-conversions.md) | Persian conversions only in the display layer | Accepted | 2026-12-27 |
| [0025](adr/0025-jalali-date-pickers.md) | Jalali date pickers write core's Gregorian fields | Accepted | 2026-12-27 |
| [0026](adr/0026-font-sourcing-storage-licensing.md) | Fonts are bundled in the plugin (OFL only, with license files) | Superseded by 0034 | 2026-12-27 |
| [0027](adr/0027-applying-fonts-safely.md) | Applying fonts per script and area without breaking icons or code | Accepted (amended 2027-01-02: audited icon-font elements, `optikit_fonts_admin_exclude`) | 2026-12-27 |
| [0028](adr/0028-category-order-by-importance.md) | Category order by importance and usage (Language & Localization last) | Accepted | 2026-12-27 |
| [0029](adr/0029-former-pro-modules-in-the-free-core.md) | Former Pro Persian modules move to the free core (same ids keep settings) | Accepted | 2026-12-27 |
| [0030](adr/0030-jalali-archive-addresses-and-calendar.md) | Jalali archive addresses (rewrite rules + date_query) and the Jalali calendar | Accepted | 2026-12-27 |
| [0031](adr/0031-display-only-number-format-and-zwnj.md) | Persian digits in formatted numbers and half-space fixes are display-only | Accepted | 2026-12-27 |
| [0032](adr/0032-wide-editor-editor-only-widths.md) | Wide Editor changes editor widths only, through editor styles | Accepted | 2026-12-27 |
| [0033](adr/0033-feature-layer-for-components-bigger-than-a-module.md) | Feature layer for components bigger than a module (own screens, capabilities, REST, data) | Accepted (design) | 2026-12-27 |
| [0034](adr/0034-on-demand-font-library.md) | On-demand font library in the uploads folder, SHA-256-pinned downloads from our GitHub release (supersedes 0026) | Accepted | 2026-12-28 |
| [0035](adr/0035-reset-letter-spacing-for-arabic-script.md) | Reset letter-spacing of Arabic-script text by language | Accepted | 2026-12-28 |
| [0036](adr/0036-module-requirement-on-plugins.md) | Module requirement on other plugins (`requires.plugins`): hidden while not active; HPOS/blocks compatibility declared | Accepted | 2026-12-28 |
| [0037](adr/0037-refund-bank-details-data-handling.md) | Refund Bank Details: fields, validation, storage, masking, privacy and automatic erasure | Superseded by 0039 (storage, editing, retention) | 2026-12-28 |
| [0038](adr/0038-bundled-translations.md) | Bundled Persian translation; WordPress.org language packs take precedence | Accepted | 2026-12-28 |
| [0039](adr/0039-refund-bank-details-on-the-account-and-refund-records.md) | Refund Bank Details on the customer's account (guests: on the order), refund transfer records, no automatic erasure (supersedes 0037 in part) | Accepted | 2026-12-28 |
| [0040](adr/0040-feature-layer-implementation.md) | Feature layer implementation: files, registry, Features tab, Feature pages, capabilities, schema versions (amends 0033) | Accepted | 2026-12-29 |
| [0041](adr/0041-payments-architecture.md) | Payment layer architecture: records, request → callback → verify once, security rules, WooCommerce consumer | Accepted | 2026-12-29 |
| [0042](adr/0042-gateway-api-choices.md) | API chosen for each payment gateway (Zarinpal v4, Zibal v1, Mellat SOAP, SEP REST, PEP Dorsa) | Accepted | 2026-12-29 |
| [0043](adr/0043-free-and-pro-gateways.md) | Free gateways (free plugins exist) vs Pro-only gateways | Accepted | 2026-12-29 |
| [0044](adr/0044-scopes-for-languages-countries-and-currencies.md) | Scopes for languages, countries and currencies of modules and Features; consumers of a Feature; "Show all items" (extends 0021) | Accepted | 2026-12-29 |
| [0045](adr/0045-bank-driver-review-reversal-and-undecided-states.md) | Bank driver review: reversal on failure, undecided states (amends 0042) | Accepted | 2026-12-29 |
| [0046](adr/0046-payment-gateways-scoped-by-currency-only.md) | Payment Gateways scoped by currency only; Refund Bank Details back to language only (amends 0044) | Accepted | 2026-12-29 |
| [0047](adr/0047-payment-forms.md) | Payment Forms: Feature and consumer of the payment layer; server-side amount, signed token + honeypot + rate limit, keyed receipt; consumer `details`/`sources`/`meta`; Feature `setup`; region currencies without WooCommerce (open question answered 2026-12-30: saved forms keep Payment Forms/Payment Gateways on an English site, note in the ADR) | Accepted | 2026-12-29 |
| [0048](adr/0048-planned-pro-catalogue-entries.md) | Planned Pro catalogue entries ("Coming soon") and why a Pro card is locked (planned / license / no Pro) | Accepted | 2026-12-29 |
| [0049](adr/0049-one-menu-branded-optikit-pro.md) | One menu, labelled "OptiKit Pro" (title, header, Pro version badge) while the add-on is active; no Pro teasers or locked cards with Pro (amends 0048) | Accepted | 2026-12-29 |
| [0050](adr/0050-planned-free-modules-and-coming-soon-badge.md) | Planned free modules (`planned-modules.php`), catalogue reclassified (4 Pro, 6 free), compact "Coming soon" badge, planned entries shown also with Pro (amends 0048, 0049, 0029) | Accepted | 2026-12-29 |
| [0051](adr/0051-display-conversion-fixes-after-the-1-14-review.md) | Display conversion fixes after the 1.14.0 review: quote-aware HTML tokenizer, ZWNJ `comparatives` off by default and «می» exceptions, named machine date formats stay Gregorian, throttled rewrite check, font uninstall deletes only OptiKit folders, unit tests without WordPress (amends 0024, 0031, 0034) | Accepted | 2026-12-30 |
| [0052](adr/0052-payments-security-review.md) | Payment layer hardening after the 1.14.0 review: atomic receipt claim (receipts table, schema 2), test mode stored and never completing orders, separate redirect key, background re-check, gateway settings for administrators only + Pasargad host allowlist, single-use form tokens + IPv6/form rate limits, privacy exporter/eraser, `boot_always()` for work in flight (amends 0040, 0041, 0044, 0045, 0047) | Accepted | 2026-12-30 |
| [0053](adr/0053-wordpress-org-deployment-is-manual.md) | WordPress.org SVN deployment is a manual step by the owner, outside this repository (amends 0017) | Accepted | 2026-12-30 |
| [0054](adr/0054-test-visibility-order-prefix-encrypted-secrets-retention.md) | Gateways in test mode hidden from customers (option to show to everyone), order number prefix for shared Mellat/Pasargad terminals, gateway secrets encrypted at rest + wp-config.php constants (schema 3), payer-details retention 11 years by default (amends 0041, 0047, 0052) | Accepted | 2026-12-30 |
| [0056](adr/0056-public-text-targets-an-international-audience.md) | Public-facing text (readme, catalogue, README) leads with universal features; Persian/Iran-specific modules mentioned briefly; compliance sections stay complete; new modules international-first with Iranian specifics as locale-aware options | Accepted | 2026-12-31 |
| [0057](adr/0057-woocommerce-invoice-printing-module.md) | WooCommerce invoice printing as a small free module: two layouts by site language (Iran / Standard), browser print, atomic never-reused numbering with optional Jalali yearly reset, owner/guest-key/shop-manager access, optional Iranian buyer fields, field-level `languages` in settings, temporary import from the standalone plugin (amends 0018, 0033) | Accepted | 2026-12-31 |
| [0058](adr/0058-inline-collapsible-module-settings.md) | Module settings inline and collapsible under each card on the Modules tab (toggle only for modules that are on and have settings, same REST save, deep links `#optikit-settings-<id>`/`&module=<id>`); Settings tab retired with a redirect; the "Active modules only" filter considered and dropped (amends 0022, 0007) | Accepted | 2027-01-01 |
| [0059](adr/0059-woocommerce-store-modules.md) | WooCommerce store modules from a client plugin: Price Label (translated default, product page/lists), Show Empty Categories, Cart Quantity Limits (default 12, variations together or separately, per-product override: empty = store-wide, 0 = none; classic, AJAX, Store API and final cart check); invoices paper invoice request (classic + block, HPOS meta, admin/e-mails/privacy) with Iranian buyer fields optionally shown/required only with it (amends 0057) | Accepted | 2027-01-01 |
| [0060](adr/0060-spam-shield.md) | Spam Shield: layered scoring (honeypot, signed time trap, proof-of-work, content checks, rate limits) decides allow / hold / reject; challenge fetched from REST so cached pages work; login fails open (only IP + user name pauses); no external service by default (optional Turnstile for held submissions, secret encrypted via the new `secret` field type); counters only as salted hashes; no log in free (action `optikit_spam_shield_verdict`; log and form builders planned for Pro); note about other anti-spam plugins; module metadata `card` (amends 0018, 0019) | Accepted | 2027-01-01 |
| [0061](adr/0061-editor-modules.md) | Editor modules: Editor Switcher (rule order role lock → switch link → last editor → blocks stay in the block editor → user default → post type → site default; only ever turns the block editor off; row actions, post state, switch in both editors, profile default, block-content warning, version-guarded classic screen fixes), Classic Widgets, Block Editor Cleanup (five independent options, neutral wording), Remove Block CSS on Classic Pages (classic themes only); stand down and inform while Classic Editor / Classic Widgets / Disable Gutenberg are active; new `map` settings field type (amends 0018) | Accepted | 2027-01-02 |
