# ADR-0019: Module metadata v2: requirements, conflicts, source label, asset helpers

- Status: Accepted
- Date: 2026-12-26

## Context

Modules will depend on each other (a Persian helper needing the Jalali module), on PHP extensions (`intl`) and on WordPress/PHP versions, and some cannot run together with another module or plugin. In 1.2 nothing stopped a broken combination, and every module registered through `optikit_register_modules` was labelled Pro, which is wrong for third-party or free add-ons. Modules with CSS/JS each wrote their own enqueue code.

## Decision

1. `requires`: `modules` (ids), `php_extensions`, `wp` and `php` (minimum versions). `conflicts`: `modules` (ids, checked in both directions) and `plugins` (plugin basenames such as `dir/file.php`). Logic in `Optikit\Core\Dependencies`.
2. Turning a module on (screen, REST, WP-CLI, import) is refused with HTTP 409 `optikit_requirements` and translated messages that say what to do; turning off a module that an enabled module requires is refused with 409 `optikit_required_by`. The Modules tab lists the messages on the card and disables the switch while the module cannot be turned on.
3. On every request, an enabled module whose requirements are no longer met (extension removed, required module turned off by the fail-safe, WordPress downgraded) is not booted; the check is plain PHP without translations and runs only for modules that declare requirements. Conflicts are checked when turning on and shown on the screen, not on every request.
4. Source label: modules from the hook may declare `tier` (`free` | `pro`) and `addon` (the add-on's display name). Without `tier`, a hook module is Pro only when its id is in the Pro catalogue (`pro-modules.php`), so OptiKit Pro ≤ 1.1.3 keeps its Pro badges. Cards show "From <addon>" for add-on modules.
5. Asset helpers on `Module`: `enqueue_style()` / `enqueue_script()` with a path relative to the module directory, `where` (frontend, admin, login), optional `when` callable, `deps`, script `strategy` and a JSON `data` object. Handles are `optikit-<id>-<handle>`; the `.min` file next to the source is used unless `SCRIPT_DEBUG`; version = module `version` or `OPTIKIT_VERSION`. Because modules only boot when on and in context, assets load only then.
6. `version` + `migrate()` from 1.2 (ADR-0012) are the module data-upgrade mechanism; nothing new is added for it.

## Consequences

- Broken combinations are explained instead of failing silently; the fail-safe stays the last line of defence.
- Add-on authors must set `tier => 'pro'` for paid modules not in the core's Pro catalogue.
