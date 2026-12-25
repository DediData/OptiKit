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
- **Direct database queries:** only the settings lock row (`optikit_lock`) uses `$wpdb` directly, always through `$wpdb->prepare()`.
- No `eval`, `create_function`, `unserialize` of user data, `extract`, shell functions, or dynamic includes from input.
- No external HTTP requests, no remote assets, no tracking, no data sent anywhere (WordPress.org guidelines 7 and 8). The only HTTP request is the Site Health loopback to the site itself.
- Error messages stored by the fail-safe are plain text (`sanitize_text_field`, 300 characters) and escaped on output.

## JavaScript

- Build DOM with safe APIs only: `createElement`, `textContent`, `classList`, `setAttribute` with validated values (R22, ADR-0007). No `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval`, `new Function` or string timers. The shared helper `el()` in `admin.js` builds only allowlisted tags, validates attribute names, refuses `on*`/`style`/`srcdoc`/`srcset`, allows only http(s) in URL attributes (`href`, `src`, `action`, `formaction`, `poster`, `data`, `cite`, `background`, `ping`) and forces `rel="noopener noreferrer"` with `target` (ADR-0009).
- The server never sends markup to scripts: tab data is plain JSON (`GET optikit/v1/admin/tabs/{tab}`, `manage_options` + nonce), and the inline config is printed with `wp_json_encode( …, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT )`.
- Tab scripts are loaded only from URLs in the server-provided tab map (http/https; https only on an HTTPS admin screen; always with `?ver=`).
- Ids taken from `data-*` attributes are validated (`/^[a-z0-9-]+$/`) before they go into a REST path.
- No jQuery on the front end (OptiKit has no front-end script at all today).

## WordPress.org guidelines that shape the code

- 5: no locked or trial code in the free plugin; Pro modules are metadata only (`pro-modules.php`).
- 8: the free plugin never installs or updates code from outside WordPress.org.
- 11: upsell only on the OptiKit screen; notices dismissible and remembered.
- Ship no development files in the release zip (`.distignore`).
