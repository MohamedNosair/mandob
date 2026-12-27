import type { MandoobDatabase } from '@/db/database'
import { collectionsOfDay, salesOfDay } from '@/features/invoices/accountSales'

/** The day's cash the seller took on any phone: cash sales, down payments and collections. */
export async function cashInHand(db: MandoobDatabase, businessDate: string): Promise<number> {
  const [invoices, payments] = await Promise.all([salesOfDay(db, businessDate), collectionsOfDay(db, businessDate)])

  return invoices.reduce((sum, invoice) => sum + invoice.paid_minor, 0) + payments.reduce((sum, payment) => sum + payment.amount_minor, 0)
}
