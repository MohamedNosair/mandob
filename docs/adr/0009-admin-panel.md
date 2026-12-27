# 0009: Admin panel, first slice

Status: accepted, 2026-12-26

**Decision (product owner).** The panel is a separate web app on the same API. The first slice runs one working day: sellers, products and prices, customers and areas, daily custody. Invoices, debts, reconciliation and the map followed on the same day.

**How it works (engineering choices, open to change).**

- **Login.** Admins use their own endpoint and get a token that expires after 12 hours, without a device. A seller cannot log in to the panel. The browser keeps the token in `sessionStorage`, so closing the tab ends the session.
- **An admin who also sells** (owner request, 2026-12-26) logs in to the seller app with the same number and password. Whether an admin sells is chosen when the admin is added, and the super admin can change it later; admins from before that choice sell. An admin who only manages has no link to the seller app and cannot log in there. When selling is switched off, the phone still hands in what it holds and loads nothing new, as with a deactivated seller (ADR 0004). Each app has a link to the other, for admins who sell; the two logins stay separate. An admin chosen to sell is listed among the sellers at once and gets custody, collects and settles like them, even before the first login on a phone (changed 2026-12-27). The phone's token only sells: every panel route refuses it, because it does not expire and the phone can get lost. Money the admin takes in the panel is not part of the cash to settle (ADR 0008). The account itself cannot be edited or stopped from the sellers page; the phone can be revoked there.
- **Second step.** Each admin can switch on a code from an authenticator app (RFC 6238) under My account. The seller app asks that admin for it too. A code works once, five wrong ones block codes for 15 minutes, and eight recovery codes cover a lost phone. The secret is encrypted with `APP_KEY`: changing that key without re-encrypting locks these admins out. It stays optional for every admin (owner decision, 2026-12-26).
- **`uqr`** is a new dependency, for the QR square only: writing a QR encoder by hand would be a few hundred lines of error-prone code. The square is drawn in the browser, so the secret goes to no other service.
- **Accounts from the console.** `company:create`, `admin:create` and, for an admin who lost both phone and recovery codes, `admin:reset-second-factor`. There is no self sign-up. An admin password needs 12 characters, a seller's 6.
- **Routes.** Everything under `/api/v1/admin` goes through the `api.admin` group. A module declares such routes in `Http/routes.admin.php`; a test fails if one is unprotected.
- **Simple records.** Products, areas and customers are one-row writes without rules, so their controllers save the model directly. Anything with a rule or several writes has a use case.
- **Deactivating a seller** keeps the phone's token, so unsent sales still arrive (ADR 0004). **Revoking a phone** is final: what it has not sent is lost. The panel says so before doing it.
- **Resetting a password** logs the seller out everywhere; the phone keeps its unsent work until the next login. It is refused for a deactivated seller, who could not log in again.
- **A stopped product** disappears from phones, except from the phone of a seller who still holds it.
- **Custody is handed over for today only,** one per seller. A phone works from its latest custody, so one entered early would replace the goods still being sold. "Today" follows `BUSINESS_TIMEZONE`, by default `Africa/Cairo`.


## Correcting and settling a custody

**Decision (product owner).** An admin can change today's custody after handing it over. Each change keeps its time and its admin, and reaches the seller on the next sync.

**How it works (engineering choices, open to change).**

- A correction is a new `correction` movement; the handover itself is never rewritten. A quantity cannot go below what is already sold. If the phone sold more offline than the corrected custody holds, the invoice is still accepted and marked for review (ADR 0004).
- A correction carries the quantities the admin was looking at. If they changed meanwhile it is refused, so two admins cannot overwrite each other.
- **An earlier custody has to be settled before a new one is handed over.** Otherwise goods would be counted twice.
- A settlement records what came back and the cash received, stores any shortage, and closes the custody in one step. It cannot be reopened. It carries the figures the admin was shown and is refused if a sync changed them.
- **Cash is a running figure:** everything the seller ever took, minus what earlier settlements expected. An invoice that arrives after its day was settled is therefore asked for at the next settlement. A shortage stays on the settlement where it happened and is not asked for again.
- The page lists each of the seller's phones and when it was last seen, because only synced sales are counted (ADR 0010).

## Invoices, debts and the map

**How it works (engineering choices, open to change).**

- The read side lives in the `Reporting` module. It joins what the other modules answer through their contracts, so none of them has to know the others.
- **Debts** follow the oldest-first rule of ADR 0008. An invoice to be paid "later" has no due date, so it counts in the balance and never as overdue.
- **Reviewing** an invoice stores who and when. The panel sends the reasons that were on screen, so one that arrives meanwhile stays open.
- **Photos** are shown through links that expire after 10 minutes. A photo that has not arrived is shown as missing.
- **The map** shows the latest 500 matching invoices and says when there are more. Sales within about 11 metres share a marker.
- **Leaflet** is a new dependency, because browsers have no map of their own. The background comes from OpenStreetMap's public server, which learns the admin's IP address and which area is on screen, but no names or invoices. That server is for light use only and promises nothing. For heavier use set `VITE_MAP_TILES_URL` to a paid or own server at build time.
- **Directions** on an invoice are a plain link to Google Maps with the coordinates of the sale and nothing else. Google learns them only when the admin opens the link.

**Database.** Connections use `READ COMMITTED`. MySQL's default keeps reading an old snapshot after waiting for a lock, which let simultaneous corrections of one custody all pass.

**Later additions.** Correcting a wrong payment (ADR 0008) and merging a customer registered twice (ADR 0005).
