# Changelog

All notable changes to OptiKit (free core). Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.22.0] - 2027-01-02

### Added
- **New Editor module: Classic Editor Toolbar** (R155–R160, ADR-0063), off by default. Adds the missing buttons to the classic editor: tables, search and replace, font family and size (px sizes), background colour, left-to-right/right-to-left, underline, justify, subscript/superscript, anchors, a table of contents, code samples, date and time, non-breaking space, page break, show blocks, show invisible characters, source code, print, list styles, a Formats menu with the theme's editor styles and a right-click menu for links and tables. Presets Minimal, Standard (default), Full or your own choice; the advanced toolbar rows are always shown while the module is on (optional). Buttons of WordPress and of other plugins keep their place; the new ones are added after them. Applies to the content editor of every post type edited in the classic editor (also with Editor Switcher or the Classic Editor plugin), optionally to every full classic editor in the admin; never the Classic block, small editors or the front end. Fonts chosen in OptiKit's font modules appear first in the font list.
- Uses only official TinyMCE plugins of the version WordPress bundles (TinyMCE 4.9.11 in WordPress 7.2), shipped unmodified with a checksum manifest. If WordPress ships a TinyMCE with another major.minor version, those plugins are not loaded (the module card says so) until OptiKit is updated; filter `optikit_classic_toolbar_load_plugins`. Filter `optikit_classic_toolbar_applies` chooses the editors.
- Safe defaults: HTML verification and the allowed elements are never changed, WordPress's content filtering still applies to users without the `unfiltered_html` capability, pasted images are never stored as base64 data, and code samples are saved as plain preformatted code (highlighted in the editor only).
- While Advanced Classic Editor, Advanced Editor Tools (TinyMCE Advanced) or WP Edit is active, Classic Editor Toolbar stands down and says so on its card and in one dismissible notice; nothing is deactivated (filter `optikit_editor_overlapping_plugins`).
- Persian translations of the new strings, including TinyMCE strings of the new plugins that WordPress does not translate.

## [1.21.2] - 2027-01-02

### Changed
- **Modules screen in two columns** (R154, ADR-0062): card lists show exactly two columns (one on narrow screens, below 700px of content width, about a 722px window), no more extra columns on wide screens. Module cards sit in two independent columns per group, filled column by column, so a module's settings open right under its card in the same column and the cards in the other column do not move; keyboard order follows the visual order, also in right-to-left languages. Tools, About, Features and Payment Gateways cards follow the same two-column rule.

### Fixed
- Searching the Modules screen hid nothing: non-matching cards stayed visible (only the counts changed). Elements hidden by the screen now always stay hidden.

## [1.21.1] - 2027-01-02

### Fixed
- **Fonts in the admin screens no longer break icons that get their icon font on the element itself** (R153, ADR-0027 amendment): the star ratings on Plugins › Add New and in the plugin details window, WooCommerce's ratings in the Dashboard's Recent reviews widget, the Text editor's distraction-free button, the toolbar submenu arrow, the folder arrows of the file editors, the order attribution toggle and the rating elements of WooCommerce blocks. The exclusions come from an audit of every WordPress and WooCommerce stylesheet, and a test checks them against the installed stylesheets.

### Added
- Filter `optikit_fonts_admin_exclude` for plugins that set an icon font on an element: selectors added there keep their own font in the admin.

## [1.21.0] - 2027-01-02

### Added
- **New Editor module: Editor Switcher** (R146, R147, ADR-0061), off by default. Site default editor (classic by default), an editor per post type (only types that support the block editor; WooCommerce products only when the block editor is enabled for them) and a role lock (chosen roles always get one editor; the classic editor wins when a user's roles disagree). When users may switch (on by default): "Edit (Classic)" / "Edit (Block)" row actions and a post state in post and page lists, an "Editor" box in the classic editor, a "Switch to the classic editor" item in the block editor's sidebar and options menu, a "Default editor" choice in each user's profile and, optionally (on by default), each post reopens in the editor it was last edited in. Existing posts that contain blocks open in the block editor unless chosen otherwise, and opening one in the classic editor asks first; the classic screen then shows a warning with a link back. Only ever turns the block editor off, never forces it. Classic editor screen fixes only where still needed (Safari 18.0 float bug; the WordPress 7.0.0 Publish box). Filters `optikit_editor_switcher_editor`, `optikit_editor_switcher_fixes`.
- **New Editor module: Classic Widgets** (R148), off by default. The classic Widgets screen and Customizer widget panel instead of the block-based widget editor; OptiKit's Jalali calendar and archives widgets work there.
- **Plugins that do the same job** (R147, R148): while Classic Editor or Disable Gutenberg (Editor Switcher) or Classic Widgets or Disable Gutenberg (Classic Widgets) is active, the module adds none of its filters and says so on its card and, while on, in one notice on the Dashboard and Plugins screens that each administrator can dismiss for good. Nothing is deactivated. Filter `optikit_editor_overlapping_plugins`.
- **New Editor module: Block Editor Cleanup** (R149), off by default. Independent switches: open the post editor without fullscreen mode and the welcome guide (users can still turn fullscreen on), hide the Block Directory, no remote patterns from the WordPress.org Pattern Directory, no Openverse media tab (fewer outbound requests), and the Code editor only for administrators (off by default).
- **New Performance module: Remove Block CSS on Classic Pages** (R150), off by default. With a classic theme, dequeues the block library, global styles and classic theme styles on front-end posts and pages without blocks and without Block widgets; never with a block theme (its card says so). Filters `optikit_remove_block_css`, `optikit_remove_block_css_handles`.
- **Module API**: a `map` settings field type (one choice per runtime key, such as per post type or per role; keys from a callable used only to build the form).
- Persian (fa_IR) translation of the new strings.

### Changed
- readme.txt: general-purpose modules lead, the Persian, Jalali and right-to-left tools form one Language & Localization section, new FAQ entries and tags (R152, ADR-0056 note). Nothing removed.
- Modules tab: a long module name wraps inside the card title instead of pushing the on/off switch onto its own line.

## [1.20.0] - 2027-01-01

### Added
- **New Security module: Spam Shield** (R139–R143, ADR-0060), off by default. Layered and invisible to real visitors: a hidden honeypot field with a site-specific name, a signed time trap and a small proof-of-work solved in the browser with Web Crypto (about 0.2 s), fetched from the REST API so fully cached pages keep working; content checks for comments, reviews and registrations (links, `[url]` BBCode, duplicates, blocked words, writing systems the site does not expect with a default from the site language, a bundled CC0 list of disposable e-mail domains); rate limits per salted IP hash. A score decides allow, hold or reject per strictness (relaxed, balanced, strict). Protects WordPress comments (also `wp/v2/comments`), registration, login and lost password, and WooCommerce My Account registration, product reviews and checkout (classic and block/Store API: failed orders and attempts per IP against card testing, honeypot, challenge). Suspicious comments are held or marked spam (setting). The login is never refused by the score: repeated failures only pause that IP address + user name (and, after four times as many, that IP address) for a while, so an administrator is not locked out from another network; `OPTIKIT_SPAM_SHIELD_DISABLE` and `wp optikit spam-shield unlock` are escape hatches. Moderators are never checked. Optional Cloudflare Turnstile shown only to submissions that would be held (off by default; secret stored encrypted). No cookies, no data sent out by default; one counter table with salted hashes only, cleaned daily and dropped on uninstall. The card shows how many submissions were blocked in the last 30 days. Every decision fires `optikit_spam_shield_verdict` (no log in the free plugin; a Spam log and form-builder integrations are planned for OptiKit Pro). Developer filters for weights, score, thresholds, decision, time trap, difficulty, limits and the client IP.
- **Other anti-spam plugins** (R145): Spam Shield names the other active anti-spam / CAPTCHA plugins (filterable list) on its card, with its advantages and the suggestion to use one layer; while the module is on, administrators also see one dismissible notice on the Dashboard and Plugins screens (dismissed for good per user). Nothing is deactivated.
- **Module API** (R144): a `secret` settings field type (encrypted at rest like gateway secrets, never sent back to the browser, REST, WP-CLI or the export; empty keeps, `false` clears; `Module::secret()`), and an optional `card` callable in module metadata for a status line, a note and admin links on the module card.
- Persian (fa_IR) translation of the new strings.

## [1.19.0] - 2027-01-01

### Added
- **New WooCommerce module: Price Label** (R135, ADR-0059), off by default. Shows a label such as "Price:" (the default, translated; Persian sites get «قیمت:») before product prices, on product pages, in product lists or both. Products without a price get no label. Filter `optikit_price_label_text`.
- **New WooCommerce module: Show Empty Categories** (R136), off by default. Shows product subcategories that have no products yet where the shop displays categories.
- **New WooCommerce module: Cart Quantity Limits** (R137, ADR-0059), off by default. A maximum quantity of each product per order (12 by default), checked when adding to the cart (with what the cart already holds), when changing quantities in the classic cart, in the quantity fields, in the block cart and checkout (Store API) and again at checkout. Variations of a product count together by default or separately. Products can have their own limit in the Inventory tab of the product editor (empty = store-wide limit, 0 = no limit). Filter `optikit_cart_quantity_limit`.
- **Invoices: paper invoice request** (R138, ADR-0059; module version 1.1.0). New option adds an "I would like a paper invoice" checkbox to the classic and block checkout; the request is saved with the order (HPOS-compatible), shown on the order screen and in order e-mails with the buyer's national code or company national ID when given, and included in personal-data export and erasure. On Persian sites the Iranian buyer fields can be shown only when the box is ticked, and the national code (for companies the national ID) can be required for a paper invoice.
- Persian (fa_IR) translation of the new strings.

## [1.18.0] - 2027-01-01

### Changed
- **Module settings open inline on the Modules tab** (R133, ADR-0058). A module that is on and has settings shows a "Settings" button on its card; its form opens below the card (several can be open) and saves with its own button without leaving the page. Links to a module's settings (`#optikit-settings-<id>` or `&module=<id>`) open its panel. The separate Settings tab is gone; old Settings tab links and bookmarks are redirected to the Modules tab. Search on the Modules tab also finds settings labels.
- Bank Mellat is now marked as live-tested (verified with a real terminal on 2027-01-01, R134); its "Not live-tested" badge is gone. Saman and Pasargad are still not live-tested.

### Removed
- The temporary one-time import from the standalone "OptiKit WooCommerce Invoice" plugin (R132, added in 1.17.0). Numbers already imported are kept; its leftover state option is deleted.

## [1.17.0] - 2026-12-31

### Added
- **New WooCommerce module: Invoices** (R129, ADR-0057), off by default. A printable invoice page for paid orders, printed or saved as PDF from the browser (A4, A5 or Letter). Customers get an "Invoice" button in My Account (orders list and view order) and on the thank-you page; shop managers print from the order screen, the orders list or several at once with a bulk action. Numbers are assigned automatically when an order is paid (prefix, start number), never reused, and stored with their prefix; the invoice date is the date the number was assigned. Lines show quantity, unit price, a discount column when a coupon applies and the line total; totals list the subtotal, shipping, each fee, tax per rate, the total, refunds and the net total. Persian sites get an Iranian layout (right-to-left, Jalali dates, Persian digits, amount in words, seller and buyer identifiers, signature boxes with an optional stamp image, an optional note that the invoice is not an official Moadian e-invoice, optional yearly numbering by Jalali year); other sites get a standard international layout. Filter `optikit_invoice_layout`.
- Optional Iranian buyer fields at checkout (Persian sites, billing country Iran; classic and block checkout): national code and company national ID (checksums), economic code and registration number, printed on the invoice, editable on the order screen and included in personal-data export, erasure and order anonymisation.
- One-time import from the standalone "OptiKit WooCommerce Invoice" plugin (R130): numbers, prefix and next number, issue dates and stored buyer fields, from a button on the orders screen while the old plugin is inactive. Temporary; it will be removed in a later release.
- Module API: a settings field may declare `languages`; it is shown only when the site language matches (or with "Show all items") and keeps its value when hidden (R131).
- `Optikit\I18n\Iran_Id` (Iranian national code and national ID validation) and `Optikit\I18n\Persian_Words` (amount in Persian words).
- Persian (fa_IR) translation of the new strings.

### Changed
- Shortened the readme Description to fit WordPress.org's 2,500-word limit.

## [1.16.0] - 2026-12-31

### Changed
- **Behaviour change: gateways in test mode are hidden from customers** (R121, ADR-0054). While Zarinpal's or Zibal's test mode is on, the gateway is offered only to administrators and shop managers (WooCommerce classic and block checkout, payment forms; `Payments::create()` refuses it for anyone else), so the owner can test on the live site. New setting on Payment Gateways → Gateways (*Payment settings*): *Gateways in test mode are shown to: Administrators and shop managers / Everyone*; *Everyone* restores the 1.15.0 behaviour. Filter `optikit_payments_test_gateway_visible( $visible, $gateway_id )`. A signed-in tester sees a "Test mode" note above a payment form; visitors' form markup is unchanged.
- **Payment form payer details are erased after 11 years by default** (R124): new setting *Erase payer details of payment form payments after (years)* (0–30, 0 = keep). The daily maintenance erases name, mobile, e-mail, description and page and keeps amount, status, date and bank reference. The default of the filter `optikit_payment_forms_payer_retention_days` is now this setting in days (was 0 = keep); the filter still decides last. The suggested privacy-policy text states the period.

### Security
- **Gateway secrets are encrypted at rest** (R123, ADR-0054): merchant codes and passwords are stored encrypted (libsodium, or OpenSSL AES-256-GCM when sodium is missing) with a key from the wp-config.php salts, or from `OPTIKIT_SECRETS_KEY` when defined. Existing values are encrypted on the first admin request after the update (Payment Gateways schema 3), only when they read back correctly. If the salts change, the gateway is no longer offered and an admin notice asks for the secret again; payments in progress stay undecided instead of being verified with an empty secret. Never fatal.
- Gateway fields can be set in wp-config.php with `OPTIKIT_GATEWAY_<GATEWAY>_<FIELD>` constants (for example `OPTIKIT_GATEWAY_MELLAT_PASSWORD`); a constant takes precedence, is never stored in the database and the field is shown read-only.

### Added
- Bank Mellat and Pasargad: optional *Order number prefix* (1–3 digits, not starting with 0) for a terminal shared by several sites; empty keeps the order numbers unchanged (R122).
- REST `POST optikit/v1/payments/options` (`optikit_payments_manage`) and option `optikit_payments_options` (deleted on uninstall).
- Persian (fa_IR) translation of the new strings.

### Docs
- ADR-0047's open question answered by the owner: saved toman/rial payment forms keep Payment Forms and Payment Gateways available on a site switched to English (R125, no code change).

## [1.15.0] - 2026-12-29

### Security
- **One bank receipt pays one payment** (R112, ADR-0052): a new table `optikit_payment_receipts` (Payment Gateways schema 2, filled from earlier paid payments on update) lets the database refuse a second payment with the same gateway receipt, also when callbacks arrive at the same moment (Saman double spending).
- **Test mode** (R113): each payment stores whether it was made in test mode and is verified in that mode; a WooCommerce order paid in test mode is put on hold with a "TEST MODE: no money was received" note instead of being completed; payment form e-mails and receipts say TEST; Transactions shows a "Test" badge; an admin warning is shown while a gateway is in test mode.
- The Mellat/Saman redirect page has its own key; the callback token no longer appears in the browser before the bank answers. The first callback's values are kept for later checks (R114).
- Gateway settings can be changed only by administrators (`manage_options`); store managers keep the transactions and "Check again". Changes are logged (user and field names). Pasargad's service address must be on a PEP host and changing it needs the password typed again (R116).
- Payment Forms: tokens are bound to the form and single use; rate limits per IP (IPv6 per /64) and per form; filter `optikit_payment_forms_verify_submission` for CAPTCHA plugins (R117).

### Added
- Background re-check (WP-Cron) of payments that came back from the gateway but stayed undecided, for up to an hour; a verification that stopped midway is released after two minutes (R115).
- Daily maintenance: unpaid payments older than 90 days are deleted with their logs (filter `optikit_payments_unpaid_retention_days`) (R117).
- Privacy: WordPress personal-data export and erase for payment form payers, suggested privacy-policy text, retention filter `optikit_payment_forms_payer_retention_days` (R118).
- Feature API: `boot_always()` / `register_always_routes()` for work in flight, and `base_capabilities` per action (ADR-0052).

### Changed
- The payer's name is no longer sent to the gateway in the description of a form payment (filter `optikit_payment_forms_description_with_name` to turn it back on) (R118).
- The payment callback route, the redirect page and the consumers work whenever Payment Gateways is on, even when the store currency changed or a multi-currency plugin shows another currency; the scope reads the store's own currency option (R119).
- Docs: the WordPress.org SVN deployment is now a manual step outside this repository (the separate deploy tool was removed; ADR-0053).
- Fewer per-request costs: the scope context is cached per request, the block editor's form list is built only in the block editor, Feature schema versions are autoloaded. Pasargad's invoice date uses Tehran time (R119).

## [1.14.1] - 2026-12-29

### Fixed
- Persian digits and the half-space (ZWNJ) fixer no longer change HTML attributes when an attribute value contains ">" (for example `alt="a > b"`); before, the rest of such a tag was converted, so image addresses got Persian digits (broken images) and `alt` texts got half-spaces (R107, ADR-0051). Text after a lone "<" (as in "a < b") is now converted.
- Half-space (ZWNJ) fixer: "تر / ترین" is off by default because تر alone also means "wet" ("دستمال تر"); "می" before ناب, کهنه, گلگون… (wine) is no longer joined; «مي» with the Arabic yeh is fixed too (R108). Sites that saved their rules keep them.
- Jalali Dates: a machine format that a theme names explicitly (for example `get_the_date( 'Y-m-d' )` for a `datetime` attribute or schema) stays Gregorian even when the site's date format is the same (R109).
- Refund Bank Details checks the rewrite rules only on page requests and rebuilds them at most once an hour (R110).
- Uninstall deletes only the font folders OptiKit created, and the fonts folder only when it is empty, so a custom `optikit_fonts_location` pointing at a shared folder is safe (R110).

### Added
- `composer test:unit`: unit tests of pure classes (HTML text conversion, ZWNJ rules, Jalali engine, machine date formats) that run without WordPress (R111).

### Changed
- README.md, docs/ARCHITECTURE.md and docs/SECURITY.md brought up to date (R111).

## [1.14.0] - 2026-12-29

### Added
- **Payment Forms** (new free Feature, R100–R101, ADR-0047, docs/PAYMENT_FORMS.md): online payment forms without WooCommerce. A form takes a fixed amount, an amount the payer enters (optional minimum/maximum) or preset amount buttons (optionally "another amount"), in toman or rial; shows the payer fields you choose (full name, mobile, e-mail, description); offers the gateways you tick. Block "Payment Form" and shortcode `[optikit_payment_form id="N"]`. Receipt on the same page after the gateway (tracking code, payment number), admin e-mail and optional receipt e-mail to the payer. Works with page caches: a signed token fetched when the visitor starts, a honeypot and a rate limit (10 payments per IP per 10 minutes; filters `optikit_payment_forms_rate_limit`, `optikit_payment_forms_client_ip`). The server decides the amount.
- Payment layer consumer API: optional `details` and `sources` callbacks, `meta` stored with a payment, `Payments::consumers()`; Transactions screen: *Source* filter (consumer and, for forms, each form) and payer details in a row's details; REST `transactions?consumer=…&ref=…`.
- Feature metadata `setup` (callable run early while the Feature is enabled), docs/FEATURE_API.md.

### Changed
- Payment Gateways works without WooCommerce when Payment Forms is on (Payment Forms is a consumer); its intro mentions payment forms.
- Without WooCommerce, the scope context takes the currencies of the site language's region (Persian/Iran ⇒ rial and toman), so rial/toman items appear on Persian sites without WooCommerce. English sites are unchanged.
- Persian (fa_IR) translation completed for the new strings.

## [1.13.3] - 2026-12-29

### Changed
- Not-yet-built modules, free or Pro, show only a compact **"Coming soon"** badge (fa «به‌زودی») where the switch would be, instead of the long "Coming soon to OptiKit Pro…" text; no upgrade link (R105, ADR-0050).
- Catalogue reclassified (R106, ADR-0050): the Pro catalogue keeps Regional Month Names (Dari, Kurdish, Pashto), Iran Official Holidays, Easy Digital Downloads Toman and Jalali Date Fields for Form and Field Plugins. Normalize Existing Content, WooCommerce Persian Prices and E-mails, WooCommerce Jalali Date Pickers, Iran Mobile and Postcode Validation, Iran Provinces and Cities and Rank Math Toman Schema Fix become **planned free modules** (`planned-modules.php`, `Registry::planned_modules()`): "Coming soon" cards on the Modules tab (scope rules apply), no Pro wording, cannot be turned on (REST 403 `optikit_module_planned`, WP-CLI status `planned`).
- Planned Pro modules stay listed with the "Coming soon" badge while OptiKit Pro is active (amends ADR-0049 §4 for planned entries only).

## [1.13.2] - 2026-12-29

### Fixed
- Pro module cards no longer look unlockable when they are not (R103, ADR-0048): every Pro catalogue entry is a planned module that no OptiKit Pro version includes yet, so installing OptiKit Pro could not unlock them while the cards said "Available in OptiKit Pro". Planned entries (`status: planned` in `pro-modules.php`) now say "Coming soon to OptiKit Pro" without an upgrade link, the Pro tab shows "Coming soon" and explains that this OptiKit Pro version adds no module yet, REST answers 403 `optikit_pro_planned` and WP-CLI shows `planned`.
- With OptiKit Pro active there is still one menu, now labelled **"OptiKit Pro"** (menu, page title and screen header; the header shows the Pro version badge), and no upgrade teasers at all: no locked or "Coming soon" cards, no Pro notice, no "Learn about OptiKit Pro" button (R104, ADR-0049). `Optikit\Core\Plugin::pro_active()` (filter `optikit_pro_active`) and `Plugin::brand_name()` added. A Pro module the add-on did not register is refused by REST/WP-CLI with "check the OptiKit Pro license, or update OptiKit Pro".
- The Pro notice on the OptiKit screen appears only when OptiKit Pro really adds a module, and no longer names the Persian (Jalali) date, which is free since 1.7.0.

## [1.13.1] - 2026-12-29

### Changed
- Payment Gateways depends on the store currency only (`IRR`, `IRT`, `IRHR`, `IRHT`), no longer on the store country (R98, ADR-0046): a store selling in toman from any country sees it; a store in another currency does not. It still needs a consumer.
- Refund Bank Details is back to its pre-1.13.0 scope: Persian sites only, whatever the store country (R99, ADR-0046).
- Readme: the FAQ and the 1.13.0 upgrade notice no longer tell Iranian stores to set the store country to Iran.

## [1.13.0] - 2026-12-29

### Added
- **Scopes for languages, countries and currencies** (R93, ADR-0044): modules and Features declare `languages`, `countries` and/or `currencies`; one context resolver (`Optikit\Core\Scope`: site/admin language, WooCommerce store country and currency, filter `optikit_scope_context`); every declared dimension must match. Items outside their scope are hidden everywhere (cards, Settings tab, WP-CLI list, menus) and never boot; turning them on answers 409. Country and currency badges on cards.
- **Consumers of a Feature** (R95, ADR-0044): Feature metadata `consumers` and filter `optikit_feature_consumers`; a Feature that declares consumers is hidden and boots nothing until one is active.
- Mellat result codes explained in the transaction log (`Mellat::message()`, R96).

### Changed
- "Show modules for all languages" (`general.all_languages`) is now **"Show all items"** (`general.show_all`, R94): it also reveals country/currency-scoped items and Features without a consumer; the stored value is migrated; `all_languages` stays accepted by REST, WP-CLI and import; exports write `show_all`.
- Payment Gateways is scoped to Iran and rial/toman (`IRR`, `IRT`, `IRHR`, `IRHT`) and needs a consumer (WooCommerce, or a plugin registered with `optikit_feature_consumers`); without one it has no card, no menu and does not boot. The Features tab is left out when no Feature is available. Feature capabilities are granted only while the Feature is available.
- Refund Bank Details also needs the store country Iran (`countries: IR`).
- `wp optikit module list` shows a `scope` column (languages, countries, currencies) instead of `languages`.

### Fixed
- Bank driver review against the official documentation (R96, ADR-0045): Bank Mellat reverses a sale whose verify (or inquiry) fails, not only a failed settle; Saman keeps a payment pending when the bank answers "verified before" without details, and ignores an answer about another RefNum; Pasargad keeps undecided inquiry states (2, 13034) pending instead of failing them and reverses a confirmed sale whose amount differs from the stored one.

## [1.12.0] - 2026-12-29

### Added
- **Features** (ADR-0033, ADR-0040): components bigger than a module with their own page in the OptiKit menu, their own capabilities (granted dynamically, no role changes), REST routes and data with schema versions. New **Features** tab on the OptiKit screen (on/off switch and "Open" link). Developer contract: docs/FEATURE_API.md.
- First Feature **Payment Gateways** (R90–R92, ADR-0041, ADR-0042, ADR-0043; docs/PAYMENTS.md): page OptiKit → Payment Gateways with a **Gateways** tab (turn on and configure Zarinpal, Zibal, Bank Mellat (Behpardakht), Saman (SEP), Pasargad (PEP); test mode for Zarinpal and Zibal; secrets masked) and a **Transactions** tab (filters, pages, details and log, "Check again with the gateway").
- Generic payment layer (`optikit_payments()`, consumer API, tables `optikit_payments` and `optikit_payment_logs`, public callback route `optikit/v1/payments/callback/…`, actions `optikit_payment_paid`/`optikit_payment_failed`, filter `optikit_payment_gateways`): state token per payment, verification once (double callbacks and replays are answered from the record), stored values verified server to server (callback values never trusted), amount and bank-receipt checks, 20 s timeouts with TLS verification.
- WooCommerce payment methods `optikit_<gateway>` for the classic and block checkout (HPOS-safe, order notes, IRR/IRT/IRHR/IRHT stores).

## [1.11.0] - 2026-12-28

### Changed
- Refund Bank Details 2.0.0 (R89, ADR-0039, supersedes ADR-0037 for storage, editing and retention): registered customers' bank details live on their account only (user meta `_optikit_refund_holder|sheba|card`, My Account section "Refund bank details" with masked summary, change and remove; full values and editing on the user profile only for `manage_woocommerce`); guests' details stay on their order; a guest who creates an account at checkout gets them on the new account. Logged-in checkout shows a masked summary with a "change" option. New setting `checkout` (Required, Optional, Hidden).
- Order screen box: the customer's current account details or the guest order's details (masked and read-only for users without `manage_woocommerce`), copy buttons, guest details editable.
- 1.10.0 order copies of registered customers move to the account (batched migration, newest order wins when the account has none); guest orders keep theirs.

### Added
- Refund transfer records on the order (`_optikit_refund_transfers`, HPOS and legacy storage): amount, transfer date (Jalali day/month/year entry and Jalali display with Persian digits when the locale is Persian, stored Gregorian), destination snapshot, bank reference number and note. Recorded from WooCommerce's refund panel (checkbox ticked by default when bank details exist) or with "Record bank refund" for a transfer without a WooCommerce refund; deletable; each change adds a private order note. A destination typed under "Another account…" must be a valid Sheba or card number. Customers see one masked line per transfer on the order page, thank-you page and in e-mails (setting `records`).
- Privacy exporter/eraser cover account details, guest order details and transfer records (records are kept as accounting records with masked numbers and no holder).

### Removed
- Automatic erasure (settings `erase`, `erase_days`, `account_edit` and the daily cron `optikit_refund_bank_details_erase`): bank details stay until the customer or an admin removes them, a privacy erasure request is processed or the user is deleted.

### Fixed
- Amounts of transfer records read correctly in right-to-left languages (number first, then the currency).
- The My Account page of the module no longer returns 404 when the module becomes visible through a language change or "Show modules for all languages" (rewrite rules rebuilt when they lack the endpoint).

## [1.10.0] - 2026-12-27

### Added
- Free module Refund Bank Details (category WooCommerce, Persian sites; R87, ADR-0037): account holder and Sheba (on by default) and card number (off by default) for refunds, each required/optional/off, custom labels; classic checkout (billing fields) and block checkout (Additional Checkout Fields API, WooCommerce's copies removed at placement); Persian/Arabic digits normalized, Sheba mod-97 and card Luhn checks; order meta `_optikit_refund_holder|sheba|card` through the WooCommerce CRUD (HPOS and legacy); masked (last 4) on the thank-you page, My Account and in e-mails (or hidden in e-mails), full and editable on the admin order screen for `manage_woocommerce`; optional My Account editing; privacy exporter/eraser, `woocommerce_privacy_remove_order_personal_data`, suggested privacy-policy text; automatic erasure when refunded or N days (default 90) after Completed/Refunded/Cancelled by a batched daily cron.
- Module requirement `requires.plugins` (ADR-0036): a module whose plugin is not active is hidden like an inactive-language module (409 `optikit_plugin_inactive`, import report `plugin`); an older version is an unmet requirement ("Needs WooCommerce 8.9 or newer"). Filter `optikit_plugin_version`.
- `Optikit\I18n\Iran_Bank`: Sheba/card normalizing, validation, formatting and masking.
- Persian (fa_IR) translation of every string in `languages/` (R88, ADR-0038), used when no WordPress.org language pack is installed; `tools/release.sh` keeps it merged with the POT.
- WooCommerce HPOS and Cart/Checkout blocks compatibility declared.
- Tests: `tests/IranBankTest.php`, required-plugin case in `tests/ModuleApiTest.php`.

### Changed
- Development: `php-stubs/woocommerce-stubs` for PHPStan; `manage_woocommerce` known to PHPCS.

## [1.9.0] - 2026-12-27

### Added
- Font library (R86, ADR-0034, supersedes ADR-0026): fonts are installed on demand into `wp-content/uploads/optikit-fonts/<slug>/` from the release `fonts-1` of DediData/OptiKit, every file checked against its pinned size and SHA-256 (WOFF2 signature too) with the WordPress HTTP API, through WP_Filesystem, staged and swapped atomically; licence saved as `OFL.txt`. Installing happens when a font module is saved or turned on with a missing font (filter `optikit_module_saved_notices`, result shown on the screen), from the new Fonts tab (Install/Repair/Delete, fonts in use cannot be deleted, preview, size, used by), via WP-CLI `wp optikit font list|install|delete`, or via WP-Cron after imports/updates (`optikit_fonts_install_missing`). REST `optikit/v1/fonts`. Filters `optikit_fonts_location`, `optikit_font_download_url`. Admin notice on the Dashboard/Plugins screens while a selected font is missing.
- Eight Arabic-script fonts (R84): Estedad, Sahel, Samim, Shabnam, Mikhak, IBM Plex Sans Arabic, Markazi Text, Parastoo (all OFL; licences and sources in docs/FONTS.md; Yekan and non-free fonts not added).
- Arabic-Script Fonts setting "Reset letter-spacing for Persian/Arabic text" (default on): `letter-spacing: normal` for elements in Arabic-script languages (`:lang()`), and the whole editor canvas on Arabic-script sites, in the module's areas (R85, ADR-0035).
- `tools/build-font-catalogue.php` builds the catalogue, the bundled font and the release assets from pinned Fontsource packages and official release zips (`tools/font-sources.sha256`); `tests/FontInstallerTest.php`.

### Changed
- Only Vazirmatn is bundled; the zip is about 1.3 MB smaller. A selected font that is missing uses Vazirmatn (Arabic script) or the system fonts until it is installed; the 1.9.0 update schedules the download of fonts selected before (settings unchanged).
- Font choice lists come from the catalogue and show the download size of fonts that are not installed.
- `POST optikit/v1/modules/{id}` answers with `notices`; the Modules and Settings tabs show them.
- Uninstall also removes the fonts folder, its cron event and options (unless data is kept).

## [1.8.0] - 2026-12-27

### Added
- Free module Wide Editor (category Editor): content width of the block editor canvas (custom px/%/rem, full width or theme default) for posts, pages and custom post types, and optionally of the classic editor; editor styles only, the front end and the Site Editor are not changed; wide blocks stay at least the theme's wide width (R81, ADR-0032).
- `Optikit\Core\Css::length()`: strict validation of CSS lengths typed by site owners.

### Documentation
- Feature layer for components bigger than a module (own screens, capabilities, REST routes, data, migrations; owner rule of 2026-12-27): ADR-0033, AGENTS.md, ARCHITECTURE.md, MODULE_API.md. Design only; nothing implemented yet (R82).
- WooCommerce modules (R80) are on hold until the owner has reviewed a study of his own store plugins.

## [1.7.0] - 2026-12-26

### Added
- Persian Date (Jalali) shortcode `[optikit_jalali_date]` is now a free module, built on the core Jalali engine; the id `persian-date` and its settings are kept, so OptiKit Pro users keep their settings; an older OptiKit Pro that still registers it is ignored silently (`Registry::FORMER_PRO_MODULES`) (R74, ADR-0029).
- Free modules (language fa): Dual Dates (R75), Jalali Archive Addresses `/1405/10/` (R76, ADR-0030), Jalali Calendar Widget block and widget (R77, ADR-0030), Persian Digits in Formatted Numbers (R78, ADR-0031), Persian Half-Space (ZWNJ) Fixer (R79, ADR-0031).
- `Optikit\I18n\Jalali_Urls`, `Optikit\I18n\Jalali_Listing`; filters `optikit_jalali_display_date` and `optikit_jalali_archive_url`.

### Changed
- Jalali Archives links go through `Jalali_Urls` (pretty addresses when Jalali Archive Addresses is on); its `?optikit_jmonth=` listing code moved to `Jalali_Listing` (shared with the calendar).
- Pro catalogue: the six moved modules no longer show as locked cards.

## [1.6.1] - 2026-12-26

### Changed
- The OptiKit screen uses the full width of the admin area (no 1280px limit): card grids add columns on wide screens and become one column on phones; only running text keeps a readable line length (R72).
- Category order by importance and usage: Performance, Security, Cleanup, Editor, Fonts & Appearance, WooCommerce, Developer, Utilities, and Language & Localization last, on the Modules, Settings and Pro tabs; categories added by add-ons come before Language & Localization (R73, ADR-0028).

## [1.6.0] - 2026-12-27

### Added
- Font manager (R70, R71; ADR-0026, ADR-0027; `docs/FONTS.md`): twelve OFL fonts bundled in `assets/fonts/` with their `OFL.txt` (from pinned Fontsource packages via `tools/build-font-catalogue.php`), `Optikit\Fonts\Catalogue` (faces, weights, `unicode-range`, SHA-256), `Files`, `Manager` (per-area font stacks with `unicode-range`; admin screens without touching icon fonts or code, block editor canvas, classic editor, optional front end and block-theme font families), `Font_Module` base class.
- Free modules Fonts (Latin, Greek, Cyrillic), Arabic-Script Fonts (Arabic-script languages) and Hebrew Fonts (he, yi), category Fonts & Appearance.
- readme.txt: font list and licenses.
- Pseudo-languages `arab` (Arabic-script languages) and `hebr` (Hebrew script) for module `languages` (`Languages::GROUPS`).

## [1.5.0] - 2026-12-27

### Added
- Jalali engine `Optikit\I18n\Jalali` (exact algorithm, timezone-correct), `Optikit\I18n\Digits` (digits, letters, HTML text-node walker), `Optikit\I18n\Display` (shared display-hook whitelist), `Optikit\I18n\Jalali_Months`; global functions `optikit_jalali_date()`, `optikit_gregorian_to_jalali()`, `optikit_jalali_to_gregorian()`, `optikit_jalali_to_datetime()`, `optikit_jalali_is_leap()`, `optikit_jalali_month_days()`, `optikit_digits_to_persian()`, `optikit_digits_to_latin()`; filters `optikit_jalali_month_names`, `optikit_jalali_machine_formats`, `optikit_display_conversions`; `docs/DEVELOPER_API.md` (R59, ADR-0023).
- Module metadata `docs_url` ("Documentation" link on cards) and the pseudo-language `rtl` (R59, R68).
- Free Persian modules (language fa, display layer only, ADR-0024): Jalali Dates (R61; including the WordPress 6.9+ Post Date block), Jalali Month Filters (R62; post/page lists, media list and grid), Jalali Archives (R63; block and widget, `?optikit_jmonth=` listings with `noindex`), Persian Digits (R64), Latin Digits in Forms (R65), Persian Letters (R66; display and search), Jalali Date Picker (R67, ADR-0025; block editor, classic publish box, Quick Edit).
- Free editor module Left-to-Right Text Tab for RTL admin languages (R68).
- Pro catalogue cards (metadata only, R69): dual dates, Jalali archive addresses, Jalali calendar widget, regional month names (Dari, Kurdish, Pashto), Iran official holidays, Persian digits in formatted numbers, ZWNJ fixer, normalize existing content, WooCommerce Persian prices and e-mails, WooCommerce Jalali date pickers, Iran mobile/postcode validation, Iran provinces and cities, EDD Toman, Rank Math Toman schema fix, Jalali date fields for ACF/Elementor Forms/JetEngine/Dokan.

### Changed
- `tools/build-assets.sh` also builds `modules/*/assets`.

## [1.4.0] - 2026-12-26

### Added
- Language-scoped modules (R51, ADR-0021): metadata `languages`; a language module is shown, can be turned on and boots only when its language is the site language (or, on admin screens and admin AJAX, the user's admin language); "Show modules for all languages" option on the Tools tab (`general.all_languages`, REST `settings/general`, `wp optikit settings general`, export/import); language badges; 409 `optikit_language_inactive`; `wp optikit module list --all`; import report `language`.
- Modules and Settings tabs grouped by category and sub-group with counts, a sticky category bar of real links and search (R58, ADR-0022); metadata `subgroup`; categories Performance, Security, Cleanup, Editor, Language & Localization, Fonts & Appearance, Developer, WooCommerce, Utilities (filters `optikit_categories`, `optikit_subgroups`); `modules/manifest.php` records category, sub-group and languages.
- Free modules: Disable Embeds (R52), Remove jQuery Migrate (R53), Heartbeat Control (R54), Hide WordPress Version (R55), Clean Head (R56), Disable Self Pingbacks (R57).

### Changed
- Category "Persian & localization" is now "Language & Localization"; Clean Head and Disable Self Pingbacks are in the new Cleanup category (R58).
- Tab data: `categories[].groups[]` replaces `categories[].modules[]`; the Settings tab sends `categories` instead of `modules` (only OptiKit's scripts read them).
- `POST settings/general` accepts `keep_data` and/or `all_languages` (400 `optikit_nothing_to_save` when neither).
- `tools/build-manifest.php` refuses a module without `category`.

## [1.3.0] - 2026-12-26

### Added
- Module API v2, settings (R44, ADR-0018): field types `textarea`, `select`, `multiselect`, `list` (repeater of simple fields), `color`, `url`, `email`; `section`, `show_if` and `validate` on every field; `help`, `placeholders` and `sections` labels. Validation errors are shown under the field and nothing is saved while a visible field is invalid (REST 400 `optikit_invalid_settings`; WP-CLI `module set` refuses; import reports `invalid`).
- Module metadata `requires` (modules, PHP extensions, minimum WordPress/PHP) and `conflicts` (modules, plugins): clear messages on the Modules tab, the switch is disabled, enabling is refused everywhere (409 `optikit_requirements`); a module another enabled module needs cannot be turned off first (409 `optikit_required_by`); an enabled module with unmet requirements does not boot (R45, ADR-0019).
- `Module::enqueue_style()` / `enqueue_script()`: per-module assets (`.min` unless `SCRIPT_DEBUG`) only on the requested screens (front end, admin, login) and optional condition (R46, ADR-0019).
- Add-on modules may declare `tier` and `addon`; cards show "From <add-on>" (R47, ADR-0019).
- Request contexts `ajax`, `cli` and `login` (`Plugin::request_context()`) (R48, ADR-0020).
- Generated `modules/manifest.php` (`php tools/build-manifest.php`, checked by `tools/release.sh`) with a directory scan as fallback (R49, ADR-0020).
- `docs/MODULE_API.md`: the module contract for AI agents and humans; PHPUnit tests for the new rules (R50).

### Changed
- A module registered through `optikit_register_modules` is Pro only when it says so (`tier`) or its id is in the Pro catalogue; before, every hook module was Pro (R47).
- `Registry::CORE_MODULES` is deprecated (use `Registry::core_ids()`); `Plugin::current_context()` keeps its 1.2 values; modules that do not use the new contexts boot exactly as before (R48, R49).

## [1.2.0] - 2026-12-26

### Added
- `tools/release.sh X.Y.Z [--publish]`: version bump everywhere, checks, tests, assets no-diff, POT, zip, Plugin Check, optional GitHub release; no WordPress.org deploy (R36, ADR-0017).
- Data version `optikit_db_version` and ordered migration steps on admin requests, WP-CLI and activation; module metadata `version` with `Module::migrate( $from )` and stored module versions `optikit_module_versions` (R37, ADR-0012).
- Fail-safe v2: PHP fatal errors are attributed to the module whose directory contains the file; faults store file:line and a count; a module is turned off after 2 errors within 10 minutes (filters `optikit_failsafe_threshold`, `optikit_failsafe_window`; metadata `'failsafe' => 'immediate'`); `on_disable()` runs when an exception turns a module off; `OPTIKIT_SAFE_MODE` and `OPTIKIT_DEBUG` (R38, ADR-0013).
- WP-CLI: `wp optikit module list|enable|disable|get|set`, `wp optikit faults [--clear]`, `wp optikit settings export|import` (R39, ADR-0016).
- Tools tab: settings export/import (JSON, validated, dry run) and the keep-data switch; REST `GET settings/export`, `POST settings/import`, `POST settings/general` (R40, R42, ADR-0014).
- Site Health: "OptiKit modules" and "XML-RPC is blocked" tests, debug-information section (R41, ADR-0015).
- `Module::on_uninstall()`; uninstall keeps data when `general.keep_data` is on, otherwise runs free modules' `on_uninstall()` and deletes all OptiKit options (R42, ADR-0014).
- Minimal PHPUnit suite (`composer test`, not shipped) and `tools/smoke.sh` (R43, ADR-0017).

### Changed
- The legacy 1.0.x upgrade is migration step 1.1.0 (runs on `admin_init` instead of `plugins_loaded`).
- Fault notices show only modules that were turned off, with file:line.

## [1.1.2] - 2026-12-26

### Fixed
- Settings writes no longer lose concurrent changes: one delta write path with a fresh read under a short lock (R27, ADR-0008). The Settings service is no longer stale after the 1.0.x upgrade on the first admin request.
- Tab script URLs carry `?ver=` (also when loaded lazily); add-on tabs may pass `version` (R28, ADR-0009).
- REST requests are detected by the URL path prefix only (R30, ADR-0010).
- A failing tab data callback returns `WP_Error` `optikit_tab_failed` (500) and the screen shows an error with Retry (R31, ADR-0009).
- Add-on modules in symlinked plugin folders are accepted (R32, ADR-0010).
- Tab scripts that do not register within 15 s or fail to load can be retried (a new `<script>` is injected); Refresh no longer piles up document listeners (`ctx.on()`) (R34).
- Disable Emojis also removes the embed emoji styles (`enqueue_embed_scripts`) (R34).
- readme.txt: discloses that 1.1.0 removed the 1.0.3 Meta Booster (automatic meta description) as well as Bootstrap/Font Awesome; 1.0.1–1.0.3 changelog entry; empty Screenshots section removed (R33).

### Changed
- `el()` builds only allowlisted tags, refuses `on*`/`style`/`srcdoc`/`srcset`, checks every URL attribute and forces `rel="noopener noreferrer"` with `target` (R29, ADR-0009).
- Disable XML-RPC "all" mode answers 403 to `xmlrpc.php` right after `plugins_loaded` (R34, ADR-0011).
- On an HTTPS admin screen, add-on tab scripts must be https (R28).

### Added
- Filter `optikit_capability` (default `manage_options`) used by the menu, REST routes, Plugins-screen link and notices (R34, ADR-0010).
- `Settings::forget_module()` (for add-on uninstall routines) and `Settings::reload()`; settings of unknown modules are kept (R34, ADR-0008).
- REST `POST optikit/v1/modules/{id}` answers 503 `optikit_busy` when the settings lock cannot be taken.

### Project
- GitHub Actions disabled in the repository settings (R35).

## [1.1.1] - 2026-12-25

### Changed
- Tested up to WordPress 7.2 (was 6.9) in `readme.txt` (R26).

## [1.1.0] - 2026-12-25

### Added
- Modular architecture: tools are modules switched on or off on the new top-level **OptiKit** screen; modules that are off load no code (ADR-0001).
- Module API for add-ons: `optikit_register_modules`, `optikit_loaded`, `optikit_module_failed`, `optikit_categories`, `optikit_pro_url`, `optikit_module_dirs`.
- REST endpoints `optikit/v1/modules/{id}` and `optikit/v1/notices/{notice}/dismiss` (administrators only, nonce-protected).
- Disable Emojis module (performance).
- Disable XML-RPC module (security): whole API or pingbacks only.
- Locked cards for OptiKit Pro modules (metadata only, ADR-0002), starting with Persian Date (Jalali).
- Fail-safe: a module that errors while loading is turned off and reported in a dismissible notice.
- Single autoloaded option `optikit_settings` with schema validation (ADR-0003); uninstall cleanup.
- Developer tooling: Composer, PHPCS (WPCS + PHPCompatibilityWP), PHPStan level 8, `.distignore`, translation template.
- Documentation system for agents (AGENTS.md, docs/, ADRs; ADR-0005).
- Tabbed OptiKit screen (ADR-0007): Modules (search, cards by category), Settings (one form per module), Pro (add-on status and Pro modules table) and About & Help. Every tab is a real link (`admin.php?page=optikit&tab=<id>`) with deep links and Back/Forward; each tab's script and data load once on first open; switching tabs keeps unsaved input; per-tab Refresh.
- REST endpoint `GET optikit/v1/admin/tabs/{tab}` (structured tab data, administrators only) and filter `optikit_admin_tabs` for add-on tabs.
- Version badge (OptiKit, and OptiKit Pro when active) in the corner of the screen.
- Settings schema `format` (`email`, `url`) for string fields: sanitized with `sanitize_email` / `esc_url_raw` and rendered `dir="ltr"`; all Latin inputs are left-to-right, also in RTL.
- Minified CSS/JS with source maps (`tools/build-assets.sh`, esbuild); sources kept and loaded with `SCRIPT_DEBUG` (ADR-0006).
- Local release tooling: `tools/build-zip.sh` builds `optikit-<version>.zip` honouring `.distignore` (ADR-0006).

### Changed
- Admin UI redesigned: modern cards, switches, pill tabs, centered table headers, admin colour-scheme aware, one RTL-ready stylesheet (logical properties) instead of `admin.css` + `admin-rtl.css`.
- All admin DOM is built with `createElement`/`textContent`/validated `setAttribute`; no HTML strings in JavaScript (ADR-0007).
- Development process: no GitHub Actions; local checks only; every change is a branch + PR squash-merged immediately and released (ADR-0006).

### Removed
- The GitHub Actions CI workflow added during 1.1.0 development (ADR-0006).
- Bundled Bootstrap and Font Awesome loaders and their settings page; Meta Booster placeholder (ADR-0004). The 1.0.x option `optikit` is deleted on update.
- Runtime `get_plugins()` call, Singleton base class and reflection-based autoloader.

## [1.0.3]
- Last release of the 1.0.x skeleton.
