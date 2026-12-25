# ADR-0007: Admin UI architecture: lazy tabs, persistence, real links, no HTML strings

- Status: Accepted
- Date: 2026-12-25

## Context

The OptiKit screen will grow (many modules, settings, Pro, help) and later a user-facing/front-end side may follow the same pattern. The owner asked for a fast, modern UI where each tab's code is downloaded only once and only when first opened, tab switches keep data and half-filled forms, every tab is a real link (open in new tab, deep links, back/forward), and a strict anti-XSS rule: the DOM is built only with safe APIs (no `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval`, `new Function`, string `setTimeout`).

Fetching server-rendered HTML fragments would still need an HTML parser on the client (DOMParser/template + import), which is markup-from-strings in disguise. Structured JSON plus `createElement` keeps the rule simple to audit.

## Decision

- **Shell page.** `admin.php?page=optikit` renders only a shell on the server: header with title and the version badge (core version, and Pro version when OptiKit Pro is active), a tab bar of real links `admin.php?page=optikit&tab=<id>`, and one empty panel per tab. The `tab` query value is validated against the registered tabs (default `modules`).
- **One file per tab.** Each tab is a PHP class in `src/Admin/Tabs/` that returns the tab's **structured data** (plain arrays, all strings already plain text) and a JS file `assets/admin/js/tabs/<id>.js` that builds the tab's DOM from that data with `document.createElement`, `textContent`, `setAttribute` (validated values only) and event listeners. Tab scripts register themselves with `window.optikitAdmin.registerTab( id, { mount, update } )`.
- **Lazy loading, once.** `GET optikit/v1/admin/tabs/<id>` (manage_options + REST nonce) returns `{ tab, data }`. The tab's script is added once with a `<script>` element whose `src` comes only from the server-provided tab map. The tab requested in the URL is preloaded: its script is enqueued and its data is printed as JSON (`wp_json_encode`, `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`) so the first paint needs no extra request.
- **Persistence.** Switching tabs only toggles the `hidden` attribute of panels; built panels are never rebuilt. Data is reloaded only by a browser refresh, by the tab's own "Refresh" button, or by a submit/save (which updates the affected part in place). Cross-tab effects (a module turned on in Modules) are sent as DOM `CustomEvent`s (`optikit:module-changed`) and applied in place, without wiping forms.
- **History.** Plain left-clicks on tab links are intercepted and use `history.pushState`; modified clicks (Ctrl/Cmd/Shift/middle) keep the browser's behaviour; `popstate` shows the tab from the URL.
- **Extensibility.** Tabs are a filterable list (`optikit_admin_tabs`), so the Pro add-on or future modules can add a tab by providing a data callback and a script URL under the same rules.
- **Server side** escapes everything it prints (`esc_html`, `esc_attr`, `esc_url`); JSON for the client is plain data, never markup.

## Consequences

- No HTML strings anywhere in admin JS; a grep for `innerHTML|outerHTML|insertAdjacentHTML|document.write|eval(|new Function` must return nothing (checked before every merge).
- The screen needs JavaScript (a `<noscript>` notice explains this); every tab still has a real URL.
- A tab's code and data cost nothing until it is opened; tab files stay small and independent.
- The same pattern (shell + real links + per-page JSON + per-page script) is the template for any future user-facing pages.
