# ADR-0058: Module settings inline and collapsible on the Modules tab; Settings tab retired

- Status: Accepted (amended 2027-01-02 by ADR-0062: an open panel grows its card in its own column instead of spanning the row)
- Date: 2027-01-01
- Requirements: R133
- Amends: ADR-0022 (category-grouped Modules and Settings tabs), ADR-0007 (tab list)

## Context

Since 1.1.0 the OptiKit screen had a Modules tab (cards with on/off switches) and a separate Settings tab (one form per module). A module's "Settings" link jumped to the other tab, so turning a module on and configuring it meant two places, and the Settings tab also listed the forms of modules that were off. The owner asked for each module's settings to open inline under its card, without leaving the page, and for the preference to be recorded as a decision.

The same brief asked for an "Active modules only / All modules" view filter on the Modules tab (default: active only, remembered per admin). The owner dropped it the same day: it was meant for the time when settings lived on a separate page; with the settings inline under each card it is not needed. It was not built.

## Decision

1. **Inline, collapsible settings.** Each module card gets a "Settings" disclosure button (a `button` with `aria-expanded` and `aria-controls`, chevron icon that turns when open) in its footer. It opens a panel (`role="region"`, labelled "Settings of <module>", id `optikit-settings-<id>`) below the card's content with the module's form. Panels open independently (several may be open); an open card spans the whole row of the grid so the form has room. The form is built on first open.
2. **Only for modules that are on and have settings for this site.** The toggle is shown while the module is on and at least one of its fields is available for the site language (field-level `languages`, ADR-0057). Switching a module off hides its toggle and closes its panel; switching it on shows the toggle without a reload. Settings of a module that is off are kept (as before) and edited again after turning it on.
3. **Same save path.** The inline form saves with its own "Save settings" button through the existing REST route `POST optikit/v1/modules/{id}` (capability `manage_options`/`optikit_capability`, `wp_rest` nonce sent by `wp.apiFetch`, schema sanitizing and server validation with per-field errors). No new endpoint.
4. **Deep links.** `#optikit-settings-<id>` (the anchor the old Settings links used) or `&module=<id>` on the Modules tab opens that module's panel and scrolls to its card; opening or closing a panel updates the address fragment with `history.replaceState`. Old links `admin.php?page=optikit&tab=settings[&module=<id>][#optikit-settings-<id>]` are redirected server-side (`Dashboard::settings_tab_redirect()`) to the Modules tab; the browser keeps the fragment, so the panel opens. An add-on that registers its own `settings` tab keeps it (no redirect).
5. **One tab, one script.** The Settings tab (`Settings_Tab`, `tabs/settings.js`) is removed. The form builder moved into `assets/admin/js/tabs/modules.js` and the field descriptions into `Optikit\Admin\Module_Settings`; the Modules tab data carries each module's `sections`. admin.js emits `optikit:reveal` before scrolling to a deep-link target so a tab can prepare it (open a panel). Vanilla JS, safe DOM only (ADR-0007), logical CSS properties for RTL, no new library.
6. **Search** on the Modules tab also matches the section and field labels of a module's settings.

## Consequences

- One place to turn a module on and configure it; the screen has one tab fewer (Modules, Features, Fonts, Tools, Pro, About).
- An open panel moves its card to a new full-width row; the previous row may end with a gap. Cards keep their order (no `grid-auto-flow: dense`, which would reorder cards visually against the keyboard order).
- Bookmarks and links to the Settings tab keep working through the redirect.
- The strings of the Settings tab intro and empty state are gone; three new strings (Persian translation bundled).
- Tests: `tests/ModuleSettingsUiTest.php` (tab data, redirect, capability and nonce of the save path).

## Amendment (2027-01-02, ADR-0062)

The Modules tab shows at most two columns, built as two independent column stacks per group. An open panel no longer spans the row: it opens under its card in the same column, grows only that column and moves no card in the other column (R154). The consequence above about a new full-width row and a gap no longer applies; cards still keep their order and `grid-auto-flow: dense` is still not used.
