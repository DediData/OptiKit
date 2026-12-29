# ADR-0043: Which payment gateways are free and which are Pro

- Status: Accepted
- Date: 2026-12-29

## Context

Owner rule (2026-12-29): gateways for which free plugins already exist are free in OptiKit; later gateways that have no free plugin elsewhere will be Pro-only.

## Decision

- Free in the core (1.12.0): Zarinpal, Zibal, Bank Mellat (Behpardakht), Saman (SEP), Pasargad (PEP), and the whole payment layer (records, transactions screen, WooCommerce integration, consumer API).
- A future gateway is free when a free plugin for it exists on WordPress.org or from the provider, otherwise Pro-only. Pro gateways are drivers in the OptiKit-Pro add-on registered through the `optikit_payment_gateways` filter; the free core contains no Pro driver code (ADR-0002). Each new gateway records its classification in REQUIREMENTS.md.
- Order forms and "connect any form to a gateway" are planned for Pro and reuse the free layer through the consumer API.

## Consequences

- The free plugin stays complete for the common Iranian gateways (WordPress.org guideline 5: no locked features).
