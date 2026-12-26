# ADR-0027: Applying fonts per script and area without breaking icons or code

- Status: Accepted
- Date: 2026-12-27

## Context

Owners want a different font for the admin, the editors and optionally the site, per script (R70). Admin and editor stylesheets set fonts on many elements, so a font on `body` alone does not reach them; a careless universal rule breaks Dashicons and other icon fonts and makes code areas proportional.

## Decision

1. **Script modules.** One module per script: `fonts` (Latin, Greek, Cyrillic, Vietnamese; every language), `fonts-arabic` (Arabic-script languages, new pseudo-language `arab`), `fonts-hebrew` (he, yi; pseudo-language `hebr`). The pseudo-languages live in `Optikit\Core\Languages::GROUPS` next to `rtl`, so a module lists one badge instead of a dozen codes. Script modules are language modules (ADR-0021), so a script's font choices are only visible where that language is relevant. All extend `Optikit\Fonts\Font_Module`; settings `font`, `admin`, `editor`, `frontend`.
2. **One stack per area** (`Optikit\Fonts\Manager`): families of the enabled modules for that area (general first), then the WordPress admin system stack. Each @font-face carries its subset's `unicode-range`, so scripts mix correctly in one line. Families are private names (`'OptiKit Vazirmatn'`) to avoid clashing with a theme's faces. Missing files are skipped (no broken requests).
3. **Admin**: `:where(body.wp-admin, body.wp-admin :not(<exclusions>)){font-family:<stack> !important}` — zero specificity, important to win over component styles, never on icon-font or code elements (Dashicons classes, `.ab-icon`, `.wp-menu-image`, TinyMCE icons, `i`, `[class*="icon"]`, Font Awesome, `code`, `pre`, `kbd`, `samp`, `tt`, `var`, `.code`, `.wp-editor-area`, CodeMirror). Pseudo-elements are never targeted; icon glyphs are drawn by `::before` with their own font. Code areas get `Consolas, Monaco, monospace`.
4. **Editors**: the block editor canvas through `block_editor_settings_all` styles (scoped to the canvas by core; works with the iframe); the classic editor through TinyMCE `content_style`. Text elements only; code stays monospace.
5. **Front end** (opt-in): `html body` and form controls inherit; heading fonts of the theme are kept. On block themes (6.1+) the font is added to the theme's `fontFamilies` through `wp_theme_json_data_theme` (existing families kept), so it can be used in Global Styles — the theme.json path preferred by the owner; classic themes and WordPress 6.0 use the inline CSS only.

## Consequences

- Fonts mix per script; turning a module off removes its font everywhere at once.
- Elements whose class contains "icon" keep the default font even when they hold text (safe side).
- Requires browsers with `:where()`/`:is()`/complex `:not()` (all browsers WordPress supports in 2026); older browsers simply keep the default fonts.
