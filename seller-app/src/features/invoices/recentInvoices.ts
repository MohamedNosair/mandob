import type { MandoobDatabase } from '@/db/database'
import type { LocalInvoice } from '@/db/types'

export type InvoiceRow = LocalInvoice & { customer_name: string | null }

/** Newest first, with the customer's name from the offline copy when it is there. */
export async function recentInvoices(db: MandoobDatabase, limit: number): Promise<InvoiceRow[]> {
  const invoices = await db.invoices.orderBy('issued_at').reverse().limit(limit).toArray()
  const customers = await db.customers.bulkGet(invoices.map((invoice) => invoice.customer_id))

  return invoices.map((invoice, index) => ({ ...invoice, customer_name: customers[index]?.name ?? null }))
}
