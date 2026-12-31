# ADR-0055: Moving the repository: GitHub archive, portable tooling, move checklist

- Status: Accepted
- Date: 2026-12-31
- Amends: ADR-0017 (`tools/release.sh` no longer has a default repository), ADR-0034 (the font download repository is one explicit value in the generator)
- Requirements: R126
- Related: ADR-0053 (WordPress.org SVN deployment is manual and is not affected)

## Context

The owner plans to move the content of `DediData/OptiKit` to a different GitHub repository; the new name is not decided yet. Depending on how the move is done, pull requests, issues, releases and their comments may stay behind: a new repository filled with `git push --mirror` receives every commit, branch and tag, but none of the GitHub-only data. Nothing may be moved, deleted or reconfigured on the old repository as part of this decision.

An audit (2026-12-31) of everything that names the repository found one run-time dependency: **the font library downloads font files from the release `fonts-1` of this repository** (`src/Fonts/Catalogue.php` `DOWNLOAD_BASE = https://github.com/DediData/OptiKit/releases/download/`, ADR-0034). Every site running 1.9.0 to 1.16.0 has this address compiled in. Everything else is links (module "Documentation" links, About tab, readme.txt), documentation, or the release tooling. The full list is in `docs/REPOSITORY_MOVE.md`.

## Decision

1. **Archive the GitHub-only data in git.** `docs/history/GITHUB_ARCHIVE.md` holds, as exported through the GitHub REST API on 2026-12-31 at `main` = `387b3a9` (v1.16.0): every pull request (number, title, state, branch, dates, merge commit, the commits of its branch, full description, comments, reviews and review comments), every issue (there are none), every release (tag, name, commit, date, notes) with the name, size and SHA-256 of each of its 98 assets, and the repository settings (description, topics, homepage, default branch, merge buttons, branch protection, Actions state and workflows, names of secrets and variables, webhooks, deploy keys, Pages, collaborators, labels). PR descriptions and comments are kept as written (English and Persian). The asset files are not committed; their checksums are, and every downloaded asset matched GitHub's own digest.
2. **No repository name in the release tooling.** `tools/github-repo.sh` prints the repository the tools publish to: `GITHUB_REPO` if set, otherwise the `origin` remote (https or ssh, github.com only), otherwise it fails. `tools/release.sh --publish` uses it, so after the move updating the remote is enough.
3. **The font download address stays explicit.** `tools/build-font-catalogue.php` takes the font repository from one variable (`$font_repo`, environment `OPTIKIT_FONT_REPO`, default `DediData/OptiKit`) instead of two hard-coded strings; its output is unchanged. It is deliberately not taken from the git remote: the address is a contract with installed sites, and a build in a fork or after the move must not change it by accident.
4. **No change to shipped code or links now.** `DOWNLOAD_BASE`, the `docs_url` links, the About tab link, the Fonts tab text and readme.txt keep naming `DediData/OptiKit` until the new name is known and the move is done; `docs/REPOSITORY_MOVE.md` lists every place and what to change. Guessing a name now would break working links.
5. **Recommended way to move: GitHub "Transfer repository" (to another owner) or "Rename" (same owner), not a new repository.** Both keep pull requests, issues, releases, release assets, comments and stars, and GitHub redirects the old web, git and API addresses (including `releases/download/...`) to the new ones, so installed sites keep downloading fonts. The redirect lasts as long as nobody creates a new repository with the old name `DediData/OptiKit` (or the old owner renames into it); that name must stay unused. If a new, separate repository is used instead (`git push --mirror`), the old repository must stay as it is (it may be archived, read-only), with its release `fonts-1`, for as long as any site runs 1.9.0–1.16.0, and the new repository needs its own `fonts-1` release with the same files before a release pointing there ships.
6. **No release for this change.** It changes only `docs/` and `tools/`, which `.distignore` leaves out of the zip; the owner said docs/tooling-only changes need no release (2026-12-31). This is the exception to ADR-0006 §4 for changes that leave the zip byte-for-byte as it is; the next code change releases normally.

## Consequences

- The PR history, release notes and asset checksums survive any way of moving, inside the repository itself.
- `tools/release.sh --publish` fails with a clear message when neither `GITHUB_REPO` nor a github.com `origin` remote is available, instead of publishing to a default repository.
- After the move, the steps in `docs/REPOSITORY_MOVE.md` (remote, readme.txt, plugin links, font address in a new release, docs, OptiKit-Pro docs) must be done in one PR and one release; WordPress.org SVN is deployed manually by the owner as before (ADR-0053), and the readme.txt changes reach WordPress.org only through that deployment.
- Other DediData repositories: OptiKit-Pro names `DediData/OptiKit` only in documentation and a PHPStan stub comment; fold-pro, `DediData/tools` (history only) and DediData System have no code that reads this repository. DediData System polls GitHub releases only for the products configured on its Products page (documented: OptiKit Pro and Fold Pro) and for its own updates (`DediData/system`); the free core has no update client and updates from WordPress.org.
