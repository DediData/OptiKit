# ADR-0035: Reset letter-spacing of Arabic-script text by language

- Status: Accepted
- Date: 2026-12-28

## Context

Themes and admin components often set `letter-spacing` on headings, buttons and labels. Arabic-script letters join; extra space between them breaks the joining (browsers do not suppress it), so Persian and Arabic words fall apart. The owner's old persian-font plugin set `letter-spacing: 0 !important` on `body *`, which also removed intended spacing from Latin text and icons. R85 asks for a sensibly scoped option with a sensible default.

## Decision

1. Arabic-Script Fonts gets a setting `letter_spacing` ("Reset letter-spacing for Persian/Arabic text"), **on by default**: when the module is on, the reset is wanted in practically every case, and it only touches Arabic-script text.
2. It applies to the same areas as the module's font (admin, editor, front end), so the front end is only changed when the owner chose to style it.
3. Scope by language, not by element: `:where(:lang(ar), :lang(fa), … every code of Languages::GROUPS['arab'])` and their `::before`/`::after` get `letter-spacing: normal !important`. `:lang()` follows the `lang` attribute inherited from `<html>` (site language on the front end, the user's language in the admin), so a Persian page is covered, while an element marked with another language (for example `lang="en"`) keeps its spacing. Hebrew and other RTL languages are not affected (their scripts do not join).
4. Editor canvases have no language attribute; there the whole content counts when the site language is written in the Arabic script (block editor canvas `body`, TinyMCE `body#tinymce`), plus `:lang()` for marked content.
5. Zero specificity (`:where`) with `!important`, so it wins over normal theme and component rules but is easy to override deliberately with another `!important` rule.

## Consequences

- Latin words inside a Persian page without their own `lang` attribute also lose theme letter-spacing; marking them `lang="en"` keeps it. Accepted: the page language is the right default.
- Works without choosing a font (the rule is printed even when the selected font is missing).
