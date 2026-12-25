# Decisions

Index of Architecture Decision Records. Full records live in `docs/adr/` (format: Status, Context, Decision, Consequences, Date). Add a new ADR for every project decision; never rewrite an accepted ADR, supersede it.

| ADR | Title | Status | Date |
|---|---|---|---|
| [0001](adr/0001-modular-architecture-lazy-loading.md) | Modular architecture with lazy loading | Accepted | 2026-12-25 |
| [0002](adr/0002-free-core-pro-addon-split.md) | Free core on WordPress.org, Pro as a separate add-on plugin | Accepted | 2026-12-25 |
| [0003](adr/0003-single-settings-option-rest-toggles.md) | One autoloaded settings option, changed through REST | Accepted | 2026-12-25 |
| [0004](adr/0004-remove-placeholder-libraries.md) | Remove the placeholder Bootstrap, Font Awesome and Meta Booster code | Accepted | 2026-12-25 |
| [0005](adr/0005-documentation-and-change-request-process.md) | Documentation system and change-request process | Accepted | 2026-12-25 |
| [0006](adr/0006-build-release-and-git-workflow-without-github-actions.md) | Build, release and Git workflow without GitHub Actions | Accepted | 2026-12-25 |
| [0007](adr/0007-admin-ui-lazy-tabs-persistence-links-anti-xss.md) | Admin UI: lazy tabs, persistence, real links, no HTML strings | Accepted | 2026-12-25 |
| [0008](adr/0008-settings-delta-writes-with-lock.md) | Settings are changed by deltas on a fresh copy, under a short lock | Accepted | 2026-12-26 |
| [0009](adr/0009-admin-screen-hardening.md) | Admin screen hardening: el() allowlists, versioned tab scripts, tab failures | Accepted | 2026-12-26 |
| [0010](adr/0010-runtime-boundaries-context-capability-symlinks.md) | Request context by path prefix, filterable capability, symlinked add-ons | Accepted | 2026-12-26 |
| [0011](adr/0011-disable-xmlrpc-early-403.md) | Disable XML-RPC answers 403 early in "all" mode | Accepted | 2026-12-26 |
