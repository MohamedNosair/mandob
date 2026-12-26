import type { MandoobDatabase } from '@/db/database'
import type { LocalInvoice } from '@/db/types'

export const recentInvoices = (db: MandoobDatabase, limit: number): Promise<LocalInvoice[]> =>
  db.invoices.orderBy('issued_at').reverse().limit(limit).toArray()
