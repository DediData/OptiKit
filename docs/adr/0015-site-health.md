# ADR-0015: Site Health tests and debug information

- Status: Accepted
- Date: 2026-12-26

## Context

Problems with modules (turned off after errors, safe mode left on) were only visible on OptiKit's own screen, and the Disable XML-RPC module could appear "on" while a cache or server rule still answered `xmlrpc.php`.

## Decision

- Direct test **"OptiKit modules"**: good when no module is turned off and safe mode is off; recommended otherwise, with the list of modules and their errors.
- Async test **"XML-RPC is blocked"**, only while Disable XML-RPC is on in "all" mode: a loopback `POST` to this site's `xmlrpc.php` must answer 403; another status is critical, a failed loopback is recommended. The async endpoint is `GET optikit/v1/site-health/xmlrpc` (capability `view_site_health_checks`); the request goes only to the site itself (not an external request).
- Debug information section **OptiKit**: version, data version, OptiKit Pro version, safe mode, enabled modules with module versions (and "not registered"), number of modules turned off.

## Consequences

- Site owners and support see OptiKit's state where they look for site problems; the debug section is included in the copied report.
