# 0004: Invoice, sync and installment rules for Phase 1

Status: accepted, 2026-12-26

A sale that happened is never lost. The server rejects an invoice only when its data is invalid or not the seller's; a broken business rule is accepted and marked for review by the admin.

| # | Question | Decision |
|---|---|---|
| 1 | Where the location lives | Its own table, `invoice_locations`, one row per invoice |
| 2 | GPS accuracy | Limit 50 m. Anything worse is saved as `low_accuracy`; it never blocks the invoice. Since 2026-12-27 saving uses a precise position found in the last minute while the invoice was written; otherwise it asks for a new one for 10 seconds at most, then accepts one up to 3 minutes old. With none that recent it waits up to 20 seconds. Older positions are never used: the location is how the customer is found again, and an old one may be the place of the customer before. `captured_at` says when it was found |
| 3 | Price | Set by the admin, no discounts in the MVP. The server keeps the price used at the sale. If it differs from the catalog, the invoice is explicitly marked as sold at a different price |
| 4 | Invoice larger than the stock on the server | Accepted. The mark says plainly that the invoice is larger than the stock |
| 5 | Seller deactivated while offline | The device can still send what it holds, nothing else. Invoices issued after the deactivation are accepted and marked for review; the admin decides. Revoking the device itself ends all access |
| 6 | Invoice arriving after the custody was closed | Accepted and marked; the difference is recorded as an `adjustment`. The admin is warned before closing if the seller has not synced |
| 7 | Installments | The seller sets the count and dates, with an optional down payment. The server checks that down payment + installments = total |
| 8 | Photos of a cash sale | Optional (added 2026-12-26). The seller may skip either photo, and the admin sees no "missing photos" mark. Deferred and installment sales still need both, because they leave a debt that needs proof |
| 9 | A refused invoice | The seller can correct it on the phone (added 2026-12-26). It keeps its number, day and place. Only an invoice the server refused can be corrected; one it accepted is never changed from the phone. The server keeps every version it refused exactly as it arrived (`invoice_refusals.data`), and tells the phone about the refusal only after that. If what it accepts later differs, the invoice is marked for review and the admin sees when, why and what changed. The comparison is made on the server, so the phone cannot hide a correction |

**Known limit.** "After the deactivation" relies on the phone's clock, which the seller can change. The server therefore also records when each invoice arrived. This exposes manipulation but does not prevent it.
