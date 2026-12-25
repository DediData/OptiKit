# ADR-0010: Request context by path prefix, filterable capability, symlinked add-ons

- Status: Accepted
- Date: 2026-12-26

## Context

Three runtime rules from 1.1.0 were too loose or too strict (audit findings M2, M6 and a low-severity item):

- REST requests were detected when `/wp-json/` appeared anywhere in the request URI (also in a query string), so a front-end page could boot as `rest` and skip `frontend` modules.
- `manage_options` was hard-coded in the menu, REST permission callbacks, the Plugins-screen link and the notices; sites that delegate settings to another role could not adapt it.
- Add-on module files had to be inside `WP_PLUGIN_DIR`/`WPMU_PLUGIN_DIR` by plain path. A plugin folder that is a symlink (common in development and some deployments) makes PHP's `__DIR__` point at the link target, so OptiKit Pro's modules were refused (and a code comment claimed the opposite).

## Decision

1. `Plugin::current_context()` treats a request as `rest` when `REST_REQUEST` is set, when `rest_route` is in the query, or when the URL **path** equals or starts with `<home path>/<rest prefix>/` (`wp_parse_url( …, PHP_URL_PATH )`, `home_url()`, `rest_get_url_prefix()`).
2. `Plugin::capability()` returns the capability filtered by `optikit_capability` (default `manage_options`; an empty value falls back to the default). Every check uses it. `Dashboard::CAPABILITY` stays as a constant for backward compatibility.
3. An add-on module file is accepted when it is inside an allowed directory by path or by real path (`realpath()` of the file and of each directory), or inside the target of a symlinked plugin folder that WordPress registered in `$GLOBALS['wp_plugin_paths']` whose link lies in an allowed directory. Files must still be readable `.php` files without `/../`.

## Consequences

- Front-end URLs that merely contain `wp-json` keep their front-end modules.
- A filter can widen access to the OptiKit screen; the REST routes follow automatically.
- Symlinked add-ons work; arbitrary paths outside the plugin directories are still refused.
