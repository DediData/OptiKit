# ADR-0056: Public-facing text targets an international audience

- Status: Accepted
- Date: 2026-12-31
- Requirements: R128

## Context

OptiKit has universal modules (performance, security, cleanup, editor, fonts) and Persian/Iran-specific ones (Jalali and Persian text tools, Iranian payment gateways and forms). The readme used to describe the Iran-specific modules in detail, which made the plugin look like an Iranian-only plugin to other users. The owner wants OptiKit to be attractive to non-Iranian users as well.

## Decision

- Public-facing text (readme.txt, plugin description, WordPress.org assets, the module catalogue and README.md) leads with the universally useful features.
- Persian and Iran-specific modules are mentioned briefly there; their detail lives in the module's own settings help and in the docs.
- Compliance content (External services, Source code of minified files, Fonts and licenses) stays complete regardless of length.
- New modules are designed to work for international users first, with Iranian specifics (Jalali dates, toman/rial, Iranian fields) as locale-aware options rather than a separate product, where that is practical.

## Consequences

- The readme Description was reorganised accordingly (R127), at 1,987 words, well under WordPress.org's 2,500-word limit.
- Future readme and catalogue edits follow this order and tone.
