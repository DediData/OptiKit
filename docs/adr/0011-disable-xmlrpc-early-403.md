# ADR-0011: Disable XML-RPC answers 403 early in "all" mode

- Status: Accepted
- Date: 2026-12-26

## Context

In "all" mode the module removed every XML-RPC method and set `xmlrpc_enabled` false, but WordPress still built the XML-RPC server for every request to `xmlrpc.php` and answered with an XML fault. Brute-force traffic against `xmlrpc.php` therefore still cost a full XML-RPC bootstrap. In "pingbacks" mode the module sets `pings_open` false, which also closes trackbacks; the documentation did not say so.

## Decision

- In "all" mode, when `XMLRPC_REQUEST` is defined, the module's `boot()` (on `plugins_loaded`) sends `403` with a short plain-text body and stops. The text is not translated (translations are not loaded yet on `plugins_loaded`).
- The other hooks stay (they cover code that calls the XML-RPC API without `xmlrpc.php`).
- FEATURES.md and readme.txt state that both modes set `pings_open` false, which closes pingbacks **and trackbacks** on all posts.

## Consequences

- `xmlrpc.php` costs only the WordPress bootstrap up to `plugins_loaded` when blocked.
- Clients get HTTP 403 instead of an XML-RPC fault; apps that need XML-RPC must use "Pingbacks only".
