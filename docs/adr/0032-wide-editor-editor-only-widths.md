# ADR-0032: Wide Editor changes editor widths only, through editor styles

- Status: Accepted
- Date: 2026-12-27

## Context

The owner asked (R81) for a free module that makes the content area of the post editor wider: theme default, a custom width (px, %, rem) or full width, editor only, front end untouched, with wide/full aligned blocks still sensible, and optionally the classic editor too.

The width of the block editor canvas comes from three places:

1. block themes (theme.json): the variables `--wp--style--global--content-size` and `--wide-size`, and, for the post content, layout rules the editor prints for the root container with the resolved values (`.block-editor-block-list__layout.is-root-container > :where(:not(.alignleft):not(.alignright):not(.alignfull)){max-width:640px}`, `> .alignwide{max-width:1280px}`);
2. themes without layout support: core's default `.wp-block` width (840px) or the theme's own editor style;
3. the classic editor: the TinyMCE content `body`, styled by the theme's `editor-style.css`.

Changing the theme's data (`wp_theme_json_data_theme` filter) would also change the front end, and global-styles output may be cached across requests (persistent object cache), so it could leak to the site.

## Decision

1. Module `wide-editor` (category Editor, every language, off by default) runs only in the `admin` context. It never filters theme.json data, the front end, REST or feeds.
2. Block editor: a CSS string is appended to the editor settings' `styles` (`block_editor_settings_all`), which core injects into the canvas (iframe) only, and only when the editor context is `core/edit-post` (posts, pages, custom post types). The Site Editor, widget editors and Customizer keep the theme's widths so templates look as on the site. The CSS:
   - overrides `--wp--style--global--content-size` and `--wide-size` on `body` (the canvas body / wrapper) with `!important`;
   - overrides the root container's printed layout widths with a repeated-class selector (`.is-root-container.is-root-container.is-layout-constrained`) that wins on specificity with or without core's wrapper prefix;
   - for themes without layout support, sets the top-level blocks' `max-width` and gives wide blocks `min-width: min(width, 100%)`, so they keep the theme's (unknown) wide width but are never narrower than the content.
3. Wide width for block themes: `max(content width, theme wideSize)` (theme.json `layout.wideSize`, else 1100px). Full mode sets both to `100%` (of the padded canvas); full-aligned blocks are untouched.
4. Classic editor: an optional separate mode/width, appended to TinyMCE `content_style` (`body#tinymce{max-width:…}`), without quotes because the value is printed in a JavaScript string.
5. Widths are validated by a new shared helper `Optikit\Core\Css::length()` (number + `px` 320–3840, `%` 30–100, `rem` 20–240; normalized) both on save (`validate`) and again when printed, so a stored value that was changed by hand is never printed unchecked (an invalid stored value means "theme default").

## Consequences

- The front end is byte-identical with the module on or off (checked).
- The module relies on core class names (`is-root-container`, `is-layout-constrained`, `block-editor-block-list__layout`, `wp-block`, `data-align`); a future core change of these names may need an update. Checked on WordPress 7.2 with a block theme (Ipsum) and a classic theme (Twenty Twenty-One).
- The editor shows content wider than the site does; this is the purpose of the module and is said in its description.
