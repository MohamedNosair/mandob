# 0005: Registering a customer offline

Status: accepted, 2026-12-26

**Decision.** A seller can register a new customer offline with a name, an area and an optional phone. The customer travels inside the invoice, keyed by a device-generated UUID, and is marked for the admin to review.

**Reason.** Otherwise a sale to a new customer would have to wait for internet. Inside the invoice, both are stored or neither is, and an invoice can never arrive before its customer.

**Consequence.** The same shop may be registered twice, by two sellers. The admin merges duplicates; the merge itself belongs to the admin panel and is not built yet.
