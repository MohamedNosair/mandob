# 0008: Collecting money after the sale

Status: accepted, 2026-12-26

**Decision (product owner).** A seller collects only on the seller's own invoices.

**Reason.** Each seller answers for their own money, less data goes to each phone, and two sellers cannot collect the same debt offline. When a seller leaves, the admin has to move the invoices to someone else; that belongs to the admin panel and is not built yet.

**How it works (engineering choices, open to change).**
- A payment covers the oldest installments first. It is linked to the invoice, not to one installment.
- The app refuses more than the customer owes. Two phones of one seller can still collect too much while offline; the server then records the whole amount and stores the part above the debt in `excess_amount` for the admin. The money was taken, so refusing it would only hide it.
- A stored payment is never edited or deleted. Correcting a wrong amount is left to the admin panel, not built yet.
- Payments are cash. No location is recorded with them.
