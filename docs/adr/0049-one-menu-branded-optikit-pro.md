# ADR-0049: One menu, branded "OptiKit Pro" while the add-on is active; no Pro teasers with Pro

- Status: Accepted (§4 amended by ADR-0050: planned Pro entries stay listed with a "Coming soon" badge while OptiKit Pro is active)
- Date: 2026-12-29
- Amends: ADR-0048 (the "addon" card text is never shown: with OptiKit Pro active there are no locked cards), ADR-0007 (screen header)
- Requirements: R104

## Context

Owner report (2026-12-29 23:28): with OptiKit and OptiKit Pro both active, the admin menu still reads "OptiKit"; he expected the Pro one. By design there is ONE menu (Pro is an add-on and adds no menu of its own), but while Pro is active and detected the menu label and the page title must read "OptiKit Pro", with a Pro badge/version, and every upgrade teaser and locked card must disappear.

Detection itself worked (the header already showed the "Pro v1.4.0" version badge, so `OPTIKIT_PRO_VERSION` was defined); the core simply never branded the menu or title, and kept showing catalogue cards (ADR-0048) next to an active Pro.

## Decision

1. `Optikit\Core\Plugin::pro_active()` is the single Pro check: `OPTIKIT_PRO_VERSION` is defined (OptiKit Pro defines it in its main file), filterable with `optikit_pro_active`. It means "the add-on is active", not "the license is valid"; the license is Pro's business (Pro ADR-0013, its License tab and notices).
2. `Plugin::brand_name()` returns "OptiKit Pro" while Pro is active, otherwise "OptiKit" (a brand name, not translated). It is used for the top-level menu label (and so the first submenu item), the screen's `<title>` page title and the screen header `<h1>`. There is still exactly one menu (slug `optikit`); OptiKit Pro adds none. Feature screens keep their own titles; their header shows the same version badges.
3. The header corner keeps showing both versions ("OptiKit vX" and the dark "Pro vY" badge) while Pro is active.
4. While Pro is active there are no upgrade teasers at all: no locked or "Coming soon" catalogue cards on the Modules tab, none in the Pro tab table (it lists only modules the add-on registered; when there are none it says that this OptiKit Pro version adds no module yet and new ones appear when an update includes them), no "Learn about OptiKit Pro" button, no Pro notice. WP-CLI `module list` keeps listing catalogue entries with their status (an admin tool, not a teaser); REST/CLI refusals keep the ADR-0048 messages.
5. Without Pro nothing changes from ADR-0048: planned entries show "Coming soon", available ones "Available in OptiKit Pro" with Upgrade.

## Consequences

- An owner who installs OptiKit Pro sees "OptiKit Pro" in the menu and title and a clean screen without teasers. Pro modules that the add-on does not register (license not active, ADR-0013) simply do not appear; OptiKit Pro's own License tab and notice explain why.
- Any later Pro-only UI in the core must use `Plugin::pro_active()` instead of checking the constant directly.
