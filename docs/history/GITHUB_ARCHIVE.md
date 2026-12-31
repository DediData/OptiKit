# GitHub archive of DediData/OptiKit

Everything about the repository that lives on GitHub and not in git: pull requests (with their full descriptions and comments), issues, releases (with the name, size and SHA-256 of every asset) and repository settings. Written before the repository content was moved to another repository (ADR-0055), because a plain `git push --mirror` to a new repository keeps commits, branches and tags but not these.

- Exported: 2026-12-31T12:46:10Z, through the GitHub REST API (`api.github.com`, authenticated as a repository admin), by `export_repo.py` / `render_archive.py` (kept outside the repository).
- `main` at export: `387b3a9ec3593395f9cab21310df7740feeae3e3` (v1.16.0).
- Times are GitHub's own timestamps, ISO 8601 in UTC (`Z`).
- Text of PR descriptions and comments is kept as written (headings inside a description are moved down four levels so they stay under their PR).

## Contents

1. [Repository settings](#repository-settings)
2. [Pull requests](#pull-requests)
3. [Issues](#issues)
4. [Releases](#releases)
5. [Release asset checksums](#release-asset-checksums)

## Repository settings

| Setting | Value |
|---|---|
| Full name | DediData/OptiKit |
| Visibility | public |
| Created | 2026-12-25T17:47:05Z |
| Last push | 2026-12-31T12:13:04Z |
| Description | OptiKit - modular WordPress toolkit (free core, wordpress.org edition) |
| Homepage | (none) |
| Topics | (none) |
| Default branch | main |
| License detected by GitHub | Other (NOASSERTION); the plugin is GPLv3 (`license.txt`) |
| Features | issues on, projects on, wiki off, discussions off, Pages off |
| Merge buttons | squash on (title: COMMIT_OR_PR_TITLE, message: COMMIT_MESSAGES), merge commit on, rebase on, auto-merge off, delete branch on merge off |
| Branches on GitHub | `main` |
| Branch protection / rulesets | none (`main` is not protected; no rulesets) |
| GitHub Actions | disabled for the repository (`actions/permissions` enabled: false, REQUIREMENTS R35); registered workflows: CI (`.github/workflows/ci.yml`, removed from the tree by ADR-0006, GitHub still lists it as active) |
| Actions secrets / variables | 0 secrets, 0 variables |
| Dependabot secrets | 0 |
| Environments | 0 |
| Webhooks | none |
| Deploy keys | none |
| GitHub Pages | not configured |
| Deployments | 0 |
| Autolinks | 0 |
| Security | private vulnerability reporting off; Dependabot alerts off; secret scanning disabled, push protection disabled; security advisories: 0 |
| Collaborators | farhadsakhaei (admin) |
| Labels | bug, documentation, duplicate, enhancement, good first issue, help wanted, invalid, question, wontfix (GitHub defaults) |
| Milestones | 0 |
| Stars / forks / watchers | 0 / 0 / 0 |
| Tags | 24: v1.16.0, v1.15.0, v1.14.1, v1.14.0, v1.13.3, v1.13.2, v1.13.1, v1.13.0, v1.12.0, v1.11.0, v1.10.0, v1.9.0, v1.8.0, v1.7.0, v1.6.1, v1.6.0, v1.5.0, v1.4.0, v1.3.0, v1.2.0, v1.1.2, v1.1.1, v1.1.0, fonts-1 |

## Pull requests

23 pull requests, all merged with "Squash and merge" into `main`; their branches were deleted after the merge. The squash commit on `main` is the commit listed as "Merged as". The individual commits of a PR branch exist on GitHub only as `refs/pull/<n>/head` (not copied by a mirror push); they are listed under each PR.

| # | Title | Branch | Merged (UTC) | Merged as | Release |
|---|---|---|---|---|---|
| [#1](#pr-1) | feat: OptiKit 1.1.0 modular core with lazy-loading admin tabs | `feat/core-architecture` | 2026-12-25T18:55:10Z | `25880fda3e` | v1.1.0 |
| [#2](#pr-2) | chore: raise "Tested up to" to WordPress 7.2, version 1.1.1 | `chore/tested-up-to-7-2` | 2026-12-25T19:04:57Z | `6c01c06dea` | v1.1.1 |
| [#3](#pr-3) | fix: audit release A (settings race, tab script versions, el() hardening), version 1.1.2 | `fix/audit-release-a` | 2026-12-25T20:56:35Z | `8910632192` | v1.1.2 |
| [#4](#pr-4) | feat: release tooling, migrations, fail-safe v2, WP-CLI, import/export, Site Health, version 1.2.0 | `feat/infrastructure-1-2-0` | 2026-12-25T21:21:06Z | `a76f143507` | v1.2.0 |
| [#5](#pr-5) | feat: Module API v2 (fields, requirements, contexts, assets, manifest), version 1.3.0 | `feat/module-api-v2` | 2026-12-25T21:40:47Z | `a82b725359` | v1.3.0 |
| [#6](#pr-6) | feat: language-scoped modules, category-grouped screens, six optimization modules, version 1.4.0 | `feat/language-modules-1-4-0` | 2026-12-26T20:39:47Z | `04ef59a7b2` | v1.4.0 |
| [#7](#pr-7) | feat: Persian toolkit and developer API, version 1.5.0 | `feat/persian-toolkit-1-5-0` | 2026-12-26T21:14:37Z | `c228f31898` | v1.5.0 |
| [#8](#pr-8) | feat: language-aware font manager with bundled OFL fonts (1.6.0) | `feat/font-manager-1-6-0` | 2026-12-26T21:47:38Z | `93b8dc3e9b` | v1.6.0 |
| [#9](#pr-9) | fix: full-width admin screen and category order, version 1.6.1 | `fix/admin-full-width-category-order-1-6-1` | 2026-12-26T22:34:51Z | `bcd2e70873` | v1.6.1 |
| [#10](#pr-10) | feat: former Pro Persian modules in the free core, version 1.7.0 | `feat/free-persian-modules-1-7-0` | 2026-12-26T22:54:45Z | `187f7aee7d` | v1.7.0 |
| [#11](#pr-11) | feat: Wide Editor module and Feature layer decision (1.8.0) | `feat/wide-editor-feature-layer-1-8-0` | 2026-12-27T20:19:19Z | `43c4df6478` | v1.8.0 |
| [#12](#pr-12) | feat: on-demand font library, more Arabic-script fonts, letter-spacing reset (1.9.0) | `feat/font-library-1-9-0` | 2026-12-27T21:33:20Z | `33b8883046` | v1.9.0 |
| [#13](#pr-13) | Refund Bank Details module, plugin requirements for modules, Persian translation (1.10.0) | `feat/refund-bank-details-1-10-0` | 2026-12-27T22:16:10Z | `8fc84bd28b` | v1.10.0 |
| [#14](#pr-14) | feat: Refund Bank Details on the customer's account and refund transfer records, version 1.11.0 | `feat/refund-bank-details-account-1-11-0` | 2026-12-28T21:31:15Z | `5ebb09c57b` | v1.11.0 |
| [#15](#pr-15) | Payment Gateways, the first Feature (1.12.0) | `feat/payment-gateways-1-12-0` | 2026-12-29T09:12:10Z | `73b84be4f6` | v1.12.0 |
| [#16](#pr-16) | Scopes for languages, countries and currencies; bank driver review (1.13.0) | `feat/scopes-and-bank-review-1-13-0` | 2026-12-29T09:53:46Z | `150aa27930` | v1.13.0 |
| [#17](#pr-17) | fix: scope Payment Gateways by currency only, version 1.13.1 | `fix/currency-only-payment-scope` | 2026-12-29T10:17:59Z | `0afd3450f7` | v1.13.1 |
| [#18](#pr-18) | fix: honest Pro catalogue cards and "OptiKit Pro" branding, version 1.13.2 | `fix/planned-pro-modules` | 2026-12-29T20:06:20Z | `0b1d424c36` | v1.13.2 |
| [#19](#pr-19) | Reclassify the planned catalogue and show a compact "Coming soon" badge (1.13.3) | `fix/catalogue-coming-soon` | 2026-12-29T20:30:31Z | `949fb7df65` | v1.13.3 |
| [#20](#pr-20) | Payment Forms, the first non-WooCommerce payment consumer (1.14.0) | `feat/payment-forms-1-14-0` | 2026-12-29T20:44:41Z | `b84b625065` | v1.14.0 |
| [#21](#pr-21) | Display conversions keep HTML attributes; ZWNJ, Jalali and uninstall fixes (1.14.1) | `fix/display-conversions-and-small-fixes` | 2026-12-29T23:05:25Z | `1ad7c21147` | v1.14.1 |
| [#22](#pr-22) | Payment layer hardening after the code review (1.15.0) | `fix/payments-security-review` | 2026-12-29T23:34:40Z | `a1d92694c3` | v1.15.0 |
| [#23](#pr-23) | Test gateways hidden from customers, shared-terminal order prefix, encrypted gateway secrets, payer retention (1.16.0) | `feat/payments-test-visibility-secrets-retention` | 2026-12-31T12:11:38Z | `387b3a9ec3` | v1.16.0 |

<a id="pr-1"></a>

### PR #1: feat: OptiKit 1.1.0 modular core with lazy-loading admin tabs

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/core-architecture` → `main`; head `803c9acc6ab8579f6ad9e7e99264fa3a5930111f`
- Opened 2026-12-25T18:10:10Z; merged 2026-12-25T18:55:10Z; closed 2026-12-25T18:55:10Z
- Merged as `25880fda3e6e464e04335407b5a2a86218900c6b` (released as v1.1.0)
- Size: 4 commit(s), 74 files, +7284 / -1
- Original URL: https://github.com/DediData/OptiKit/pull/1
- Commits on the PR branch:
  - `e3d7f1d002` feat: modular core architecture (OptiKit 1.1.0)
  - `fd83ec90f4` docs: record PR number and CI result in WORKLOG
  - `720a9cabb8` docs: record owner rules R15-R25, ADR-0006 and ADR-0007 (Planned)
  - `803c9acc6a` feat: lazy-loading admin tabs, minified assets, local build and release (R15-R25)

**Description**

###### Summary

OptiKit **free core 1.1.0**: modular toolkit (each tool is a module switched on/off; modules that are off load no code), plus the owner's standing rules R15–R25 (ADR-0006, ADR-0007). Pro modules live in the private add-on `DediData/OptiKit-Pro` and appear here only as metadata (WordPress.org guidelines 5/8/11).

###### Commits
1. `feat: modular core architecture (OptiKit 1.1.0)`: module system (`Plugin` container, `Module`, `Registry`, `Settings`, fail-safe), REST, free modules Disable Emojis / Disable XML-RPC, Pro catalogue, docs system.
2. `docs: record owner rules R15-R25, ADR-0006 and ADR-0007 (Planned)`: documented before implementation.
3. `feat: lazy-loading admin tabs, minified assets, local build and release`:
   - No GitHub Actions (`.github/workflows/ci.yml` removed); all checks local.
   - Admin screen = shell with real tab links (`admin.php?page=optikit&tab=modules|settings|pro|about`), deep links, `pushState`, Back/Forward, version badge (core + Pro). Each tab = PHP data class + JS file, loaded once on first open; data via `GET optikit/v1/admin/tabs/{tab}` (plain JSON); panels only hidden/shown so unsaved input persists; per-tab Refresh. Filter `optikit_admin_tabs`.
   - Anti-XSS: DOM built only with `createElement`/`textContent`/validated `setAttribute`; no HTML strings.
   - Modern RTL-ready UI (one stylesheet with logical properties), centered table headers, `dir="ltr"` on Latin inputs, schema `format` email/url.
   - Minified CSS/JS + source maps (`tools/build-assets.sh`, esbuild via npx; sources kept), release zip `tools/build-zip.sh`.

###### Local validation (PHP 8.4, WordPress 7.2 on SQLite, headless Chromium)
- `php -l`, PHPCS (WPCS + PHPCompatibilityWP 7.4+): 0 issues; PHPStan level 8: no errors; `node --check` on all JS; anti-XSS grep clean (sources and `.min`).
- Plugin Check on the zip contents: only "Tested up to 6.9 < 7.2" (kept at 6.9 by owner choice).
- Runtime: deep link renders the right tab with only its script; first open of a tab loads exactly its `.min.js` + one REST call; re-opening loads nothing; Back/Forward work and half-typed input persists; toggle and settings save via REST; badges update across tabs; unknown tab → Modules; table headers centered; RTL checked; locked Pro card + upsell without the add-on; REST tab data 401 logged out, 404 unknown tab; `.min` enqueued, sources with `SCRIPT_DEBUG`.
- Temporary test scripts deleted; no tests committed.

_No comments, reviews or review comments._

<a id="pr-2"></a>

### PR #2: chore: raise "Tested up to" to WordPress 7.2, version 1.1.1

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `chore/tested-up-to-7-2` → `main`; head `917fead404bd2f372d58ee7d73d7074595344c8b`
- Opened 2026-12-25T19:04:54Z; merged 2026-12-25T19:04:57Z; closed 2026-12-25T19:04:57Z
- Merged as `6c01c06dea93418c89f9af6a232e9e9bdff79483` (released as v1.1.1)
- Size: 2 commit(s), 9 files, +29 / -7
- Original URL: https://github.com/DediData/OptiKit/pull/2
- Commits on the PR branch:
  - `4d433c4eb3` docs: record request to raise "Tested up to" to 7.2 (R26, Planned)
  - `917fead404` chore: raise "Tested up to" to WordPress 7.2, version 1.1.1 (R26)

**Description**

###### Summary

Raises **Tested up to** in `readme.txt` from 6.9 to **7.2** (owner-approved, R26) and releases it as PATCH version **1.1.1**.

###### Changes
- `readme.txt`: `Tested up to: 7.2`, `Stable tag: 1.1.1`, changelog entry 1.1.1.
- Version 1.1.1 in the `optikit.php` header, `OPTIKIT_VERSION`, `.phpstan/bootstrap.php`, `languages/optikit.pot` header and `CHANGELOG.md`.
- Docs: R26 recorded as Planned first (separate commit), then marked Done in `docs/REQUIREMENTS.md` and `docs/ROADMAP.md`; `docs/WORKLOG.md` and `docs/PROJECT_LOG.md` entries.

###### Local validation (no CI, ADR-0006)
- `php -l` all PHP files: OK. PHPCS (WPCS + PHPCompatibilityWP 7.4+): clean. PHPStan level 8: no errors.
- Plugin Check 2.2.0 on the built `optikit-1.1.1.zip` contents (WordPress 7.2): **No errors found** (the "Tested up to 6.9 < 7.2" error is gone).
- Smoke: active as 1.1.1 alongside OptiKit Pro 1.1.1; tab REST endpoint returns 200.

_No comments, reviews or review comments._

<a id="pr-3"></a>

### PR #3: fix: audit release A (settings race, tab script versions, el() hardening), version 1.1.2

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `fix/audit-release-a` → `main`; head `8666ba0f8cf47991a345beb5fca49ad0ed608c67`
- Opened 2026-12-25T20:50:58Z; merged 2026-12-25T20:56:35Z; closed 2026-12-25T20:56:35Z
- Merged as `89106321926223a2dc82d729a763512e562c4eae` (released as v1.1.2)
- Size: 2 commit(s), 36 files, +791 / -180
- Original URL: https://github.com/DediData/OptiKit/pull/3
- Commits on the PR branch:
  - `c6b55e524a` docs: record audit release A items as Planned (R27-R35)
  - `8666ba0f8c` fix: audit release A (settings race, tab script versions, el() hardening), version 1.1.2

**Description**

Release A of the OptiKit audit (owner-approved): fixes, version **1.1.2** (PATCH, backward-compatible).

Docs first: the first commit records R27–R35 as Planned (ADR-0005); the second implements them and marks them Done.

###### Changes
- **H1 (R27)** Settings: single delta write path (`Settings::mutate()`): lock row `optikit_lock` (`INSERT IGNORE`, 15 s TTL, stale-lock takeover), fresh read with the object cache bypassed, only the delta applied, in-memory copy synced. Legacy upgrade uses the shared service. ADR-0008.
- **H2 (R28)** Tab script URLs carry `?ver=` (core version or per-tab `version` from `optikit_admin_tabs`); https required on HTTPS screens. ADR-0009.
- **M1 (R29)** `el()` tag allowlist, denied attributes (`on*`, `style`, `srcdoc`, `srcset`), http(s)-only URL attributes, forced `rel="noopener noreferrer"` with `target`. ADR-0009.
- **M2 (R30)** REST context by URL path prefix. ADR-0010.
- **M5 (R31)** Failing tab data → REST `WP_Error` 500 / preload error with Retry. ADR-0009.
- **M6 (R32)** Symlinked add-on folders accepted (real paths + `wp_plugin_paths`). ADR-0010.
- **M9 (R33)** readme.txt discloses the 1.0.3 Meta Booster removal; changelog gaps; empty Screenshots removed.
- **Lows (R34)** script timeout + re-inject on Retry; `ctx.on()` (no listener pile-up); XML-RPC 403 early in "all" mode (ADR-0011); embed emoji styles; `optikit_capability` filter; unknown-module settings kept, `Settings::forget_module()` for add-on uninstall; stale docs fixed.
- **R35** GitHub Actions disabled in the repository settings (API, 204).

###### Local validation (no CI)
See docs/WORKLOG.md for the full record.

_No comments, reviews or review comments._

<a id="pr-4"></a>

### PR #4: feat: release tooling, migrations, fail-safe v2, WP-CLI, import/export, Site Health, version 1.2.0

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/infrastructure-1-2-0` → `main`; head `74707137ad27639d8e37124cf5c53a373f59257e`
- Opened 2026-12-25T21:13:41Z; merged 2026-12-25T21:21:06Z; closed 2026-12-25T21:21:06Z
- Merged as `a76f14350728ee75de721ae478e4a93521447d18` (released as v1.2.0)
- Size: 2 commit(s), 58 files, +5043 / -188
- Original URL: https://github.com/DediData/OptiKit/pull/4
- Commits on the PR branch:
  - `f78d256da0` docs: record release B infrastructure items as Planned (R36-R43)
  - `74707137ad` feat: release tooling, migrations, fail-safe v2, WP-CLI, import/export, Site Health, version 1.2.0

**Description**

Release B of the OptiKit audit (owner-approved): infrastructure, version **1.2.0** (MINOR, backward-compatible).

Docs first: the first commit records R36–R43 as Planned (ADR-0005); the second implements them and marks them Done.

###### Changes
- **R36** `tools/release.sh X.Y.Z [--publish] [--target=<sha>]` (ADR-0017). This release was prepared with it.
- **R37** `optikit_db_version`, ordered migration steps, module `version` + `migrate( $from )` (ADR-0012).
- **R38** Fail-safe v2: fatal-error attribution, threshold 2/10 min, file:line, `on_disable()` on auto-disable, `OPTIKIT_SAFE_MODE`, `OPTIKIT_DEBUG` (ADR-0013).
- **R39** WP-CLI `wp optikit module|faults|settings` (ADR-0016).
- **R40/R42** Tools tab: export/import (validated, dry run), keep-data switch; uninstall policy + `on_uninstall()` (ADR-0014).
- **R41** Site Health tests + debug info (ADR-0015).
- **R43** Minimal PHPUnit suite + `tools/smoke.sh`, not shipped (ADR-0017).

###### Local validation (no CI)
See docs/WORKLOG.md.

_No comments, reviews or review comments._

<a id="pr-5"></a>

### PR #5: feat: Module API v2 (fields, requirements, contexts, assets, manifest), version 1.3.0

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/module-api-v2` → `main`; head `78ca0a7a17bf9d4e28264202a51f12324d9f5a34`
- Opened 2026-12-25T21:40:36Z; merged 2026-12-25T21:40:47Z; closed 2026-12-25T21:40:47Z
- Merged as `a82b72535914b7625815164f434ad8fe0689506d` (released as v1.3.0)
- Size: 2 commit(s), 46 files, +2302 / -267
- Original URL: https://github.com/DediData/OptiKit/pull/5
- Commits on the PR branch:
  - `77c7b0a1fa` docs: record Module API v2 as Planned (R44-R50)
  - `78ca0a7a17` feat: Module API v2 (fields, requirements, contexts, assets, manifest), version 1.3.0

**Description**

Release C of the OptiKit audit (owner-approved): **Module API v2**, OptiKit **1.3.0** (MINOR, backward compatible).

Docs first: the first commit records R44–R50 as Planned; the second implements them and marks them Done.

###### Changes
- **R44 settings fields (ADR-0018):** `textarea`, `select`, `multiselect`, `list` (repeater), `color`, `url`, `email`; `section`, `show_if`, `validate` on every field; labels `help`, `placeholders`, `sections`. Errors shown under the field; nothing saved while a visible field is invalid (REST 400 `optikit_invalid_settings`, WP-CLI refuses, import reports `invalid`).
- **R45 requirements (ADR-0019):** `requires` (modules, PHP extensions, WP/PHP minimum) and `conflicts` (modules, plugins); Modules tab messages + disabled switch; 409 `optikit_requirements` / `optikit_required_by`; unmet requirements → module does not boot.
- **R46 assets:** `Module::enqueue_style()` / `enqueue_script()` (`.min` unless `SCRIPT_DEBUG`, `where`, `when`, `strategy`, `data`).
- **R47 source label:** add-ons may declare `tier` and `addon`; hook modules are Pro only by `tier` or the Pro catalogue.
- **R48 contexts (ADR-0020):** `ajax`, `cli`, `login`; 1.2 modules match exactly as before.
- **R49 manifest:** `modules/manifest.php` from `tools/build-manifest.php` (checked by `release.sh`), scan fallback; `Registry::CORE_MODULES` deprecated.
- **R50:** `docs/MODULE_API.md`, ARCHITECTURE/AGENTS/FRONTEND, `tests/ModuleApiTest.php`.

###### Local validation (no CI)
`tools/release.sh 1.3.0`: lint, PHPCS, PHPStan L8 clean; PHPUnit 14 OK; manifest check; assets no-diff; POT; Plugin Check: no errors. Runtime checks with a temporary demo add-on: see docs/WORKLOG.md.

_No comments, reviews or review comments._

<a id="pr-6"></a>

### PR #6: feat: language-scoped modules, category-grouped screens, six optimization modules, version 1.4.0

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/language-modules-1-4-0` → `main`; head `75eedfbd83e1a46c6887357a794ede07344d4526`
- Opened 2026-12-26T20:39:33Z; merged 2026-12-26T20:39:47Z; closed 2026-12-26T20:39:47Z
- Merged as `04ef59a7b24b7bb0f548e5e4c02b868a8a6fcafd` (released as v1.4.0)
- Size: 3 commit(s), 59 files, +2536 / -338
- Original URL: https://github.com/DediData/OptiKit/pull/6
- Commits on the PR branch:
  - `ddcb8a46cb` docs: record language-scoped modules and optimization modules as Planned (R51-R57)
  - `0272ff8295` docs: record category-grouped Modules and Settings tabs as Planned (R58)
  - `75eedfbd83` feat: language-scoped modules, category-grouped screens, six optimization modules (1.4.0)

**Description**

###### Summary

Version **1.4.0** of the free core.

- **Language-scoped modules** (R51, ADR-0021): module metadata `languages` (e.g. `array( 'fa' )`). A language module is shown, can be turned on and boots only when its language is the site language; the current user's admin language also counts, but only on admin screens/admin AJAX and the OptiKit screen, never for front-end, REST, cron, login or WP-CLI booting. New plugin-wide option **Show modules for all languages** (Tools tab, REST `settings/general`, `wp optikit settings general all_languages on`, export/import). Hidden modules: not listed, not booted, enabling/configuring → 409 `optikit_language_inactive`; turning off always works. Language badge on cards.
- **Category-grouped Modules and Settings tabs** (R58, ADR-0022): categories Performance, Security, Cleanup, Editor, Language & Localization, Fonts & Appearance, Developer, WooCommerce, Utilities (filter `optikit_categories`); optional `subgroup` (filter `optikit_subgroups`); per-language sub-groups in Language & Localization. Sticky category bar of real `<a href>` links with counts, search that updates counts and hides empty sections; same grouping on the Settings tab. Safe DOM via `el()` only.
- **Six free modules**: Disable Embeds (R52), Remove jQuery Migrate (R53), Heartbeat Control (R54), Hide WordPress Version (R55), Clean Head (R56), Disable Self Pingbacks (R57).
- Docs: ADR-0021, ADR-0022, MODULE_API §2.1/§2.2, ARCHITECTURE, FRONTEND, FEATURES, readme, CHANGELOG, WORKLOG, PROJECT_LOG.

###### Validation (local, no CI)

`tools/release.sh 1.4.0`: php -l, PHPCS, PHPStan level 8, PHPUnit (incl. new `LanguagesTest`), manifest check, assets no-diff, POT, zip, Plugin Check. Test site WP 7.2 (SQLite, PHP 8.4): head output per module, embed rules/404s, jQuery Migrate front/admin, Heartbeat per area in headless Chromium, language rule (en_US / fa_IR site, fa_IR admin user on en_US site, option on/off, REST 409, CLI, import), LTR and RTL screenshots of the grouped screens. Details in `docs/WORKLOG.md`.

_No comments, reviews or review comments._

<a id="pr-7"></a>

### PR #7: feat: Persian toolkit and developer API, version 1.5.0

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/persian-toolkit-1-5-0` → `main`; head `b1407ae0e74b57cc7681cd6743a73135fbd7520f`
- Opened 2026-12-26T21:14:27Z; merged 2026-12-26T21:14:37Z; closed 2026-12-26T21:14:37Z
- Merged as `c228f31898246e413365e1424ae05a1dfa5b8b32` (released as v1.5.0)
- Size: 2 commit(s), 70 files, +4493 / -67
- Original URL: https://github.com/DediData/OptiKit/pull/7
- Commits on the PR branch:
  - `33892282d9` docs: record the Persian toolkit as Planned (R59-R69)
  - `b1407ae0e7` feat: Persian toolkit modules, Jalali engine and developer API (1.5.0)

**Description**

###### Summary
Version 1.5.0: Persian toolkit (R59–R69).

- Jalali engine (`Optikit\I18n\Jalali`, exact algorithm, timezone-correct), digits/letters + HTML text-node walker, shared display-hook whitelist; global `optikit_*` developer functions and filters; `docs/DEVELOPER_API.md` (ADR-0023).
- Free modules (language `fa`, display layer only, ADR-0024): Jalali Dates (incl. WP 6.9+ Post Date block), Jalali Month Filters (posts, media list + grid), Jalali Archives (block + widget, `?optikit_jmonth=` noindex), Persian Digits, Latin Digits in Forms, Persian Letters (display + search), Jalali Date Picker (block editor slot, classic box, Quick Edit; writes core's Gregorian fields, ADR-0025).
- Left-to-Right Text Tab for RTL admin languages (pseudo-language `rtl`).
- Module metadata `docs_url` (Documentation link on cards).
- 15 Pro catalogue cards (metadata only).
- Docs: ADR-0023…0025, MODULE_API, ARCHITECTURE, AGENTS, FEATURES, REQUIREMENTS/ROADMAP Done, readme, CHANGELOG, WORKLOG, PROJECT_LOG.

###### Validation (local, no CI)
`tools/release.sh 1.5.0`: lint, PHPCS, PHPStan L8, PHPUnit 16/16, manifest, assets no-diff, POT, zip (252,077 B), Plugin Check: no errors. Site tests (WP 7.2, fa_IR, Asia/Tehran) and headless-Chromium picker tests: see docs/WORKLOG.md.

_No comments, reviews or review comments._

<a id="pr-8"></a>

### PR #8: feat: language-aware font manager with bundled OFL fonts (1.6.0)

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/font-manager-1-6-0` → `main`; head `13c2649b5ab4b455c9efea3500f672094abc758b`
- Opened 2026-12-26T21:47:26Z; merged 2026-12-26T21:47:38Z; closed 2026-12-26T21:47:38Z
- Merged as `93b8dc3e9bd31c8ec2aa0367a17ddcdd9397367b` (released as v1.6.0)
- Size: 2 commit(s), 79 files, +2632 / -37
- Original URL: https://github.com/DediData/OptiKit/pull/8
- Commits on the PR branch:
  - `85b2abe493` docs: record font manager requirements R70-R71 (planned)
  - `13c2649b5a` feat: language-aware font manager with bundled OFL fonts (1.6.0)

**Description**

###### Summary
Version 1.6.0: language-aware font manager (R70, R71).

- `Optikit\Fonts`: generated `Catalogue` (faces, weight ranges, `unicode-range`, SHA-256), `Files`, `Manager` (one stack per area; admin screens with `:where()` + `!important` excluding Dashicons/icon fonts and code; block editor canvas styles; TinyMCE `content_style`; optional front end; block-theme font families via `wp_theme_json_data_theme`), `Font_Module` base.
- Modules (Fonts & Appearance): Fonts (Latin/Greek/Cyrillic, every language), Arabic-Script Fonts (pseudo-language `arab`), Hebrew Fonts (`hebr`).
- Twelve SIL OFL fonts bundled in `assets/fonts/<slug>/` with `OFL.txt` (ADR-0026: bundling chosen; Plugin Check flags CDN URLs as offloading even for admin-time downloads). Generator `tools/build-font-catalogue.php` (dev only).
- Docs: ADR-0026, ADR-0027, `docs/FONTS.md`, MODULE_API (pseudo-languages), AGENTS, ARCHITECTURE, FEATURES, REQUIREMENTS/ROADMAP Done, readme (fonts and licenses), CHANGELOG, WORKLOG, PROJECT_LOG.

###### Validation (local, no CI)
lint, PHPCS, PHPStan L8, PHPUnit 16/16, manifest, assets no-diff, POT, zip 1,652,924 B, Plugin Check: no errors. Site and headless-Chromium checks in docs/WORKLOG.md.

_No comments, reviews or review comments._

<a id="pr-9"></a>

### PR #9: fix: full-width admin screen and category order, version 1.6.1

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `fix/admin-full-width-category-order-1-6-1` → `main`; head `ff93388d7ec0ff39c011f87bf0cf299075094d0f`
- Opened 2026-12-26T22:34:42Z; merged 2026-12-26T22:34:51Z; closed 2026-12-26T22:34:51Z
- Merged as `bcd2e70873121bc2caadef2ff57f6e16ad2d05ff` (released as v1.6.1)
- Size: 2 commit(s), 18 files, +122 / -43
- Original URL: https://github.com/DediData/OptiKit/pull/9
- Commits on the PR branch:
  - `41099ce55a` docs: plan full-width admin screen and category order (R72, R73, ADR-0028)
  - `ff93388d7e` fix: full-width admin screen and category order, version 1.6.1

**Description**

###### Summary
Version 1.6.1: owner requests R72 and R73 (2026-12-27).

- **Full-width admin screen (R72):** `.optikit` has no maximum width anymore. Card grids use `minmax(min(100%, var(--optikit-card-min)), 1fr)` so wide screens get more columns (5 module columns / 4 settings columns at 1920px) and phones one full-width column; slightly larger minimum card widths from 2200px. Settings cards align to the top. Only running text keeps a readable measure (75ch).
- **Category order (R73, ADR-0028):** Performance, Security, Cleanup, Editor, Fonts & Appearance, WooCommerce, Developer, Utilities, Language & Localization last. Add-on categories are inserted before Language & Localization. Same order on Modules, Settings and Pro tabs.

Docs first (commit 1: R72/R73 Planned + ADR-0028), then implementation and docs updates (FRONTEND, MODULE_API, ARCHITECTURE, CHANGELOG, WORKLOG, PROJECT_LOG, readme).

###### Validation (local, no CI)
- `tools/release.sh 1.6.1`: php -l, PHPCS, PHPStan L8, PHPUnit 16/16, manifest, assets no-diff, POT, zip (1,654,172 B), Plugin Check: no errors.
- Headless Chromium 1920×1080: container 1703px (was 1280px); LTR (en_US) and RTL (fa_IR) screenshots of Modules and Settings; phone 390px: one column, no horizontal scroll, LTR and RTL.

_No comments, reviews or review comments._

<a id="pr-10"></a>

### PR #10: feat: former Pro Persian modules in the free core, version 1.7.0

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/free-persian-modules-1-7-0` → `main`; head `1c81a41b55e053ea68baf033bc28262758d9a7ac`
- Opened 2026-12-26T22:54:35Z; merged 2026-12-26T22:54:45Z; closed 2026-12-26T22:54:45Z
- Merged as `187f7aee7d5aadf9e8465f50aa3fab52f75d2794` (released as v1.7.0)
- Size: 2 commit(s), 45 files, +2519 / -238
- Original URL: https://github.com/DediData/OptiKit/pull/10
- Commits on the PR branch:
  - `56e179f626` docs: plan former Pro Persian modules in the free core (R74-R80, ADR-0029-0031)
  - `1c81a41b55` feat: former Pro Persian modules in the free core, version 1.7.0

**Description**

###### Summary
Version 1.7.0: owner request of 2026-12-27 to make the Persian Pro modules free (R74–R79; WooCommerce modules follow in 1.8.0, R80).

- **Persian Date (Jalali) shortcode** moved from OptiKit Pro (R74, ADR-0029): same id `persian-date`, schema and `[optikit_jalali_date]` attributes/output, so Pro users keep the on/off state and settings with no data migration; formatting now uses the core Jalali engine (ICU pattern → PHP letters). `Registry::FORMER_PRO_MODULES`: an older Pro that still registers a moved id is ignored silently.
- **Dual Dates** (R75): Gregorian date next to Jalali Dates' output via the new filter `optikit_jalali_display_date`.
- **Jalali Archive Addresses** (R76, ADR-0030): `/1405/`, `/1405/10/`, `/1405/10/04/` (+ `/page/N/`, optional prefix) via rewrite rules and query vars → `date_query` on local `post_date` (exact leap years), 404 for impossible dates, one canonical address (301), Yoast/Rank Math canonicals, old `?optikit_jmonth=` links 301, rules rebuilt on enable/disable/prefix change.
- **Jalali Calendar Widget** (R77, ADR-0030): block `optikit/jalali-calendar` + classic widget, one cached grouped query per month, escaped output.
- **Persian Digits in Formatted Numbers** (R78, ADR-0031): `number_format_i18n` on front-end page views only; admin opt-in; risk documented.
- **Persian Half-Space (ZWNJ) Fixer** (R79, ADR-0031): display-only, conservative rules, text nodes only.
- Shared `Jalali_Urls` / `Jalali_Listing`; six locked Pro cards removed.

Docs first (commit 1: R74–R80 Planned + ADR-0029…0031), then implementation and docs.

###### Validation (local, no CI)
`tools/release.sh 1.7.0`: lint, PHPCS, PHPStan L8, PHPUnit 16/16, manifest, assets, POT, zip 1,687,453 B, Plugin Check: no errors. Runtime checks on WP 7.2 (fa_IR, Asia/Tehran, pretty permalinks) are listed in `docs/WORKLOG.md` (leap-year/Esfand boundaries, 404s, redirects, prefix change without manual flush, display-only conversions not in REST/feeds/attributes, Pro 1.1.5 coexistence without notices).

_No comments, reviews or review comments._

<a id="pr-11"></a>

### PR #11: feat: Wide Editor module and Feature layer decision (1.8.0)

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/wide-editor-feature-layer-1-8-0` → `main`; head `f6eee2e0831122de564abc47cee566722c46a958`
- Opened 2026-12-27T20:19:07Z; merged 2026-12-27T20:19:19Z; closed 2026-12-27T20:19:19Z
- Merged as `43c4df6478aa540ea1f999088e0f6400c4e7b274` (released as v1.8.0)
- Size: 2 commit(s), 21 files, +555 / -17
- Original URL: https://github.com/DediData/OptiKit/pull/11
- Commits on the PR branch:
  - `7263b57fc9` docs: plan Wide Editor module (R81) and the Feature layer (R82); put WooCommerce modules (R80) on hold
  - `f6eee2e083` feat: Wide Editor module and Feature layer decision (1.8.0)

**Description**

###### Summary
- New free module **Wide Editor** (category Editor, all languages, off by default): content width of the block editor canvas for posts/pages/CPTs (theme default / custom px·%·rem / full width) and optionally the classic editor. Editor styles only (`block_editor_settings_all` for `core/edit-post`, TinyMCE `content_style`); front end, REST and the Site Editor are untouched; wide blocks stay at least the theme's wide width (R81, ADR-0032).
- `Optikit\Core\Css::length()`: strict CSS length validation used on save and on output.
- **ADR-0033 Feature layer** (owner rule 2026-12-27: "Not everything in OptiKit must be a module…"): design for components with their own screens, capabilities, REST routes and data; AGENTS.md, ARCHITECTURE.md, MODULE_API.md updated. Docs only (R82).
- WooCommerce modules (R80) put on hold pending the owner's review.

###### Validation (local, no CI)
`tools/release.sh 1.8.0`: lint, PHPCS, PHPStan L8 clean, PHPUnit 16/16, manifest, assets, POT, zip 1,692,488 B, Plugin Check no errors. Browser checks (WP 7.2, headless Chromium) in LTR and RTL with block theme Ipsum and classic theme Twenty Twenty-One, classic editor, Site Editor unchanged, front end byte-identical; see docs/WORKLOG.md.

_No comments, reviews or review comments._

<a id="pr-12"></a>

### PR #12: feat: on-demand font library, more Arabic-script fonts, letter-spacing reset (1.9.0)

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/font-library-1-9-0` → `main`; head `2738bf941fe02b4f69d2bd1cd6a5349ea40bc9a0`
- Opened 2026-12-27T21:33:09Z; merged 2026-12-27T21:33:20Z; closed 2026-12-27T21:33:20Z
- Merged as `33b8883046cee405bf37e8adf387db4ed79c8972` (released as v1.9.0)
- Size: 3 commit(s), 97 files, +3411 / -1388
- Original URL: https://github.com/DediData/OptiKit/pull/12
- Commits on the PR branch:
  - `8f97e81a3a` docs: record font library requests (R83-R86) as planned
  - `97779deb91` feat: on-demand font library, more Arabic-script fonts, letter-spacing reset (1.9.0)
  - `2738bf941f` fix: font previews override the admin font; busy installs are not recorded as errors; real-download verification in docs

**Description**

###### Font library, more Arabic-script fonts, letter-spacing reset — 1.9.0

Owner requests of 2026-12-28 (R83–R86). Docs first (commit 1: R84–R86 Planned), implementation in the following commits.

###### What
- **On-demand font library (ADR-0034, supersedes ADR-0026).** Only Vazirmatn is bundled. Every other catalogue font is downloaded from the release [`fonts-1`](https://github.com/DediData/OptiKit/releases/tag/fonts-1) (75 assets, byte-identical upstream WOFF2 + licence files, not marked latest) when a font module is saved/turned on with it, from the new **Fonts** tab (Install/Repair/Delete, preview, size, used by; fonts in use cannot be deleted), via `wp optikit font install`, or via WP-Cron after updates/imports. Every file: HTTPS via `wp_safe_remote_get` (30 s, 5 redirects, size-limited), size + SHA-256 pinned in `src/Fonts/Catalogue.php`, `wOF2` signature; WP_Filesystem (direct only), staging folder + atomic swap into `uploads/optikit-fonts/<slug>/`, lock, strict slug/file patterns, real-path checks; `DISALLOW_FILE_MODS` respected; REST `optikit/v1/fonts` (capability + nonce). Fallback to Vazirmatn/system fonts while a selected font is missing; 1.9.0 migration schedules re-downloads. Uninstall removes the folder unless data is kept. readme: External services.
- **Fonts (R84):** + Estedad, Sahel, Samim, Shabnam, Mikhak, IBM Plex Sans Arabic, Markazi Text, Parastoo (OFL; Persian coverage checked). Yekan and non-free fonts not added (docs/FONTS.md lists licences, sources and rejected fonts).
- **Letter-spacing reset (R85, ADR-0035):** Arabic-Script Fonts `letter_spacing` (default on), `:lang()`-scoped, plus editor canvases on Arabic-script sites.
- Build tool rewritten (`tools/build-font-catalogue.php`, `tools/font-sources.sha256`); `optikit_module_saved_notices` filter + `notices` in `POST /modules/{id}`; WP-CLI `wp optikit font`; `tests/FontInstallerTest.php`.

###### Checks (local; no CI)
`tools/release.sh 1.9.0`: lint, PHPCS, PHPStan L8 no errors, PHPUnit 20/20, manifest, assets, POT, Plugin Check no errors. **Zip 1,692,488 B → 390,254 B.** Browser (headless Chromium, fa RTL + en LTR, desktop + mobile), update from 1.8.0 with fonts selected, corrupted/failed downloads, in-use deletion, real downloads of all 19 fonts from `fonts-1` — details in docs/WORKLOG.md.

_No comments, reviews or review comments._

<a id="pr-13"></a>

### PR #13: Refund Bank Details module, plugin requirements for modules, Persian translation (1.10.0)

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/refund-bank-details-1-10-0` → `main`; head `24c963b9d069b0470ac5c4086b7e52f4a4362a0f`
- Opened 2026-12-27T22:16:01Z; merged 2026-12-27T22:16:10Z; closed 2026-12-27T22:16:10Z
- Merged as `8fc84bd28ba3103516fd5437970a5b9c6ec1f279` (released as v1.10.0)
- Size: 2 commit(s), 44 files, +4580 / -139
- Original URL: https://github.com/DediData/OptiKit/pull/13
- Commits on the PR branch:
  - `a8acafb009` docs: record Refund Bank Details and Persian translation requests (R87-R88) as planned
  - `24c963b9d0` feat: Refund Bank Details module, plugin requirements for modules, Persian translation (1.10.0)

**Description**

###### Refund Bank Details, module plugin requirements, Persian translation — 1.10.0

Owner requests of 2026-12-28 (R87, R88). Docs first (commit 1: R87–R88 Planned), implementation in the following commit.

###### What
- **Refund Bank Details (R87, ADR-0037)** — free module, category WooCommerce, Persian sites. Account holder and Sheba (on by default) and Shetab card number (off by default), each required/optional/off, custom labels. Classic checkout (billing fields) and block checkout (Additional Checkout Fields API; WooCommerce's copies removed at placement). Persian/Arabic digits normalized, Sheba ISO 7064 mod-97 and card Luhn checks. Order meta `_optikit_refund_holder|sheba|card` through the WooCommerce CRUD (HPOS and legacy). Masked (last 4) on the thank-you page, My Account and e-mails (or hidden in e-mails); full and editable on the admin order screen for `manage_woocommerce`; optional My Account editing. Privacy exporter/eraser, `woocommerce_privacy_remove_order_personal_data`, suggested privacy-policy text; automatic erasure when refunded or N days (default 90) after Completed/Refunded/Cancelled by a batched daily cron.
- **Module requirement `requires.plugins` (ADR-0036)** — a module whose plugin is inactive is hidden like an inactive-language module (409 `optikit_plugin_inactive`, import report `plugin`); an older version is an unmet requirement. Filter `optikit_plugin_version`.
- `Optikit\I18n\Iran_Bank` (normalize, validate, format, mask).
- **Persian (fa_IR) translation (R88, ADR-0038)** of every string in `languages/`, used when no WordPress.org language pack is installed; `tools/release.sh` merges it with the POT.
- HPOS and Cart/Checkout blocks compatibility declared; `php-stubs/woocommerce-stubs` for PHPStan.

###### Checks (local; no CI)
`tools/release.sh 1.10.0`: lint, PHPCS, PHPStan, PHPUnit (incl. `tests/IranBankTest.php` and the required-plugin case), manifest, assets, POT, Plugin Check clean. End-to-end browser tests on classic and block checkout, LTR and RTL (details in docs/WORKLOG.md). **Zip 459,315 B.**

_No comments, reviews or review comments._

<a id="pr-14"></a>

### PR #14: feat: Refund Bank Details on the customer's account and refund transfer records, version 1.11.0

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/refund-bank-details-account-1-11-0` → `main`; head `c6d5e1266891a3c7cf448bcc6d9af27898ae9750`
- Opened 2026-12-28T21:31:06Z; merged 2026-12-28T21:31:15Z; closed 2026-12-28T21:31:15Z
- Merged as `5ebb09c57b9196e279beb484be60faa4c7fb8472` (released as v1.11.0)
- Size: 1 commit(s), 30 files, +2807 / -742
- Original URL: https://github.com/DediData/OptiKit/pull/14
- Commits on the PR branch:
  - `c6d5e12668` feat: Refund Bank Details on the customer's account and refund transfer records, version 1.11.0

**Description**

###### Summary

OptiKit core **1.11.0**: Refund Bank Details module 2.0.0 after the owner's answers (R89, ADR-0039, supersedes ADR-0037 for storage, editing and retention).

###### Changes
- **Storage:** registered customers' holder/Sheba/card only as user meta (never on their orders); guests' as order meta through the WooCommerce CRUD (HPOS and legacy); a guest who creates an account at checkout gets them on the new account.
- **My Account › Refund bank details** (masked summary, change, remove; own nonce); logged-in checkout shows a masked summary with a "change" option; setting `checkout` = Required / Optional / Hidden.
- **Admin:** order screen box (current account or guest details, full + copy for `manage_woocommerce`, masked read-only for others, guest details editable), user profile section for managers.
- **Refund transfer records** (`_optikit_refund_transfers` on the order): amount, transfer date (Jalali entry and display with Persian digits for Persian locales, stored Gregorian), destination snapshot, bank reference, note. From WooCommerce's refund panel ("Record the bank transfer of this refund" ticked by default whenever bank details exist — owner 2026-12-29) or "Record bank refund"; deletable; private order notes. Typed "Another account…" destinations must be a valid Sheba or card (browser, before WooCommerce refunds, and server). Amounts read "120,000 تومان" in RTL. Customers see one masked line per transfer (order page, thank-you, e-mails; setting `records`).
- **No automatic erasure:** `erase`, `erase_days`, `account_edit` and the daily cron removed. Privacy exporter/eraser cover account details, guest orders and records (records kept, numbers masked, holder removed).
- **Migration** 1.10.0 → 2.0.0: registered customers' order copies move to the account (batched); guest orders keep theirs.
- My Account endpoint self-check: rewrite rules rebuilt when they lack the endpoint (no 404 after a language/visibility change).
- fa_IR translation complete; docs: ADR-0039, DECISIONS, REQUIREMENTS R89 Done, ROADMAP, FEATURES, SECURITY, ARCHITECTURE, FONTS, CHANGELOG, readme (1.11.0 changelog + upgrade notice), WORKLOG, PROJECT_LOG.

###### Local validation (no CI)
- `tools/release.sh 1.11.0`: php -l, PHPCS, PHPStan L8 no errors; PHPUnit 25/25; manifest; assets unchanged; POT; fa_IR 0 untranslated; zip 492,581 B; Plugin Check: no errors.
- Browser E2E (WP 7.2 / SQLite, WooCommerce 11.4.1, headless Chromium, fa_IR RTL + en_US LTR): admin box and records (Jalali dates, RTL amounts, invalid destination refused client- and server-side, delete), refund panel (default tick, invalid destination stops the refund, record linked to the refund), user without `manage_woocommerce` (masked, no actions, ajax 403), customer order view + e-mails masked, privacy export/erase, profile save + invalid, guest creating an account at block checkout, legacy (non-HPOS) storage, Hidden setting (block + classic), LTR screenshots.

_No comments, reviews or review comments._

<a id="pr-15"></a>

### PR #15: Payment Gateways, the first Feature (1.12.0)

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/payment-gateways-1-12-0` → `main`; head `f209dbe788aba38e081aea4ced09b4480044eabb`
- Opened 2026-12-29T09:12:00Z; merged 2026-12-29T09:12:10Z; closed 2026-12-29T09:12:10Z
- Merged as `73b84be4f6f1b6346a50916c07e56679470eb628` (released as v1.12.0)
- Size: 1 commit(s), 72 files, +7455 / -93
- Original URL: https://github.com/DediData/OptiKit/pull/15
- Commits on the PR branch:
  - `f209dbe788` Payment Gateways, the first Feature (1.12.0)

**Description**

###### Summary

OptiKit core **1.12.0**: the first Feature (ADR-0033), **Payment Gateways** (R90–R92), and the Feature layer it needs (R91).

###### Feature layer (ADR-0040, docs/FEATURE_API.md)
- `Core\Feature`, `Core\Feature_Registry` (`features/<id>/feature.php`, `features/manifest.php` built/checked by `tools/build-manifest.php`, state in `optikit_settings['features']`, capabilities `optikit_<id>_<action>` granted on `user_has_cap` from base capabilities — no role writes, schema versions in `optikit_feature_versions`, migrate before enable, uninstall).
- Features tab on the OptiKit screen; each enabled Feature gets `admin.php?page=optikit-<id>` with the same shell and `admin.js` (real tab links, lazy screens from `GET optikit/v1/<id>/screens/<screen>`).
- `tools/build-assets.sh`/`release.sh` cover `features/*/assets`.

###### Payment Gateways (ADR-0041, ADR-0042, ADR-0043, docs/PAYMENTS.md)
- Generic layer independent of WooCommerce: tables `optikit_payments` / `optikit_payment_logs`, request → redirect (GET or POST form page) → public REST callback `optikit/v1/payments/callback/<id>/<state token>` → server-side verify with stored values, once (conditional UPDATE lock), amount and bank-receipt checks, consumer callbacks, actions `optikit_payment_paid|failed`, filter `optikit_payment_gateways`, `optikit_payments()` + consumer API for future forms.
- Drivers from official docs: Zarinpal REST v4 (+ sandbox), Zibal v1 (+ test merchant), Bank Mellat SOAP via hand-built envelopes (`wp_remote_post`, no nusoap/ext-soap), Saman SEP token REST (+ reverse on amount mismatch), Pasargad PEP "Dorsa" REST (confirm, inquiry). All free.
- Secrets in non-autoloaded `optikit_payments_gateways`, masked in UI/REST; timeouts, sslverify, no redirects; XML with LIBXML_NONET.
- WooCommerce: payment methods `optikit_<gateway>` (classic + block checkout, HPOS CRUD, notes, IRR/IRT/IRHR/IRHT).
- Screens: Gateways (switch, fields, test mode, "Not live-tested" badge) and Transactions (filters, pagination, details + log, "Check again").
- readme: Features section, External services per gateway (endpoints, data sent, terms/privacy links), changelog + upgrade notice. fa_IR complete.

###### Local validation (no CI)
- `tools/release.sh 1.12.0`: php -l, PHPCS, PHPStan L8 no errors; PHPUnit 34/34 (213 assertions, new `PaymentsTest` 9 tests with mocked HTTP for all five drivers); manifests; assets unchanged; POT; fa_IR 0 untranslated; zip 587,347 B; Plugin Check: no errors.
- Browser E2E (WP 7.2 / SQLite, WooCommerce 11.4.1 HPOS, IRT store, headless Chromium): classic checkout + Zarinpal sandbox success and cancel; block checkout + Zibal test merchant success / failed / cancel; block checkout + Zarinpal success; forged `Status=OK` callback → verify -51 → order failed (3 repeats → one verify); tampered Authority (another paid payment) → stored authority verified → failed; wrong state key → 404; double callback GET/POST → 302 to order-received, single verify; admin screens LTR + RTL (fa_IR).
- Mellat, Saman, Pasargad: mocked only (need a terminal and an Iranian IP), marked "Not live-tested".

_No comments, reviews or review comments._

<a id="pr-16"></a>

### PR #16: Scopes for languages, countries and currencies; bank driver review (1.13.0)

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/scopes-and-bank-review-1-13-0` → `main`; head `b11e7727daf5f7923b6fe48e28626424c3c5a1cc`
- Opened 2026-12-29T09:53:36Z; merged 2026-12-29T09:53:46Z; closed 2026-12-29T09:53:46Z
- Merged as `150aa27930d0a1a4f8afa6590682c81a1c60d2ac` (released as v1.13.0)
- Size: 1 commit(s), 51 files, +1564 / -436
- Original URL: https://github.com/DediData/OptiKit/pull/16
- Commits on the PR branch:
  - `b11e7727da` Scopes for languages, countries and currencies; bank driver review (1.13.0)

**Description**

###### Summary

Version **1.13.0**: the owner's global scope rule and a review of the bank gateway drivers.

###### Scopes (R93–R95, ADR-0044)
- Owner rule (2026-12-29): anything tied to a specific language, country or currency is shown and booted only when that language/country/currency is active; the only exception is the global "Show all items" option.
- New `Optikit\Core\Scope`: metadata `languages`, `countries`, `currencies` for modules and Features; context = site language (+ the user's admin language on admin screens/AJAX), WooCommerce store country and currency (country falls back to the site language's region without WooCommerce), filter `optikit_scope_context`. Every declared dimension must match (OR inside a dimension); unknown context does not match.
- Features: scope + `consumers` (filter `optikit_feature_consumers`). Unavailable Features have no card (the Features tab is left out when none is available), no menu, no routes, no capabilities and do not boot; enabling answers 409.
- Payment Gateways: `countries: IR`, `currencies: IRR, IRT, IRHR, IRHT`, consumer `woocommerce`. Refund Bank Details: `countries: IR`.
- "Show modules for all languages" → **"Show all items"** (`general.show_all`), value migrated, `all_languages` alias kept in REST/CLI/import.

###### Bank driver review (R96, ADR-0045)
- Mellat: failed verify (or inquiry) → bpReversalRequest; result codes explained in the log.
- Saman: ResultCode 2 without TransactionDetail → pending (never failed); answer for another RefNum ignored.
- Pasargad: inquiry status 2/13034 → pending; confirmed sale with a different amount → reverse-transactions + failed.
- Still marked "Not live-tested".

###### Owner answers (R97)
No bank terms/privacy URLs needed; WooCommerce's own toggle stays ignored; Zibal test-merchant quirk documented.

###### Validation (local; no CI)
`tools/release.sh 1.13.0`: php -l, PHPCS, PHPStan L8, PHPUnit, manifest, assets no-diff, POT + fa_IR (0 untranslated), zip, Plugin Check. Browser/CLI checks on the test site: en_US without WooCommerce → no Features tab/menu; USD store → hidden; IR + IRT → card with badges, menu, gateways at checkout; Features and Tools tabs LTR + RTL.

_No comments, reviews or review comments._

<a id="pr-17"></a>

### PR #17: fix: scope Payment Gateways by currency only, version 1.13.1

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `fix/currency-only-payment-scope` → `main`; head `8c84d40dd05baf84658acc4a5e8e3cb6ef813c83`
- Opened 2026-12-29T10:17:49Z; merged 2026-12-29T10:17:59Z; closed 2026-12-29T10:17:59Z
- Merged as `0afd3450f7f228089659b1166aeb27665eae4a37` (released as v1.13.1)
- Size: 1 commit(s), 20 files, +157 / -92
- Original URL: https://github.com/DediData/OptiKit/pull/17
- Commits on the PR branch:
  - `8c84d40dd0` fix: scope Payment Gateways by currency only, version 1.13.1

**Description**

###### What
- **Payment Gateways** is scoped by the store currency only (`IRR`, `IRT`, `IRHR`, `IRHT`); the `countries: IR` requirement is removed. It still needs a consumer (WooCommerce or a registered form plugin). (R98)
- **Refund Bank Details** is back to its pre-1.13.0 scope: `languages: fa` only, whatever the store country, so existing users don't lose it. (R99)
- Readme: FAQ, feature list, 1.13.1 changelog and upgrade notice; the 1.13.0 upgrade notice no longer tells Iranian stores to set the store country to Iran.
- Docs: ADR-0046 (amends ADR-0044 §7), DECISIONS, REQUIREMENTS R98/R99, ROADMAP, CHANGELOG, WORKLOG, PROJECT_LOG, FEATURES, PAYMENTS (consumer example no longer adds a country), AGENTS.md.
- Version 1.13.1.

###### Why
Owner decision 2026-12-29 13:38: "someone may sell in toman from another country".

###### Validation (local; no CI)
- `tools/release.sh 1.13.1`: PHP lint, PHPCS, PHPStan L8, PHPUnit 36/36 (Payments test: toman consumer + store country US => available; USD store in Iran => hidden), manifest, assets no-diff, POT, fa_IR 0 untranslated, zip + Plugin Check no errors.
- Browser (headless Chromium, WooCommerce 11.4.1, en_US): store currency IRT + store country US => Payment Gateways card (badge `IRR · IRT · IRHR · IRHT`, no country badge) and menu shown; USD => hidden, no menu.
- `wp optikit module list --all`: refund-bank-details scope `fa`.

###### Not changed
- Future item kept: unique receipt index for SEP RefNum reuse at the same moment (ADR-0045).

_No comments, reviews or review comments._

<a id="pr-18"></a>

### PR #18: fix: honest Pro catalogue cards and "OptiKit Pro" branding, version 1.13.2

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `fix/planned-pro-modules` → `main`; head `a6a195c06754f011cf85f490c282c424edcc3efa`
- Opened 2026-12-29T20:06:10Z; merged 2026-12-29T20:06:20Z; closed 2026-12-29T20:06:20Z
- Merged as `0b1d424c361126f11ae5be8234344697ca244370` (released as v1.13.2)
- Size: 2 commit(s), 34 files, +471 / -227
- Original URL: https://github.com/DediData/OptiKit/pull/18
- Commits on the PR branch:
  - `8ae02d32cb` fix: honest Pro catalogue cards ("Coming soon"), version 1.13.2
  - `a6a195c067` feat: one menu branded "OptiKit Pro" while the add-on is active (ADR-0049)

**Description**

###### Why
Owner reports (2026-12-29): (1) "I installed the optikit-pro plugin but the Pro modules are still disabled/locked!" (2) with OptiKit Pro active the menu still reads "OptiKit".

###### Root cause
- Every entry of the Pro catalogue (`pro-modules.php`, 10 entries) is a **planned** module: no OptiKit Pro version implements any of them. OptiKit Pro has registered no module since 1.2.0 (`OptikitPro\Addon::MODULES` is empty; Persian Date moved to the core in 1.7.0). A card unlocks only when the add-on registers the same id, so nothing could ever unlock, while the cards said "Available in OptiKit Pro" and the Pro tab said "Pro modules are listed below … where you turn them on".
- Pro detection works (`OPTIKIT_PRO_VERSION`, header already showed "Pro v1.4.0"); the core simply never branded the menu/title and kept showing teasers next to an active Pro.
- Not the cause (checked): `optikit_register_modules`, load order, folder/slug, `Requires Plugins`, scope rules (ADR-0044/0046), Pro 1.3.0/1.4.0 licensing/updater (license gate only matters once Pro ships modules).

###### What (R103 ADR-0048, R104 ADR-0049)
- `pro-modules.php`: `status => planned` on all entries; `Registry::locked_pro_modules()` adds `status` and `lock` (`planned` / `addon` / `pro`), `Registry::lock_reason()`.
- Without Pro: planned cards say "Coming soon to OptiKit Pro" (clock icon, no Upgrade link); Pro tab status "Coming soon"; the Pro notice only appears for available Pro modules and no longer mentions the (free) Jalali date.
- With Pro active: ONE menu labelled **"OptiKit Pro"** (menu, page title, header h1, Pro version badge); no locked/"Coming soon" cards, teasers, notice or "Learn about" button; Pro tab says this Pro version adds no module yet. `Plugin::pro_active()` (filter `optikit_pro_active`), `Plugin::brand_name()`.
- REST 403 `optikit_pro_planned`; WP-CLI status `planned` and clearer errors.
- fa_IR strings, docs, RestTest assertion for planned refusals. Version 1.13.2.

###### Validation (local, no CI)
tools/release.sh 1.13.2: php -l, PHPCS, PHPStan, PHPUnit 36 (243 assertions, 1 skipped font test), manifest, assets no-diff, POT, fa_IR 0 untranslated, zip + Plugin Check no errors. Browser on a site installed from the release zips (OptiKit Pro 1.4.0): en_US (LTR) and fa_IR (RTL) with Pro: menu/title/h1 "OptiKit Pro", "Pro v1.4.0" badge, 0 locked cards, 0 upgrade links, no notices; without Pro: menu "OptiKit", 10 "Coming soon" cards, no Upgrade link on them, no notice.

_No comments, reviews or review comments._

<a id="pr-19"></a>

### PR #19: Reclassify the planned catalogue and show a compact "Coming soon" badge (1.13.3)

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `fix/catalogue-coming-soon` → `main`; head `8eb4d16a772f24fe5b3a36206d97e9b42a7f9d1c`
- Opened 2026-12-29T20:30:21Z; merged 2026-12-29T20:30:31Z; closed 2026-12-29T20:30:31Z
- Merged as `949fb7df65b318fb968804c050da94d8947cc11a` (released as v1.13.3)
- Size: 1 commit(s), 38 files, +545 / -320
- Original URL: https://github.com/DediData/OptiKit/pull/19
- Commits on the PR branch:
  - `8eb4d16a77` Reclassify the planned catalogue and show a compact "Coming soon" badge (1.13.3)

**Description**

Reclassify the planned catalogue and show a compact "Coming soon" badge (1.13.3)

- planned-modules.php: six planned FREE modules (Normalize Existing Content,
  WooCommerce Persian Prices and E-mails, WooCommerce Jalali Date Pickers,
  Iran Mobile and Postcode Validation, Iran Provinces and Cities, Rank Math
  Toman Schema Fix); pro-modules.php keeps four planned Pro modules.
- Registry::planned_modules(); Modules tab cards with a compact "Coming soon"
  badge (fa: به‌زودی) for every not-built item, no long text, no upgrade link;
  planned Pro items also listed while OptiKit Pro is active.
- REST 403 optikit_module_planned, WP-CLI status planned.
- Docs: R105, R106, ADR-0050 (amends 0048, 0049, 0029), MODULE_API, FEATURES,
  ARCHITECTURE, ROADMAP; fa_IR complete.


Validation (local, no CI): tools/release.sh green (PHP lint, PHPCS, PHPStan L8, PHPUnit 36 tests / 245 assertions, asset no-diff, fa_IR 0 untranslated, Plugin Check no errors). Browser: en_US LTR and fa_IR RTL, with and without OptiKit Pro 1.4.0.

_No comments, reviews or review comments._

<a id="pr-20"></a>

### PR #20: Payment Forms, the first non-WooCommerce payment consumer (1.14.0)

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/payment-forms-1-14-0` → `main`; head `be1fcac9a1b9480bfc95442b39068d1f685d6e47`
- Opened 2026-12-29T20:44:32Z; merged 2026-12-29T20:44:41Z; closed 2026-12-29T20:44:41Z
- Merged as `b84b62506526e91bed68226a8161ce0f92feb48d` (released as v1.14.0)
- Size: 1 commit(s), 60 files, +4665 / -220
- Original URL: https://github.com/DediData/OptiKit/pull/20
- Commits on the PR branch:
  - `be1fcac9a1` Payment Forms, the first non-WooCommerce payment consumer (1.14.0)

**Description**

Owner request 2026-12-29 16:10: a free online payment form (visitor details + own amount, paid through the core gateways); Pro order forms designed separately (OptiKit-Pro ADR-0015).

###### What
- Docs first: R100–R102, ADR-0047, docs/PAYMENT_FORMS.md; PAYMENTS, FEATURE_API, ARCHITECTURE, FEATURES, AGENTS, ROADMAP, CHANGELOG, readme (1.14.0 changelog, upgrade notice, FAQ, external services), WORKLOG, PROJECT_LOG.
- New Feature `payment-forms`: own page (Forms list + editor), capability `optikit_payment_forms_manage`, table `optikit_payment_forms`, REST `optikit/v1/payment-forms/…`, block `optikit/payment-form`, shortcode `[optikit_payment_form id="N"]`.
- Security: server decides the amount (fixed / min-max / presets), gateway must be offered by the form, signed time token (2 s – 12 h), honeypot, 10 starts per IP per 10 min, keyed receipt link (HMAC) with no-cache headers, e-mails only from `on_paid` (once).
- Payment layer: consumer `details` and `sources` callbacks, `meta` on `create()`, `Payments::consumers()`, Transactions *Source* filter + payer details, REST `consumer`/`ref` filters.
- Core: Feature metadata `setup`; `Scope::REGION_CURRENCIES` (fa_IR ⇒ IRR, IRT without WooCommerce).
- fa_IR: 0 untranslated. `tests/PaymentFormsTest.php` (amount + token).

###### Validation (local, no CI)
- tools/release.sh 1.14.0: PHPUnit 42/42, PHPStan level 8 no errors, PHPCS clean, assets no-diff, POT/PO/MO, Plugin Check no errors/warnings; zip 678,166 B.
- Browser (headless Chromium), no WooCommerce, fa_IR (RTL) and en_US (LTR): Features tab, gateway setup, form editor (3 forms + validation), forms list, block in the editor, shortcode page, Transactions Source filter and details.
- Real sandboxes: Zarinpal sandbox paid + cancelled end to end; Zibal test merchant: request + real verify (cancelled). Emulated gateway answers: paid, cancelled, failed, gateway amount mismatch, reused bank reference, double callback (no second verify, e-mails once).
- REST abuse: fixed-amount tamper, min/max, bad mobile/e-mail, gateway not offered, honeypot, forged/missing/too-young token, rate limit (429), wrong receipt key, receipt of another form.

Rebased on 1.13.3 (949fb7d).

_No comments, reviews or review comments._

<a id="pr-21"></a>

### PR #21: Display conversions keep HTML attributes; ZWNJ, Jalali and uninstall fixes (1.14.1)

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `fix/display-conversions-and-small-fixes` → `main`; head `140c0818f3eb99af6583c508fe928f81d3239cce`
- Opened 2026-12-29T23:05:18Z; merged 2026-12-29T23:05:25Z; closed 2026-12-29T23:05:25Z
- Merged as `1ad7c21147448d474a0e069845a5f66ae5e146f2` (released as v1.14.1)
- Size: 1 commit(s), 32 files, +635 / -205
- Original URL: https://github.com/DediData/OptiKit/pull/21
- Commits on the PR branch:
  - `140c0818f3` fix: display conversions keep HTML attributes, ZWNJ and Jalali fixes, safer uninstall (1.14.1)

**Description**

###### English

Fixes from the independent code review of 1.14.0 (display layer and small items). Version **1.14.1**.

- **M6 / R107** `Digits::html()`: quote-aware HTML tokenizer. A `>` inside a quoted attribute (`alt="a > b"`) no longer ends the tag, so image URLs keep their Latin digits and the ZWNJ fixer no longer touches `alt`. A lone `<` in text is text.
- **L1 / R108** ZWNJ fixer: `comparatives` (تر / ترین) off by default (تر = "wet"); «می» before ناب/کهنه/گلگون… (wine) not joined; Arabic yeh «مي» handled. Saved settings are kept.
- **L2 / R109** Jalali Dates: a machine format named explicitly by a theme (`get_the_date( 'Y-m-d' )`) stays Gregorian even when it equals the site format.
- **L3 / R110** Refund Bank Details: rewrite check only on front-end/admin requests, rebuild at most once an hour.
- **L4 / R110** Font uninstall deletes only catalogue font folders and staging leftovers; the folder itself only when empty.
- **Docs / R111**: README, ARCHITECTURE, SECURITY brought up to date; ADR-0051.
- **Tests**: new `composer test:unit` (no WordPress needed): Digits::html, ZWNJ rules, Jalali round trip 1800–2200, machine formats. Integration test `test_feature_capabilities_are_granted_without_role_writes` made independent of an active WooCommerce.

**Checks (local, no CI):** `tools/release.sh 1.14.1` on WordPress 7.2 + WooCommerce + MariaDB: `composer check` (php -l, PHPCS WPCS + PHPCompatibilityWP, PHPStan level 8) ✔, PHPUnit integration 53 tests ✔ (2 skipped), `composer test:unit` 11 tests ✔, assets no-diff ✔, POT + fa_IR (0 untranslated) ✔, Plugin Check: no errors ✔. Manual: font uninstall with `optikit_fonts_location` pointing at a shared folder keeps foreign files.

###### فارسی

رفع یافته‌های بازبینی کد نسخهٔ 1.14.0 (لایهٔ نمایش و موارد کوچک). نسخهٔ **1.14.1**.

- **M6** تبدیل ارقام و نیم‌فاصله دیگر ویژگی‌های HTML را خراب نمی‌کند (`>` داخل `alt`)؛ آدرس تصاویر سالم می‌ماند.
- **L1** نیم‌فاصله: قاعدهٔ «تر / ترین» به‌طور پیش‌فرض خاموش؛ «می ناب» و مشابه دست‌نخورده؛ «مي» با یای عربی هم اصلاح می‌شود.
- **L2** تاریخ جلالی: قالب ماشینی که قالب (theme) صریحاً می‌خواهد، میلادی می‌ماند.
- **L3** بازسازی rewrite در اطلاعات بانکی بازپرداخت حداکثر ساعتی یک بار.
- **L4** حذف افزونه فقط پوشه‌های فونت خود OptiKit را پاک می‌کند.
- به‌روزرسانی مستندات (README، ARCHITECTURE، SECURITY) و ADR-0051؛ تست‌های واحد بدون وردپرس (`composer test:unit`).

همهٔ بررسی‌ها (composer check، PHPUnit، Plugin Check) سبز است.

_No comments, reviews or review comments._

<a id="pr-22"></a>

### PR #22: Payment layer hardening after the code review (1.15.0)

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `fix/payments-security-review` → `main`; head `0ddb04626fc62d3bd4b85bb408d12f19aa55d00e`
- Opened 2026-12-29T23:34:33Z; merged 2026-12-29T23:34:40Z; closed 2026-12-29T23:34:40Z
- Merged as `a1d92694c35b2e7f3a8b616cd794e609af6eb41b` (released as v1.15.0)
- Size: 1 commit(s), 49 files, +2158 / -422
- Original URL: https://github.com/DediData/OptiKit/pull/22
- Commits on the PR branch:
  - `0ddb04626f` fix: payment layer hardening after the code review (1.15.0)

**Description**

###### English

Payment layer hardening after the independent code review of 1.14.0. Version **1.15.0**, Payment Gateways schema **2** (ADR-0052). Also: stale references to the removed WordPress.org SVN deploy tool updated (ADR-0053, docs/comments only).

| Finding | Fix |
|---|---|
| **H1** Saman receipt reuse (double spending) | New table `optikit_payment_receipts` (PK = sha256(gateway, reference)); `claim_reference()` does an atomic `INSERT IGNORE` before a payment becomes paid; migration v1→v2 via the Feature schema version (`dbDelta` + backfill from paid payments, first wins); self-heals if the table is missing. Additive only. |
| **H2** Test mode | `test` stored on each payment, verification uses the stored mode (`settings_for_mode()`); WooCommerce test payments → order **on-hold** with a TEST note; TEST in form e-mails/receipt; "Test" badge in Transactions; admin warning while test mode is on. |
| **M1** Redirect key = callback token | Separate random redirect key (hashed in meta); legacy in-flight payments still work; first callback kept, later ones as history. |
| **M2** Undecided/stuck payments | WP-Cron re-check (single events, ≤10 tries in the first hour, only payments that received a callback); stale `verifying` (>2 min) released in callback, "Check again" and cron. |
| **M3** Pasargad host / capabilities | `base_url` must be a PEP host (`pep.shaparak.ir`, `*.shaparak.ir`, `*.pep.co.ir`; filter), changing it requires re-typing the password; `manage` → `manage_options` only (per-action `base_capabilities`); settings changes logged (fields only). |
| **M4** Form anti-spam | Token bound to the form + single use; IPv6 /64 and per-form rate limits; CAPTCHA filter; daily cleanup of unpaid payments > 90 days. |
| **M5** Privacy | WP privacy exporter/eraser for form payers, retention filter, policy text; payer name no longer sent to the gateway (opt-in filter); readme External services updated. |
| **M7** Callback depends on scope | `Feature::boot_always()` / `register_always_routes()`: callback route, redirect page, consumers, cron run whenever the Feature is enabled; scope reads raw `woocommerce_currency`. |
| **L5/L7/L8** | Per-request scope cache; editor form list only in block editor; autoloaded schema versions; Pasargad invoiceDate in Tehran time; reference normalisation; doc of amount check. |

**Not done (need owner decision or live credentials):** hiding test gateways from customers; Mellat order-number prefix; secrets via wp-config constants / encryption; default payer-data retention; live tests of Mellat/Saman/Pasargad.

**Checks (local, no CI)** — `tools/release.sh 1.15.0` on WordPress 7.2 + WooCommerce + MariaDB: `composer check` ✔ (php -l, PHPCS WPCS+PHPCompatibilityWP, PHPStan L8), PHPUnit integration 64 tests ✔ (incl. receipt race, backfill, test mode + WC on-hold, redirect key, background re-check + stuck verifying, Pasargad hosts, maintenance, privacy), `composer test:unit` 13 ✔, assets rebuilt, POT + fa_IR (0 untranslated), Plugin Check ✔. Manual: migration from schema 1 with existing paid payments; end-to-end over HTTP with faked Zibal (token single use and form binding, no payer name in description, callback 302 + paid while store currency USD and no Feature booted).

###### فارسی

سخت‌سازی لایهٔ پرداخت بر اساس بازبینی کد 1.14.0؛ نسخهٔ **1.15.0**.

- **H1:** جدول رسیدها با کلید یکتا؛ هر رسید بانکی فقط یک پرداخت را «پرداخت‌شده» می‌کند، حتی با درخواست‌های هم‌زمان (مهاجرت افزایشی با پرکردن از پرداخت‌های قبلی).
- **H2:** حالت آزمایشی روی هر پرداخت ذخیره می‌شود؛ سفارش ووکامرس «در انتظار بررسی» می‌شود نه «پرداخت‌شده»؛ برچسب و اعلان مدیریتی.
- **M1** کلید جدا برای صفحهٔ هدایت؛ **M2** بررسی مجدد خودکار؛ **M3** فهرست مجاز میزبان پاسارگاد و مدیریت درگاه فقط برای مدیر کل؛ **M4** توکن یک‌بارمصرف و محدودیت نرخ IPv6 و هر فرم؛ **M5** ابزار خروجی/حذف اطلاعات شخصی و عدم ارسال نام پرداخت‌کننده به درگاه؛ **M7** مسیر بازگشت مستقل از ارز/محدوده.
- اصلاح ارجاع‌های قدیمی به ابزار حذف‌شدهٔ استقرار SVN (فقط مستندات).

همهٔ بررسی‌ها سبز است.

_No comments, reviews or review comments._

<a id="pr-23"></a>

### PR #23: Test gateways hidden from customers, shared-terminal order prefix, encrypted gateway secrets, payer retention (1.16.0)

- State: closed, merged; author farhadsakhaei; merged by farhadsakhaei
- Branch: `feat/payments-test-visibility-secrets-retention` → `main`; head `a63dff730ff9901a841015d09d52aae437f941ca`
- Opened 2026-12-31T12:11:27Z; merged 2026-12-31T12:11:38Z; closed 2026-12-31T12:11:38Z
- Merged as `387b3a9ec3593395f9cab21310df7740feeae3e3` (released as v1.16.0)
- Size: 1 commit(s), 43 files, +1896 / -596
- Original URL: https://github.com/DediData/OptiKit/pull/23
- Commits on the PR branch:
  - `a63dff730f` Test gateways hidden from customers, shared-terminal order prefix, encrypted gateway secrets, payer retention (1.16.0)

**Description**

###### English

Owner-approved follow-up of the 1.15.0 review: R121–R125, ADR-0054 (amends 0041, 0047, 0052), ADR-0047 dated note. Version **1.16.0**.

**Behaviour changes**
- **Gateways in test mode are hidden from customers.** While Zarinpal's or Zibal's test mode is on, the gateway is offered only to administrators and shop managers (`manage_options` / `manage_woocommerce`) on the WooCommerce classic and block checkout and on payment forms; `Payments::create()` refuses it for anyone else. New *Payment settings* card on Payment Gateways → Gateways: *Gateways in test mode are shown to: Administrators and shop managers (default) / Everyone*; *Everyone* restores 1.15.0. Filter `optikit_payments_test_gateway_visible`. A signed-in tester sees a "Test mode" note on the form and posts with a `wp_rest` nonce; visitors' markup is unchanged (cache-safe).
- **Payment-form payer details are erased after 11 years by default** (setting 0–30, 0 = keep; amount, status, date and bank reference kept). The default of `optikit_payment_forms_payer_retention_days` is now this setting in days (was 0). Privacy-policy text states the period.
- **Gateway secrets encrypted at rest** (Payment Gateways schema 3 migration on the first admin request): libsodium `crypto_secretbox`, OpenSSL AES-256-GCM fallback; key from `OPTIKIT_SECRETS_KEY` or `wp_salt( 'secure_auth' )`. A value is rewritten only if it decrypts back to the same secret. After a salt change the secret reads as empty, the gateway is not offered, an admin notice asks for it again, and payments in flight stay undecided (`settings_unreadable`), never fatal.

**Added**
- wp-config.php constants `OPTIKIT_GATEWAY_<GATEWAY>_<FIELD>` (take precedence, never stored, field read-only).
- Mellat / Pasargad optional *Order number prefix* (`^[1-9]\d{0,2}$`) for terminals shared by several sites; empty = unchanged order ids.
- Option `optikit_payments_options`, REST `POST optikit/v1/payments/options`.
- Docs: PAYMENTS, PAYMENT_FORMS, SECURITY, readme (1.16.0 entry, upgrade notice), CHANGELOG, WORKLOG, PROJECT_LOG; POT and fa_IR (0 untranslated); rebuilt `gateways.min.js`, `form.min.js`, `blocks.min.js`.

**Checks (local, no CI):** `tools/release.sh 1.16.0` on WordPress 7.2 + WooCommerce 11.4.2 + MariaDB 11.8: php -l, PHPCS, PHPStan, PHPUnit 68 integration tests OK (2 font-catalogue tests skipped as before), 13 unit tests OK, manifest, assets no-diff, POT, fa_IR, zip + Plugin Check (only the existing warnings: readme Description length, `Repository.php` table-name parameter).

###### فارسی

ادامهٔ بازبینی نسخهٔ 1.15.0 با تأیید مالک: R121 تا R125، ADR-0054 و یادداشت ADR-0047. نسخهٔ **1.16.0**.

**تغییر رفتار**
- **درگاه‌های در حالت آزمایشی از مشتریان پنهان می‌شوند.** تا وقتی حالت آزمایشی زرین‌پال یا زیبال روشن است، فقط مدیران سایت و مدیران فروشگاه آن درگاه را در تسویه حساب ووکامرس (کلاسیک و بلوکی) و فرم‌های پرداخت می‌بینند. گزینهٔ تازهٔ «درگاه‌های در حالت آزمایشی به این افراد نشان داده می‌شوند: فقط مدیران / همه» در کارت «تنظیمات پرداخت»؛ گزینهٔ «همه» رفتار نسخهٔ 1.15.0 را برمی‌گرداند.
- **اطلاعات پرداخت‌کنندهٔ فرم‌های پرداخت به‌طور پیش‌فرض پس از ۱۱ سال پاک می‌شود** (قابل تنظیم از ۰ تا ۳۰ سال، ۰ یعنی نگه‌داشتن)؛ مبلغ، وضعیت، تاریخ و کد پیگیری بانک به‌عنوان سوابق حسابداری می‌مانند. متن پیشنهادی حریم خصوصی این مدت را بیان می‌کند.
- **رمزها و مرچنت کدهای درگاه‌ها رمزنگاری‌شده ذخیره می‌شوند** (libsodium یا OpenSSL، با کلید ساخته‌شده از salts فایل wp-config.php یا ثابت `OPTIKIT_SECRETS_KEY`). مقادیر قبلی در نخستین درخواست مدیریت خودکار رمزنگاری می‌شوند. اگر salts تغییر کند، درگاه ارائه نمی‌شود و اعلانی می‌خواهد مقدار دوباره وارد شود؛ هیچ خطای مرگباری رخ نمی‌دهد.

**افزوده‌ها**
- تعریف هر فیلد درگاه در wp-config.php با ثابت `OPTIKIT_GATEWAY_<GATEWAY>_<FIELD>`.
- پیشوند اختیاری شمارهٔ سفارش برای ملت و پاسارگاد، برای پایانهٔ مشترک میان چند سایت.
- ترجمهٔ فارسی رشته‌های تازه و به‌روزرسانی مستندات.

همهٔ بررسی‌های `tools/release.sh` (PHPCS، PHPStan، PHPUnit با ووکامرس و MariaDB، Plugin Check) بدون خطا اجرا شد.

_No comments, reviews or review comments._

## Issues

The repository has no issues (open or closed). No milestones, no discussions.

## Releases

24 releases, none draft or pre-release. Each `vX.Y.Z` release carries the zip built by `tools/build-zip.sh`; `fonts-1` carries the font files the font library downloads at run time (ADR-0034, `src/Fonts/Catalogue.php`). Every downloaded asset matched the SHA-256 digest GitHub reports for it.

| Tag | Name | Commit | Published (UTC) | Assets |
|---|---|---|---|---|
| [v1.16.0](#release-v1160) | v1.16.0 | `387b3a9ec3` | 2026-12-31T12:13:04Z | 1 |
| [v1.15.0](#release-v1150) | v1.15.0 | `a1d92694c3` | 2026-12-29T23:35:55Z | 1 |
| [v1.14.1](#release-v1141) | v1.14.1 | `1ad7c21147` | 2026-12-29T23:06:51Z | 1 |
| [v1.14.0](#release-v1140) | OptiKit 1.14.0 - Payment Forms | `b84b625065` | 2026-12-29T20:45:02Z | 1 |
| [v1.13.3](#release-v1133) | OptiKit 1.13.3 | `949fb7df65` | 2026-12-29T20:30:44Z | 1 |
| [v1.13.2](#release-v1132) | OptiKit 1.13.2 | `0b1d424c36` | 2026-12-29T20:06:30Z | 1 |
| [v1.13.1](#release-v1131) | OptiKit 1.13.1 | `0afd3450f7` | 2026-12-29T10:18:07Z | 1 |
| [v1.13.0](#release-v1130) | OptiKit 1.13.0 | `150aa27930` | 2026-12-29T09:53:54Z | 1 |
| [v1.12.0](#release-v1120) | v1.12.0 | `73b84be4f6` | 2026-12-29T09:12:19Z | 1 |
| [v1.11.0](#release-v1110) | v1.11.0 | `5ebb09c57b` | 2026-12-28T21:31:23Z | 1 |
| [v1.10.0](#release-v1100) | v1.10.0 | `8fc84bd28b` | 2026-12-27T22:17:18Z | 1 |
| [v1.9.0](#release-v190) | v1.9.0 | `33b8883046` | 2026-12-27T21:34:14Z | 1 |
| [v1.8.0](#release-v180) | v1.8.0 | `43c4df6478` | 2026-12-27T20:19:29Z | 1 |
| [fonts-1](#release-fonts-1) | fonts-1: font files for the OptiKit font library | `97779deb91` | 2026-12-27T21:22:39Z | 75 |
| [v1.7.0](#release-v170) | v1.7.0 | `187f7aee7d` | 2026-12-26T22:54:56Z | 1 |
| [v1.6.1](#release-v161) | v1.6.1 | `bcd2e70873` | 2026-12-26T22:35:04Z | 1 |
| [v1.6.0](#release-v160) | OptiKit 1.6.0 | `93b8dc3e9b` | 2026-12-26T21:57:29Z | 1 |
| [v1.5.0](#release-v150) | OptiKit 1.5.0 | `c228f31898` | 2026-12-26T21:14:48Z | 1 |
| [v1.4.0](#release-v140) | v1.4.0 | `04ef59a7b2` | 2026-12-26T20:39:58Z | 1 |
| [v1.3.0](#release-v130) | v1.3.0 | `a82b725359` | 2026-12-25T21:41:05Z | 1 |
| [v1.2.0](#release-v120) | v1.2.0 | `a76f143507` | 2026-12-25T21:21:18Z | 1 |
| [v1.1.2](#release-v112) | v1.1.2 | `8910632192` | 2026-12-25T20:56:48Z | 1 |
| [v1.1.1](#release-v111) | OptiKit 1.1.1 | `6c01c06dea` | 2026-12-25T19:05:19Z | 1 |
| [v1.1.0](#release-v110) | OptiKit 1.1.0 | `25880fda3e` | 2026-12-25T18:55:59Z | 1 |

<a id="release-v1160"></a>

### v1.16.0: v1.16.0

- Tag `v1.16.0` → commit `387b3a9ec3593395f9cab21310df7740feeae3e3` (target `387b3a9ec3593395f9cab21310df7740feeae3e3`)
- Published 2026-12-31T12:13:04Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.16.0
- Asset `optikit-1.16.0.zip`: 715376 bytes, SHA-256 `b8a9e5e1a6b1fc5deeb5539d6302c53d62bdf5b7777a94b451913859da4a4a6b` (1 downloads)

**Release notes**

###### Changed
- **Behaviour change: gateways in test mode are hidden from customers** (R121, ADR-0054). While Zarinpal's or Zibal's test mode is on, the gateway is offered only to administrators and shop managers (WooCommerce classic and block checkout, payment forms; `Payments::create()` refuses it for anyone else), so the owner can test on the live site. New setting on Payment Gateways → Gateways (*Payment settings*): *Gateways in test mode are shown to: Administrators and shop managers / Everyone*; *Everyone* restores the 1.15.0 behaviour. Filter `optikit_payments_test_gateway_visible( $visible, $gateway_id )`. A signed-in tester sees a "Test mode" note above a payment form; visitors' form markup is unchanged.
- **Payment form payer details are erased after 11 years by default** (R124): new setting *Erase payer details of payment form payments after (years)* (0–30, 0 = keep). The daily maintenance erases name, mobile, e-mail, description and page and keeps amount, status, date and bank reference. The default of the filter `optikit_payment_forms_payer_retention_days` is now this setting in days (was 0 = keep); the filter still decides last. The suggested privacy-policy text states the period.

###### Security
- **Gateway secrets are encrypted at rest** (R123, ADR-0054): merchant codes and passwords are stored encrypted (libsodium, or OpenSSL AES-256-GCM when sodium is missing) with a key from the wp-config.php salts, or from `OPTIKIT_SECRETS_KEY` when defined. Existing values are encrypted on the first admin request after the update (Payment Gateways schema 3), only when they read back correctly. If the salts change, the gateway is no longer offered and an admin notice asks for the secret again; payments in progress stay undecided instead of being verified with an empty secret. Never fatal.
- Gateway fields can be set in wp-config.php with `OPTIKIT_GATEWAY_<GATEWAY>_<FIELD>` constants (for example `OPTIKIT_GATEWAY_MELLAT_PASSWORD`); a constant takes precedence, is never stored in the database and the field is shown read-only.

###### Added
- Bank Mellat and Pasargad: optional *Order number prefix* (1–3 digits, not starting with 0) for a terminal shared by several sites; empty keeps the order numbers unchanged (R122).
- REST `POST optikit/v1/payments/options` (`optikit_payments_manage`) and option `optikit_payments_options` (deleted on uninstall).
- Persian (fa_IR) translation of the new strings.

###### Docs
- ADR-0047's open question answered by the owner: saved toman/rial payment forms keep Payment Forms and Payment Gateways available on a site switched to English (R125, no code change).

<a id="release-v1150"></a>

### v1.15.0: v1.15.0

- Tag `v1.15.0` → commit `a1d92694c35b2e7f3a8b616cd794e609af6eb41b` (target `a1d92694c35b2e7f3a8b616cd794e609af6eb41b`)
- Published 2026-12-29T23:35:55Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.15.0
- Asset `optikit-1.15.0.zip`: 696856 bytes, SHA-256 `8b26db8e9fff3fcce9fd2b6cb76f16a1acf3f48be1619d97a41ed755f56aed90` (8 downloads)

**Release notes**

###### Security
- **One bank receipt pays one payment** (R112, ADR-0052): a new table `optikit_payment_receipts` (Payment Gateways schema 2, filled from earlier paid payments on update) lets the database refuse a second payment with the same gateway receipt, also when callbacks arrive at the same moment (Saman double spending).
- **Test mode** (R113): each payment stores whether it was made in test mode and is verified in that mode; a WooCommerce order paid in test mode is put on hold with a "TEST MODE: no money was received" note instead of being completed; payment form e-mails and receipts say TEST; Transactions shows a "Test" badge; an admin warning is shown while a gateway is in test mode.
- The Mellat/Saman redirect page has its own key; the callback token no longer appears in the browser before the bank answers. The first callback's values are kept for later checks (R114).
- Gateway settings can be changed only by administrators (`manage_options`); store managers keep the transactions and "Check again". Changes are logged (user and field names). Pasargad's service address must be on a PEP host and changing it needs the password typed again (R116).
- Payment Forms: tokens are bound to the form and single use; rate limits per IP (IPv6 per /64) and per form; filter `optikit_payment_forms_verify_submission` for CAPTCHA plugins (R117).

###### Added
- Background re-check (WP-Cron) of payments that came back from the gateway but stayed undecided, for up to an hour; a verification that stopped midway is released after two minutes (R115).
- Daily maintenance: unpaid payments older than 90 days are deleted with their logs (filter `optikit_payments_unpaid_retention_days`) (R117).
- Privacy: WordPress personal-data export and erase for payment form payers, suggested privacy-policy text, retention filter `optikit_payment_forms_payer_retention_days` (R118).
- Feature API: `boot_always()` / `register_always_routes()` for work in flight, and `base_capabilities` per action (ADR-0052).

###### Changed
- The payer's name is no longer sent to the gateway in the description of a form payment (filter `optikit_payment_forms_description_with_name` to turn it back on) (R118).
- The payment callback route, the redirect page and the consumers work whenever Payment Gateways is on, even when the store currency changed or a multi-currency plugin shows another currency; the scope reads the store's own currency option (R119).
- Docs: the WordPress.org SVN deployment is now a manual step outside this repository (the separate deploy tool was removed; ADR-0053).
- Fewer per-request costs: the scope context is cached per request, the block editor's form list is built only in the block editor, Feature schema versions are autoloaded. Pasargad's invoice date uses Tehran time (R119).

<a id="release-v1141"></a>

### v1.14.1: v1.14.1

- Tag `v1.14.1` → commit `1ad7c21147448d474a0e069845a5f66ae5e146f2` (target `1ad7c21147448d474a0e069845a5f66ae5e146f2`)
- Published 2026-12-29T23:06:51Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.14.1
- Asset `optikit-1.14.1.zip`: 679832 bytes, SHA-256 `c2423e3e42234b57f8413404087cea99860b341b485e33a65c87122c27a53cba` (1 downloads)

**Release notes**

###### Fixed
- Persian digits and the half-space (ZWNJ) fixer no longer change HTML attributes when an attribute value contains ">" (for example `alt="a > b"`); before, the rest of such a tag was converted, so image addresses got Persian digits (broken images) and `alt` texts got half-spaces (R107, ADR-0051). Text after a lone "<" (as in "a < b") is now converted.
- Half-space (ZWNJ) fixer: "تر / ترین" is off by default because تر alone also means "wet" ("دستمال تر"); "می" before ناب, کهنه, گلگون… (wine) is no longer joined; «مي» with the Arabic yeh is fixed too (R108). Sites that saved their rules keep them.
- Jalali Dates: a machine format that a theme names explicitly (for example `get_the_date( 'Y-m-d' )` for a `datetime` attribute or schema) stays Gregorian even when the site's date format is the same (R109).
- Refund Bank Details checks the rewrite rules only on page requests and rebuilds them at most once an hour (R110).
- Uninstall deletes only the font folders OptiKit created, and the fonts folder only when it is empty, so a custom `optikit_fonts_location` pointing at a shared folder is safe (R110).

###### Added
- `composer test:unit`: unit tests of pure classes (HTML text conversion, ZWNJ rules, Jalali engine, machine date formats) that run without WordPress (R111).

###### Changed
- README.md, docs/ARCHITECTURE.md and docs/SECURITY.md brought up to date (R111).

<a id="release-v1140"></a>

### v1.14.0: OptiKit 1.14.0 - Payment Forms

- Tag `v1.14.0` → commit `b84b62506526e91bed68226a8161ce0f92feb48d` (target `b84b62506526e91bed68226a8161ce0f92feb48d`)
- Published 2026-12-29T20:45:02Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.14.0
- Asset `optikit-1.14.0.zip`: 678166 bytes, SHA-256 `dab381fb0d329f7924c8b678b5d66d4b3d49b04b99d08f99eb3cc45d554a8393` (3 downloads)

**Release notes**

###### Added
- **Payment Forms** (new free Feature, R100–R101, ADR-0047, docs/PAYMENT_FORMS.md): online payment forms without WooCommerce. A form takes a fixed amount, an amount the payer enters (optional minimum/maximum) or preset amount buttons (optionally "another amount"), in toman or rial; shows the payer fields you choose (full name, mobile, e-mail, description); offers the gateways you tick. Block "Payment Form" and shortcode `[optikit_payment_form id="N"]`. Receipt on the same page after the gateway (tracking code, payment number), admin e-mail and optional receipt e-mail to the payer. Works with page caches: a signed token fetched when the visitor starts, a honeypot and a rate limit (10 payments per IP per 10 minutes; filters `optikit_payment_forms_rate_limit`, `optikit_payment_forms_client_ip`). The server decides the amount.
- Payment layer consumer API: optional `details` and `sources` callbacks, `meta` stored with a payment, `Payments::consumers()`; Transactions screen: *Source* filter (consumer and, for forms, each form) and payer details in a row's details; REST `transactions?consumer=…&ref=…`.
- Feature metadata `setup` (callable run early while the Feature is enabled), docs/FEATURE_API.md.

###### Changed
- Payment Gateways works without WooCommerce when Payment Forms is on (Payment Forms is a consumer); its intro mentions payment forms.
- Without WooCommerce, the scope context takes the currencies of the site language's region (Persian/Iran ⇒ rial and toman), so rial/toman items appear on Persian sites without WooCommerce. English sites are unchanged.
- Persian (fa_IR) translation completed for the new strings.

<a id="release-v1133"></a>

### v1.13.3: OptiKit 1.13.3

- Tag `v1.13.3` → commit `949fb7df65b318fb968804c050da94d8947cc11a` (target `949fb7df65b318fb968804c050da94d8947cc11a`)
- Published 2026-12-29T20:30:44Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.13.3
- Asset `optikit-1.13.3.zip`: 602143 bytes, SHA-256 `1ae7a2fbdc758779590e8fa0f30a47b78c32b93a932dc53b33b486747da81cfa` (1 downloads)

**Release notes**

###### Changed
- Not-yet-built modules, free or Pro, show only a compact **"Coming soon"** badge (fa «به‌زودی») where the switch would be, instead of the long "Coming soon to OptiKit Pro…" text; no upgrade link (R105, ADR-0050).
- Catalogue reclassified (R106, ADR-0050): the Pro catalogue keeps Regional Month Names (Dari, Kurdish, Pashto), Iran Official Holidays, Easy Digital Downloads Toman and Jalali Date Fields for Form and Field Plugins. Normalize Existing Content, WooCommerce Persian Prices and E-mails, WooCommerce Jalali Date Pickers, Iran Mobile and Postcode Validation, Iran Provinces and Cities and Rank Math Toman Schema Fix become **planned free modules** (`planned-modules.php`, `Registry::planned_modules()`): "Coming soon" cards on the Modules tab (scope rules apply), no Pro wording, cannot be turned on (REST 403 `optikit_module_planned`, WP-CLI status `planned`).
- Planned Pro modules stay listed with the "Coming soon" badge while OptiKit Pro is active (amends ADR-0049 §4 for planned entries only).

<a id="release-v1132"></a>

### v1.13.2: OptiKit 1.13.2

- Tag `v1.13.2` → commit `0b1d424c361126f11ae5be8234344697ca244370` (target `0b1d424c361126f11ae5be8234344697ca244370`)
- Published 2026-12-29T20:06:30Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.13.2
- Asset `optikit-1.13.2.zip`: 600466 bytes, SHA-256 `4aef4dedce48c50d7542eddf171f76af5a01dbb358768e63a1ebbcf03c2d4e99` (5 downloads)

**Release notes**

###### Fixed
- Pro module cards no longer look unlockable when they are not (R103, ADR-0048): every Pro catalogue entry is a planned module that no OptiKit Pro version includes yet, so installing OptiKit Pro could not unlock them while the cards said "Available in OptiKit Pro". Planned entries (`status: planned` in `pro-modules.php`) now say "Coming soon to OptiKit Pro" without an upgrade link, the Pro tab shows "Coming soon" and explains that this OptiKit Pro version adds no module yet, REST answers 403 `optikit_pro_planned` and WP-CLI shows `planned`.
- With OptiKit Pro active there is still one menu, now labelled **"OptiKit Pro"** (menu, page title and screen header; the header shows the Pro version badge), and no upgrade teasers at all: no locked or "Coming soon" cards, no Pro notice, no "Learn about OptiKit Pro" button (R104, ADR-0049). `Optikit\Core\Plugin::pro_active()` (filter `optikit_pro_active`) and `Plugin::brand_name()` added. A Pro module the add-on did not register is refused by REST/WP-CLI with "check the OptiKit Pro license, or update OptiKit Pro".
- The Pro notice on the OptiKit screen appears only when OptiKit Pro really adds a module, and no longer names the Persian (Jalali) date, which is free since 1.7.0.

<a id="release-v1131"></a>

### v1.13.1: OptiKit 1.13.1

- Tag `v1.13.1` → commit `0afd3450f7f228089659b1166aeb27665eae4a37` (target `0afd3450f7f228089659b1166aeb27665eae4a37`)
- Published 2026-12-29T10:18:07Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.13.1
- Asset `optikit-1.13.1.zip`: 597505 bytes, SHA-256 `d46703cbe75921a7bd998ecb94133e6dcface209316a73a4661da14284a0ef62` (2 downloads)

**Release notes**

###### Changed
- Payment Gateways depends on the store currency only (`IRR`, `IRT`, `IRHR`, `IRHT`), no longer on the store country (R98, ADR-0046): a store selling in toman from any country sees it; a store in another currency does not. It still needs a consumer.
- Refund Bank Details is back to its pre-1.13.0 scope: Persian sites only, whatever the store country (R99, ADR-0046).
- Readme: the FAQ and the 1.13.0 upgrade notice no longer tell Iranian stores to set the store country to Iran.

<a id="release-v1130"></a>

### v1.13.0: OptiKit 1.13.0

- Tag `v1.13.0` → commit `150aa27930d0a1a4f8afa6590682c81a1c60d2ac` (target `150aa27930d0a1a4f8afa6590682c81a1c60d2ac`)
- Published 2026-12-29T09:53:54Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.13.0
- Asset `optikit-1.13.0.zip`: 597408 bytes, SHA-256 `d62e47dd6f129fc17e16fe8561d0f530a43fd1fdc9527e987d00747c9033677d` (1 downloads)

**Release notes**

###### Added
- **Scopes for languages, countries and currencies** (R93, ADR-0044): modules and Features declare `languages`, `countries` and/or `currencies`; one context resolver (`Optikit\Core\Scope`: site/admin language, WooCommerce store country and currency, filter `optikit_scope_context`); every declared dimension must match. Items outside their scope are hidden everywhere (cards, Settings tab, WP-CLI list, menus) and never boot; turning them on answers 409. Country and currency badges on cards.
- **Consumers of a Feature** (R95, ADR-0044): Feature metadata `consumers` and filter `optikit_feature_consumers`; a Feature that declares consumers is hidden and boots nothing until one is active.
- Mellat result codes explained in the transaction log (`Mellat::message()`, R96).

###### Changed
- "Show modules for all languages" (`general.all_languages`) is now **"Show all items"** (`general.show_all`, R94): it also reveals country/currency-scoped items and Features without a consumer; the stored value is migrated; `all_languages` stays accepted by REST, WP-CLI and import; exports write `show_all`.
- Payment Gateways is scoped to Iran and rial/toman (`IRR`, `IRT`, `IRHR`, `IRHT`) and needs a consumer (WooCommerce, or a plugin registered with `optikit_feature_consumers`); without one it has no card, no menu and does not boot. The Features tab is left out when no Feature is available. Feature capabilities are granted only while the Feature is available.
- Refund Bank Details also needs the store country Iran (`countries: IR`).
- `wp optikit module list` shows a `scope` column (languages, countries, currencies) instead of `languages`.

###### Fixed
- Bank driver review against the official documentation (R96, ADR-0045): Bank Mellat reverses a sale whose verify (or inquiry) fails, not only a failed settle; Saman keeps a payment pending when the bank answers "verified before" without details, and ignores an answer about another RefNum; Pasargad keeps undecided inquiry states (2, 13034) pending instead of failing them and reverses a confirmed sale whose amount differs from the stored one.


OptiKit 1.13.0 (free core). Bank Mellat, Saman and Pasargad remain **not live-tested**.

<a id="release-v1120"></a>

### v1.12.0: v1.12.0

- Tag `v1.12.0` → commit `73b84be4f6f1b6346a50916c07e56679470eb628` (target `73b84be4f6f1b6346a50916c07e56679470eb628`)
- Published 2026-12-29T09:12:19Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.12.0
- Asset `optikit-1.12.0.zip`: 587347 bytes, SHA-256 `abf9ddb46ad6ec36eb1bedf4e0848f8146399da00052d10680b0a1621f47b04b` (2 downloads)

**Release notes**

###### Added
- **Features** (ADR-0033, ADR-0040): components bigger than a module with their own page in the OptiKit menu, their own capabilities (granted dynamically, no role changes), REST routes and data with schema versions. New **Features** tab on the OptiKit screen (on/off switch and "Open" link). Developer contract: docs/FEATURE_API.md.
- First Feature **Payment Gateways** (R90–R92, ADR-0041, ADR-0042, ADR-0043; docs/PAYMENTS.md): page OptiKit → Payment Gateways with a **Gateways** tab (turn on and configure Zarinpal, Zibal, Bank Mellat (Behpardakht), Saman (SEP), Pasargad (PEP); test mode for Zarinpal and Zibal; secrets masked) and a **Transactions** tab (filters, pages, details and log, "Check again with the gateway").
- Generic payment layer (`optikit_payments()`, consumer API, tables `optikit_payments` and `optikit_payment_logs`, public callback route `optikit/v1/payments/callback/…`, actions `optikit_payment_paid`/`optikit_payment_failed`, filter `optikit_payment_gateways`): state token per payment, verification once (double callbacks and replays are answered from the record), stored values verified server to server (callback values never trusted), amount and bank-receipt checks, 20 s timeouts with TLS verification.
- WooCommerce payment methods `optikit_<gateway>` for the classic and block checkout (HPOS-safe, order notes, IRR/IRT/IRHR/IRHT stores).

<a id="release-v1110"></a>

### v1.11.0: v1.11.0

- Tag `v1.11.0` → commit `5ebb09c57b9196e279beb484be60faa4c7fb8472` (target `5ebb09c57b9196e279beb484be60faa4c7fb8472`)
- Published 2026-12-28T21:31:23Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.11.0
- Asset `optikit-1.11.0.zip`: 492581 bytes, SHA-256 `ab45aca418d15da14f749a6a8a313ab89a7b6c6c1d23dac73d22abc7b94971cf` (3 downloads)

**Release notes**

###### Changed
- Refund Bank Details 2.0.0 (R89, ADR-0039, supersedes ADR-0037 for storage, editing and retention): registered customers' bank details live on their account only (user meta `_optikit_refund_holder|sheba|card`, My Account section "Refund bank details" with masked summary, change and remove; full values and editing on the user profile only for `manage_woocommerce`); guests' details stay on their order; a guest who creates an account at checkout gets them on the new account. Logged-in checkout shows a masked summary with a "change" option. New setting `checkout` (Required, Optional, Hidden).
- Order screen box: the customer's current account details or the guest order's details (masked and read-only for users without `manage_woocommerce`), copy buttons, guest details editable.
- 1.10.0 order copies of registered customers move to the account (batched migration, newest order wins when the account has none); guest orders keep theirs.

###### Added
- Refund transfer records on the order (`_optikit_refund_transfers`, HPOS and legacy storage): amount, transfer date (Jalali day/month/year entry and Jalali display with Persian digits when the locale is Persian, stored Gregorian), destination snapshot, bank reference number and note. Recorded from WooCommerce's refund panel (checkbox ticked by default when bank details exist) or with "Record bank refund" for a transfer without a WooCommerce refund; deletable; each change adds a private order note. A destination typed under "Another account…" must be a valid Sheba or card number. Customers see one masked line per transfer on the order page, thank-you page and in e-mails (setting `records`).
- Privacy exporter/eraser cover account details, guest order details and transfer records (records are kept as accounting records with masked numbers and no holder).

###### Removed
- Automatic erasure (settings `erase`, `erase_days`, `account_edit` and the daily cron `optikit_refund_bank_details_erase`): bank details stay until the customer or an admin removes them, a privacy erasure request is processed or the user is deleted.

###### Fixed
- Amounts of transfer records read correctly in right-to-left languages (number first, then the currency).
- The My Account page of the module no longer returns 404 when the module becomes visible through a language change or "Show modules for all languages" (rewrite rules rebuilt when they lack the endpoint).

<a id="release-v1100"></a>

### v1.10.0: v1.10.0

- Tag `v1.10.0` → commit `8fc84bd28ba3103516fd5437970a5b9c6ec1f279` (target `8fc84bd28ba3103516fd5437970a5b9c6ec1f279`)
- Published 2026-12-27T22:17:18Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.10.0
- Asset `optikit-1.10.0.zip`: 459315 bytes, SHA-256 `6d656e02c8c4da5210106de5041145cb4ddfbd3f5b4a7e52a555a84891333000` (1 downloads)

**Release notes**

###### Added
- Free module Refund Bank Details (category WooCommerce, Persian sites; R87, ADR-0037): account holder and Sheba (on by default) and card number (off by default) for refunds, each required/optional/off, custom labels; classic checkout (billing fields) and block checkout (Additional Checkout Fields API, WooCommerce's copies removed at placement); Persian/Arabic digits normalized, Sheba mod-97 and card Luhn checks; order meta `_optikit_refund_holder|sheba|card` through the WooCommerce CRUD (HPOS and legacy); masked (last 4) on the thank-you page, My Account and in e-mails (or hidden in e-mails), full and editable on the admin order screen for `manage_woocommerce`; optional My Account editing; privacy exporter/eraser, `woocommerce_privacy_remove_order_personal_data`, suggested privacy-policy text; automatic erasure when refunded or N days (default 90) after Completed/Refunded/Cancelled by a batched daily cron.
- Module requirement `requires.plugins` (ADR-0036): a module whose plugin is not active is hidden like an inactive-language module (409 `optikit_plugin_inactive`, import report `plugin`); an older version is an unmet requirement ("Needs WooCommerce 8.9 or newer"). Filter `optikit_plugin_version`.
- `Optikit\I18n\Iran_Bank`: Sheba/card normalizing, validation, formatting and masking.
- Persian (fa_IR) translation of every string in `languages/` (R88, ADR-0038), used when no WordPress.org language pack is installed; `tools/release.sh` keeps it merged with the POT.
- WooCommerce HPOS and Cart/Checkout blocks compatibility declared.
- Tests: `tests/IranBankTest.php`, required-plugin case in `tests/ModuleApiTest.php`.

###### Changed
- Development: `php-stubs/woocommerce-stubs` for PHPStan; `manage_woocommerce` known to PHPCS.

<a id="release-v190"></a>

### v1.9.0: v1.9.0

- Tag `v1.9.0` → commit `33b8883046cee405bf37e8adf387db4ed79c8972` (target `33b8883046cee405bf37e8adf387db4ed79c8972`)
- Published 2026-12-27T21:34:14Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.9.0
- Asset `optikit-1.9.0.zip`: 390254 bytes, SHA-256 `86abaf05639ef070e0933bd337494422cf356571687c582a2698d07de2ef0420` (1 downloads)

**Release notes**

###### Added
- Font library (R86, ADR-0034, supersedes ADR-0026): fonts are installed on demand into `wp-content/uploads/optikit-fonts/<slug>/` from the release `fonts-1` of DediData/OptiKit, every file checked against its pinned size and SHA-256 (WOFF2 signature too) with the WordPress HTTP API, through WP_Filesystem, staged and swapped atomically; licence saved as `OFL.txt`. Installing happens when a font module is saved or turned on with a missing font (filter `optikit_module_saved_notices`, result shown on the screen), from the new Fonts tab (Install/Repair/Delete, fonts in use cannot be deleted, preview, size, used by), via WP-CLI `wp optikit font list|install|delete`, or via WP-Cron after imports/updates (`optikit_fonts_install_missing`). REST `optikit/v1/fonts`. Filters `optikit_fonts_location`, `optikit_font_download_url`. Admin notice on the Dashboard/Plugins screens while a selected font is missing.
- Eight Arabic-script fonts (R84): Estedad, Sahel, Samim, Shabnam, Mikhak, IBM Plex Sans Arabic, Markazi Text, Parastoo (all OFL; licences and sources in docs/FONTS.md; Yekan and non-free fonts not added).
- Arabic-Script Fonts setting "Reset letter-spacing for Persian/Arabic text" (default on): `letter-spacing: normal` for elements in Arabic-script languages (`:lang()`), and the whole editor canvas on Arabic-script sites, in the module's areas (R85, ADR-0035).
- `tools/build-font-catalogue.php` builds the catalogue, the bundled font and the release assets from pinned Fontsource packages and official release zips (`tools/font-sources.sha256`); `tests/FontInstallerTest.php`.

###### Changed
- Only Vazirmatn is bundled; the zip is about 1.3 MB smaller. A selected font that is missing uses Vazirmatn (Arabic script) or the system fonts until it is installed; the 1.9.0 update schedules the download of fonts selected before (settings unchanged).
- Font choice lists come from the catalogue and show the download size of fonts that are not installed.
- `POST optikit/v1/modules/{id}` answers with `notices`; the Modules and Settings tabs show them.
- Uninstall also removes the fonts folder, its cron event and options (unless data is kept).

<a id="release-v180"></a>

### v1.8.0: v1.8.0

- Tag `v1.8.0` → commit `43c4df6478aa540ea1f999088e0f6400c4e7b274` (target `43c4df6478aa540ea1f999088e0f6400c4e7b274`)
- Published 2026-12-27T20:19:29Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.8.0
- Asset `optikit-1.8.0.zip`: 1692488 bytes, SHA-256 `8b65626eae84f2bca5b8d47c72afbc141534b19cfe6b6bce3fc7f77320a29c2a` (1 downloads)

**Release notes**

###### Added
- Free module Wide Editor (category Editor): content width of the block editor canvas (custom px/%/rem, full width or theme default) for posts, pages and custom post types, and optionally of the classic editor; editor styles only, the front end and the Site Editor are not changed; wide blocks stay at least the theme's wide width (R81, ADR-0032).
- `Optikit\Core\Css::length()`: strict validation of CSS lengths typed by site owners.

###### Documentation
- Feature layer for components bigger than a module (own screens, capabilities, REST routes, data, migrations; owner rule of 2026-12-27): ADR-0033, AGENTS.md, ARCHITECTURE.md, MODULE_API.md. Design only; nothing implemented yet (R82).
- WooCommerce modules (R80) are on hold until the owner has reviewed a study of his own store plugins.

<a id="release-fonts-1"></a>

### fonts-1: fonts-1: font files for the OptiKit font library

- Tag `fonts-1` → commit `97779deb91932280d7b8ff3c22396f17a5a4ab27` (target `97779deb91932280d7b8ff3c22396f17a5a4ab27`)
- Published 2026-12-27T21:22:39Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/fonts-1
- 75 assets, 2012684 bytes in total; names, sizes and SHA-256 under [Release asset checksums](#release-asset-checksums).

**Release notes**

Font files for the OptiKit font library (OptiKit ≥ 1.9.0, ADR-0034). **Not a plugin release** — the plugin downloads single files from here when an administrator chooses or installs a font, and checks every file against the size and SHA-256 pinned in `src/Fonts/Catalogue.php` before using it.

- All fonts: SIL Open Font License 1.1; each `<font>-OFL.txt` is the font's own licence file.
- Files are byte-identical copies of the upstream WOFF2 files (only renamed), built by `tools/build-font-catalogue.php` from pinned Fontsource packages (Google Fonts builds) and the official release zips of rastikerdar/sahel-font v3.4.0, samim-font v4.0.5, shabnam-font v5.0.1 and parastoo-font v2.0.1 (zip SHA-256 pinned in `tools/font-sources.sha256`).
- Fonts: Inter, Noto Sans, Open Sans, Source Sans 3, Vazirmatn, Estedad, Sahel, Samim, Shabnam, Mikhak, IBM Plex Sans Arabic, Noto Sans Arabic, Noto Kufi Arabic, Noto Naskh Arabic, Markazi Text, Parastoo, Heebo, Rubik, Assistant, Noto Sans Hebrew. Details: docs/FONTS.md.
- `SHA256SUMS` lists every file.

Published assets are never replaced; changed or new fonts go into a new `fonts-N` release.

<a id="release-v170"></a>

### v1.7.0: v1.7.0

- Tag `v1.7.0` → commit `187f7aee7d5aadf9e8465f50aa3fab52f75d2794` (target `187f7aee7d5aadf9e8465f50aa3fab52f75d2794`)
- Published 2026-12-26T22:54:56Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.7.0
- Asset `optikit-1.7.0.zip`: 1687453 bytes, SHA-256 `8246a4af14357037fa77abe0f7d7c482c1123ff669f4025307636a74abcd9fe5` (2 downloads)

**Release notes**

###### Added
- Persian Date (Jalali) shortcode `[optikit_jalali_date]` is now a free module, built on the core Jalali engine; the id `persian-date` and its settings are kept, so OptiKit Pro users keep their settings; an older OptiKit Pro that still registers it is ignored silently (`Registry::FORMER_PRO_MODULES`) (R74, ADR-0029).
- Free modules (language fa): Dual Dates (R75), Jalali Archive Addresses `/1405/10/` (R76, ADR-0030), Jalali Calendar Widget block and widget (R77, ADR-0030), Persian Digits in Formatted Numbers (R78, ADR-0031), Persian Half-Space (ZWNJ) Fixer (R79, ADR-0031).
- `Optikit\I18n\Jalali_Urls`, `Optikit\I18n\Jalali_Listing`; filters `optikit_jalali_display_date` and `optikit_jalali_archive_url`.

###### Changed
- Jalali Archives links go through `Jalali_Urls` (pretty addresses when Jalali Archive Addresses is on); its `?optikit_jmonth=` listing code moved to `Jalali_Listing` (shared with the calendar).
- Pro catalogue: the six moved modules no longer show as locked cards.

<a id="release-v161"></a>

### v1.6.1: v1.6.1

- Tag `v1.6.1` → commit `bcd2e70873121bc2caadef2ff57f6e16ad2d05ff` (target `bcd2e70873121bc2caadef2ff57f6e16ad2d05ff`)
- Published 2026-12-26T22:35:04Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.6.1
- Asset `optikit-1.6.1.zip`: 1654172 bytes, SHA-256 `cf35b25db4e5f8665420d6197ad17f8acdbcb89e63a6d9051eb26b9cec54ebe0` (1 downloads)

**Release notes**

###### Changed
- The OptiKit screen uses the full width of the admin area (no 1280px limit): card grids add columns on wide screens and become one column on phones; only running text keeps a readable line length (R72).
- Category order by importance and usage: Performance, Security, Cleanup, Editor, Fonts & Appearance, WooCommerce, Developer, Utilities, and Language & Localization last, on the Modules, Settings and Pro tabs; categories added by add-ons come before Language & Localization (R73, ADR-0028).

<a id="release-v160"></a>

### v1.6.0: OptiKit 1.6.0

- Tag `v1.6.0` → commit `93b8dc3e9bd31c8ec2aa0367a17ddcdd9397367b` (target `93b8dc3e9bd31c8ec2aa0367a17ddcdd9397367b`)
- Published 2026-12-26T21:57:29Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.6.0
- Asset `optikit-1.6.0.zip`: 1652924 bytes, SHA-256 `dadf6fb7b7c5083d709e9670b663b54978478d21b4101870a32076024d89bc23` (3 downloads)

**Release notes**

###### Added
- Font manager (R70, R71; ADR-0026, ADR-0027; `docs/FONTS.md`): twelve OFL fonts bundled in `assets/fonts/` with their `OFL.txt` (from pinned Fontsource packages via `tools/build-font-catalogue.php`), `Optikit\Fonts\Catalogue` (faces, weights, `unicode-range`, SHA-256), `Files`, `Manager` (per-area font stacks with `unicode-range`; admin screens without touching icon fonts or code, block editor canvas, classic editor, optional front end and block-theme font families), `Font_Module` base class.
- Free modules Fonts (Latin, Greek, Cyrillic), Arabic-Script Fonts (Arabic-script languages) and Hebrew Fonts (he, yi), category Fonts & Appearance.
- readme.txt: font list and licenses.
- Pseudo-languages `arab` (Arabic-script languages) and `hebr` (Hebrew script) for module `languages` (`Languages::GROUPS`).

<a id="release-v150"></a>

### v1.5.0: OptiKit 1.5.0

- Tag `v1.5.0` → commit `c228f31898246e413365e1424ae05a1dfa5b8b32` (target `c228f31898246e413365e1424ae05a1dfa5b8b32`)
- Published 2026-12-26T21:14:48Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.5.0
- Asset `optikit-1.5.0.zip`: 252077 bytes, SHA-256 `94e7974472464b1e5eaae501eb6a6bca1a007db04179f1cf321cd8e4a9b45f44` (2 downloads)

**Release notes**

###### Added
- Jalali engine `Optikit\I18n\Jalali` (exact algorithm, timezone-correct), `Optikit\I18n\Digits` (digits, letters, HTML text-node walker), `Optikit\I18n\Display` (shared display-hook whitelist), `Optikit\I18n\Jalali_Months`; global functions `optikit_jalali_date()`, `optikit_gregorian_to_jalali()`, `optikit_jalali_to_gregorian()`, `optikit_jalali_to_datetime()`, `optikit_jalali_is_leap()`, `optikit_jalali_month_days()`, `optikit_digits_to_persian()`, `optikit_digits_to_latin()`; filters `optikit_jalali_month_names`, `optikit_jalali_machine_formats`, `optikit_display_conversions`; `docs/DEVELOPER_API.md` (R59, ADR-0023).
- Module metadata `docs_url` ("Documentation" link on cards) and the pseudo-language `rtl` (R59, R68).
- Free Persian modules (language fa, display layer only, ADR-0024): Jalali Dates (R61; including the WordPress 6.9+ Post Date block), Jalali Month Filters (R62; post/page lists, media list and grid), Jalali Archives (R63; block and widget, `?optikit_jmonth=` listings with `noindex`), Persian Digits (R64), Latin Digits in Forms (R65), Persian Letters (R66; display and search), Jalali Date Picker (R67, ADR-0025; block editor, classic publish box, Quick Edit).
- Free editor module Left-to-Right Text Tab for RTL admin languages (R68).
- Pro catalogue cards (metadata only, R69): dual dates, Jalali archive addresses, Jalali calendar widget, regional month names (Dari, Kurdish, Pashto), Iran official holidays, Persian digits in formatted numbers, ZWNJ fixer, normalize existing content, WooCommerce Persian prices and e-mails, WooCommerce Jalali date pickers, Iran mobile/postcode validation, Iran provinces and cities, EDD Toman, Rank Math Toman schema fix, Jalali date fields for ACF/Elementor Forms/JetEngine/Dokan.

###### Changed
- `tools/build-assets.sh` also builds `modules/*/assets`.

<a id="release-v140"></a>

### v1.4.0: v1.4.0

- Tag `v1.4.0` → commit `04ef59a7b24b7bb0f548e5e4c02b868a8a6fcafd` (target `04ef59a7b24b7bb0f548e5e4c02b868a8a6fcafd`)
- Published 2026-12-26T20:39:58Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.4.0
- Asset `optikit-1.4.0.zip`: 182214 bytes, SHA-256 `657a6bf9065ff6bf1e49ef4332e4fc68cd997d5944e28bd005ea5dc3fadc92b0` (2 downloads)

**Release notes**

###### Added
- Language-scoped modules (R51, ADR-0021): metadata `languages`; a language module is shown, can be turned on and boots only when its language is the site language (or, on admin screens and admin AJAX, the user's admin language); "Show modules for all languages" option on the Tools tab (`general.all_languages`, REST `settings/general`, `wp optikit settings general`, export/import); language badges; 409 `optikit_language_inactive`; `wp optikit module list --all`; import report `language`.
- Modules and Settings tabs grouped by category and sub-group with counts, a sticky category bar of real links and search (R58, ADR-0022); metadata `subgroup`; categories Performance, Security, Cleanup, Editor, Language & Localization, Fonts & Appearance, Developer, WooCommerce, Utilities (filters `optikit_categories`, `optikit_subgroups`); `modules/manifest.php` records category, sub-group and languages.
- Free modules: Disable Embeds (R52), Remove jQuery Migrate (R53), Heartbeat Control (R54), Hide WordPress Version (R55), Clean Head (R56), Disable Self Pingbacks (R57).

###### Changed
- Category "Persian & localization" is now "Language & Localization"; Clean Head and Disable Self Pingbacks are in the new Cleanup category (R58).
- Tab data: `categories[].groups[]` replaces `categories[].modules[]`; the Settings tab sends `categories` instead of `modules` (only OptiKit's scripts read them).
- `POST settings/general` accepts `keep_data` and/or `all_languages` (400 `optikit_nothing_to_save` when neither).
- `tools/build-manifest.php` refuses a module without `category`.

<a id="release-v130"></a>

### v1.3.0: v1.3.0

- Tag `v1.3.0` → commit `a82b72535914b7625815164f434ad8fe0689506d` (target `a82b72535914b7625815164f434ad8fe0689506d`)
- Published 2026-12-25T21:41:05Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.3.0
- Asset `optikit-1.3.0.zip`: 153603 bytes, SHA-256 `9e0a35a657b4ecd8df6b4f3148251f21e7d24a372e27502eaee21836076d957c` (3 downloads)

**Release notes**

###### Added
- Module API v2, settings (R44, ADR-0018): field types `textarea`, `select`, `multiselect`, `list` (repeater of simple fields), `color`, `url`, `email`; `section`, `show_if` and `validate` on every field; `help`, `placeholders` and `sections` labels. Validation errors are shown under the field and nothing is saved while a visible field is invalid (REST 400 `optikit_invalid_settings`; WP-CLI `module set` refuses; import reports `invalid`).
- Module metadata `requires` (modules, PHP extensions, minimum WordPress/PHP) and `conflicts` (modules, plugins): clear messages on the Modules tab, the switch is disabled, enabling is refused everywhere (409 `optikit_requirements`); a module another enabled module needs cannot be turned off first (409 `optikit_required_by`); an enabled module with unmet requirements does not boot (R45, ADR-0019).
- `Module::enqueue_style()` / `enqueue_script()`: per-module assets (`.min` unless `SCRIPT_DEBUG`) only on the requested screens (front end, admin, login) and optional condition (R46, ADR-0019).
- Add-on modules may declare `tier` and `addon`; cards show "From <add-on>" (R47, ADR-0019).
- Request contexts `ajax`, `cli` and `login` (`Plugin::request_context()`) (R48, ADR-0020).
- Generated `modules/manifest.php` (`php tools/build-manifest.php`, checked by `tools/release.sh`) with a directory scan as fallback (R49, ADR-0020).
- `docs/MODULE_API.md`: the module contract for AI agents and humans; PHPUnit tests for the new rules (R50).

###### Changed
- A module registered through `optikit_register_modules` is Pro only when it says so (`tier`) or its id is in the Pro catalogue; before, every hook module was Pro (R47).
- `Registry::CORE_MODULES` is deprecated (use `Registry::core_ids()`); `Plugin::current_context()` keeps its 1.2 values; modules that do not use the new contexts boot exactly as before (R48, R49).

<a id="release-v120"></a>

### v1.2.0: v1.2.0

- Tag `v1.2.0` → commit `a76f14350728ee75de721ae478e4a93521447d18` (target `a76f14350728ee75de721ae478e4a93521447d18`)
- Published 2026-12-25T21:21:18Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.2.0
- Asset `optikit-1.2.0.zip`: 131499 bytes, SHA-256 `047bb69be04b6039a292fa73cc7f18c093ca40272095dd62daeae5a7ca543534` (4 downloads)

**Release notes**

###### Added
- `tools/release.sh X.Y.Z [--publish]`: version bump everywhere, checks, tests, assets no-diff, POT, zip, Plugin Check, optional GitHub release; no WordPress.org deploy (R36, ADR-0017).
- Data version `optikit_db_version` and ordered migration steps on admin requests, WP-CLI and activation; module metadata `version` with `Module::migrate( $from )` and stored module versions `optikit_module_versions` (R37, ADR-0012).
- Fail-safe v2: PHP fatal errors are attributed to the module whose directory contains the file; faults store file:line and a count; a module is turned off after 2 errors within 10 minutes (filters `optikit_failsafe_threshold`, `optikit_failsafe_window`; metadata `'failsafe' => 'immediate'`); `on_disable()` runs when an exception turns a module off; `OPTIKIT_SAFE_MODE` and `OPTIKIT_DEBUG` (R38, ADR-0013).
- WP-CLI: `wp optikit module list|enable|disable|get|set`, `wp optikit faults [--clear]`, `wp optikit settings export|import` (R39, ADR-0016).
- Tools tab: settings export/import (JSON, validated, dry run) and the keep-data switch; REST `GET settings/export`, `POST settings/import`, `POST settings/general` (R40, R42, ADR-0014).
- Site Health: "OptiKit modules" and "XML-RPC is blocked" tests, debug-information section (R41, ADR-0015).
- `Module::on_uninstall()`; uninstall keeps data when `general.keep_data` is on, otherwise runs free modules' `on_uninstall()` and deletes all OptiKit options (R42, ADR-0014).
- Minimal PHPUnit suite (`composer test`, not shipped) and `tools/smoke.sh` (R43, ADR-0017).

###### Changed
- The legacy 1.0.x upgrade is migration step 1.1.0 (runs on `admin_init` instead of `plugins_loaded`).
- Fault notices show only modules that were turned off, with file:line.

<a id="release-v112"></a>

### v1.1.2: v1.1.2

- Tag `v1.1.2` → commit `89106321926223a2dc82d729a763512e562c4eae` (target `89106321926223a2dc82d729a763512e562c4eae`)
- Published 2026-12-25T20:56:48Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.1.2
- Asset `optikit-1.1.2.zip`: 102506 bytes, SHA-256 `6642fbc28f3ff877c39bfe57e14c0ecf32600bbfbb9a8acb510c779e1fadcfd4` (3 downloads)

**Release notes**

###### Fixed
- Settings writes no longer lose concurrent changes: one delta write path with a fresh read under a short lock (R27, ADR-0008). The Settings service is no longer stale after the 1.0.x upgrade on the first admin request.
- Tab script URLs carry `?ver=` (also when loaded lazily); add-on tabs may pass `version` (R28, ADR-0009).
- REST requests are detected by the URL path prefix only (R30, ADR-0010).
- A failing tab data callback returns `WP_Error` `optikit_tab_failed` (500) and the screen shows an error with Retry (R31, ADR-0009).
- Add-on modules in symlinked plugin folders are accepted (R32, ADR-0010).
- Tab scripts that do not register within 15 s or fail to load can be retried (a new `<script>` is injected); Refresh no longer piles up document listeners (`ctx.on()`) (R34).
- Disable Emojis also removes the embed emoji styles (`enqueue_embed_scripts`) (R34).
- readme.txt: discloses that 1.1.0 removed the 1.0.3 Meta Booster (automatic meta description) as well as Bootstrap/Font Awesome; 1.0.1–1.0.3 changelog entry; empty Screenshots section removed (R33).

###### Changed
- `el()` builds only allowlisted tags, refuses `on*`/`style`/`srcdoc`/`srcset`, checks every URL attribute and forces `rel="noopener noreferrer"` with `target` (R29, ADR-0009).
- Disable XML-RPC "all" mode answers 403 to `xmlrpc.php` right after `plugins_loaded` (R34, ADR-0011).
- On an HTTPS admin screen, add-on tab scripts must be https (R28).

###### Added
- Filter `optikit_capability` (default `manage_options`) used by the menu, REST routes, Plugins-screen link and notices (R34, ADR-0010).
- `Settings::forget_module()` (for add-on uninstall routines) and `Settings::reload()`; settings of unknown modules are kept (R34, ADR-0008).
- REST `POST optikit/v1/modules/{id}` answers 503 `optikit_busy` when the settings lock cannot be taken.

###### Project
- GitHub Actions disabled in the repository settings (R35).

<a id="release-v111"></a>

### v1.1.1: OptiKit 1.1.1

- Tag `v1.1.1` → commit `6c01c06dea93418c89f9af6a232e9e9bdff79483` (target `6c01c06dea93418c89f9af6a232e9e9bdff79483`)
- Published 2026-12-25T19:05:19Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.1.1
- Asset `optikit-1.1.1.zip`: 93954 bytes, SHA-256 `25eeef16b064bb7b2df886a4c2d4ded43af0eb06377785b0d6457936b671027d` (3 downloads)

**Release notes**

###### [1.1.1] - 2026-12-25

###### Changed
- Tested up to WordPress 7.2 (was 6.9) in `readme.txt`.

Install: upload `optikit-1.1.1.zip` (built locally with `tools/build-zip.sh`).

<a id="release-v110"></a>

### v1.1.0: OptiKit 1.1.0

- Tag `v1.1.0` → commit `25880fda3e6e464e04335407b5a2a86218900c6b` (target `25880fda3e6e464e04335407b5a2a86218900c6b`)
- Published 2026-12-25T18:55:59Z by farhadsakhaei; original URL: https://github.com/DediData/OptiKit/releases/tag/v1.1.0
- Asset `optikit-1.1.0.zip`: 93935 bytes, SHA-256 `e0aadd3cf851ee47f122310c91a02a85b2f0c98ed564403889e865f54cdfbee8` (2 downloads)

**Release notes**

###### Added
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

###### Changed
- Admin UI redesigned: modern cards, switches, pill tabs, centered table headers, admin colour-scheme aware, one RTL-ready stylesheet (logical properties) instead of `admin.css` + `admin-rtl.css`.
- All admin DOM is built with `createElement`/`textContent`/validated `setAttribute`; no HTML strings in JavaScript (ADR-0007).
- Development process: no GitHub Actions; local checks only; every change is a branch + PR squash-merged immediately and released (ADR-0006).

###### Removed
- The GitHub Actions CI workflow added during 1.1.0 development (ADR-0006).
- Bundled Bootstrap and Font Awesome loaders and their settings page; Meta Booster placeholder (ADR-0004). The 1.0.x option `optikit` is deleted on update.
- Runtime `get_plugins()` call, Singleton base class and reflection-based autoloader.


Install: download `optikit-1.1.0.zip` below and upload it under Plugins > Add New > Upload Plugin (top folder `optikit/`).

## Release asset checksums

Every asset of every release, as downloaded on the export date (`sha256sum` format: hash, two spaces, `<tag>/<file>`), followed by its size in bytes. The files themselves are not in git; a copy was kept outside the repository.

```text
b8a9e5e1a6b1fc5deeb5539d6302c53d62bdf5b7777a94b451913859da4a4a6b  v1.16.0/optikit-1.16.0.zip  715376
8b26db8e9fff3fcce9fd2b6cb76f16a1acf3f48be1619d97a41ed755f56aed90  v1.15.0/optikit-1.15.0.zip  696856
c2423e3e42234b57f8413404087cea99860b341b485e33a65c87122c27a53cba  v1.14.1/optikit-1.14.1.zip  679832
dab381fb0d329f7924c8b678b5d66d4b3d49b04b99d08f99eb3cc45d554a8393  v1.14.0/optikit-1.14.0.zip  678166
1ae7a2fbdc758779590e8fa0f30a47b78c32b93a932dc53b33b486747da81cfa  v1.13.3/optikit-1.13.3.zip  602143
4aef4dedce48c50d7542eddf171f76af5a01dbb358768e63a1ebbcf03c2d4e99  v1.13.2/optikit-1.13.2.zip  600466
d46703cbe75921a7bd998ecb94133e6dcface209316a73a4661da14284a0ef62  v1.13.1/optikit-1.13.1.zip  597505
d62e47dd6f129fc17e16fe8561d0f530a43fd1fdc9527e987d00747c9033677d  v1.13.0/optikit-1.13.0.zip  597408
abf9ddb46ad6ec36eb1bedf4e0848f8146399da00052d10680b0a1621f47b04b  v1.12.0/optikit-1.12.0.zip  587347
ab45aca418d15da14f749a6a8a313ab89a7b6c6c1d23dac73d22abc7b94971cf  v1.11.0/optikit-1.11.0.zip  492581
6d656e02c8c4da5210106de5041145cb4ddfbd3f5b4a7e52a555a84891333000  v1.10.0/optikit-1.10.0.zip  459315
86abaf05639ef070e0933bd337494422cf356571687c582a2698d07de2ef0420  v1.9.0/optikit-1.9.0.zip  390254
8b65626eae84f2bca5b8d47c72afbc141534b19cfe6b6bce3fc7f77320a29c2a  v1.8.0/optikit-1.8.0.zip  1692488
3c2b1f9f037992da29a4d38c923e5016eac0e42f03ba50c8c09aa460e0291dce  fonts-1/assistant-hebrew-wght-normal.woff2  6472
7eaf6282cfab122b99ffd62a122fc27b6c3c8f2c65b56ff9b3a25badbc64887d  fonts-1/assistant-OFL.txt  4613
8b0cb5b49af7ae2dafe70a3f10eeec3c7c8fa26d1592d4a747b2a256f2eea8c2  fonts-1/estedad-arabic-wght-normal.woff2  54236
0417da48fc44780476e074f02f8400028ee704b3e222be5855fa6d960b9200ca  fonts-1/estedad-OFL.txt  4388
b9ede1d1afa4b7e38b89405d3ecbdbc233db2ce4d09ab24aae2913693f1eb4ff  fonts-1/heebo-hebrew-wght-normal.woff2  11088
30b4273e07751578fc7e0e01fd2fc2d46ea5bdf65fc7cc58da854dca541da8dd  fonts-1/heebo-OFL.txt  4381
acd06f15cea96ca6e93655ceeaa10537c0920eb0568bf32fecf82864fcf27528  fonts-1/ibm-plex-sans-arabic-arabic-300-normal.woff2  40796
1b4244b65b40e53189c449de3ce11a63a1c775a6edd8d9d7be05c67adb53587b  fonts-1/ibm-plex-sans-arabic-arabic-400-normal.woff2  38724
66dfef7fda7e5d9c5ffb54a2c3f48083df5170b2c612c459c269d256987b6771  fonts-1/ibm-plex-sans-arabic-arabic-500-normal.woff2  41196
cea6d97a5e9fab27bf5cb6259ee36288eff77f5500991c00a38c19fa5159b6a5  fonts-1/ibm-plex-sans-arabic-arabic-600-normal.woff2  41512
2a44540776d2bd5cfa377804ef3104eddc930ccc8da4a582319ade5ad849a869  fonts-1/ibm-plex-sans-arabic-arabic-700-normal.woff2  40036
37784b44044a4ffd9256702b7c0982c37e5c8887ba90c6dca0479aea93dc898d  fonts-1/ibm-plex-sans-arabic-OFL.txt  4363
72df9828b1f4f9188360171a63a4d799c4bbb90c9bb4aa0783ec0f639f48a578  fonts-1/inter-cyrillic-ext-wght-normal.woff2  25008
0d5174e53fd0f68a521bda9803aaf8a0ad223f3093c2c7a7fc3c9e261b2f47e9  fonts-1/inter-cyrillic-wght-normal.woff2  18084
c6fe6df2ee08bcd8c79e2c50db965f03dcf12a63a49233402a2a8a6bdfce4f57  fonts-1/inter-greek-ext-wght-normal.woff2  10532
82e58a8dd5ed367f44a68d569ca5b1dbf8829881a6f2caf945961eedd59213c1  fonts-1/inter-greek-wght-normal.woff2  18308
94a98d06adb9dec204fdd3e93b5f4358959297d6757c6643a48b780ee71ffe4b  fonts-1/inter-latin-ext-wght-normal.woff2  81768
a2e46a1e7f9840d0f73f82010cb9acc0dd4e625de19e29b5b0ecf7ad14d27750  fonts-1/inter-latin-wght-normal.woff2  46628
5b9321a4298cfeb6b34354164a1c3afc3db114569984c502b9b35d988fd58c57  fonts-1/inter-OFL.txt  4377
eee01ddd86492d5b424c871c66fd08971ac511ab9db412c1b8a87a9d266dd180  fonts-1/inter-vietnamese-wght-normal.woff2  9332
10fc9fbd8a084e64044fcb483ecdf9696f5bc836fd920f1ebdfad0da9e4bcf73  fonts-1/markazi-text-arabic-wght-normal.woff2  38600
3dbd57839ffb6ca4f9b274de6ddfae5e676778f19eeb6469a2dd4da1a62b850b  fonts-1/markazi-text-OFL.txt  4392
5875c9b603ed918c7666857df77130e923d77fa6357d184a9266b04c42ad124a  fonts-1/mikhak-arabic-wght-normal.woff2  33568
071f566f77f4d56b39c15c9f685bc8806b04a1a9543ad6c5f3806497996d046f  fonts-1/mikhak-OFL.txt  4386
c47924f643f833f98f437597532f01a60bfd266430af4395308e25902e1b5193  fonts-1/noto-kufi-arabic-arabic-wght-normal.woff2  119996
07fc70bfeb985cc1a87a8587d0a0c80bab11c86c9dc3fd95b6f0cb332f983e96  fonts-1/noto-kufi-arabic-OFL.txt  4382
ad5fae35ef0cb3566b14ead27db9d35711dd7952debf8cf73b09df488394626f  fonts-1/noto-naskh-arabic-arabic-wght-normal.woff2  90528
a7a5a25eb188bf1cd96982030d53e23c33485c69b1044a562254226857ee13af  fonts-1/noto-naskh-arabic-OFL.txt  4382
899a613561d969e720ee279c74fdc881bacad016e494ea350b5b3544c7d8abf1  fonts-1/noto-sans-arabic-arabic-wght-normal.woff2  162140
07fc70bfeb985cc1a87a8587d0a0c80bab11c86c9dc3fd95b6f0cb332f983e96  fonts-1/noto-sans-arabic-OFL.txt  4382
0c2da86f44e620ab292b0811763b471fbcaf9808aee2b7dc686cd449d54f4a25  fonts-1/noto-sans-cyrillic-ext-wght-normal.woff2  69624
8d17679b1d908f639c2a061ecd4cb0271bf9f6c518b444a31fc34b6e60200a4e  fonts-1/noto-sans-cyrillic-wght-normal.woff2  19804
98dba5d50707827e7d466161786f4daa1f530432ba64fba2f8b5483c62349a36  fonts-1/noto-sans-greek-ext-wght-normal.woff2  10220
e4ac49abf3e894652a4b5dfed51d50db9b976ce161c392d8f1bd79d81a9e5b6d  fonts-1/noto-sans-greek-wght-normal.woff2  21340
808923d2d65f8a553ab19241bece7c903d6751534064f3c8d52126b6c3e97feb  fonts-1/noto-sans-hebrew-hebrew-wght-normal.woff2  11756
9b9fe028b5ba74d231659a1bbaf0ed09b11e759d1ca6a070999e16d151616b47  fonts-1/noto-sans-hebrew-OFL.txt  4382
919666f35680b6c5ee1fe7313746b5ccd84ee9f2a70d0391bea5b93fddb90da4  fonts-1/noto-sans-latin-ext-wght-normal.woff2  164224
7bbe93b2eed72893c381cdde56b14e99bb22e746897fb322062ad0410243003c  fonts-1/noto-sans-latin-wght-normal.woff2  37656
cee9892f9f0cc8fe882c9e9537ee6a89621d86ee7ceaf70b02e2b2b1c25c061a  fonts-1/noto-sans-OFL.txt  4396
4e6b17374cf71a29dcf3e4e21bbbbcdf8af3ae4351f59fc6222b7b5b8c06bd02  fonts-1/noto-sans-vietnamese-wght-normal.woff2  13924
4d01dea7e7b3acf6b3b7c66005c0a82e1d66f674511de6182a67006c28aef382  fonts-1/open-sans-cyrillic-ext-wght-normal.woff2  49028
9be261d0e70ea13a7019ec360da0e537d936354504280cbe84bb9648ea0fdfff  fonts-1/open-sans-cyrillic-wght-normal.woff2  26540
e8a5c11ac4edb860c4994dff89e24947bf28ae0e438452169614cd18002956db  fonts-1/open-sans-greek-ext-wght-normal.woff2  4520
2906768471934bb4650f5a5949652968bfcb34a39b57521dfb32f6fe1bcef777  fonts-1/open-sans-greek-wght-normal.woff2  20876
08a454cf7f7c174882caadf6a1f2870df83ea4817f5bcb0ee478c1a926fe3b8b  fonts-1/open-sans-latin-ext-wght-normal.woff2  34300
2f1177e60743f90e780bbba4cfa3697dc36af84efe45f81757631c7da98b87ae  fonts-1/open-sans-latin-wght-normal.woff2  50668
fbbbcfef55318de350562559b671360de6d597112ecc5c73881b05092db89602  fonts-1/open-sans-OFL.txt  4389
b6eda271c53deb67b9772f2c5eac68063e205541e49506b96870e4cecf7986a2  fonts-1/open-sans-vietnamese-wght-normal.woff2  16008
ede4451ac9f1e8d36424ea91fd6676739c90b095c528b928172937f7ebe99a43  fonts-1/parastoo-arabic-400-normal.woff2  21256
8a873177efe18946a512f90ce65bc934c3227d7c4f8dc0089020fdf36b210d5d  fonts-1/parastoo-arabic-700-normal.woff2  22604
43d8d3fc679037e8bb33cecb02da63a536a45d31974ef419855a72a4d2c75da6  fonts-1/parastoo-OFL.txt  4372
58b3df2caa42a7622e7319206af0bf228b25b0112177c6d8480eedbefadbec31  fonts-1/rubik-hebrew-wght-normal.woff2  8548
472cbe7c25441df63e9c7864b43eb3c0f4b3df950c66a76224e6cfe1eae843fb  fonts-1/rubik-OFL.txt  4384
f922c35e2e6198c31edd662dbb051dac4238865293dedfb491016b5120eceb90  fonts-1/sahel-arabic-wght-normal.woff2  38412
4de56cc5fc458113a5704ec4d850191e640396008a6e45ff2a70d67ea6c5c74f  fonts-1/sahel-OFL.txt  4518
91e258bc9c3cee3544826088f85ef92658167fcb3257cc8cde763f2313503618  fonts-1/samim-arabic-400-normal.woff2  22148
5c3620942e4370c408824e06e78da329b1036865601cdc365ad6819e287d9830  fonts-1/samim-arabic-500-normal.woff2  23608
43506415256477dd301bff1db658c160f81b74527af5e12d9efeccc5a149d194  fonts-1/samim-arabic-700-normal.woff2  23976
3040cd96c27bc48257e35016bcfe65f1c214d63f7771d2e292a467bb07d09a52  fonts-1/samim-OFL.txt  4460
7b7a839209f55dd0367537c37279be53aa1b2bc499ece85497692c2d04239991  fonts-1/SHA256SUMS  7251
e4589d2a30620812cc3485b5209b222647a5a5c0fd75e285696e032b6cf8fbd6  fonts-1/shabnam-arabic-300-normal.woff2  22008
6f8f708116ada93368f35565612ef499dffa022d4d6d4ef1f8baac16378d818f  fonts-1/shabnam-arabic-400-normal.woff2  20580
4a78e75bf0b88e760b173fef4c5ba2d653078ccb0e4794f9c4b43d6b6de2d133  fonts-1/shabnam-arabic-500-normal.woff2  21916
ddfa4285ed6c45bf731d840bbb9d1f9b9bafcf24c020be00a56af15516c7872b  fonts-1/shabnam-arabic-700-normal.woff2  22332
1db30dc6cadf551c27ad2547ec24a20c8ecd5440e458add9067ae70895151c52  fonts-1/shabnam-OFL.txt  4457
44ec6bb069eb82b448e88d24e44801c282d94ce8f986b0e6c879f5058cbf6649  fonts-1/source-sans-3-cyrillic-ext-wght-normal.woff2  10004
32b21060539ad5f48d92ee0f905192d36ab51317c9191b1d6df5ca4db00f7579  fonts-1/source-sans-3-cyrillic-wght-normal.woff2  17784
7c05f06a317ee012e2f8c8306ecd57a52451e5bda0bbf0c98e96671c3a758f4e  fonts-1/source-sans-3-greek-ext-wght-normal.woff2  8588
e605eeedb124e995836566ab4f30db714f188267f199f99baa3bf7502ba99309  fonts-1/source-sans-3-greek-wght-normal.woff2  13804
35969afcce12c0697726a2d798fa3a1c55ba60204d9fb83e52b4ddadf29fd3d2  fonts-1/source-sans-3-latin-ext-wght-normal.woff2  57628
841377d394fe8c0f266dd2d9e2b14d7a646f933b41dacc46aedf087f620d390b  fonts-1/source-sans-3-latin-wght-normal.woff2  28980
ed86f375d70bd39238d13b2ba5bd3bed20b3fe4847fa1356a63f380d2b26a8a5  fonts-1/source-sans-3-OFL.txt  4486
fd6e5b94c2f0dd7ba3ade39a5c4521c3bb49778b85508b1c278d53a26c322d6f  fonts-1/source-sans-3-vietnamese-wght-normal.woff2  9556
821f838a75ed3d645e1d0021794dcf0a0628d502bf21acbf5cc0b573eb3d9f1c  fonts-1/vazirmatn-arabic-wght-normal.woff2  44380
17e355067c8284f47743a1ee3b1ef7ff684ff0601eda357f9353b10b3016ab31  fonts-1/vazirmatn-OFL.txt  4391
8246a4af14357037fa77abe0f7d7c482c1123ff669f4025307636a74abcd9fe5  v1.7.0/optikit-1.7.0.zip  1687453
cf35b25db4e5f8665420d6197ad17f8acdbcb89e63a6d9051eb26b9cec54ebe0  v1.6.1/optikit-1.6.1.zip  1654172
dadf6fb7b7c5083d709e9670b663b54978478d21b4101870a32076024d89bc23  v1.6.0/optikit-1.6.0.zip  1652924
94e7974472464b1e5eaae501eb6a6bca1a007db04179f1cf321cd8e4a9b45f44  v1.5.0/optikit-1.5.0.zip  252077
657a6bf9065ff6bf1e49ef4332e4fc68cd997d5944e28bd005ea5dc3fadc92b0  v1.4.0/optikit-1.4.0.zip  182214
9e0a35a657b4ecd8df6b4f3148251f21e7d24a372e27502eaee21836076d957c  v1.3.0/optikit-1.3.0.zip  153603
047bb69be04b6039a292fa73cc7f18c093ca40272095dd62daeae5a7ca543534  v1.2.0/optikit-1.2.0.zip  131499
6642fbc28f3ff877c39bfe57e14c0ecf32600bbfbb9a8acb510c779e1fadcfd4  v1.1.2/optikit-1.1.2.zip  102506
25eeef16b064bb7b2df886a4c2d4ded43af0eb06377785b0d6457936b671027d  v1.1.1/optikit-1.1.1.zip  93954
e0aadd3cf851ee47f122310c91a02a85b2f0c98ed564403889e865f54cdfbee8  v1.1.0/optikit-1.1.0.zip  93935
```
