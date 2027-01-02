=== OptiKit - Performance Optimization & Utility Toolkit ===
Contributors: dedidata, farhad0
Tags: performance, security, classic editor, woocommerce, optimization
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.22.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

One toolkit, many small tools: performance, security, editor, WooCommerce and utility modules you turn on or off instead of many plugins.

== Description ==

OptiKit bundles small, focused tools as **modules** for any WordPress site, in any language. Open the OptiKit screen, switch on the modules you need and leave the rest off. A module that is off loads no code at all, so OptiKit stays light however many modules it ships.

= Modules in this version =

Modules are grouped by category on the OptiKit screen, with a category bar and search.

Performance:

* **Disable Emojis**: removes the emoji detection script and styles WordPress adds to every page, feed and email. Browsers still show emojis natively. Option: also remove the emoji DNS prefetch hint of older WordPress versions.
* **Disable Embeds**: stops other sites from embedding your posts (oEmbed discovery links, the wp-embed script, the /embed/ addresses, the classic editor embed button). You can still embed YouTube and other providers (on by default) and optionally remove the oEmbed REST endpoint.
* **Heartbeat Control**: turn off or slow down the WordPress Heartbeat separately on the front end, the admin screens and the post editor (the editor can only be slowed, because autosave and post locking need it).
* **Remove jQuery Migrate**: stops loading the jQuery Migrate compatibility script on the front end (optionally in the admin too). jQuery itself still loads.
* **Remove Block CSS on Classic Pages**: with a classic (non-block) theme, stops loading the block stylesheets on posts and pages that contain no blocks. Does nothing with block themes.

Security:

* **Disable XML-RPC**: turns off the legacy XML-RPC API, a common target for brute-force and pingback attacks: the whole API (requests to `xmlrpc.php` get HTTP 403) or pingbacks only. Both also close pingbacks and trackbacks on all posts.
* **Hide WordPress Version**: removes the WordPress version from the page source and feeds, and optionally from style and script addresses.
* **Spam Shield**: stops spam and bots on comments, registration, login, lost password and WooCommerce registration, reviews and checkout (card testing), with no CAPTCHA for real visitors: a hidden trap field, a signed time check and a tiny browser proof-of-work, plus content checks (links, blocked words, writing systems, disposable e-mail domains) and rate limits. Works with page caching, sets no cookies and sends nothing to outside services. Failed logins only pause that network and user name for a while, so you are never locked out. Optional Cloudflare Turnstile for suspicious submissions only.

Cleanup:

* **Clean Head**: removes rarely used links from the page head (RSD, Windows Live Writer, shortlink, previous/next post links; optionally the REST API link).
* **Disable Self Pingbacks**: no more pingbacks from your own posts to your own posts.

Editor:

* **Editor Switcher**: choose the classic or the block editor for the whole site, per post type and per role, and let users switch per post with "Edit (Classic)" and "Edit (Block)" links, a switch in both editors and a default in their profile. Each post can reopen in the editor it was last edited in; posts with blocks stay in the block editor and warn before the classic editor opens them.
* **Classic Widgets**: brings back the classic Widgets screen and Customizer widget panel instead of the block-based widget editor.
* **Block Editor Cleanup**: small tweaks, each with its own switch: open the editor without fullscreen mode and the welcome guide, hide the Block Directory, skip patterns loaded from WordPress.org, remove the Openverse media tab (fewer outbound requests: faster, more private, friendlier to restricted networks) and keep the Code editor for administrators.
* **Classic Editor Toolbar**: tables, search and replace, fonts, background colour, text direction, anchors, a table of contents, code samples and more for the classic editor; a preset or button by button. Official TinyMCE plugins only; other plugins' buttons stay.
* **Wide Editor**: a wider writing area in the post editor: a custom width (px, % or rem) or the full width, for the block editor and optionally the classic editor. Only the editor changes; your site looks the same.

If the Classic Editor, Classic Widgets or Disable Gutenberg plugin, or another classic toolbar plugin, is active, the matching OptiKit module says so and stands aside; nothing is deactivated.

WooCommerce (shown only when WooCommerce is active):

* **Invoices**: a printable invoice for every paid order, printed or saved as PDF from the browser (A4, A5 or Letter), with automatic numbers that are never reused, discounts, fees, tax per rate and refunds. Customers print it from My Account and the thank-you page, shop managers from the order screen or in bulk. An optional checkout checkbox marks orders that need a paper invoice. The layout follows the site language (for example an Iranian layout with Jalali dates on Persian stores).
* **Cart Quantity Limits**: a maximum quantity of each product per order (12 by default, or per product), enforced on the classic and the block cart and checkout.
* **Price Label** and **Show Empty Categories**: "Price:" (or your own text) before product prices, and product categories that have no products yet listed in the shop.

Fonts & Appearance:

* **Fonts**: a modern font (Inter, Noto Sans, Open Sans or Source Sans 3) for Latin, Greek and Cyrillic text in the admin screens, the block and classic editors and, if you want, on your site.
* **Arabic-Script Fonts** (shown for Arabic, Persian, Urdu and other Arabic-script languages): Noto Sans Arabic, Noto Kufi Arabic, Noto Naskh Arabic, IBM Plex Sans Arabic, Markazi Text, Vazirmatn, Estedad, Sahel, Samim, Shabnam, Mikhak or Parastoo. Also resets letter-spacing for Arabic-script text, which otherwise breaks the joined letters.
* **Hebrew Fonts** (shown for Hebrew and Yiddish): Heebo, Rubik, Assistant or Noto Sans Hebrew.

All fonts are open source (SIL Open Font License). Vazirmatn comes with OptiKit; any other font is downloaded once, when you choose or install it, checked against its published checksum and stored in `wp-content/uploads/optikit-fonts/` with its license. Your pages always load fonts from your own site, never from another server. The Fonts tab lists installed fonts with their size and use, and deletes unused ones. Dashicons and code areas keep their fonts.

Language & Localization (shown only for the languages they serve):

* **Left-to-Right Text Tab** (right-to-left admin languages): the classic editor's Text (HTML) tab is written left to right.
* **Jalali (Solar Hijri) calendar tools** (Persian): Jalali dates, a Jalali date picker in the editors, month filters, archive addresses (/1405/10/), an archive and a calendar block/widget, dual Jalali/Gregorian dates and a `[optikit_jalali_date]` shortcode. Saved dates, feeds and the REST API stay Gregorian.
* **Persian text tools**: Persian digits in content and formatted numbers, Latin digits in forms, Persian letters (ی and ک) with search for both spellings, and a half-space fixer, all without changing your saved content.
* **Refund Bank Details** (Persian WooCommerce stores): collects the customer's Iranian bank account (Sheba) for refunds, validates it, shows customers only the last 4 digits and records refund transfers on the order, with privacy export/erase support.

Modules and features made for one language, country or currency are only shown when your site uses it (site or admin language, store country, store currency): an English site never sees Persian tools, and a store selling in US dollars never sees the rial gateways. The Tools tab can show all items anyway.

Developers get filters for the modules and functions such as `optikit_jalali_date()`: see https://github.com/DediData/OptiKit/blob/main/docs/DEVELOPER_API.md

More modules are planned: the OptiKit screen lists upcoming free modules with a "Coming soon" badge, and modules planned for the separate OptiKit Pro add-on marked "Pro" and "Coming soon" (not part of this plugin).

= Built to be safe =

* Every setting is checked against the module's own list of allowed values before it is saved.
* Only administrators (the `manage_options` capability, adjustable with the `optikit_capability` filter) can change modules, through a nonce-protected REST endpoint.
* If a module causes errors (also PHP fatal errors), OptiKit turns it off after two errors within ten minutes, keeps your site running and tells you in a dismissible notice with the file and line.
* Safe mode: add `define( 'OPTIKIT_SAFE_MODE', true );` to wp-config.php and no module runs.
* Site Health shows whether OptiKit had to turn modules off and whether XML-RPC is really blocked.
* No tracking, no ads outside the OptiKit screen. External requests happen only for the font download and for payment gateways you turn on, as described below (External services).

= Tools and WP-CLI =

The Tools tab exports all OptiKit settings to a JSON file and imports such a file (every value is checked first). The same works on the command line: `wp optikit module list|enable|disable|get|set`, `wp optikit faults`, `wp optikit settings export|import`, `wp optikit font list|install|delete`.

= Features: payments in Iran =

Bigger tools are **Features** with their own page in the OptiKit menu (OptiKit › Features turns them on). The current ones are regional: they are shown only for stores that sell in rial or toman and on Persian sites.

* **Payment Gateways**: Iranian online payment for WooCommerce (classic and block checkout) through Zarinpal, Zibal, Bank Mellat, Saman (SEP) or Pasargad (PEP), with a test mode for Zarinpal and Zibal, encrypted credentials (or wp-config.php constants), one confirmation per payment from your server and a Transactions tab. Zarinpal and Zibal were tested with their test services and Bank Mellat with a real terminal; **Saman and Pasargad are not live-tested yet**, so make a small real payment first. Developer guide: https://github.com/DediData/OptiKit/blob/main/docs/PAYMENTS.md
* **Payment Forms**: take payments without WooCommerce (donations, fees, tickets, invoices) through the same gateways, with a "Payment Form" block or shortcode, fixed, preset or payer-entered amounts, e-mail receipts, cache-friendly spam protection and privacy export/erase (payer details are erased after 11 years by default). Guide: https://github.com/DediData/OptiKit/blob/main/docs/PAYMENT_FORMS.md

= Open development =

OptiKit is developed in the open on GitHub: https://github.com/DediData/OptiKit (source code, issues and pull requests welcome).

= Fonts and licenses =

All fonts are under the SIL Open Font License 1.1; the license text is saved next to each font as `OFL.txt` (bundled: `assets/fonts/vazirmatn/OFL.txt`). Vazirmatn (rastikerdar/vazirmatn) is bundled. Downloadable: Inter, Noto Sans, Open Sans, Source Sans 3, Estedad (aminabedi68/Estedad), Sahel, Samim, Shabnam and Parastoo (rastikerdar), Mikhak (aminabedi68/Mikhak), IBM Plex Sans Arabic (IBM/plex), Noto Sans Arabic, Noto Kufi Arabic, Noto Naskh Arabic, Markazi Text, Heebo, Rubik, Assistant, Noto Sans Hebrew. The files are unchanged copies of the fonts' official releases or of their Google Fonts builds (Fontsource packages); details and versions: https://github.com/DediData/OptiKit/blob/main/docs/FONTS.md

= External services =

**Font downloads (GitHub).** OptiKit's font library downloads font files from GitHub, from the releases of the plugin's own repository: `https://github.com/DediData/OptiKit/releases/download/fonts-1/` (GitHub redirects the download to its file host `release-assets.githubusercontent.com`). This happens only when an administrator chooses a font that is not installed yet (and saves), installs or repairs a font on the Fonts tab or with WP-CLI, or after an update or settings import when a selected font is missing (then through WP-Cron). The request contains only the file name and a generic user agent (`OptiKit/<version> (WordPress)`); no data about your site or its visitors is sent. Each file is checked against a SHA-256 checksum built into the plugin before it is used. Visitors never contact GitHub: fonts are served from your own site. GitHub terms: https://docs.github.com/en/site-policy/github-terms/github-terms-of-service — privacy: https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement

**Payment gateways (Payment Gateways feature).** Nothing is sent to a gateway until an administrator turns on the Payment Gateways feature, turns that gateway on and enters its details. Then, when a customer chooses that gateway at checkout (or an administrator presses "Check again" on the Transactions tab), OptiKit sends from your server: the amount in rials, the order number OptiKit generated for the payment (not the WooCommerce order number), a short description ("Order #…"), the return (callback) address on your site, your merchant/terminal credentials, and, where the gateway accepts it, the customer's mobile number and e-mail address from the order (used by the gateway to list the payer's saved cards). For a payment form (Payment Forms feature) the same is sent, with the form title as the description (the payer's name only if a developer turns it on with the `optikit_payment_forms_description_with_name` filter) and the mobile number and e-mail address the payer entered. Every request carries the user agent `OptiKit/<version>; <your site address>`. When a payment stays undecided, the confirmation request is repeated in the background (WP-Cron) for up to an hour. After payment the customer's browser is sent to the gateway's payment page and back to your site, and OptiKit asks the gateway to confirm the payment. Card details are entered only on the gateway's page and never reach your site.

* Zarinpal (`https://payment.zarinpal.com`, test mode `https://sandbox.zarinpal.com`): amount, description, callback address, merchant code, order number, mobile and e-mail. Terms: https://www.zarinpal.com/terms — privacy: https://www.zarinpal.com/policy
* Zibal (`https://gateway.zibal.ir`): amount, description, callback address, merchant code, order number, mobile. Terms and privacy: https://zibal.ir/privacy-policy
* Bank Mellat / Behpardakht Mellat (`https://bpm.shaparak.ir`): amount, order number, date and time, callback address, terminal ID, user name and password, mobile. Provider: https://www.behpardakht.com/ — terms are part of your merchant contract; network rules: https://www.shaparak.ir/
* Saman Electronic Payment, SEP (`https://sep.shaparak.ir`): amount, order number, callback address, terminal ID, mobile. Provider: https://www.sep.ir/ — terms are part of your merchant contract; network rules: https://www.shaparak.ir/
* Pasargad Electronic Payment, PEP (`https://pep.shaparak.ir`, or the address PEP gave you, which must be on `shaparak.ir` or `pep.co.ir`): user name and password (to get an access token), amount, order number, date, callback address, terminal number, description, mobile and e-mail. Provider: https://www.pep.co.ir/ — terms are part of your merchant contract; network rules: https://www.shaparak.ir/

**Cloudflare Turnstile (Spam Shield module, optional, off by default).** Only when an administrator turns on "Ask suspicious visitors to pass Cloudflare Turnstile" and enters both keys, a visitor whose comment, review, registration or lost-password request would be held gets a page that loads Cloudflare's widget script from `https://challenges.cloudflare.com/turnstile/v0/api.js`; the widget collects what Cloudflare needs to tell a person from a bot in the visitor's browser. Your server then sends the widget's answer and your secret key to `https://challenges.cloudflare.com/turnstile/v0/siteverify` (the visitor's IP address is not sent). Other visitors never contact Cloudflare. Terms: https://www.cloudflare.com/website-terms/ — privacy: https://www.cloudflare.com/privacypolicy/ — Turnstile privacy addendum: https://www.cloudflare.com/turnstile-privacy-policy/

= Source code of minified files =

The admin CSS and JavaScript ship minified (`*.min.css`, `*.min.js`) with source maps. The readable source of every minified file is included in the plugin next to it (for example `assets/admin/js/admin.js` for `admin.min.js`). They are built with `tools/build-assets.sh` (esbuild) in the GitHub repository.

= Third-party code: TinyMCE plugins =

Classic Editor Toolbar includes unmodified official plugins of TinyMCE 4.9.11 (LGPL 2.1) from the npm package `tinymce@4.9.11`; source: https://github.com/tinymce/tinymce-dist/tree/4.9.11. License and checksums: `modules/classic-editor-toolbar/tinymce/`.

= Translations =

OptiKit comes with a Persian (fa_IR) translation. If a translation for your language is installed from translate.wordpress.org, that one is used.

= Settings storage =

All settings live in one option, `optikit_settings`. Deleting the plugin from the Plugins screen removes OptiKit's data, unless you turn on "Keep OptiKit data when the plugin is deleted" on the Tools tab.

== Installation ==

= Minimum requirements =

* WordPress 6.0 or later
* PHP 7.4 or later (PHP 8.0 or later recommended)

= From your WordPress dashboard =

1. Go to Plugins > Add New and search for "OptiKit".
2. Click Install Now, then Activate.
3. Open the new **OptiKit** menu and switch on the modules you want.

= Manually =

1. Download the plugin zip and extract it.
2. Upload the `optikit` folder to `/wp-content/plugins/`.
3. Activate OptiKit on the Plugins screen, then open the **OptiKit** menu.

== Frequently Asked Questions ==

= Does a module that is off slow my site down? =

No. OptiKit reads only the metadata of enabled modules on a normal page view; the code of a module that is off is never loaded.

= A module broke my site. What can I do? =

OptiKit turns a module off when it causes errors. If you cannot reach the admin screens, add `define( 'OPTIKIT_SAFE_MODE', true );` to wp-config.php: no OptiKit module runs until you remove it. With `define( 'OPTIKIT_DEBUG', true );` module errors are written to the PHP error log with a stack trace.

= Will disabling XML-RPC break anything? =

Apps that still use XML-RPC (for example some Jetpack features or old mobile and desktop publishing apps) stop working. Choose "Pingbacks only" if you need those apps.

= Spam Shield paused my login or blocks something it should not. What can I do? =

A login pause ends by itself (15 minutes by default) and only applies to the network and user name that failed, so you can log in from another network (for example your phone's mobile data). To lift all pauses now run `wp optikit spam-shield unlock`. To stop every Spam Shield check at once, add `define( 'OPTIKIT_SPAM_SHIELD_DISABLE', true );` to wp-config.php (the module stays on but does nothing until you remove the line); `wp optikit module disable spam-shield` turns it off. Lower the strictness to Relaxed if real comments are held.

= Can some posts use the classic editor and others the block editor? =

Yes. Turn on Editor Switcher and choose the site default, an editor per post type and, if you like, a fixed editor for some roles. When users may switch, the post lists get "Edit (Classic)" and "Edit (Block)" links, both editors get a switch and each user can pick a default in their profile. Posts that already contain blocks open in the block editor, and you are asked before the classic editor opens them.

= I already use the Classic Editor, Classic Widgets or Disable Gutenberg plugin. Do I need these modules? =

No, one tool is enough. While one of those plugins is active, Editor Switcher or Classic Widgets adds none of its own changes and its card says which plugin is in charge (with one notice you can dismiss). If you prefer to manage it in OptiKit, deactivate the other plugin yourself and turn the module on; OptiKit never deactivates plugins.

= I cannot find a module or feature, such as a Persian module or Payment Gateways. Why? =

Modules and features made for one language, country or currency are shown only where they make sense: Persian modules when the site language (or your admin language) is Persian; Payment Gateways when WooCommerce is active and the store currency is rial or toman (WooCommerce › Settings › General › Currency), whatever the store country, or when Payment Forms is on; Payment Forms on Persian sites and on stores selling in rial or toman. Turn on "Show all items" on OptiKit › Tools to see everything anyway.

= How do I take a payment without WooCommerce? =

Turn on Payment Forms and then Payment Gateways under OptiKit › Features, enable a gateway under OptiKit › Payment Gateways, create a form under OptiKit › Payment Forms and add the "Payment Form" block (or the shortcode shown in the list) to a page. Payments appear under Payment Gateways › Transactions; the Payments link of a form shows only that form's payments.

= What happened to the Bootstrap, Font Awesome and meta description features of version 1.0? =

They were removed in 1.1.0. OptiKit no longer loads front-end libraries, and it no longer prints a `<meta name="description">` tag (the 1.0.3 "Meta Booster" added one automatically on every front-end page). Its old option is deleted on update. If your theme needs Bootstrap or Font Awesome, load them from the theme or a dedicated plugin; for meta descriptions use an SEO plugin.

= Where do I get support? =

Use the support forum of this plugin on WordPress.org.

== Changelog ==

= 1.22.0 =
* New Editor module: Classic Editor Toolbar. Adds tables, search and replace, font family and size, background colour, text direction, underline, justify, subscript and superscript, anchors, a table of contents, code samples, date and time, non-breaking spaces, page break, show blocks and invisible characters, source code, print, list styles, a Formats menu with the theme's editor styles and a right-click menu to the classic editor. Presets Minimal, Standard and Full, or choose each button. Other plugins' buttons keep their place.
* Uses only official TinyMCE plugins of the TinyMCE version WordPress bundles; if WordPress changes that version, they pause (the module card says so) until OptiKit is updated. HTML checks and content filtering stay on, pasted images are never stored as base64 data, nothing loads on your site's front end.
* Classic Editor Toolbar stands aside while Advanced Classic Editor, Advanced Editor Tools or WP Edit is active, and says so.

= 1.21.2 =
* Modules screen: module cards in two columns (one on phones). A module's settings now open right under its card, in the same column, without moving the cards next to it.
* Fix: searching the Modules screen now hides the modules that do not match.

= 1.21.1 =
* Fix: with a font chosen for the admin screens, star ratings (Plugins › Add New, plugin details, WooCommerce reviews) and a few other icons showed as empty boxes. Every WordPress and WooCommerce icon is now left alone.
* New filter `optikit_fonts_admin_exclude` for plugins with their own icon fonts.

= 1.21.0 =
* New Editor module: Editor Switcher. Choose the classic or the block editor for the site, per post type and per role, and let users switch per post ("Edit (Classic)" / "Edit (Block)" links, a switch in both editors, a default in their profile, the last editor remembered per post). Posts with blocks stay in the block editor and warn before the classic editor opens them.
* New Editor module: Classic Widgets. The classic Widgets screen and Customizer widget panel instead of the block-based widget editor.
* New Editor module: Block Editor Cleanup. Separate switches for no fullscreen mode and welcome guide by default, no Block Directory, no remote patterns from WordPress.org, no Openverse media tab, and the Code editor for administrators only.
* New Performance module: Remove Block CSS on Classic Pages. Skips the block stylesheets on posts and pages without blocks when a classic theme is active.
* Editor Switcher and Classic Widgets stand aside while the Classic Editor, Classic Widgets or Disable Gutenberg plugin is active, and say so.
* Long module names no longer push the on/off switch onto its own line.

= 1.20.0 =
* New Security module: Spam Shield. Stops spam and bots on comments (also over the REST API), registration, login, lost password and WooCommerce registration, reviews and checkout without CAPTCHAs: hidden trap field, signed time check and a tiny browser proof-of-work, content checks, rate limits, login pauses per network and user name, card-testing protection at checkout. Works with page caching; no cookies; no external service (optional Cloudflare Turnstile for suspicious submissions only). Off by default.
* Spam Shield tells you when other anti-spam plugins are active, on its card and in one dismissible notice.
* Module API: an encrypted `secret` settings field and an optional status line on module cards.

= 1.19.0 =
* New WooCommerce module: Price Label. Shows "Price:" (or your own text) before product prices, on product pages, product lists or both.
* New WooCommerce module: Show Empty Categories. Lists product subcategories that have no products yet.
* New WooCommerce module: Cart Quantity Limits. A maximum quantity of each product per order (12 by default), enforced on the classic and the block cart and checkout, with an optional limit per product.
* Invoices: optional "I would like a paper invoice" checkbox at checkout (classic and block), shown on the order screen and in order e-mails. On Persian sites the buyer's national code fields can appear only when it is ticked.

= 1.18.0 =
* Module settings now open right under each module's card on the Modules tab: a module that is on and has settings shows a "Settings" button, and its form opens below the card and saves without leaving the page. The separate Settings tab is gone; old links to it open the Modules tab.
* Bank Mellat has now been tested with a real terminal. Saman and Pasargad are still not live-tested.
* Removed the temporary one-time import from the standalone "OptiKit WooCommerce Invoice" plugin. Invoice numbers already imported are kept.

= 1.17.0 =
* New WooCommerce module: Invoices (off by default). Printable invoices for paid orders, printed or saved as PDF from the browser, with automatic numbering, discounts, fees, tax per rate and refunds. Customers get an "Invoice" button in My Account and on the thank-you page; shop managers print from the order screen, the orders list or in bulk. Persian sites get an Iranian layout with Jalali dates, Persian digits, the amount in words, signature boxes and optional buyer national code fields at checkout.
* Sites that used the standalone "OptiKit WooCommerce Invoice" plugin can import its invoice numbers once, so the sequence continues.

= 1.16.0 =
* Behaviour change: while a gateway is in test mode, only administrators and shop managers see it at checkout and on payment forms, so you can test on the live site without customers paying into the test system. To show it to everyone as before, choose "Everyone" under Payment Gateways › Gateways › Payment settings.
* Gateway passwords and merchant codes are now stored encrypted, with a key from your wp-config.php security keys (or OPTIKIT_SECRETS_KEY). Existing values are encrypted automatically. If you change the security keys, type the secrets again (an admin notice tells you). Gateway fields can also be set as constants in wp-config.php.
* Bank Mellat and Pasargad: optional order number prefix for a terminal shared by several sites.
* Payment forms: the payer's name, mobile, e-mail and description are erased 11 years after the payment by default (adjustable, 0 keeps them); amount, date, status and bank reference are kept. The suggested privacy-policy text states the period.

= 1.15.0 =
* Payments security review: one bank receipt can now pay only one payment, even with simultaneous requests (Saman); the redirect page to Bank Mellat and Saman has its own key; payments left undecided are checked again automatically for an hour; a verification that stopped midway is released after two minutes.
* Test mode: each payment remembers it, is verified in that mode, shows a "Test" badge; WooCommerce orders paid in test mode are put on hold; an admin warning shows while test mode is on.
* Gateway settings can be changed only by site administrators (store managers keep the transactions); changes are logged. Pasargad's service address must be a PEP address and needs the password again when changed.
* Payment Forms: single-use tokens bound to the form, IPv6-aware and per-form rate limits, a hook for CAPTCHA plugins; the payer's name is no longer sent to the gateway; WordPress privacy export and erase for payers; old unpaid payments are deleted after 90 days.
* Payments in progress still return correctly when the store currency changes or a multi-currency plugin is active.

= 1.14.1 =
* Fixed: Persian digits and half-spaces no longer change image addresses or other HTML attributes that contain ">".
* Half-space fixer: "تر / ترین" is now off by default (تر also means "wet"); "می ناب" and similar are left alone; «مي» with the Arabic yeh is fixed too.
* Jalali Dates: machine dates requested by themes (for example for a datetime attribute) stay Gregorian.
* Refund Bank Details rebuilds rewrite rules at most once an hour; uninstalling deletes only OptiKit's own font folders.

= 1.14.0 =
* New feature Payment Forms: online payment forms without WooCommerce (fixed, free or preset amount in toman or rial; payer details; block and shortcode; receipt with tracking code; e-mails; spam protection that works with page caches).
* Payment Gateways works without WooCommerce when Payment Forms is on. Transactions: new Source filter and the payer's details.
* Persian sites without WooCommerce now see items made for rial and toman.

= 1.13.3 =
* Modules that are not available yet now show a short "Coming soon" badge.
* Six modules announced for OptiKit Pro will come to the free plugin instead: Normalize Existing Content, WooCommerce Persian Prices and E-mails, WooCommerce Jalali Date Pickers, Iran Mobile and Postcode Validation, Iran Provinces and Cities, and Rank Math Toman Schema Fix.

= 1.13.2 =
* Pro module cards tell the truth: modules planned for OptiKit Pro but not released yet now say "Coming soon" instead of offering an upgrade.
* With OptiKit Pro installed, the menu and screen are called "OptiKit Pro", the Pro version is shown, and no upgrade offers or locked cards appear.
* The OptiKit Pro notice no longer mentions the Persian (Jalali) date, which has been free since 1.7.0.

= 1.13.1 =
* Payment Gateways now depends only on the store currency (rial or toman), not on the store country: a store selling in toman from any country sees it. A store selling in another currency still does not.
* Refund Bank Details is shown again on every Persian WooCommerce site, whatever the store country, as before 1.13.0.

= 1.13.0 =
* Modules and features made for a language, country or currency are shown and run only where that language, country or currency is active. Payment Gateways now appears only for Iranian WooCommerce stores (store country Iran, currency rial or toman); Refund Bank Details also needs the store country Iran.
* "Show modules for all languages" on the Tools tab is now "Show all items" (languages, countries and currencies); your previous choice is kept.
* Bank Mellat: a sale whose confirmation fails is returned to the payer at once, and the transaction log explains the bank's result codes. Saman and Pasargad: undecided answers keep the payment waiting instead of failing it; Pasargad returns a sale with a wrong amount.

= 1.12.0 =
* New: Features, bigger tools with their own page in the OptiKit menu (OptiKit › Features).
* New feature Payment Gateways: Zarinpal, Zibal, Bank Mellat (Behpardakht), Saman (SEP) and Pasargad (PEP) for the WooCommerce classic and block checkout, with a transactions log. Bank Mellat, Saman and Pasargad are not live-tested yet.

= 1.11.0 =
* Refund Bank Details: registered customers now keep their bank details on their account (My Account › Refund bank details: change or remove them any time) instead of on each order; guests still give them with their order. Store managers see and edit them on the order screen and the user's profile.
* Record refunds: when you refund an order in WooCommerce, OptiKit records the bank transfer with it (amount, date, destination, bank reference number and a note), or record a transfer made without a WooCommerce refund. Persian admins enter and see the dates in the Jalali calendar. Customers see a masked line for each transfer on the order page and in e-mails.
* No automatic erasure any more: bank details stay until the customer or an admin removes them or a privacy erasure request is processed.
* Checkout setting: Required, Optional or Hidden (details only in My Account).

= 1.10.0 =
* New WooCommerce module: Refund Bank Details. Customers enter the Sheba number and account holder (optionally a bank card number) for refunds on the classic or block checkout; numbers are checked, Persian digits accepted, only the last 4 digits are shown to customers and in e-mails, and the details are erased automatically (privacy export and erase included).
* WooCommerce modules are shown only when WooCommerce is active. OptiKit declares compatibility with WooCommerce's High-Performance Order Storage and the Cart/Checkout blocks.
* Persian translation included (used when no translation from translate.wordpress.org is installed).

= 1.9.0 =
* Font library: only Vazirmatn comes with OptiKit now (the download is about 1.3 MB smaller). Any other font is downloaded once when you choose it (or click Install on the new Fonts tab), checked against its published checksum and stored in your uploads folder with its license; your site keeps serving fonts itself. Fonts you selected before the update are downloaded automatically; until then Vazirmatn or the system font is used.
* New Fonts tab: installed fonts with preview, size and which module uses them; install, repair and delete (fonts in use cannot be deleted). WP-CLI: `wp optikit font list|install|delete`.
* Eight more free Persian/Arabic fonts: Estedad, Sahel, Samim, Shabnam, Mikhak, IBM Plex Sans Arabic, Markazi Text and Parastoo.
* Arabic-Script Fonts: new option "Reset letter-spacing for Persian/Arabic text" (on by default), so theme letter-spacing no longer breaks joined letters.

= 1.8.0 =
* New editor module: Wide Editor, a wider writing area in the block editor (custom or full width) and optionally the classic editor. Your site does not change.

= 1.7.0 =
* Persian Date (Jalali) is now free: the [optikit_jalali_date] shortcode is part of OptiKit. OptiKit Pro users keep their settings.
* New free Persian modules: Dual Dates, Jalali Archive Addresses (/1405/10/), Jalali Calendar Widget, Persian Digits in Formatted Numbers, Persian Half-Space Fixer.

= 1.6.1 =
* The OptiKit screen now uses the full width of the admin area, with more module columns on wide screens.
* Module categories are ordered by importance: Performance, Security, Cleanup, Editor, Fonts & Appearance, WooCommerce, Developer, and Language & Localization last.

= 1.6.0 =
* New font modules: Fonts (Latin, Greek, Cyrillic), Arabic-Script Fonts and Hebrew Fonts. Choose a font per script and use it in the admin screens, the editors and optionally on your site. Fonts are open-source (SIL Open Font License), included in the plugin and served from your own site.

= 1.5.0 =
* New Persian toolkit (shown only when Persian is used): Jalali Dates, Jalali Month Filters, Jalali Archives (block and widget), Jalali Date Picker (block editor, classic editor, Quick Edit), Persian Digits, Latin Digits in Forms, Persian Letters.
* New editor module for right-to-left languages: Left-to-Right Text Tab.
* Developer API: Jalali calendar and Persian digit functions (`optikit_jalali_date()` and more) with documentation.
* Module cards can link to their documentation.

= 1.4.0 =
* New modules: Disable Embeds, Heartbeat Control, Remove jQuery Migrate, Hide WordPress Version, Clean Head and Disable Self Pingbacks.
* The Modules and Settings tabs are grouped by category (Performance, Security, Cleanup and more), with counts, a category bar that stays at the top and search.
* Language modules: modules made for one language are shown only when the site (or your admin language) uses it, with a language badge. New option on the Tools tab: show modules for all languages.
* WP-CLI: `wp optikit settings general` and `wp optikit module list --all`.

= 1.3.0 =
* Module settings can now use text areas, multiple choices, colours, web and e-mail addresses and lists of items, grouped in sections, with help texts and fields that only show when they apply.
* Settings that a module rejects are explained right under the field, and nothing is saved until they are fixed.
* A module that needs something this site does not have (another module, a PHP extension, a newer WordPress or PHP) or that cannot run with another module or plugin says so on its card and cannot be turned on.
* Modules can run only on the login screen, in AJAX requests or in WP-CLI, which keeps other pages lighter.
* Modules from add-ons show which add-on they come from.

= 1.2.0 =
* New: Tools tab to export and import all OptiKit settings as a JSON file (with a check before importing).
* New: "Keep OptiKit data when the plugin is deleted" option. By default deleting the plugin still removes its data.
* New: WP-CLI commands `wp optikit module`, `wp optikit faults` and `wp optikit settings`.
* New: Site Health tests (modules turned off after errors, XML-RPC really blocked) and an OptiKit section in the Site Health information.
* New: OptiKit also turns off a module that causes a PHP fatal error, records file and line, and waits for a second error before turning a module off. Safe mode (`OPTIKIT_SAFE_MODE`) and debug logging (`OPTIKIT_DEBUG`).
* Developers: data upgrades with a separate data version, module `migrate()` and `on_uninstall()` hooks, fail-safe filters.

= 1.1.2 =
* Fix: switching several modules (or saving settings) at the same moment no longer loses one of the changes.
* Fix: after an update, the browser loads the new tab scripts of the OptiKit screen instead of cached old ones.
* Fix: a front-end address that merely contains "wp-json" is no longer treated as a REST request.
* Fix: an add-on whose plugin folder is a symbolic link can register its modules.
* Fix: a tab that fails to load shows an error with a "Try again" button instead of breaking the screen; scripts that time out are loaded again on retry.
* Hardening: stricter checks in the screen's element builder (allowed tags, attributes and links).
* Disable XML-RPC: in "whole API" mode, requests to xmlrpc.php are refused with HTTP 403 right away.
* Disable Emojis: also removes the emoji styles from embeds.
* Developers: new `optikit_capability` filter; add-on tabs can pass a `version` for their script URL.
= 1.1.1 =
* Tested up to WordPress 7.2.

= 1.1.0 =
* New: modular architecture. Tools are modules you switch on or off on the new OptiKit screen; modules that are off load no code.
* New: Disable Emojis module.
* New: Disable XML-RPC module (whole API or pingbacks only).
* New: a module that causes an error is turned off automatically and reported in a dismissible notice.
* New: redesigned OptiKit screen with Modules, Settings, Pro and About & Help tabs. Each tab has its own address, loads only when first opened and keeps your unsaved input when you switch tabs. The installed versions are shown in the corner.
* New: minified CSS and JavaScript with source maps (readable sources included; `SCRIPT_DEBUG` loads them).
* Removed: the bundled Bootstrap and Font Awesome loaders and their settings (the old `optikit` option is deleted on update).

= 1.0.1 - 1.0.3 =
* Maintenance releases of the 1.0 skeleton. Version 1.0.3 shipped optional Bootstrap and Font Awesome loaders and a "Meta Booster" that printed a meta description tag on every front-end page. Detailed notes for these versions were not published.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.22.0 =
New Classic Editor Toolbar module: tables, search and replace, fonts and more for the classic editor. Nothing changes until you turn it on under OptiKit › Modules.

= 1.21.2 =
Modules in two columns, with each module's settings opening under its card.

= 1.21.1 =
Fixes star ratings and other icons in the admin screens when a font is used there.

= 1.21.0 =
Four new modules: Editor Switcher, Classic Widgets, Block Editor Cleanup and Remove Block CSS on Classic Pages. Nothing changes until you turn them on under OptiKit › Modules.

= 1.20.0 =
New Spam Shield module (anti-spam without CAPTCHAs or external services, with WooCommerce checkout protection). Nothing changes until you turn it on under OptiKit › Modules.

= 1.19.0 =
Three new WooCommerce modules (Price Label, Show Empty Categories, Cart Quantity Limits) and a paper invoice option in Invoices. Nothing changes until you turn them on under OptiKit › Modules.

= 1.18.0 =
Module settings moved from the Settings tab to the Modules tab: click "Settings" on a module's card to open them. Your settings are unchanged.

= 1.17.0 =
New Invoices module for WooCommerce: printable invoices for paid orders. Nothing changes until you turn it on under OptiKit › Modules.

= 1.16.0 =
Gateways in test mode are now hidden from customers (only administrators and shop managers see them); choose "Everyone" in Payment settings to keep showing them. Gateway secrets are encrypted; payer details of payment forms are erased after 11 years by default.

= 1.15.0 =
Security update for Payment Gateways and Payment Forms (double-spending of a bank receipt, test mode, undecided payments). Store managers can no longer change gateway settings; administrators can.

= 1.14.1 =
Fixes image addresses changed by the Persian digits and half-space modules when an attribute contained ">". The half-space fixer no longer joins "تر" by default.

= 1.14.0 =
New Payment Forms feature: take online payments through the Iranian gateways without WooCommerce. Nothing changes until you turn it on under OptiKit › Features.

= 1.13.3 =
Six planned modules will be free; modules that are not available yet show a short "Coming soon" badge.

= 1.13.2 =
Pro module cards now show "Coming soon" for modules that no OptiKit Pro version includes yet. With OptiKit Pro installed, the menu reads "OptiKit Pro" and no upgrade offers appear.

= 1.13.1 =
Payment Gateways appears for every store selling in rial or toman and Refund Bank Details for every Persian store, whatever the store country. You no longer need to set the store country to Iran.

= 1.13.0 =
Persian tools and Payment Gateways are now hidden where their language, country or currency is not active. (Since 1.13.1 the store country no longer matters for them.)

= 1.12.0 =
New Payment Gateways feature (Iranian gateways for WooCommerce). Nothing changes until you turn it on under OptiKit › Features.

= 1.11.0 =
Refund Bank Details now stores registered customers' bank details on their account and records refund transfers on the order. Details from 1.10.0 orders of registered customers move to their accounts automatically; automatic erasure is removed.

= 1.10.0 =
New Refund Bank Details module for Persian WooCommerce stores, and a Persian translation of OptiKit. Nothing changes until you turn the module on.

= 1.9.0 =
Fonts are now downloaded on demand (smaller plugin). Fonts you selected are downloaded again automatically after the update; your server needs to reach github.com once for that.

= 1.8.0 =
New Wide Editor module for a wider post editor. Nothing changes until you turn it on.

= 1.7.0 =
Persian Date (Jalali) is free now and five new Persian modules arrived. If you use OptiKit Pro, update it to 1.2.0; your Persian Date settings are kept.

= 1.6.0 =
New font modules for the admin, the editors and your site, per script (Latin, Arabic script, Hebrew). Nothing changes until you turn one on.

= 1.5.0 =
New Persian toolkit (Jalali dates, month filters, archives, date picker, Persian digits and letters) and a developer API. Nothing changes until you turn a module on.

= 1.4.0 =
Six new performance, security and cleanup modules, and a tidier screen grouped by category. Existing modules and settings keep working.

= 1.3.0 =
Richer module settings, clear messages when a module cannot run on this site, and lighter loading. Existing modules and settings keep working.

= 1.2.0 =
Adds settings export/import, WP-CLI commands, Site Health checks and a stronger fail-safe. Deleting the plugin still removes its data unless you choose to keep it on the new Tools tab.

= 1.1.2 =
Fixes lost changes when several modules are switched at once and makes the OptiKit screen load its updated scripts. Recommended for all users.

= 1.1.0 =
OptiKit is now modular. The Bootstrap and Font Awesome loaders and the automatic meta description (Meta Booster) were removed; use your theme or an SEO plugin if you need them.
