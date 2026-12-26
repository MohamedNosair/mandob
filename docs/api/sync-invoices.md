# POST /api/v1/sync/invoices

Hands in invoices saved on a device. Safe to repeat: `uuid` is the idempotency key.

- **Access:** the bearer token of a seller's device. A deactivated seller can still call it; a revoked device cannot.
- **Limits:** 50 invoices per request, 60 requests per minute per device.
- **Units:** money is an integer in minor units (`*_minor`), quantities are integers in thousandths (`*_milli`).

```json
{
  "invoices": [{
    "uuid": "8c1c…",
    "device_number": "D07-000123",
    "customer_id": 1,
    "assignment_id": 4,
    "business_date": "2026-12-26",
    "issued_at": "2026-12-26T10:15:00+02:00",
    "payment_type": "installments",
    "total_minor": 2100,
    "paid_minor": 100,
    "items": [{ "product_id": 9, "quantity_milli": 2000, "unit_price_minor": 1050, "line_total_minor": 2100 }],
    "installments": [{ "uuid": "1f0a…", "sequence": 1, "due_date": "2027-01-26", "amount_minor": 2000 }],
    "location": { "status": "captured", "latitude": 30.04, "longitude": 31.23, "accuracy_m": 12.5, "captured_at": "2026-12-26T10:14:50+02:00" }
  }]
}
```

`customer_name` and `corrected_at` are optional: the name as the phone shows it, and when the seller corrected the invoice after a refusal.

`paid_minor` is the whole total for `cash`, 0 for `deferred`, and the down payment for `installments`.
For a customer registered offline, send `new_customer` instead of `customer_id`:
`{ "uuid", "name", "area_id" or "area_name", "address", "phone" }`; `address` and `phone` may be null.
`area_name` is for an area that is not in the list: one with that name is used, or added with the customer. Several invoices may carry the same one; it is stored once and marked for review.
When there is no location, send its `status` only.

The answer is 200 with one result per invoice, in the same order:

| `status` | Meaning | The device |
|---|---|---|
| `created` | Stored now | marks it synced |
| `duplicate` | Was already stored | marks it synced |
| `rejected` | The data is wrong; see `errors` | marks it failed and shows the reason |
| `retry` | The server failed on this one | keeps it pending |

`created` and `duplicate` carry `server_id`, `customer_id`, `invoice_number` and `review_reasons`:
`different_price`, `exceeds_stock`, `issued_after_deactivation`, `arrived_after_custody_closed`, `device_clock_ahead`, `corrected_after_refusal`.

The server keeps a copy of every rejected invoice that has a readable `uuid`. If the copy cannot be saved, the answer is `retry` instead of `rejected`.
