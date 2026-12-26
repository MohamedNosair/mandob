# 0012: What is left in the store

Status: accepted, 2026-12-26

**Decision (product owner).** The admin enters how many pieces of each product there are, to know what is left in the store and when to buy more.

**How it works (engineering choices, open to change).**

- The admin types the count, or what arrived. Either is stored in `store_entries` as a signed difference with its admin and time, and never changed.
- **What is left** = entries, less what custodies took (handovers and corrections), plus what came back at settlements. Sales and shortages change nothing here: those goods had already left the store. Nothing is stored twice, so it cannot drift from the custodies.
- The first count of a product sets the balance as typed, whatever was handed over before it.
- **Handing over more than is left is a warning, not a refusal.** The goods in the admin's hands are more certain than the count. The balance then goes below zero until the next count.
- A product is marked to buy again at its own limit (`products.restock_at`), or at zero without one.
- A count carries the figure the admin was shown and is refused if it changed, so a repeated click adds nothing.

**Not in this step.** Suppliers, purchase prices, several stores.
