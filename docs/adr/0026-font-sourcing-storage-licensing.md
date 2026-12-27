# ADR-0026: Fonts are bundled in the plugin (OFL only, with license files)

- Status: Superseded by ADR-0034 (2026-12-28)
- Date: 2026-12-27

## Context

The font manager (R70, R71) offers twelve fonts for three script groups. The owner requires local serving (no runtime CDN), OFL fonts only with their license files, and a decision between bundling the fonts and downloading them into uploads on an explicit admin action (disclosed in the readme), considering WordPress.org size limits and guidelines.

Measured: the normal-style variable WOFF2 files of the needed subsets total about 1.36 MB (Latin fonts 146–337 KB each for seven subsets, Arabic-script fonts 44–162 KB, Hebrew fonts 6–12 KB). WordPress.org accepts plugin zips up to 10 MB. A first implementation downloaded the files from pinned Fontsource packages on jsDelivr with SHA-256 checks; the WordPress.org **Plugin Check** reports every such URL as `OffloadedContent` (an error, in the reviewers' tool) — `cdn.jsdelivr.net`, `raw.githubusercontent.com` and `github.com/…/raw` are all on its list of offloading services, even when the files are only fetched once by an admin. Downloading would also need an "External services" disclosure, outgoing HTTPS, a writable direct filesystem, and failure handling.

## Decision

1. **Bundle** the fonts in `assets/fonts/<slug>/` with the license as `OFL.txt` next to the files. No download code and no third-party URL in the plugin.
2. The files and `src/Fonts/Catalogue.php` (per font: name, private family name, source package and version, license, and per face: subset, file, SHA-256, weight range, `unicode-range`) are produced by the development tool `tools/build-font-catalogue.php` from pinned Fontsource packages (`@fontsource-variable/<font>@6.0.0`), normal style, only the subsets each module needs. The tool refuses a package whose LICENSE is not the SIL Open Font License. The tool runs on a developer machine only and is not shipped.
3. Fonts are served from the plugin URL (`plugins_url()`); the browser downloads a face only when text in its `unicode-range` appears, so unused fonts and subsets cost nothing at run time.
4. Adding or updating a font = change the list in the tool, run it, commit the files and the catalogue, release.

## Consequences

- The release zip grows from about 0.27 MB to about 1.6 MB, well within WordPress.org limits; no external service, no consent or disclosure needed, works offline and on read-only filesystems.
- Every update of the plugin ships the fonts again (they rarely change).
- More scripts (Devanagari, Thai, CJK) would add much more weight; CJK fonts (several MB) would need a separate decision.
