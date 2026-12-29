# ADR-0044: Scopes for languages, countries and currencies; "Show all items"

- Status: Accepted (§7 and the store-country consequence amended by ADR-0046 in 1.13.1)
- Date: 2026-12-29
- Extends and partly supersedes: ADR-0021 (language-scoped modules; its matching rule for languages stays)
- Requirements: R93, R94, R95

## Context

Owner rule (2026-12-29, global): "Anything tied to a specific language, country or currency is shown (and booted) only when that language/country/currency is active." Examples from the owner: something not related to English must not show on an English site; Persian-only things don't show on English sites; if the store currency is USD, rial payment gateways must not show. The only exception is a global "show all" option. ADR-0021 covered languages of modules only; Features (ADR-0033, ADR-0040) had no scope at all, so Payment Gateways appeared on every site.

## Decision

1. **Scope metadata** for modules (registered, add-on and locked Pro catalogue entries) and Features: `languages` (ADR-0021 codes and groups `rtl`, `arab`, `hebr`), `countries` (ISO 3166-1 alpha-2, e.g. `IR`) and `currencies` (ISO 4217-style codes of 3–4 letters, including WooCommerce's `IRT` and the common `IRHR`/`IRHT`). Normalized by `Optikit\Core\Scope::of()`; invalid values are dropped. No scope = for every site.
2. **One context resolver**, `Scope::context( $with_user )`:
   - languages: the site language (`get_locale()`); plus the current user's admin language on admin and admin-AJAX requests and on that user's screens and actions (ADR-0021 unchanged; front end, REST, cron and WP-CLI boot by the site language only, so cached pages stay consistent);
   - countries: the WooCommerce store country (`woocommerce_default_country`, region part dropped) when WooCommerce is loaded; otherwise the region of the site language (`fa_IR` → `IR`);
   - currencies: the WooCommerce store currency (`get_woocommerce_currency()`) when WooCommerce is loaded; otherwise none;
   - filter `optikit_scope_context( $context, $with_user )` adds values, e.g. a form plugin that charges in tomans adds `IRT`.
3. **Combination**: inside one dimension any listed value is enough (OR); every declared dimension must match (AND); an undeclared dimension does not restrict; a declared dimension whose context is unknown (empty) does not match. AND across dimensions is what the owner's example needs (an Iranian store that sells in dollars must not get rial gateways); "unknown does not match" keeps scoped items hidden rather than guessing.
4. **"Show all items"** (`general.show_all`, Tools tab, `wp optikit settings general show_all on`) replaces "Show modules for all languages" (`general.all_languages`): it makes every scoped module and Feature (and Features without a consumer, §6) available everywhere. Default OFF. The stored old value moves to the new key on read (`Settings::GENERAL_ALIASES`) and the 1.13.0 upgrade step rewrites the option; `all_languages` stays accepted as an alias by REST, WP-CLI and settings import; exports write `show_all`.
5. **Where it applies**: `Registry::scope_available()` (formerly `language_available()`, kept as an alias) for module cards, Settings tab, WP-CLI list, REST/import refusals (409 `optikit_language_inactive`, now worded for all three dimensions) and `boot_enabled()`; `Feature_Registry::available()` for the Features tab (hidden cards; the tab itself is left out when no Feature is available), Feature boot (no menu, no REST routes, no capabilities, no migrations) and turning a Feature on (409 `optikit_feature_unavailable`). Disabling is never refused; stored states and data are kept, so a scope that becomes active again restores the item.
6. **Consumers of a Feature**: Feature metadata `consumers` (callable returning the ids of built-in consumers active now). When present, the Feature also needs at least one active consumer. Other plugins add theirs with the filter `optikit_feature_consumers( $list, $feature_id )`, added when their plugin file loads (Features boot on `plugins_loaded`). A consumer that is not WooCommerce must also put its currency (and country, if not the site language's) into `optikit_scope_context`. With "Show all items" on, a Feature without consumers is shown (with a note) and boots, so gateways can be configured in advance.
7. **Applied scopes in 1.13.0** (amended by ADR-0046 in 1.13.1: Payment Gateways is currency-only, Refund Bank Details language-only): every language module keeps its `languages`; Refund Bank Details adds `countries: IR` (Sheba and Shetab are Iranian); Payment Gateways declares `countries: IR`, `currencies: IRR, IRT, IRHR, IRHT` and the consumer `woocommerce` (when WooCommerce is loaded).
8. Badges: cards show one badge per language and country ("Iran (IR)", filter `optikit_country_label`) and one for the currencies ("IRR · IRT · IRHR · IRHT"); a card shown only because of "Show all items" carries a note.

## Consequences

- An English site without WooCommerce shows neither Persian modules nor Payment Gateways; a WooCommerce store in USD hides the rial gateways even when its site language is Persian.
- (1.13.0 only, removed by ADR-0046) An Iranian WooCommerce store must have its store country set to Iran (WooCommerce → Settings → General) for Payment Gateways and Refund Bank Details; WooCommerce's default after installation is US. Documented in docs/PAYMENTS.md and the readme FAQ.
- A payment that is still open when its Feature becomes unavailable (currency changed) cannot be verified until the scope matches again or "Show all items" is turned on.
