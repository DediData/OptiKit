# Front end and admin UI

Rules: REQUIREMENTS R15, R19–R22, R24, R25; decisions ADR-0006 (build) and ADR-0007 (tabs, anti-XSS).

## Front end

OptiKit core loads **no** CSS or JavaScript on the public site. A module that needs front-end assets enqueues them itself, only on pages that use them, without jQuery, minified with a source map (below), and documents them here. Future user-facing pages follow the same pattern as the admin screen (shell + real links + per-page data + per-page script).

## Admin screen (`admin.php?page=optikit`)

### Shell (server-rendered, `src/Admin/Dashboard.php`)

- Top-level menu "OptiKit", capability `manage_options`, icon `assets/images/logo.webp`, position 81.
- Header: logo, title and the **version badge** in the inline-end corner: `OptiKit vX.Y.Z`, plus `Pro vX.Y.Z` when `OPTIKIT_PRO_VERSION` is defined (R25). `<hr class="wp-header-end">` keeps WordPress notices below the header.
- Dismissible Pro notice (only without the add-on, remembered per user); its link opens the Pro tab.
- Tab bar: one real `<a href="admin.php?page=optikit&tab=<id>">` per tab, `aria-current="page"` on the active one. Right-click / middle-click / Ctrl-click open a real page; deep links load that tab directly; an unknown `tab` falls back to `modules`.
- One empty `<section data-optikit-panel="<id>">` per tab; all but the requested tab are `hidden`.

### Tabs (ADR-0007)

| Tab | Data (PHP) | Script | Content |
|---|---|---|---|
| `modules` | `src/Admin/Tabs/Modules_Tab.php` | `assets/admin/js/tabs/modules.js` | Rendered by `ctx.categoryView()` (ADR-0022): sticky bar with one link per category (real `<a href>` + count) and a search box; sections per category (`optikit_categories` order, heading + count) and sub-groups (language badge + sub-group); search updates counts and hides empty sections/links. Cards with switch, language badge(s) and note (ADR-0021), Pro badge, status line (`aria-live`); locked Pro cards with lock and Upgrade link. Inline settings (ADR-0058): a "Settings" disclosure button (`aria-expanded`, `aria-controls`) shows while the module is on and has fields for this site; it opens a panel `#optikit-settings-<id>` (`role="region"`) under the card, built on first open; the card grows in its own column (two column stacks per group, ADR-0062). Fields of Module API v2 (ADR-0018): sections as `fieldset`/`legend`, help text and errors linked by `aria-describedby`, `show_if` hides and disables fields, list repeater with Add/Remove, multiselect as checkboxes, colour as text + picker; Save per form through `ctx.saveModule()` (REST, nonce); server errors (`data.errors`) appear under each field with `role="alert"`. `#optikit-settings-<id>` or `&module=<id>` opens a panel (admin.js emits `optikit:reveal` before scrolling); old `tab=settings` links are redirected here. Search also matches settings labels. |
| `tools` | `Tools_Tab.php` | `tabs/tools.js` | Export (downloads a JSON file through a Blob URL created by the script), Import (file input `dir="ltr"`, Check file = dry run, Import, report list), "Keep OptiKit data when the plugin is deleted" switch. |
| `pro` | `Pro_Tab.php` | `tabs/pro.js` | Add-on status (active with version, or a "Learn about OptiKit Pro" call to action) and a table of Pro modules (Module, Category, Status). |
| `about` | `About_Tab.php` | `tabs/about.js` | How OptiKit works, versions table (OptiKit, OptiKit Pro, WordPress, PHP), links. |

Flow:

1. PHP enqueues `admin.min.js` (shell) and the script of the tab in the URL, and prints `window.optikitAdminConfig` (tabs map with label/script/url, current tab, that tab's data, REST paths, common strings) as JSON with `JSON_HEX_*` flags.
2. `admin.js` shows the current tab and mounts it from the preloaded data.
3. First open of another tab: one `<script>` element for its file (URL only from the server-provided map, http/https only, always with `?ver=`) and `GET optikit/v1/admin/tabs/<id>` for its data, in parallel. The script calls `window.optikitAdmin.registerTab( id, { mount( root, data, ctx ) } )`. A script that has not registered within 15 s or fails to load, or data that fails (REST error, or `initial.error` for the preloaded tab), shows "This tab could not be loaded." with **Try again**, which injects a fresh `<script>` and fetches the data again (ADR-0009).
4. Later switches only toggle `hidden`. No code or data is fetched again; forms keep half-typed values. Data reloads only with a browser refresh, the panel's **Refresh** button (rebuilds that panel from fresh data) or a save (updates the saved part in place).
5. Plain left-clicks on `a[data-optikit-tab]` use `history.pushState`; `popstate` shows the tab in the URL, so Back/Forward work.
6. Cross-tab changes are DOM events: turning a module on/off emits `optikit:module-changed` `{ id, enabled }`; the Settings and Pro tabs update their badges in place. Tabs listen with `ctx.on( type, handler )`: the shell removes those listeners before a Refresh rebuilds the tab, so they never pile up.

`ctx` gives tab scripts: `el( tag, { class, text, attrs, on }, children )`, `on( type, handler )`, `sprintf`, `l10n`, `api`, `saveModule`, `emit`, `tabUrl`.

### Adding a tab (core or add-on)

Filter `optikit_admin_tabs`: `$tabs['<id>'] = array( 'label' => …, 'script' => <URL of the .min.js>, 'data' => callable, 'version' => '<add-on version>' )`. The callable returns plain data (strings are text, never markup); the script builds the DOM with `ctx.el()`. Ids match `[a-z0-9-]+`; invalid entries are dropped. The script URL gets `?ver=<version>` (default `OPTIKIT_VERSION`); on an HTTPS admin screen a non-https script URL drops the tab. An exception in the data callback becomes an error panel with Retry, not a broken screen.

## Anti-XSS rule (R22)

- Build DOM only with `document.createElement`, `textContent`, `setAttribute`/`className` with validated values and `addEventListener`. `el()` (ADR-0009) builds only allowlisted tags (no `script`, `style`, `iframe`, `object`, `embed`, `link`, `meta`, `base`, `template`, `svg`, `math`: they throw); accepts attribute names `[a-z]+`, `aria-*`, `data-*` only; always refuses `on*`, `style`, `srcdoc`, `srcset`, `imagesrcset`; allows only http(s) URLs in `href`, `src`, `action`, `formaction`, `poster`, `data`, `cite`, `background` and every entry of `ping`; and forces `rel="noopener noreferrer"` on any element with `target`.
- Never `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval`, `new Function` or a string `setTimeout`/`setInterval`. Before every merge: `grep -rnE "innerHTML|outerHTML|insertAdjacentHTML|document\.write|eval\(|new Function" assets` must find nothing.
- No HTML fragments are fetched; REST returns structured JSON (ADR-0007).

## Forms (R19)

- Inputs for Latin values carry `dir="ltr"` in every form, also in RTL: numbers (`int`), and strings whose schema has `'dir' => 'ltr'` or `'format' => 'email' | 'url'` (rendered as `type="email"`/`type="url"`). Free text uses `dir="auto"`.
- Booleans are switches (`input[type=checkbox][role=switch]` with a visible track) next to their label.

## Tables (R20)

Column headers (`thead th`) are centered; numeric/status columns use `.optikit-table__center`. Tables use WordPress `widefat striped` plus `.optikit-table`.

## Look and feel (R21)

- Clean cards (12px radius, soft shadow), generous spacing, pill tab bar, pill badges, 38×22 switches, 160ms colour/transform transitions only (cheap; disabled with `prefers-reduced-motion`).
- Colours follow the admin colour scheme via `var(--wp-admin-theme-color)` (fallback `#2271b1`). No UI libraries, no icon fonts beyond Dashicons.
- Fluid layout (R72, R154, ADR-0062): `.optikit` has no maximum width; it uses all the width WordPress gives the screen, and it is a size container (`container: optikit / inline-size`). Card grids (`.optikit-cards`) have one column, and exactly two equal columns (`repeat(2, minmax(0, 1fr))`) from `@container optikit (min-width: 700px)`, never more; 700px of content width is below the narrowest content area next to the folded admin menu (about 705px at 783px), so the switch happens once, at a window of about 722px, and never flips back as the window grows (the admin menu changes width at 782px and 960px). Settings cards align to the top (`align-items: start`). In the category view each group's grid holds two column stacks (`.optikit-cards--stacks` > `.optikit-cards__stack`, flex columns): the first half of the visible cards (the extra one when odd) in the first stack, the rest in the second, so the order is column by column (first column on the right in RTL) and matches the DOM and Tab order; on one column the stacks follow each other in the original order. An open settings panel grows only its own stack; search rebalances the split, a panel never does. `.optikit [hidden]` is always `display: none`. Only running text keeps a readable measure (`--optikit-measure`, 75ch): card descriptions, field help, intro and hero paragraphs. Check LTR and RTL at 1440, 1920 and 2560px, around 1000px and at phone width (390px) after layout changes, with a panel open in each column.

## RTL

- One stylesheet for both directions: only logical properties (`margin-inline-*`, `inset-inline-*`, `padding-block-*`, …). The only direction-specific rules are `.rtl` overrides for the switch knob `translateX` and the enabled-card accent bar. There is no `admin-rtl.css`.
- Test in an RTL locale (e.g. `fa_IR`) before merging UI changes.

## Assets and build (R15, ADR-0006)

| Source | Shipped minified | Loaded on |
|---|---|---|
| `assets/admin/css/admin.css` | `admin.min.css` + `.map` | OptiKit screen only |
| `assets/admin/js/admin.js` | `admin.min.js` + `.map` | OptiKit screen only (depends on `wp-api-fetch`) |
| `assets/admin/js/tabs/<id>.js` | `tabs/<id>.min.js` + `.map` | the tab in the URL (enqueued), others on first open |
| `assets/admin/js/tabs/tools.js` | `tabs/tools.min.js` + `.map` | Tools tab, on first open |
| `assets/admin/js/notices.js` | `notices.min.js` + `.map` | OptiKit screen, and any admin screen while a fault notice shows |

- `Admin\Assets::url( $path, $ext )` returns the `.min` file, or the source when `SCRIPT_DEBUG` is true. Versions use `OPTIKIT_VERSION`; tab scripts carry it in their URL (`?ver=`), also when loaded lazily.
- Build: `tools/build-assets.sh` (esbuild 0.24 via `npx`, `--minify --sourcemap`, JS target ES2017). Development only; commit sources and outputs together. Sources stay in the zip (WordPress.org guideline 4: human-readable code).
- JavaScript is plain browser JS (ES2017: `const`, arrow functions, `Promise`, `URL`, `CustomEvent`, `replaceChildren`), no jQuery, no framework.

## Accessibility

- Tab bar is a `<nav>` of links with `aria-current="page"`; panels have `aria-busy` while loading.
- Switches are real checkboxes with `role="switch"` and an accessible name; focus ring with `:focus-visible`.
- Status changes are announced through `aria-live="polite"`; links opening a new tab carry a screen-reader hint.
