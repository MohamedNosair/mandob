# Admin API

Under `/api/v1/admin`, for admins only: `401` without a valid token, `403` for a seller, `404` for another company's record, `422` with `errors` by field.
Money is in minor units (`*_minor`), quantities in thousandths (`*_milli`).

`POST /api/v1/auth/admin-login` takes `phone`, `password` and, when the server has several companies, `tenant_code`. It returns `token` and `user`. It shares the login rate limits.

| Endpoint | Body |
|---|---|
| `GET sellers` | |
| `POST sellers` | `name`, `phone`, `password` |
| `PUT sellers/{id}` | `name`, `phone` |
| `PUT sellers/{id}/status` | `is_active` |
| `PUT sellers/{id}/password` | `password` |
| `DELETE devices/{id}` | Revokes the phone for good |
| `GET products` | |
| `POST products`, `PUT products/{id}` | `sku`, `name`, `unit_price_minor`, `is_active` |
| `GET areas` | |
| `POST areas`, `PUT areas/{id}` | `name` |
| `GET customers?search=&area_id=&needs_review=&page=` | 50 a page, with `meta` |
| `POST customers`, `PUT customers/{id}` | `name`, `area_id`, `phone`, `address`, `is_active`. An update clears `needs_review` |
| `GET custodies?date=YYYY-MM-DD` | Today by default |
| `POST custodies` | `seller_id`, `notes`, `items: [{ product_id, quantity_milli }]` |
| `GET custodies/{id}` | |
| `PUT custodies/{id}/items` | `items: [{ product_id, was_milli, quantity_milli }]`, changed products only. Today's open custody only |
| `POST custodies/{id}/settlement` | `items: [{ product_id, expected_milli, returned_milli }]` for every product, `cash_expected_minor`, `cash_received_minor`, `notes` |

`was_milli`, `expected_milli` and `cash_expected_minor` repeat what the admin was shown. The call is refused with `422` if they are no longer true.

The list and `POST custodies` answer `{ date, today, custodies, unsettled }`; `unsettled` holds open custodies of earlier days. A custody is
`{ id, seller_id, seller_name, date, is_closed, notes, settlement, lines: [{ product_id, product_name, assigned_milli, sold_milli, returned_milli, short_milli, balance_milli }] }`, where `settlement` is `null` or `{ cash_expected_minor, cash_received_minor, notes }`.
A single custody adds `today`, `cash_due_minor` (`null` once settled), `seller_last_seen_at` and `changes: [{ product_name, delta_milli, admin_name, changed_at }]`. Synced sales only are counted.
