# Features

Module catalogue and features that must keep working. Keep this file in sync with `docs/FEATURES.md` in `DediData/OptiKit-Pro`.

## Module catalogue

| Id | Name | Category | Tier | Contexts | Settings | Status | Since |
|---|---|---|---|---|---|---|---|
| `disable-emojis` | Disable Emojis | performance | free | all | `remove_dns_prefetch` (bool, default on) | Done | 1.1.0 |
| `disable-xmlrpc` | Disable XML-RPC | security | free | all | `mode` (enum `all` \| `pingbacks`, default `all`) | Done | 1.1.0 |
| `persian-date` | Persian Date (Jalali) | localization | pro | (add-on) | (add-on) | Catalogue entry here; code in OptiKit Pro | 1.1.0 |

### disable-emojis

Removes the emoji detection script (front end, admin, embeds), the emoji styles (printed and, on WordPress 6.4+, enqueued), the emoji-to-image filters on feeds, comment feeds and emails, and the TinyMCE `wpemoji` plugin. Option: remove the emoji CDN dns-prefetch hint that older WordPress versions add.

### disable-xmlrpc

`all`: `xmlrpc_enabled` false, every XML-RPC method removed, RSD link removed. `pingbacks`: only `pingback.ping` and `pingback.extensions.getPingbacks` removed. Both: `X-Pingback` header removed and `pings_open` false.

## Core features that must keep working

- OptiKit menu (top level, `manage_options`) with tabs Modules, Settings, Pro, About & Help; every tab is a real link (`admin.php?page=optikit&tab=<id>`), deep links open that tab, Back/Forward work.
- Each tab's script and data load once, on first open; switching tabs keeps data and half-filled forms; Refresh button per tab.
- Modules tab: cards grouped by category, search, switch saves instantly, status text announced (`aria-live`), Settings link to the module's form.
- Settings tab: one form per module with settings, Save per form, Latin inputs `dir="ltr"`.
- Version badge (OptiKit, and Pro when active) in the header corner.
- Locked Pro cards (badge, description, upgrade link) while the add-on is missing; unlocked when the add-on registers the same id.
- Dismissible Pro notice on the OptiKit screen only, remembered per user.
- Fail-safe: a module that throws while loading or booting is turned off and reported in a dismissible notice.
- "Settings" link on the Plugins screen.
- RTL layout of the screen (one stylesheet, logical properties).
- Minified CSS/JS with source maps enqueued; sources with `SCRIPT_DEBUG`.
- Uninstall removes `optikit_settings`, the legacy `optikit` option and the per-user dismissal meta (all sites on multisite).
