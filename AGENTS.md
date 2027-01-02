# Agent Guidelines: OptiKit (free core)

This file is the entry point for every human or automated agent working on OptiKit.
Read the documents below in order before changing anything, and keep them current while you work.

## What this project is

OptiKit is a multi-purpose WordPress toolkit. Many small tools (performance tweaks, security hardening, Persian-language helpers, utilities) ship as **modules** that the site owner turns on or off on one screen, instead of installing many small plugins. A module that is off loads no code.

- **This repository (`DediData/OptiKit`)** is the **free core**, published on WordPress.org (slug `optikit`). It contains the module system, the admin screen and the free modules. It is a **public** repository: the public development home of the free plugin (linked from `readme.txt`).
- **`DediData/OptiKit-Pro`** is the **Pro add-on**, a separate plugin that requires this one (`Requires Plugins: optikit`) and registers its modules through the `optikit_register_modules` action. The free core contains only *metadata* of Pro modules (`pro-modules.php`), never Pro code (ADR-0002).

## Module or Feature? (owner rule 2026-12-27, ADR-0033)

In the owner's words: "Not everything in OptiKit must be a module. Some things are bigger than a module and need their own menu/screen and dedicated capabilities (add, edit, list, delete...). Do not put everything in the Modules area."

- **Module**: a small on/off behaviour with a few settings (card on the Modules tab, its settings form inline under the card, ADR-0058). Most tools.
- **Feature**: a sub-application: its own screen(s) under the OptiKit menu (lazy tabs, real links), its own capabilities, its own REST routes under `optikit/v1/<feature>/`, its own data (tables/CPT) with versioned migrations and clean uninstall, sharing the core services. Use it when a component needs list/add/edit/delete screens, stores records, needs its own permissions or REST resources, or is a WooCommerce extension with its own admin (gateway, shipping tables, invoices).
- The Feature layer is built (ADR-0040, 1.12.0): `Core\Feature`, `Core\Feature_Registry`, the Features tab and the Feature page shell; the contract is `docs/FEATURE_API.md`, the reference Feature is Payment Gateways (`features/payments/`, `src/Payments/`, docs/PAYMENTS.md). Never put a Feature-sized component into the Modules area.

## Public repository rules

- Everything committed here is public. **Never** commit secrets (API keys, tokens, license keys, passwords, server URLs that are not public, customer data), and never put Pro code here: no Pro module classes, no license or update logic of the add-on. Pro modules appear here only as metadata in `pro-modules.php` (ADR-0002).
- Pro-only design notes, pricing and license-server details belong in `DediData/OptiKit-Pro` (private).
- Security reports are handled privately (see `docs/SECURITY.md`).

## Reading order

1. `AGENTS.md` (this file): purpose, repository map, working rules.
2. `docs/ARCHITECTURE.md`: code structure, request flow, module API, settings storage.
3. `docs/DECISIONS.md` and `docs/adr/`: accepted decisions (ADRs).
4. `docs/ROADMAP.md`: planned and in-progress work.
5. `docs/FEATURES.md`: module catalogue (tier and status) and features that must keep working.
6. `docs/SECURITY.md`: security rules and WordPress.org guideline constraints.
7. `docs/PROJECT_LOG.md`: chronological project-level events.
8. `docs/FRONTEND.md`: admin UI conventions, RTL, assets.
9. `docs/MODULE_API.md`: the module contract (metadata, settings fields, contexts, requirements, assets). Read it before writing or changing a module.
10. `docs/DEVELOPER_API.md`: the public PHP API for theme/plugin developers (Jalali calendar, Persian digits and letters, filters).
11. `docs/FONTS.md`: the font manager (catalogue and licences, on-demand downloads, storage, how fonts are applied).
12. `docs/FEATURE_API.md`: the Feature contract (own pages, capabilities, REST, data). Read it before writing a Feature.
13. `docs/PAYMENTS.md`: the payment layer, gateways, consumer API (forms) and how to add a gateway.
14. `docs/PAYMENT_FORMS.md`: the Payment Forms Feature (forms, token/honeypot/rate limit, receipt), the first non-WooCommerce consumer.

Also maintained: `docs/REQUIREMENTS.md` (owner requests and their status), `docs/WORKLOG.md` (one entry per change/PR) and `CHANGELOG.md` (released versions, Keep a Changelog style).

## Repository map

| Path | What it is |
|---|---|
| `optikit.php` | Plugin header, constants (`OPTIKIT_VERSION`, `OPTIKIT_FILE`, `OPTIKIT_PATH`, `OPTIKIT_URL`), PSR-4 autoloader for `Optikit\` → `src/`, boot on `plugins_loaded`. |
| `src/Core/Plugin.php` | Bootstrap and small service container (`optikit()->get( 'settings' )`), request-context detection, activation/upgrade. |
| `src/Core/Module.php` | Abstract base class every module extends. |
| `src/Core/Registry.php` | Module metadata discovery (manifest), validation, contexts, lazy loading, fail-safe boot. |
| `src/Core/Fields.php`, `src/Core/Dependencies.php` | Settings field types (incl. `secret`, ADR-0060, and `map`, ADR-0061), sanitizing, `show_if`, `validate` (ADR-0018); `requires`/`conflicts` (ADR-0019). |
| `src/Core/Settings.php` | The single option `optikit_settings` and schema-based sanitizing. |
| `src/I18n/` | Jalali engine (`Jalali`), digits/letters and the HTML text-node walker (`Digits`), the shared display-hook whitelist (`Display`), Jalali month lists/queries (`Jalali_Months`), links to Jalali archives (`Jalali_Urls`) and the `?optikit_jmonth=` listing (`Jalali_Listing`) (ADR-0023, ADR-0024, ADR-0030). |
| `src/Fonts/` | Font manager: generated `Catalogue` (every OFL font with its release tag, files, sizes and SHA-256), `Files` (bundled `assets/fonts/vazirmatn/` or downloaded `uploads/optikit-fonts/<slug>/`), `Installer` (download, verify, atomic install/delete), `Library` (state, in-use detection, auto-install hooks, REST `optikit/v1/fonts`), `Manager` (CSS per area, letter-spacing reset), `Font_Module` base (ADR-0034, ADR-0027, ADR-0035; docs/FONTS.md). The Fonts tab is `src/Admin/Tabs/Fonts_Tab.php` + `assets/admin/js/tabs/fonts.js`. `tools/build-font-catalogue.php` regenerates `assets/fonts/` and the catalogue. |
| `src/Spam_Shield/` | Spam Shield module (ADR-0060): scoring, signed challenge + proof-of-work, writing systems, content checks, disposable domains, counter table, evaluator (`Guard`), form integrations (`Forms`), challenge REST route, optional Turnstile, other anti-spam plugins note (`Overlap`), WP-CLI. Wired by `modules/spam-shield/`. |
| `src/Editor/` | Editor modules (ADR-0061): `Choice` (pure decision rules of Editor Switcher: role lock, switch link, last editor, blocks, user default, post type, site default), `Native` (WordPress's unfiltered block-editor answer; post types and roles for the `map` settings), `Overlap` (Classic Editor / Classic Widgets / Disable Gutenberg, and Advanced Classic Editor / Advanced Editor Tools / WP Edit for the toolbar: card note, dismissible notice, modules stand down), `Toolbar` (Classic Editor Toolbar: features, presets, button placement, TinyMCE version guard, ADR-0063). Wired by `modules/editor-switcher/`, `modules/classic-widgets/` and `modules/classic-editor-toolbar/` (its `tinymce/` folder holds the vendored official TinyMCE plugins with `manifest.json`; re-vendor/verify with `php tools/vendor-tinymce.php`); `modules/block-editor-cleanup/` and `modules/remove-block-css/` are self-contained. |
| `src/I18n/Iran_Bank.php` | Sheba (IR + 24 digits, mod-97) and Shetab card (Luhn) normalizing, validation, formatting and masking (ADR-0037). |
| `src/Core/Feature.php`, `src/Core/Feature_Registry.php` | Feature base class and registry: metadata from `features/<id>/feature.php` (list in `features/manifest.php`), on/off state, dynamic capabilities, schema versions, boot, REST `optikit/v1/features/{id}` and `optikit/v1/<id>/screens/<screen>` (ADR-0040). |
| `src/Admin/Feature_Screen.php`, `src/Admin/Tabs/Features_Tab.php` | Feature pages `admin.php?page=optikit-<id>` (same shell and admin.js) and the Features tab. |
| `features/<id>/` | Free Features: `feature.php` (metadata), `class-<id>.php`, `assets/js/screens/<screen>.js`. |
| `src/Payments/` | Payment layer of the Payment Gateways Feature: `Payments` (flow, consumers), `Payment`, `Repository` (tables), `Http` (JSON/SOAP), `Gateway` + `Gateways/*` drivers, `Gateway_Settings` (secrets), `Rest`, `Admin/Screens`, `WooCommerce/*` (ADR-0041, ADR-0042). |
| `src/Core/Css.php` | Strict parsers for CSS values typed by site owners (`Css::length()`), used on save and again on output (ADR-0032). |
| `src/functions.php` | Global developer functions `optikit_*` (docs/DEVELOPER_API.md). |
| `src/Admin/Dashboard.php` | Top-level "OptiKit" admin screen shell (header, version badge, real tab links, empty panels), Plugins-screen "Settings" link. |
| `src/Admin/Tab_Registry.php` | Tabs of the screen (filter `optikit_admin_tabs`), current tab, tab URLs (ADR-0007). |
| `src/Admin/Tabs/*_Tab.php` | One class per tab returning its structured data (Modules, Features, Fonts, Tools, Pro, About). |
| `src/Admin/Module_Settings.php` | Field descriptions of a module's settings form, shown inline under its card on the Modules tab (ADR-0058). |
| `src/Admin/Assets.php` | `.min` asset URLs, sources with `SCRIPT_DEBUG`. |
| `src/Admin/Rest_Controller.php` | REST routes `optikit/v1/...` used by the screen (module toggle/settings, notice dismiss, tab data). |
| `src/Admin/Notices.php` | Dismissible notices for modules turned off after an error. |
| `modules/manifest.php` | Generated list of free modules (`php tools/build-manifest.php`, ADR-0020). |
| `modules/<id>/module.php` | Module metadata (array). Read without loading the module class. |
| `modules/<id>/class-<id>.php` | Module class, loaded only when the module is enabled and the context matches. |
| `pro-modules.php` | Metadata-only catalogue of Pro modules, shown as locked or "Coming soon" cards. |
| `planned-modules.php` | Metadata-only catalogue of planned free modules, shown as "Coming soon" cards (ADR-0050). |
| `assets/admin/` | Admin CSS (one file, LTR + RTL via logical properties), shell JS `js/admin.js`, one script per tab `js/tabs/<id>.js`, `js/notices.js`; each with a committed `.min` file and `.map`. `assets/images/logo.webp` is the menu icon. |
| `tools/` | Local scripts: `build-assets.sh` (minify + source maps), `build-zip.sh` (release zip), `release.sh` (whole release, ADR-0017), `github-repo.sh` (the GitHub repository `release.sh` publishes to: `GITHUB_REPO` or the `origin` remote, ADR-0017), `smoke.sh` (runtime smoke test), `build-manifest.php` (module manifest), `vendor-tinymce.php` (vendored TinyMCE plugins of Classic Editor Toolbar: `--vendor`, `--verify`; ADR-0063). |
| `docs/history/GITHUB_ARCHIVE.md` | Pull request and release history (archived): pull requests #1–#23 with their descriptions, the release notes and the SHA-256 of every release asset. PR numbers #1–#23 in the other docs refer to it. |
| `languages/optikit.pot` | Translation template (`wp i18n make-pot`). |
| `languages/optikit-fa_IR.po`, `.mo` | Bundled Persian translation, used only when WordPress.org has no language pack installed (ADR-0038). Update the `.po` in the same PR when strings change (`tools/release.sh` merges the POT and rebuilds the `.mo`; untranslated strings stay English). |
| `uninstall.php` | Uninstall policy (ADR-0014): keeps data when "keep data" is on, otherwise runs free modules' `on_uninstall()` and deletes OptiKit's options and user meta. |
| `src/Core/Migrations.php`, `Fail_Safe.php`, `Settings_Transfer.php` | Data upgrades, fatal-error fail-safe, export/import (ADR-0012–0014). |
| `src/Admin/Site_Health.php`, `src/Cli/` | Site Health tests/debug info, WP-CLI commands (ADR-0015, ADR-0016). |
| `tests/`, `phpunit.xml.dist` | Minimal PHPUnit suite against a local WordPress (`OPTIKIT_WP_PATH`), not shipped (ADR-0017). |
| `composer.json`, `phpcs.xml.dist`, `phpstan.neon.dist`, `.phpstan/`, `tools/` | Development only, excluded from the release zip by `.distignore`. |

## Change workflow (mandatory)

These rules are recorded in ADR-0005. Follow them for every change, however small.

1. **Document first.** Every change request is first recorded in `docs/REQUIREMENTS.md` and `docs/ROADMAP.md` with status `Planned`, before any code is written.
2. **Mark it done.** After implementation, set the request to `Done` in both files (with the PR number or branch), and add entries to `CHANGELOG.md`, `docs/WORKLOG.md` and, for project-level events, `docs/PROJECT_LOG.md`.
3. **Record decisions.** Every project decision (architecture, policy, dependency, process) gets an ADR in `docs/adr/NNNN-title.md` (Status, Context, Decision, Consequences, Date) and a line in `docs/DECISIONS.md`. Never rewrite an accepted ADR; supersede it with a new one.
4. **Docs in the same PR as code.** A PR that changes behavior also updates the docs above. A PR without its doc updates is not ready.
5. **Branches and PRs.** Every change on a new English-named branch, pull request to `main`, squash-merged immediately after local checks pass, branch deleted, then a new release (ADR-0006). A change that leaves the release zip unchanged (only `docs/`, `tools/`, `tests/` or other files `.distignore` excludes) needs no release. A `readme.txt`-only change (no code, no version change) also needs no release: the owner copies `readme.txt` into SVN `trunk` and `tags/<stable>` manually; it ships in the zip with the next release. Never commit or push directly to `main`. English only for branch names, commit messages, PR titles and descriptions, code comments and docs.
6. **Versioning.** Bump `OPTIKIT_VERSION` and the `Version:` header in `optikit.php`, `Stable tag` and the changelog in `readme.txt`, and `CHANGELOG.md` together. Patch for fixes, minor for new modules/features, major for breaking changes to the module API.
7. Check the current `main` and open PRs before starting; do not assume earlier work has merged.

## Language, country and currency scope (owner rule 2026-12-29, ADR-0044)

In the owner's words: "Anything tied to a specific language, country or currency is shown (and booted) only when that language/country/currency is active." Something not related to English must not show on an English site; Persian-only things don't show on English sites; if the store currency is USD, rial payment gateways must not show.

- Every module and Feature tied to a language, country or currency declares `languages`, `countries` and/or `currencies` in its metadata (`Optikit\Core\Scope`). Inside a dimension any value matches; every declared dimension must match; unknown context does not match.
- Context: site language (+ the user's admin language on admin screens/AJAX), WooCommerce store country and currency (country falls back to the site language's region without WooCommerce), filter `optikit_scope_context`.
- A Feature that only makes sense with a consumer declares `consumers` (filter `optikit_feature_consumers`); without one it is hidden and boots nothing.
- Applied (ADR-0046, owner 2026-12-29 13:38): Payment Gateways is scoped by currency only (rial/toman, any store country: "someone may sell in toman from another country"); Refund Bank Details by language only (`fa`). Do not add a country to an item unless the owner asks.
- The only exception is the global "Show all items" option (`general.show_all`, default off; formerly `all_languages`).

## Standing owner rules (2026-12-25; ADR-0006, ADR-0007)

1. **Minified assets.** CSS and JS ship as `.min.css`/`.min.js` with `.map` source maps, built locally by `tools/build-assets.sh` (esbuild via `npx`, development only) and committed. PHP enqueues the `.min` files; `SCRIPT_DEBUG` loads the sources. Sources stay in the repository and the zip (WordPress.org guideline 4).
2. **No GitHub Actions.** Never add `.github/workflows/`. All builds and checks run locally (`composer check`, Plugin Check, `node --check`, runtime smoke test).
3. **Git flow.** As in the change workflow above (step 5).
4. **SemVer releases.** MAJOR.MINOR.PATCH; header, constant, `readme.txt` Stable tag and CHANGELOG agree; GitHub release `vX.Y.Z` with English notes from CHANGELOG and the zip from `tools/build-zip.sh` (honours `.distignore`, top folder = slug).
5. **Latin inputs** (email, URL, numbers, codes, patterns) get `dir="ltr"` in every form, also in RTL.
6. **Table column headers are centered.**
7. **UI quality:** clean cards, good spacing, nice toggles, cheap transitions, RTL-perfect (logical CSS properties), admin colour-scheme friendly (`--wp-admin-theme-color`), no heavy libraries.
8. **Anti-XSS:** DOM only through `createElement`, `textContent`, `setAttribute` with validated values. Never `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval`, `new Function`, string `setTimeout`. Escape everything on the server.
9. **No pointless tests:** temporary tests run locally and are deleted; commit a test only when truly necessary and document why.
10. **Tabs/pages (ADR-0007):** one PHP data class + one JS builder file per tab, loaded on first open and only once; switching only hides/shows panels; data reloads only on browser refresh, the tab's Refresh button or submit; every tab is a real link (`admin.php?page=optikit&tab=<id>`), left-click uses `history.pushState`, back/forward works.
11. **Version badge** always visible in the corner of the OptiKit screen (core, and Pro when active).

## Coding standards

- WordPress Coding Standards (`vendor/bin/phpcs`), PHPStan level 8 with WordPress stubs (`vendor/bin/phpstan analyse`), `php -l` on PHP 7.4 and 8.x. Run `composer check` before opening a PR and record the result in the PR and `docs/WORKLOG.md`.
- Compatibility: PHP ≥ 7.4 (no union types, `match`, nullsafe operator, enums, readonly, `str_contains`), WordPress ≥ 6.0.
- Every PHP file starts with an `ABSPATH` guard (`uninstall.php`: `WP_UNINSTALL_PLUGIN`).
- Escape all output, sanitize all input, check capability and nonce on every write (see `docs/SECURITY.md`).
- No external HTTP requests (exceptions: the font library's admin-triggered, SHA-256-verified font downloads, ADR-0034; calls to a payment gateway the owner turned on, ADR-0041; Cloudflare Turnstile for held Spam Shield submissions when the owner configured it, ADR-0060), no tracking, no remote assets. No front-end libraries (Bootstrap, Font Awesome, jQuery on the front end).
- Do not translate strings on `plugins_loaded` (WordPress 6.7+ warns about early translation loading). Module metadata uses a `labels` callable for this reason.
- Prefix everything global with `optikit` / `Optikit`. Text domain `optikit`.
- Minimize dependencies; prefer WordPress core APIs.

## Adding a free module (checklist)

1. Record the request (`REQUIREMENTS.md`, `ROADMAP.md`: Planned).
2. Create `modules/<id>/module.php` (metadata) and `modules/<id>/class-<id>.php` (class extending `Optikit\Core\Module`), see `docs/MODULE_API.md`.
3. Run `php tools/build-manifest.php` (writes `modules/manifest.php`) and update the deprecated `Registry::CORE_MODULES` constant to the same list; `tools/release.sh` checks both.
4. Add it to `docs/FEATURES.md` and to `readme.txt`; regenerate `languages/optikit.pot`.
5. Run `composer check`; test on, off, settings save and a forced error (fail-safe) on a local site.
6. Mark Done, CHANGELOG, WORKLOG, version bump.

## Tests

Standing rule 9 applies; a committed test says why it exists in its file header (ADR-0017).

- `composer test:unit`: unit tests of pure classes, no WordPress needed.
- `OPTIKIT_WP_PATH=/path/to/wp composer test`: PHPUnit against a disposable local WordPress with OptiKit active.
- `OPTIKIT_WP_PATH=… OPTIKIT_URL=http://… tools/smoke.sh`: wp-cli + curl smoke test.

## Releasing

1. Write the CHANGELOG entries under `[Unreleased]` and the `= X.Y.Z =` entry in readme.txt.
2. `OPTIKIT_WP_PATH=… tools/release.sh X.Y.Z` (bump, checks, tests, assets, POT, zip, Plugin Check), commit on the branch, PR, squash-merge.
3. `tools/release.sh X.Y.Z --publish --target=<merge sha>` creates the GitHub release with the zip, on the repository of the `origin` remote (or `GITHUB_REPO`). WordPress.org SVN is deployed manually by the owner, outside this repository (no tool; ADR-0053).
