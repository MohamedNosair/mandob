# Admin API

Under `/api/v1/admin`, for admins only: `401` without a valid token, `403` for a seller, `404` for another company's record, `422` with `errors` by field.
Money is in minor units (`*_minor`), quantities in thousandths (`*_milli`).

`POST /api/v1/auth/admin-login` takes `phone`, `password` and, when the server has several companies, `tenant_code`. It returns `token` and `user`. It shares the login rate limits.
An account with the second step on also needs `code`, from the authenticator app or a recovery code. Without it the answer is `422` on `code`, only after the password was right. Five wrong codes stop the account's codes for 15 minutes.

| Endpoint | Body |
|---|---|
| `GET second-factor` | The admin's own: `{ is_on, recovery_codes_left }` |
| `POST second-factor` | `current_password`. Answers `{ secret, uri }`; nothing changes at login yet |
| `POST second-factor/confirmation` | `code`. Switches it on, ends the admin's other sessions and answers `{ recovery_codes }`, once |
| `POST second-factor/removal` | `current_password`, `code` |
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
| `POST customers/{id}/merge` | `into_id`: the customer to keep. Moves the invoices and hides this one for good |
| `GET custodies?date=YYYY-MM-DD` | Today by default |
| `POST custodies` | `seller_id`, `notes`, `items: [{ product_id, quantity_milli }]` |
| `GET custodies/{id}` | |
| `GET sellers/{id}/custodies?page=` | All custodies of a seller, newest first, 30 a page, with `meta` and `seller_name` |
| `PUT custodies/{id}/items` | `items: [{ product_id, was_milli, quantity_milli }]`, changed products only. Today's open custody only |
| `POST custodies/{id}/settlement` | `items: [{ product_id, expected_milli, returned_milli }]` for every product, `cash_expected_minor`, `cash_received_minor`, `notes` |

`was_milli`, `expected_milli` and `cash_expected_minor` repeat what the admin was shown. The call is refused with `422` if they are no longer true.

The list and `POST custodies` answer `{ date, today, custodies, unsettled }`; `unsettled` holds open custodies of earlier days. A custody is
`{ id, seller_id, seller_name, date, is_closed, notes, settlement, lines: [{ product_id, product_name, assigned_milli, sold_milli, returned_milli, short_milli, balance_milli }] }`, where `settlement` is `null` or `{ cash_expected_minor, cash_received_minor, notes }`.
A single custody adds `today`, `cash_due_minor` (`null` once settled), `seller_phones: [{ invoice_prefix, last_seen_at }]` and `changes: [{ product_name, delta_milli, admin_name, changed_at }]`. Synced sales only are counted, so look at every phone: revoked ones are left out, and `last_seen_at` is `null` on one that is logged out.

## Invoices, collections and debts

| Endpoint | Query or body |
|---|---|
| `GET invoices` | `from`, `to`, `seller_id` (who sold), `area_id`, `customer_id`, `search` (number, customer name or phone), `status` (`open`, `paid`), `needs_review`, `page` |
| `GET invoices/{uuid}` | |
| `PUT invoices/{uuid}/review` | `reasons`: the review reasons the admin saw |
| `POST invoices/{uuid}/payments` | `uuid` (made by the client, safe to repeat), `amount_minor` |
| `POST invoices/{uuid}/payments/{payment uuid}/corrections` | `was_minor` (the amount the admin was shown), `amount_minor` (what was really taken, `0` for nothing), `reason` |
| `GET debts` | `seller_id` (who collects), `search`, `only_overdue`, `page` |
| `GET map` | The same filters as `GET invoices` |
| `GET sellers/{id}/open-invoices` | What a move would take: `{ count, balance_minor, phones }` |
| `POST invoice-transfers` | `from_seller_id`, `to_seller_id`. Answers `{ moved }` |

Lists have 50 a page, newest or most overdue first, with `meta` and `totals`. Totals cover every page: by payment type for invoices, and `{ balance_minor, overdue_minor, due_today_minor }` for debts.

An invoice in a list has `uuid`, `invoice_number`, `device_number`, `customer_id`, `customer_name`, `seller_name`, `area_name`, `business_date`, `payment_type`, `payment_status`, `total_minor`, `balance_minor`, `review_reasons` (open ones only), `missing_photos` and `location_status`.
A single one adds `collector_name`, `issued_at`, `received_at`, `paid_at_sale_minor`, `items`, `installments` (with `remaining_minor`), `payments` (amounts after their `corrections`), `flags`, `transfers`, `location` and `photos`, whose `url` works for 10 minutes.

The map answers `{ points, without_location, is_cut }`: the latest 500 matching invoices, each with `latitude` and `longitude`.
