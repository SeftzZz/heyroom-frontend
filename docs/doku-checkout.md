# DOKU Checkout — Hey!Room

The website creates DOKU Checkout sessions using the non-SNAP Checkout API. All requests are signed with Client ID and the active Secret Key. The API Key and DOKU Public Key entries in `docs/doku.env.example` are reserved configuration: this protocol does not consume them. They must not be substituted for the Secret Key. SNAP and direct-payment integrations are outside this change.

## Deploy

Merge/deploy the companion backend change first so that verified DOKU payments are recorded with provider DOKU, then deploy the frontend. Keep the existing private member API configuration and report integration enabled. No database reimport or destructive migration is needed. DOKU uses the existing durable SQL-backed PaymentStore; its historical namespace is still `frontend.ipaymu` for compatibility. Original iPaymu rows are retained.

```bash
cd /www/wwwroot/partnership.heyroom.id
git fetch origin
git merge --no-edit origin/main
/www/server/php/83/bin/php tests/doku-report-payments.php

cd /www/wwwroot/heyroom.id
git fetch origin
git merge --no-edit origin/main
/www/server/php/83/bin/php tests/doku-checkout.php
/www/server/php/83/bin/php tests/payment-layout.php
```

Add/edit the entries from `docs/doku.env.example` in `/www/wwwroot/heyroom.id/.env`. Do not duplicate keys. Enter the active Secret Key privately on the server. The supplied Client ID is included as a configuration example, not hardcoded in application code. Set `doku.mode` to the environment matching the credentials. For testing use the actual sandbox Client ID/Secret Key; do not assume production credentials work in sandbox. After configuration, set `doku.enabled = true`.

```bash
cd /www/wwwroot/heyroom.id
runuser -u www -- /www/server/php/83/bin/php spark doku:diagnose
runuser -u www -- /www/server/php/83/bin/php spark storage:check
```

These commands are read-only and do not authenticate against DOKU or create payments. Configuration `ready` means local syntax checks only, not provider approval.

## DOKU dashboard

Configure HTTP Notification URL as `https://heyroom.id/doku/notify` and allow HTTPS POST to this route through your proxy/WAF. Requests also send `additional_info.override_notification_url`. The signature Request-Target is the public notification path. Configure the actual fixed HTTPS application base URL correctly, including any path prefix. Keep the callback route free of browser login/CSRF challenges; it has its own raw-body HMAC verification. Browser checkout POSTs still require member ownership, CSRF, origin and consent.

The browser return URL `/payment/{bookingId}` never marks a payment paid. Only an authentic signed SUCCESS notification, or authenticated Check Status response with matching invoice, amount, currency and optional original request ID, can do that. DOKU Checkout FAILED notifications are non-final; they do not open a second checkout. Refund notices are flagged for review and do not automatically undo already-delivered bookings.

## Worker and paid booking delivery

Keep ONE existing aaPanel task. The existing `ipaymu:sync-report` command now handles both providers; optionally replace its command with the neutral alias below. Do not add a second task alongside it.

```bash
cd /www/wwwroot/heyroom.id && /www/server/php/83/bin/php -d memory_limit=1024M spark payments:sync-report
```

The callback durably records paid state before responding; it does not make backend/report calls or send messages. This worker retries the private backend delivery. The partnership task `reports:sync-bookings` then delivers the paid booking to reports using the existing Hey!Room OTA and existing email/WhatsApp flow. Sandbox payments never cross the production delivery bridge. Reports credentials/cron do not change.

## Validation and rollout

Use a sandbox booking and complete a provider simulation. Confirm DOKU callback returns 200 and the payment becomes paid. Re-send the same valid notification: no extra payment row or booking should be created. Verify the provider label in partnership. Sandbox does not trigger production report messages. Before production, confirm provider credentials and activated channels in DOKU, change to the matching production mode, and use a new unpaid booking.

Each retained attempt pins its provider, merchant and environment: changing `payments.provider` never replaces an existing iPaymu/DOKU checkout. Credentials for outstanding attempts must remain available until reconciliation completes. Do not delete old records to retry payment.

An ambiguous creation timeout retains status `creating`; it is not automatically retried. After at least 60 seconds, use **Periksa status pembayaran** to query the existing invoice. A still-unknown checkout requires support reconciliation, not a second charge. Successful checkout responses with untrusted redirect URLs are blocked. Callback failures keep the record for retry; never mark paid manually from a browser return.

## Official protocol references

- https://developers.doku.com/accept-payments/doku-checkout/integration-guide/backend-integration
- https://developers.doku.com/get-started-with-doku-api/signature-component/non-snap/signature-component-from-request-header
- https://developers.doku.com/get-started-with-doku-api/signature-component/non-snap/signature-from-api-get-method
- https://developers.doku.com/get-started-with-doku-api/notification/best-practice
- https://developers.doku.com/get-started-with-doku-api/check-status-api/non-snap
