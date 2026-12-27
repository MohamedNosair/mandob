import type { MandoobDatabase } from '@/db/database'
import type { AccountCollection, AccountInvoice } from '@/db/types'

/** The day's sales of the seller: from all phones as of the last sync, and what only this phone has. Each once. */
export async function salesOfDay(db: MandoobDatabase, businessDate: string): Promise<AccountInvoice[]> {
  const day = { business_date: businessDate }
  const [here, everywhere] = await Promise.all([db.invoices.where(day).toArray(), db.account_invoices.where(day).toArray()])
  return withoutRepeats<AccountInvoice>(here, everywhere)
}

export async function collectionsOfDay(db: MandoobDatabase, businessDate: string): Promise<AccountCollection[]> {
  const day = { business_date: businessDate }
  const [here, everywhere] = await Promise.all([db.payments.where(day).toArray(), db.account_collections.where(day).toArray()])
  return withoutRepeats<AccountCollection>(here, everywhere)
}

/** The server's copy wins, because the admin may have corrected it. */
const withoutRepeats = <T extends { uuid: string }>(here: T[], everywhere: T[]): T[] => [...new Map([...here, ...everywhere].map((row) => [row.uuid, row])).values()]
