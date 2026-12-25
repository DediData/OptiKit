# Features

Module catalogue and features that must keep working. Keep this file in sync with `docs/FEATURES.md` in `DediData/OptiKit-Pro`.

## Module catalogue

| Id | Name | Category | Tier | Contexts | Settings | Status | Since |
|---|---|---|---|---|---|---|---|
| `disable-emojis` | Disable Emojis | performance | free | all | `remove_dns_prefetch` (bool, default on) | Done | 1.1.0 |
| `disable-xmlrpc` | Disable XML-RPC | security | free | all | `mode` (enum `all` \| `pingbacks`, default `all`) | Done | 1.1.0 |
| `persian-date` | Persian Date (Jalali) | localization | pro | (add-on) | (add-on) | Catalogue entry here; code in OptiKit Pro | 1.1.0 |

### disable-emojis

Removes the emoji detection script (front end, admin, embeds), the emoji styles (printed and, on WordPress 6.4+, enqueued, including in embeds), the emoji-to-image filters on feeds, comment feeds and emails, and the TinyMCE `wpemoji` plugin. Option: remove the emoji CDN dns-prefetch hint that older WordPress versions add.

### disable-xmlrpc

`all`: requests to `xmlrpc.php` get HTTP 403 right after `plugins_loaded` (plain text, ADR-0011); also `xmlrpc_enabled` false, every XML-RPC method removed, RSD link removed. `pingbacks`: only `pingback.ping` and `pingback.extensions.getPingbacks` removed; the rest of the API keeps working. Both modes: `X-Pingback` header removed and `pings_open` false, which closes pingbacks **and trackbacks** on every post.

## Core features that must keep working

- OptiKit menu (top level, `manage_options` or the `optikit_capability` filter) with tabs Modules, Settings, Tools, Pro, About & Help; every tab is a real link (`admin.php?page=optikit&tab=<id>`), deep links open that tab, Back/Forward work.
- Each tab's script and data load once, on first open (script URL with `?ver=`); switching tabs keeps data and half-filled forms; Refresh button per tab; a tab whose script or data fails shows an error with Retry.
- Modules tab: cards grouped by category, search, switch saves instantly, status text announced (`aria-live`), Settings link to the module's form.
- Settings tab: one form per module with settings, Save per form, Latin inputs `dir="ltr"`.
- Version badge (OptiKit, and Pro when active) in the header corner.
- Locked Pro cards (badge, description, upgrade link) while the add-on is missing; unlocked when the add-on registers the same id.
- Dismissible Pro notice on the OptiKit screen only, remembered per user.
- Fail-safe: a module that throws while loading or booting, or causes a PHP fatal error, is turned off after 2 errors within 10 minutes (at once for admin actions / `failsafe: immediate`) and reported in a dismissible notice with file:line; `on_disable()` runs after exceptions; `OPTIKIT_SAFE_MODE` boots no module; `OPTIKIT_DEBUG` logs stack traces.
- Tools tab: settings export (JSON download), import with check (dry run) and validation, keep-data-on-uninstall switch.
- WP-CLI: `wp optikit module list|enable|disable|get|set`, `wp optikit faults [--clear]`, `wp optikit settings export|import`.
- Site Health: "OptiKit modules" test, "XML-RPC is blocked" test (all mode), OptiKit debug-information section.
- Data upgrades run on admin requests/WP-CLI/activation (`optikit_db_version`); modules can migrate their data (`migrate( $from )`).
- Parallel changes (several switches at once, a save during a toggle) are all kept (ADR-0008).
- Add-ons in symlinked plugin folders register their modules.
- "Settings" link on the Plugins screen.
- RTL layout of the screen (one stylesheet, logical properties).
- Minified CSS/JS with source maps enqueued; sources with `SCRIPT_DEBUG`.
- Uninstall (unless "keep data" is on) runs each free module's `on_uninstall()` and removes `optikit_settings`, `optikit`, `optikit_db_version`, `optikit_module_versions`, `optikit_lock` and the per-user dismissal meta (all sites on multisite).
