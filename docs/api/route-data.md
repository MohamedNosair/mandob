# GET /api/v1/route-data

Everything the seller needs offline: active products, customers, areas, and the latest open custody.

- **Access:** the bearer token of an active seller's device.
- **Cheap refresh:** send the last `ETag` as `If-None-Match`; the answer is 304 when nothing changed.
- It is a full copy, not a delta, so a deactivated product or customer simply disappears from it.
- `balance_milli` does not include invoices still waiting on the device. The app subtracts those itself.
- `open_invoices` are the seller's own invoices that still have a balance. `paid_minor` does not include payments still waiting on the device.
