=== OptiKit - Performance Optimization & Utility Toolkit ===
Contributors: dedidata, farhad0
Tags: performance, optimization, security, emoji, xml-rpc
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

One toolkit, many small tools: turn performance, security and utility modules on or off instead of installing many small plugins.

== Description ==

OptiKit bundles small, focused tools as **modules**. Open the OptiKit screen, switch on the modules you need and leave the rest off. A module that is off loads no code at all, so OptiKit stays light however many modules it ships.

= Modules in this version =

* **Disable Emojis** (Performance): removes the emoji detection script and styles WordPress adds to every page, feed and email. Browsers still show emojis natively. Option: also remove the emoji CDN DNS prefetch hint that older WordPress versions add.
* **Disable XML-RPC** (Security): turns off the legacy XML-RPC API, a common target for brute-force and pingback attacks. Option: disable the whole API or pingbacks only.

More modules are planned. The OptiKit screen also lists the modules of the separate OptiKit Pro add-on, marked "Pro"; they need that add-on and are not part of this plugin.

= Built to be safe =

* Every setting is checked against the module's own list of allowed values before it is saved.
* Only administrators (the `manage_options` capability) can change modules, through a nonce-protected REST endpoint.
* If a module causes an error, OptiKit turns that module off, keeps your site running and tells you in a notice you can dismiss.
* No tracking, no external requests, no ads outside the OptiKit screen.

= Open development =

OptiKit is developed in the open on GitHub: https://github.com/DediData/OptiKit (source code, issues and pull requests welcome).

= Source code of minified files =

The admin CSS and JavaScript ship minified (`*.min.css`, `*.min.js`) with source maps. The readable source of every minified file is included in the plugin next to it (for example `assets/admin/js/admin.js` for `admin.min.js`). They are built with `tools/build-assets.sh` (esbuild) in the GitHub repository.

= Settings storage =

All settings live in one option, `optikit_settings`. Deleting the plugin from the Plugins screen removes it.

== Installation ==

= Minimum requirements =

* WordPress 6.0 or later
* PHP 7.4 or later (PHP 8.0 or later recommended)

= From your WordPress dashboard =

1. Go to Plugins > Add New and search for "OptiKit".
2. Click Install Now, then Activate.
3. Open the new **OptiKit** menu and switch on the modules you want.

= Manually =

1. Download the plugin zip and extract it.
2. Upload the `optikit` folder to `/wp-content/plugins/`.
3. Activate OptiKit on the Plugins screen, then open the **OptiKit** menu.

== Frequently Asked Questions ==

= Does a module that is off slow my site down? =

No. OptiKit reads only the metadata of enabled modules on a normal page view; the code of a module that is off is never loaded.

= Will disabling XML-RPC break anything? =

Apps that still use XML-RPC (for example some Jetpack features or old mobile and desktop publishing apps) stop working. Choose "Pingbacks only" if you need those apps.

= What happened to the Bootstrap and Font Awesome options of version 1.0? =

They were removed in 1.1.0. OptiKit no longer loads front-end libraries; its old option is deleted on update. If your theme needs Bootstrap or Font Awesome, load them from the theme or a dedicated plugin.

= Where do I get support? =

Use the support forum of this plugin on WordPress.org.

== Screenshots ==

== Changelog ==

= 1.1.1 =
* Tested up to WordPress 7.2.

= 1.1.0 =
* New: modular architecture. Tools are modules you switch on or off on the new OptiKit screen; modules that are off load no code.
* New: Disable Emojis module.
* New: Disable XML-RPC module (whole API or pingbacks only).
* New: a module that causes an error is turned off automatically and reported in a dismissible notice.
* New: redesigned OptiKit screen with Modules, Settings, Pro and About & Help tabs. Each tab has its own address, loads only when first opened and keeps your unsaved input when you switch tabs. The installed versions are shown in the corner.
* New: minified CSS and JavaScript with source maps (readable sources included; `SCRIPT_DEBUG` loads them).
* Removed: the bundled Bootstrap and Font Awesome loaders and their settings (the old `optikit` option is deleted on update).

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
OptiKit is now modular. The Bootstrap and Font Awesome loaders were removed; load those libraries from your theme if you need them.
