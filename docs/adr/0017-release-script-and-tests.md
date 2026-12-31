# ADR-0017: Release script, minimal PHPUnit suite and smoke test

- Status: Accepted
- Date: 2026-12-26
- Refines: ADR-0006 (local build and release), REQUIREMENTS R23 (no pointless tests)

## Context

Releases were assembled by hand (version in six places, POT header, assets, zip, Plugin Check, GitHub release), which is error-prone. The owner allows only tests that are truly needed; the audit identified behaviour that regressed or is security-relevant and hard to see by reading the code.

## Decision

1. **`tools/release.sh X.Y.Z [--publish] [--target=<sha>] [--skip-plugin-check]`**: bumps the header, constant, `readme.txt` Stable tag, `.phpstan/bootstrap.php` and turns `[Unreleased]` in CHANGELOG.md into `[X.Y.Z] - date` (refuses when readme.txt has no `= X.Y.Z =` entry or CHANGELOG has nothing unreleased); runs `composer check`, PHPUnit (when `OPTIKIT_WP_PATH` is set), `node --check` and the anti-XSS grep; rebuilds assets and fails when the committed `.min`/`.map` were stale; regenerates the POT and checks its version; builds the zip; runs Plugin Check on the zip contents (errors listed in `tools/plugin-check-allow.txt` are expected, none for the core); with `--publish` creates the GitHub release `vX.Y.Z` on the merge commit with the CHANGELOG notes and uploads the zip (`GITHUB_TOKEN`). WordPress.org SVN deployment is **not** part of it (a manual step by the owner, ADR-0053). The add-on has the same script with its own configuration block.
2. **PHPUnit** (`composer test`, PHPUnit 9 for PHP 7.4 compatibility) against a real local WordPress (`OPTIKIT_WP_PATH`), restoring OptiKit's options after each test. Only these tests, each with a reason in its file header: schema sanitizing; writes from stale `Settings` objects keep each other (ADR-0008); fail-safe threshold; `forget_module()`; registry metadata and path rules including a symlinked plugin folder (ADR-0010) and `module_for_file()`; REST 401/403/404 and `optikit_pro_required`, validated settings save. The add-on tests the Jalali conversion table and fallback-vs-intl formatting.
3. **`tools/smoke.sh`** (wp-cli + curl, `OPTIKIT_WP_PATH`, `OPTIKIT_URL`): front page, REST 401s, emoji script on/off, XML-RPC 403/200, invalid value warning, export/import round trip, faults command; restores the settings it found.
4. `tests/`, `phpunit.xml.dist` and `tools/` are excluded from the zip (`.distignore`); PHPCS excludes `tests/` (PHPUnit conventions).

## Consequences

- A release is one command plus the PR flow; the GitHub release is created by the same script after the squash-merge.
- Tests need a disposable local WordPress; they are run before every release and recorded in WORKLOG.

## Note (2026-12-31)

`--publish` takes the GitHub repository from `GITHUB_REPO` or, when it is not set, from the `origin` remote (`tools/github-repo.sh`); the script has no built-in repository name. The font download repository written into `src/Fonts/Catalogue.php` is set separately in `tools/build-font-catalogue.php` (`OPTIKIT_FONT_REPO`, default `DediData/OptiKit`, ADR-0034), on purpose not taken from the git remote: installed sites download from that address.
