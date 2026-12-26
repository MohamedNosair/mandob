import type { MandoobDatabase } from '@/db/database'
import type { Receivable } from '@/db/types'

export interface DueInstallment {
  due_date: string
  amount_minor: number
  left_minor: number
}

export interface Debt extends Receivable {
  left_minor: number
  schedule: DueInstallment[]
  /** Null for a deferred invoice: it has no date. */
  next_due: string | null
  /** What to ask for now: everything already due, or else the next installment. */
  suggested_minor: number
}

/** Payments cover the oldest installments first. */
export function describeDebt(receivable: Receivable, unsentMinor: number, today: string): Debt {
  const paid = receivable.paid_minor + unsentMinor
  const left_minor = Math.max(0, receivable.total_minor - paid)
  const planned = receivable.installments.reduce((sum, { amount_minor }) => sum + amount_minor, 0)
  const downPayment = receivable.total_minor - planned
  let covered = Math.max(0, paid - downPayment)

  const schedule = receivable.installments.map((installment) => {
    const settled = Math.min(covered, installment.amount_minor)
    covered -= settled
    return { ...installment, left_minor: installment.amount_minor - settled }
  })
  const unpaid = schedule.filter((installment) => installment.left_minor > 0)
  const due = unpaid.filter((installment) => installment.due_date <= today).reduce((sum, installment) => sum + installment.left_minor, 0)

  return { ...receivable, left_minor, schedule, next_due: unpaid[0]?.due_date ?? null, suggested_minor: due || (unpaid[0]?.left_minor ?? left_minor) }
}

/** Everything the seller still has to collect: the longest overdue first, invoices without a date last. */
export async function openDebts(db: MandoobDatabase, today: string): Promise<Debt[]> {
  const [receivables, unsent] = await Promise.all([db.receivables.toArray(), unsentPayments(db)])
  const orderOf = (debt: Debt) => debt.next_due ?? `9999-${debt.business_date}`

  return receivables
    .map((receivable) => describeDebt(receivable, unsent.get(receivable.uuid) ?? 0, today))
    .filter((debt) => debt.left_minor > 0)
    .sort((a, b) => orderOf(a).localeCompare(orderOf(b)))
}

export async function findDebt(db: MandoobDatabase, uuid: string, today: string): Promise<Debt | null> {
  const receivable = await db.receivables.get(uuid)
  return receivable ? describeDebt(receivable, (await unsentPayments(db)).get(uuid) ?? 0, today) : null
}

/** By invoice. A refused payment counts too: the customer did pay it. */
async function unsentPayments(db: MandoobDatabase): Promise<Map<string, number>> {
  const sums = new Map<string, number>()
  await db.payments.where('sync_status').notEqual('synced').each(({ invoice_uuid, amount_minor }) => {
    sums.set(invoice_uuid, (sums.get(invoice_uuid) ?? 0) + amount_minor)
  })
  return sums
}
