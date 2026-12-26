# Invoice photos

Two calls per photo, both safe to repeat. Same access rules as `sync/invoices`; 240 requests per minute per device.
The invoice must already be on the server.

## POST /api/v1/sync/invoices/{invoice uuid}/photos/{photo uuid}/upload-url

```json
{ "type": "paper_invoice", "mime": "image/webp", "size_bytes": 412345, "width": 1200, "height": 1600, "sha256": "9f86…", "captured_at": "2026-12-26T08:00:00.000Z" }
```

`type` is `paper_invoice` or `place`; `mime` is `image/webp` or `image/jpeg`; at most 5 MB and 1600 px a side.

```json
{ "data": { "status": "pending", "upload": { "url": "https://…", "headers": { "Content-Type": "image/webp" } } } }
```

`PUT` the file to `url` with those headers and without the bearer token. When `status` is `uploaded`, `upload` is null: there is nothing to send.

## POST /api/v1/sync/invoices/{invoice uuid}/photos/{photo uuid}/complete

Checks the stored file and answers `{ "data": { "status": "uploaded" } }`. The device deletes its full-size copy only after this answer.

A 422 names the field: `invoice` (unknown or another seller's), `type` (the invoice already has one), `photo` (never announced, or the file is missing or different).
