# Features

Module catalogue and features that must keep working. Keep this file in sync with `docs/FEATURES.md` in `DediData/OptiKit-Pro`.

## Module catalogue

| Id | Name | Category | Tier | Contexts | Settings | Status | Since |
|---|---|---|---|---|---|---|---|
| `disable-emojis` | Disable Emojis | performance | free | all | `remove_dns_prefetch` (bool, default on) | Done | 1.1.0 |
| `disable-embeds` | Disable Embeds | performance | free | all | `external` (bool, default on: keep embedding other sites), `rest_endpoint` (bool, default off) | Done | 1.4.0 |
| `heartbeat-control` | Heartbeat Control | performance | free | frontend, admin (+ajax) | per area `frontend`/`admin` (`default`\|`disable`\|`custom`), `editor` (`default`\|`custom`), `*_interval` (15–300 s; editor 15–120 s) | Done | 1.4.0 |
| `remove-jquery-migrate` | Remove jQuery Migrate | performance | free | frontend, admin | `admin` (bool, default off) | Done | 1.4.0 |
| `disable-xmlrpc` | Disable XML-RPC | security | free | all | `mode` (enum `all` \| `pingbacks`, default `all`) | Done | 1.1.0 |
| `hide-wp-version` | Hide WordPress Version | security | free | frontend, login | `asset_versions` (bool, default on) | Done | 1.4.0 |
| `clean-head` | Clean Head | cleanup | free | frontend | `rest_link` (bool, default off) | Done | 1.4.0 |
| `disable-self-pingbacks` | Disable Self Pingbacks | cleanup | free | all | — | Done | 1.4.0 |
| `jalali-dates` | Jalali Dates | localization › fa › dates | free | frontend, admin | `digits` (persian\|latin), `admin` (bool, on), `archive_titles` (bool, on), `admin_bar` (bool, on) | Done | 1.5.0 |
| `jalali-admin-filters` | Jalali Month Filters | localization › fa › dates | free | admin | — | Done | 1.5.0 |
| `jalali-archives` | Jalali Archives | localization › fa › dates | free | frontend, admin, rest (block preview) | — (block attributes / widget options) | Done | 1.5.0 |
| `jalali-date-picker` | Jalali Date Picker | localization › fa › dates | free | admin | `editors` (block, classic, quick_edit), `digits` (persian\|latin) | Done | 1.5.0 |
| `persian-digits` | Persian Digits | localization › fa › digits | free | frontend | `areas` (content, titles, excerpts, comments, terms, comment_counts, document_title), `separators` (bool, off) | Done | 1.5.0 |
| `persian-digit-input` | Latin Digits in Forms | localization › fa › forms | free | all | `forms` (login, search, woocommerce) | Done | 1.5.0 |
| `persian-letters` | Persian Letters | localization › fa › letters | free | frontend, admin | `display` (bool, on), `search` (bool, on) | Done | 1.5.0 |
| `rtl-editor-text` | Left-to-Right Text Tab | editor (languages `rtl`) | free | admin | — | Done | 1.5.0 |
| `wide-editor` | Wide Editor | editor | free | admin | `block_mode` (custom\|full\|theme, default custom), `block_width` (1200px), `classic_mode` (theme\|custom\|full, default theme), `classic_width` (1200px); widths px 320–3840, % 30–100, rem 20–240 | Done | 1.8.0 |
| `refund-bank-details` | Refund Bank Details | woocommerce › store (languages fa; requires WooCommerce ≥ 8.9, hidden without it) | free | all | `holder`, `sheba` (required\|optional\|off, default required), `card` (default off), `label_holder`/`label_sheba`/`label_card` (''), `checkout` (required\|optional\|hidden, default required), `emails` (masked\|hidden), `records` (customer sees masked transfer lines, default on) | Done | 1.10.0, 2.0.0 in 1.11.0 |
| `invoices` | Invoices | woocommerce › store (no language scope; requires WooCommerce ≥ 8.9, hidden without it) | free | all | Seller: `seller_name`, `seller_address`, `seller_phone`, `seller_email`, `seller_tax_id`, `seller_registration`, `seller_national_id` (fa), `logo`, `stamp`; Numbering: `prefix` (`INV-`), `start_number` (1), `yearly_reset` (fa, Jalali year, off); Document: `show_sku` (on), `paper` (a4\|a5\|letter), `footer_note`, `moadian_note` (fa, on); Paper invoice: `paper_invoice` (off); Buyer: `buyer_fields` (fa, off), `buyer_company_required` (fa, off), `buyer_paper_only` (fa, off), `buyer_paper_required` (fa, off) | Done | 1.17.0 (1.1.0 in 1.19.0) |
| `price-label` | Price Label | woocommerce › store (requires WooCommerce ≥ 8.9) | free | frontend, ajax, rest | `text` ('' = translated "Price:"), `where` (both\|single\|lists, default both) | Done | 1.19.0 |
| `show-empty-categories` | Show Empty Categories | woocommerce › store (requires WooCommerce ≥ 8.9) | free | frontend, ajax | — | Done | 1.19.0 |
| `cart-quantity-limits` | Cart Quantity Limits | woocommerce › store (requires WooCommerce ≥ 8.9) | free | all | `max_quantity` (12, 1–9999), `count_by` (product\|variation, default product), `per_product` (on: product field `_optikit_max_quantity`, empty = store-wide, 0 = no limit) | Done | 1.19.0 |
| `persian-date` | Persian Date (Jalali) Shortcode | localization › fa › dates | free (Pro until 1.6.x; same id and settings, ADR-0029) | all | `digits` (persian\|latin), `pattern` (ICU, default `d MMMM y`) | Done | 1.7.0 |
| `jalali-dual-date` | Dual Dates (Jalali + Gregorian) | localization › fa › dates (requires jalali-dates) | free | frontend, admin | `order`, `style`, `gregorian_format` (`j F Y`), `month_names` (persian\|english), `kinds` (date, modified, comment), `admin` (off) | Done | 1.7.0 |
| `jalali-url-archives` | Jalali Archive Addresses | localization › fa › dates | free | all | `prefix` (''), `digits`, `redirect_listing` (on) | Done | 1.7.0 |
| `jalali-calendar-widget` | Jalali Calendar Widget | localization › fa › dates | free | frontend, admin, rest (block preview) | `digits` | Done | 1.7.0 |
| `persian-number-format` | Persian Digits in Formatted Numbers | localization › fa › digits | free | frontend (admin opt-in) | `separators` (on), `admin` (off) | Done | 1.7.0 |
| `persian-zwnj-fixer` | Persian Half-Space (ZWNJ) Fixer | localization › fa › letters | free | frontend | `areas` (content, titles, excerpts; also comments, terms), `rules` (prefixes, plurals, endings, cleanup; also comparatives, off by default since 1.14.1, ADR-0051) | Done | 1.7.0 |
| Pro catalogue (metadata only, `pro-modules.php`): `jalali-regional-months` (prs, fa_AF, ckb, ps), `iran-holidays-calendar`, `edd-toman`, `jalali-form-fields` | — | localization / woocommerce | pro | (add-on) | (add-on) | Catalogue entries (R69, R106), all `status: planned`: compact "Coming soon" badge, no upgrade offer, listed also with OptiKit Pro active (ADR-0048, ADR-0050) | 1.5.0 / 1.13.3 |
| Planned free modules (metadata only, `planned-modules.php`): `persian-normalize-tool`, `woocommerce-persian-prices`, `woocommerce-jalali-pickers`, `iran-checkout-validation`, `iran-provinces-cities`, `rank-math-irt` (all `languages: fa`) | — | localization / woocommerce | free | — | — | Planned (free), R106: "Coming soon" cards, cannot be turned on (ADR-0050) | 1.13.3 |
| `fonts` | Fonts | appearance › fonts | free | admin, frontend | `font` (inter, noto-sans, open-sans, source-sans-3; downloaded on demand), `admin` (on), `editor` (on), `frontend` (off) | Done | 1.6.0 (on demand 1.9.0) |
| `fonts-arabic` | Arabic-Script Fonts | appearance › fonts (languages: Arabic-script) | free | admin, frontend | `font` (vazirmatn (bundled), estedad, sahel, samim, shabnam, mikhak, ibm-plex-sans-arabic, noto-sans-arabic, noto-kufi-arabic, noto-naskh-arabic, markazi-text, parastoo), areas as above, `letter_spacing` (on) | Done | 1.6.0 (12 fonts, letter-spacing 1.9.0) |
| `fonts-hebrew` | Hebrew Fonts | appearance › fonts (languages he, yi) | free | admin, frontend | `font` (heebo, rubik, assistant, noto-sans-hebrew; downloaded on demand), areas as above | Done | 1.6.0 (on demand 1.9.0) |

### Fonts (1.6.0, font library 1.9.0; ADR-0034, ADR-0027, ADR-0035; docs/FONTS.md)

Per-script font modules; each applies its font to the admin screens, the block/classic editor content and, optionally, the front end. 20 OFL fonts (12 for the Arabic script); only Vazirmatn is bundled, the others are downloaded on demand from the OptiKit font release (SHA-256 checked) into `uploads/optikit-fonts` and served from the site. The Fonts tab lists them with state, size and use, installs, repairs and deletes them (fonts in use cannot be deleted). Arabic-Script Fonts resets letter-spacing of Arabic-script text (by language). Icon fonts (Dashicons …) and code areas are never changed. Script modules are language modules (ADR-0021).

Must keep working: a selected font that is missing falls back to Vazirmatn (Arabic script) or the system fonts; saving a font module with a font that is not installed installs it in the same request; uninstall removes the fonts folder unless data is kept.

### Persian toolkit (1.5.0; ADR-0023…0025; developer API: DEVELOPER_API.md)

All Persian modules are language modules (`fa`; the LTR text tab: `rtl`) and are hidden on sites where the language is not active (ADR-0021). They convert only in the display layer (ADR-0024): saved data, REST, feeds, sitemaps, machine date formats, `datetime` attributes, HTML attributes and URLs never change.

- **jalali-dates**: Jalali display of post/modified/comment dates through `get_the_date`-family filters and the Post Date block (WordPress 6.9+ renders it with `wp_date()`; only the text inside `<time>` changes); date-archive titles show the Gregorian period with its Jalali range; today's Jalali date in the admin bar.
- **jalali-admin-filters**: the "All dates" dropdown of post/page and media lists (list and grid) shows Jalali months; filtering uses exact Jalali-month boundaries in the site timezone (`optikit_jmonth=YYYYMM`).
- **jalali-archives**: block `optikit/jalali-archives` and a classic widget listing Jalali months with counts (one grouped, cached query), linking to `/?optikit_jmonth=YYYYMM` listings marked `noindex`, or to `/1405/10/` when Jalali Archive Addresses is on (`Jalali_Urls`, ADR-0030).
- **persian-date** (1.7.0, moved from Pro, ADR-0029): shortcode `[optikit_jalali_date date="now|post|modified|YYYY-MM-DD[ HH:MM]" pattern="ICU" digits="persian|latin"]` → `<time class="optikit-jalali-date" datetime="ISO 8601">`; invalid dates print nothing.
- **jalali-dual-date** (1.7.0): adds the Gregorian date to Jalali Dates' output through `optikit_jalali_display_date`; time-only formats are left alone.
- **jalali-url-archives** (1.7.0, ADR-0030): `/1405/`, `/1405/10/`, `/1405/10/04/` (+ `/page/N/`, optional prefix) as real date archives (`date_query` on local `post_date`, exact leap years), impossible dates 404, one canonical address per page (301 for `/1405/9/` and query-argument forms), Yoast/Rank Math canonicals replaced, old `?optikit_jmonth=` links 301-redirected, rules rebuilt on enable/disable/prefix change.
- **jalali-calendar-widget** (1.7.0, ADR-0030): block `optikit/jalali-calendar` and widget `optikit_jalali_calendar`; Saturday-first month table, linked days with posts, previous/next months with posts; one cached grouped query per month.
- **persian-number-format** (1.7.0, ADR-0031): Persian digits (and ٬ ٫) in `number_format_i18n()` on front-end page views only. **Risk:** a plugin that prints such a number into an attribute or form value on a front-end page, or parses it back, sees Persian digits; admin screens are an opt-in for the same reason.
- **persian-zwnj-fixer** (1.7.0, ADR-0031): display-only half-space fixes in text nodes (می/نمی, ها/های, تر/ترین, ام/ای/اند after ه, cleanup); stored content never changes.
- **jalali-date-picker**: Jalali fields for the publish date in the block editor (Summary panel slot), the classic publish box and Quick Edit; they write core's own Gregorian fields, invalid Jalali dates are refused (ADR-0025).
- **persian-digits**: Persian digits in text nodes of the chosen areas; optional ٫/٬ separators.
- **persian-digit-input**: Persian/Arabic digits typed in login user names, searches and WooCommerce checkout phone/postcode become Latin before validation.
- **persian-letters**: Arabic ي/ك shown as ی/ک (display) and searches match both forms.
- **rtl-editor-text**: the classic editor's Text tab is left-to-right on RTL admin screens.
- **refund-bank-details** (1.10.0, ADR-0036, ADR-0037): bank details for refunds on the classic checkout (billing fields `optikit_refund_*`) and the block checkout (Additional Checkout Fields `optikit/refund-*`, location order); Persian/Arabic digits, spaces and dashes accepted; Sheba mod-97, card Luhn, holder letters; order meta `_optikit_refund_{holder,sheba,card}` (HPOS and legacy); masked (last 4) on the thank-you page, My Account and in e-mails (or hidden), full and editable on the admin order screen for `manage_woocommerce`; optional My Account editing (nonce, owner check, order note); privacy exporter/eraser, anonymisation hook, erase on refund or N days after Completed/Refunded/Cancelled (daily cron, 10×50 orders per run). Must keep working: no WooCommerce copy of the values left on placed orders or in the session; no full number in e-mails.
- **refund-bank-details 2.0.0** (1.11.0, ADR-0039, supersedes ADR-0037 storage/retention): registered customers' details on the account only (user meta; My Account › Refund bank details: masked summary, change, remove; checkout shows a masked summary with a change option; user profile section only for `manage_woocommerce`); guests' details on the order; account created at checkout → details on the new account, nothing on the order; setting `checkout` Hidden = no fields at checkout. Order screen box: current details (full + copy for managers, masked read-only for others), guest details editable, transfer records (amount with the currency after the number in RTL, Jalali date with Persian digits in Persian, destination, reference, note, recorded by, delete). WooCommerce refund panel: "Record the bank transfer of this refund" ticked by default when details exist. "Another account…" destination must be a valid Sheba or card (checked in the browser, in the refund panel before WooCommerce refunds, and on the server). Customer order page, thank-you page and e-mails: masked line per transfer. No automatic erasure; privacy exporter/eraser for account, guest orders and records (records kept, numbers masked, holder removed). Must keep working: no full number for users without `manage_woocommerce`, in e-mails or on customer pages; no bank details copied to orders of registered customers; HPOS and legacy storage.
- **invoices** (1.17.0, ADR-0057): printable invoice page `/?optikit-invoice=<id>` (several ids for shop managers) printed or saved as PDF by the browser (`@page` A4/A5/Letter); layout by site language (filter `optikit_invoice_layout`): Persian → Iran layout (RTL, Jalali dates, Persian digits and separators, `٪`, amount in words, Iranian seller/buyer identifiers, seller/buyer signature boxes with the stamp image, optional "not a Moadian e-invoice" line), otherwise Standard (Gregorian, Latin digits, address in the country's format). Codes with Latin letters (invoice number, SKU) keep Latin digits on the Iran layout. Lines: qty × unit price − discount = line total; totals: subtotal, shipping, each fee, tax per rate with its percentage, total, refunds and net total. Numbers (`{prefix}optikit_invoices`, unique `order_id` and `(period, seq)`, atomic `INSERT … SELECT`, retried, table self-healed) assigned at a paid status or on first view of a paid order; invoice date = assignment date; never reused; prefix stored per number. Access: logged-in owner, guest order key (`hash_equals`), `edit_shop_orders` + nonce; `noindex`, no-cache. Buttons: My Account orders list and view order, thank-you page, order screen box, orders list action, bulk print. Optional Iranian buyer fields (Persian sites, billing country IR; classic and block checkout; meta `_billing_optikit_{national_code,national_id,economic_code,registration_number}`; national code/ID checksums in `Optikit\I18n\Iran_Id`; editable with the billing address; privacy exporter/eraser and order anonymisation). The temporary one-time import from the standalone plugin (1.17.0) was removed in 1.18.0 (R132). Off by default; uninstall (data not kept) drops the table, import state and buyer meta. Must keep working: no customer can open another customer's invoice; no number is reused or assigned twice; totals add up to the order total; buyer fields stored by the block checkout read back on the invoice and the order screen.
- **invoices 1.1.0** (1.19.0, ADR-0059): optional paper invoice request (`paper_invoice`): classic checkbox `optikit_paper_invoice` after the billing form, block Additional Checkout Field `optikit/paper-invoice` (order, checkbox); order meta `_optikit_paper_invoice` = `yes` via the CRUD (block `_wc_other/…` copy removed); admin order screen line, order e-mail fields (with national code / company national ID when present); privacy exporter/eraser and anonymisation. On Persian sites `buyer_paper_only` shows the buyer fields only while the box is ticked (classic JS, block `hidden` rule) and hidden fields are neither validated nor stored; `buyer_paper_required` requires the national code (company: national ID) for a paper invoice. Must keep working: nothing stored for hidden fields; block rules accepted by WooCommerce's validator.
- **price-label** (1.19.0, ADR-0059): `<span class="optikit-price-label">` + escaped text before non-empty `get_price_html()`; default text translated ("Price:" / «قیمت:»); product page = queried product and its variations (and `wc-ajax=get_variation`), everything else is a list; not on admin screens; once per price; filter `optikit_price_label_text`.
- **show-empty-categories** (1.19.0): `woocommerce_product_subcategories_hide_empty` returns false.
- **cart-quantity-limits** (1.19.0, ADR-0059): limit per product per order (default 12); variations counted under the parent (default) or separately; product override `_optikit_max_quantity` (empty = store-wide, 0 = no limit; Inventory tab; Persian digits accepted); filter `optikit_cart_quantity_limit`. Enforced by `woocommerce_add_to_cart_validation` (classic, AJAX, order again, Store API), `woocommerce_update_cart_validation` (refused with a notice), `woocommerce_quantity_input_args`, `woocommerce_available_variation`, `woocommerce_store_api_product_quantity_maximum` and the final `woocommerce_check_cart_items` check (cart, classic checkout, Store API checkout). Must keep working: no path (classic, block, Store API) orders more than the limit; stock maximum kept when lower.
- **wide-editor** (1.8.0, ADR-0032): content width of the block editor canvas of posts/pages/CPTs (not the Site Editor) and optionally of the classic editor; editor styles only, the front end is byte-identical; wide blocks are at least the theme's wide width and never narrower than the content.

### disable-emojis

Removes the emoji detection script (front end, admin, embeds), the emoji styles (printed and, on WordPress 6.4+, enqueued, including in embeds), the emoji-to-image filters on feeds, comment feeds and emails, and the TinyMCE `wpemoji` plugin. Option: remove the emoji CDN dns-prefetch hint that older WordPress versions add.

### disable-embeds

Removes the oEmbed discovery links, the `wp-embed` host script, the `/embed/` rewrite rules (rules are dropped on enable/disable/deactivation so WordPress rebuilds them; `?embed=true` answers 404), the self-embed shortcut (`wp_filter_pre_oembed_result`) and the TinyMCE `wpembed` plugin. `external` off: pasted links to other sites stay links (no discovery, no oEmbed fetch). `rest_endpoint` on: the `oembed/1.0` REST route is not registered (the block editor needs it for embed previews).

### heartbeat-control

Per area — front end, admin screens, post editor (`post.php`, `post-new.php`) — leave the Heartbeat as is, turn it off (front end and admin only: the script is deregistered) or set an interval. A custom interval is printed in `heartbeatSettings` and repeated in every Heartbeat answer (`heartbeat_interval`, by the sending screen: `front`, a post type = editor, else admin), because screens change it after load (the editor sets 10 s for post locks). A temporary `fast` request of another plugin is left alone.

### remove-jquery-migrate

Removes `jquery-migrate` from the dependencies of the `jquery` handle on the front end (`jquery-core` stays); option `admin` also in wp-admin.

### hide-wp-version

Removes the generator meta tag and every `the_generator` output (feeds, OPML); `asset_versions` strips `?ver=` from style/script URLs only when it equals the WordPress version (plugin/theme versions stay).

### clean-head

Removes the RSD link, wlwmanifest link, shortlink (tag and HTTP header) and adjacent-posts links; `rest_link` also the REST API discovery link and the `Link` header.

### disable-self-pingbacks

Drops links to this site (any scheme, exact host: `home_url()` followed by end, `/`, `?` or `#`) from the list `pre_ping` passes, so WordPress does not pingback itself.

### disable-xmlrpc

`all`: requests to `xmlrpc.php` get HTTP 403 right after `plugins_loaded` (plain text, ADR-0011); also `xmlrpc_enabled` false, every XML-RPC method removed, RSD link removed. `pingbacks`: only `pingback.ping` and `pingback.extensions.getPingbacks` removed; the rest of the API keeps working. Both modes: `X-Pingback` header removed and `pings_open` false, which closes pingbacks **and trackbacks** on every post.

## Features (own pages; ADR-0033, ADR-0040)

| Feature | Since | Tier | Notes |
|---|---|---|---|
| Payment Forms (`payment-forms`) | 1.14.0 | Free | Online payment forms without WooCommerce: fixed/free/preset amount, payer fields, block + shortcode, receipt, e-mails, token + honeypot + rate limit (docs/PAYMENT_FORMS.md, ADR-0047) |
| Payment Gateways (`payments`) | 1.12.0 | Free | Zarinpal, Zibal, Bank Mellat (live-tested; Mellat verified 2027-01-01), Saman, Pasargad (not live-tested); WooCommerce classic + block checkout; transactions log; consumer API for forms (docs/PAYMENTS.md) |

## Core features that must keep working

- OptiKit menu (top level, `manage_options` or the `optikit_capability` filter) with tabs Modules, Features, Settings, Fonts, Tools, Pro, About & Help; every tab is a real link (`admin.php?page=optikit&tab=<id>`), deep links open that tab, Back/Forward work.
- Each tab's script and data load once, on first open (script URL with `?ver=`); switching tabs keeps data and half-filled forms; Refresh button per tab; a tab whose script or data fails shows an error with Retry.
- Modules tab: cards grouped by category and sub-group (headings with counts), sticky category bar of real anchor links, search that updates counts and hides empty sections (ADR-0022), switch saves instantly, status text announced (`aria-live`), Settings link to the module's form.
- Module settings inline (1.18.0, ADR-0058): a Settings toggle on the card of a module that is on and has settings opens its form below the card; Save per form (same REST route, nonce + capability), Latin inputs `dir="ltr"`; `#optikit-settings-<id>` / `&module=<id>` deep links; old `tab=settings` links redirect to the Modules tab. (The Settings tab existed from 1.1.0 to 1.17.0.)
- Scopes (ADR-0021, ADR-0044): modules and Features tied to a language, country or currency are hidden everywhere (screen, CLI list, menus, boot) unless the site language — or, on admin screens and admin AJAX only, the user's admin language — the WooCommerce store country and the store currency match, or "Show all items" (Tools tab) is on; enabling/configuring a hidden one answers 409; badges on cards. Payment Gateways is scoped by currency only (rial/toman, any store country; ADR-0046) and also needs a consumer (WooCommerce or a registered form plugin); Refund Bank Details by language only.
- Version badge (OptiKit, and Pro when active) in the header corner.
- Catalogue cards: planned free modules (`planned-modules.php`) and planned Pro modules (`pro-modules.php`, `status: planned`) show a compact "Coming soon" badge without an upgrade link and cannot be turned on (ADR-0048, ADR-0050). A Pro module that OptiKit Pro provides shows as a locked card with an upgrade link while the add-on is missing and unlocks when the add-on registers the same id; while OptiKit Pro is active no upgrade teasers are shown (ADR-0049).
- Dismissible Pro notice on the OptiKit screen only, only when a Pro module is available, remembered per user.
- Fail-safe: a module that throws while loading or booting, or causes a PHP fatal error, is turned off after 2 errors within 10 minutes (at once for admin actions / `failsafe: immediate`) and reported in a dismissible notice with file:line; `on_disable()` runs after exceptions; `OPTIKIT_SAFE_MODE` boots no module; `OPTIKIT_DEBUG` logs stack traces.
- Tools tab: settings export (JSON download), import with check (dry run) and validation, keep-data-on-uninstall switch.
- WP-CLI: `wp optikit module list [--all]|enable|disable|get|set`, `wp optikit faults [--clear]`, `wp optikit settings export|import|general`.
- Site Health: "OptiKit modules" test, "XML-RPC is blocked" test (all mode), OptiKit debug-information section.
- Data upgrades run on admin requests/WP-CLI/activation (`optikit_db_version`); modules can migrate their data (`migrate( $from )`).
- Parallel changes (several switches at once, a save during a toggle) are all kept (ADR-0008).
- Add-ons in symlinked plugin folders register their modules.
- "Settings" link on the Plugins screen.
- RTL layout of the screen (one stylesheet, logical properties).
- Minified CSS/JS with source maps enqueued; sources with `SCRIPT_DEBUG`.
- Uninstall (unless "keep data" is on) runs each free module's `on_uninstall()` and removes `optikit_settings`, `optikit`, `optikit_db_version`, `optikit_module_versions`, `optikit_lock` and the per-user dismissal meta (all sites on multisite).
- Features tab: one card per Feature (switch, unmet requirements, real "Open" link); an enabled Feature adds its page `admin.php?page=optikit-<id>` (same shell and tab rules) and its capabilities; disabling keeps its data; uninstall removes it unless "keep data" is on.
- Payment Gateways: a gateway is offered at checkout only when on, configured and the store currency is IRR/IRT/IRHR/IRHT; a payment is verified once with stored values; a wrong state key answers 404; secrets never appear in REST answers or the page.
