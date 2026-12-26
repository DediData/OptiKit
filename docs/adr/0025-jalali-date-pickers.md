# ADR-0025: Jalali date pickers write core's Gregorian fields

- Status: Accepted
- Date: 2026-12-27

## Context

Editors on Persian sites want to pick the publish date in the Jalali calendar (R67). Replacing core's date components, or converting on save in PHP, risks wrong dates, conflicts with other plugins and breakage when core changes the editor.

## Decision

1. The module `jalali-date-picker` (contexts admin; languages fa) adds Jalali fields next to core's controls and only writes core's own Gregorian values; no PHP save hook is added, so WordPress saves the date exactly as without the module (including timezone and `post_date_gmt`).
2. Block editor: a plugin (`wp.plugins.registerPlugin`) renders into the `PluginPostStatusInfo` slot (Summary/Status panel; `wp.editor` on 6.6+, `wp.editPost` before). It shows the Jalali date and, on "Change", day/month/year/hour/minute fields; "Apply" validates the Jalali date and calls `editPost( { date: 'YYYY-MM-DDTHH:MM:SS' } )` with the same local string core uses. No core component is patched.
3. Classic editor (publish box) and Quick Edit: a Jalali day/month/year row is inserted before core's `.timestamp-wrap` and kept in sync with `mm`/`jj`/`aa` (both directions, change events dispatched); Quick Edit rows are found with a `MutationObserver` on `#the-list`. Only core's fields are submitted.
4. Inputs accept Persian, Arabic-Indic and Latin digits; invalid dates (e.g. 30 Esfand in a common year, 31 Dey) are refused with `aria-invalid` / an alert and nothing is written.
5. Settings: `editors` (block, classic, quick_edit) and `digits` (Persian/Latin). Assets load only on `post.php`/`post-new.php` (block or classic, by `WP_Screen::is_block_editor()`) and `edit.php`; DOM built with `createElement`/`textContent` only.

## Consequences

- Turning the module off changes nothing in saved data; core's controls always remain available.
- If core renames the slot or the classic field names, the picker silently does not appear; core's own date controls keep working.
