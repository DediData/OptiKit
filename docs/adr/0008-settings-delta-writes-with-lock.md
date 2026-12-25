# ADR-0008: Settings are changed by deltas on a fresh copy, under a short lock

- Status: Accepted
- Date: 2026-12-26
- Refines: ADR-0003 (one autoloaded settings option)

## Context

Up to 1.1.1, `Settings` loaded `optikit_settings` once per request and every write stored that whole in-memory copy. Two requests that changed different modules at the same time (two switches clicked quickly, a settings save during a toggle) each wrote their own stale copy, and the last one silently undid the other (audit finding H1; reproduced locally: 8 of 8 rounds of parallel toggles lost changes). On the first admin request after updating from 1.0.x, the option was also created through a second `Settings` object, so the shared service kept believing it did not exist for the rest of that request.

WordPress has no row lock for options. `add_option()` is not usable as a mutex: it inserts with `ON DUPLICATE KEY UPDATE`, so a second caller with a different value overwrites the row and also "succeeds".

## Decision

1. All writes go through one private method, `Settings::mutate( callable $change )`:
   1. take the lock: insert the row `optikit_lock` (not autoloaded) with `INSERT IGNORE` and a token `<unix time>:<random>`; exactly one request gets "1 row inserted". If the row exists and is older than `LOCK_TTL` (15 s) it is stale (a request died) and is deleted (only if it still has the same token) and taken over; otherwise retry every 25 ms for up to `LOCK_WAIT` (5 s), then give up (the write returns false; REST answers 503 `optikit_busy`);
   2. drop the cached copies (`optikit_settings`, `alloptions`, `notoptions` in the `options` cache group) and read the option fresh;
   3. apply only the delta to that fresh copy and store it (`add_option` when missing, else `update_option`, autoloaded);
   4. update the in-memory copy, release the lock (delete the row only if it still holds this token).
2. The public write methods are deltas: `set_enabled( $id, $on )`, `update_module_settings( $id, $schema, $input )` (replaces one module's values, computed from the fresh stored values), `record_fault()`, `clear_fault()`, `forget_module()`. `save()` (store the whole in-memory copy) remains for creating the option at activation and is documented as not for single changes.
3. `Settings::reload()` re-reads the option; the legacy upgrade now creates the option through the shared service, so the request that created it sees it.
4. Settings of a module that is not registered (unknown id) are **kept**: the add-on that owns it may only be inactive and will need them again. They are removed only by `forget_module( $id )`, which the add-on's own uninstall routine calls (OptiKit Pro does so for its modules).

## Consequences

- Concurrent changes to different modules are all kept (verified: 36 rounds of 3 parallel toggles plus a parallel settings save, 0 lost updates; the 1.1.1 code lost changes in every round).
- A write costs a few extra queries (lock insert/delete, fresh read); writes happen only on admin actions, never on page views. Page views still read the autoloaded option from memory only.
- The lock uses direct `$wpdb` queries on the options table (with `phpcs:ignore` and a reason); they are the only direct queries in the plugin.
- If a process dies holding the lock, writes wait at most `LOCK_TTL` before taking it over.
