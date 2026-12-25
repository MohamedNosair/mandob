import type { MandoobDatabase } from '@/db/database'

/** Everything the server has not confirmed yet, whatever step it is stuck in. */
export async function unsentCounts(db: MandoobDatabase) {
  const [invoices, payments, photos] = await Promise.all([
    db.invoices.where('sync_status').notEqual('synced').count(),
    db.payments.where('sync_status').notEqual('synced').count(),
    db.invoice_photos.where('sync_status').notEqual('uploaded').count(),
  ])

  return { invoices, payments, photos }
}
