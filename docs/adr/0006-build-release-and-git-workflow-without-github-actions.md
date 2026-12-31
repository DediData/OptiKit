# ADR-0006: Build, release and Git workflow without GitHub Actions

- Status: Accepted
- Date: 2026-12-25
- Supersedes: the CI workflow part of REQUIREMENTS R9 and the "do not merge without the owner" rule R13 (both from the 1.1.0 skeleton work).

## Context

The 1.1.0 skeleton added `.github/workflows/ci.yml`. GitHub Actions runs are billed and were already refused on the private add-on repository; the owner decided that no GitHub Actions are used at all. The owner also wants a fast, predictable flow from change to installable release, minified assets for speed, and Semantic Versioning so sites can update.

## Decision

1. **No GitHub Actions.** `.github/workflows/` is removed and must not be re-added. Every build, check and test runs locally (developer machine or the agent sandbox): `composer check` (php -l, PHPCS/WPCS + PHPCompatibilityWP, PHPStan level 8), Plugin Check (`wp plugin check optikit`), `node --check` on JS, and a runtime smoke test on a local WordPress.
2. **Minified assets with source maps.** Human-readable sources stay in the repository and in the release zip (WordPress.org guideline 4). `tools/build-assets.sh` minifies them with esbuild (run through `npx`, development only, nothing installed into the plugin) into `*.min.js` / `*.min.css` plus `*.map`. The outputs are committed. PHP enqueues the `.min` files; with `SCRIPT_DEBUG` it enqueues the sources.
3. **Git flow.** Every change goes on a new English-named branch (e.g. `feat/…`, `fix/…`, `docs/…`), then a pull request to `main`, which is squash-merged immediately by the agent after local checks pass; the branch is deleted after the merge. Nothing is pushed directly to `main`. Branch names, commit messages, PR titles and descriptions are English.
4. **Semantic Versioning and a release per merge.** Versions are MAJOR.MINOR.PATCH. The plugin header `Version`, the version constant, `readme.txt` `Stable tag`, and `CHANGELOG.md` always agree. After each merge a GitHub release `vX.Y.Z` is created on the merge commit, with English notes taken from `CHANGELOG.md` and a distributable zip built locally by `tools/build-zip.sh`: it honours `.distignore` and the zip's top folder is the plugin slug (`optikit/`).

## Consequences

- No hosted CI signal on PRs; the PR description and `docs/WORKLOG.md` record the local checks that were run, and they are the validation of record.
- Asset changes need `tools/build-assets.sh` before committing; a PR whose `.min` files are stale is not ready.
- Every merged change is installable from a GitHub release zip; WordPress.org SVN deployment remains a separate, manual step.

## Note (2026-12-31, owner)

A release is needed only when the release zip changes. A change that touches only files `.distignore` leaves out of the zip (`docs/`, `tools/`, `tests/`, AGENTS.md, CHANGELOG.md, README.md, development configuration) is merged without a release; its CHANGELOG entry, if any, waits under `[Unreleased]` for the next release. A change to `readme.txt` alone (no code change, no version change) also needs no release: the owner copies `readme.txt` into WordPress.org SVN `trunk` and `tags/<stable tag>` manually, which WordPress.org allows without a version bump, and it ships in the zip with the next release. Any other change to a shipped file is released.
