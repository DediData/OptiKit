# ADR-0004: Remove the placeholder Bootstrap, Font Awesome and Meta Booster code

- Status: Accepted
- Date: 2026-12-25

## Context

The 1.0.x skeleton (published as OptiKit 1.0.x, its code then kept in `DediData/OptiKit-Pro`) bundled Bootstrap 5, Font Awesome 7 (CSS, JS, webfonts, source maps) and a `Meta_Booster` class, with options to load the libraries on the front end. The owner confirmed these were placeholder examples, not product features. They added several megabytes, front-end requests and an unrelated option.

## Decision

Remove all of them. The free core (this repository) is rebuilt without them and the Pro repository deletes them: library folders, the `Meta_Booster` class, the `Optikit_Options` Settings-API page, the Singleton and reflection autoloader, jQuery-based admin script and unused public/frontend asset folders. Keep the good parts: namespacing, an autoloader, GPLv3, text domain `optikit`, WordPress ≥ 6.0, PHP ≥ 7.4, the menu logo (`assets/images/logo.webp`).

## Consequences

- Sites that relied on OptiKit 1.0.x to load Bootstrap or Font Awesome lose those styles after updating; the readme changelog and upgrade notice say so.
- The legacy `optikit` option is deleted (ADR-0003).
- Any future shared library must be justified by an ADR (minimum dependencies).
