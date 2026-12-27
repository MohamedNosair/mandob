# 0016: Invoice photos are switched off

Status: accepted, 2026-12-27. Pauses ADR 0006 and rule 8 of ADR 0004.

**Decision (product owner).** Invoices have no photos. The seller is not asked for any, not even on deferred and installment sales, so those sales no longer carry a photo as proof of the debt.

**How it works.**
- The seller app skips both photo steps. The number to write on the paper invoice still shows once the sale is saved.
- The admin panel shows neither photos nor the "missing photos" mark.
- The server answers 404 to every photo upload, so no storage bucket is needed.
- The code and the empty `invoice_photos` table stay. Two switches, both off by default, bring photos back: `MEDIA_ENABLED` on the server and `VITE_INVOICE_PHOTOS` in both apps. Turn them on together, after creating the bucket.
