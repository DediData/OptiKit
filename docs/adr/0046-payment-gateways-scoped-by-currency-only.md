# ADR-0046: Payment Gateways scoped by currency only; Refund Bank Details back to language only

- Status: Accepted
- Date: 2026-12-29
- Amends: ADR-0044 (§7 "Applied scopes in 1.13.0" and its consequence about the store country; the scope mechanism itself is unchanged)
- Requirements: R98, R99

## Context

1.13.0 (ADR-0044) gave Payment Gateways the scope `countries: IR` + `currencies: IRR, IRT, IRHR, IRHT`, and Refund Bank Details `countries: IR` on top of `languages: fa`. Because every declared dimension must match, an Iranian WooCommerce store had to set its store country to Iran (WooCommerce starts with United States), and the readme told Iranian stores to do so.

Owner decision (2026-12-29 13:38, translated): Payment Gateways must depend on the currency only (rial/toman), not on the store country, because "someone may sell in toman from another country". By the same reasoning the owner did not ask to restrict Refund Bank Details by country, and existing users must not lose it after updating.

## Decision

1. Payment Gateways declares `currencies: IRR, IRT, IRHR, IRHT` and no `countries`. It still needs a consumer (`consumers`: WooCommerce when loaded, or a plugin registered with `optikit_feature_consumers`), as in ADR-0044 §6.
2. Refund Bank Details goes back to its pre-1.13.0 scope: `languages: fa` only (plus its WooCommerce requirement, ADR-0036). No `countries`.
3. A non-WooCommerce consumer of Payment Gateways only puts its currency into `optikit_scope_context`; a country is no longer needed.
4. The scope mechanism (`Core\Scope`, the AND/OR rule, `countries` metadata, country badges, "Show all items") stays: `countries` remains available for a future item that really is tied to a country.

## Consequences

- A WooCommerce store selling in rial or toman sees Payment Gateways whatever its store country (also the WooCommerce default, United States); a store selling in another currency (e.g. USD) does not, even in Iran.
- Every Persian WooCommerce site sees Refund Bank Details again whatever its store country; sites that lost it in 1.13.0 get it back with their stored state and data (stored states were kept, ADR-0044 §5).
- The readme FAQ, the 1.13.0 upgrade notice and docs/PAYMENTS.md no longer tell Iranian stores to set the store country to Iran.
- Unchanged future item (ADR-0045): a unique receipt index for SEP RefNum in a later payments schema version.
