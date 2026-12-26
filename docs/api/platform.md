# Platform API

For the super admin (ADR 0011). Log in with `POST /api/v1/auth/platform-login` (`phone`, `password`). Everything else is under `/api/v1/platform`.

| Endpoint | Body or answer |
|---|---|
| `GET companies` | `[{ id, name, code, is_active, ends_on, days_left, renewals: [{ id, amount_minor, ends_on, recorded_at }] }]`. `days_left` is 0 on the last paid day, negative after it, null without an end |
| `POST companies` | `name`, `code`, `ends_on` |
| `PUT companies/{id}/status` | `is_active` |
| `POST companies/{id}/renewals` | `ends_on` (today or later, not the current one), `amount_minor` (0 for free) |
| `POST companies/{id}/admins` | `name`, `phone`, `password` (12 characters or more) |
| `GET people` | `[{ company_id, admins: [{ name, phone }], sellers_count, last_seen_at }]`, active accounts only |
| `POST logout` | |
