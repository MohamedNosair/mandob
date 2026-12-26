import type { PaymentSyncResult, SyncApi } from './syncApi'
import type { MandoobDatabase } from '@/db/database'
import type { LocalPayment } from '@/db/types'

const BATCH_SIZE = 20

/** Sends collected money, oldest first. A payment waits until the server knows its invoice. */
export async function pushPayments(db: MandoobDatabase, api: SyncApi): Promise<void> {
  for (;;) {
    const batch = (await sendablePayments(db)).slice(0, BATCH_SIZE)
    if (batch.length === 0) return

    const results = await api.sendPayments(
      batch.map(({ uuid, invoice_uuid, amount_minor, business_date, collected_at }) => ({ uuid, invoice_uuid, amount_minor, business_date, collected_at })),
    )
    await db.transaction('rw', db.payments, db.receivables, async () => {
      for (const result of results) await applyResult(db, result)
    })
    if (!batch.every(({ uuid }) => results.some((result) => result.uuid === uuid && result.status !== 'retry'))) return
  }
}

async function sendablePayments(db: MandoobDatabase): Promise<LocalPayment[]> {
  const pending = await db.payments.where({ sync_status: 'pending' }).sortBy('collected_at')
  const unsentInvoices = new Set(await db.invoices.where('sync_status').notEqual('synced').primaryKeys())

  return pending.filter((payment) => !unsentInvoices.has(payment.invoice_uuid))
}

async function applyResult(db: MandoobDatabase, result: PaymentSyncResult): Promise<void> {
  const payment = await db.payments.get(result.uuid)
  if (!payment || payment.sync_status === 'synced') return
  const attempts = payment.attempts + 1

  if (result.status === 'retry') {
    await db.payments.update(payment.uuid, { attempts })
  } else if (result.status === 'rejected') {
    await db.payments.update(payment.uuid, { attempts, sync_status: 'failed', last_error: Object.values(result.errors).flat().join(' ') })
  } else {
    await db.payments.update(payment.uuid, { attempts, sync_status: 'synced', last_error: null })
    // No longer counted as waiting, so it moves into the paid amount until the next download confirms it.
    await db.receivables.where({ uuid: payment.invoice_uuid }).modify((receivable) => {
      receivable.paid_minor += payment.amount_minor
    })
  }
}
