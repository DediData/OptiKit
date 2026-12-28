# Security

Rules for every change. A PR that breaks one of them is not ready.

## Public repository

`DediData/OptiKit` is public. Never commit secrets (keys, tokens, passwords, license data, private URLs) or OptiKit Pro code. Run a quick search for keys/tokens in the diff before opening a PR. Vulnerabilities: report privately to DediData (GitHub private vulnerability reporting, or the contact on https://dedidata.com/), not in a public issue.

## PHP

- Every PHP file starts with `if ( ! defined( 'ABSPATH' ) ) { exit; }` (`uninstall.php` checks `WP_UNINSTALL_PLUGIN`).
- **Output:** escape late with `esc_html`, `esc_attr`, `esc_url`, `esc_html__`, `esc_attr__`, `wp_kses*` only where HTML is required. `checked()`/`selected()` are safe.
- **Input:** sanitize every value. Module settings only through `Settings::sanitize_value()` against the module schema (whitelisted keys, typed values, enums checked against `choices`, strings `sanitize_text_field` + length limit, `format` `email`/`url` through `sanitize_email`/`esc_url_raw`).
- **Writes:** only through REST routes with `permission_callback` `current_user_can( Plugin::capability() )` (`manage_options`, filter `optikit_capability`). Settings change only through the delta methods of `Settings` (fresh read under a lock, ADR-0008). Cookie requests need the `wp_rest` nonce (`wp.apiFetch` adds it); without it WordPress treats the user as logged out. Do not add `admin-post`/AJAX handlers without capability and nonce checks.
- Route parameters are constrained by regex (`[a-z0-9-]+`).
- **Import** (REST and WP-CLI) accepts only the `optikit-settings` format; every value goes through the module schema; unknown module ids and keys are dropped; turning modules on/off goes through the fail-safe (ADR-0014). Export and import need the OptiKit capability and the REST nonce.
- **WP-CLI** commands only exist under WP-CLI; file reads/writes there touch only paths the operator names.
- **Site Health** XML-RPC test makes one loopback request to the site's own `xmlrpc.php` (no external host); its REST route needs `view_site_health_checks`.
- **Module loading:** free module ids are whitelisted (`Registry::CORE_MODULES`); add-on module files must be readable `.php` files without `..` inside `WP_PLUGIN_DIR`/`WPMU_PLUGIN_DIR` (by path, by real path, or inside a symlinked plugin folder registered by WordPress; ADR-0010); classes must extend `Optikit\Core\Module`.
- **Direct database queries:** only the settings lock row (`optikit_lock`) uses `$wpdb` directly, always through `$wpdb->prepare()`; and the Refund Bank Details uninstall cleanup (`DELETE` of its three bank-detail meta keys and `_optikit_refund_transfers` from `postmeta` and `wc_orders_meta`, table names from `$wpdb`; user meta through `delete_metadata()`).
- **Bank details (Refund Bank Details, ADR-0039, superseding ADR-0037 for storage):** registered customers' details only as user meta (never copied to their orders); guests' details as order meta through the WooCommerce CRUD; WooCommerce's own block-field copies on the order and in the session are removed at order placement. User profile fields are printed and saved only when the current user has `manage_woocommerce` and can edit that user (errors through `user_profile_update_errors`); the My Account form has its own nonce and acts only on the logged-in user. Transfer records (order meta `_optikit_refund_transfers`) are created and deleted only by `manage_woocommerce` users with a per-order nonce (admin-ajax, and inside WooCommerce's own refund request, which WooCommerce checks too); typed destinations must be a valid Sheba or card number; the box prints no nonce and no actions for other users. No automatic erasure (owner decision): removal by the customer, an admin, the privacy eraser (records kept as accounting records with masked numbers and no holder), WooCommerce anonymisation (guest orders) or user deletion. Full numbers only on the admin order screen for `manage_woocommerce`; everyone else (customers, e-mails, users who can only edit orders) sees the last 4 digits. Admin edits are saved on `woocommerce_process_shop_order_meta` (WooCommerce verified its nonce) and need `manage_woocommerce`; guest order details (the only order-level bank details) are edited in the box. No nonce of our own on the checkout (cached pages would make it stale); WooCommerce's checkout request is the boundary. Privacy exporter/eraser and anonymisation hook. Known limit: an abandoned block-checkout draft order can keep WooCommerce's `_wc_other/optikit/refund-*` copy until WooCommerce deletes the draft.
- No `eval`, `create_function`, `unserialize` of user data, `extract`, shell functions, or dynamic includes from input.
- No remote assets, no tracking, no data sent anywhere (WordPress.org guidelines 7 and 8). Two HTTP requests exist: the Site Health loopback to the site itself, and the **font library** download (ADR-0034): only catalogue files, only over HTTPS with `wp_safe_remote_get()` (30 s timeout, 5 redirects, response size limited to the expected size), only on an admin action (saving/turning on a font module, Install/Repair, WP-CLI) or the WP-CLI/cron install of a font already selected; each file must match its pinned size and SHA-256 (faces also the `wOF2` signature) before it is moved into place. Disclosed in readme.txt (External services).
- **Font files on disk:** written only below the fonts folder (`uploads/optikit-fonts`, filter `optikit_fonts_location` must give an absolute path without `..`), through `WP_Filesystem` when it can write directly; slugs and file names come from the catalogue and match strict patterns; folders are swapped atomically from a staging folder; deletion only of a `<slug>` folder that is a real directory inside the fonts folder (real-path check, no symlinks) and not used by an enabled module; `DISALLOW_FILE_MODS` disables installs; REST routes `optikit/v1/fonts…` need the OptiKit capability and the REST nonce.
- Error messages stored by the fail-safe are plain text (`sanitize_text_field`, 300 characters) and escaped on output.

## JavaScript

- Build DOM with safe APIs only: `createElement`, `textContent`, `classList`, `setAttribute` with validated values (R22, ADR-0007). No `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval`, `new Function` or string timers. The shared helper `el()` in `admin.js` builds only allowlisted tags, validates attribute names, refuses `on*`/`style`/`srcdoc`/`srcset`, allows only http(s) in URL attributes (`href`, `src`, `action`, `formaction`, `poster`, `data`, `cite`, `background`, `ping`) and forces `rel="noopener noreferrer"` with `target` (ADR-0009).
- The server never sends markup to scripts: tab data is plain JSON (`GET optikit/v1/admin/tabs/{tab}`, `manage_options` + nonce), and the inline config is printed with `wp_json_encode( …, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT )`.
- Tab scripts are loaded only from URLs in the server-provided tab map (http/https; https only on an HTTPS admin screen; always with `?ver=`).
- Ids taken from `data-*` attributes are validated (`/^[a-z0-9-]+$/`) before they go into a REST path.
- No jQuery on the front end (OptiKit has no front-end script at all today).

## WordPress.org guidelines that shape the code

- 5: no locked or trial code in the free plugin; Pro modules are metadata only (`pro-modules.php`).
- 8: the free plugin never installs or updates code from outside WordPress.org. Fonts downloaded by the font library are data files (WOFF2 + licence text), never code, and are checked against pinned SHA-256 values.
- 11: upsell only on the OptiKit screen; notices dismissible and remembered.
- Ship no development files in the release zip (`.distignore`).
