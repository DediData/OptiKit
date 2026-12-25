# Roadmap

Planned and in-progress work. Every item is added here (and in REQUIREMENTS.md) with status `Planned` before implementation and marked `Done` afterwards.

## 1.1.0: modular core (feat/core-architecture)

| Item | Requirement | Status |
|---|---|---|
| Module system: `Plugin` container, `Module`, `Registry`, `Settings`, fail-safe | R1, R2, R6 | Done |
| Admin screen with module cards, switches, settings panels, REST endpoints | R7 | Done |
| Free modules: Disable Emojis, Disable XML-RPC | R8 | Done |
| Pro catalogue entry: Persian Date (Jalali), locked card | R3, R8 | Done |
| Remove placeholder Bootstrap / Font Awesome / Meta Booster, delete legacy option | R5 | Done |
| Tooling: composer, PHPCS, PHPStan, `.distignore`, POT (CI workflow later removed, R16) | R9 | Done |
| Documentation system and process | R11, R12 | Done |
| Public repository: README, readme.txt source link, no secrets / Pro code rule | R14 | Done |

## 1.1.0: owner rules of 2026-12-25 (evening, PR #1)

| Item | Requirement | Status |
|---|---|---|
| Minified CSS/JS with source maps, local build script | R15 | Done |
| Remove GitHub Actions; local checks only | R16 | Done |
| Git flow: branch → PR → squash-merge → delete branch → release | R17 | Done |
| SemVer and GitHub release with zip asset per version | R18 | Done |
| `dir="ltr"` on Latin inputs, centered table headers, modern RTL-perfect UI | R19, R20, R21 | Done |
| Anti-XSS DOM rule | R22 | Done |
| No pointless tests | R23 | Done |
| Lazy tabs with persistence, real links, deep links, history | R24 | Done |
| Version badge in the admin UI corner | R25 | Done |

## 1.1.1: compatibility (chore/tested-up-to-7-2)

| Item | Requirement | Status |
|---|---|---|
| Raise "Tested up to" 6.9 → 7.2; PATCH release 1.1.1 | R26 | Done |

## 1.1.2: audit fixes, release A (fix/audit-release-a)

| Item | Requirement | Status |
|---|---|---|
| Settings: single delta write path with fresh read and lock; stale Settings after legacy upgrade | R27 | Planned |
| Tab script URLs with `?ver=`, per-tab version, https on https screens | R28 | Planned |
| `el()` hardening (tag allowlist, denied attributes, URL attributes, forced `rel`) | R29 | Planned |
| REST detection by path prefix | R30 | Planned |
| Tab data errors: REST `WP_Error`, preload error with Retry | R31 | Planned |
| Symlinked add-on modules accepted | R32 | Planned |
| `readme.txt` disclosure of the Meta Booster removal; changelog gaps; no empty Screenshots | R33 | Planned |
| Low-severity fixes (script timeout/retry, listeners, XML-RPC 403, embed emoji styles, `optikit_capability`, unknown-module settings policy, stale docs) | R34 | Planned |
| GitHub Actions disabled in repository settings | R35 | Planned |

## Next (proposed, not yet requested)

| Item | Status | Notes |
|---|---|---|
| More free modules (e.g. disable embeds, remove jQuery Migrate, heartbeat control, hide WP version) | Proposed | Owner to choose the list. |
| Persian helpers in free (e.g. Persian digits in content, Arabic → Persian ya/kaf) vs. Pro | Proposed | Owner to decide the free/Pro split per module. |
| Dashboard search and filter (by category, on/off) once there are many modules | Proposed | |
| Import/export of `optikit_settings` | Proposed | |
| Screenshots and banner/icon assets for WordPress.org | Proposed | |

## Open questions for the owner

- (Answered 2026-12-25: no GitHub Actions; local checks only, ADR-0006.)

- Upgrade/"Learn about OptiKit Pro" link: currently `https://dedidata.com/` (filter `optikit_pro_url`). Which page should it point to?
- Default state of modules on a fresh install: all off (current). Should some modules be on by default?
