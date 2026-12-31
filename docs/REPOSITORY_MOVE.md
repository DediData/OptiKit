# Moving the repository: what depends on its name

Checklist for moving this repository away from `DediData/OptiKit` (ADR-0055). Audit of 2026-12-31 at `main` = `387b3a9` (1.16.0). The new name is not known yet; `<NEW>` below stands for the new `owner/name`.

The GitHub-only data (pull requests, issues, releases, settings) is archived in [history/GITHUB_ARCHIVE.md](history/GITHUB_ARCHIVE.md).

## Status (2026-12-31): done, the name stayed `DediData/OptiKit`

The move was made onto the existing repository `DediData/newplaceforoptikit` (the starred one), then the names were swapped (R127, note in ADR-0055):

1. Backups (outside this repository): mirror clones of both repositories, and an export of the old repository's GitHub data.
2. All branches and tags of `DediData/OptiKit` pushed to `DediData/newplaceforoptikit` (`main` = `28da20e`, 24 tags); default branch `main`; its old `master` (SoftEther VPN installer) deleted; description, merge buttons, issues/projects/wiki and "Actions disabled" set as on the old repository.
3. All 24 releases re-created (`fonts-1` first, then `v1.1.0`–`v1.16.0`): same tag, name, notes, commit, flags and the same 98 files; every upload's SHA-256 matched the archive; `v1.16.0` marked latest.
4. `DediData/OptiKit` → **`DediData/OptiKit-legacy`** (archived, read-only; keeps PRs #1–#24 and the original releases), then `DediData/newplaceforoptikit` → **`DediData/OptiKit`** (about 3 seconds apart).
5. Checked after the rename: `https://github.com/DediData/OptiKit/releases/download/fonts-1/<file>` answers 302 → 200 for all 74 catalogue files, each with the catalogue's SHA-256; `fonts-1/SHA256SUMS` and `v1.16.0/optikit-1.16.0.zip` match the archive; `git ls-remote` shows `main` and the 24 tags identical to the old repository; `DediData/newplaceforoptikit` redirects (301) to `DediData/OptiKit`; `tools/github-repo.sh` prints `DediData/OptiKit`.

Because the name did not change, the "After the move" steps 3–6 below are not needed: no link, readme.txt text, `DOWNLOAD_BASE` or OptiKit-Pro doc has to change, and no release is needed. The rest of this file is kept as the audit of 2026-12-31.

Things that differ from the old repository: pull requests opened here start at #4 (the old VPN installer's closed PR "Erdincsk firewall" is #1 and stays; #2 and #3 were issues deleted there earlier); PR numbers #1–#24 in the docs refer to `DediData/OptiKit-legacy`; the 10 forks are forks of the old VPN installer; stars and watchers are those of the starred repository. Update 2026-12-31: the owner deleted `DediData/OptiKit-legacy` after the move; its PRs and releases are preserved in `docs/history/GITHUB_ARCHIVE.md` (and a git mirror plus the release files are kept outside the repository). Never rename `DediData/OptiKit` again without re-checking the font URLs.

## Choose how to move

| | Transfer or Rename on GitHub (recommended) | New repository + `git push --mirror` |
|---|---|---|
| Commits, branches, tags | kept | kept (PR branches `refs/pull/*` are not pushed: GitHub refuses them) |
| Pull requests, issues, comments, reviews | kept | lost (archived in `docs/history/GITHUB_ARCHIVE.md`) |
| Releases and their assets (zips, `fonts-1`) | kept | lost: re-create them (at least `fonts-1`) |
| Old URLs (web, `git clone`, API, `releases/download/...`) | redirected to the new place | old repository must stay online, or they break |
| Font downloads on installed sites (1.9.0–1.16.0) | keep working through the redirect | keep working only while the old repository and its `fonts-1` release stay |
| Settings (merge buttons, Actions disabled, collaborators) | kept | set again by hand |

Settings → General → "Transfer ownership" (another owner or organisation) or "Repository name" (same owner). Only an owner/admin can do it in the GitHub web UI; the receiving owner must accept a transfer. **After a transfer or rename, never create a new repository named `DediData/OptiKit`**: that ends the redirects, and installed sites would download fonts from whatever is published there (the SHA-256 check still refuses wrong files, so fonts would fail to install rather than be replaced).

If a new repository is used instead: keep `DediData/OptiKit` (archive it: Settings → Archive, read-only, releases stay downloadable) with its `fonts-1` release for as long as sites run 1.9.0–1.16.0; never delete it or that release.

## Run-time dependency (shipped in the plugin)

| File | What | Effect if the old address stops working | Change after the move |
|---|---|---|---|
| `src/Fonts/Catalogue.php:25` | `DOWNLOAD_BASE = 'https://github.com/DediData/OptiKit/releases/download/'` | Installing or repairing a downloadable font fails (admin error, WP-CLI error); fonts already installed keep working; visitors are never affected. | Re-create the `fonts-1` release on `<NEW>` with the same 75 files (checksums in the archive), then `OPTIKIT_FONT_REPO=<NEW> php tools/build-font-catalogue.php` (or edit the one line), and release. Sites can also be pointed at a mirror with the filter `optikit_font_download_url`. |
| `src/Fonts/Catalogue.php:18`, `src/Fonts/Installer.php:292` | comments | none | regenerate / edit with the line above |

There is no update client for the free plugin: it updates from WordPress.org (Plugin URI is `https://wordpress.org/plugins/optikit/`, no `Update URI`, no GitHub Updater headers). No site updates OptiKit (free) from GitHub releases.

## Links shipped in the plugin (redirect after Transfer/Rename; 404 after a mirror move if the old repository disappears)

| File | What |
|---|---|
| `src/Admin/Tabs/About_Tab.php:82` | "Source code on GitHub" link on the About tab |
| `src/Admin/Tabs/Fonts_Tab.php:75` | text "Downloaded from the OptiKit releases on GitHub (DediData/OptiKit)." (translatable: update `languages/optikit.pot` and `languages/optikit-fa_IR.po`/`.mo` line 1888–1889) |
| `modules/{fonts,fonts-arabic,fonts-hebrew}/module.php` | `docs_url` → `docs/FONTS.md` |
| `modules/{jalali-date-picker,jalali-dates,jalali-url-archives,persian-date,persian-digits,persian-zwnj-fixer}/module.php` | `docs_url` → `docs/DEVELOPER_API.md` |
| `modules/refund-bank-details/module.php:28` | `docs_url` → ADR-0039 |
| `features/payments/feature.php:30`, `features/payment-forms/feature.php:24` | `docs_url` → `docs/PAYMENTS.md`, `docs/PAYMENT_FORMS.md` |
| `readme.txt` lines 71, 86, 97, 110, 114, 118 | developer docs links, "developed in the open on GitHub" link, font details link, and the **External services** disclosure of the font download address (must name the address actually used) |

All of these change in one PR with a version bump and a release; readme.txt reaches WordPress.org only with the owner's manual SVN deployment (ADR-0053).

## Development tooling

| File | State |
|---|---|
| `tools/release.sh` | No default repository any more: `--publish` uses `tools/github-repo.sh` (`GITHUB_REPO`, else the `origin` remote). After the move: `git remote set-url origin https://github.com/<NEW>.git`. |
| `tools/github-repo.sh` | Reads the remote; nothing to change. |
| `tools/build-font-catalogue.php` | `$font_repo` (env `OPTIKIT_FONT_REPO`, default `DediData/OptiKit`): change only together with a `fonts-1` release on the new repository (see above). |
| `composer.json` | Package name `dedidata/optikit` is a Composer name, not a URL; not published on Packagist. Keep, or rename if the owner wants. |
| `.github/workflows/` | None (ADR-0006). GitHub still lists the removed `CI` workflow of 1.1.0 in its registry; Actions are disabled. After a mirror move: disable Actions on the new repository again (Settings → Actions → Disable, or `PUT /repos/<NEW>/actions/permissions` `{"enabled": false}`, R35). |
| `package.json`, `block.json`, CHANGELOG compare links | none name the repository |
| Repository secrets, variables, webhooks, deploy keys, Pages, branch protection | none exist (see the archive) |

## Documentation naming the repository

Update to `<NEW>` after the move: `AGENTS.md:10`, `docs/FONTS.md:50`, `docs/MODULE_API.md:54` (example), `docs/SECURITY.md:7`, `README.md` if a link is added. Leave as history (accepted ADRs are never rewritten; past entries stay true for their date): `docs/adr/0002`, `docs/adr/0034`, `CHANGELOG.md` (1.9.0 entry), `docs/REQUIREMENTS.md` R14/R35, `docs/history/GITHUB_ARCHIVE.md`.

## Other repositories

| Repository | References | Action |
|---|---|---|
| `DediData/OptiKit-Pro` | Documentation only: `AGENTS.md:9`, `docs/ARCHITECTURE.md:3`, `docs/DECISIONS.md:3`, `docs/SECURITY.md:3`, `docs/REQUIREMENTS.md:14`, `docs/PROJECT_LOG.md:35`, `docs/WORKLOG.md:99`, `docs/adr/0001,0002,0004,0005,0007` (links to the core's docs), `.phpstan/optikit-core-stubs.php:3` (comment). Pro's `Update URI` is `https://dedidata.com/optikit-pro/` and its readme links to wordpress.org; no run-time use of this repository. | Update the docs links after the move (links redirect after Transfer/Rename). |
| `DediData/fold-pro` | none | none |
| `DediData/tools` | history only (`docs/REQUIREMENTS.md` R-28, `docs/WORKLOG.md`: tests of the removed `wporg-deploy` against old releases) | none |
| `DediData/system` (DediData System) | no code names this repository. `Licensing\ProductService::sync()` polls `/repos/<repo>/releases/latest` for each product on the Products page (`products.repo`, documented products: OptiKit Pro, Fold Pro); `Updater\UpdateService` polls its own repository (`DediData/system`). | Owner: check on the Products page that no product uses `DediData/OptiKit` (the free core is not sold, so none should). |

## After the move (in order)

1. `git remote set-url origin https://github.com/<NEW>.git` in every clone (this workspace: `optikit/`).
2. Transfer/Rename: check that `https://github.com/DediData/OptiKit/releases/download/fonts-1/SHA256SUMS` still answers (redirect) and that `tools/github-repo.sh` prints `<NEW>`.
   Mirror: re-create the releases that matter (at least `fonts-1` with the 75 files, same names; optionally the `vX.Y.Z` zips from the archive copy, verified with the SHA-256 list), set the repository description ("OptiKit - modular WordPress toolkit (free core, wordpress.org edition)"), disable Actions, add collaborators.
3. One PR on the new repository: the shipped links and readme.txt (tables above), the Fonts tab string + POT/fa_IR, `DOWNLOAD_BASE` only if the fonts are served from `<NEW>`, the docs listed above, a new ADR; version bump and release (`tools/release.sh`).
4. Owner: deploy that release to WordPress.org SVN manually (ADR-0053) so the readme.txt links and External services text are current there.
5. OptiKit-Pro: update the documentation links (docs-only PR).
6. Keep the name `DediData/OptiKit` unused (Transfer/Rename) or the old repository online with `fonts-1` (mirror).
