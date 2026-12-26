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

Both custody calls answer `{ date, today, custodies: [{ id, seller_id, seller_name, status, notes, lines: [{ product_id, product_name, assigned_milli, balance_milli }] }] }`. The balance counts synced sales only.
