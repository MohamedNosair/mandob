# 0008: Collecting money after the sale

Status: accepted, 2026-12-26

**Decision (product owner).**
- A seller collects only on the seller's own invoices.
- The admin or business owner can collect on any invoice.
- When a seller leaves, the admin can move the seller's invoices to another seller, who then collects on them.

Both sides are built.

**Reason.** Each seller answers for their own money, less data goes to each phone, and two sellers cannot collect the same debt offline.

**How it works (engineering choices, open to change).**
- A payment covers the oldest installments first. It is linked to the invoice, not to one installment.
- The app refuses more than the customer owes. Two phones of one seller can still collect too much while offline; the server then records the whole amount and stores the part above the debt in `excess_amount` for the admin. The money was taken, so refusing it would only hide it.
- A stored payment is never edited or deleted. Correcting a wrong amount is not built yet.
- Payments are cash. No location is recorded with them.

**The admin actions (engineering choices, open to change).**
- Moving invoices changes who collects, not who sold. The invoice keeps `seller_id`, because sales reports, custody, photo uploads and repeated syncs depend on it. `collector_id` decides whose phone gets the debt. Each move is recorded in `invoice_transfers`: who, when, from and to.
- A move takes all of the seller's open invoices. Paid ones stay. Invoices that arrive from the old phone after the move belong to the old seller, so the admin moves again.
- The admin sees when the old seller's phone last reached the server and is asked to have it synced before the move. This cannot be enforced: the phone may be lost or offline, and the server cannot see what is still on it.
- Money an earlier collector took is still accepted when it uploads after the move.
- An admin payment stores the admin as collector and has no device. It never counts as cash the seller must hand over. More than the debt is refused, because the admin records it while it happens.
- A phone learns about admin payments and moves at its next sync. Until then the same debt can be collected twice. The server keeps both payments, stores the extra in `excess_amount` and marks the invoice `overpaid` for review.
