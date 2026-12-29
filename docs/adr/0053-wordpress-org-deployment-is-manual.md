# ADR-0053: WordPress.org SVN deployment is a manual step

- Status: Accepted
- Date: 2026-12-30
- Amends: ADR-0017 (release script: where the SVN deployment happens); ADR-0006 is unchanged (it already calls the deployment "a separate, manual step")
- Requirements: R120

## Context

ADR-0017 and several documents said the WordPress.org SVN deployment is done by a separate Rust tool in `DediData/tools` (`wporg-deploy`). The owner removed that tool entirely (2026-12-30).

## Decision

Deploying a release to the WordPress.org SVN repository is a manual step done by the owner, outside this repository. `tools/release.sh` keeps doing everything up to the GitHub release (it never touched SVN); no new deployment tool is added.

## Consequences

- References to the removed tool now say "manual, outside this repository" (tools/release.sh comment, AGENTS.md, ARCHITECTURE.md, ROADMAP.md, REQUIREMENTS.md R36, ADR-0017 note). No behaviour change.
