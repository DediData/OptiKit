# OptiKit developer API (module filters and actions, Jalali calendar, Persian digits and letters)

For theme and plugin developers, and for AI agents writing code against OptiKit ≥ 1.5.0. Decisions behind this API: ADR-0023 (engine and API), ADR-0024 (display layer), ADR-0025 (date pickers). The module contract (writing your own OptiKit module) is in `MODULE_API.md`.

Everything below is **always available while OptiKit is active**, whether or not a Persian module is turned on. The functions never change stored data and never touch WordPress output by themselves; they only convert what you pass them.

Guard your code so it keeps working when OptiKit is not active:

```php
if ( function_exists( 'optikit_jalali_date' ) ) {
	echo esc_html( optikit_jalali_date( 'j F Y' ) );
}
```

## 1. Global functions

All of them are wrappers of the classes in §2, never throw, and return `null` for invalid input.

| Function | Returns |
|---|---|
| `optikit_jalali_date( string $format, $timestamp = null, $timezone = null, bool $persian_digits = true ): ?string` | A date formatted in the Jalali calendar. `$timestamp`: Unix timestamp, `DateTimeInterface`, date string or `null` (now). `$timezone`: `DateTimeZone`, a timezone name or `null` (the site timezone, `wp_timezone()`). |
| `optikit_gregorian_to_jalali( int $year, int $month, int $day ): ?array` | `[ year, month, day ]` in the Jalali calendar. |
| `optikit_jalali_to_gregorian( int $year, int $month, int $day ): ?array` | `[ year, month, day ]` in the Gregorian calendar. |
| `optikit_jalali_to_datetime( int $year, int $month, int $day, int $hour = 0, int $minute = 0, int $second = 0, $timezone = null ): ?DateTimeImmutable` | The moment of a Jalali date and time in a timezone (default: the site timezone). |
| `optikit_jalali_is_leap( int $year ): ?bool` | Whether a Jalali year is a leap year (Esfand has 30 days). |
| `optikit_jalali_month_days( int $year, int $month ): ?int` | Days in a Jalali month (31, 30, or 29/30 for Esfand). |
| `optikit_digits_to_persian( string $text ): string` | Latin digits 0–9 replaced by Persian digits ۰–۹ (plain text). |
| `optikit_digits_to_latin( string $text ): string` | Persian ۰–۹ **and** Arabic-Indic ٠–٩ digits replaced by Latin 0–9. Use it on user input before you validate or save numbers. |

### Examples

```php
// Today in the site timezone: "۶ دی ۱۴۰۵".
echo esc_html( optikit_jalali_date( 'j F Y' ) );

// A post's publish date with Latin digits: "1405/10/04".
$post_date = get_post_datetime( $post ); // DateTimeImmutable in the site timezone.
echo esc_html( optikit_jalali_date( 'Y/m/d', $post_date, null, false ) );

// Weekday and time: "جمعه ۴ دی ۱۴۰۵، ۱۰:۳۰".
echo esc_html( optikit_jalali_date( 'l j F Y، H:i', '2026-12-25 10:30:00' ) );

// Conversions.
optikit_gregorian_to_jalali( 2026, 12, 25 ); // [ 1405, 10, 4 ]
optikit_jalali_to_gregorian( 1405, 1, 1 );   // [ 2026, 3, 21 ]
optikit_jalali_to_gregorian( 1404, 12, 30 ); // null: 1404 is not a leap year
optikit_jalali_is_leap( 1403 );              // true

// Save a date a visitor typed in the Jalali calendar ("۱۴۰۵/۰۱/۱۵").
$raw   = optikit_digits_to_latin( sanitize_text_field( wp_unslash( $_POST['birthday'] ?? '' ) ) );
$parts = array_map( 'intval', explode( '/', $raw ) );
$date  = 3 === count( $parts ) ? optikit_jalali_to_datetime( $parts[0], $parts[1], $parts[2] ) : null;
if ( $date ) {
	update_user_meta( $user_id, 'birthday', $date->format( 'Y-m-d' ) ); // Store Gregorian, show Jalali.
}

// Query posts of a Jalali month (Dey 1405) with exact boundaries in the site timezone.
$start = optikit_jalali_to_datetime( 1405, 10, 1 );
$end   = optikit_jalali_to_datetime( 1405, 11, 1 );
$query = new WP_Query(
	array(
		'date_query' => array(
			array(
				'after'     => $start->format( 'Y-m-d H:i:s' ),
				'before'    => $end->format( 'Y-m-d H:i:s' ),
				'inclusive' => false,
			),
		),
	)
);
```

Rule of thumb: **store and exchange Gregorian dates, show Jalali dates.** Never save a Jalali date string in the database or send one in REST/JSON.

### Format characters

`optikit_jalali_date()` / `Jalali::format()` accept PHP `date()` characters. Calendar characters are Jalali: `d j` (day), `m n` (month), `F M` (Persian month name), `Y o` (4-digit year), `y` (2-digit year), `t` (days in the month), `L` (leap year 1/0), `z` (day of the year, from 0), `D l` (Persian weekday name), `N w` (weekday). Time and timezone characters (`H i s a A g G h e T P O U` …) work like `date()`; `a` gives `ق.ظ`/`ب.ظ` and `A` gives `قبل از ظهر`/`بعد از ظهر`. Escape literal letters with a backslash. Machine formats `c`, `r` and `U` always stay Gregorian (they are for machines). With `$persian_digits` true, only the digits of the result are Persian; literal text in your format is kept.

## 2. Classes

| Class | Use |
|---|---|
| `Optikit\I18n\Jalali` | `from_gregorian()`, `to_gregorian()`, `is_valid()`, `is_leap()`, `month_days()`, `format()`, `moment()`, `to_datetime()`, `month_range( $jy, $jm, $tz )` (start inclusive, end exclusive), `month_name( 1–12 )`, `weekday_name( 0 = Saturday … 6 = Friday )`. Methods throw `InvalidArgumentException` for invalid input (the functions in §1 return `null` instead). |
| `Optikit\I18n\Jalali_Urls` | `month( $jy, $jm )`, `day( $jy, $jm, $jd )`, `year( $jy )`: links to Jalali archives (pretty `/1405/10/` addresses when Jalali Archive Addresses is on; otherwise the `?optikit_jmonth=` listing for months and the core day archive for days; `''` for a year). |
| `Optikit\I18n\Iran_Bank` | `normalize_sheba()` (Persian/Arabic digits, spaces, dashes removed; 24 digits get `IR`), `is_valid_sheba()` (IR + 24 digits, ISO 7064 mod-97), `normalize_card()`, `is_valid_card()` (16 digits, Luhn), `normalize_holder()`, `is_valid_holder()`, `format()` (groups of 4), `mask()` (all digits but the last 4 hidden: `IR•• •••• … ••12 34`). |
| `Optikit\I18n\Digits` | `to_persian()`, `to_latin()`, `to_persian_number()` (also ٫ and ٬ separators in numbers like `1,234.5`), `to_persian_letters()` (Arabic ي ك → Persian ی ک), `to_arabic_letters()`, `html( $html, $callback )` (applies a converter to the **text nodes only**: tags, attributes, URLs and the content of `script`, `style`, `code`, `pre`, `kbd`, `samp`, `var`, `textarea`, `svg`, `math`, `template`, `noscript`, `iframe`, `object`, `select` stay as they are). |

```php
use Optikit\I18n\Digits;

// Persian digits in an HTML fragment without breaking links or attributes.
$html = Digits::html( $html, array( Digits::class, 'to_persian' ) );
```

The algorithm is exact (Jalali years -61 to 3177, with the 33-year cycle breaks), not the approximate 2820-year or simple 33-year rule; the JavaScript copy used by the date pickers (`modules/jalali-date-picker/assets/jalali.js`, `window.optikitJalali`) gives the same results.

## 3. Filters

| Filter | Arguments | Use |
|---|---|---|
| `optikit_jalali_month_names` | `array $names` (12 strings, Farvardin first) | Other month names, e.g. Afghan (Hamal, Sawr …) or Kurdish names. |
| `optikit_jalali_machine_formats` | `array $formats` | Date formats the **Jalali Dates** module never converts (machine output). Add a format your theme prints into an attribute. |
| `optikit_display_conversions` | `bool $run` | Turn the display conversions of **Persian Digits**, **Persian Letters** and the **Half-Space Fixer** off for a request (e.g. a print view or an API you serve from a template). |
| `optikit_jalali_display_date` | `string $text, DateTimeImmutable $moment, string $format, string $kind (date\|modified\|comment), bool $persian_digits` | Change a date shown by **Jalali Dates** (plain text). **Dual Dates** uses it to add the Gregorian date. Machine formats never reach it. |
| `optikit_jalali_archive_url` | `string $url, int $jy, int $jm (0 = year), int $jd (0 = month/year)` | Links to Jalali archives (`Jalali_Urls`); **Jalali Archive Addresses** returns `/1405/10/`-style addresses. |
| `optikit_price_label_text` | `string $text` | Text the **Price Label** module prints before product prices (plain text, escaped on output; `''` prints nothing). Since 1.19.0. |
| `optikit_cart_quantity_limit` | `int $limit, WC_Product $product` | Maximum quantity of a product (or variation) per order used by **Cart Quantity Limits**; `0` = no limit. Since 1.19.0. |
| `optikit_spam_shield_weights` | `array $weights, string $form` | Points of each **Spam Shield** reason (`Optikit\Spam_Shield\Scoring::WEIGHTS`: `honeypot` 100, `honeypot_missing` 45, `no_token` 35, `bad_token` 60, `expired_token` 25, `reused_token` 60, `too_fast` 40, `bad_pow` 60, `links` 15 per extra link (cap 45), `bbcode` 40, `duplicate` 50, `blocked_word` 60 (cap 120), `foreign_script` 35, `disposable_email` 45, `rate_limit` 100, `card_testing` 100, `captcha_failed` 100). Since 1.20.0. |
| `optikit_spam_shield_score` | `int $score, array $reasons, string $form` | Final score of a submission (`$reasons`: code ⇒ count). Since 1.20.0. |
| `optikit_spam_shield_thresholds` | `array{hold:int,reject:int} $thresholds, string $form, string $strictness` | Hold and reject thresholds (relaxed 60/100, balanced 40/80, strict 30/60). Since 1.20.0. |
| `optikit_spam_shield_decision` | `string $decision, string $form, int $score, array $reasons` | `allow`, `hold` or `reject`. Login is never refused by the score whatever this returns (only reported). Since 1.20.0. |
| `optikit_spam_shield_bypass` | `bool $bypass, string $form` | Skip every check for the current visitor (default: signed in with `moderate_comments`). Since 1.20.0. |
| `optikit_spam_shield_client_ip` | `string $ip` | Visitor IP used for the hashed limits (default `REMOTE_ADDR`; use it behind a proxy/CDN you trust). Since 1.20.0. |
| `optikit_spam_shield_min_seconds` | `int $seconds, string $form` | Time trap (default 2 / 3 / 5 s by strictness). Since 1.20.0. |
| `optikit_spam_shield_pow_bits` | `int $bits, string $strictness` | Proof-of-work difficulty, 0–24 (default 10 / 12 / 14). Since 1.20.0. |
| `optikit_spam_shield_token_lifetime` | `int $seconds` | Challenge lifetime (default 7200, at least 300). Since 1.20.0. |
| `optikit_spam_shield_lost_password_limit` | `int $limit` | Lost password requests per IP per hour (default 5). Since 1.20.0. |
| `optikit_spam_shield_checkout_attempts` | `int $limit` | Checkout attempts per IP per hour (default 4 × the failed-orders setting). Since 1.20.0. |
| `optikit_spam_shield_disposable_domains` | `array $domains` (domain ⇒ true) | The bundled disposable e-mail domains; add or remove. Since 1.20.0. |
| `optikit_spam_shield_overlapping_plugins` | `array $plugins` (folder slug or basename ⇒ name) | Anti-spam plugins Spam Shield mentions when they are active. Since 1.20.0. |
| `optikit_editor_switcher_editor` | `string $editor` (`classic`\|`block`), `WP_Post $post`, `int $user_id` | The editor **Editor Switcher** opens a post in for the current user, after its own rules (role lock, switch link, last editor, blocks, user default, post type, site default). Any other value is ignored. The block editor is still used only where WordPress allows it. Since 1.21.0. |
| `optikit_editor_switcher_fixes` | `array $fixes` (`safari18`, `wp70_publish` ⇒ bool), `string $wp_version` | Which classic editor screen fixes Editor Switcher prints (Safari 18.0 float bug; WordPress 7.0.0 Publish box, on only for 7.0.0). Since 1.21.0. |
| `optikit_editor_overlapping_plugins` | `array $plugins` (folder slug or basename ⇒ name), `string $module` (`editor-switcher`\|`classic-widgets`\|`classic-editor-toolbar`) | Plugins the **Editor Switcher** / **Classic Widgets** / **Classic Editor Toolbar** module stands down for while they are active (defaults: Classic Editor and Disable Gutenberg; Classic Widgets and Disable Gutenberg; Advanced Classic Editor, Advanced Editor Tools and WP Edit since 1.22.0). Since 1.21.0. |
| `optikit_classic_toolbar_load_plugins` | `bool $load`, `string $wp_version` (WordPress's TinyMCE, such as `4.9.11`; `''` when unknown), `string $vendored` | Whether **Classic Editor Toolbar** loads its vendored official TinyMCE plugins (default: only while WordPress's TinyMCE major.minor equals the vendored build). Return `true` only after checking the plugins on the new TinyMCE. Since 1.22.0. |
| `optikit_classic_toolbar_applies` | `bool $applies`, `string $editor_id` | Whether **Classic Editor Toolbar** changes a classic editor (default: `content` only, or every full admin editor with the `admin` scope; never `classic-block`, teeny or front-end editors). Since 1.22.0. |
| `optikit_remove_block_css` | `bool $remove`, `WP_Post\|null $post` | Whether **Remove Block CSS on Classic Pages** removes the block stylesheets on this front-end request (default: a singular page whose content has no blocks and no active Block widget). Never asked with a block theme. Since 1.21.0. |
| `optikit_fonts_admin_exclude` | `array $selectors` | CSS selectors of elements the **Fonts** modules never give the admin font to. Add elements your plugin gives an icon font on the element itself rather than on `::before`, with their children when the glyph sits in a child: `$selectors[] = '.my-rating'; $selectors[] = '.my-rating *';`. Entries containing `{`, `}`, `;`, `<`, `@`, a backslash or a comment are dropped. Since 1.21.1. |
| `optikit_remove_block_css_handles` | `array $handles` | Stylesheet handles it removes (default `wp-block-library`, `wp-block-library-theme`, `global-styles`, `classic-theme-styles`). Since 1.21.0. |

### Action `optikit_spam_shield_verdict` (Spam Shield, since 1.20.0)

Fired after **every** Spam Shield decision, also for allowed submissions. The free plugin keeps no log (owner decision 2027-01-01); OptiKit Pro or your own code can log or report from this action. No personal data is passed.

```php
add_action(
	'optikit_spam_shield_verdict',
	static function ( string $action, array $context ): void {
		// $action: allowed | rejected | spam | held | challenged | flagged | locked
		// $context: form (comment|review|register|wc_register|login|lostpassword|checkout),
		//           score (int), reasons (code => count), decision (allow|hold|reject),
		//           ip_hash (salted, 32 hex; never the address), time (Unix)
	},
	10,
	2
);
```

For form plugins, `Optikit\Spam_Shield\Guard` is the shared evaluator (`evaluate( $form, $input )`, `Guard::fields_html( $form )`, `Guard::report( $verdict, $action )`); challenges are issued for the form ids in `Optikit\Spam_Shield\Token::FORMS`.

### Shortcode `[optikit_jalali_date]` (module Persian Date)

| Attribute | Values | Default |
|---|---|---|
| `date` | `now`, `post`, `modified`, `YYYY-MM-DD`, `YYYY-MM-DD HH:MM` (Gregorian, site timezone; impossible dates print nothing) | `now` |
| `pattern` | ICU letters `y yy M MM MMMM d dd EEEE H HH h hh mm ss a`, spaces and `/ - . , :` | module setting (`d MMMM y`) |
| `digits` | `persian`, `latin` | module setting |

Output: `<time class="optikit-jalali-date" datetime="2026-12-25T08:00:00+03:30">۴ دی ۱۴۰۵</time>`.

### Jalali archive addresses (module Jalali Archive Addresses)

`/1405/` (year), `/1405/10/` (month), `/1405/10/04/` (day), each with `/page/N/`; with a prefix `archive`: `/archive/1405/10/`. Query variables `optikit_jy`, `optikit_jm`, `optikit_jd` (plain permalinks: `?optikit_jy=1405&optikit_jm=10`). The main query is a normal date archive (`is_date()`, `is_month()` …) restricted with `date_query` on `post_date`.

```php
// Keep Gregorian dates in a custom JSON-LD block printed with get_the_date( 'Y-m-d' ).
add_filter(
	'optikit_jalali_machine_formats',
	static function ( array $formats ): array {
		$formats[] = 'Y-m-d';
		return $formats;
	}
);

// No Persian digits on the ?print=1 view.
add_filter(
	'optikit_display_conversions',
	static function ( bool $run ): bool {
		return isset( $_GET['print'] ) ? false : $run; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
);
```

## 4. What the modules change (and what they never change)

| Module | Changes | Never changes |
|---|---|---|
| Jalali Dates | `get_the_date`, `get_the_time`, `get_the_modified_date/time`, `get_comment_date/time` (display formats only), the Post Date block (WordPress 6.9+ renders it with `wp_date()`), date-archive titles and document titles, the admin bar date | `wp_date()`, `date_i18n()`, `mysql2date()`, machine formats (also the site's own format when a theme names it explicitly, ADR-0051), `datetime` attributes, feeds, REST, sitemaps, WP-CLI, cron, saved dates |
| Jalali Month Filters | the month dropdown of post and media lists and the media grid (query var `optikit_jmonth=YYYYMM`) | other list filters |
| Jalali Archives | adds a block (`optikit/jalali-archives`) and a classic widget linking to `/?optikit_jmonth=YYYYMM` (marked `noindex`) or to `/1405/10/` | core archives and their URLs |
| Persian Date | adds the `[optikit_jalali_date]` shortcode | anything else |
| Dual Dates | adds the Gregorian date to the dates Jalali Dates shows | machine formats, `datetime` attributes, saved dates |
| Jalali Archive Addresses | adds rewrite rules for `/1405/`, `/1405/10/`, `/1405/10/04/`, archive titles, canonicals of those pages | Gregorian archives (`/2026/12/`), posts, saved dates |
| Jalali Calendar Widget | adds a block (`optikit/jalali-calendar`) and a classic widget | core calendar |
| Persian Digits in Formatted Numbers | `number_format_i18n()` on front-end page views (admin only as an opt-in) | REST, JSON, AJAX, feeds, cron, WP-CLI |
| Half-Space Fixer | text nodes of content, titles, excerpts (optionally comments, terms) on the front end | attributes, URLs, code, saved content, REST, feeds |
| Persian Digits / Persian Letters | text nodes of content, titles, excerpts, comments, terms, comment counts, the document title (front end only) | attributes, URLs, code, input values, the admin, REST, feeds, saved content |
| Latin Digits in Forms | user names at login/registration, search terms, WooCommerce checkout phone/postcode | passwords, `$_POST` |
| Jalali Date Picker | adds Jalali fields next to the publish date (block editor, classic editor, Quick Edit) that write core's own Gregorian fields | how WordPress saves the date |
| Editor Switcher | `use_block_editor_for_post` / `use_block_editor_for_post_type` (only ever to `false`), post and page row actions, post states, a box in the classic editor, a block editor sidebar/menu item, a profile field; post meta `_optikit_editor`, user meta `optikit_editor` | post content; where WordPress cannot use the block editor |
| Classic Widgets | `use_widgets_block_editor` and `gutenberg_use_widgets_block_editor` return `false` | saved widgets |
| Block Editor Cleanup | editor preference defaults (fullscreen, welcome guide), Block Directory assets, `should_load_remote_block_patterns`, `enableOpenverseMediaCategory`, `codeEditingEnabled` for non-administrators | users' own saved preferences; installed blocks; theme, plugin and bundled patterns |
| Remove Block CSS on Classic Pages | dequeues block stylesheets on front-end singular pages without blocks (classic themes only) | block themes; pages with blocks or Block widgets; the admin |

To show Jalali dates in your own template code use `optikit_jalali_date()`; do not call `get_the_date()` and expect it to be Jalali, because that depends on whether the site owner turned the module on.
