# Project log

Chronological project-level events (newest first).

## 2026-12-25
- Owner set standing rules (R15–R25): minified assets with source maps, no GitHub Actions, branch → PR → immediate squash-merge → release flow with SemVer, `dir="ltr"` Latin inputs, centered table headers, modern RTL-perfect UI, strict anti-XSS DOM rule, no pointless tests, lazy-loading tabs with real links, version badge. ADR-0006 and ADR-0007 accepted. `.github/workflows/ci.yml` removed.
- PR #1 (1.1.0) squash-merged into `main` and released as `v1.1.0` with `optikit-1.1.0.zip`; the first release of the modular core.
- Owner defined the OptiKit product vision: a modular toolkit, free core on WordPress.org plus a separate Pro add-on with all features (REQUIREMENTS R1–R13).
- New repository `DediData/OptiKit` created for the free core and made **public** by the owner (public development repo of the free plugin); `DediData/OptiKit-Pro` becomes the add-on.
- Version 1.1.0 core architecture built on branch `feat/core-architecture` (draft PR, not merged): module system, admin screen, two free modules, Pro catalogue, tooling, documentation system. ADR-0001 to ADR-0005 accepted.
- Placeholder Bootstrap, Font Awesome and Meta Booster code dropped (ADR-0004).
