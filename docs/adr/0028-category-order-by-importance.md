# ADR-0028: Category order by importance and usage

- Status: Accepted (amends the order in decision 2 of ADR-0022)
- Date: 2026-12-27

## Context

ADR-0022 ordered the module categories Performance, Security, Cleanup, Editor, Language & Localization, Fonts & Appearance, Developer, WooCommerce, Utilities. With the Persian toolkit (1.5.0) the Language & Localization category became the largest one and pushed general modules (fonts, store, developer tools) far down the Modules and Settings tabs, although most sites use the general modules more. The owner asked (R73, 2026-12-27) for an order by importance and usage with Language & Localization last.

## Decision

1. `Tab::categories()` returns, in display order: `performance`, `security`, `cleanup`, `editor`, `appearance` (Fonts & Appearance), `woocommerce`, `developer`, `utilities`, `localization` (Language & Localization).
2. Language & Localization is always the last category: unknown categories added by add-ons (through `optikit_categories` or only through module metadata) are placed before it, never after it. A filter that explicitly reorders the list is still respected for the known ids it returns, except that `localization` is moved to the end.
3. The Modules tab, the Settings tab and the sticky category bar use this order (one shared grouping, `Tab::group_entries()`); the Pro tab lists modules in the same order.
4. Category ids do not change, so saved settings, module metadata and the manifest are unaffected.

## Consequences

- General modules are reached first; language modules, which only show for sites in that language, come after them.
- `Utilities` (not named by the owner) sits after Developer, before Language & Localization.
- Add-ons that add a category cannot place it after Language & Localization.

## Note (2027-01-02, ADR-0062)

The fluid auto-fill card grid that shipped with this change (R72: more columns on wide screens, larger minimum widths from 2200px) is replaced by at most two columns, one on narrow screens, with module cards in two column stacks (R154, ADR-0062). The category order above is unchanged; every category and group keeps its own two columns.
