import type { MandoobDatabase } from '@/db/database'

/** The day's cash taken on this phone: cash sales, down payments and collections. A seller's other phone adds its own. */
export async function cashInHand(db: MandoobDatabase, businessDate: string): Promise<number> {
  const [invoices, payments] = await Promise.all([
    db.invoices.where({ business_date: businessDate }).toArray(),
    db.payments.where({ business_date: businessDate }).toArray(),
  ])

  return invoices.reduce((sum, invoice) => sum + invoice.paid_minor, 0) + payments.reduce((sum, payment) => sum + payment.amount_minor, 0)
}
