# ADR-0036: Module requirement on other plugins (`requires.plugins`)

- Status: Accepted
- Date: 2026-12-28

## Context

Store modules (Refund Bank Details first, the R80 modules later) only make sense when WooCommerce runs. ADR-0019 knows `requires.modules`, `php_extensions`, `wp` and `php`; an unmet requirement shows the card with a message. A WooCommerce module on a site without WooCommerce would be noise on every site that has no shop (most sites), the same problem language modules had (ADR-0021).

## Decision

1. Module metadata may declare `'requires' => array( 'plugins' => array( '<slug>' => '<minimum version or empty>' ) )`, e.g. `array( 'woocommerce' => '8.9' )`. Slugs are lowercase directory slugs; versions `N`, `N.N` or `N.N.N`.
2. **Not active ⇒ hidden.** While a required plugin is not active, the module is treated like a language module whose language is not active: not listed on the Modules/Settings tabs (`wp optikit module list --all` shows it as hidden), turning it on or configuring it is refused with 409 `optikit_plugin_inactive` (REST, WP-CLI), import reports it under `plugin`, and it never boots. Turning it off always works. `Registry::available()` combines both checks (language and plugins); `Settings_Transfer::availability_error()` returns the matching error.
3. **Active but too old ⇒ requirement message.** The card is shown with "Needs WooCommerce 8.9 or newer (this site runs 8.5)" and cannot be turned on (ADR-0019 behaviour); an enabled module whose plugin got older does not boot.
4. Detection without loading plugin data on every request: a version provider per slug. Built in: `woocommerce` → `WC_VERSION` when WooCommerce is loaded (works for network activation and renamed folders). Other slugs: an active plugin (site or network) in the folder `<slug>/`; its version is read from the plugin header only when a minimum version is declared (cached per request). Filter `optikit_plugin_version( ?string $version, string $slug )` lets add-ons provide detection for other plugins.
5. OptiKit declares compatibility with WooCommerce's High-Performance Order Storage and the Cart/Checkout blocks for the whole plugin (`before_woocommerce_init`): OptiKit only touches orders through the WooCommerce CRUD.

## Consequences

- Most sites never see WooCommerce modules; shops see them in the WooCommerce category (language scoping still applies on top, e.g. Refund Bank Details only for Persian).
- Deactivating WooCommerce keeps the module's on/off state and settings; it resumes when WooCommerce returns.
