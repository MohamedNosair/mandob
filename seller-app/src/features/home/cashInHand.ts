import type { MandoobDatabase } from '@/db/database'

/** The cash the seller must hand over for the day: cash sales, down payments and collections. */
export async function cashInHand(db: MandoobDatabase, businessDate: string): Promise<number> {
  const [invoices, payments] = await Promise.all([
    db.invoices.where({ business_date: businessDate }).toArray(),
    db.payments.where({ business_date: businessDate }).toArray(),
  ])

  return invoices.reduce((sum, invoice) => sum + invoice.paid_minor, 0) + payments.reduce((sum, payment) => sum + payment.amount_minor, 0)
}
