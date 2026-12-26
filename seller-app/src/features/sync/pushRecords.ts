import { pushInvoices } from './pushInvoices'
import { pushPayments } from './pushPayments'
import type { SyncApi } from './syncApi'
import type { MandoobDatabase } from '@/db/database'

/** Sales, then the money collected for them: the server must know an invoice before a payment on it. */
export async function pushRecords(db: MandoobDatabase, api: SyncApi): Promise<void> {
  await pushInvoices(db, api)
  await pushPayments(db, api)
}
