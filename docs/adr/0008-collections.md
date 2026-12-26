# 0008: Collecting money after the sale

Status: accepted, 2026-12-26

**Decision (product owner).**
- A seller collects only on the seller's own invoices.
- The admin or business owner can collect on any invoice.
- When a seller leaves, the admin can move the seller's invoices to another seller, who then collects on them.

The seller side is built. The two admin actions are planned with the admin panel.

**Reason.** Each seller answers for their own money, less data goes to each phone, and two sellers cannot collect the same debt offline.

**How it works (engineering choices, open to change).**
- A payment covers the oldest installments first. It is linked to the invoice, not to one installment.
- The app refuses more than the customer owes. Two phones of one seller can still collect too much while offline; the server then records the whole amount and stores the part above the debt in `excess_amount` for the admin. The money was taken, so refusing it would only hide it.
- A stored payment is never edited or deleted. Correcting a wrong amount is left to the admin panel, not built yet.
- Payments are cash. No location is recorded with them.

**Plan for the admin actions (engineering choices, not built).**
- Moving invoices changes who collects, not who sold. The invoice keeps `seller_id`, because sales reports, custody, photo uploads and repeated syncs depend on it. A separate collector decides whose phone gets the debt. Each move is recorded: who, when, from and to.
- The admin sees when the old seller last synced and is asked to have that phone synced before the move. This cannot be enforced: the phone may be lost or offline, and the server cannot see what is still on it.
- A payment the old seller took but uploads after the move is still accepted. Today the server would reject it if the invoice's seller were simply changed.
- An admin payment uses the same `RecordPayment` rules and invoice lock. It stores the admin as collector and has no device, so `payments.device_id` becomes nullable. It never counts as cash the seller must hand over.
- A phone learns about admin payments and moves at its next sync. Until then the same debt can be collected twice; the server keeps both payments and marks the extra in `excess_amount`, as it does for two phones.
