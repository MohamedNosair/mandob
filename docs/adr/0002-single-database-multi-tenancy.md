# 0002: Single database with tenant_id

Status: accepted, 2026-12-26

**Decision.** All tenants share one database. Every data table has `tenant_id`, and every module model uses `BelongsToTenant`. The tenant comes from the token's owner, never from the request.

**Reason.** Simpler to run, migrate and back up than a database per tenant.

**Consequences.** Isolation depends on code, so:

- A tenant-owned query without a current tenant throws. Console commands and jobs use `TenantContext::runAs()`.
- Tests fail when a table has no `tenant_id` or a model does not use the trait. Exceptions are listed in `TenantCoverageTest`.
- `DB::table()` and the `exists` and `unique` validation rules skip Eloquent scopes. They must filter by `tenant_id` explicitly.
- Unique keys start with `tenant_id`, except device-generated UUIDs, which are globally unique.
