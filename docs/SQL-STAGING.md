# SQL payment adapter (staging only)

Production `App\Libraries\PaymentStore` and all payment controllers/CLI commands still use JSON. No `.env`, factory or driver has been changed.

`App\Libraries\Sql\PaymentStore(new App\Libraries\Sql\DocumentStore($pdo))` implements the same `transact` callback contract for an explicitly constructed staging PDO connection. Its namespace is `frontend.ipaymu`. It preserves current records, previous attempts, provider evidence, session IDs, URL fragments and unresolved creating states. It makes no provider requests.

The backend repository contains `storage:import-json`, companion SQL tables, validation and the complete runbook in `docs/SQL-STAGING-MIGRATION.md`. Run the importer there with both CMS and frontend payment snapshots so ownership and totals can be checked together. The SQL compatibility store retains complete JSON contracts inside SQL; it is not yet a normalized v2 business-table importer or a production cutover.

Do not switch just the web payment controller: diagnosis, rejected-attempt recovery, callbacks and member API reconciliation must use the same store at cutover. Current production records remain untouched.

The normalized adapter is now available separately as `Business\PaymentStore`; see `BUSINESS-PAYMENT-SQL.md`. The compatibility importer still does not populate business tables automatically. Production remains JSON.
