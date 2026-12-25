# Worklog

One entry per PR (newest first): what, why, files, validation run locally, follow-ups.

## fix: audit release A, version 1.1.2 (fix/audit-release-a, PR #3)

- **What:** docs first (R27–R35 Planned; separate commit), then: `Settings` single delta write path `mutate()` with lock row `optikit_lock` (`INSERT IGNORE`, TTL 15 s, stale takeover, wait 5 s), fresh read (cache bypass), `reload()`, `forget_module()`; legacy upgrade through the shared service; `Plugin::capability()` + filter `optikit_capability` (menu, REST, Plugins link, notices); REST detection by URL path prefix; `Registry` accepts symlinked add-ons (real paths + `wp_plugin_paths`); `Tab_Registry` adds `?ver=` (per-tab `version`), https rule, `data_or_error()`; REST tab route 500 `optikit_tab_failed`, modules route 503 `optikit_busy`; Dashboard preload `error` flag; `admin.js` `el()` allowlists, script timeout and re-inject on Retry, `ctx.on()`; settings/pro tabs use `ctx.on()`; Disable XML-RPC early 403; Disable Emojis embed styles; readme.txt (Meta Booster disclosure, 1.0.1–1.0.3, Screenshots removed, 1.1.2 changelog/upgrade notice); ADR-0008…0011; ARCHITECTURE, FEATURES, FRONTEND, SECURITY, ROADMAP (open questions, search item) updated; POT regenerated; version 1.1.2. GitHub Actions disabled in repository settings (`PUT …/actions/permissions` → 204; read back `enabled: false`).
- **Why:** owner-approved audit findings H1, H2, M1, M2, M5, M6, M9 and the low-severity list.
- **Validation (local; there is no CI):**
  - `php -l` all PHP files (PHP 8.4): OK; PHPCS (WPCS + PHPCompatibilityWP 7.4+): clean; PHPStan level 8: no errors; `node --check` on all JS sources; anti-XSS grep: nothing; `tools/build-assets.sh`: only the changed sources produce changed `.min`/`.map` files.
  - Plugin Check 2.2.0 on the contents of `optikit-1.1.2.zip` (WordPress 7.2, SQLite): "No errors found".
  - H1 race (temporary script, 8 PHP workers): per round 3 parallel `POST /modules/{id}` toggles + 1 parallel settings save; 1.1.1 `Settings.php`: lost updates in 8 of 8 rounds; 1.1.2: 0 lost in 36 rounds, all 200.
  - Headless Chromium (temporary Playwright script outside the repo): preloaded and lazily loaded tab scripts requested once each with `?ver=1.1.2`-style URLs; pushState/Back/Forward; 3 Refreshes leave 1 `optikit:module-changed` listener (was 4); `el()` refuses `script`/`iframe`, drops `javascript:` href/formaction, `srcset`/`style`/`onerror`, bad `ping`, forces `rel`; switch saves; a tab whose data throws shows the error panel with Retry on deep link, and REST answers 500 `optikit_tab_failed`; a tab script that 404s is re-injected on Retry (2 requests); no page errors.
  - REST context probe: `/?x=/wp-json/` and `/sample-page/wp-json/` → frontend; `/wp-json/…` and `?rest_route=` → rest. XML-RPC "all": `xmlrpc.php` → 403 plain text; "pingbacks": 200 and no pingback methods. Symlinked OptiKit Pro registers `persian-date` (1.1.1 logged "file must be … inside the plugins directory"). Unknown tab 404, logged out 401.
  - Temporary mu-plugins (broken tab, context probe) and scripts deleted; no tests committed (R23).
- **Follow-ups:** release B (tooling, migrations, fail-safe, CLI, Site Health) and C (Module API v2).

## chore: raise "Tested up to" to WordPress 7.2, version 1.1.1 (chore/tested-up-to-7-2, PR #2)

- **What:** docs first (R26 Planned in REQUIREMENTS/ROADMAP; separate commit), then `readme.txt` `Tested up to: 6.9` → `7.2`; version 1.1.1 in the `optikit.php` header and `OPTIKIT_VERSION`, `.phpstan/bootstrap.php`, `readme.txt` Stable tag and changelog, `languages/optikit.pot` header, `CHANGELOG.md`; R26 and ROADMAP marked Done; the "Raise Tested up to" proposal removed from ROADMAP › Next.
- **Why:** owner approved raising "Tested up to" from 6.9 to 7.2 (PATCH release).
- **Validation (local; there is no CI):** `php -l` all PHP files: OK; PHPCS (WPCS + PHPCompatibilityWP 7.4+): clean; PHPStan level 8: no errors. Plugin Check 2.2.0 on the contents of the built `optikit-1.1.1.zip` (WordPress 7.2, SQLite): "Checks complete. No errors found." (the earlier "Tested up to 6.9 < 7.2" error is gone). Smoke: plugin active as 1.1.1 with OptiKit Pro, `GET optikit/v1/admin/tabs/about` 200. No tests committed.
- **Follow-ups:** none.

## feat: owner rules R15–R25: lazy tabs UI, minified assets, local build/release, no Actions (feat/core-architecture, PR #1)

- **What:** docs first (R15–R25 Planned, ADR-0006, ADR-0007, AGENTS.md standing rules; separate commit), then: removed `.github/workflows/ci.yml`; new tabbed screen (`Dashboard` shell with version badge and real tab links, `Tab_Registry`, `Tabs/{Tab,Modules_Tab,Settings_Tab,Pro_Tab,About_Tab}.php`, REST `GET optikit/v1/admin/tabs/{tab}`, filter `optikit_admin_tabs`); JS rewritten as shell `admin.js` + one script per tab (`tabs/modules|settings|pro|about.js`), DOM built only with `createElement`/`textContent`/validated `setAttribute`; one RTL-ready stylesheet (logical properties; `admin-rtl.css` deleted); `Assets` (min/`SCRIPT_DEBUG`); settings schema `format` email/url; `tools/build-assets.sh` (esbuild via npx) and `tools/build-zip.sh`; committed `.min` files + maps; POT regenerated; docs (ARCHITECTURE, FRONTEND rewritten, SECURITY, FEATURES, README, readme.txt, CHANGELOG, REQUIREMENTS/ROADMAP Done, PROJECT_LOG).
- **Why:** owner rules of 2026-12-25 (evening).
- **Validation (local; there is no CI):**
  - `php -l` all PHP files; PHPCS (WPCS 3.4 + PHPCompatibilityWP 7.4+): 0 errors/warnings; PHPStan level 8: no errors.
  - `node --check` on all 6 JS sources; anti-XSS grep (`innerHTML|outerHTML|insertAdjacentHTML|document.write|eval(|new Function`) on sources and `.min` files: nothing found.
  - `tools/build-assets.sh`: 7 `.min` files + 7 maps; `Assets::url()` returns `.min.js` normally and the source with `SCRIPT_DEBUG` true.
  - Plugin Check on the built zip contents: only "Tested up to 6.9 < 7.2" (owner kept 6.9).
  - Runtime on WordPress 7.2 (SQLite) with headless Chromium (Playwright, temporary, outside the repo): deep link `&tab=settings` renders the Settings tab with only `admin.min.js` + `tabs/settings.min.js`; left-click to Modules does `pushState` and fetches exactly `tabs/modules.min.js` + one REST call; toggling a module saves (REST 200) and updates the Settings/Pro badges in place; Back/Forward switch tabs with no requests and a half-typed field keeps its value; re-opening tabs makes no requests; Refresh re-fetches only that tab's data; settings save shows "Saved."; card "Settings" link goes to `tab=settings#optikit-settings-<id>`; unknown tab falls back to Modules; Pro table headers computed `text-align: center`; Latin field `dir="ltr"`; version badge "OptiKit v1.1.0 / Pro v1.1.0", and core only without the add-on (locked card, upsell, Locked status); RTL screenshots checked (logical properties, switch knob direction). REST: tab data 401 logged out, 404 unknown tab.
  - Temporary test scripts and the temporary RTL mu-plugin were deleted; no tests are committed (R23).
- **Follow-ups:** owner answers to the remaining open questions in ROADMAP.md.

## feat: modular core architecture, version 1.1.0 (feat/core-architecture, PR #1)

- **What:** new free core. `optikit.php` (header 1.1.0, constants, PSR-4 autoloader, boot on `plugins_loaded`); `src/Core` (`Plugin` container and context detection, `Module`, `Registry` with whitelist, lazy loading, add-on hook, Pro catalogue and fail-safe, `Settings` single option with schema validation); `src/Admin` (`Dashboard`, `Rest_Controller`, `Notices`); modules `disable-emojis` and `disable-xmlrpc`; `pro-modules.php` (Persian Date metadata); admin CSS (LTR/RTL) and vanilla JS; `uninstall.php`; `languages/optikit.pot`; `readme.txt`; `README.md`; tooling (`composer.json`, `phpcs.xml.dist`, `phpstan.neon.dist`, `.phpstan/bootstrap.php`, `.github/workflows/ci.yml`, `.gitignore`, `.distignore`); documentation system (AGENTS.md, CHANGELOG.md, docs/*, ADR-0001…0005).
- **Why:** owner requests R1–R14 of 2026-12-25 (R14: the repository is public; README.md and readme.txt source link added).
- **Validation (local, PHP 8.4 CLI, WordPress 7.2 on SQLite):**
  - `php -l` on every PHP file: no errors. (`testVersion 7.4-` in PHPCompatibilityWP covers 7.4 syntax; PHP 7.4 binary not available locally, CI runs it.)
  - `vendor/bin/phpcs` (WPCS 3.4, PHPCompatibilityWP): 0 errors, 0 warnings.
  - `vendor/bin/phpstan analyse` level 8 with szepeviktor/phpstan-wordpress: no errors.
  - Plugin Check (`wp plugin check optikit`, development files excluded): only "Tested up to 6.9 < 7.2" remains (kept at 6.9 as requested).
  - Runtime: activation creates `optikit_settings`; REST enable/disable/settings (unknown keys dropped, invalid enum falls back to default); locked Pro id → 403 `optikit_pro_required`; unknown id → 404; logged out → 401; cookie request without nonce → 401, with nonce → 200; only enabled modules' files are included on a request; emoji script gone from the home page when enabled and back when disabled; `X-Pingback` header removed; a throwing test module is turned off on the next request and its fault notice renders and is dismissed through REST; invalid add-on registrations (free id, file outside plugins dir) rejected with `_doing_it_wrong`; dashboard renders cards, locked Pro card and upsell; assets enqueued only on the OptiKit screen; "Settings" action link present.
  - `node --check` on both JS files. No browser available locally: the switch and settings JS were not clicked through in a real browser.
- **CI (GitHub Actions, PR #1, before ADR-0006):** all jobs green (php -l 7.4 and 8.3, PHPCS, PHPStan). The workflow was removed afterwards.
- **Follow-ups:** owner answers to the open questions in ROADMAP.md; click-test the screen in a browser (LTR and RTL).
