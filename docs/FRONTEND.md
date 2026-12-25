# Front end and admin UI

## Front end

OptiKit core loads **no** CSS or JavaScript on the public site. A module that needs front-end assets enqueues them itself, only on pages that use them, without jQuery, and documents them here.

## Admin screen (`admin.php?page=optikit`)

- Top-level menu "OptiKit", capability `manage_options`, icon `assets/images/logo.webp`, position 81.
- Server-rendered markup (`src/Admin/Dashboard.php`); JavaScript only saves changes.
- Layout: intro, optional Pro notice, one `<section>` per category (`optikit_categories` order: performance, security, localization, utilities), cards in a CSS grid (`minmax(280px, 1fr)`).
- Card: title, optional "Pro" badge, switch (`input[type=checkbox][role=switch]` with a screen-reader label), description, status line (`aria-live="polite"`), `<details>` settings panel generated from the schema (bool → checkbox, enum → select, int → number `dir="ltr"`, string → text `dir="auto"` or `ltr`).
- Locked Pro card: grey background, lock icon, "Available in OptiKit Pro." and an "Upgrade" link (new tab, `rel="noopener noreferrer"`). No switch.
- Use WordPress admin components and colors (`button`, `notice`, `#2271b1`, `#c3c4c7`); no UI libraries.

## Assets

| File | Loaded on | Depends on |
|---|---|---|
| `assets/admin/css/admin.css` / `admin-rtl.css` | OptiKit screen only (`wp_style_add_data( 'rtl', 'replace' )`) | — |
| `assets/admin/js/admin.js` | OptiKit screen only | `wp-api-fetch`, `optikit-notices` |
| `assets/admin/js/notices.js` | OptiKit screen, and any admin screen while a fault notice is shown | `wp-api-fetch` |

- Vanilla JS, ES5 syntax plus `Promise`/`closest` (supported by every browser WordPress 6.0 supports). No jQuery, no build step.
- Strings come from `wp_localize_script( 'optikit-admin', 'optikitAdmin', … )`.
- Asset versions use `OPTIKIT_VERSION`.

## RTL

- `admin-rtl.css` mirrors `admin.css`: every `left`/`right`, `margin-left/right` and `translateX` sign is swapped. Change both files together.
- Inputs for Latin-only values (numbers, URLs, codes) carry `dir="ltr"`; free text carries `dir="auto"`.
- Test the screen in an RTL locale (e.g. `fa_IR`) before merging UI changes.

## Accessibility

- Switches are real checkboxes with `role="switch"` and a visible focus ring (`:focus-visible`).
- Status changes are announced through `aria-live`.
- Motion is disabled with `prefers-reduced-motion`.
