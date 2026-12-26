import { findDebt, type Debt } from './debts'
import type { MandoobDatabase } from '@/db/database'
import type { LocalPayment } from '@/db/types'
import { businessDate } from '@/shared/format'

export class MoreThanOwed extends Error {}

/** Saves the money on the phone. The debt is read in the same step, so two taps cannot collect it twice. */
export function recordPayment(db: MandoobDatabase, invoiceUuid: string, amountMinor: number): Promise<LocalPayment> {
  return db.transaction('rw', db.payments, db.receivables, async () => {
    const now = new Date()
    const debt = await findDebt(db, invoiceUuid, businessDate(now))
    if (!debt || amountMinor < 1 || amountMinor > debt.left_minor) throw new MoreThanOwed()

    const payment = buildPayment(debt, amountMinor, now)
    await db.payments.add(payment)
    return payment
  })
}

const buildPayment = (debt: Debt, amountMinor: number, now: Date): LocalPayment => ({
  uuid: crypto.randomUUID(),
  invoice_uuid: debt.uuid,
  customer_name: debt.customer_name,
  device_number: debt.device_number,
  amount_minor: amountMinor,
  business_date: businessDate(now),
  collected_at: now.toISOString(),
  sync_status: 'pending',
  attempts: 0,
  last_error: null,
})
