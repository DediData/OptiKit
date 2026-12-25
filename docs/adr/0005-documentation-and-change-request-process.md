# ADR-0005: Documentation system and change-request process

- Status: Accepted
- Date: 2026-12-25

## Context

The project is developed largely by AI agents across many sessions. Agents need a reliable, current written source of truth: what the project is, how it is built, what was decided and why, and what is planned. The owner asked for an agent-readable documentation set kept up to date during development (same convention as the Fold Pro project).

## Decision

- Entry point `AGENTS.md`; reading order: `AGENTS.md` → `docs/ARCHITECTURE.md` → `docs/DECISIONS.md` → `docs/ROADMAP.md` → `docs/FEATURES.md` → `docs/SECURITY.md` → `docs/PROJECT_LOG.md` → `docs/FRONTEND.md`; also `docs/REQUIREMENTS.md`, `docs/WORKLOG.md`, `CHANGELOG.md`.
- Mandatory process:
  1. Every change request is first recorded in `docs/REQUIREMENTS.md` and `docs/ROADMAP.md` with status `Planned`, before implementation.
  2. After implementation it is marked `Done` in both, with entries in `CHANGELOG.md`, `docs/WORKLOG.md` and `docs/PROJECT_LOG.md`.
  3. Every project decision is recorded as an ADR in `docs/adr/` and indexed in `docs/DECISIONS.md`. Accepted ADRs are not rewritten; they are superseded.
  4. Docs are updated in the same pull request as the code they describe.
- All docs, commits, branches and PR texts are in English.

## Consequences

- Every PR carries doc changes; reviewers reject PRs that skip them.
- Agents can start from `AGENTS.md` without prior conversation context.
- The Pro add-on repository follows the same process and references this repository's API docs.
