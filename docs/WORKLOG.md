# Worklog

One entry per PR (newest first): what, why, files, validation run locally, follow-ups.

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
