# 0015: Hosted on Vercel, with the database on Supabase

Status: accepted, 2026-12-27. Changes ADR 0006, which kept the database on MySQL.

**Decision (product owner).** The apps run on Vercel and the database on Supabase, both on free plans. `mandoob.vercel.app` belongs to someone else, so the addresses are `mandoob-eg.vercel.app` (seller app) and `mandoob-eg-admin.vercel.app` (admin panel).

**How it works.**
- Supabase is PostgreSQL. The code runs on PostgreSQL and MySQL, and the tests must pass on both.
- MySQL ignores letter case in product codes, area names and company codes. On PostgreSQL a collation does the same (`ignore_case`).
- Two Vercel projects deploy this repository from `backend/`. Each serves one app and its own copy of the API under `/api`, on the same database. So there is no CORS, and no proxy that hides the visitor's IP from the login limits. `FRONTEND` picks the app.
- Both must have the same `APP_KEY`: it encrypts the second-factor secrets.
- The API connects as `mandoob_app`, which reads and writes rows but cannot change tables, through the transaction pooler (port 6543), so `DB_DISABLE_PREPARES` is on. Migrations run from a computer as the owner, on port 5432.
- Supabase's Data API is off: only Laravel reads the database.
- `TRUSTED_PROXIES=*` is safe only because Vercel overwrites `X-Forwarded-For`.

**Limits to know.**
- Supabase pauses a free project after a period without use, and the free plan has no automatic backups. Take a backup before real customers depend on it.
- Vercel's Hobby plan is for non-commercial use. Paid subscriptions need a paid plan or another host.
