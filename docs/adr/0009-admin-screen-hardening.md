# ADR-0009: Admin screen hardening: el() allowlists, versioned tab scripts, tab failures

- Status: Accepted
- Date: 2026-12-26
- Refines: ADR-0007 (lazy tabs, anti-XSS)

## Context

The audit of 1.1.1 found that `el()` accepted any tag name and any `[a-z]+` attribute (so `srcdoc`, `style`, `srcset`, `formaction`, `poster`… were not checked), that lazily loaded tab scripts had no version in their URL (browsers kept old code after an update), that a tab whose data callback threw broke the whole screen (and the REST route answered with a PHP fatal), that a tab script that never loaded could not be retried, and that tab scripts added document listeners again on every Refresh.

## Decision

1. `el()` (shared by every tab, core and add-ons):
   - builds only tags from an allowlist (text, structure, tables, forms, lists, `img`, `time`, …); `script`, `style`, `iframe`, `object`, `embed`, `link`, `meta`, `base`, `template`, `svg`, `math` throw;
   - attribute names must be `[a-z]+`, `aria-*` or `data-*`; `on*`, `style`, `srcdoc`, `srcset`, `imagesrcset` are always refused;
   - URL attributes (`href`, `src`, `action`, `formaction`, `poster`, `data`, `cite`, `background`, `ping` (each entry)) must resolve to http(s);
   - an element with `target` (or a requested `rel`) always gets `rel="noopener noreferrer"`.
2. Every tab script URL carries `?ver=<version>`: the core tabs use `OPTIKIT_VERSION`; an add-on tab may pass `version` in `optikit_admin_tabs` (default `OPTIKIT_VERSION`). The preloaded tab is enqueued with that URL and no second version. On an HTTPS admin screen a tab whose script URL is not https is dropped (with `_doing_it_wrong`).
3. Tab data callbacks run inside `Tab_Registry::data_or_error()`: an exception becomes `WP_Error` `optikit_tab_failed` (HTTP 500) on `GET optikit/v1/admin/tabs/{tab}`; for the preloaded tab the inline config carries `data: null, error: true` and the screen shows "This tab could not be loaded." with Retry (which asks the REST route). With `WP_DEBUG` the error is written to the PHP error log.
4. A tab script that has not registered after 15 s, or whose `<script>` fails, rejects; Retry removes the old element and injects a new one (also for the tab PHP preloaded).
5. Tab scripts add document listeners through `ctx.on( type, handler )`; the shell removes a tab's listeners before rebuilding it (Refresh), so listeners never pile up.

## Consequences

- Add-on tab scripts that called `el()` with a tag outside the allowlist now throw; the allowlist covers everything the documented UI patterns need. New tags are added to the list in `admin.js` with a reason.
- Updated plugins serve new tab scripts immediately.
- A broken add-on tab only breaks its own panel.
