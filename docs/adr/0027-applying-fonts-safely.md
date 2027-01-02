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

## Amendment (2027-01-02)

Decision 3 assumed that icon glyphs always set their own font on `::before`. That is wrong for several components: WordPress sets Dashicons on the element itself (`.star-rating .star{font:normal 20px/1 dashicons}` for the plugin and theme ratings on Plugins › Add New and in the plugin details window, `.qt-dfw` for the Text editor's distraction-free button, `.wp-admin-bar-arrow`, `[role="treeitem"] span[aria-hidden]` in the file editors) and WooCommerce does the same with its `WooCommerce` and `star` fonts (`.star-rating` in the Dashboard's Recent reviews, `.toggle-indicator` in the order attribution box, the rating elements of its blocks). Their `::before` inherits the font, so the admin font's `!important` on the element replaced the icon font and the glyphs showed as empty boxes (reported by the owner on 2027-01-02).

- The admin rule now excludes an **audited list** (`Manager::ICON_ELEMENTS`) in addition to the generic exclusions: every selector in the stylesheets of WordPress 7.2 (`wp-admin/css`, `wp-includes/css`, including Dashicons, buttons, media views, editor, admin bar, Customizer and the block packages) and WooCommerce 11.4 (admin, dashboard, blocks) that gives a non-pseudo element an icon font (Dashicons, WooCommerce, star, TinyMCE). Containers are excluded with their children (`.star-rating, .star-rating *`), because the glyph element is often a child of the element that has the font.
- `tests/AdminFontsTest.php` parses the stylesheets of the installed WordPress and WooCommerce and fails when such a selector is not covered, so a new release of either is caught by the test suite instead of by users.
- The exclusions are placed in a forgiving list (`:not(:is(…))`): a selector a browser does not understand is ignored instead of dropping the whole rule.
- Plugins that set an icon font on an element add their selectors with the filter `optikit_fonts_admin_exclude` (array of selectors; entries with `{`, `}`, `;`, `<`, `@`, a backslash or a comment are dropped). A CSS rule cannot test an element's computed font, so an audited list plus a filter is the robust option.
- The editors and the front end are not affected: they never apply the font to every element (editor content rules list text elements only; the front end sets the font on `body` without `!important`), which was checked in a browser with WooCommerce ratings and review stars.
