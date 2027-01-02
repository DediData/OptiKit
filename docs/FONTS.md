# Fonts (OptiKit ≥ 1.9.0)

For site owners, developers and AI agents. Decisions: ADR-0034 (on-demand font library: source, pinning, storage, installer; supersedes ADR-0026), ADR-0027 (how fonts are applied), ADR-0035 (letter-spacing reset). Code: `src/Fonts/` (`Catalogue`, `Files`, `Installer`, `Library`, `Manager`, `Font_Module`), the Fonts tab (`src/Admin/Tabs/Fonts_Tab.php`, `assets/admin/js/tabs/fonts.js`), modules `fonts`, `fonts-arabic`, `fonts-hebrew`, WP-CLI `wp optikit font`.

## Modules

| Module | Script | Shown when | Fonts | Default |
|---|---|---|---|---|
| `fonts` (Fonts) | Latin, Latin Extended, Greek, Cyrillic, Vietnamese | always | Inter, Noto Sans, Open Sans, Source Sans 3 | Inter |
| `fonts-arabic` (Arabic-Script Fonts) | Arabic script (Persian, Arabic, Urdu …) | a language written in the Arabic script is active (pseudo-language `arab`: ar, arq, ary, azb, ckb, fa, haz, ps, prs, sd, skr, ug, ur) | Vazirmatn (bundled), Estedad, Sahel, Samim, Shabnam, Mikhak, IBM Plex Sans Arabic, Noto Sans Arabic, Noto Kufi Arabic, Noto Naskh Arabic, Markazi Text, Parastoo | Vazirmatn |
| `fonts-hebrew` (Hebrew Fonts) | Hebrew | he or yi is active (pseudo-language `hebr`) | Heebo, Rubik, Assistant, Noto Sans Hebrew | Heebo |

"Active" follows the language rule of ADR-0021. Category Fonts & Appearance, sub-group Fonts. The choice lists come from the catalogue (`Files::slugs( $script )`); a font that is not installed is labelled with its download size.

Settings of each module: `font` (select), `admin` (admin screens, default on), `editor` (block editor canvas and classic editor content, default on), `frontend` (the site, default off). Arabic-Script Fonts also has `letter_spacing` (default on, ADR-0035).

Several modules work together: each area gets one font stack, e.g. `'OptiKit Inter', 'OptiKit Vazirmatn', <system fonts>`. Every font is declared only for its script with `unicode-range`, so Persian text uses Vazirmatn and Latin text in the same line uses Inter.

## The catalogue (fonts and licences)

All fonts are under the SIL Open Font License 1.1 (checked by the build tool); the licence file is saved next to each installed font as `OFL.txt`. Files are byte-identical copies of the upstream WOFF2 files (renamed only).

| Font | Script, style | Upstream project | Taken from (pinned) | Notes |
|---|---|---|---|---|
| Inter | Latin, sans | github.com/rsms/inter | `@fontsource-variable/inter` 6.0.0 | variable 100–900, 7 subsets |
| Noto Sans | Latin, sans | github.com/notofonts/latin-greek-cyrillic | `@fontsource-variable/noto-sans` 6.0.0 | variable |
| Open Sans | Latin, sans | github.com/googlefonts/opensans | `@fontsource-variable/open-sans` 6.0.0 | variable |
| Source Sans 3 | Latin, sans | github.com/adobe-fonts/source-sans | `@fontsource-variable/source-sans-3` 6.0.0 | variable |
| Vazirmatn | Arabic, sans | github.com/rastikerdar/vazirmatn (v33.003) | `@fontsource-variable/vazirmatn` 6.0.0 | **bundled** (44 KB), variable 100–900 |
| Estedad | Arabic, sans | github.com/aminabedi68/Estedad (v8.5) | `@fontsource-variable/estedad` 6.0.0 | variable 100–900 |
| Sahel | Arabic, sans | github.com/rastikerdar/sahel-font | official release zip v3.4.0 (`Sahel-VF.woff2`) | variable 400–900, Arabic glyphs only |
| Samim | Arabic, sans | github.com/rastikerdar/samim-font (archived, final) | official release zip v4.0.5 (Without-Latin files) | 400, 500, 700; OFL (Latin glyphs from Open Sans, Apache 2.0, not included) |
| Shabnam | Arabic, sans | github.com/rastikerdar/shabnam-font (archived, final) | official release zip v5.0.1 (Without-Latin files) | 300, 400, 500, 700; OFL (Latin glyphs from Roboto, Apache 2.0, not included) |
| Mikhak | Arabic, rounded | github.com/aminabedi68/Mikhak | `@fontsource-variable/mikhak` 6.0.0 | variable 100–900, semi-handwriting |
| IBM Plex Sans Arabic | Arabic, sans | github.com/IBM/plex | `@fontsource/ibm-plex-sans-arabic` 6.0.0 | 300, 400, 500, 600, 700 |
| Noto Sans Arabic | Arabic, sans | github.com/notofonts/arabic | `@fontsource-variable/noto-sans-arabic` 6.0.0 | variable |
| Noto Kufi Arabic | Arabic, sans (Kufi) | github.com/notofonts/arabic | `@fontsource-variable/noto-kufi-arabic` 6.0.0 | variable |
| Noto Naskh Arabic | Arabic, serif (Naskh) | github.com/notofonts/arabic | `@fontsource-variable/noto-naskh-arabic` 6.0.0 | variable 400–700 |
| Markazi Text | Arabic, serif | github.com/googlefonts/markazitext | `@fontsource-variable/markazi-text` 6.0.1 | variable 400–700 |
| Parastoo | Arabic, serif | github.com/rastikerdar/parastoo-font (archived, final) | official release zip v2.0.1 (Without-Latin web files) | 400, 700 |
| Heebo, Rubik, Assistant, Noto Sans Hebrew | Hebrew, sans | (Google Fonts projects) | `@fontsource-variable/*` 6.0.0 | variable, Hebrew subset |

Every Arabic-script font was checked for the Persian letters پ چ ژ گ ک ی and the Persian digits ۰–۹ before it was added.

Not added (2026-12-28): **Yekan** (owner's decision); **Dana**, **IRANSans**, **Yekan Bakh**, **Kalameh** and other FontIran/fontiran.com fonts (commercial licences); **Tanha** (v0.10) and **Nahid** (v0.3.0) (pre-1.0, archived, Bitstream Vera/Apache/public-domain mix rather than OFL); **Gandom** (v0.8, pre-1.0, archived); **Lalezar** (OFL, but a display face with one weight; the font manager applies body fonts — revisit with heading fonts); **Noto Nastaliq Urdu** (OFL, but a calligraphic Nastaliq of 234 KB whose tall line height breaks admin layouts); **Readex Pro** (no Persian letters).

## Where fonts come from and where they live (ADR-0034)

- **Bundled:** Vazirmatn only, in `assets/fonts/vazirmatn/` (works offline; used meanwhile when a selected Arabic-script font is missing).
- **Downloaded on demand:** every other font, from the release assets of DediData/OptiKit (tag `fonts-1`): `https://github.com/DediData/OptiKit/releases/download/fonts-1/<file>`. Every file's size and SHA-256 (and the licence file's) are pinned in `src/Fonts/Catalogue.php`; a mismatch aborts the install.
- **Stored in** `wp-content/uploads/optikit-fonts/<slug>/` (`<slug>-<subset>-<weight>-normal.woff2` files and `OFL.txt`) and served from the site's own uploads URL. Nothing is ever loaded from another server by visitors or the admin.
- **When:** saving a font module (while it is on) or turning it on installs its font immediately; the Fonts tab has Install/Repair/Delete; imports, WP-CLI changes and plugin updates schedule a WP-Cron install. A font selected by an enabled module cannot be deleted.
- **Requirements:** outbound HTTPS to github.com (confirmed reachable from Iranian hosting by the owner, 2026-12-28, ADR-0039 context: no mirror needed); WordPress must write the uploads folder directly (`get_filesystem_method() === 'direct'`); `DISALLOW_FILE_MODS` disables installs.
- **Uninstall:** the folder is deleted with OptiKit's data unless "Keep OptiKit data when the plugin is deleted" is on.

## How they are applied (ADR-0027, ADR-0035)

| Area | How |
|---|---|
| Admin screens (incl. the block editor's interface) | inline style on `admin_enqueue_scripts`: every element under `body.wp-admin` except icon-font and code elements (`Manager::admin_exclude()`: generic icon classes and code, the audited `Manager::ICON_ELEMENTS` of WordPress and WooCommerce that set an icon font on the element itself, such as `.star-rating *`, and the filter `optikit_fonts_admin_exclude`; checked by `tests/AdminFontsTest.php` against the installed stylesheets), with `!important` at zero specificity (`:where()`); code areas keep `Consolas, Monaco, monospace`. |
| Block editor canvas | `block_editor_settings_all` → an editor style (scoped to the canvas iframe by core). |
| Classic editor | `tiny_mce_before_init` → `content_style` (single quotes only). |
| Classic editor font list (Classic Editor Toolbar, 1.22.0, ADR-0063) | `Manager::editor_font_choices()`: every font module's font on disk, whatever its areas, listed first in TinyMCE's font list (`Name=Family,sans-serif`); @font-face rules are added to `content_style` for fonts the editor area does not load already. Text set in such a font shows in it on the site only when the font module is also on for the front end. |
| Front end (`frontend` on) | inline style: `html body` and form controls inherit it; block themes (6.1+) also get the font in their font families (`wp_theme_json_data_theme`). |
| Letter-spacing (Arabic-Script Fonts, `letter_spacing` on) | in the module's areas: `:where(:lang(fa), :lang(ar), …)` (+ `::before/::after`) get `letter-spacing: normal !important`; in editor canvases the whole content when the site language is Arabic-script. |

## For developers

- `Optikit\Fonts\Manager::stack( 'admin' | 'editor' | 'frontend' )` returns the current font stack ('' when none).
- Filters: `optikit_fonts_admin_exclude` (array of CSS selectors that keep their own font in the admin; add elements that get an icon font on the element itself, e.g. `.my-rating` and `.my-rating *`; since 1.21.1), `optikit_fonts_location` (array `path`, `url` of the fonts folder), `optikit_font_download_url` ($url, $slug, $file, $release; e.g. a mirror — files are still checked by SHA-256), `optikit_module_saved_notices` (notices after a module save; the font library uses it to install fonts).
- An add-on can offer another script with a module class that extends `Optikit\Fonts\Font_Module` (sub-group `fonts`, a `font` select of catalogue slugs, areas `admin`, `editor`, `frontend`). New fonts are added through the build tool: add the definition, pin a release zip's SHA-256 in `tools/font-sources.sha256`, run `php tools/build-font-catalogue.php`, bump the `RELEASE` tag when files change, upload `build/fonts/<tag>/*` to that GitHub release, then release the plugin.
