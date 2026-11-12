# Normalized business payment adapter (explicit staging only)

`App\Libraries\Business\PaymentStore($pdo)` reads and writes payment_intents/payment_attempts plus verified payment_records, rather than storage_documents. Values, PaymentMapping and Guard are shared identically with backend code. Production Payments, diagnostics and recovery still instantiate the original JSON PaymentStore; no default/factory/environment has changed.

The backend supplies `storage:normalize`, `storage:normalize --verify`, `storage:test-business --frontend /www/wwwroot/heyroom.id`, and `docs/BUSINESS-NORMALIZATION.md`. Complete the staging import before exercising this adapter. Orphan archives never become fake bookings or active attempts. Sandbox records do not contribute production-paid balances. Provider verification remains mandatory in the controller.

Before cutover all payment paths, the member API and auth/CMS/operational services must be wired together. Do not switch only one controller or run SQL and file writers in parallel. This commit does not perform that switch.
