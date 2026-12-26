# POST /api/v1/sync/payments

Hands in money collected on a device. Safe to repeat: `uuid` is the idempotency key. Same access rules, limits and result statuses as `sync/invoices`.

```json
{ "payments": [{ "uuid": "5e2b…", "invoice_uuid": "8c1c…", "amount_minor": 6000, "business_date": "2026-12-26", "collected_at": "2026-12-26T10:00:00.000Z" }] }
```

Each result is `{ "uuid", "status" }`, with `errors` when it is `rejected`: the invoice is unknown or another seller's, or the `uuid` belongs to another invoice.
Send an invoice before the payments on it.
