# 0009: Admin panel, first slice

Status: accepted, 2026-12-26

**Decision (product owner).** The panel is a separate web app on the same API. The first slice runs one working day: sellers, products and prices, customers and areas, daily custody. Invoices, reconciliation and the map follow.

**How it works (engineering choices, open to change).**

- **Login.** Admins use their own endpoint and get a token that expires after 12 hours, without a device. An admin account cannot log in to the seller app, nor a seller to the panel. The browser keeps the token in `sessionStorage`, so closing the tab ends the session. There is no second factor yet; it is needed before real use on the internet.
- **Routes.** Everything under `/api/v1/admin` goes through the `api.admin` group. A module declares such routes in `Http/routes.admin.php`; a test fails if one is unprotected.
- **Simple records.** Products, areas and customers are one-row writes without rules, so their controllers save the model directly. Anything with a rule or several writes has a use case.
- **Deactivating a seller** keeps the phone's token, so unsent sales still arrive (ADR 0004). **Revoking a phone** is final: what it has not sent is lost. The panel says so before doing it.
- **Resetting a password** logs the seller out everywhere; the phone keeps its unsent work until the next login. It is refused for a deactivated seller, who could not log in again.
- **A stopped product** disappears from phones, except from the phone of a seller who still holds it.
- **Custody is handed over for today only,** one per seller. A phone works from its latest custody, so one entered early would replace the goods still being sold. "Today" follows `BUSINESS_TIMEZONE`, by default `Africa/Cairo`.

**Known gaps.** A custody cannot be corrected or topped up yet: that waits for the decision on mid-day top-ups. Until reconciliation exists, goods left from an earlier day have to be counted into the new custody. The first admin of a real company is still created by hand.
