# ADR-0013: Fail-safe v2: fatal errors, threshold, safe mode, debug log

- Status: Accepted
- Date: 2026-12-26
- Extends: ADR-0001 (fail-safe boot)

## Context

The 1.1 fail-safe caught only `Throwable`s thrown while a module was loaded or booted, turned the module off at the first error (one transient failure was enough), stored no location, did not let the module clean up, and could do nothing about real fatal errors (memory exhaustion, compile errors), which WordPress recovery mode handles per plugin, i.e. it pauses all of OptiKit.

## Decision

1. **Fatal errors.** `Core\Fail_Safe` maps the file of a fatal error (`E_ERROR`, `E_PARSE`, `E_CORE_ERROR`, `E_COMPILE_ERROR`, `E_USER_ERROR`, `E_RECOVERABLE_ERROR`) to a module: `modules/<id>/` for free modules (by path and real path) and the directory of the class file for add-on modules (`Registry::module_for_file()`), and records a failure for that module only. Errors in OptiKit's own `src/` or elsewhere are not attributed. Because WordPress' fatal error handler runs first and may end the request with `wp_die()` (stopping later shutdown functions), the failure is recorded from its `wp_php_error_message` filter; an own shutdown function covers requests where WordPress does not show its error page. Registered on `plugins_loaded` before any module boots.
2. **Threshold.** A module is turned off after `optikit_failsafe_threshold` failures (default 2) within `optikit_failsafe_window` seconds (default 600). Module metadata `'failsafe' => 'immediate'` opts out (first error turns it off). Admin actions (`on_enable`, `on_disable`, `migrate`) always turn it off at the first error. Faults store `message`, `file` (relative to wp-content), `line`, `time`, `first`, `count`, `disabled`; only `disabled` faults show the admin notice, Site Health and `wp optikit faults` show all.
3. **Clean-up.** When a `Throwable` turns a module off, its `on_disable()` runs (errors there are logged and ignored), then `optikit_module_failed` fires. After a fatal error `on_disable()` is **not** called: the module's code may be the reason PHP died and cannot be trusted to load again in the same shutdown.
4. **Safe mode.** `define( 'OPTIKIT_SAFE_MODE', true )` boots no module; administrators see a notice on every admin screen and Site Health reports it.
5. **Debug log.** With `define( 'OPTIKIT_DEBUG', true )`, every module failure is written to the PHP error log with its stack trace (Throwables).

## Consequences

- A single transient error no longer turns a module off; two within ten minutes do. A module that kills every request is off after the second request.
- A fatal error in a module no longer forces site owners into recovery mode for all of OptiKit when WordPress' handler is active; WordPress still shows its error page for that request.
- Fault records are a little larger (still capped: 300 characters per message and path).
