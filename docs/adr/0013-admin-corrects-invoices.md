# 0013: An admin can correct an accepted invoice

Status: accepted, 2026-12-26

**Decision (product owner).** The admin can edit an invoice in the panel, and must be able to see what every edited invoice was before, so a seller cannot hide a sale.

**How it works (engineering choices, open to change).**

- The admin can change the customer, products, quantities, prices, way of paying, down payment and installments. The number, day, seller, custody, place and photos stay. A reason is required.
- Everything follows in one transaction: the custody, the cash the seller has to hand over, and the customer's debt.
- What the invoice was is kept as JSON in `invoice_corrections.data`, with who, when and why. Versions the server refused are in `invoice_refusals.data` (ADR 0004 #9). The panel shows both as one history. Nothing in the app edits or deletes these rows.
- The stock ledger stays append-only: a correction adds `sale` movements with the difference and the admin's id.
- While the custody is open, the invoice cannot take more than the seller holds: the custody is corrected first.
- A settled custody is not reopened. Its goods stay as they were counted, and the difference in cash appears in the seller's next settlement, which can then ask for less than zero (as in ADR 0008).
- Money collected later is never changed here. If it is more than the new debt, the edit is refused until the collection is corrected.
- The page sends how many corrections it saw, so a second click or an old page changes nothing.

**Known limit.** The seller's phone gets the new debt and stock with its next sync, but its own list of sales still shows the invoice as the seller made it.
