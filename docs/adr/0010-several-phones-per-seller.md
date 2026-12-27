# 0010: A seller can use several phones

Status: accepted, 2026-12-26

**Decision (product owner).** A seller can be logged in on more than one phone at the same time.

**Consequence.** Phones without internet do not know about each other. Each one offers the whole custody it last downloaded, so together they can sell more than the seller holds.

**How it works (engineering choices, open to change).**

- Each phone has its own token and its own invoice prefix, so invoice numbers never clash and one lost phone can be revoked alone.
- Both sales are kept, because they happened. The server counts them against the one custody in the order they arrive and marks the invoice that goes above it `exceeds_stock`, with the missing quantity (ADR 0004). After a sync a phone offers only what is really left.
- The same debt collected on two phones is kept and marked `overpaid` (ADR 0008).
- Before settling a custody or moving invoices, the admin sees **every** phone with its own last contact. A single "last seen" would hide a phone that has not synced yet.
- **Every phone shows the whole account** (changed 2026-12-27; before, only its own sales). A sync brings the seller's latest 200 sales and 200 collections from all phones; the home screen and the invoice list join them with what this phone has not sent yet, each once. Without internet a phone shows the others as of its last sync. A sale another phone has not sent yet is seen nowhere else.
