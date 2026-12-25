# ADR-0020: Request contexts ajax, cli, login; generated module manifest

- Status: Accepted
- Date: 2026-12-26

## Context

1.2 knew four contexts: admin (including admin-ajax), frontend (including wp-login.php, WP-CLI and XML-RPC), rest and cron. A module that only serves AJAX or the login screen had to boot on every admin or front-end page. The free-module whitelist `Registry::CORE_MODULES` had to be edited by hand for each new module.

## Decision

1. `Plugin::request_context()` returns `cron`, `cli` (WP-CLI), `rest`, `ajax` (`wp_doing_ajax()`), `admin`, `login` (`$pagenow === 'wp-login.php'`) or `frontend`. Modules may declare `ajax`, `cli` and `login`.
2. Backward compatibility: a module that declares none of the new contexts keeps its 1.2 behaviour (`ajax` matches `admin`; `login` and `cli` match `frontend`). A module that declares any new context is matched exactly. `Plugin::current_context()` keeps returning the 1.2 values.
3. The free modules are listed in the generated `modules/manifest.php` (`php tools/build-manifest.php`), which also checks each `module.php` id equals its directory. `Registry::core_ids()` reads the manifest; if it is missing or broken it scans `modules/*/module.php`. `tools/release.sh` fails when the manifest (or the deprecated `Registry::CORE_MODULES` constant, kept for compatibility) is out of date.

## Consequences

- AJAX-only and login-only modules cost nothing on other requests.
- Adding a free module is: create the directory, run the manifest script; no hand-edited whitelist (only files inside `modules/` are ever read).
