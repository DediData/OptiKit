# Fonts (OptiKit ≥ 1.6.0)

For site owners, developers and AI agents. Decisions: ADR-0026 (where fonts come from, storage, licensing), ADR-0027 (how they are applied). Code: `src/Fonts/` (`Catalogue`, `Files`, `Manager`, `Font_Module`), font files in `assets/fonts/`, modules `fonts`, `fonts-arabic`, `fonts-hebrew`.

## Modules

| Module | Script | Shown when | Fonts | Default |
|---|---|---|---|---|
| `fonts` (Fonts) | Latin, Latin Extended, Greek, Cyrillic, Vietnamese | always | Inter, Noto Sans, Open Sans, Source Sans 3 | Inter |
| `fonts-arabic` (Arabic-Script Fonts) | Arabic script (Persian, Arabic, Urdu …) | a language written in the Arabic script is active (pseudo-language `arab`: ar, arq, ary, azb, ckb, fa, haz, ps, prs, sd, skr, ug, ur) | Vazirmatn, Noto Sans Arabic, Noto Naskh Arabic, Noto Kufi Arabic | Vazirmatn |
| `fonts-hebrew` (Hebrew Fonts) | Hebrew | he or yi is active (pseudo-language `hebr`) | Heebo, Rubik, Assistant, Noto Sans Hebrew | Heebo |

"Active" follows the language rule of ADR-0021 (site language; the admin user's language on that user's admin screens; or the "Show modules for all languages" option). Category Fonts & Appearance, sub-group Fonts.

Settings of each module: `font` (select), `admin` (admin screens, default on), `editor` (block editor canvas and classic editor content, default on), `frontend` (the site, default off).

Several modules work together: each area gets one font stack, e.g. `'OptiKit Inter', 'OptiKit Vazirmatn', <system fonts>`. Every font is declared only for its script with `unicode-range`, so Persian text uses Vazirmatn and Latin text in the same line uses Inter.

## Where fonts come from

- Only SIL Open Font License fonts, **bundled** in `assets/fonts/<slug>/` with their license as `OFL.txt` (ADR-0026). Nothing is downloaded and no other server is contacted.
- The files and `src/Fonts/Catalogue.php` come from pinned Fontsource packages (`@fontsource-variable/<font>@6.0.0`, normal style, variable weight, only the subsets each module needs) through the development tool `php tools/build-font-catalogue.php`, which refuses a non-OFL package and records each file's SHA-256.
- Pages load the files from the plugin URL; a browser downloads a face only when text of its `unicode-range` is on the page.

## How they are applied

| Area | How |
|---|---|
| Admin screens (incl. the block editor's interface) | inline style on `admin_enqueue_scripts`: every element under `body.wp-admin` except icon-font and code elements (`Manager::ADMIN_EXCLUDE`: Dashicons, admin-bar and menu icons, TinyMCE icons, `i`, `[class*="icon"]`, Font Awesome, `code`, `pre`, `kbd`, `samp`, CodeMirror …), with `!important` at zero specificity (`:where()`); code areas keep `Consolas, Monaco, monospace`. Icons draw from `::before` with their own font, so they keep working. |
| Block editor canvas | `block_editor_settings_all` → an editor style (core scopes it to the canvas iframe): body and text elements, code stays monospace. |
| Classic editor | `tiny_mce_before_init` → `content_style` (single quotes only, it is printed inside a JavaScript string). |
| Front end (`frontend` on) | inline style: `html body` and form controls inherit it; themes that set a font on headings keep it. On block themes (WordPress 6.1+), the font is also added to the theme's font families (`wp_theme_json_data_theme`), so it can be chosen in Appearance › Editor › Styles › Typography. |

## For developers

- `Optikit\Fonts\Manager::stack( 'admin' | 'editor' | 'frontend' )` returns the current font stack ('' when none) for your own CSS.
- An add-on can offer another script with a module class that extends `Optikit\Fonts\Font_Module` (settings `font`, `admin`, `editor`, `frontend`, and a `font` choice list of catalogue slugs); new fonts are added to the catalogue through the build tool (OFL only).
