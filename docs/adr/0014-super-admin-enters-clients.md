# 0014: The super admin enters a client's panel

Status: accepted, 2026-12-26. Changes ADR 0011, which kept the super admin away from all business data.

**Decision (product owner).** There are three kinds of users: the super admin, who controls everything; the clients, each a company that pays a subscription and has its own products and sellers, or sells alone (ADR 0009); and the sellers of each client. The super admin can do in a client's panel whatever the client can. A client sees its own subscription and payments.

**How it works (engineering choices, open to change).**

- **One token, one client.** `POST platform/companies/{id}/entry` answers a token that carries the company in `personal_access_tokens.entered_tenant_id`. The tenant still never comes from the request (ADR 0002). It expires like an admin's token, and a new super admin password ends it.
- **The two tokens do not mix.** The platform token opens no company. The entry token opens no platform route and no phone route. The column counts only for a super admin, so it does nothing on another account's token.
- **Stopped and ended clients can be entered too**, to look into them before renewing. Their own people stay out.
- **Under the super admin's own name.** Where the panel records who did something (corrected invoices and collections, moved debts, custodies, store counts), the client sees the super admin's name. Product, customer, area and seller edits record no name, whoever makes them. Entering itself is not recorded.
- **The super admin's password and second step cannot be changed from inside a client.**

**Consequence.** One stolen super admin password now opens every client's sales and customers. The second login step for the super admin (ADR 0011) must come before real clients are on the server. Clients should be told that the platform's owner can see their data.
