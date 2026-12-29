# ADR-0045: Bank driver review: reversal on failure, undecided states

- Status: Accepted
- Date: 2026-12-29
- Amends: ADR-0042 (gateway API choices)
- Requirement: R96

## Context

Bank Mellat (Behpardakht), Saman (SEP) and Pasargad (PEP) have no test terminal, so their drivers (1.12.0) were only tested with mocked answers. The owner asked for a careful review against the official documentation and the behaviour of popular free WordPress.org gateway plugins (ideas only, no code copied) before he tests them live.

Sources: Behpardakht web service guide v1.29 (operations bpPayRequest, bpVerifyRequest, bpInquiryRequest, bpSettleRequest, bpReversalRequest and the result code table); SEP OnlinePG merchant guide v3.1 (token REST, VerifyTransaction, ReverseTransaction, double-spending section); PEP Dorsa API reference (https://github.com/pep-ipg/Dorsa-IPG-pasargad, docs/api-reference.md: getToken, purchase, confirm-transactions, payment-inquiry, reverse-transactions; inquiry status table).

## Findings and decisions

Confirmed correct (no change): Mellat request parameters and order (`terminalId, userName, userPassword, orderId, amount, localDate, localTime, additionalData, callBackUrl, payerId`), Tehran local date/time, `0,RefId` parsing, POST to startpay with `RefId` (+ optional `MobileNo` 98…), callback checks (RefId and SaleOrderId must equal the stored values; ResCode 17 = cancelled), verify (0 or 43) → settle (0 or 45), inquiry when verify gets no answer, reversal after a failed settle, numeric 15-digit order ids; SEP token request and POST to `/OnlinePG/OnlinePG`, `Status` 2/`State` OK, server-side VerifyTransaction with the stored terminal, `OrginalAmount` and terminal checks with ReverseTransaction, RefNum accepted for one payment only (checked by the payment layer); PEP bearer token per call (fresh token, so no expiry/401 handling needed), purchase fields, redirect with the site as referrer (`Referrer-Policy: origin` on the POST page, browser default for GET), confirm with the stored invoice and urlId, 13029 = confirmed before → payment-inquiry.

Fixed in 1.13.0:

1. **Mellat: a failed verify is reversed.** The guide asks merchants to call bpReversalRequest when Verify (or Settle) fails; 1.12.0 only reversed after a failed settle, leaving the payer to wait for the bank's automatic reversal. Now a verify (or inquiry) answer other than 0/43 calls bpReversalRequest (best effort; its code is logged).
2. **Mellat: readable result codes.** `Mellat::message()` maps the guide's result codes (credentials 24, invalid IP 421, callback domain 62, duplicate order 41, settle/verify states 43–48 …) to translated log messages, so a live test failure is clear from the transaction log.
3. **Saman: "verified before" without details is never a failure.** ResultCode 2 means the sale was verified earlier (for example our first answer was lost); without `TransactionDetail` the amount cannot be checked, so the payment stays pending ("Check again") instead of being marked failed while the money was taken. A `TransactionDetail.RefNum` that differs from the RefNum sent is treated as an answer about another sale (no change).
4. **Pasargad: inquiry states.** payment-inquiry `status` 0/13029 = paid; 2 (unknown) and 13034 (verify received, confirmation pending) = undecided → payment stays pending; 13025, 13033, 13016 = failed. 1.12.0 marked every non-paid state failed.
5. **Pasargad: wrong amount is reversed.** A confirmed sale whose `amount` differs from the stored amount is reversed with reverse-transactions (allowed only for confirmed sales, which is the case here) and the payment fails; 1.12.0 only failed it.

Not changed (decisions):

- Mellat's verify answer carries no amount; the amount is bound to RefId at bpPayRequest and the callback's RefId/SaleOrderId must equal the stored ones, so no amount check is possible or needed. `FinalAmount` from the callback (after bank discounts) is not trusted.
- Two different payments verifying the same SEP RefNum at the very same moment could both pass the "receipt used once" check (no unique index: `reference` is empty for unpaid rows). The window is one verify call long and needs a forged callback carrying a real receipt; accepted, noted for a later schema version.
- Drivers stay marked "Not live-tested" until the owner tests them with real terminals.
