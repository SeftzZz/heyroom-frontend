# Frontend iPaymu integration

Public pages: `/faq`, `/refund-policy`, `/terms` and `/contact`. FAQ, Refund Policy and updated initial Terms live in `app/Data/information.json`. Terms published from the dashboard take precedence when their `lastUpdated` is 2026-11-10 or later; older initial terms are replaced by the updated frontend copy. The existing Contact Us module remains authoritative for contact details. These frontend additions do not add new dashboard modules.

Members open **Pembayaran & status iPaymu** from a booking. The server obtains the authenticated member snapshot from the dashboard, checks ownership and requires a confirmed booking with no existing manual payment. Pending requests must first be confirmed by the hotel. Amounts come from the backend booking total, never the browser. Production payment should only be enabled for real properties and prices after operational confirmation is in place.

## Server configuration

Pull the frontend repository and set these values in the server `.env` (not in Git or dashboard public content):

```ini
ipaymu.enabled = true
ipaymu.mode = sandbox
ipaymu.va = 'YOUR_SANDBOX_VA'
ipaymu.apiKey = 'YOUR_SANDBOX_API_KEY'
```

The existing `membersync.sharedKey` and `publishedcontent.baseURL` settings must remain configured. `writable/` must be writable by the web user. Payment records are stored atomically under `writable/ipaymu/`, outside the public document root. Include this directory in server backups; do not delete payment records to retry transactions. One frontend server is assumed.

Use separate production credentials and `ipaymu.mode = production` only after a successful sandbox test. Register the production server static IP and domain with iPaymu. Do not paste API keys into chat, frontend JavaScript or the public content API.

Configure iPaymu callback content type as `application/json` (form-urlencoded normalization is also supported). Each checkout request supplies its own HTTPS callback at `/ipaymu/notify/{booking}/{random-token}`, plus return/cancel URLs at `/payment/{booking}`. Preserve this per-request notify URL, including its random token; do not replace it with a generic callback. No global CSRF protection is disabled: payment forms use a session token and same-origin checks; the provider callback uses its token, signature and authenticated transaction verification. Avoid logging callback URL tokens at the reverse proxy.

## Verification and reconciliation

The return URL never marks an order paid. The callback validates X-Signature, checks the transaction with the signed iPaymu Transaction API, and matches the provider session, merchant reference and amount. Replayed or delayed notifications cannot downgrade a paid/refunded record. The member snapshot includes frontend iPaymu records. The **Periksa status** action rechecks an already associated provider transaction.

The dashboard's manual payment module is unchanged. Verified iPaymu records in this frontend are not automatically written to that module or used to award loyalty points; operations must reconcile dashboard records using the provider reference. Hotel confirmation and payment verification remain separate statuses. Refund requests are handled by support; this change does not initiate automatic refunds.

If an initial provider request times out or produces an ambiguous result, its `creating` record blocks another charge. Contact iPaymu/support to reconcile instead of deleting the record or creating a second transaction. Expired, failed or cancelled sessions similarly require review before a new payment attempt. Closing checkout does not itself cancel a payment.

Run `php tests/ipaymu.php`. Tests use an injected provider transport and temporary local records; they do not contact iPaymu or charge money. Live sandbox/end-to-end payment verification requires merchant credentials. Check these deployment flows: anonymous payment access, another member's booking, unconfirmed booking, confirmed booking checkout, payment return before callback, signed callback, duplicate callback and recorded manual payment.

Official implementation references:
- https://docs.ipaymu.com/en/docs/payment/redirect-payment
- https://docs.ipaymu.com/en/docs/signature
- https://docs.ipaymu.com/en/docs/callback
- https://docs.ipaymu.com/id/docs/transaction/check-transaction

## Sandbox checkout troubleshooting (2026-11-12)

Sandbox now permits `pending` as well as `confirmed` bookings to open test checkout. Production still requires `confirmed`. Cancelled/finished/demo statuses and any existing manual payment remain blocked. Sandbox checkout never confirms hotel inventory or creates a real payment.

Use `php spark ipaymu:diagnose BOOKING-ID` on the frontend server. It prints configuration issue codes and local checkout state without displaying credentials or calling iPaymu. The payment page also shows the web configuration issue and booking status, since CLI and PHP-FPM environments can differ. `ipaymu.mode = sandbox` alone does not enable checkout: enabled, a valid sandbox VA and sandbox API Key are also required. Active channels in the merchant dashboard do not replace API checkout creation.

If a stored record is `creating`, an earlier attempt may be ambiguous. Inspect the safe error code on the payment page or `writable/logs/`. Reconcile with the provider before retrying; do not delete the JSON payment record or create another charge blindly. Provider failures are logged using only a booking ID and safe code; credentials and request/response bodies are not logged.

## Checkout signature and legacy 401 recovery (2026-11-12)

Outbound JSON now uses JSON_UNESCAPED_SLASHES, matching the official iPaymu PHP checkout example. URL-containing payloads are signed and sent with exactly those bytes. Callback normalization remains separate and keeps the documented callback escaping.

An explicit provider API 401 during a newly created attempt is recorded as a failed authentication rejection and may be retried after configuration/serialization is corrected. The prior attempt is retained in previousAttempts; a new reference and callback token are generated. Unknown timeouts and attempts with provider sessions are not automatically retryable.

For an older sandbox creating record with no session, transaction or checkout URL, use `php spark ipaymu:release-rejected BOOKING-ID EXPECTED-REFERENCE`. The command first checks live API authentication without creating a payment, then requires an exact reference match and a matching timestamped API-401 error log for that booking after the record was created. It records the rejection and evidence without deleting the record. Production records and ambiguous failures without matching logs are refused. Run `chown -R www:www writable` afterward if the command was run as root, then reopen checkout and submit once. Do not alter/delete the record if recovery is refused.

## Unicode checkout compatibility (2026-11-12)

Checkout payloads can contain characters such as the middle dot in HeyRoom product descriptions. The official PHP example escapes Unicode, while JavaScript JSON.stringify sends UTF-8 characters directly. Checkout now supports one alternative UTF-8 serialization after, and only after, an explicit API 401 with the exact `unauthorized signature` message. Both requests use the same merchant reference, amount and callback token; the exact outgoing bytes are re-signed. No retry follows a successful response, unknown/invalid response, network timeout, HTTP 5xx, credential rejection, or identical ASCII encodings. Callback signature normalization is unchanged. This is a bounded interoperability correction, not a bypass of provider authentication. Provider success still needs live merchant verification.
