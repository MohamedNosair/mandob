# 0006: Photos live in Supabase Storage

Status: accepted, 2026-12-26. Paused by ADR 0016.

**Decision.** Invoice photos are stored in a private Supabase Storage bucket, through its S3-compatible API and Laravel's own S3 driver. The database stays MySQL (changed by ADR 0015).

**How it works.** The phone uploads each file straight to the bucket with a link that is valid for 10 minutes, then the server reads the file and accepts it only if the size, SHA-256, format and dimensions are the announced ones. The server does the hashing because Supabase does not support `Content-MD5` and does not document other checksums on upload.

**Consequences.**
- The S3 keys bypass every Supabase storage policy. They stay in `backend/.env` and never reach the seller app.
- Nothing is Supabase-specific in the code: another S3-compatible store is a change of configuration plus copying the files.
- One photo of each type per invoice. Once accepted, a photo gets no new upload link, so the app cannot replace it. A link issued before acceptance still works until its 10 minutes end.
- No file is orphaned today: the row exists before the file, a repeated upload uses the same path, and a photo's invoice cannot be deleted while the row exists. Whoever adds deletion must add file cleanup with it.
- A photo that never arrives stays as a row without `uploaded_at`. It is kept on purpose: it shows the admin that a photo is missing, and the phone may still come back with it.

**Not verified yet.** Uploading from a browser to a real Supabase project (CORS). The Supabase pages we read do not mention it. The flow was tested against a local S3 server that checks signatures.
