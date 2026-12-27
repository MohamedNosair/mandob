# 0011: Super admin and subscriptions, first stage

Status: accepted, 2026-12-26. ADR 0014 lets the super admin enter a company and see its data.

**Decision (product owner).** The platform's owner needs a super admin account to follow the companies, their users and their subscriptions.

**How it works (engineering choices, open to change).**

- **Separate from the panel.** The super admin logs in at `/platform` of the same web app, with a token that expires like an admin's. The API is under `/api/v1/platform` and the `api.platform` group. A super admin belongs to no company, so no company route accepts that token, and no platform route accepts an admin's or a seller's.
- **The list of companies holds no business data:** only the admins' names and phones, the number of sellers and the last use.
- **Created from the console only:** `php artisan platform:admin`. The same command sets a new password and logs the old sessions out.
- **A subscription is a last paid day.** The company works through that day (`BUSINESS_TIMEZONE`). No day means no end, which is what companies from before this decision have. Renewing stores the new day and the amount in `subscription_renewals`. Asking for the same day twice is refused, so a repeated click does not record the money twice.
- **Ended and stopped are the same to the company:** nobody can log in, open the panel or load new data. Phones may still hand in what they hold, as with a deactivated seller (ADR 0004), so no sale is lost with a phone. All data stays.

**Not in this stage.** Online payment, plans with limits, reminders, self sign-up, resetting a company admin's password from the platform, and a second login step for the super admin. The last one should come before real companies are on the server: `second_factors` requires a company today.
