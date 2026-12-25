# Worklog

One entry per PR (newest first): what, why, files, validation run locally, follow-ups.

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
- **CI (GitHub Actions, PR #1):** all jobs green (php -l 7.4 and 8.3, PHPCS, PHPStan).
- **Follow-ups:** owner answers to the open questions in ROADMAP.md; click-test the screen in a browser (LTR and RTL).
