# 0001: One repository, separate seller and admin apps

Status: accepted, 2026-12-26

**Decision.** One repository holds `backend/` and `seller-app/`. The admin panel will be its own app, `admin-panel/`.

**Reason.** The API and its client change together. The seller app is fully precached on weak phones, so maps and reports must not be in its bundle.

**Consequence.** Some frontend configuration will be repeated in the admin app.
