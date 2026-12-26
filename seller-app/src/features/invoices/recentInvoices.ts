import type { MandoobDatabase } from '@/db/database'
import type { LocalInvoice } from '@/db/types'

export interface ListedInvoice extends LocalInvoice {
  is_waiting_for_photos: boolean
}

export async function recentInvoices(db: MandoobDatabase, limit: number): Promise<ListedInvoice[]> {
  // Reads the index only: loading every waiting photo would fill a small phone's memory.
  const keys = (await db.invoice_photos.orderBy('[sync_status+invoice_uuid]').keys()) as unknown as [status: string, invoiceUuid: string][]
  const waiting = new Set(keys.filter(([status]) => status !== 'uploaded').map(([, invoiceUuid]) => invoiceUuid))
  const invoices = await db.invoices.orderBy('issued_at').reverse().limit(limit).toArray()

  return invoices.map((invoice) => ({ ...invoice, is_waiting_for_photos: waiting.has(invoice.uuid) }))
}
