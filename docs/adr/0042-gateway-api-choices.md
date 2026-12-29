# ADR-0042: API chosen for each payment gateway

- Status: Accepted (amended by ADR-0045: bank driver review 1.13.0)
- Date: 2026-12-29

## Context

The owner asked for Zarinpal, Zibal, Bank Mellat (Behpardakht), Saman (SEP) and Pasargad (PEP), built from the **official** documentation with current APIs, never copying third-party plugin code, without nusoap.

## Decision

| Gateway | API | Official source | Verify rule | Tested |
|---|---|---|---|---|
| Zarinpal | REST v4: `pg/v4/payment/request.json`, `verify.json`, `pg/StartPay/{authority}`; sandbox `sandbox.zarinpal.com` | zarinpal.com/docs/paymentGateway (connectToGateway, sandBox, currency, errorList) | verify with stored authority + amount; 100 = paid, 101 = verified before; -51 = not paid (cancel when Status=NOK) | Live against the sandbox (classic + block checkout) |
| Zibal | IPG v1: `v1/request`, `v1/verify`, `start/{trackId}`; test merchant `zibal` | help.zibal.ir/IPG/API, OpenAPI `api.zibal.ir/static/helpdocs/ipg.json` | verify with stored trackId; 100 / 201 = paid; returned amount must match | Live with the test merchant (block checkout success, failure, cancel) |
| Bank Mellat | SOAP `bpm.shaparak.ir/pgwchannel/services/pgw` (`bpPayRequest`, `bpVerifyRequest`, `bpInquiryRequest`, `bpSettleRequest`, `bpReversalRequest`), POST to `startpay.mellat` | Behpardakht guide "شرح توابع و متدهای درگاه پرداخت اینترنتی بانک ملت" (v1.29) | callback RefId and SaleOrderId must match; ResCode 0; verify (0/43) then settle (0/45); failed settle → reversal; no answer to verify → inquiry | Mocked responses only (PHPUnit) |
| Saman (SEP) | Token REST `onlinepg/onlinepg` (action token), POST `OnlinePG/OnlinePG`, `verifyTxnRandomSessionkey/ipg/VerifyTransaction` / `ReverseTransaction` | SEP OnlinePG merchant document v3.1 (1402) | ResNum must match; Status 2/State OK; verify by RefNum + terminal; ResultCode 0 or 2; `OrginalAmount` and terminal must match, else reverse; RefNum used once | Mocked responses only (PHPUnit) |
| Pasargad (PEP) | "Dorsa" REST: `token/getToken`, `api/payment/purchase`, `confirm-transactions`, `payment-inquiry`; base URL per terminal (default `https://pep.shaparak.ir/dorsa1`) | github.com/pep-ipg/Dorsa-IPG-pasargad (official PEP repository, docs/api-reference.md) | invoiceId must match; confirm with stored invoice + urlId (instant settlement); 13029 = confirmed before → inquiry; returned amount must match | Mocked responses only (PHPUnit) |

- SOAP envelopes are built by `Payments\Http::soap()` and sent with `wp_remote_post` (no nusoap, no ext-soap needed).
- Order numbers: Zarinpal/Zibal/Saman get the 32-hex public id; Mellat and Pasargad get a unique numeric id (UTC `ymdHis` + 3 digits of the payment id).
- Mellat, Saman and Pasargad need a terminal and an Iranian server IP registered with the bank; they are marked "Not live-tested" on the screen and in readme.txt until a real terminal confirms them.

## Consequences

- When a bank publishes a new API version, a new driver version replaces the old one in a new ADR.
