# Writing an OptiKit module (Module API v2, OptiKit ≥ 1.3.0; `languages`, `subgroup` ≥ 1.4.0; `docs_url`, `rtl` ≥ 1.5.0; `requires.plugins` ≥ 1.10.0; field `languages` ≥ 1.17.0; field types `secret` ≥ 1.20.0, `map` ≥ 1.21.0)

A practical guide for AI agents and humans who write OptiKit modules, free (in this repository) or in an add-on. Read `AGENTS.md` first for the workflow rules; this file is the contract of the module API. Decisions behind it: ADR-0001, ADR-0012, ADR-0013, ADR-0018, ADR-0019, ADR-0020, ADR-0021, ADR-0022.

## 1. The shape of a module

```
modules/<id>/
  module.php          metadata: returns an array, read without loading the class
  class-<id>.php      the class, extends Optikit\Core\Module, loaded only when the module is on and the request context matches
  assets/             optional CSS/JS (source + .min + .map, built by tools/build-assets.sh)
```

Rules that are never optional:

- Every PHP file starts with `if ( ! defined( 'ABSPATH' ) ) { exit; }`.
- PHP 7.4 compatible (no union types, `match`, `?->`, enums, `readonly`, `str_contains`), WordPress ≥ 6.0, WPCS and PHPStan level 8 clean.
- `module.php` must not translate, query the database or run code: texts come from the `labels` callable, which is called only when a screen shows them.
- `boot()` only adds hooks. Read settings with `$this->setting( 'key' )`; they are already sanitized to the declared shape.
- Escape all output, check capability (`Optikit\Core\Plugin::capability()`) and nonce on every write you add yourself.
- In this public repository: no secrets, no Pro code.

Free module: create the directory, then run `php tools/build-manifest.php` (the id must equal the directory name). Add-on module: call `$registry->register( $meta )` from the `optikit_register_modules` action; the class file must live inside the plugins (or must-use plugins) directory.

## 2. Metadata reference (`module.php`)

```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'redirects',                          // required; lowercase letters, digits, dashes; ≤ 64; = directory name for free modules
	'class'     => 'Optikit\\Modules\\Redirects',        // required; extends Optikit\Core\Module
	'file'      => __DIR__ . '/class-redirects.php',     // required; readable .php inside the module/plugins directory
	'category'  => 'utilities',                          // required for free modules; see §2.1 (filter optikit_categories)
	'subgroup'  => 'dates',                              // optional; group inside the category, see §2.1 (filter optikit_subgroups)
	'languages' => array( 'fa' ),                        // optional; language module, see §2.2 (≥ 1.4.0)
	'contexts'  => array( 'frontend' ),                  // see §4; default all
	'version'   => '1.0.0',                              // optional; enables migrate( $from ) (ADR-0012)
	'failsafe'  => 'threshold',                          // optional; 'immediate' = off at the first error (ADR-0013)
	'requires'  => array(                                // optional (ADR-0019)
		'modules'        => array( 'persian-date' ),     // these modules must be on
		'php_extensions' => array( 'intl' ),
		'wp'             => '6.4',                       // minimum WordPress
		'php'            => '8.0',                       // minimum PHP
		'plugins'        => array( 'woocommerce' => '8.9' ), // other plugins: slug => minimum version or '' (≥ 1.10.0, ADR-0036)
	),
	'conflicts' => array(                                // optional (ADR-0019)
		'modules' => array( 'other-module' ),            // checked in both directions
		'plugins' => array( 'redirection/redirection.php' ),
	),
	'docs_url'  => 'https://github.com/DediData/OptiKit/blob/main/docs/DEVELOPER_API.md', // optional, https only: "Documentation" link on the card (≥ 1.5.0)
	'tier'      => 'pro',                                // add-ons only: free | pro (default: pro only when the id is in the core's Pro catalogue)
	'addon'     => 'OptiKit Pro',                        // add-ons only: name shown as "From …" on the cards
	'settings'  => array( /* §3 */ ),
	'card'      => static function ( bool $enabled ): array { // optional (≥ 1.20.0, R144): extras on the Modules tab card
		return array( 'text' => '', 'note' => '', 'links' => array( array( 'label' => '', 'url' => admin_url( '…' ) ) ) ); // plain text; admin URLs only
	},
	'labels'    => static function (): array {           // required; called only when texts are displayed
		return array(
			'name'         => __( 'Redirects', 'optikit' ),
			'description'  => __( 'Send old addresses to new ones.', 'optikit' ),
			'settings'     => array( 'rules' => __( 'Rules', 'optikit' ), 'rules.from' => __( 'From path', 'optikit' ) ),
			'choices'      => array( 'rules.code' => array( '301' => __( 'Permanent (301)', 'optikit' ) ) ),
			'help'         => array( 'rules' => __( 'Paths start with /.', 'optikit' ) ),
			'placeholders' => array( 'rules.from' => '/old-page' ),
			'sections'     => array( 'advanced' => __( 'Advanced', 'optikit' ) ),
		);
	},
);
```

Add-on modules use their own text domain in `labels`.

### 2.1 Category and sub-group (ADR-0022)

The Modules tab groups modules (each module's settings open inline under its card, ADR-0058) by `category`, then by `subgroup`, with headings, counts, a sticky category bar and search. Empty categories are not shown. Categories appear in the order of the table below (ADR-0028); categories added by add-ons come before Language & Localization, which is always last.

| `category` | Heading | Put here |
|---|---|---|
| `performance` | Performance | fewer requests, scripts, queries (emojis, embeds, heartbeat, jQuery Migrate) |
| `security` | Security | attack surface, information leaks (XML-RPC, version) |
| `cleanup` | Cleanup | clutter in `<head>`, feeds, pings |
| `editor` | Editor | block/classic editor behaviour |
| `appearance` | Fonts & Appearance | fonts, admin/editor look |
| `woocommerce` | WooCommerce | store modules |
| `developer` | Developer | tools for developers |
| `utilities` | Utilities | anything else (default) |
| `localization` | Language & Localization | language-specific modules (dates, digits, letters); always shown last (ADR-0028) |

`subgroup` ids: `dates`, `digits`, `letters`, `editor`, `fonts`, `forms`, `store` (add more with the `optikit_subgroups` filter; unknown ids are shown humanized). In `localization`, a module with exactly one language is shown under that language: `'languages' => array( 'fa' ), 'subgroup' => 'digits'` appears under Language & Localization › "فارسی / Persian" Digits. Add-ons can add categories with `optikit_categories` (id => translated label, in display order). The same keys work on entries of `pro-modules.php` (locked cards). Catalogue entries also take `'status' => 'planned'` while no OptiKit Pro release ships the module ("Coming soon" card, no upgrade offer; ADR-0048); drop it in the core release after the Pro release that ships it. Planned **free** modules are listed in `planned-modules.php` instead (section 6b, ADR-0050).

### 2.2 Language modules (ADR-0021)

A module that only makes sense for some languages declares them: `'languages' => array( 'fa' )` (prefix: matches `fa_IR`, `fa_AF`) or exact locales (`array( 'fa_IR' )`). Such a module is shown, can be turned on and boots only when one of its languages is active:

- the site language (`get_locale()`) counts on every request;
- the current user's admin language counts on that user's admin screens, admin AJAX, and the OptiKit screen/REST actions — never for the front end, REST booting, cron, login or WP-CLI, so public output does not depend on who is logged in;
- the "Show all items" option (Tools tab; `wp optikit settings general show_all on`; `all_languages` before 1.13.0) makes every language module available everywhere.

Since 1.13.0 (ADR-0044) the language is one dimension of a **scope**: a module may also declare `'countries' => array( 'IR' )` (ISO 3166-1 alpha-2; WooCommerce store country, or the site language's region without WooCommerce) and `'currencies' => array( 'IRR', 'IRT' )` (WooCommerce store currency). Every declared dimension must match (values inside one dimension are alternatives); unknown context does not match. Badges show each language and country and the currencies. Use it for anything tied to a country or currency (Iranian banking, a national postcode format, a currency format).

Otherwise the module is hidden everywhere, enabling or configuring it answers 409 `optikit_language_inactive`, import reports it under `language`; turning it off always works. Its card shows a language badge ("فارسی / Persian"). Pseudo-languages for groups (`Optikit\Core\Languages::GROUPS`): `arab` (every language written in the Arabic script: ar, arq, ary, azb, ckb, fa, haz, ps, prs, sd, skr, ug, ur; badge "Arabic-script languages") and `hebr` (he, yi) since 1.6.0. For features that apply to every right-to-left language, use the pseudo-language `'languages' => array( 'rtl' )` (≥ 1.5.0; matches every locale in `Optikit\Core\Languages::RTL`: ar, arq, ary, azb, ckb, dv, fa, haz, he, ps, prs, sd, skr, ug, ur, yi; badge "Right-to-left languages"), and still check `is_rtl()` inside the module when the admin user's language may differ.

### 2.3 Documentation link (`docs_url`, ≥ 1.5.0)

Optional `https://` URL of the module's documentation (for developers or users). It is sanitized with `esc_url_raw()` (https only; anything else is dropped) and shown as a "Documentation" link on the module card (opens in a new tab). The Persian modules link `docs/DEVELOPER_API.md`. Works on locked Pro catalogue entries too.

### 2.4 Shared code for language modules

Use the core classes instead of your own copies: `Optikit\I18n\Jalali`, `Optikit\I18n\Digits`, `Optikit\I18n\Display` (one whitelist of display hooks for text conversions; `Display::add( $id, $areas, $convert )`), `Optikit\I18n\Jalali_Months`, `Optikit\I18n\Jalali_Urls` (links to Jalali archives), `Optikit\I18n\Jalali_Listing` (`?optikit_jmonth=` listing, `register()` once). Follow ADR-0024: convert only in the display layer, never stored data, REST, feeds or attributes. Public API for theme/plugin developers: `docs/DEVELOPER_API.md`.

### 2.5 Module or Feature

A module is a small on/off tool. Anything that needs its own screens, records, capabilities or REST resources is a **Feature** (ADR-0033, AGENTS.md), not a module with a huge settings form.

### 2.6 CSS values

Validate CSS lengths typed by site owners with `Optikit\Core\Css::length( $value, $units )` (returns a normalized length or `''`), both in `validate` and again before printing (ADR-0032).

## 3. Settings schema

`settings` maps a key (`sanitize_key()` form) to a field. Values are stored in the `optikit_settings` option and sanitized on every read and write, so module code never sees another shape.

| `type` | Value | Keys | Notes |
|---|---|---|---|
| `bool` | bool | `default` | switch |
| `int` | int | `default`, `min`, `max` | clamped; `dir="ltr"` |
| `string` | string | `default`, `max_length` (200), `dir` (`ltr` for Latin values), `format` (`email`/`url`, 1.2 style) | one line |
| `textarea` | string | `default`, `max_length` (2000), `rows` (4), `dir` | line breaks kept, tags removed |
| `enum` / `select` | string | `choices` (list), `default` (first choice) | dropdown |
| `multiselect` | list of strings | `choices`, `default` (array) | checkboxes; unknown values dropped |
| `color` | `#rrggbb` or `''` | `default` | text + colour picker; `dir="ltr"` |
| `url` | string | `default` | http/https only; `dir="ltr"` |
| `email` | string | `default` | `sanitize_email`; `dir="ltr"` |
| `list` | list of rows | `fields` (row schema, simple types only), `max_items` (50), `default` (array) | repeater with Add/Remove; no nested lists |
| `secret` | string (stored encrypted) | — | ≥ 1.20.0 (R144, ADR-0060): password input, `dir="ltr"`. Stored encrypted with `Payments\Secrets` (ADR-0054); never sent to the browser, REST answers, WP-CLI output or the settings export. Empty input keeps the stored value, `false` clears it ("Remove the saved value" box). Read it with `$this->secret( 'key' )` ('' when empty or unreadable). Top-level fields only. |
| `map` | object `key => choice` | `choices` (list), `keys` (callable ⇒ `key => label`), `default` (array) | ≥ 1.21.0 (ADR-0061): one choice per runtime key, such as per post type or per role. The form shows one labelled select per key returned by `keys`; choice labels come from `labels['choices'][ field ]`. `keys` is called only to build the form, never while sanitizing (post types and roles may not be registered when settings are read). Sanitizing keeps entries whose key is a `sanitize_key()` string of ≤ 64 characters and whose value is one of `choices`, at most 200. A key without an entry means "use the module's fallback"; give `choices` a neutral first value (such as `default` or `none`) for it. Top-level fields only. |

Keys every field may have:

- `section` — section id; fields are shown grouped under `labels['sections'][ id ]`, in order of first use. Fields without a section come first.
- `show_if` — `array( 'other_key' => value or list of values )`; the field is shown only when every condition matches. `true`/`false` match bool fields. Hidden fields keep their value and are not validated.
- `languages` (≥ 1.17.0, ADR-0057) — list of languages, same values as the module key (§2.2: prefixes such as `fa`, exact locales, `rtl`, `arab`, `hebr`). The field is shown in the module's settings only when the **site** language matches (the admin's own language is not used here), or when "Show all items" is on. A hidden field keeps its saved value and its default, is still sanitized on save and is still read by the module, so the module itself must decide whether to print or use it. Use it for a few locale-specific fields of an otherwise universal module (for example the Iranian national ID of the seller in `invoices`); a module that is language-specific as a whole declares `languages` in its metadata instead.
- `validate` — `callable( $value, array $values ): true|string|WP_Error`. Runs after sanitizing, on save only (screen, WP-CLI, import), with all would-be values of the module. Return `true` when valid or a translated message; nothing is saved while any visible field fails, and the message appears under the field.

Example:

```php
'settings' => array(
	'enabled_for' => array( 'type' => 'multiselect', 'choices' => array( 'posts', 'pages' ), 'default' => array( 'posts' ) ),
	'notify'      => array( 'type' => 'bool', 'section' => 'notify' ),
	'email'       => array(
		'type'     => 'email',
		'section'  => 'notify',
		'show_if'  => array( 'notify' => true ),
		'validate' => static function ( $value ) {
			return '' !== $value ? true : __( 'Enter an e-mail address.', 'optikit' );
		},
	),
	'rules'       => array(
		'type'      => 'list',
		'section'   => 'advanced',
		'max_items' => 20,
		'fields'    => array(
			'from' => array( 'type' => 'string', 'dir' => 'ltr' ),
			'to'   => array( 'type' => 'url' ),
			'code' => array( 'type' => 'select', 'choices' => array( '301', '302' ) ),
		),
		'validate'  => static function ( array $rows ) {
			foreach ( $rows as $row ) {
				if ( '/' !== substr( $row['from'], 0, 1 ) ) {
					return __( 'Every path must start with /.', 'optikit' );
				}
			}
			return true;
		},
	),
),
```

A `map` field (Editor Switcher, ADR-0061):

```php
'post_types' => array(
	'type'    => 'map',
	'choices' => array( 'default', 'classic', 'block' ),
	'default' => array(),
	'keys'    => array( \Optikit\Editor\Native::class, 'block_post_types' ), // post type => plural label
),
// Stored value: array( 'page' => 'block', 'product' => 'classic' ); read with (array) $this->setting( 'post_types' ).
```

## 4. Contexts

| Context | Request |
|---|---|
| `frontend` | public pages, feeds, XML-RPC |
| `admin` | wp-admin pages |
| `ajax` | `admin-ajax.php` |
| `rest` | REST API |
| `cron` | WP-Cron |
| `cli` | WP-CLI |
| `login` | `wp-login.php` |
| `all` | everything |

Choose the smallest set: a module that only filters AJAX should declare `array( 'ajax' )`. Compatibility: a module that declares none of `ajax`, `cli`, `login` behaves as in 1.2 (AJAX counts as `admin`, login and WP-CLI as `frontend`). Once you use one of them, matching is exact.

## 5. Requirements and conflicts

**Required plugins (`requires.plugins`, ≥ 1.10.0, ADR-0036).** While a required plugin is not active, the module is hidden exactly like a language module whose language is not active (not on the Modules tab, `wp optikit module list --all` shows `hidden`, turning on/configuring answers 409 `optikit_plugin_inactive`, import reports it under `plugin`, never boots; turning off always works). When the plugin is active but older than the minimum, the card shows "Needs WooCommerce 8.9 or newer (this site runs 8.5)" and the module cannot be turned on. WooCommerce is detected by `WC_VERSION`; other slugs by an active plugin in the folder `<slug>/` (version from its header, only when a minimum is set). Add detection for other plugins with the filter `optikit_plugin_version( ?string $version, string $slug )` (`''` = active, version unknown; `null` = not active). Language scoping still applies on top. OptiKit declares WooCommerce HPOS and Cart/Checkout blocks compatibility for the whole plugin: store modules must touch orders only through the WooCommerce CRUD (`$order->get_meta()`/`update_meta_data()`), never post meta.

When `requires` or `conflicts` is not met the module cannot be turned on; the Modules card lists what to do (e.g. "Needs the PHP extension "intl". Ask your host to enable it."), and REST/WP-CLI answer with the same messages (409). A module that is on but whose requirements stop being met is not booted until they are met again. A module that another enabled module requires cannot be turned off first.

## 6. The class

```php
<?php
namespace Optikit\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Redirects extends \Optikit\Core\Module {

	public function boot(): void {
		add_action( 'template_redirect', array( $this, 'redirect' ) );
		$this->enqueue_style( 'main', 'assets/redirects.css', array( 'where' => array( 'frontend' ), 'when' => 'is_singular' ) );
	}

	public function redirect(): void {
		foreach ( (array) $this->setting( 'rules' ) as $rule ) { /* … */ }
	}

	public function on_enable(): void {}              // optional; when turned on (screen, REST, WP-CLI, import)
	public function on_disable(): void {}             // optional; when turned off, also by the fail-safe after an exception
	public function migrate( string $from ): void {}  // optional; metadata version newer than the stored one
	public function on_uninstall(): void {}           // optional; plugin deleted and data not kept
}
```

Asset helpers (only call them from `boot()`):

- `enqueue_style( $handle, $path, $args )`, `enqueue_script( $handle, $path, $args )`.
- `$path` is relative to the module directory; ship `x.js` and `x.min.js` (+ `.map`), the `.min` file is used unless `SCRIPT_DEBUG`.
- `$args`: `where` (`frontend`, `admin`, `login`; default `frontend`), `when` (callable returning bool; on admin screens it receives the page hook), `deps`, `media`, `in_footer` (default true), `strategy` (`defer`/`async`), `data` + `data_name` (JSON object as `window[ data_name ]`).
- Handle: `optikit-<id>-<handle>`. Front-end scripts must follow the anti-XSS rules (no `innerHTML` etc.).

## 6b. Planned free modules (`planned-modules.php`, ADR-0050)

A free module the core will ship but has not built yet is declared in `planned-modules.php` (plugin root, metadata only, no code), keyed by its future id, with the same keys as `pro-modules.php` entries: `category`, `subgroup`, `languages` / `countries` / `currencies` (ADR-0044, ADR-0046), `labels` (callable returning `name`, `description`), optional `docs_url`. No `status` key: every entry is planned.

```php
'rank-math-irt' => array(
	'category'  => 'localization',
	'languages' => array( 'fa' ),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Rank Math Toman Schema Fix', 'optikit' ),
			'description' => __( 'Turns the unofficial IRT (Toman) currency into IRR in Rank Math product schema, so search engines accept it.', 'optikit' ),
		);
	},
),
```

- `Registry::planned_modules()` returns the entries (tier `free`, `status`/`lock` `planned`), skipping ids that are registered.
- Modules tab: a card with a compact "Coming soon" badge instead of the switch; no settings, no Pro badge, no upgrade wording; scope rules apply (hidden outside its language/country/currency unless "Show all items"). Planned Pro catalogue entries look the same plus their Pro badge, also while OptiKit Pro is active.
- REST answers 403 `optikit_module_planned`; `wp optikit module list` shows `planned`; `module enable` refuses.
- To build it: add `modules/<id>/` with the same id (manifest, `CORE_MODULES`) and remove the entry from `planned-modules.php` in the same release.

## 7. Errors and the fail-safe

Loading the class, `boot()`, `on_enable()`, `on_disable()` and `migrate()` run inside the fail-safe: an exception or a fatal error in the module's directory is recorded and the module is turned off after 2 errors in 10 minutes (at once for admin actions or `'failsafe' => 'immediate'`). Do not catch-and-hide your own errors; let the fail-safe see them. `OPTIKIT_SAFE_MODE` boots no module; `OPTIKIT_DEBUG` logs stack traces.

## 8. Checklist before the PR

1. Requirement recorded (REQUIREMENTS, ROADMAP) before code.
2. `module.php` + class (with `category`, and `languages` if language-specific); free modules: `php tools/build-manifest.php`.
3. `docs/FEATURES.md`, `readme.txt`, POT (`wp i18n make-pot`).
4. `composer check` clean; `tools/build-assets.sh` if you have assets.
5. On a local site: on/off, settings save (each field, a failing `validate`, `show_if`), requirements message, the declared contexts, a forced error (fail-safe).
6. Docs Done, CHANGELOG, WORKLOG, version bump, release (ADR-0006).
