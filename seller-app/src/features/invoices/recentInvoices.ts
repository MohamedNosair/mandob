import type { MandoobDatabase } from '@/db/database'
import type { AccountInvoice, SyncStatus } from '@/db/types'

export interface ListedInvoice extends AccountInvoice {
  sync_status: SyncStatus
  is_waiting_for_photos: boolean
}

/** The seller's latest sales: those of this phone with their sync state, and those the server has from the other phones. */
export async function recentInvoices(db: MandoobDatabase, limit: number): Promise<ListedInvoice[]> {
  // Reads the index only: loading every waiting photo would fill a small phone's memory.
  const keys = (await db.invoice_photos.orderBy('[sync_status+invoice_uuid]').keys()) as unknown as [status: string, invoiceUuid: string][]
  const waiting = new Set(keys.filter(([status]) => status !== 'uploaded').map(([, invoiceUuid]) => invoiceUuid))
  const [here, everywhere] = await Promise.all([
    db.invoices.orderBy('issued_at').reverse().limit(limit).toArray(),
    db.account_invoices.orderBy('issued_at').reverse().limit(limit).toArray(),
  ])
  const listed = new Map<string, ListedInvoice>(here.map((invoice) => [invoice.uuid, { ...invoice, is_waiting_for_photos: waiting.has(invoice.uuid) }]))
  // The server's copy carries the admin's corrections; the state on this phone stays.
  for (const sale of everywhere) listed.set(sale.uuid, { sync_status: 'synced', is_waiting_for_photos: false, ...listed.get(sale.uuid), ...sale })

  return [...listed.values()].sort((one, other) => other.issued_at.localeCompare(one.issued_at)).slice(0, limit)
}
