# 0003: Selling from the last downloaded custody while offline

Status: accepted, 2026-12-26

**Decision.** Custody is assigned daily, one assignment per seller per `business_date`. A seller who is offline for several days keeps selling from what is left of the last assignment downloaded to the device, until the device syncs.

**Reason.** A new assignment cannot reach an offline phone, and a sale that happened must always have an invoice.

**Consequences.**

- An invoice stores both its `assignment_id` and its real `business_date`. The two dates may differ.
- The app never blocks a sale because the assignment is from an earlier day. It still blocks selling more than the remaining quantity.
- The assignment stays open until the seller syncs and it is reconciled, so one reconciliation may cover several days. Daily sales reports use the invoice's `business_date`, not the assignment's.
