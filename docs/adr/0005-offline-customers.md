# 0005: Registering a customer offline

Status: accepted, 2026-12-26

**Decision.** A seller can register a new customer offline with a name, an area and an optional phone. The customer travels inside the invoice, keyed by a device-generated UUID, and is marked for the admin to review.

**Reason.** Otherwise a sale to a new customer would have to wait for internet. Inside the invoice, both are stored or neither is, and an invoice can never arrive before its customer.

**Consequence.** The same shop may be registered twice, by two sellers. The admin merges duplicates.

**The merge (engineering choices, open to change).**
- The admin picks the customer to keep. The duplicate's invoices and debts move to it, and it takes the duplicate's phone or address where it has none.
- The duplicate's row stays with `merged_into_id`, who and when. A phone that has not synced may still send its id or uuid, and those invoices are stored for the kept customer.
- An invoice being stored holds its customer, so a merge at the same moment leaves nothing on the duplicate.
- A merge cannot be undone: which invoices came from the duplicate is not recorded.
