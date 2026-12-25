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
| Tooling: composer, PHPCS, PHPStan, CI workflow, `.distignore`, POT | R9 | Done |
| Documentation system and process | R11, R12 | Done |
| Public repository: README, readme.txt source link, no secrets / Pro code rule | R14 | Done |

## 1.1.0: owner rules of 2026-12-25 (evening)

| Item | Requirement | Status |
|---|---|---|
| Minified CSS/JS with source maps, local build script | R15 | Planned |
| Remove GitHub Actions; local checks only | R16 | Planned |
| Git flow: branch → PR → squash-merge → delete branch → release | R17 | Planned |
| SemVer and GitHub release with zip asset per version | R18 | Planned |
| `dir="ltr"` on Latin inputs, centered table headers, modern RTL-perfect UI | R19, R20, R21 | Planned |
| Anti-XSS DOM rule | R22 | Planned |
| No pointless tests | R23 | Planned |
| Lazy tabs with persistence, real links, deep links, history | R24 | Planned |
| Version badge in the admin UI corner | R25 | Planned |

## Next (proposed, not yet requested)

| Item | Status | Notes |
|---|---|---|
| More free modules (e.g. disable embeds, remove jQuery Migrate, heartbeat control, hide WP version) | Proposed | Owner to choose the list. |
| Persian helpers in free (e.g. Persian digits in content, Arabic → Persian ya/kaf) vs. Pro | Proposed | Owner to decide the free/Pro split per module. |
| Dashboard search and filter (by category, on/off) once there are many modules | Proposed | |
| Import/export of `optikit_settings` | Proposed | |
| Screenshots and banner/icon assets for WordPress.org | Proposed | |
| Raise "Tested up to" once tested on the current WordPress release | Proposed | Plugin Check reports the current release as 7.2; the owner asked for 6.9. |

## Open questions for the owner

- Upgrade/"Learn about OptiKit Pro" link: currently `https://dedidata.com/` (filter `optikit_pro_url`). Which page should it point to?
- GitHub Actions: this repository has `.github/workflows/ci.yml` as requested, while Fold Pro decided not to use GitHub Actions (its ADR-0002). Keep CI here or run checks locally only?
- Default state of modules on a fresh install: all off (current). Should some modules be on by default?
